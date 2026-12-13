<?php
/**
 * Mesajlar · Gelen kutusu (Hafta 14): yazışılan her kişi için son mesaj, en yeni konuşma üstte.
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$conversations = $conversations ?? [];
$totalUnread = array_sum(array_column($conversations, 'unread'));
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Mesajlar · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #0f172a; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        .page-header {
            background: var(--brand-hero);
            color: #ffffff;
            padding: 36px 0 54px;
            border-radius: 0 0 24px 24px;
            margin-bottom: -28px;
        }
        .card-custom {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }
        .conv-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 18px;
            color: inherit;
            text-decoration: none;
            border-bottom: 1px solid #f1f5f9;
        }
        .conv-item:last-child { border-bottom: 0; }
        .conv-item:hover { background: #f8fafc; }
        .conv-item.is-unread .conv-name { color: var(--brand-navy); }
        .conv-item.is-unread .conv-snippet { color: #0f172a; font-weight: 600; }
        .conv-avatar {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            border-radius: 50%;
            border: 2px solid;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
        }
        .conv-snippet { color: #64748b; font-size: 0.88rem; }
        .conv-time { color: #94a3b8; font-size: 0.75rem; white-space: nowrap; }
        .unread-pill { background: var(--brand-navy); color: #fff; border-radius: 999px; font-size: 0.7rem; font-weight: 700; padding: 2px 8px; }
    </style>
</head>
<body>

    <?php $navbarId = 'messagesNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="page-header">
        <div class="container" style="max-width: 760px;">
            <h1 class="h2 fw-bold mb-1"><i class="bi bi-chat-dots" aria-hidden="true"></i> <?= __('Mesajlar') ?></h1>
            <p class="mb-0 opacity-75 small">
                <?= $totalUnread > 0
                    ? htmlspecialchars(__('{count} okunmamış mesajınız var.', ['count' => $totalUnread]))
                    : __('Mezunlar, öğrenciler ve akademisyenlerle site içinden yazışın.') ?>
            </p>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2; max-width: 760px;">
        <section class="card card-custom overflow-hidden" aria-label="<?= __('Konuşmalar') ?>">
            <?php if (!$conversations): ?>
                <div class="text-center p-5">
                    <i class="bi bi-chat-square-text fs-1 text-muted" aria-hidden="true"></i>
                    <h2 class="h5 fw-bold mt-3"><?= __('Henüz mesajınız yok') ?></h2>
                    <p class="text-muted small mb-4"><?= __('Mezun rehberinden birinin profilini açıp "Mesaj Gönder" ile ilk mesajınızı yazabilirsiniz.') ?></p>
                    <a href="/users" class="btn btn-primary fw-semibold"><i class="bi bi-people" aria-hidden="true"></i> <?= __('Mezun Rehberi') ?></a>
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $c): ?>
                    <a class="conv-item<?= $c['unread'] > 0 ? ' is-unread' : '' ?>" href="/messages/<?= (int)$c['other_id'] ?>">
                        <span class="conv-avatar" style="<?= ui_avatar_style($c['other_name']) ?>" aria-hidden="true"><?= htmlspecialchars(ui_initials($c['other_name'])) ?></span>
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-flex justify-content-between align-items-baseline gap-2">
                                <span class="conv-name fw-bold text-truncate"><?= htmlspecialchars($c['other_name']) ?></span>
                                <span class="conv-time"><?= htmlspecialchars(ui_message_time($c['last_at'])) ?></span>
                            </span>
                            <span class="d-flex justify-content-between align-items-center gap-2">
                                <span class="conv-snippet text-truncate">
                                    <?php if ($c['last_from_me']): ?><span class="text-muted"><?= __('Siz:') ?></span> <?php endif; ?><?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/u', ' ', $c['last_body']), 0, 120, '…')) ?>
                                </span>
                                <?php if ($c['unread'] > 0): ?>
                                    <span class="unread-pill" aria-label="<?= htmlspecialchars(__('{count} okunmamış', ['count' => $c['unread']])) ?>"><?= (int)$c['unread'] ?></span>
                                <?php endif; ?>
                            </span>
                        </span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
