<?php
/**
 * Ortak Site Alt Bilgisi (Footer) - Hafta 13 · Feedback 5c
 * Tüm sayfalarda aynı alt bilgi görünür (önceden her sayfada farklı bir metin vardı).
 * Ayrıca tüm POST formları için çift gönderim (double-submit) korumasını yükler (Feedback 3c).
 *
 * Kullanım: <?php include __DIR__ . '/../partials/footer.php'; ?>
 */
?>
<footer class="site-footer">
    <div class="container">
        <div class="row gy-4 align-items-start">
            <div class="col-md-5">
                <a href="/" class="d-inline-flex align-items-center text-decoration-none" style="gap: 10px; color: #1e3a8a;">
                    <?php $gateLogoHeight = 28; include __DIR__ . '/gate_logo.php'; ?>
                    <span class="fw-bold"><?= __('Alumni Tracking System') ?></span>
                </a>
                <p class="site-footer-muted mt-2 mb-0">
                    <?= __('İstanbul Üniversitesi öğrencileri ve mezunları için mezun ağı, iş ve staj ilanları portalı.') ?>

                </p>
            </div>
            <div class="col-6 col-md-3">
                <div class="site-footer-heading"><?= __('Portal') ?></div>
                <ul class="list-unstyled mb-0 d-grid gap-1">
                    <li><a href="/jobs"><?= __('Kariyer &amp; İlanlar') ?></a></li>
                    <li><a href="/users"><?= __('Mezun Rehberi') ?></a></li>
                    <li><a href="/about"><?= __('Hakkında') ?></a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <div class="site-footer-heading"><?= __('Proje') ?></div>
                <ul class="list-unstyled mb-0 d-grid gap-1">
                    <li><a href="/api/swagger"><?= __('REST API (Swagger)') ?></a></li>
                    <li><a href="https://github.com/tegmenbugo/alumni" target="_blank" rel="noopener"><?= __('GitHub Deposu ↗') ?></a></li>
                    <li class="site-footer-muted"><?= __('YBSB3001 Web Programming · Doç. Dr. Emre Akadal') ?></li>
                </ul>
            </div>
        </div>

        <div class="site-footer-bottom">
            <span><?= __('Designed &amp; Developed by') ?> <strong><?= __('Battal Buğra Karataş') ?></strong> · <a href="https://github.com/tegmenbugo" target="_blank" rel="noopener"><?= __('@tegmenbugo') ?></a></span>
            <span><i class="bi bi-rocket-takeoff" aria-hidden="true"></i> <?= __('DigitalOcean + Coolify · her push\'ta otomatik deploy') ?></span>
        </div>
        <?php include __DIR__ . '/disclaimer.php'; ?>
    </div>
</footer>
<style>
    .site-footer {
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        padding: 40px 0 24px;
        margin-top: 48px;
        color: #475569;
        font-size: 0.875rem;
    }
    .site-footer a { color: #334155; text-decoration: none; }
    .site-footer a:hover { color: #1e3a8a; text-decoration: underline; }
    .site-footer-heading {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #94a3b8;
        margin-bottom: 8px;
    }
    .site-footer-muted { color: #64748b; font-size: 0.8rem; }
    .site-footer-bottom {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 6px 24px;
        border-top: 1px solid #e2e8f0;
        margin-top: 28px;
        padding-top: 16px;
        font-size: 0.8rem;
        color: #64748b;
    }
</style>
<script>
/**
 * Çift Gönderim Koruması (Feedback 3c): Bir POST formu gönderildikten sonra ikinci tıklama
 * engellenir ve gönder butonu "işleniyor" durumuna geçer. Mailtrap gibi dış servis beklenirken
 * aynı ilanın/başvurunun iki kez kaydedilmesini önler.
 *   - Butonun yazısı data-loading-text ile özelleştirilebilir.
 *   - Kendi korumasını yapan formlar data-no-submit-guard ile hariç tutulur.
 *   - confirm() ile iptal edilen formlar etkilenmez (defaultPrevented kontrolü).
 */
(function () {
    if (window.__submitGuardInstalled) { return; }
    window.__submitGuardInstalled = true;

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) { return; }
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') { return; }
        if (form.hasAttribute('data-no-submit-guard')) { return; }

        if (form.dataset.submitting === '1') {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = '1';

        var buttons = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
        // Butonun name/value değeri gönderilsin diye devre dışı bırakma bir sonraki adımda yapılır
        setTimeout(function () {
            buttons.forEach(function (btn) {
                btn.disabled = true;
                if (btn.tagName === 'BUTTON' && (btn === event.submitter || buttons.length === 1)) {
                    btn.dataset.originalHtml = btn.innerHTML;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>' + (btn.dataset.loadingText || '<?= __js('İşleniyor...') ?>');
                }
            });
        }, 0);
    });

    // Tarayıcının "geri" tuşuyla önbellekten dönülürse formları tekrar kullanılabilir yap
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) { return; }
        document.querySelectorAll('form[data-submitting="1"]').forEach(function (form) {
            delete form.dataset.submitting;
            form.querySelectorAll('button, input[type="submit"]').forEach(function (btn) {
                btn.disabled = false;
                if (btn.dataset.originalHtml) { btn.innerHTML = btn.dataset.originalHtml; }
            });
        });
    });
})();
</script>
