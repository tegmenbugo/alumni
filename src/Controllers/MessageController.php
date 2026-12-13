<?php
namespace App\Controllers;

use App\Core\View;
use App\Middlewares\AuthMiddleware;
use App\Models\Message;
use App\Models\RateLimit;
use App\Models\User;

/**
 * MessageController · Site içi mesajlaşma (Hafta 14)
 *
 *   GET  /messages           → Gelen kutusu (konuşmalar, en yeni üstte)
 *   GET  /messages/{userId}  → Bir kişiyle konuşma (açılınca gelen mesajlar okundu olur)
 *   POST /messages/{userId}  → Mesaj gönder
 *
 * Kurallar (ddd.md Kural 9.14):
 *   - Yalnızca giriş yapmış kullanıcılar mesajlaşır. Bir konuşmayı yalnızca iki tarafı görür
 *     (konuşma her zaman oturumdaki kullanıcı + URL'deki kişi olarak okunur, başkasınınki açılamaz).
 *   - Kendine mesaj gönderilemez. Pasif veya yasaklı hesaplar mesaj gönderemez ve alamaz.
 *   - Mesaj 1–2000 karakter. Kullanıcı başına 10 dakikada en fazla 20 mesaj (spam önlemi).
 *   - EMAIL_VERIFICATION_REQUIRED açıksa doğrulanmamış hesap mesaj gönderemez (ilan/başvuru ile aynı kural).
 *   - Metin her zaman htmlspecialchars ile basılır (XSS yok).
 */
class MessageController
{
    public function index(): void
    {
        $me = AuthMiddleware::requireAuth(false);
        View::render('messages/index', [
            'user'          => $me,
            'conversations' => Message::conversations((int)$me['id']),
        ]);
    }

    public function show(string $userId): void
    {
        $me = AuthMiddleware::requireAuth(false);
        $other = $this->otherUserOr404($me, $userId);

        Message::markThreadRead((int)$me['id'], (int)$other['id']);
        $this->renderThread($me, $other);
    }

    public function send(string $userId): void
    {
        $me = AuthMiddleware::requireAuth(false);
        $other = $this->otherUserOr404($me, $userId);
        $body = (string)($_POST['body'] ?? '');

        $error = $this->sendBlockReason($me, $other);
        $status = 403;
        if ($error === null) {
            $status = 422;
            $error = Message::validateBody($body);
        }
        if ($error === null) {
            $key = 'user:' . (int)$me['id'];
            if (($wait = RateLimit::retryAfter('message', $key)) > 0) {
                $status = 429;
                header('Retry-After: ' . $wait);
                $error = __('Kısa sürede çok fazla mesaj gönderdiniz. Lütfen {min} dakika sonra tekrar deneyin.', ['min' => (int)ceil($wait / 60)]);
            } else {
                RateLimit::hit('message', $key);
                Message::send((int)$me['id'], (int)$other['id'], $body);
                header('Location: /messages/' . (int)$other['id'] . '#latest');
                exit;
            }
        }

        http_response_code($status);
        $this->renderThread($me, $other, $error, $body);
    }

    /** Gönderme engeli varsa kullanıcıya gösterilecek açıklama, yoksa null */
    private function sendBlockReason(array $me, array $other): ?string
    {
        $fresh = User::find((int)$me['id']) ?? $me;
        if (($fresh['status'] ?? 'active') !== 'active') {
            return __('Hesabınız askıya alındığı için mesaj gönderemezsiniz.');
        }
        if (($other['status'] ?? 'active') !== 'active') {
            return __('Bu kullanıcının hesabı aktif değil. Şu anda mesaj alamıyor.');
        }
        if (!AuthMiddleware::emailVerifiedOrNotRequired($fresh)) {
            return __('Mesaj göndermek için önce e-posta adresinizi doğrulamanız gerekiyor. Doğrulama bağlantısını Hesap Ayarları sayfasından yeniden gönderebilirsiniz.');
        }
        return null;
    }

    private function renderThread(array $me, array $other, ?string $error = null, string $draft = ''): void
    {
        $block = $this->sendBlockReason($me, $other);
        View::render('messages/show', [
            'user'      => $me,
            'other'     => $other,
            'messages'  => Message::thread((int)$me['id'], (int)$other['id']),
            'canSend'   => $block === null,
            'blockText' => $block,
            'error'     => $error,
            'draft'     => $error !== null ? $draft : '',
            'maxLength' => Message::MAX_LENGTH,
        ]);
    }

    /** URL'deki kişi: bulunamazsa 404, kendisiyse gelen kutusuna döner */
    private function otherUserOr404(array $me, string $userId): array
    {
        $other = ctype_digit($userId) ? User::find((int)$userId) : null;
        if (!$other) {
            http_response_code(404);
            View::render('errors/404', [
                'path'   => '/messages/' . $userId,
                'reason' => __('Mesaj göndermek istediğiniz kullanıcı bulunamadı veya hesabı silinmiş olabilir.'),
            ]);
            exit;
        }
        if ((int)$other['id'] === (int)$me['id']) {
            header('Location: /messages');
            exit;
        }
        return $other;
    }
}
