<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title><?= __('Yeni Parola Belirle · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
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
        .auth-wrapper { max-width: 620px; margin: 48px auto 60px; }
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
    </style>
</head>
<body>

    <?php
        $navbarId = 'resetNav';
        $extraActions = '';
        include __DIR__ . '/../partials/navbar.php';
    ?>

    <main id="main" class="container auth-wrapper">
        <div class="form-panel">
            <?php if (!empty($tokenInvalid)): ?>
                <!-- Geçersiz / Süresi Dolmuş Bağlantı -->
                <div class="text-center">
                    <div class="display-6 mb-3"><i class="bi bi-hourglass" aria-hidden="true"></i></div>
                    <h2 class="h4 fw-bold mb-2"><?= __('Bağlantı geçersiz veya süresi dolmuş') ?></h2>
                    <p class="text-muted small mb-4">
                        <?= htmlspecialchars($message ?? __('Şifre sıfırlama bağlantıları 60 dakika geçerlidir ve yalnızca bir kez kullanılabilir.')) ?>
                    </p>
                    <a href="/forgot-password" class="btn btn-primary fw-bold px-4"><i class="bi bi-envelope-check" aria-hidden="true"></i> <?= __('Yeni Bağlantı Talep Et') ?></a>
                    <div class="mt-3">
                        <a href="/login" class="small text-decoration-none fw-semibold"><?= __('← Giriş sayfasına dön') ?></a>
                    </div>
                </div>
            <?php else: ?>
                <div class="mb-4">
                    <h2 class="h4 fw-bold mb-1"><i class="bi bi-key" aria-hidden="true"></i> <?= __('Yeni Parola Belirle') ?></h2>
                    <p class="text-muted small mb-0"><?= __('En az 6 karakter, en az 1 harf ve 1 rakam içermelidir.') ?></p>
                </div>

                <?php if (!empty($message) && !empty($errors)): ?>
                    <div class="alert alert-danger mb-4 rounded-3" role="alert">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/reset-password" id="resetForm" data-no-submit-guard novalidate><?= \App\Core\Security::csrfField() ?>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold"><i class="bi bi-lock" aria-hidden="true"></i> <?= __('Yeni Parola') ?></label>
                        <input type="password" name="password" id="password"
                               class="form-control form-control-lg <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                               autocomplete="new-password" required minlength="6" autofocus>
                        <?php if (!empty($errors['password'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirm" class="form-label fw-semibold"><i class="bi bi-lock" aria-hidden="true"></i> <?= __('Yeni Parola (Tekrar)') ?></label>
                        <input type="password" name="password_confirm" id="password_confirm"
                               class="form-control form-control-lg <?= !empty($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                               autocomplete="new-password" required minlength="6">
                        <?php if (!empty($errors['password_confirm'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['password_confirm']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold" id="resetBtn">
                        <i class="bi bi-check-circle" aria-hidden="true"></i> <?= __('Parolamı Güncelle') ?>

                    </button>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const resetForm = document.getElementById('resetForm');
        if (resetForm) {
            resetForm.addEventListener('submit', function () {
                const btn = document.getElementById('resetBtn');
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span><?= __js('Güncelleniyor...') ?>';
            });
        }
    </script>
</body>
</html>
