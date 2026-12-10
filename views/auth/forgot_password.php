<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Şifremi Unuttum · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --color-primary: #1e3a8a;
            --color-accent: #2563eb;
            --bg-app: #f8fafc;
            --bg-surface: #ffffff;
            --border-subtle: #e2e8f0;
        }
        body {
            background-color: var(--bg-app);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #0f172a;
        }
        .auth-wrapper { max-width: 980px; margin: 48px auto 60px; }
        .brand-panel {
            background: linear-gradient(145deg, #1e3a8a 0%, #2563eb 100%);
            color: #ffffff;
            border-radius: 20px;
            padding: 40px;
            height: 100%;
            box-shadow: 0 12px 30px rgba(30, 58, 138, 0.18);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .form-panel {
            background: var(--bg-surface);
            border-radius: 20px;
            border: 1px solid var(--border-subtle);
            padding: 40px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
        }
        .form-control:focus {
            border-color: var(--color-accent);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18);
        }
        .step {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 12px 14px;
        }
    </style>
</head>
<body>

    <?php
        $navbarId = 'forgotNav';
        $extraActions = '';
        include __DIR__ . '/../partials/navbar.php';
    ?>

    <main id="main" class="container auth-wrapper">
        <div class="row g-4 align-items-stretch">
            <!-- Sol Panel: Akış Bilgisi -->
            <div class="col-lg-5 order-2 order-lg-1">
                <div class="brand-panel">
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1 rounded-pill mb-3 align-self-start">
                        <i class="bi bi-envelope" aria-hidden="true"></i> <?= __('Mailtrap Out Service') ?>

                    </span>
                    <h1 class="h3 fw-bold mb-3"><?= __('Parolanızı mı unuttunuz?') ?></h1>
                    <p class="small opacity-90 mb-4">
                        <?= __('Endişelenmeyin. Kayıtlı e-posta adresinize tek kullanımlık bir sıfırlama bağlantısı gönderelim.') ?>

                    </p>

                    <div class="step mb-2 small"><strong>1.</strong> <?= __('E-posta adresinizi girin.') ?></div>
                    <div class="step mb-2 small"><strong>2.</strong> <?= __('Gelen kutunuzdaki bağlantıya tıklayın (60 dakika geçerli).') ?></div>
                    <div class="step mb-2 small"><strong>3.</strong> <?= __('Yeni parolanızı belirleyip giriş yapın.') ?></div>
                </div>
            </div>

            <!-- Sağ Panel: Form -->
            <div class="col-lg-7 order-1 order-lg-2">
                <div class="form-panel">
                    <div class="mb-4">
                        <h2 class="h4 fw-bold mb-1"><i class="bi bi-shield-lock" aria-hidden="true"></i> <?= __('Şifremi Unuttum') ?></h2>
                        <p class="text-muted small mb-0"><?= __('Hesabınıza kayıtlı e-posta adresini giriniz.') ?></p>
                    </div>

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-success mb-4 rounded-3" role="alert">
                            <i class="bi bi-mailbox" aria-hidden="true"></i> <?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/forgot-password" id="forgotForm" data-no-submit-guard novalidate><?= \App\Core\Security::csrfField() ?>
                        <div class="mb-4">
                            <label for="email" class="form-label fw-semibold"><i class="bi bi-envelope" aria-hidden="true"></i> <?= __('E-Posta Adresi') ?></label>
                            <input type="email" name="email" id="email"
                                   class="form-control form-control-lg <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                                   placeholder="ornek@alumni.iu.edu.tr"
                                   value="<?= htmlspecialchars($old['email'] ?? '') ?>"
                                   required autofocus>
                            <?php if (!empty($errors['email'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold mb-3" id="forgotBtn">
                            <i class="bi bi-envelope-check" aria-hidden="true"></i> <?= __('Sıfırlama Bağlantısı Gönder') ?>

                        </button>

                        <div class="text-center">
                            <a href="/login" class="fw-semibold text-decoration-none small"><?= __('← Giriş sayfasına dön') ?></a>
                        </div>
                    </form>

                    <div class="mt-4 pt-4 border-top small text-muted">
                        <i class="bi bi-shield-check" aria-hidden="true"></i> <?= __('Güvenlik gereği, e-posta adresi sistemde kayıtlı olsun ya da olmasın aynı mesajı gösteriyoruz.
                        Bağlantı yalnızca bir kez kullanılabilir ve aynı hesap için dakikada en fazla bir e-posta gönderilir.') ?>

                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('forgotForm').addEventListener('submit', function () {
            const btn = document.getElementById('forgotBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span><?= __js('Gönderiliyor...') ?>';
        });
    </script>
</body>
</html>
