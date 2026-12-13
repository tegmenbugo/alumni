<?php
/**
 * Geçersiz veya süresi dolmuş e-posta doğrulama bağlantısı (Hafta 14).
 * Başarılı doğrulama bu sayfayı göstermez; hesap ayarlarına veya giriş sayfasına yönlendirir.
 */
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('E-posta Doğrulama · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #1e293b; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        .verify-card { max-width: 560px; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; }
    </style>
</head>
<body>

    <?php $navbarId = 'verifyNav'; $extraActions = ''; include __DIR__ . '/../partials/navbar.php'; ?>

    <main id="main" class="container py-5">
        <div class="verify-card mx-auto p-4 p-md-5 text-center">
            <div class="fs-1 mb-2" style="color: var(--brand-navy);"><i class="bi bi-envelope-exclamation" aria-hidden="true"></i></div>
            <h1 class="h3 fw-bold mb-2"><?= __('Bu doğrulama bağlantısı geçerli değil') ?></h1>
            <p class="text-muted mb-4">
                <?= __('Bağlantının süresi dolmuş, daha önce kullanılmış ya da yerine yenisi gönderilmiş olabilir. Her bağlantı 48 saat geçerlidir ve yalnızca bir kez kullanılabilir.') ?>
            </p>
            <?php if (!empty($user)): ?>
                <form action="/verify-email/resend" method="POST">
                    <?= \App\Core\Security::csrfField() ?>
                    <button type="submit" class="btn btn-primary fw-semibold px-4"><i class="bi bi-send" aria-hidden="true"></i> <?= __('Yeni bağlantı gönder') ?></button>
                </form>
            <?php else: ?>
                <p class="small text-muted mb-3"><?= __('Yeni bir bağlantı almak için giriş yapın; Hesap Ayarları sayfasından yeniden gönderebilirsiniz.') ?></p>
                <a href="/login?from=%2Faccount" class="btn btn-primary fw-semibold px-4"><?= __('Giriş Yap') ?></a>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
