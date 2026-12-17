<?php
namespace App\Services;

use App\Core\Env;
use App\Middlewares\LoggerMiddleware;

/**
 * MailtrapService (Servis Katmanı & Dış Servis Entegrasyonu - Hafta 12)
 *
 * MVC mimarisinde Controller ve Model katmanlarını dış e-posta servisi ayrıntılarından
 * soyutlayan Service Layer bileşenidir.
 * Desteklenen sürücüler (otomatik algılanır):
 *   1. Mailtrap Sandbox / Live REST API (MAILTRAP_API_TOKEN + opsiyonel MAILTRAP_INBOX_ID)
 *   2. Mailtrap SMTP (sandbox.smtp.mailtrap.io:2525 - MAIL_USERNAME + MAIL_PASSWORD)
 *   3. Güvenli Yerel Log Yedeği (logs/mail.log) - Kimlik bilgileri henüz girilmediyse çökmez.
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class MailtrapService
{
    /**
     * Mevcut Mailtrap yapılandırma durumunu (gizli anahtarları maskeleyerek) döner.
     */
    public static function getStatus(): array
    {
        $host     = (string)Env::get('MAIL_HOST', 'sandbox.smtp.mailtrap.io');
        $port     = (int)Env::get('MAIL_PORT', 2525);
        $username = (string)Env::get('MAIL_USERNAME', '');
        $password = (string)Env::get('MAIL_PASSWORD', '');
        $apiToken = (string)Env::get('MAILTRAP_API_TOKEN', '');
        $inboxId  = (string)Env::get('MAILTRAP_INBOX_ID', '');
        $fromAddr = (string)Env::get('MAIL_FROM_ADDRESS', 'noreply@alumni.iu.edu.tr');
        $fromName = (string)Env::get('MAIL_FROM_NAME', 'Alumni Tracking System');

        $hasApi  = self::isRealValue($apiToken);
        $hasSmtp = self::isRealValue($username) && self::isRealValue($password);

        if ($hasApi) {
            $driver = self::isRealValue($inboxId) ? 'mailtrap-sandbox-api' : 'mailtrap-live-api';
        } elseif ($hasSmtp) {
            $driver = 'mailtrap-smtp';
        } else {
            $driver = 'log-fallback';
        }

        // Aktif sürücünün gerçekte bağlandığı adres (API kullanılırken SMTP adresi gösterilmez)
        $endpoint = match ($driver) {
            'mailtrap-sandbox-api' => 'https://sandbox.api.mailtrap.io/api/send/' . $inboxId,
            'mailtrap-live-api'    => 'https://send.api.mailtrap.io/api/send',
            'mailtrap-smtp'        => "{$host}:{$port}",
            default                => 'logs/mail.log',
        };

        // Aktif sürücünün kimlik bilgisi (maskeli)
        $credential = match ($driver) {
            'mailtrap-sandbox-api', 'mailtrap-live-api' => 'API Token ' . self::maskSecret($apiToken),
            'mailtrap-smtp'                             => 'SMTP ' . self::maskSecret($username),
            default                                     => null,
        };

        return [
            'configured'   => $hasApi || $hasSmtp,
            'driver'       => $driver,
            'endpoint'     => $endpoint,
            'credential'   => $credential,
            'host'         => $host,
            'port'         => $port,
            'username'     => $hasSmtp ? self::maskSecret($username) : null,
            'inbox_id'     => self::isRealValue($inboxId) ? $inboxId : null,
            'from_address' => $fromAddr,
            'from_name'    => $fromName,
        ];
    }

    /**
     * Genel amaçlı e-posta gönderim metodu (HTML + Plain Text).
     */
    public static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody = '',
        string $category = 'Alumni System'
    ): array {
        $toEmail = trim($toEmail);
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'driver'  => 'none',
                'message' => "Geçersiz alıcı e-posta adresi: {$toEmail}",
            ];
        }

        if ($textBody === '') {
            $textBody = trim(strip_tags(str_replace(['<br>', '<br/>', '</p>', '</div>'], "\n", $htmlBody)));
        }

        $status   = self::getStatus();
        $fromAddr = $status['from_address'];
        $fromName = $status['from_name'];

        $apiToken = (string)Env::get('MAILTRAP_API_TOKEN', '');
        $inboxId  = (string)Env::get('MAILTRAP_INBOX_ID', '');

        if (self::isRealValue($apiToken)) {
            $result = self::sendViaApi($apiToken, $inboxId, $fromAddr, $fromName, $toEmail, $toName, $subject, $htmlBody, $textBody, $category);
        } elseif ($status['driver'] === 'mailtrap-smtp') {
            $host     = (string)Env::get('MAIL_HOST', 'sandbox.smtp.mailtrap.io');
            $port     = (int)Env::get('MAIL_PORT', 2525);
            $username = (string)Env::get('MAIL_USERNAME', '');
            $password = (string)Env::get('MAIL_PASSWORD', '');
            $result = self::sendViaSmtp($host, $port, $username, $password, $fromAddr, $fromName, $toEmail, $toName, $subject, $htmlBody, $textBody);
        } else {
            $result = [
                'success' => true,
                'driver'  => 'log-fallback',
                'message' => 'Mailtrap kimlik bilgileri (.env) henüz tanımlı değil; e-posta güvenli olarak logs/mail.log dosyasına kaydedildi.',
            ];
        }

        self::writeMailLog($toEmail, $subject, $result);
        return $result;
    }

    // =========================================================================
    // ALAN ODAKLI E-POSTA ŞABLONLARI (DOMAIN EMAILS)
    // =========================================================================

    /**
     * 1. Yeni kayıt olan öğrenci veya mezuna Hoş Geldiniz e-postası gönderir.
     */
    public static function sendWelcomeEmail(array $user): array
    {
        $name  = htmlspecialchars($user['name'] ?? 'Değerli Üyemiz');
        $role  = htmlspecialchars($user['role'] ?? 'alumnus');
        $email = (string)($user['email'] ?? '');
        $appUrl = rtrim((string)Env::get('APP_URL', 'http://localhost:8000'), '/');

        $roleDesc = $role === 'student'
            ? 'Öğrenci hesabınızla güncel staj ve iş ilanlarını inceleyip tek tıkla başvurabilirsiniz.'
            : 'Mezun hesabınızla iş/staj ilanları yayınlayabilir ve diğer kariyer fırsatlarına başvurabilirsiniz.';

        $html = self::wrapHtmlLayout(
            '🎓 Alumni Tracking System\'e Hoş Geldiniz!',
            "<p>Merhaba <strong>{$name}</strong>,</p>
             <p>İstanbul Üniversitesi Mezun Takip Sistemi'ne kaydınız <strong>{$role}</strong> rolüyle başarıyla tamamlandı.</p>
             <p>{$roleDesc}</p>
             <p style=\"margin-top:20px;\">
                <a href=\"{$appUrl}/dashboard\" style=\"background:#2563eb;color:#ffffff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;\">
                    📊 Kişisel Panelime Git
                </a>
             </p>"
        );

        return self::send($email, $user['name'] ?? '', '🎓 Hoş Geldiniz · Alumni Tracking System', $html, '', 'User Registration');
    }

    /**
     * 2. İş ilanına başvuru yapıldığında adaya onay, ilan sahibine bildirim gönderir.
     */
    public static function sendJobApplicationNotification(array $job, array $applicant, ?array $jobOwner = null): array
    {
        $results = [];
        $jobTitle = htmlspecialchars($job['title'] ?? 'İş İlanı');
        $company  = htmlspecialchars($job['company_name'] ?? '');
        $appName  = htmlspecialchars($applicant['name'] ?? 'Aday');
        $appEmail = (string)($applicant['email'] ?? '');
        $appUrl   = rtrim((string)Env::get('APP_URL', 'http://localhost:8000'), '/');
        $jobId    = (int)($job['id'] ?? 0);

        // Adaya başvuru alındı onayı
        if ($appEmail !== '') {
            $htmlApplicant = self::wrapHtmlLayout(
                '✅ Başvurunuz Alındı',
                "<p>Merhaba <strong>{$appName}</strong>,</p>
                 <p><strong>{$company}</strong> bünyesindeki <strong>{$jobTitle}</strong> pozisyonuna yaptığınız başvuru başarıyla kaydedildi.</p>
                 <p>Başvurunuzun durumunu kişisel panelinizden takip edebilirsiniz.</p>
                 <p style=\"margin-top:20px;\">
                    <a href=\"{$appUrl}/my-applications\" style=\"background:#10b981;color:#ffffff;padding:10px 20px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;\">
                        📥 Başvurularımı Görüntüle
                    </a>
                 </p>"
            );
            $results['applicant'] = self::send($appEmail, $applicant['name'] ?? '', "✅ Başvurunuz Alındı: {$job['title']}", $htmlApplicant, '', 'Job Application Confirmation');
        }

        // İlan sahibine yeni aday bildirimi
        if ($jobOwner && !empty($jobOwner['email']) && $jobOwner['email'] !== $appEmail) {
            $ownerName = htmlspecialchars($jobOwner['name'] ?? 'İlan Sahibi');
            $htmlOwner = self::wrapHtmlLayout(
                '📥 İlanınıza Yeni Başvuru Geldi',
                "<p>Merhaba <strong>{$ownerName}</strong>,</p>
                 <p>Yayınladığınız <strong>{$jobTitle} ({$company})</strong> ilanına <strong>{$appName}</strong> tarafından yeni bir başvuru yapıldı.</p>
                 <p style=\"margin-top:20px;\">
                    <a href=\"{$appUrl}/my-jobs\" style=\"background:#1e3a8a;color:#ffffff;padding:10px 20px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;\">
                        📋 Adayı Değerlendir (İlan ID #{$jobId})
                    </a>
                 </p>"
            );
            $results['owner'] = self::send($jobOwner['email'], $jobOwner['name'] ?? '', "📥 Yeni Aday Başvurusu: {$job['title']}", $htmlOwner, '', 'New Applicant Alert');
        }

        return $results;
    }

    /**
     * 1b. Kayıt sonrası hoş geldin + e-posta doğrulama bağlantısı (Hafta 14). Bağlantı tek kullanımlıktır.
     */
    public static function sendEmailVerificationEmail(array $user, string $verifyUrl, int $ttlHours): array
    {
        $name = htmlspecialchars($user['name'] ?? 'Değerli Üyemiz');
        $url  = htmlspecialchars($verifyUrl);
        $html = self::wrapHtmlLayout(
            'E-posta Adresinizi Doğrulayın',
            "<p>Merhaba <strong>{$name}</strong>,</p>
             <p>Alumni Tracking System'e hoş geldiniz! Hesabınızı tamamlamak için e-posta adresinizi doğrulayın.</p>
             <p style=\"margin-top:20px;\">
                <a href=\"{$url}\" style=\"background:#1e3a8a;color:#ffffff;padding:10px 20px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;\">E-posta Adresimi Doğrula</a>
             </p>
             <p style=\"color:#64748b;font-size:13px;\">Bağlantı {$ttlHours} saat geçerlidir ve yalnızca bir kez kullanılabilir. Bu hesabı siz oluşturmadıysanız bu e-postayı yok sayabilirsiniz.</p>"
        );
        return self::send((string)($user['email'] ?? ''), $user['name'] ?? '', 'E-posta adresinizi doğrulayın · Alumni Tracking', $html, '', 'Email Verification');
    }

    /**
     * 2b. Başvuru durumu değiştiğinde adaya bilgi gönderir (Hafta 14).
     * Yalnızca anlamlı geçişlerde (inceleme, mülakat, kabul, olumsuz) ve durum gerçekten değiştiyse gönderilir;
     * "Başvuru Alındı"ya dönüş ve adayın kendi geri çekmesi için e-posta gönderilmez.
     *
     * @param array $before JobApplication::find() satırı (applicant_email, job_title, job_company içerir)
     */
    public static function notifyApplicationStatusChange(array $before, string $newStatus): ?array
    {
        $messages = [
            'reviewing' => ['Başvurunuz İncelemeye Alındı', 'İlan sahibi başvurunuzu incelemeye aldı. Değerlendirme sürecindeki gelişmeleri size bildireceğiz.'],
            'interview' => ['Mülakat Aşamasına Geçtiniz', 'Tebrikler! Başvurunuz mülakat aşamasına alındı. İlan sahibi sizinle iletişime geçecektir.'],
            'accepted'  => ['Başvurunuz Kabul Edildi', 'Tebrikler! Başvurunuz olumlu sonuçlandı. Sonraki adımlar için ilan sahibi sizinle iletişime geçecektir.'],
            'rejected'  => ['Başvurunuz Hakkında', 'Başvurunuz için teşekkür ederiz. Bu pozisyon için değerlendirme olumsuz sonuçlandı. Diğer ilanlara göz atmaya devam edebilirsiniz.'],
        ];
        $email = (string)($before['applicant_email'] ?? '');
        if ($email === '' || !isset($messages[$newStatus]) || ($before['status'] ?? '') === $newStatus) {
            return null;
        }

        [$title, $sentence] = $messages[$newStatus];
        $name    = htmlspecialchars($before['applicant_name'] ?? 'Değerli Üyemiz');
        $job     = htmlspecialchars($before['job_title'] ?? 'İş İlanı');
        $company = htmlspecialchars($before['job_company'] ?? '');
        $appUrl  = rtrim((string)Env::get('APP_URL', 'http://localhost:8000'), '/');
        $jobId   = (int)($before['job_posting_id'] ?? 0);

        $html = self::wrapHtmlLayout(
            $title,
            "<p>Merhaba <strong>{$name}</strong>,</p>
             <p><strong>{$company}</strong> bünyesindeki <strong>{$job}</strong> pozisyonuna yaptığınız başvurunun durumu güncellendi.</p>
             <p>{$sentence}</p>
             <p style=\"margin-top:20px;\">
                <a href=\"{$appUrl}/my-applications\" style=\"background:#1e3a8a;color:#ffffff;padding:10px 20px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;\">Başvurularımı Görüntüle</a>
                <a href=\"{$appUrl}/jobs/{$jobId}\" style=\"margin-left:8px;color:#1e3a8a;\">İlana git</a>
             </p>"
        );

        return self::send($email, $before['applicant_name'] ?? '', "{$title}: " . ($before['job_title'] ?? 'İş İlanı'), $html, '', 'Application Status Update');
    }

    /**
     * 3. Admin rol veya hesap durumunu değiştirdiğinde kullanıcıya bilgi gönderir.
     */
    public static function sendRoleStatusChangedEmail(array $user): array
    {
        $name   = htmlspecialchars($user['name'] ?? 'Kullanıcı');
        // E-postalar Türkçe: ham rol/durum kodları yerine okunur adlar
        $role   = ['admin' => 'Yönetici', 'faculty' => 'Akademisyen', 'student' => 'Öğrenci'][$user['role'] ?? ''] ?? 'Mezun';
        $status = ['pending' => 'Onay Bekliyor', 'suspended' => 'Askıya Alındı'][$user['status'] ?? ''] ?? 'Aktif';
        $email  = (string)($user['email'] ?? '');

        if ($email === '') {
            return ['success' => false, 'driver' => 'none', 'message' => 'Kullanıcı e-postası yok.'];
        }

        $html = self::wrapHtmlLayout(
            '🛡️ Hesap Yetki ve Durum Güncellemesi',
            "<p>Merhaba <strong>{$name}</strong>,</p>
             <p>Sistem yöneticisi tarafından hesabınızın yetki ve erişim bilgileri güncellenmiştir:</p>
             <ul>
                <li><strong>Hesap Türü:</strong> {$role}</li>
                <li><strong>Hesap Durumu:</strong> {$status}</li>
             </ul>
             <p>Bir sonraki oturumunuzda yeni yetkileriniz aktif olacaktır.</p>"
        );

        return self::send($email, $user['name'] ?? '', '🛡️ Hesap Rol & Durum Güncellemesi · Alumni Tracking', $html, '', 'Admin Role Update');
    }

    /**
     * 4. Şifre sıfırlama bağlantısı içeren e-postayı gönderir (Hafta 12 - Görev 5).
     */
    public static function sendPasswordResetEmail(array $user, string $resetUrl, int $ttlMinutes): array
    {
        $name    = htmlspecialchars($user['name'] ?? 'Değerli Üyemiz');
        $email   = (string)($user['email'] ?? '');
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        $html = self::wrapHtmlLayout(
            '🔐 Şifre Sıfırlama Talebi',
            "<p>Merhaba <strong>{$name}</strong>,</p>
             <p>Hesabınız için bir şifre sıfırlama talebi aldık. Yeni parolanızı belirlemek için aşağıdaki butona tıklayın:</p>
             <p style=\"margin-top:20px;\">
                <a href=\"{$safeUrl}\" style=\"background:#2563eb;color:#ffffff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;\">
                    🔑 Yeni Parola Belirle
                </a>
             </p>
             <p style=\"font-size:13px;color:#475569;\">Bu bağlantı <strong>{$ttlMinutes} dakika</strong> geçerlidir ve yalnızca <strong>bir kez</strong> kullanılabilir.</p>
             <p style=\"font-size:13px;color:#475569;\">Buton çalışmazsa bu adresi tarayıcınıza yapıştırın:<br><span style=\"word-break:break-all;\">{$safeUrl}</span></p>
             <hr style=\"border:none;border-top:1px solid #e2e8f0;margin:16px 0;\">
             <p style=\"font-size:12px;color:#64748b;\">Bu talebi siz yapmadıysanız bu e-postayı yok sayabilirsiniz; parolanız değişmeyecektir.</p>"
        );

        $text = "Merhaba " . ($user['name'] ?? '') . ",\n\n"
            . "Yeni parolanızı belirlemek için bu bağlantıyı açın ({$ttlMinutes} dakika geçerli, tek kullanımlık):\n"
            . "{$resetUrl}\n\n"
            . "Bu talebi siz yapmadıysanız bu e-postayı yok sayabilirsiniz.";

        return self::send($email, $user['name'] ?? '', '🔐 Şifre Sıfırlama · Alumni Tracking System', $html, $text, 'Password Reset');
    }

    /**
     * 5. Parola başarıyla değiştirildiğinde güvenlik bildirimi gönderir.
     */
    public static function sendPasswordChangedEmail(array $user): array
    {
        $name   = htmlspecialchars($user['name'] ?? 'Değerli Üyemiz');
        $email  = (string)($user['email'] ?? '');
        $appUrl = rtrim((string)Env::get('APP_URL', 'http://localhost:8000'), '/');

        $html = self::wrapHtmlLayout(
            '✅ Parolanız Değiştirildi',
            "<p>Merhaba <strong>{$name}</strong>,</p>
             <p>Alumni Tracking System hesabınızın parolası <strong>" . \App\Core\Clock::now()->format('d.m.Y H:i') . "</strong> tarihinde başarıyla değiştirildi.</p>
             <p>Artık yeni parolanızla giriş yapabilirsiniz.</p>
             <p style=\"margin-top:20px;\">
                <a href=\"{$appUrl}/login\" style=\"background:#10b981;color:#ffffff;padding:10px 20px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;\">
                    🔑 Giriş Yap
                </a>
             </p>
             <hr style=\"border:none;border-top:1px solid #e2e8f0;margin:16px 0;\">
             <p style=\"font-size:12px;color:#64748b;\">Bu değişikliği siz yapmadıysanız hemen yeni bir şifre sıfırlama talebi oluşturun ve sistem yöneticisiyle iletişime geçin.</p>"
        );

        return self::send($email, $user['name'] ?? '', '✅ Parolanız Değiştirildi · Alumni Tracking System', $html, '', 'Password Changed');
    }

    /**
     * 6. Admin veya API üzerinden Mailtrap bağlantısını doğrulamak için test e-postası yollar.
     */
    public static function sendTestEmail(string $toEmail, string $subject = '', string $message = ''): array
    {
        $subject = trim($subject) !== '' ? trim($subject) : '🧪 Mailtrap Entegrasyon Testi · Alumni Tracking System';
        $message = trim($message) !== '' ? trim($message) : 'Bu e-posta İstanbul Üniversitesi Mezun Takip Sistemi MailtrapService üzerinden başarıyla gönderilmiştir.';

        $html = self::wrapHtmlLayout(
            '🧪 Mailtrap Bağlantı Testi Başarılı!',
            "<p>" . nl2br(htmlspecialchars($message)) . "</p>
             <hr style=\"border:none;border-top:1px solid #e2e8f0;margin:16px 0;\">
             <p style=\"color:#64748b;font-size:12px;\">Gönderim Zamanı: " . \App\Core\Clock::now()->format('Y-m-d H:i:s') . "</p>"
        );

        return self::send($toEmail, 'Test Alıcısı', $subject, $html, $message, 'Integration Test');
    }

    // =========================================================================
    // GÖNDERİM SÜRÜCÜLERİ (API & NATIVE SMTP)
    // =========================================================================

    private static function sendViaApi(
        string $token,
        string $inboxId,
        string $fromAddr,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody,
        string $category
    ): array {
        if (!function_exists('curl_init')) {
            return ['success' => false, 'driver' => 'mailtrap-api', 'message' => 'PHP cURL eklentisi yüklü değil.'];
        }

        $isSandbox = self::isRealValue($inboxId);
        $endpoint = $isSandbox
            ? 'https://sandbox.api.mailtrap.io/api/send/' . rawurlencode($inboxId)
            : 'https://send.api.mailtrap.io/api/send';

        $payload = json_encode([
            'from' => ['email' => $fromAddr, 'name' => $fromName],
            'to'   => [['email' => $toEmail, 'name' => $toName !== '' ? $toName : $toEmail]],
            'subject'  => $subject,
            'text'     => $textBody,
            'html'     => $htmlBody,
            'category' => $category,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        unset($ch);

        if ($curlErr !== '') {
            return [
                'success' => false,
                'driver'  => $isSandbox ? 'mailtrap-sandbox-api' : 'mailtrap-live-api',
                'message' => 'Mailtrap API bağlantı hatası: ' . $curlErr,
            ];
        }

        $decoded = json_decode((string)$response, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'success'   => true,
                'driver'    => $isSandbox ? 'mailtrap-sandbox-api' : 'mailtrap-live-api',
                'http_code' => $httpCode,
                'message'   => "Mailtrap API ile gönderildi (HTTP {$httpCode}).",
                'response'  => $decoded,
            ];
        }

        return [
            'success'   => false,
            'driver'    => $isSandbox ? 'mailtrap-sandbox-api' : 'mailtrap-live-api',
            'http_code' => $httpCode,
            'message'   => "Mailtrap API hatası (HTTP {$httpCode}): " . ($decoded['errors'][0] ?? (string)$response),
        ];
    }

    private static function sendViaSmtp(
        string $host,
        int $port,
        string $username,
        string $password,
        string $fromAddr,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody
    ): array {
        $errno = 0;
        $errstr = '';
        $scheme = ($port === 465) ? 'ssl://' : 'tcp://';
        $socket = @stream_socket_client("{$scheme}{$host}:{$port}", $errno, $errstr, 12);

        if (!$socket) {
            return [
                'success' => false,
                'driver'  => 'mailtrap-smtp',
                'message' => "Mailtrap SMTP bağlantısı kurulamadı ({$host}:{$port}): {$errstr} ({$errno})",
            ];
        }

        stream_set_timeout($socket, 12);

        try {
            self::smtpExpect($socket, '220');
            $ehlo = self::smtpCommand($socket, 'EHLO alumni.local', '250');

            // STARTTLS destekleniyorsa güvenli bağlantıya yükselt
            if ($port !== 465 && stripos($ehlo, 'STARTTLS') !== false) {
                self::smtpCommand($socket, 'STARTTLS', '220');
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('STARTTLS şifrelemesi başlatılamadı.');
                }
                self::smtpCommand($socket, 'EHLO alumni.local', '250');
            }

            // AUTH LOGIN
            self::smtpCommand($socket, 'AUTH LOGIN', '334');
            self::smtpCommand($socket, base64_encode($username), '334');
            self::smtpCommand($socket, base64_encode($password), '235');

            // Envelope
            self::smtpCommand($socket, "MAIL FROM:<{$fromAddr}>", '250');
            self::smtpCommand($socket, "RCPT TO:<{$toEmail}>", '250');
            self::smtpCommand($socket, 'DATA', '354');

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFrom    = '=?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromAddr . '>';
            $encodedTo      = $toName !== ''
                ? ('=?UTF-8?B?' . base64_encode($toName) . '?= <' . $toEmail . '>')
                : "<{$toEmail}>";
            $boundary       = 'alumni_' . bin2hex(random_bytes(8));

            $headers = [
                'Date: ' . date('r'),
                "From: {$encodedFrom}",
                "To: {$encodedTo}",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
                'X-Mailer: Alumni-Tracking-PHP-Mailtrap/1.0',
            ];

            $mimeBody = "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($textBody)) . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody)) . "\r\n"
                . "--{$boundary}--\r\n";

            $message = implode("\r\n", $headers) . "\r\n\r\n" . $mimeBody;
            $message = str_replace("\r\n.", "\r\n..", $message);

            fwrite($socket, $message . "\r\n.\r\n");
            self::smtpExpect($socket, '250');

            @fwrite($socket, "QUIT\r\n");
            fclose($socket);

            return [
                'success' => true,
                'driver'  => 'mailtrap-smtp',
                'message' => "Mailtrap SMTP ({$host}:{$port}) üzerinden başarıyla gönderildi.",
            ];
        } catch (\Throwable $e) {
            @fclose($socket);
            return [
                'success' => false,
                'driver'  => 'mailtrap-smtp',
                'message' => 'Mailtrap SMTP Hatası: ' . $e->getMessage(),
            ];
        }
    }

    private static function smtpCommand($socket, string $command, string $expectedCode): string
    {
        fwrite($socket, $command . "\r\n");
        return self::smtpExpect($socket, $expectedCode);
    }

    private static function smtpExpect($socket, string $expectedCode): string
    {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            // SMTP çok satırlı yanıtların son satırında 4. karakter boşluktur
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        if (!str_starts_with(trim($response), $expectedCode)) {
            throw new \RuntimeException("Beklenen SMTP kodu {$expectedCode}, gelen: " . trim($response));
        }
        return $response;
    }

    // =========================================================================
    // YARDIMCI METODLAR
    // =========================================================================

    private static function isRealValue(string $val): bool
    {
        $val = trim($val);
        if ($val === '') {
            return false;
        }
        return !str_starts_with($val, 'your_') && !str_contains($val, 'example_');
    }

    private static function maskSecret(string $secret): string
    {
        $len = strlen($secret);
        if ($len <= 4) {
            return '****';
        }
        return substr($secret, 0, 2) . str_repeat('*', max(4, $len - 4)) . substr($secret, -2);
    }

    private static function wrapHtmlLayout(string $title, string $content): string
    {
        return "<!DOCTYPE html><html lang=\"tr\"><head><meta charset=\"UTF-8\"></head>"
            . "<body style=\"margin:0;padding:24px;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#0f172a;\">"
            . "<div style=\"max-width:600px;margin:0 auto;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;\">"
            . "<div style=\"background:linear-gradient(135deg,#1e3a8a 0%,#2563eb 100%);padding:24px;color:#ffffff;\">"
            . "<div style=\"font-size:12px;opacity:0.85;margin-bottom:4px;\">🏛️ İstanbul Üniversitesi · Alumni Tracking System</div>"
            . "<h2 style=\"margin:0;font-size:20px;\">{$title}</h2>"
            . "</div>"
            . "<div style=\"padding:24px;line-height:1.6;font-size:15px;\">{$content}</div>"
            . "<div style=\"background:#f1f5f9;padding:14px 24px;font-size:12px;color:#64748b;text-align:center;\">"
            . "Alumni Tracking System · Mailtrap Outbound Notification Service"
            . "</div></div></body></html>";
    }

    private static function writeMailLog(string $toEmail, string $subject, array $result): void
    {
        $logFile = LoggerMiddleware::getLogDirectory() . '/mail.log';
        $statusText = !empty($result['success']) ? 'OK' : 'FAIL';
        $line = sprintf(
            "[%s] [%s] driver:%s to:%s subject:\"%s\" detail:\"%s\"\n",
            date('Y-m-d H:i:s'),
            $statusText,
            $result['driver'] ?? 'unknown',
            $toEmail,
            $subject,
            $result['message'] ?? ''
        );
        LoggerMiddleware::append($logFile, $line);
    }
}
