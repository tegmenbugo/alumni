<?php
/**
 * 403 / 404 sayfalarının ortak stili (Hafta 14 geri bildirim): sitenin lacivert-altın dili.
 * Fotoğraflı lacivert başlık, Fraunces ile büyük hata kodu, altın çizgili bilgi kutusu.
 */
?>
<style>
    body { background-color: #f8fafc; color: #0f172a; }
    .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
    .error-hero {
        background: var(--brand-hero);
        color: #ffffff;
        text-align: center;
        padding: 56px 0 92px;
        border-radius: 0 0 24px 24px;
    }
    .error-hero .eyebrow { color: var(--brand-gold); }
    .error-code {
        font-family: var(--font-display);
        font-size: clamp(4.5rem, 12vw, 7rem);
        font-weight: 600;
        line-height: 1;
        letter-spacing: -0.02em;
        color: #ffffff;
        margin: 8px 0 12px;
    }
    .error-code span { color: var(--brand-gold); }
    .error-title { font-family: var(--font-display); font-weight: 600; }
    .error-card {
        max-width: 680px;
        margin: -56px auto 0;
        position: relative;
        z-index: 2;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
    }
    .error-note {
        background: #fdfaf2;
        border: 1px solid rgba(201, 162, 75, 0.35);
        border-left: 4px solid var(--brand-gold);
        border-radius: 12px;
        padding: 16px 18px;
    }
    .error-note .error-note-icon { color: #a07d2c; font-size: 1.35rem; line-height: 1; }
    .error-links a {
        display: flex; align-items: center; gap: 10px;
        padding: 12px 14px;
        border: 1px solid #e2e8f0; border-radius: 12px;
        color: #0f172a; font-weight: 600; font-size: 0.9rem; text-decoration: none;
        transition: border-color .15s ease, background .15s ease, color .15s ease;
    }
    .error-links a:hover { border-color: var(--brand-gold); background: #fdfaf2; color: var(--brand-navy); }
    .error-links a i { color: var(--brand-navy); }
</style>
