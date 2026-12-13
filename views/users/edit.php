<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Mezun Düzenle ·') ?> <?= htmlspecialchars($user['name']) ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-navy: #1e3a8a;
            --accent-blue: #1e3a8a;
            --light-bg: #f8fafc;
            --card-border: #e2e8f0;
        }
        body {
            background-color: var(--light-bg);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1e293b;
        }
        .navbar-custom {
            background: #ffffff;
            border-bottom: 1px solid var(--card-border);
        }
        .form-section-title {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            margin: 8px 0 0;
        }
        .form-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid var(--card-border);
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            padding: 35px;
        }
    </style>
</head>
<body>

    <!-- Dinamik Rol Tabanlı Üst Navbar -->
    <?php
        $navbarId = 'userEditNav';
        $extraActions = '<a href="/users/' . (int)$user['id'] . '" class="btn btn-outline-secondary btn-sm">' . __('← Profile Dön') . '</a>';
        include __DIR__ . '/../partials/navbar.php';
    ?>
    <div class="mb-4"></div>

    <main id="main" class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="form-card">
                    <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                        <div>
                            <?php $isOwnProfile = (\App\Middlewares\AuthMiddleware::id() === (int)$user['id']); ?>
                            <span class="badge bg-warning-subtle text-warning-emphasis border px-3 py-1 rounded-pill mb-1">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> <?= __('Profil Düzenleme') ?>

                            </span>
                            <h2 class="h4 fw-bold mb-0 text-dark"><?= $isOwnProfile ? __('Profilimi Düzenle') : __('Mezun Kaydını Güncelle') ?></h2>
                            <small class="text-muted"><?= __('Kayıt No: #') ?><?= htmlspecialchars((string)$user['id']) ?></small>
                        </div>
                        <a href="/users/<?= $user['id'] ?>" class="btn btn-sm btn-outline-primary"><?= __('Profil Detayı') ?></a>
                    </div>

                    <?php
                        $errors  = $errors ?? [];
                        $profile = $profile ?? [];
                        $fieldClass = static fn (string $f) => isset($errors[$f]) ? ' is-invalid' : '';
                        $fieldError = static fn (string $f) => isset($errors[$f])
                            ? '<div class="invalid-feedback">' . htmlspecialchars($errors[$f]) . '</div>' : '';
                        $bioLen = mb_strlen((string)($profile['bio'] ?? ''));
                    ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger mb-4" role="alert">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                            <?= __('Kaydedilemedi: lütfen işaretli alanları düzeltin.') ?>

                        </div>
                    <?php endif; ?>

                    <form action="/users/<?= (int)$user['id'] ?>/update" method="POST" class="row g-3" novalidate data-loading-text="<?= __('Kaydediliyor...') ?>"><?= \App\Core\Security::csrfField() ?>
                        <div class="col-12"><p class="form-section-title"><?= __('Hesap Bilgileri') ?></p></div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="name"><?= __('Ad Soyad *') ?></label>
                            <input type="text" name="name" id="name" class="form-control<?= $fieldClass('name') ?>"
                                   value="<?= htmlspecialchars($user['name'] ?? '') ?>" required maxlength="150">
                            <?= $fieldError('name') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="email"><?= __('E-Posta Adresi *') ?></label>
                            <input type="email" name="email" id="email" class="form-control<?= $fieldClass('email') ?>"
                                   value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                            <?= $fieldError('email') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="graduationYear"><?= __('Mezuniyet Yılı') ?></label>
                            <input type="number" name="graduationYear" id="graduationYear" min="1950" max="2040" class="form-control<?= $fieldClass('graduationYear') ?>"
                                   value="<?= htmlspecialchars((string)($user['graduationYear'] ?? '')) ?>">
                            <?php if (in_array($user['role'] ?? '', ['student', 'alumnus'], true)): ?>
                                <div class="form-text"><?= __('{year} veya öncesi: Mezun. Sonrası: Öğrenci (beklenen yıl).', ['year' => (int)date('Y')]) ?></div>
                            <?php endif; ?>
                            <?= $fieldError('graduationYear') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="department"><?= __('Bölüm') ?></label>
                            <input type="text" name="department" id="department" maxlength="150" class="form-control<?= $fieldClass('department') ?>"
                                   value="<?= htmlspecialchars($user['department'] ?? '') ?>">
                            <?= $fieldError('department') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="company"><?= __('Şirket / Kurum') ?></label>
                            <input type="text" name="company" id="company" maxlength="150" class="form-control<?= $fieldClass('company') ?>"
                                   value="<?= htmlspecialchars($user['company'] ?? '') ?>">
                            <?= $fieldError('company') ?>
                        </div>

                        <!-- Hafta 13 · Feedback 4: profiles tablosu (ddd.md 4.2) -->
                        <div class="col-12 pt-2"><p class="form-section-title"><?= __('Mezun Profili') ?></p></div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="city"><?= __('Şehir') ?></label>
                            <input type="text" name="city" id="city" maxlength="100" class="form-control<?= $fieldClass('city') ?>"
                                   placeholder="İstanbul" value="<?= htmlspecialchars((string)($profile['city'] ?? '')) ?>">
                            <?= $fieldError('city') ?>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold small" for="linkedin_url"><i class="bi bi-linkedin text-primary" aria-hidden="true"></i> <?= __('LinkedIn') ?></label>
                            <input type="text" name="linkedin_url" id="linkedin_url" inputmode="url" class="form-control<?= $fieldClass('linkedin_url') ?>"
                                   placeholder="https://www.linkedin.com/in/ad-soyad" value="<?= htmlspecialchars((string)($profile['linkedin_url'] ?? '')) ?>">
                            <?= $fieldError('linkedin_url') ?>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold small" for="github_url"><i class="bi bi-github" aria-hidden="true"></i> <?= __('GitHub') ?></label>
                            <input type="text" name="github_url" id="github_url" inputmode="url" class="form-control<?= $fieldClass('github_url') ?>"
                                   placeholder="https://github.com/kullanici-adi" value="<?= htmlspecialchars((string)($profile['github_url'] ?? '')) ?>">
                            <?= $fieldError('github_url') ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small" for="skills"><i class="bi bi-stars" aria-hidden="true"></i> <?= __('Yetenekler') ?></label>
                            <input type="text" name="skills" id="skills" class="form-control<?= $fieldClass('skills') ?>" maxlength="700"
                                   placeholder="<?= __('Örn: PHP, SQL, Power BI, Proje Yönetimi') ?>" value="<?= htmlspecialchars((string)($skillsRaw ?? '')) ?>">
                            <div class="form-text"><?= __('Virgülle ayırın; en fazla {max} yetenek. Profilinizde rozet olarak görünür.', ['max' => \App\Models\Skill::MAX_PER_USER]) ?></div>
                            <?= $fieldError('skills') ?>
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-end">
                                <label class="form-label fw-semibold small" for="bio"><?= __('Hakkında (kısa biyografi)') ?></label>
                                <small class="text-muted mb-2"><span id="bioCount"><?= $bioLen ?></span>/<?= \App\Models\Profile::BIO_MAX ?></small>
                            </div>
                            <textarea name="bio" id="bio" rows="4" maxlength="<?= \App\Models\Profile::BIO_MAX ?>" class="form-control<?= $fieldClass('bio') ?>"
                                      placeholder="<?= __('Kariyer yolculuğunuzu, ilgi alanlarınızı veya öğrencilere sunabileceğiniz mentorluk konularını birkaç cümleyle anlatın.') ?>"><?= htmlspecialchars((string)($profile['bio'] ?? '')) ?></textarea>
                            <?= $fieldError('bio') ?>
                        </div>

                        <?php if (\App\Models\Profile::mentorEnabled() && \App\Models\Profile::canMentor($user['role'] ?? null)): ?>
                            <?php
                                $isMentor = !empty($profile['is_mentor']);
                                $myTopics = \App\Models\Profile::mentorTopicKeys($profile['mentor_topics'] ?? null);
                            ?>
                            <!-- Hafta 14: mentorluk (ddd.md Kural 9.15) -->
                            <div class="col-12 pt-2"><p class="form-section-title"><?= __('Mentorluk') ?></p></div>
                            <div class="col-12">
                                <input type="hidden" name="mentor_form" value="1">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" role="switch" name="is_mentor" value="1" id="is_mentor"<?= $isMentor ? ' checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="is_mentor"><?= __('Öğrencilere mentorluk yapabilirim') ?></label>
                                </div>
                                <div class="form-text mb-3"><?= __('Profilinizde "Mentor" rozeti görünür, rehberdeki mentor filtresinde listelenirsiniz ve öğrenciler size site içinden mesaj atabilir.') ?></div>
                                <fieldset id="mentorTopics" class="mentor-topics<?= $isMentor ? '' : ' d-none' ?>">
                                    <legend class="form-label fw-semibold small mb-2"><?= __('Hangi konularda yardımcı olabilirsiniz? (en fazla {max})', ['max' => \App\Models\Profile::MENTOR_TOPICS_MAX]) ?></legend>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach (\App\Models\Profile::MENTOR_TOPICS as $key => $label): ?>
                                            <input type="checkbox" class="btn-check" name="mentor_topic_<?= $key ?>" value="1" id="topic_<?= $key ?>" autocomplete="off"<?= in_array($key, $myTopics, true) ? ' checked' : '' ?>>
                                            <label class="btn btn-sm btn-outline-primary rounded-pill" for="topic_<?= $key ?>"><?= __($label) ?></label>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if (isset($errors['mentor_topics'])): ?>
                                        <div class="invalid-feedback d-block"><?= htmlspecialchars($errors['mentor_topics']) ?></div>
                                    <?php endif; ?>
                                </fieldset>
                            </div>
                            <script>
                                // Mentorluk kapalıyken konular gizlenir. En fazla 5 konu: sınıra gelince diğerleri pasifleşir.
                                (function () {
                                    var sw = document.getElementById('is_mentor');
                                    var box = document.getElementById('mentorTopics');
                                    var max = <?= (int)\App\Models\Profile::MENTOR_TOPICS_MAX ?>;
                                    var checks = box.querySelectorAll('input[type=checkbox]');
                                    function limit() {
                                        var n = box.querySelectorAll('input:checked').length;
                                        checks.forEach(function (c) { c.disabled = !c.checked && n >= max; });
                                    }
                                    sw.addEventListener('change', function () { box.classList.toggle('d-none', !sw.checked); });
                                    checks.forEach(function (c) { c.addEventListener('change', limit); });
                                    limit();
                                })();
                            </script>
                        <?php endif; ?>

                        <div class="col-12 d-flex justify-content-between pt-3 border-top mt-4">
                            <a href="/users/<?= (int)$user['id'] ?>" class="btn btn-outline-secondary px-3"><?= __('İptal') ?></a>
                            <button type="submit" class="btn btn-primary fw-semibold px-4" data-loading-text="<?= __('Kaydediliyor...') ?>">
                                <i class="bi bi-check2" aria-hidden="true"></i> <?= __('Değişiklikleri Kaydet') ?>

                            </button>
                        </div>
                    </form>

                    <?php if (\App\Middlewares\AuthMiddleware::hasRole('admin') && !$isOwnProfile): ?>
                        <!-- Silme yalnızca admin (ddd.md 8.3); admin kendi hesabını silemez -->
                        <div class="alert alert-danger bg-danger-subtle border-danger-subtle mt-5 d-flex justify-content-between align-items-center gap-3 flex-wrap mb-0">
                            <div>
                                <strong class="d-block text-danger"><i class="bi bi-exclamation-octagon" aria-hidden="true"></i> <?= __('Tehlikeli Bölge') ?></strong>
                                <small class="text-danger-emphasis"><?= __('Bu mezun kaydını ve profilini sistemden kalıcı olarak siler.') ?></small>
                            </div>
                            <form action="/users/<?= (int)$user['id'] ?>/delete" method="POST"
                                  data-confirm="<?= htmlspecialchars(__('{name} kullanıcısı ve tüm verileri (ilanları, başvuruları) kalıcı olarak silinecek. Bu işlem geri alınamaz.', ['name' => $user['name']])) ?>" data-confirm-ok="<?= htmlspecialchars(__('Evet, Sil')) ?>"><?= \App\Core\Security::csrfField() ?>
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="bi bi-trash" aria-hidden="true"></i> <?= __('Mezunu Sil') ?>

                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Biyografi karakter sayacı
        (function () {
            var bio = document.getElementById('bio');
            var counter = document.getElementById('bioCount');
            if (bio && counter) {
                bio.addEventListener('input', function () { counter.textContent = bio.value.length; });
            }
        })();
    </script>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
