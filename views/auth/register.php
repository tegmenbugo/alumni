<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Kayıt Ol · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --color-primary: #1e3a8a;
            --color-accent: #1e3a8a;
            --color-gold: #f59e0b;
            --color-success: #10b981;
            --bg-app: #f8fafc;
            --bg-surface: #ffffff;
            --border-subtle: #e2e8f0;
        }
        body {
            background-color: var(--bg-app);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #0f172a;
        }
        .navbar-custom {
            background: var(--bg-surface);
            border-bottom: 1px solid var(--border-subtle);
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .auth-wrapper {
            max-width: 1080px;
            margin: 36px auto 60px;
        }
        .brand-panel {
            background: var(--brand-hero);
            color: #ffffff;
            border-radius: 20px;
            padding: 36px;
            height: 100%;
            box-shadow: 0 12px 30px rgba(30, 58, 138, 0.18);
        }
        .form-panel {
            background: var(--bg-surface);
            border-radius: 20px;
            border: 1px solid var(--border-subtle);
            padding: 36px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
        }
        .role-option {
            cursor: pointer;
            border: 2px solid var(--border-subtle);
            border-radius: 12px;
            padding: 14px;
            transition: all 0.2s ease;
            background: #ffffff;
        }
        .role-option:hover {
            border-color: #93c5fd;
            background: #f8fafc;
        }
        .btn-check:checked + .role-option {
            border-color: var(--color-accent);
            background: #eff6ff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        }
        .rbac-card {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 14px;
            padding: 16px;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--color-accent);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18);
        }
            .pass-rules li { color: #94a3b8; transition: color .15s ease; }
        .pass-rules li.is-ok { color: #15803d; font-weight: 600; }
    </style>
</head>
<body>

    <!-- Dinamik Rol Tabanlı Üst Navbar -->
    <?php
        $navbarId = 'regNav';
        $extraActions = '';
        include __DIR__ . '/../partials/navbar.php';
    ?>

    <main id="main" class="container auth-wrapper">
        <div class="row g-4 align-items-stretch">
            <!-- Sol Panel: Marka & Rol Yetkilendirme Bilgilendirmesi (ddd.md Bölüm 8) -->
            <div class="col-lg-5 order-2 order-lg-1">
                <div class="brand-panel d-flex flex-column justify-content-between photo-band photo-band-even" style="--band-photo: url('/assets/img/hero-gate-mobile.jpg'); --band-pos: 60% 40%;">
                    <div>
                        <span class="badge bg-white bg-opacity-25 text-white px-3 py-1 rounded-pill mb-3">
                            <i class="bi bi-bank" aria-hidden="true"></i> <?= __('İstanbul Üniversitesi Mezun Ağı') ?>

                        </span>
                        <h1 class="h3 fw-bold mb-3"><?= __('Mezun ve Öğrenci Ağına Katılın') ?></h1>
                        <p class="small opacity-90 mb-4">
                            <?= __('Kariyer fırsatlarına erişmek, staj ve iş ilanlarına başvurmak ya da İÜ mezunlarıyla deneyim paylaşmak için hesabınızı oluşturun.') ?>

                        </p>

                        <h6 class="fw-bold text-uppercase small opacity-75 mb-3"><i class="bi bi-shield-lock" aria-hidden="true"></i> <?= __('Hesap Türleri') ?></h6>

                        <div class="rbac-card mb-3">
                            <div class="fw-bold mb-1"><i class="bi bi-mortarboard" aria-hidden="true"></i> <?= __('Mezun') ?></div>
                            <ul class="small mb-0 ps-3 opacity-90">
                                <li><?= __('Kendi profilini ve şirket bilgisini yönetebilir') ?></li>
                                <li><?= __('Şirketi adına') ?> <strong><?= __('iş / staj ilanı yayınlayabilir') ?></strong></li>
                                <li><?= __('Açtığı ilanlara gelen başvuruları değerlendirir') ?></li>
                                <li><?= __('Diğer kariyer fırsatlarına başvurabilir') ?></li>
                            </ul>
                        </div>

                        <div class="rbac-card mb-3">
                            <div class="fw-bold mb-1"><i class="bi bi-book" aria-hidden="true"></i> <?= __('Öğrenci') ?></div>
                            <ul class="small mb-0 ps-3 opacity-90">
                                <li><?= __('Mezun rehberini ve kariyer profillerini inceler') ?></li>
                                <li><?= __('Aktif iş ve staj ilanlarına') ?> <strong><?= __('başvurabilir') ?></strong></li>
                                <li><?= __('Yaptığı başvuruların durumunu takip edebilir') ?></li>
                                <li><?= __('İlan yayınlayamaz') ?></li>
                            </ul>
                        </div>
                    </div>

                    <div class="pt-3 border-top border-white border-opacity-25 small opacity-75">
                        <i class="bi bi-shield-check" aria-hidden="true"></i> <?= __('Parolanız geri çözülemeyecek biçimde saklanır; yöneticiler dahil kimse göremez. Akademisyen ve yönetici hesapları yalnızca site yöneticisi tarafından tanımlanır.') ?>

                    </div>
                </div>
            </div>

            <!-- Sağ Panel: Kayıt Formu / Başarı Ekranı -->
            <div class="col-lg-7 order-1 order-lg-2">
                <div class="form-panel h-100">
                    <?php if (!empty($registeredUser)): ?>
                        <!-- Kayıt Başarılı Durumu -->
                        <div class="text-center py-3">
                            <div class="mb-3" style="font-size: 3.5rem;"><i class="bi bi-stars" aria-hidden="true"></i></div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill mb-3">
                                <?= __('HTTP 201 Created · Kayıt Tamamlandı') ?>

                            </span>
                            <h2 class="h3 fw-bold text-dark mb-2"><?= __('Aramıza Hoş Geldiniz!') ?></h2>
                            <p class="text-muted mb-4"><?= htmlspecialchars($message ?? '') ?></p>

                            <div class="card bg-light border rounded-4 p-4 text-start mb-4">
                                <h6 class="fw-bold text-secondary mb-3"><i class="bi bi-clipboard" aria-hidden="true"></i> <?= __('Oluşturulan Hesap Özeti') ?></h6>
                                <div class="row g-2 small">
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block"><?= __('Kullanıcı ID:') ?></span>
                                        <strong>#<?= htmlspecialchars((string)$registeredUser['id']) ?></strong>
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block"><?= __('Atanan Rol & Durum:') ?></span>
                                        <span class="badge bg-primary"><?= htmlspecialchars($registeredUser['role']) ?></span>
                                        <span class="badge bg-success"><?= htmlspecialchars($registeredUser['status']) ?></span>
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <span class="text-muted d-block"><?= __('Ad Soyad:') ?></span>
                                        <strong><?= htmlspecialchars($registeredUser['name']) ?></strong>
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <span class="text-muted d-block"><?= __('E-Posta:') ?></span>
                                        <strong><?= htmlspecialchars($registeredUser['email']) ?></strong>
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <span class="text-muted d-block"><?= __('Bölüm:') ?></span>
                                        <strong><?= htmlspecialchars($registeredUser['department'] ?? '-') ?></strong>
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <span class="text-muted d-block"><?= __('Mezuniyet Yılı:') ?></span>
                                        <strong><?= htmlspecialchars((string)($registeredUser['graduationYear'] ?? '-')) ?></strong>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-center gap-2 flex-wrap">
                                <a href="/users/<?= (int)$registeredUser['id'] ?>" class="btn btn-primary px-4 fw-semibold">
                                    <i class="bi bi-person" aria-hidden="true"></i> <?= __('Profilime Git') ?>

                                </a>
                                <a href="/jobs" class="btn btn-outline-primary px-4 fw-semibold">
                                    <i class="bi bi-briefcase" aria-hidden="true"></i> <?= __('İş İlanlarını Gör') ?>

                                </a>
                                <a href="/users" class="btn btn-outline-secondary px-3">
                                    <i class="bi bi-people" aria-hidden="true"></i> <?= __('Mezun Rehberi') ?>

                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Kayıt Formu -->
                        <div class="mb-4 pb-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <span class="badge bg-primary-subtle text-primary border px-3 py-1 rounded-pill mb-2">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> <?= __('Yeni Hesap') ?>

                                    </span>
                                    <h2 class="h4 fw-bold mb-0"><?= __('Yeni Hesap Oluştur') ?></h2>
                                </div>
                                <a href="/users" class="btn btn-sm btn-outline-secondary"><i class="bi bi-people" aria-hidden="true"></i> <?= __('Mezun Listesi') ?></a>
                            </div>
                        </div>

                        <?php if (!empty($message) && !empty($errors)): ?>
                            <div class="alert alert-danger border-danger-subtle mb-4" role="alert">
                                <div class="fw-bold mb-1"><?= htmlspecialchars($message) ?></div>
                                <ul class="mb-0 small ps-3">
                                    <?php foreach ($errors as $err): ?>
                                        <li><?= htmlspecialchars($err) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form action="/register" method="POST" class="row g-3" novalidate><?= \App\Core\Security::csrfField() ?>
                            <!-- Rol Seçimi (Görsel Kartlar) -->
                            <div class="col-12">
                                <label class="form-label fw-semibold small">
                                    <?= __('Sistemdeki Rolünüz') ?> <span class="text-danger">*</span>
                                </label>
                                <?php $selectedRole = $old['role'] ?? 'alumnus'; ?>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="role" id="roleAlumnus" value="alumnus"
                                               <?= ($selectedRole === 'alumnus') ? 'checked' : '' ?> onchange="toggleGradLabel()">
                                        <label class="role-option d-block w-100" for="roleAlumnus">
                                            <div class="fw-bold text-dark"><i class="bi bi-mortarboard" aria-hidden="true"></i> <?= __('Mezun') ?></div>
                                            <small class="text-muted d-block"><?= __('İlan açabilir & başvurabilir') ?></small>
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="role" id="roleStudent" value="student"
                                               <?= ($selectedRole === 'student') ? 'checked' : '' ?> onchange="toggleGradLabel()">
                                        <label class="role-option d-block w-100" for="roleStudent">
                                            <div class="fw-bold text-dark"><i class="bi bi-book" aria-hidden="true"></i> <?= __('Öğrenci') ?></div>
                                            <small class="text-muted d-block"><?= __('Staj & iş ilanlarına başvurur') ?></small>
                                        </label>
                                    </div>
                                </div>
                                <?php if (!empty($errors['role'])): ?>
                                    <div class="text-danger small mt-1"><?= htmlspecialchars($errors['role']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Ad Soyad -->
                            <div class="col-md-6">
                                <label for="regName" class="form-label fw-semibold small">
                                    <?= __('Ad Soyad') ?> <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="regName" name="name"
                                       class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
                                       placeholder="<?= __('Örn: Zeynep Demir') ?>"
                                       value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>
                                <?php if (!empty($errors['name'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['name']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- E-Posta -->
                            <div class="col-md-6">
                                <label for="regEmail" class="form-label fw-semibold small">
                                    <?= __('E-Posta Adresi') ?> <span class="text-danger">*</span>
                                </label>
                                <input type="email" id="regEmail" name="email"
                                       class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                                       placeholder="ad.soyad@alumni.iu.edu.tr"
                                       value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                                <?php if (!empty($errors['email'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Bölüm -->
                            <div class="col-md-6">
                                <label for="regDept" class="form-label fw-semibold small">
                                    <?= __('Akademik Bölüm') ?> <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="regDept" name="department" list="deptList"
                                       class="form-control <?= !empty($errors['department']) ? 'is-invalid' : '' ?>"
                                       value="<?= htmlspecialchars($old['department'] ?? 'Yönetim Bilişim Sistemleri') ?>" required>
                                <datalist id="deptList">
                                    <option value="Yönetim Bilişim Sistemleri">
                                    <option value="İktisat">
                                    <option value="İşletme">
                                    <option value="Ekonometri">
                                    <option value="Maliye">
                                    <option value="Bilgisayar Mühendisliği">
                                </datalist>
                                <?php if (!empty($errors['department'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['department']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Mezuniyet Yılı -->
                            <div class="col-md-6">
                                <label for="regGradYear" id="gradYearLabel" class="form-label fw-semibold small">
                                    <?= __('Mezuniyet Yılı') ?> <span class="text-danger">*</span>
                                </label>
                                <input type="number" id="regGradYear" name="graduationYear"
                                       class="form-control <?= !empty($errors['graduationYear']) ? 'is-invalid' : '' ?>"
                                       min="1950" max="2040" placeholder="2025"
                                       value="<?= htmlspecialchars((string)($old['graduationYear'] ?? '2025')) ?>">
                                <!-- Hafta 14: hesap türü mezuniyet yılından belirlenir (ddd.md Kural 9.16) -->
                                <div class="form-text"><?= __('{year} veya öncesi: Mezun hesabı. Sonrası: Öğrenci hesabı (beklenen mezuniyet yılı).', ['year' => \App\Core\Clock::year()]) ?></div>
                                <?php if (!empty($errors['graduationYear'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['graduationYear']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Şirket (Opsiyonel) -->
                            <div class="col-12">
                                <label for="regCompany" class="form-label fw-semibold small">
                                    <?= __('Çalıştığı Şirket / Kurum') ?> <span class="text-muted fw-normal"><?= __('(Opsiyonel)') ?></span>
                                </label>
                                <input type="text" id="regCompany" name="company"
                                       class="form-control <?= !empty($errors['company']) ? 'is-invalid' : '' ?>"
                                       placeholder="<?= __('Örn: Trendyol, Getir, QNB Finansbank...') ?>"
                                       value="<?= htmlspecialchars($old['company'] ?? '') ?>">
                                <?php if (!empty($errors['company'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['company']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Parola -->
                            <div class="col-md-6">
                                <label for="regPassword" class="form-label fw-semibold small">
                                    <?= __('Parola') ?> <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" id="regPassword" name="password"
                                           class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                                           placeholder="<?= __('En az 6 karakter (harf + rakam)') ?>" required>
                                    <button class="btn btn-outline-secondary" type="button" aria-label="<?= __('Parolayı göster') ?>" onclick="togglePass('regPassword', this)"><i class="bi bi-eye" aria-hidden="true"></i></button>
                                    <?php if (!empty($errors['password'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Parola Tekrar -->
                            <div class="col-md-6">
                                <label for="regPasswordConfirm" class="form-label fw-semibold small">
                                    <?= __('Parola Tekrar') ?> <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" id="regPasswordConfirm" name="password_confirm"
                                           class="form-control <?= !empty($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                                           placeholder="<?= __('Parolayı tekrar giriniz') ?>" required>
                                    <button class="btn btn-outline-secondary" type="button" aria-label="<?= __('Parolayı göster') ?>" onclick="togglePass('regPasswordConfirm', this)"><i class="bi bi-eye" aria-hidden="true"></i></button>
                                    <?php if (!empty($errors['password_confirm'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['password_confirm']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Hafta 14 geri bildirim: parola kuralları yazarken canlı olarak yeşile döner (sunucu kuralıyla aynı) -->
                            <div class="col-12">
                                <ul class="list-unstyled small mb-0 d-flex flex-wrap gap-3 pass-rules" aria-live="polite">
                                    <li data-rule="length"><i class="bi bi-circle" aria-hidden="true"></i> <?= __('En az 6 karakter') ?></li>
                                    <li data-rule="mix"><i class="bi bi-circle" aria-hidden="true"></i> <?= __('En az 1 harf ve 1 rakam') ?></li>
                                    <li data-rule="match"><i class="bi bi-circle" aria-hidden="true"></i> <?= __('Parolalar eşleşiyor') ?></li>
                                </ul>
                            </div>

                            <!-- Koşullar Onayı -->
                            <div class="col-12 mt-3">
                                <div class="form-check">
                                    <input class="form-check-input <?= !empty($errors['terms']) ? 'is-invalid' : '' ?>"
                                           type="checkbox" value="1" id="regTerms" name="terms"
                                           <?= !empty($old['terms']) ? 'checked' : '' ?> required>
                                    <label class="form-check-label small text-secondary" for="regTerms">
                                        <?= __('Hesap türlerine ilişkin kuralları ve') ?> <a href="/privacy" target="_blank" rel="noopener"><?= __('veri gizliliği ilkelerini') ?></a><?= __(' okudum, kabul ediyorum.') ?> <span class="text-danger">*</span>
                                    </label>
                                    <?php if (!empty($errors['terms'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['terms']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Gönder Butonu -->
                            <div class="col-12 pt-2">
                                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                                    <i class="bi bi-mortarboard" aria-hidden="true"></i> <?= __('Hesabı Oluştur ve Kayıt Ol') ?>

                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Canlı parola kuralları (User::validatePasswordStrength ile aynı: 6+ karakter, en az 1 harf [A-Za-z] ve 1 rakam)
        (function () {
            var pass = document.getElementById('regPassword');
            var confirmInput = document.getElementById('regPasswordConfirm');
            var rules = document.querySelector('.pass-rules');
            if (!pass || !confirmInput || !rules) { return; }
            function mark(name, ok) {
                var li = rules.querySelector('[data-rule="' + name + '"]');
                li.classList.toggle('is-ok', ok);
                li.querySelector('i').className = 'bi ' + (ok ? 'bi-check-circle-fill' : 'bi-circle');
            }
            function update() {
                var v = pass.value;
                mark('length', v.length >= 6);
                mark('mix', /[A-Za-z]/.test(v) && /[0-9]/.test(v));
                mark('match', v.length > 0 && v === confirmInput.value);
            }
            pass.addEventListener('input', update);
            confirmInput.addEventListener('input', update);
            update();
        })();
    </script>
    <script>
        function togglePass(inputId, btn) {
            const el = document.getElementById(inputId);
            if (!el) return;
            if (el.type === 'password') {
                el.type = 'text';
                btn.innerHTML = '<i class="bi bi-eye-slash" aria-hidden="true"></i>';
                btn.setAttribute('aria-label', '<?= __js('Parolayı gizle') ?>');
            } else {
                el.type = 'password';
                btn.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';
                btn.setAttribute('aria-label', '<?= __js('Parolayı göster') ?>');
            }
        }

        function toggleGradLabel() {
            const isStudent = document.getElementById('roleStudent')?.checked;
            const label = document.getElementById('gradYearLabel');
            if (!label) return;
            // Öğrenci seçilince yıl geçmişte kalmışsa beklenen yıl olarak gelecek yıl önerilir (ve tersi)
            const yearInput = document.getElementById('regGradYear');
            const thisYear = <?= \App\Core\Clock::year() ?>;
            if (yearInput && yearInput.value !== '') {
                const y = parseInt(yearInput.value, 10);
                if (isStudent && y <= thisYear) { yearInput.value = thisYear + 1; }
                if (!isStudent && y > thisYear) { yearInput.value = thisYear; }
            }
            label.innerHTML = isStudent
                ? '<?= __js('Beklenen Mezuniyet Yılı <span class="text-muted fw-normal">(Opsiyonel)</span>') ?>'
                : '<?= __js('Mezuniyet Yılı <span class="text-danger">*</span>') ?>';
        }
        toggleGradLabel();
    </script>
</body>
</html>
