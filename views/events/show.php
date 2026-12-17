<?php
/**
 * Etkinlik detayı (Hafta 14): açıklama, zaman/yer, katılım ("Katılacağım"), takvime ekleme,
 * katılımcılar (yalnızca giriş yapanlara) ve düzenleyici için yönetim.
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
use App\Models\Event;

$isCancelled = Event::isCancelled($event);
$isPast      = Event::isPast($event);
$hasStarted  = Event::hasStarted($event);
$isFull      = Event::isFull($event);
$spotsLeft   = Event::spotsLeft($event);
$format      = ui_event_format($event['format']);
$place       = $event['format'] === 'online' ? __('Çevrim içi') : __place($event['location']);
$attendees   = $attendees ?? [];
$selfUrl     = '/events/' . (int)$event['id'];
$maxShown    = 24;
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(__field($event, 'title')) ?> <?= __('· Etkinlikler') ?></title>
    <meta name="description" content="<?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/u', ' ', __field($event, 'description')), 0, 160, '…')) ?>">
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #1e293b; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        .event-header {
            background: var(--brand-hero);
            color: #ffffff;
            padding: 46px 0 70px;
            border-radius: 0 0 24px 24px;
        }
        .event-header .event-date { width: 76px; background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.25); }
        .event-header .event-date-day { font-size: 2.1rem; }
        .card-custom {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
        }
        .detail-grid dt { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #64748b; margin-bottom: 2px; }
        .detail-grid dd { margin-bottom: 14px; font-weight: 600; color: #0f172a; }
        .rsvp-count { font-family: var(--font-display); font-size: 2.2rem; font-weight: 600; color: var(--brand-navy); line-height: 1; }
        .capacity-bar { height: 6px; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
        .capacity-bar > span { display: block; height: 100%; background: var(--brand-gold); border-radius: 999px; }
        .attendee {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 4px 10px 4px 4px; border-radius: 999px;
            border: 1px solid #e2e8f0; background: #fff;
            color: #0f172a; font-size: 0.82rem; font-weight: 600; text-decoration: none;
        }
        .attendee:hover { border-color: var(--brand-navy); color: var(--brand-navy); }
        .attendee-avatar {
            width: 26px; height: 26px; border-radius: 50%; border: 2px solid;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.62rem; font-weight: 800;
        }
        .online-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; }
    </style>
</head>
<body>

    <?php
        $navbarId = 'eventShowNav';
        $extraActions = '<a href="/events" class="btn btn-outline-secondary btn-sm">' . __('← Tüm Etkinlikler') . '</a>';
        include __DIR__ . '/../partials/navbar.php';
        $date = ui_event_date($event['starts_at']);
    ?>

    <header class="event-header photo-band" style="--band-photo: url('/assets/img/hero-courtyard-mobile.jpg'); --band-pos: center 40%;">
        <div class="container">
            <?php $crumbs = [[__('Ana Sayfa'), '/'], [__('Etkinlikler'), '/events'], [__field($event, 'title'), null]]; include __DIR__ . '/../partials/breadcrumb.php'; ?>
            <div class="d-flex gap-3 align-items-start mt-3">
                <div class="event-date d-none d-sm-block" aria-hidden="true">
                    <span class="event-date-month"><?= htmlspecialchars($date['month_short']) ?></span>
                    <span class="event-date-day"><?= htmlspecialchars($date['day']) ?></span>
                    <span class="event-date-time"><?= htmlspecialchars($date['time']) ?></span>
                </div>
                <div class="min-w-0">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge tag tag-gold"><?= htmlspecialchars(ui_event_type($event['event_type'])) ?></span>
                        <?php if ($isCancelled): ?>
                            <span class="badge tag tag-danger"><?= __('İptal edildi') ?></span>
                        <?php elseif ($isPast): ?>
                            <span class="badge tag tag-quiet text-white-50"><?= __('Sona erdi') ?></span>
                        <?php endif; ?>
                    </div>
                    <h1 class="h2 fw-bold mb-2"><?= htmlspecialchars(__field($event, 'title')) ?></h1>
                    <p class="mb-1 opacity-75 small"><i class="bi bi-clock" aria-hidden="true"></i> <?= htmlspecialchars(ui_event_when($event)) ?></p>
                    <p class="mb-0 opacity-75 small"><i class="bi <?= $format[0] ?>" aria-hidden="true"></i> <?= htmlspecialchars($place) ?><?= $event['format'] === 'hybrid' ? ' · ' . htmlspecialchars(__('Çevrim içi katılım da var')) : '' ?></p>
                </div>
            </div>
        </div>
    </header>

    <main id="main" class="container mb-5" style="margin-top: -35px; position: relative; z-index: 2;">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
                <?= htmlspecialchars($flash['text']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Sağ kolon (mobilde üstte): katılım -->
            <div class="col-lg-4 order-lg-2">
                <section class="card card-custom p-4 mb-4" id="rsvp" aria-labelledby="rsvpTitle">
                    <h2 id="rsvpTitle" class="visually-hidden"><?= __('Katılım') ?></h2>
                    <div class="d-flex align-items-end gap-2 mb-2">
                        <span class="rsvp-count"><?= (int)$event['attendee_count'] ?></span>
                        <span class="text-muted small pb-1"><?= $isPast ? __('kişi katıldı') : __('kişi katılacak') ?></span>
                    </div>
                    <?php if ($event['capacity'] !== null): ?>
                        <?php $pct = min(100, (int)round($event['attendee_count'] * 100 / max(1, $event['capacity']))); ?>
                        <div class="capacity-bar mb-1" role="img" aria-label="<?= htmlspecialchars(__('Kontenjanın %{pct} kadarı doldu', ['pct' => $pct])) ?>"><span style="width: <?= $pct ?>%"></span></div>
                        <p class="small text-muted mb-3">
                            <?= htmlspecialchars(__('Kontenjan: {capacity} kişi', ['capacity' => $event['capacity']])) ?>
                            <?php if (!$isPast && !$isCancelled): ?> · <?= $isFull ? __('Doldu') : htmlspecialchars(__('{count} yer kaldı', ['count' => $spotsLeft])) ?><?php endif; ?>
                        </p>
                    <?php else: ?>
                        <p class="small text-muted mb-3"><?= __('Kontenjan sınırı yok') ?></p>
                    <?php endif; ?>

                    <?php if ($isCancelled): ?>
                        <div class="alert alert-danger small mb-3"><i class="bi bi-x-octagon" aria-hidden="true"></i> <?= __('Bu etkinlik iptal edildi.') ?></div>
                    <?php elseif ($isPast): ?>
                        <p class="small mb-3 text-muted"><i class="bi bi-flag" aria-hidden="true"></i> <?= $event['going'] ? __('Bu etkinliğe katıldınız.') : __('Bu etkinlik sona erdi.') ?></p>
                    <?php elseif ($hasStarted): ?>
                        <p class="small mb-3 text-muted"><i class="bi bi-hourglass-split" aria-hidden="true"></i> <?= __('Etkinlik başladı, kayıt kapandı.') ?></p>
                    <?php elseif (empty($user)): ?>
                        <a href="/login?from=<?= rawurlencode($selfUrl) ?>" class="btn btn-primary w-100 fw-semibold mb-3"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> <?= __('Katılmak için giriş yapın') ?></a>
                    <?php elseif (empty($accountActive)): ?>
                        <p class="small mb-3 text-danger"><?= __('Hesabınız aktif olmadığı için etkinliklere kayıt olamazsınız.') ?></p>
                    <?php elseif ($event['going']): ?>
                        <div class="alert alert-success small mb-2"><i class="bi bi-check-circle" aria-hidden="true"></i> <?= __('Kaydınız alındı. Görüşmek üzere!') ?></div>
                        <form action="<?= $selfUrl ?>/leave" method="POST" class="mb-3">
                            <?= \App\Core\Security::csrfField() ?>
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100"><?= __('Katılımı geri al') ?></button>
                        </form>
                    <?php elseif ($isFull): ?>
                        <button type="button" class="btn btn-secondary w-100 fw-semibold mb-3" disabled><?= __('Kontenjan doldu') ?></button>
                    <?php else: ?>
                        <form action="<?= $selfUrl ?>/attend" method="POST" class="mb-3">
                            <?= \App\Core\Security::csrfField() ?>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold"><i class="bi bi-calendar-check" aria-hidden="true"></i> <?= __('Katılacağım') ?></button>
                        </form>
                    <?php endif; ?>

                    <?php if (!$isCancelled && !$isPast): ?>
                        <a href="<?= $selfUrl ?>/calendar.ics" class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-calendar-plus" aria-hidden="true"></i> <?= __('Takvime ekle (.ics)') ?></a>
                    <?php endif; ?>
                </section>

                <?php if (!empty($canManage)): ?>
                    <section class="card card-custom p-4 mb-4" aria-labelledby="manageTitle">
                        <h2 id="manageTitle" class="h6 fw-bold mb-3"><i class="bi bi-sliders" aria-hidden="true"></i> <?= __('Etkinliği Yönet') ?></h2>
                        <div class="d-grid gap-2">
                            <?php if (!$isPast): ?>
                                <a href="<?= $selfUrl ?>/edit" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil" aria-hidden="true"></i> <?= __('Düzenle') ?></a>
                            <?php endif; ?>
                            <?php if (!$isPast): ?>
                                    <form action="<?= $selfUrl ?>/cancel" method="POST" onsubmit="return confirm(<?= htmlspecialchars(json_encode($isCancelled ? __('Etkinlik yeniden etkinleştirilsin mi?') : __('Etkinlik iptal edilsin mi? Katılımcılar sayfada "İptal edildi" etiketini görür.'), JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>);">
                                        <?= \App\Core\Security::csrfField() ?>
                                        <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                                            <?= $isCancelled ? '<i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> ' . __('Yeniden etkinleştir') : '<i class="bi bi-x-circle" aria-hidden="true"></i> ' . __('İptal et') ?>
                                        </button>
                                    </form>
                            <?php endif; ?>
                            <form action="<?= $selfUrl ?>/delete" method="POST" onsubmit="return confirm(<?= htmlspecialchars(json_encode(__('Etkinlik ve tüm katılım kayıtları kalıcı olarak silinsin mi? Bu işlem geri alınamaz.'), JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>);">
                                <?= \App\Core\Security::csrfField() ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-trash" aria-hidden="true"></i> <?= __('Sil') ?></button>
                            </form>
                        </div>
                    </section>
                <?php endif; ?>
            </div>

            <!-- Sol kolon: ayrıntılar -->
            <div class="col-lg-8 order-lg-1">
                <section class="card card-custom p-4 mb-4" aria-labelledby="aboutTitle">
                    <h2 id="aboutTitle" class="h5 fw-bold mb-3 text-secondary"><i class="bi bi-card-text" aria-hidden="true"></i> <?= __('Etkinlik Hakkında') ?></h2>
                    <p class="text-secondary lh-lg mb-4" style="white-space: pre-line;"><?= htmlspecialchars(trim(__field($event, 'description'))) ?></p>

                    <dl class="row detail-grid p-3 bg-light rounded-3 border mb-0 mx-0">
                        <div class="col-sm-6">
                            <dt><?= __('Tarih ve Saat') ?></dt>
                            <dd><?= htmlspecialchars(ui_event_when($event)) ?></dd>
                        </div>
                        <div class="col-sm-6">
                            <dt><?= __('Katılım Biçimi') ?></dt>
                            <dd><i class="bi <?= $format[0] ?>" aria-hidden="true"></i> <?= htmlspecialchars($format[1]) ?></dd>
                        </div>
                        <?php if ($event['format'] !== 'online'): ?>
                            <div class="col-sm-6">
                                <dt><?= __('Yer') ?></dt>
                                <dd><?= htmlspecialchars(__place($event['location'])) ?></dd>
                            </div>
                        <?php endif; ?>
                        <div class="col-sm-6">
                            <dt><?= __('Düzenleyen') ?></dt>
                            <dd>
                                <?php if (!empty($event['organizer_name'])): ?>
                                    <a href="/users/<?= (int)$event['created_by_user_id'] ?>" class="text-decoration-none"><?= htmlspecialchars($event['organizer_name']) ?></a>
                                <?php else: ?>
                                    <?= __('Mezun Ağı') ?>
                                <?php endif; ?>
                            </dd>
                        </div>
                    </dl>

                    <?php if ($event['format'] !== 'in_person' && !$isCancelled && !$isPast): ?>
                        <div class="online-box p-3 mt-3 small">
                            <?php if (!empty($showLink) && !empty($event['online_url'])): ?>
                                <div class="fw-semibold mb-1"><i class="bi bi-camera-video" aria-hidden="true"></i> <?= __('Çevrim içi katılım bağlantısı') ?></div>
                                <a href="<?= htmlspecialchars($event['online_url']) ?>" target="_blank" rel="noopener noreferrer nofollow" class="text-break"><?= htmlspecialchars($event['online_url']) ?></a>
                            <?php else: ?>
                                <i class="bi bi-lock" aria-hidden="true"></i> <?= __('Çevrim içi katılım bağlantısı, etkinliğe kayıt olanlara bu sayfada gösterilir.') ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="card card-custom p-4" aria-labelledby="attendeesTitle">
                    <h2 id="attendeesTitle" class="h5 fw-bold mb-3 text-secondary"><i class="bi bi-people" aria-hidden="true"></i> <?= __('Katılımcılar') ?> <span class="text-muted fw-normal">(<?= (int)$event['attendee_count'] ?>)</span></h2>
                    <?php if (empty($user)): ?>
                        <p class="text-muted small mb-0"><i class="bi bi-lock" aria-hidden="true"></i> <?= __('Katılımcıların adlarını görmek için giriş yapın.') ?></p>
                    <?php elseif (!$attendees): ?>
                        <p class="text-muted small mb-0"><?= $isPast ? __('Bu etkinliğe kayıtlı katılımcı yoktu.') : __('Henüz kimse kayıt olmadı. İlk katılan siz olun!') ?></p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach (array_slice($attendees, 0, $maxShown) as $a): ?>
                                <a class="attendee" href="/users/<?= (int)$a['id'] ?>">
                                    <span class="attendee-avatar" style="<?= ui_avatar_style($a['name']) ?>" aria-hidden="true"><?= htmlspecialchars(ui_initials($a['name'])) ?></span>
                                    <?= htmlspecialchars($a['name']) ?>
                                </a>
                            <?php endforeach; ?>
                            <?php if (count($attendees) > $maxShown): ?>
                                <span class="attendee text-muted"><?= htmlspecialchars(__('ve {count} kişi daha', ['count' => count($attendees) - $maxShown])) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
