<?php
namespace App\Controllers;

use App\Core\Paginator;
use App\Core\View;
use App\Middlewares\AuthMiddleware;
use App\Models\Announcement;
use App\Models\User;

/**
 * AnnouncementController · Duyurular (Hafta 14)
 *
 *   GET  /announcements               → Duyurular (sabitlenenler önce; kategori filtresi, arama, sayfalama)
 *   GET  /announcements/new           → Yayınlama formu (akademisyen, admin)
 *   POST /announcements               → Duyuru yayınla
 *   GET  /announcements/{id}          → Duyuru
 *   GET  /announcements/{id}/edit     → Düzenleme formu (yazan akademisyen, admin)
 *   POST /announcements/{id}/edit     → Güncelle
 *   POST /announcements/{id}/pin      → Sabitle / sabitlemeyi kaldır
 *   POST /announcements/{id}/delete   → Sil
 *
 * Kurallar (ddd.md Kural 9.19): duyurular herkese açıktır. Akademisyen ve admin yayınlar; düzenleme,
 * sabitleme ve silme yazan akademisyen veya admin. Metin düz metindir (htmlspecialchars), bağlantı yalnızca http(s).
 */
class AnnouncementController
{
    public function index(): void
    {
        $me = AuthMiddleware::user();
        $category = (string)($_GET['category'] ?? '');
        $filters = [
            'category' => isset(Announcement::CATEGORIES[$category]) ? $category : '',
            'q'        => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
        ];
        $pager = Paginator::paginate(Announcement::all($filters), 10);

        View::render('announcements/index', [
            'user'          => $me,
            'filters'       => $filters,
            'announcements' => $pager['items'],
            'pager'         => $pager,
            'canCreate'     => Announcement::canCreate($this->freshUser($me)),
            'flash'         => $this->takeFlash(),
        ]);
    }

    public function show(string $id): void
    {
        $me = AuthMiddleware::user();
        $announcement = $this->announcementOr404($id);
        View::render('announcements/show', [
            'user'         => $me,
            'announcement' => $announcement,
            'canManage'    => Announcement::canManage($announcement, $this->freshUser($me)),
            'flash'        => $this->takeFlash(),
        ]);
    }

    public function create(): void
    {
        $me = $this->requireCreator();
        $this->renderForm($me, null, ['category' => 'general']);
    }

    public function store(): void
    {
        $me = $this->requireCreator();
        $data = Announcement::normalize($_POST);
        $errors = Announcement::validate($data);
        if ($errors) {
            http_response_code(422);
            $this->renderForm($me, null, $data, $errors);
            return;
        }
        $id = Announcement::create($data, (int)$me['id']);
        $this->flash('success', __('Duyuru yayınlandı.'));
        $this->redirect('/announcements/' . $id);
    }

    public function edit(string $id): void
    {
        [$me, $announcement] = $this->requireManager($id);
        $this->renderForm($me, $announcement, $announcement);
    }

    public function update(string $id): void
    {
        [$me, $announcement] = $this->requireManager($id);
        $data = Announcement::normalize($_POST);
        $errors = Announcement::validate($data);
        if ($errors) {
            http_response_code(422);
            $this->renderForm($me, $announcement, $data, $errors);
            return;
        }
        Announcement::update($announcement['id'], $data);
        $this->flash('success', __('Duyuru güncellendi.'));
        $this->redirect('/announcements/' . $announcement['id']);
    }

    public function pin(string $id): void
    {
        [, $announcement] = $this->requireManager($id);
        $pin = !$announcement['is_pinned'];
        Announcement::setPinned($announcement['id'], $pin);
        $this->flash('success', $pin ? __('Duyuru sabitlendi. Listede ve ana sayfada en üstte görünür.') : __('Duyurunun sabitlemesi kaldırıldı.'));
        $this->redirect('/announcements/' . $announcement['id']);
    }

    public function destroy(string $id): void
    {
        [, $announcement] = $this->requireManager($id);
        Announcement::delete($announcement['id']);
        $this->flash('success', __('"{title}" duyurusu silindi.', ['title' => $announcement['title']]));
        $this->redirect('/announcements');
    }

    // ------------------------------------------------------------------

    private function renderForm(array $me, ?array $announcement, array $old, array $errors = []): void
    {
        View::render('announcements/form', [
            'user'         => $me,
            'announcement' => $announcement,
            'old'          => $old,
            'errors'       => $errors,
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
        if (!Announcement::canCreate($fresh)) {
            AuthMiddleware::denyForbidden(
                __('Duyuru yayınlama yetkisi akademisyenlere ve site yöneticilerine aittir.'),
                ['faculty', 'admin'],
                false
            );
        }
        return $fresh;
    }

    /** @return array{0: array, 1: array} [kullanıcı, duyuru] */
    private function requireManager(string $id): array
    {
        $me = AuthMiddleware::requireAuth(false);
        $announcement = $this->announcementOr404($id);
        $fresh = $this->freshUser($me);
        if (!Announcement::canManage($announcement, $fresh)) {
            AuthMiddleware::denyForbidden(
                __('Bu duyuruyu yalnızca yazan akademisyen veya site yöneticisi değiştirebilir.'),
                ['faculty', 'admin'],
                false
            );
        }
        return [$fresh, $announcement];
    }

    private function announcementOr404(string $id): array
    {
        $announcement = ctype_digit($id) ? Announcement::find((int)$id) : null;
        if (!$announcement) {
            http_response_code(404);
            View::render('errors/404', [
                'path'   => '/announcements/' . $id,
                'reason' => __('Aradığınız duyuru bulunamadı veya kaldırılmış olabilir.'),
            ]);
            exit;
        }
        return $announcement;
    }

    private function flash(string $type, string $text): void
    {
        AuthMiddleware::startSession();
        $_SESSION['announcement_flash'] = ['type' => $type, 'text' => $text];
    }

    private function takeFlash(): ?array
    {
        AuthMiddleware::startSession();
        $flash = $_SESSION['announcement_flash'] ?? null;
        unset($_SESSION['announcement_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}
