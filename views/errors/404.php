<?php
/**
 * 404 Sayfa Bulunamadı (Hafta 07 · Hafta 14 geri bildirimiyle sitenin lacivert-altın diline uyarlandı)
 * Değişkenler: $path (istenen adres), $reason (gerekçe, isteğe bağlı)
 * Ana sayfaya otomatik yönlendirme JS sayacıyla yapılır ve "Durdur" ile durdurulabilir. JS kapalıysa
 * yalnızca <noscript> içindeki meta yenileme çalışır (önceden meta yenileme her durumda çalışıyordu,
 * bu yüzden "Durdur" sayfanın yönlenmesini engelleyemiyordu).
 */
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('404 - Sayfa Bulunamadı · Alumni Tracking System') ?></title>
    <meta name="robots" content="noindex">
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <noscript><meta http-equiv="refresh" content="7;url=/"></noscript>
    <?php include __DIR__ . '/../partials/error_styles.php'; ?>
</head>
<body>
    <?php $navbarId = 'error404Nav'; $langSwitchPathOnly = true; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="error-hero photo-band photo-band-even" style="--band-photo: url('/assets/img/hero-gate-mobile.jpg'); --band-pos: center 40%;">
        <div class="container">
            <span class="eyebrow"><?= __('Sayfa bulunamadı') ?></span>
            <div class="error-code" aria-hidden="true">4<span>0</span>4</div>
            <h1 class="error-title h3 mb-2"><?= __('Aradığınız Sayfa Mezun Olmuş Olabilir!') ?></h1>
            <p class="mb-0 opacity-75 small"><?= __('Talep edilen web sayfası bulunamadı veya taşındı.') ?></p>
        </div>
    </header>

    <main id="main" class="container pb-5">
        <div class="error-card p-4 p-md-5">
            <div class="error-note d-flex gap-3 mb-4" role="status">
                <i class="bi bi-compass error-note-icon" aria-hidden="true"></i>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold"><?= __('Ne oldu?') ?></div>
                    <div class="small text-secondary mt-1">
                        <?= !empty($reason) ? htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') : __('Bu adrese ait hiçbir yönlendirme kuralı veya sayfa bulunmamaktadır.') ?>
                    </div>
                    <?php if (!empty($path)): ?>
                        <div class="small text-muted mt-2 pt-2 border-top text-break">
                            <strong><?= __('İstenen adres:') ?></strong> <code><?= htmlspecialchars($path, ENT_QUOTES, 'UTF-8') ?></code>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between gap-2 p-3 bg-light rounded-3 mb-4 border" id="redirectBox">
                <span class="small text-secondary">
                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                    <strong id="timer">6</strong> <?= __('saniye içinde ana sayfaya otomatik yönlendiriliyorsunuz...') ?>
                </span>
                <button type="button" id="stopTimerBtn" class="btn btn-sm btn-outline-secondary flex-shrink-0"><?= __('Durdur') ?></button>
            </div>

            <h2 class="h6 fw-bold mb-3"><?= __('Geçerli Sayfalara Göz Atın:') ?></h2>
            <div class="row g-2 error-links">
                <div class="col-6 col-md-3"><a href="/"><i class="bi bi-house" aria-hidden="true"></i> <?= __('Ana Sayfa') ?></a></div>
                <div class="col-6 col-md-3"><a href="/jobs"><i class="bi bi-briefcase" aria-hidden="true"></i> <?= __('İlanlar') ?></a></div>
                <div class="col-6 col-md-3"><a href="/users"><i class="bi bi-people" aria-hidden="true"></i> <?= __('Mezunlar') ?></a></div>
                <div class="col-6 col-md-3"><a href="/events"><i class="bi bi-calendar-event" aria-hidden="true"></i> <?= __('Etkinlikler') ?></a></div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            let seconds = 6;
            const timerEl = document.getElementById('timer');
            const stopBtn = document.getElementById('stopTimerBtn');
            const interval = setInterval(function () {
                seconds--;
                if (timerEl) timerEl.textContent = seconds;
                if (seconds <= 0) {
                    clearInterval(interval);
                    window.location.href = '/';
                }
            }, 1000);
            stopBtn.addEventListener('click', function () {
                clearInterval(interval);
                stopBtn.textContent = '<?= __js('Durduruldu') ?>';
                stopBtn.disabled = true;
            });
        })();
    </script>
</body>
</html>
