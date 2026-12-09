<?php
/**
 * Ortak <head> Etiketleri (Hafta 13 - Canlı Yayın Cilası)
 * - Favicon: projeye özel kapı silüeti (SVG + PNG + Apple touch icon)
 * - Açıklama ve tema rengi
 * - Open Graph / Twitter: WhatsApp, LinkedIn, Slack vb. bağlantı önizlemesi
 * Her sayfanın <title> etiketinden hemen sonra dahil edilir. Sayfa özelinde $metaDescription verilebilir.
 */
use App\Core\Env;

$metaAppUrl      = rtrim((string)Env::get('APP_URL', ''), '/');
$metaPath        = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$metaDescription = $metaDescription
    ?? __('İstanbul Üniversitesi öğrencileri ve mezunları için mezun ağı, iş ve staj ilanları portalı. YBSB3001 Web Programming ders projesidir, üniversitenin resmi sitesi değildir.');
$metaTitle       = __('Alumni Tracking System · İstanbul Üniversitesi Mezun Takip Portalı');
$metaImage       = $metaAppUrl . '/assets/img/og-image.png?v=2';
?>
    <meta name="description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="author" content="Battal Buğra Karataş">
    <meta name="theme-color" content="#1e3a8a">
    <link rel="icon" href="/assets/img/favicon.svg?v=2" type="image/svg+xml">
    <link rel="icon" href="/assets/img/favicon-32.png?v=2" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png?v=2">
    <!-- Bootstrap Icons (Hafta 13 · Feedback 2b): navbar ve footer'da emojiler yerine tutarlı ikonlar -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Alumni Tracking System">
    <meta property="og:locale" content="<?= \App\Core\Lang::locale() ?>">
    <meta property="og:title" content="<?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($metaAppUrl . $metaPath, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars($metaImage, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= __('Alumni Tracking System - kapı silüeti logosu') ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($metaImage, ENT_QUOTES, 'UTF-8') ?>">
