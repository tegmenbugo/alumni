<?php
namespace App\Controllers;

use App\Core\Env;
use App\Core\View;
use App\Middlewares\AuthMiddleware;
use App\Models\Event;
use App\Models\User;

/**
 * EventController · Etkinlikler (Hafta 14)
 *
 *   GET  /events                     → Yaklaşan ve geçmiş etkinlikler (tür filtresi, "Katılacaklarım")
 *   GET  /events/new                 → Etkinlik oluşturma formu (akademisyen, admin)
 *   POST /events                     → Etkinlik oluştur
 *   GET  /events/{id}                → Etkinlik detayı, katılım butonu, katılımcılar
 *   GET  /events/{id}/edit           → Düzenleme formu (düzenleyen akademisyen, admin)
 *   POST /events/{id}/edit           → Etkinliği güncelle
 *   POST /events/{id}/cancel         → İptal et / yeniden etkinleştir
 *   POST /events/{id}/delete         → Sil
 *   POST /events/{id}/attend         → "Katılacağım"
 *   POST /events/{id}/leave          → Katılımı geri al
 *   GET  /events/{id}/calendar.ics   → Takvime ekle
 *
 * Kurallar (ddd.md Kural 9.17):
 *   - Etkinlik listesi ve detayı herkese açıktır. Katılımcı adları yalnızca giriş yapanlara gösterilir.
 *   - Çevrim içi katılım bağlantısı yalnızca katılımcılara ve etkinliği yönetebilenlere gösterilir.
 *   - Etkinliği akademisyen ve admin oluşturur. Düzenleme/iptal/silme: oluşturan akademisyen veya admin.
 *   - Katılım: giriş yapmış aktif hesap. İptal edilmiş, başlamış veya kontenjanı dolmuş etkinliğe kayıt olunamaz.
 *     Başlamamış etkinlikte katılım geri alınabilir.
 */
class EventController
{
    public function index(): void
    {
        $me = AuthMiddleware::user();
        $userId = $me ? (int)$me['id'] : null;
        $type = (string)($_GET['type'] ?? '');
        $filters = [
            'type' => isset(Event::TYPES[$type]) ? $type : '',
            'mine' => $me !== null && ($_GET['mine'] ?? '') === '1',
        ];

        View::render('events/index', [
            'user'      => $me,
            'filters'   => $filters,
            'upcoming'  => Event::upcoming($filters, $userId),
            'past'      => Event::past($filters, $userId),
            'canCreate' => Event::canCreate($this->freshUser($me)),
            'flash'     => $this->takeFlash(),
        ]);
    }

    public function show(string $id): void
    {
        $me = AuthMiddleware::user();
        $event = $this->eventOr404($id, $me);
        $fresh = $this->freshUser($me);
        $canManage = Event::canManage($event, $fresh);

        View::render('events/show', [
            'user'        => $me,
            'event'       => $event,
            'attendees'   => $me ? Event::attendees($event['id']) : [],
            'canManage'   => $canManage,
            'showLink'    => $canManage || $event['going'],
            'accountActive' => $fresh !== null && ($fresh['status'] ?? 'active') === 'active',
            'flash'       => $this->takeFlash(),
        ]);
    }

    public function create(): void
    {
        $me = $this->requireCreator();
        $this->renderForm($me, null, [
            'event_type' => 'meetup',
            'format'     => 'in_person',
        ]);
    }

    public function store(): void
    {
        $me = $this->requireCreator();
        $data = Event::normalize($_POST);
        $errors = Event::validate($data);
        if ($errors) {
            http_response_code(422);
            $this->renderForm($me, null, $data, $errors);
            return;
        }
        $id = Event::create($data, (int)$me['id']);
        $this->flash('success', __('Etkinlik yayınlandı.'));
        $this->redirect('/events/' . $id);
    }

    public function edit(string $id): void
    {
        [$me, $event] = $this->requireManager($id);
        $this->refusePast($event);
        $old = $event;
        $old['starts_at'] = self::inputDateTime($event['starts_at']);
        $old['ends_at'] = self::inputDateTime($event['ends_at']);
        $old['capacity'] = $event['capacity'] === null ? '' : (string)$event['capacity'];
        $this->renderForm($me, $event, $old);
    }

    public function update(string $id): void
    {
        [$me, $event] = $this->requireManager($id);
        $this->refusePast($event);
        $data = Event::normalize($_POST);
        $errors = Event::validate($data, $event);
        if ($errors) {
            http_response_code(422);
            $this->renderForm($me, $event, $data, $errors);
            return;
        }
        Event::update($event['id'], $data);
        $this->flash('success', __('Etkinlik güncellendi.'));
        $this->redirect('/events/' . $event['id']);
    }

    public function cancel(string $id): void
    {
        [, $event] = $this->requireManager($id);
        if (Event::isCancelled($event)) {
            if (Event::isPast($event)) {
                $this->flash('warning', __('Geçmiş bir etkinlik yeniden etkinleştirilemez.'));
            } else {
                Event::setStatus($event['id'], 'active');
                $this->flash('success', __('Etkinlik yeniden etkinleştirildi.'));
            }
        } else {
            Event::setStatus($event['id'], 'cancelled');
            $this->flash('info', __('Etkinlik iptal edildi. Etkinlik sayfası "İptal edildi" etiketiyle görünmeye devam eder.'));
        }
        $this->redirect('/events/' . $event['id']);
    }

    public function destroy(string $id): void
    {
        [, $event] = $this->requireManager($id);
        Event::delete($event['id']);
        $this->flash('success', __('"{title}" etkinliği silindi.', ['title' => $event['title']]));
        $this->redirect('/events');
    }

