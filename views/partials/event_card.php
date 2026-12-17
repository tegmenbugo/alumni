<?php
/**
 * Etkinlik kartı (Hafta 14): etkinlikler sayfası ve ana sayfa vitrini ortak kullanır.
 * Beklenen: $ev (Event::upcoming/past satırı). Kartın tamamı etkinlik sayfasına gider (stretched-link).
 */
include_once __DIR__ . '/ui_helpers.php';
$evDate      = ui_event_date($ev['starts_at']);
$evFormat    = ui_event_format($ev['format']);
$evCancelled = \App\Models\Event::isCancelled($ev);
$evPast      = \App\Models\Event::isPast($ev);
$evFull      = \App\Models\Event::isFull($ev);
$evSpots     = \App\Models\Event::spotsLeft($ev);
$evPlace     = $ev['format'] === 'online' ? __('Çevrim içi') : __place($ev['location']);
?>
<article class="event-card<?= ($evCancelled || $evPast) ? ' is-muted' : '' ?><?= $evCancelled ? ' is-cancelled' : '' ?>">
    <div class="event-date" aria-hidden="true">
        <span class="event-date-month"><?= htmlspecialchars($evDate['month_short']) ?></span>
        <span class="event-date-day"><?= htmlspecialchars($evDate['day']) ?></span>
        <span class="event-date-time"><?= htmlspecialchars($evDate['time']) ?></span>
    </div>
    <div class="flex-grow-1 min-w-0">
        <div class="d-flex flex-wrap gap-1 mb-2">
            <span class="badge tag tag-outline"><?= htmlspecialchars(ui_event_type($ev['event_type'])) ?></span>
            <?php if ($evCancelled): ?>
                <span class="badge tag tag-danger"><?= __('İptal edildi') ?></span>
            <?php elseif ($ev['going']): ?>
                <span class="badge tag tag-ok"><i class="bi bi-check2" aria-hidden="true"></i> <?= $evPast ? __('Katıldınız') : __('Katılıyorsunuz') ?></span>
            <?php elseif (!$evPast && $evFull): ?>
                <span class="badge tag tag-quiet"><?= __('Kontenjan doldu') ?></span>
            <?php endif; ?>
        </div>
        <h3 class="h6 fw-bold mb-2">
            <a class="event-title stretched-link" href="/events/<?= (int)$ev['id'] ?>"><?= htmlspecialchars(__field($ev, 'title')) ?></a>
        </h3>
        <div class="event-meta mb-1"><i class="bi bi-clock" aria-hidden="true"></i> <?= htmlspecialchars(ui_event_when($ev)) ?></div>
        <div class="event-meta mb-1 text-truncate"><i class="bi <?= $evFormat[0] ?>" aria-hidden="true"></i> <?= htmlspecialchars($evPlace) ?><?= $ev['format'] === 'hybrid' ? ' · ' . htmlspecialchars(__('Çevrim içi katılım da var')) : '' ?></div>
        <div class="event-meta">
            <i class="bi bi-people" aria-hidden="true"></i>
            <?= htmlspecialchars(__('{count} katılımcı', ['count' => $ev['attendee_count']])) ?>
            <?php if (!$evPast && !$evCancelled && $evSpots !== null && $evSpots > 0): ?>
                · <?= htmlspecialchars(__('{count} yer kaldı', ['count' => $evSpots])) ?>
            <?php endif; ?>
        </div>
    </div>
</article>
