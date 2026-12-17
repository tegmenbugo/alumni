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
                    <li><a href="/events"><?= __('Etkinlikler') ?></a></li>
                    <li><a href="/announcements"><?= __('Duyurular') ?></a></li>
                    <li><a href="/users"><?= __('Mezun Rehberi') ?></a></li>
                    <li><a href="/about"><?= __('Hakkında') ?></a></li>
                    <li><a href="/privacy"><?= __('Gizlilik') ?></a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <div class="site-footer-heading"><?= __('Proje') ?></div>
                <ul class="list-unstyled mb-0 d-grid gap-1">
                    <li><a href="/api/swagger"><?= __('REST API (Swagger)') ?></a></li>
                    <li><a href="https://github.com/tegmenbugo/alumni" target="_blank" rel="noopener"><?= __('GitHub Deposu ↗') ?></a></li>
                    <!-- Hafta 14 geri bildirim: hata bildirimi ve öneriler GitHub Issues'a (e-posta adresi açığa çıkmaz) -->
                    <li><a href="https://github.com/tegmenbugo/alumni/issues/new" target="_blank" rel="noopener"><i class="bi bi-bug" aria-hidden="true"></i> <?= __('Hata Bildir / Öneri ↗') ?></a></li>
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
 * Başarı bildirimleri 5 saniye sonra yumuşakça kapanır (Hafta 14 geri bildirim).
 * Yalnızca kapatılabilir yeşil uyarılar (.alert-success.alert-dismissible); hata ve uyarılar sabit kalır.
 * Fare üzerindeyken kapanmaz; data-persist taşıyan uyarılar hariçtir.
 */
(function () {
    if (window.__autoDismissInstalled) { return; }
    window.__autoDismissInstalled = true;
    window.addEventListener('load', function () {
        if (!window.bootstrap || !window.bootstrap.Alert) { return; }
        document.querySelectorAll('.alert-success.alert-dismissible:not([data-persist])').forEach(function (el) {
            var hovered = false, due = false;
            el.addEventListener('mouseenter', function () { hovered = true; });
            el.addEventListener('mouseleave', function () { hovered = false; if (due) { close(); } });
            function close() { window.bootstrap.Alert.getOrCreateInstance(el).close(); }
            setTimeout(function () { due = true; if (!hovered) { close(); } }, 5000);
        });
    });
})();
</script>
<script>
/**
 * Onay Penceresi (Hafta 14 geri bildirim): data-confirm="Mesaj" taşıyan formlar, tarayıcının gri
 * confirm() kutusu yerine sitenin tasarımındaki Bootstrap modalıyla onay ister.
 *   - data-confirm-ok: onay butonunun yazısı (varsayılan "Onayla"), buton kırmızıdır (tehlikeli işlem).
 *   - Yakalama (capture) aşamasında çalışır; onaylanmamış gönderim çift gönderim korumasına ulaşmaz.
 */
(function () {
    if (window.__confirmModalInstalled) { return; }
    window.__confirmModalInstalled = true;

    var modalEl = null, okBtn = null, bodyEl = null, pending = null;

    function ensureModal() {
        if (modalEl) { return; }
        modalEl = document.createElement('div');
        modalEl.className = 'modal fade';
        modalEl.tabIndex = -1;
        modalEl.setAttribute('aria-hidden', 'true');
        modalEl.innerHTML =
            '<div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow rounded-4">' +
            '<div class="modal-body p-4">' +
            '<div class="d-flex gap-3 align-items-start">' +
            '<span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger flex-shrink-0" style="width:44px;height:44px;font-size:1.25rem;"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>' +
            '<div><h2 class="h6 fw-bold mb-1"><?= __js('Emin misiniz?') ?></h2><p class="small text-muted mb-0" data-confirm-body></p></div>' +
            '</div></div>' +
            '<div class="modal-footer border-0 pt-0 px-4 pb-4">' +
            '<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= __js('Vazgeç') ?></button>' +
            '<button type="button" class="btn btn-danger fw-semibold" data-confirm-ok></button>' +
            '</div></div></div>';
        document.body.appendChild(modalEl);
        bodyEl = modalEl.querySelector('[data-confirm-body]');
        okBtn = modalEl.querySelector('[data-confirm-ok]');
        okBtn.addEventListener('click', function () {
            if (!pending) { return; }
            var form = pending.form, submitter = pending.submitter;
            pending = null;
            form.dataset.confirmed = '1';
            window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            if (form.requestSubmit) { form.requestSubmit(submitter || undefined); } else { form.submit(); }
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) { return; }
        if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
        // Bootstrap yüklenemediyse onaysız gönderim olmasın: tarayıcının kendi onay kutusuna düş
        if (!window.bootstrap || !window.bootstrap.Modal) {
            if (!window.confirm(form.getAttribute('data-confirm'))) { event.preventDefault(); }
            return;
        }
        event.preventDefault();
        ensureModal();
        bodyEl.textContent = form.getAttribute('data-confirm');
        okBtn.textContent = form.getAttribute('data-confirm-ok') || '<?= __js('Onayla') ?>';
        pending = { form: form, submitter: event.submitter || null };
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }, true);
})();
</script>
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
