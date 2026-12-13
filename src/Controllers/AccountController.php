<?php
namespace App\Controllers;

use App\Core\View;
use App\Middlewares\AuthMiddleware;
use App\Models\LoginAttempt;
use App\Models\EmailVerification;
use App\Models\RateLimit;
use App\Models\User;
use App\Services\MailtrapService;
use App\Services\EmailVerificationService;

/**
 * AccountController · Hesap Ayarları (Hafta 14 tarama: hesap yönetimi eksikti)
 *
 *   GET  /account           → Hesap ayarları sayfası
 *   POST /account/password  → Giriş yapmışken parola değiştirme (mevcut parola zorunlu)
 *   POST /account/delete    → Kullanıcının kendi hesabını silmesi (KVKK: silme hakkı)
 *
 * Kurallar (ddd.md Kural 9.12):
 *   - Mevcut parola User::authenticate() ile doğrulanır (canlıda herkese açık demo parolalar reddedilir).
 *   - Yanlış parola denemeleri giriş kilidine sayılır (LoginAttempt): bu form parola tahmini için kullanılamaz.
 *   - Yeni parola, kayıttaki güç kuralına uyar ve mevcut paroladan farklı olmalıdır.
 *   - Hesap silinince ilanlar, başvurular, profil ve yetenekler de silinir (ON DELETE CASCADE).
 *   - Admin kendi hesabını silemez (sistemde yönetici kalmaması önlenir).
 */
class AccountController
{
    public function show(): void
    {
        $user = AuthMiddleware::requireAuth(false);
        $this->render($user);
    }

    public function updatePassword(): void
    {
        $user = AuthMiddleware::requireAuth(false);
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['new_password_confirm'] ?? '');

        $errors = $this->checkCurrentPassword($user, $current, 'current_password');
        if (!$errors) {
            if (($strength = User::validatePasswordStrength($new)) !== null) {
                $errors['new_password'] = $strength;
            } elseif ($new === $current) {
                $errors['new_password'] = __('Yeni parola mevcut parolanızla aynı olamaz.');
            } elseif ($new !== $confirm) {
                $errors['new_password_confirm'] = __('Girilen parolalar birbiriyle eşleşmiyor.');
            }
        }

        if ($errors) {
            http_response_code(422);
            $this->render($user, $errors);
            return;
        }

        User::updatePassword((int)$user['id'], $new);
        LoginAttempt::clear((string)$user['email']);
        session_regenerate_id(true);
        $fresh = User::find((int)$user['id']) ?? $user;
        MailtrapService::sendPasswordChangedEmail($fresh);

        $_SESSION['account_flash'] = __('Parolanız güncellendi. Bundan sonra yeni parolanızla giriş yapacaksınız.');
        header('Location: /account');
        exit;
    }

    public function destroy(): void
    {
        $user = AuthMiddleware::requireAuth(false);

        if (($user['role'] ?? '') === 'admin') {
            http_response_code(403);
            $this->render($user, ['delete_password' => __('Yönetici hesabı buradan silinemez. Önce başka bir kullanıcıya yönetici rolü verilmelidir.')]);
            return;
        }

        $errors = $this->checkCurrentPassword($user, (string)($_POST['delete_password'] ?? ''), 'delete_password');
        if (!$errors && empty($_POST['confirm_delete'])) {
            $errors['confirm_delete'] = __('Silme işlemini onaylamak için kutuyu işaretleyin.');
        }
        if ($errors) {
            http_response_code(422);
            $this->render($user, $errors);
            return;
        }

        User::delete((int)$user['id']);

        // Oturumu kapat (AuthController::logout ile aynı adımlar)
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();

        header('Location: /login?deleted=1');
        exit;
    }

    /**
     * GET /verify-email?token=... - E-posta bağlantısının açtığı sayfa (giriş gerekmez).
     * Geçerliyse adres doğrulanır; oturum açıksa panele, değilse giriş sayfasına yönlendirilir.
     */
    public function verifyEmail(): void
    {
        $userId = EmailVerificationService::verify((string)($_GET['token'] ?? ''));
        $authUser = AuthMiddleware::user();

        if ($userId === null) {
            http_response_code(400);
            View::render('auth/verify_email', ['user' => $authUser]);
            return;
        }
        if ($authUser && (int)$authUser['id'] === $userId) {
            $_SESSION['account_flash'] = __('E-posta adresiniz doğrulandı. Teşekkürler!');
            header('Location: /account');
            exit;
        }
        header('Location: /login?verified=1');
        exit;
    }

    /** POST /verify-email/resend - Doğrulama bağlantısını yeniden gönderir (kullanıcı ve IP başına sınırlı) */
    public function resendVerification(): void
    {
        $user = AuthMiddleware::requireAuth(false);
        $userId = (int)$user['id'];

        if (EmailVerification::isVerified($userId)) {
            $_SESSION['account_flash'] = __('E-posta adresiniz zaten doğrulanmış.');
        } else {
            $ip = LoginAttempt::clientIp();
            $wait = RateLimit::retryAfter('verify', $ip);
            if ($wait > 0 || EmailVerification::hasRecent($userId, EmailVerificationService::RESEND_THROTTLE_SECONDS)) {
                $_SESSION['account_flash'] = __('Doğrulama bağlantısı kısa süre önce gönderildi. Lütfen gelen kutunuzu (ve istenmeyen klasörünü) kontrol edin, birkaç dakika sonra yeniden deneyebilirsiniz.');
            } else {
                RateLimit::hit('verify', $ip);
                EmailVerificationService::send(User::find($userId) ?? $user);
                $_SESSION['account_flash'] = __('Doğrulama bağlantısı {email} adresine gönderildi.', ['email' => $user['email']]);
            }
        }
        header('Location: /account');
        exit;
    }

    /** Mevcut parolayı doğrular; yanlış denemeleri giriş kilidine sayar */
    private function checkCurrentPassword(array $user, string $password, string $field): array
    {
        $email = (string)$user['email'];
        $ip = LoginAttempt::clientIp();
        $wait = LoginAttempt::lockoutSeconds($email, $ip);
        if ($wait > 0) {
            return [$field => __('Çok fazla hatalı parola denemesi yapıldı. Lütfen {wait} sonra tekrar deneyin.', ['wait' => LoginAttempt::humanWait($wait)])];
        }
        if ($password === '' || User::authenticate($email, $password) === null) {
            LoginAttempt::recordFailure($email, $ip);
            return [$field => __('Mevcut parolanız hatalı.')];
        }
        return [];
    }

    private function render(array $user, array $errors = []): void
    {
        $flash = $_SESSION['account_flash'] ?? null;
        unset($_SESSION['account_flash']);

        View::render('account/settings', [
            'user'          => User::find((int)$user['id']) ?? $user,
            'errors'        => $errors,
            'flash'         => $flash,
            'emailVerified' => EmailVerification::isVerified((int)$user['id']),
            'verifyEnabled' => EmailVerification::isEnabled(),
        ]);
    }
}
