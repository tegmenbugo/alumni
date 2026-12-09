<?php
namespace App\Services;

use App\Core\Env;
use App\Models\User;
use App\Models\PasswordReset;

/**
 * PasswordResetService (Servis Katmanı - Hafta 12 Görev 5)
 *
 * "Şifremi Unuttum" akışını orkestre eder: User ve PasswordReset modellerini ve
 * MailtrapService dış servisini bir araya getirir. Web (AuthController) ve REST API
 * aynı servisi kullanır; Controller'lar yalnızca girdi alır ve yanıt üretir ("Thin Controllers").
 *
 * Güvenlik kuralları (ddd.md Bölüm 9.6):
 *   1. Hesap Gizliliği: E-posta kayıtlı olsun ya da olmasın talep sonucu dışarıya aynı mesajla döner.
 *   2. Token: 256 bit rastgele, yalnızca SHA-256 özeti saklanır, tek kullanımlık, 60 dakika geçerli.
 *   3. İstek Sınırlama: Aynı hesap için 60 saniyede en fazla 1 sıfırlama e-postası.
 *   4. Link Güvenliği: Bağlantı Host başlığından değil, .env APP_URL değerinden üretilir
 *      (Host Header Injection ile token'ın başka bir siteye sızdırılması engellenir).
 *   5. Askıya alınmış (suspended) hesaplara sıfırlama e-postası gönderilmez.
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class PasswordResetService
{
    public const TOKEN_TTL_MINUTES = 60;
    public const THROTTLE_SECONDS  = 60;

    /** Talep sonucu ne olursa olsun kullanıcıya gösterilen tek tip mesaj (hesap gizliliği). */
    public const GENERIC_REQUEST_MESSAGE =
        'Bu e-posta adresi sistemde kayıtlıysa şifre sıfırlama bağlantısı gönderildi. Lütfen gelen kutunuzu kontrol ediniz.';

    /**
     * Şifre sıfırlama talebini işler.
     *
     * @return array{ok: bool, message: string, errors?: array, sent?: bool}
     *   ok=false yalnızca e-posta formatı geçersizse döner. 'sent' alanı yalnızca loglama/test içindir,
     *   istemciye DÖNDÜRÜLMEMELİDİR (hesap gizliliği).
     */
    public static function requestReset(string $email, ?string $ip = null): array
    {
        $email = trim($email);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok'      => false,
                'message' => __('Lütfen geçerli bir e-posta adresi giriniz.'),
                'errors'  => ['email' => __('Geçerli bir e-posta adresi giriniz (örn: ad.soyad@alumni.iu.edu.tr).')],
            ];
        }

        $generic = ['ok' => true, 'message' => __(self::GENERIC_REQUEST_MESSAGE), 'sent' => false];

        $user = User::findByEmail($email);
        if (!$user || ($user['status'] ?? 'active') === 'suspended') {
            return $generic;
        }

        if (PasswordReset::hasRecentRequest((int)$user['id'], self::THROTTLE_SECONDS)) {
            return $generic;
        }

        $plainToken = PasswordReset::createForUser((int)$user['id'], self::TOKEN_TTL_MINUTES, $ip);
        $mail = MailtrapService::sendPasswordResetEmail($user, self::buildResetUrl($plainToken), self::TOKEN_TTL_MINUTES);

        $generic['sent'] = !empty($mail['success']);
        return $generic;
    }

    /**
     * Token'ın geçerli olup olmadığını kontrol eder (GET /reset-password formu için).
     */
    public static function isTokenValid(string $token): bool
    {
        $reset = PasswordReset::findValid($token);
        return $reset !== null && User::find($reset['user_id']) !== null;
    }

    /**
     * Token ile yeni parolayı belirler.
     *
     * @return array{ok: bool, status: int, message: string, errors?: array}
     */
    public static function resetPassword(string $token, string $password, string $passwordConfirm): array
    {
        $reset = PasswordReset::findValid($token);
        $user  = $reset ? User::find($reset['user_id']) : null;

        if (!$reset || !$user) {
            return [
                'ok'      => false,
                'status'  => 400,
                'message' => __('Şifre sıfırlama bağlantısı geçersiz, süresi dolmuş veya daha önce kullanılmış. Lütfen yeni bir bağlantı talep ediniz.'),
            ];
        }

        if (($user['status'] ?? 'active') === 'suspended') {
            return [
                'ok'      => false,
                'status'  => 403,
                'message' => __('Hesabınız askıya alınmıştır (suspended). Parola değiştirilemez.'),
            ];
        }

        $errors = [];
        $passwordError = User::validatePasswordStrength($password);
        if ($passwordError !== null) {
            $errors['password'] = $passwordError;
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = __('Girilen parolalar birbiriyle eşleşmiyor.');
        }
        if (!empty($errors)) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => __('Yeni parola güvenlik kurallarına uymuyor.'),
                'errors'  => $errors,
            ];
        }

        User::updatePassword((int)$user['id'], $password);
        PasswordReset::markUsed($reset['id']);
        MailtrapService::sendPasswordChangedEmail($user);

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => __('Parolanız başarıyla güncellendi. Yeni parolanızla giriş yapabilirsiniz.'),
        ];
    }

    private static function buildResetUrl(string $plainToken): string
    {
        $appUrl = rtrim((string)Env::get('APP_URL', 'http://localhost:8000'), '/');
        return $appUrl . '/reset-password?token=' . rawurlencode($plainToken);
    }
}
