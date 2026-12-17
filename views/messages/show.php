<?php
/**
 * Mesajlar · Bir kişiyle konuşma (Hafta 14): balonlar (sizin mesajlarınız sağda), altta yazma alanı.
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$messages  = $messages ?? [];
$meId      = (int)($user['id'] ?? 0);
$otherName = (string)($other['name'] ?? '');
$subtitle  = array_filter([ui_role_label($other['role'] ?? null), $other['company'] ?? null]);
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(__('{name} ile mesajlar · Alumni Tracking System', ['name' => $otherName])) ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #0f172a; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        .card-custom {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }
        .thread-head { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid #e2e8f0; }
        .thread-avatar {
            width: 42px;
            height: 42px;
            flex-shrink: 0;
            border-radius: 50%;
            border: 2px solid;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.82rem;
        }
        .thread-body {
            padding: 18px;
            background: #f8fafc;
            min-height: 260px;
            max-height: min(60vh, 560px);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .bubble {
            max-width: min(78%, 520px);
            padding: 10px 14px;
            border-radius: 16px;
            line-height: 1.45;
            overflow-wrap: anywhere;
            font-size: 0.94rem;
        }
        .bubble-in { align-self: flex-start; background: #ffffff; border: 1px solid #e2e8f0; border-bottom-left-radius: 4px; }
        .bubble-out { align-self: flex-end; background: var(--brand-navy); color: #ffffff; border-bottom-right-radius: 4px; }
        .bubble-text { white-space: pre-wrap; } /* satır sonları korunur (yalnızca mesaj metninde) */
        .bubble-meta { font-size: 0.7rem; margin-top: 4px; opacity: 0.7; white-space: nowrap; }
        .bubble-out .bubble-meta { text-align: right; }
        .day-sep { align-self: center; font-size: 0.72rem; color: #94a3b8; }
        .thread-form { padding: 14px 18px; border-top: 1px solid #e2e8f0; }
        .thread-form textarea { resize: vertical; min-height: 76px; }
    </style>
</head>
<body>

    <?php $navbarId = 'messageThreadNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <main id="main" class="container py-4 pb-5" style="max-width: 760px;">
        <a href="/messages" class="btn btn-link text-decoration-none px-0 mb-2"><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= __('Tüm mesajlar') ?></a>

        <section class="card card-custom overflow-hidden">
            <div class="thread-head">
                <span class="thread-avatar" style="<?= ui_avatar_style($otherName) ?>" aria-hidden="true"><?= htmlspecialchars(ui_initials($otherName)) ?></span>
                <div class="min-w-0 flex-grow-1">
                    <h1 class="h6 fw-bold mb-0 text-truncate"><?= htmlspecialchars($otherName) ?></h1>
                    <?php if ($subtitle): ?>
                        <div class="small text-muted text-truncate"><?= htmlspecialchars(implode(' · ', $subtitle)) ?></div>
                    <?php endif; ?>
                </div>
                <a href="/users/<?= (int)$other['id'] ?>" class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-person" aria-hidden="true"></i> <?= __('Profil') ?></a>
            </div>

            <div class="thread-body" id="threadBody" aria-live="polite">
                <?php if (!$messages): ?>
                    <p class="text-muted small text-center my-auto"><?= htmlspecialchars(__('{name} ile henüz yazışmadınız. Kendinizi kısaca tanıtıp sorunuzu yazabilirsiniz.', ['name' => $otherName])) ?></p>
                <?php endif; ?>
                <?php $lastDay = null; ?>
                <?php foreach ($messages as $i => $m): ?>
                    <?php
                        $mine = (int)$m['sender_id'] === $meId;
                        $day = \App\Core\Clock::format('Y-m-d', $m['created_at']); // UTC kayıt, İstanbul günü
                        $isLast = $i === array_key_last($messages);
                    ?>
                    <?php if ($day !== $lastDay): $lastDay = $day; ?>
                        <div class="day-sep"><?= $day === \App\Core\Clock::today() ? __('Bugün') : htmlspecialchars(date('d.m.Y', strtotime($day))) ?></div>
                    <?php endif; ?>
                    <div class="bubble <?= $mine ? 'bubble-out' : 'bubble-in' ?>"<?= $isLast ? ' id="latest"' : '' ?>>
                        <div class="bubble-text"><?= htmlspecialchars($m['body']) ?></div>
                        <div class="bubble-meta">
                            <?= htmlspecialchars(\App\Core\Clock::format('H:i', $m['created_at'])) ?>
                            <?php if ($mine): ?>
                                · <?= !empty($m['read_at']) ? __('Okundu') : __('Gönderildi') ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="thread-form">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-2 small mb-2" role="alert" data-persist><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if (!empty($canSend)): ?>
                    <form action="/messages/<?= (int)$other['id'] ?>" method="POST">
                        <?= \App\Core\Security::csrfField() ?>
                        <label for="messageBody" class="visually-hidden"><?= __('Mesajınız') ?></label>
                        <textarea id="messageBody" name="body" class="form-control" rows="3" maxlength="<?= (int)$maxLength ?>" required
                                  placeholder="<?= htmlspecialchars(__('{name} kişisine bir mesaj yazın…', ['name' => $otherName])) ?>"><?= htmlspecialchars($draft ?? '') ?></textarea>
                        <div class="d-flex justify-content-between align-items-center mt-2 gap-2">
                            <span class="small text-muted"><?= __('Hızlı gönder: Ctrl/⌘ + Enter') ?></span>
                            <button type="submit" class="btn btn-primary fw-semibold px-4"><i class="bi bi-send" aria-hidden="true"></i> <?= __('Gönder') ?></button>
                        </div>
                    </form>
                <?php elseif (empty($error)): ?>
                    <p class="small text-muted mb-0"><i class="bi bi-lock" aria-hidden="true"></i> <?= htmlspecialchars((string)$blockText) ?></p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Konuşma en son mesajdan başlar. Ctrl/Cmd + Enter ile gönderilir.
        (function () {
            var body = document.getElementById('threadBody');
            if (body) { body.scrollTop = body.scrollHeight; }
            var box = document.getElementById('messageBody');
            if (box) {
                box.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && box.value.trim() !== '') {
                        e.preventDefault();
                        box.form.requestSubmit ? box.form.requestSubmit() : box.form.submit();
                    }
                });
                if (window.location.hash === '#latest' || box.value !== '') { box.focus(); }
            }
        })();
    </script>
</body>
</html>
