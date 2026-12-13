<?php
/**
 * Hesap Ayarları (Hafta 14): parola değiştirme ve hesabı silme.
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$errors = $errors ?? [];
$bad = static fn (string $f): string => !empty($errors[$f]) ? ' is-invalid' : '';
$err = static fn (string $f): string => !empty($errors[$f])
    ? '<div class="invalid-feedback d-block">' . htmlspecialchars($errors[$f]) . '</div>' : '';
$isAdmin = ($user['role'] ?? '') === 'admin';
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Hesap Ayarları · Alumni Tracking System') ?></title>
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
    </style>
</head>
<body>

    <?php $navbarId = 'accountNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="page-header">
        <div class="container" style="max-width: 760px;">
            <h1 class="h2 fw-bold mb-1"><i class="bi bi-gear" aria-hidden="true"></i> <?= __('Hesap Ayarları') ?></h1>
            <p class="mb-0 opacity-75 small"><?= htmlspecialchars($user['name'] ?? '') ?> · <?= htmlspecialchars($user['email'] ?? '') ?> · <?= htmlspecialchars(ui_role_label($user['role'] ?? null)) ?></p>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2; max-width: 760px;">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                <i class="bi bi-check-circle" aria-hidden="true"></i> <?= htmlspecialchars($flash) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <!-- Hafta 14: e-posta doğrulama durumu -->
        <?php if (!empty($verifyEnabled)): ?>
            <section class="card card-custom p-4 mb-4" aria-labelledby="verifyTitle">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h2 id="verifyTitle" class="h5 fw-bold mb-1"><i class="bi bi-envelope-check" aria-hidden="true"></i> <?= __('E-posta Doğrulama') ?></h2>
                        <?php if (!empty($emailVerified)): ?>
                            <p class="small mb-0 text-success"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> <?= htmlspecialchars(__('{email} adresi doğrulandı.', ['email' => $user['email'] ?? ''])) ?></p>
                        <?php else: ?>
                            <p class="small text-muted mb-0"><?= htmlspecialchars(__('{email} adresi henüz doğrulanmadı. Kayıt sırasında gönderilen bağlantıya tıklayın ya da yeni bir bağlantı isteyin.', ['email' => $user['email'] ?? ''])) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($emailVerified)): ?>
                        <form action="/verify-email/resend" method="POST">
                            <?= \App\Core\Security::csrfField() ?>
                            <button type="submit" class="btn btn-outline-primary fw-semibold"><i class="bi bi-send" aria-hidden="true"></i> <?= __('Bağlantıyı yeniden gönder') ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Parola Değiştir -->
        <section class="card card-custom p-4 mb-4" aria-labelledby="pwTitle">
            <h2 id="pwTitle" class="h5 fw-bold mb-1"><i class="bi bi-key" aria-hidden="true"></i> <?= __('Parolayı Değiştir') ?></h2>
            <p class="small text-muted mb-3"><?= __('Güvenliğiniz için mevcut parolanızı da girmeniz gerekir. Değişiklikten sonra e-posta adresinize bilgilendirme gönderilir.') ?></p>
            <form action="/account/password" method="POST" class="row g-3" novalidate data-loading-text="<?= __('Kaydediliyor...') ?>">
                <?= \App\Core\Security::csrfField() ?>
                <div class="col-12">
                    <label class="form-label fw-semibold small" for="current_password"><?= __('Mevcut Parola') ?></label>
                    <input type="password" name="current_password" id="current_password" class="form-control<?= $bad('current_password') ?>" autocomplete="current-password" required>
                    <?= $err('current_password') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="new_password"><?= __('Yeni Parola') ?></label>
                    <input type="password" name="new_password" id="new_password" class="form-control<?= $bad('new_password') ?>" autocomplete="new-password" required aria-describedby="newPassHelp">
                    <div id="newPassHelp" class="form-text"><?= __('En az 6 karakter (harf + rakam)') ?></div>
                    <?= $err('new_password') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="new_password_confirm"><?= __('Yeni Parola (Tekrar)') ?></label>
                    <input type="password" name="new_password_confirm" id="new_password_confirm" class="form-control<?= $bad('new_password_confirm') ?>" autocomplete="new-password" required>
                    <?= $err('new_password_confirm') ?>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary fw-semibold px-4"><?= __('Parolayı Güncelle') ?></button>
                </div>
            </form>
        </section>

        <!-- Hesabı Sil -->
        <section class="card card-custom p-4 border-danger-subtle" aria-labelledby="delTitle">
            <h2 id="delTitle" class="h5 fw-bold text-danger mb-1"><i class="bi bi-trash" aria-hidden="true"></i> <?= __('Hesabımı Sil') ?></h2>
            <?php if ($isAdmin): ?>
                <p class="small text-muted mb-0"><?= __('Yönetici hesabı buradan silinemez. Önce başka bir kullanıcıya yönetici rolü verilmelidir.') ?></p>
            <?php else: ?>
                <p class="small text-muted mb-3"><?= __('Hesabınız; profiliniz, yetenekleriniz, yayınladığınız ilanlar ve yaptığınız başvurularla birlikte kalıcı olarak silinir. Bu işlem geri alınamaz.') ?></p>
                <form action="/account/delete" method="POST" class="row g-3" novalidate
                      data-confirm="<?= htmlspecialchars(__('Hesabınız ve tüm verileriniz kalıcı olarak silinecek. Bu işlem geri alınamaz.')) ?>"
                      data-confirm-ok="<?= htmlspecialchars(__('Evet, Hesabımı Sil')) ?>">
                    <?= \App\Core\Security::csrfField() ?>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small" for="delete_password"><?= __('Parolanız') ?></label>
                        <input type="password" name="delete_password" id="delete_password" class="form-control<?= $bad('delete_password') ?>" autocomplete="current-password" required>
                        <?= $err('delete_password') ?>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input<?= $bad('confirm_delete') ?>" type="checkbox" name="confirm_delete" id="confirm_delete" value="1">
                            <label class="form-check-label small" for="confirm_delete"><?= __('Hesabımın ve tüm verilerimin kalıcı olarak silineceğini anlıyorum.') ?></label>
                        </div>
                        <?= $err('confirm_delete') ?>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-outline-danger fw-semibold px-4"><?= __('Hesabımı Kalıcı Olarak Sil') ?></button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
