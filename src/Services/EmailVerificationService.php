<?php
namespace App\Services;

use App\Core\Env;
use App\Models\EmailVerification;

/**
 * E-posta doğrulama akışı (Hafta 14 · ddd.md Kural 9.13)
 *
 *   - Kayıtta hoş geldin e-postası yerine "adresinizi doğrulayın" bağlantılı hoş geldin e-postası gider.
 *   - Bağlantı 48 saat geçerlidir, tek kullanımlıktır; bağlantı adresi Host başlığından değil APP_URL'den üretilir.
 *   - EMAIL_VERIFICATION_REQUIRED=true ise doğrulanmamış hesaplar ilan yayınlayamaz ve başvuru yapamaz.
 *     Varsayılan false: e-postaların gerçek gelen kutularına ulaşmadığı (Mailtrap Sandbox) bir ortamda
 *     kimse kilitlenmez, yalnızca hatırlatma gösterilir.
 */
class EmailVerificationService
{
    public const TOKEN_TTL_HOURS = 48;
    public const RESEND_THROTTLE_SECONDS = 60;

    public static function isRequired(): bool
    {
        return EmailVerification::isEnabled() && filter_var(Env::get('EMAIL_VERIFICATION_REQUIRED', false), FILTER_VALIDATE_BOOLEAN);
    }

    /** Doğrulama bağlantısını üretip gönderir (özellik kapalıysa hiçbir şey yapmaz) */
    public static function send(array $user): ?array
    {
        if (!EmailVerification::isEnabled() || empty($user['id']) || empty($user['email'])) {
            return null;
        }
        $token = EmailVerification::createForUser((int)$user['id'], self::TOKEN_TTL_HOURS);
        $url = rtrim((string)Env::get('APP_URL', 'http://localhost:8000'), '/') . '/verify-email?token=' . rawurlencode($token);
        return MailtrapService::sendEmailVerificationEmail($user, $url, self::TOKEN_TTL_HOURS);
    }

    /** Bağlantıyı doğrular; başarılıysa kullanıcı ID'sini döner */
    public static function verify(string $token): ?int
    {
        $row = EmailVerification::findValid($token);
        if ($row === null) {
            return null;
        }
        EmailVerification::markUsed($row['id']);
        EmailVerification::markVerified($row['user_id']);
        return $row['user_id'];
    }
}