    public function attend(string $id): void
    {
        $me = AuthMiddleware::requireAuth(false);
        $event = $this->eventOr404($id, $me);
        $fresh = $this->freshUser($me);
        $back = '/events/' . $event['id'];

        if ($fresh === null || ($fresh['status'] ?? 'active') !== 'active') {
            $this->flash('danger', __('Hesabınız aktif olmadığı için etkinliklere kayıt olamazsınız.'));
        } elseif ($event['going']) {
            $this->flash('info', __('Bu etkinliğe zaten kayıtlısınız.'));
        } elseif (Event::isCancelled($event)) {
            $this->flash('warning', __('Bu etkinlik iptal edildi.'));
        } elseif (Event::hasStarted($event)) {
            $this->flash('warning', __('Bu etkinlik başladığı için kayıt kapandı.'));
        } elseif (!Event::attend($event['id'], (int)$me['id'])) {
            $this->flash('warning', __('Kontenjan doldu. Bu etkinliğe kayıt alınmıyor.'));
        } else {
            $this->flash('success', __('Kaydınız alındı. Takvime eklemeyi unutmayın.'));
        }
        $this->redirect($back);
    }

    public function leave(string $id): void
    {
        $me = AuthMiddleware::requireAuth(false);
        $event = $this->eventOr404($id, $me);
        if (Event::hasStarted($event)) {
            $this->flash('warning', __('Başlamış bir etkinlikte katılım geri alınamaz.'));
        } elseif ($event['going']) {
            Event::leave($event['id'], (int)$me['id']);
            $this->flash('info', __('Katılımınızı geri aldınız.'));
        }
        $this->redirect('/events/' . $event['id']);
    }

    public function calendar(string $id): void
    {
        $me = AuthMiddleware::user();
        $event = $this->eventOr404($id, $me);
        $includeUrl = $event['going'] || Event::canManage($event, $this->freshUser($me));
        $ics = Event::toIcs($event, self::baseUrl() . '/events/' . $event['id'], $includeUrl);

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="etkinlik-' . $event['id'] . '.ics"');
        header('Cache-Control: no-store');
        echo $ics;
        exit;
    }

    // ------------------------------------------------------------------

    private function renderForm(array $me, ?array $event, array $old, array $errors = []): void
    {
        View::render('events/form', [
            'user'   => $me,
            'event'  => $event,
            'old'    => $old,
            'errors' => $errors,
            'minStart' => self::inputDateTime(Event::now()),
        ]);
    }

    /** Oturumdaki rol veya durum eski olabilir: yetki kararı veritabanındaki güncel kayıtla verilir */
    private function freshUser(?array $me): ?array
    {
        return $me ? (User::find((int)$me['id']) ?? null) : null;
    }

    private function requireCreator(): array
    {
        $me = AuthMiddleware::requireAuth(false);
        $fresh = $this->freshUser($me);
        if (!Event::canCreate($fresh)) {
            AuthMiddleware::denyForbidden(
                __('Etkinlik oluşturma yetkisi akademisyenlere ve site yöneticilerine aittir.'),
                ['faculty', 'admin'],
                false
            );
        }
        return $fresh;
    }

    /** @return array{0: array, 1: array} [kullanıcı, etkinlik] */
    private function requireManager(string $id): array
    {
        $me = AuthMiddleware::requireAuth(false);
        $event = $this->eventOr404($id, $me);
        $fresh = $this->freshUser($me);
        if (!Event::canManage($event, $fresh)) {
            AuthMiddleware::denyForbidden(
                __('Bu etkinliği yalnızca oluşturan akademisyen veya site yöneticisi değiştirebilir.'),
                ['faculty', 'admin'],
                false
            );
        }
        return [$fresh, $event];
    }

    /** Bitmiş etkinlik düzenlenemez: etkinlik sayfasına uyarıyla döner */
    private function refusePast(array $event): void
    {
        if (Event::isPast($event)) {
            $this->flash('warning', __('Bitmiş bir etkinlik düzenlenemez.'));
            $this->redirect('/events/' . $event['id']);
        }
    }

    private function eventOr404(string $id, ?array $me): array
    {
        $event = ctype_digit($id) ? Event::find((int)$id, $me ? (int)$me['id'] : null) : null;
        if (!$event) {
            http_response_code(404);
            View::render('errors/404', [
                'path'   => '/events/' . $id,
                'reason' => __('Aradığınız etkinlik bulunamadı veya kaldırılmış olabilir.'),
            ]);
            exit;
        }
        return $event;
    }

    /** "2027-01-14 13:00:00" -> "2027-01-14T13:00" (datetime-local alanı için) */
    private static function inputDateTime(?string $value): string
    {
        return $value ? str_replace(' ', 'T', substr($value, 0, 16)) : '';
    }

    private function flash(string $type, string $text): void
    {
        AuthMiddleware::startSession();
        $_SESSION['event_flash'] = ['type' => $type, 'text' => $text];
    }

    private function takeFlash(): ?array
    {
        AuthMiddleware::startSession();
        $flash = $_SESSION['event_flash'] ?? null;
        unset($_SESSION['event_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }

    /** Sitenin mutlak adresi: APP_URL, tanımlı değilse isteğin adresi */
    private static function baseUrl(): string
    {
        $appUrl = rtrim((string)Env::get('APP_URL', ''), '/');
        if ($appUrl !== '') {
            return $appUrl;
        }
        $https = (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return ($https ? 'https' : 'http') . '://' . $host;
    }
}
