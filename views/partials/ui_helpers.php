<?php
/**
 * Görünüm Yardımcıları (Hafta 13 - Arayüz Cilası)
 * Mezunlar ve ilanlar sayfalarında ortak kullanılan küçük sunum fonksiyonları.
 * Yalnızca görünüm katmanı içindir: veri üretmez, gelen değeri biçimlendirir.
 * Birden fazla kez include edilse de fonksiyonlar bir kez tanımlanır.
 */

if (!function_exists('ui_initials')) {
    /** "Battal Buğra Karataş" -> "BK", "Trendyol" -> "TR", "Lale Analytics (Demo)" -> "LA" */
    function ui_initials(?string $name): string
    {
        // Parantez içini at, yalnızca harf/rakam gruplarını kelime say
        $clean = preg_replace('/\([^)]*\)/u', ' ', (string)$name);
        $parts = preg_split('/[^\p{L}\p{N}]+/u', trim($clean), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($parts) === 0) {
            return '?';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }
        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
    }

    /** İsme göre her zaman aynı kalan, marka paletine uygun avatar rengi (inline style). */
    function ui_avatar_style(?string $seed): string
    {
        $palette = [
            ['#eff6ff', '#1d4ed8', '#bfdbfe'], // mavi
            ['#eef2ff', '#4338ca', '#c7d2fe'], // indigo
            ['#ecfdf5', '#047857', '#a7f3d0'], // yeşil
            ['#fffbeb', '#b45309', '#fde68a'], // amber
            ['#fdf2f8', '#be185d', '#fbcfe8'], // pembe
            ['#f5f3ff', '#6d28d9', '#ddd6fe'], // mor
            ['#f0f9ff', '#0369a1', '#bae6fd'], // gök mavisi
        ];
        [$bg, $fg, $border] = $palette[crc32(mb_strtolower(trim((string)$seed))) % count($palette)];
        return "background:{$bg};color:{$fg};border-color:{$border};";
    }

    /** Rol rozeti (navbar'daki renklerle aynı). */
    function ui_role_badge_class(?string $role): string
    {
        return match ($role) {
            'admin'   => 'bg-danger-subtle text-danger border border-danger-subtle',
            'faculty' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'student' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            default   => 'bg-success-subtle text-success border border-success-subtle',
        };
    }

    function ui_role_label(?string $role): string
    {
        return match ($role) {
            'admin'   => __('Admin'),
            'faculty' => __('Akademisyen'),
            'student' => __('Öğrenci'),
            default   => __('Mezun'),
        };
    }

    /** Hesap durumu rozeti: gerçek duruma göre renk ve etiket. */
    function ui_status_badge(?string $status): array
    {
        return match ($status) {
            'pending'   => ['bg-warning-subtle text-warning-emphasis', __('Onay Bekliyor')],
            'suspended' => ['bg-danger-subtle text-danger', __('Askıda')],
            default     => ['bg-success-subtle text-success', __('● Aktif')],
        };
    }

    /** Başvuru durumu rozeti: [css sınıfı, Türkçe etiket]. */
    function ui_application_status(?string $status): array
    {
        return match ($status) {
            'reviewing' => ['bg-warning-subtle text-warning-emphasis', __('İnceleniyor')],
            'interview' => ['bg-primary-subtle text-primary', __('Mülakat Aşamasında')],
            'accepted'  => ['bg-success-subtle text-success', __('Kabul Edildi')],
            'rejected'  => ['bg-danger-subtle text-danger', __('Olumsuz Sonuçlandı')],
            'withdrawn' => ['bg-secondary-subtle text-secondary', __('Geri Çekildi')],
            default     => ['bg-info-subtle text-info-emphasis', __('Başvuru Alındı')],
        };
    }

    /** İlan yayın durumu: [rozet sınıfı, okunur etiket]. */
    function ui_job_status(?string $status): array
    {
        return match ($status) {
            'closed'   => ['bg-secondary-subtle text-secondary', __('Kapandı')],
            'draft'    => ['bg-warning-subtle text-warning-emphasis', __('Taslak')],
            'archived' => ['bg-dark-subtle text-dark', __('Arşivlendi')],
            default    => ['bg-success-subtle text-success', __('Yayında')],
        };
    }

    /** Çalışma tipi rozeti. */
    function ui_employment_badge_class(?string $type): string
    {
        return match ($type) {
            'Staj'         => 'bg-info-subtle text-info-emphasis',
            'Yarı Zamanlı' => 'bg-warning-subtle text-warning-emphasis',
            'Sözleşmeli'   => 'bg-secondary-subtle text-secondary-emphasis',
            'Freelance'    => 'bg-primary-subtle text-primary',
            default        => 'bg-success-subtle text-success',
        };
    }

    function ui_workplace_icon(?string $type): string
    {
        return match ($type) {
            'Uzaktan / Remote' => '<i class="bi bi-globe2" aria-hidden="true"></i>',
            'Ofisten'          => '<i class="bi bi-building" aria-hidden="true"></i>',
            default            => '<i class="bi bi-shuffle" aria-hidden="true"></i>',
        };
    }

    /**
     * Şirket adı -> logo (assets/img/logos/*.png) veya null. Hafta 14.
     * Logolar yalnızca şirketi tanıtmak için, veride geçtiği yerde gösterilir (iş birliği anlamına gelmez).
     * Eşleştirme büyük/küçük harf ve Türkçe karakterden bağımsızdır ("QNB Finansbank", "Finansbank" -> aynı logo).
     */
    function ui_company_logo(?string $name): ?string
    {
        static $aliases = [
            'mckinsey'              => 'mckinsey',
            'qnb'                   => 'qnb-finansbank',
            'finansbank'            => 'qnb-finansbank',
            'trendyol'              => 'trendyol',
            'hepsiburada'           => 'hepsiburada',
            'istanbul universitesi' => 'istanbul-universitesi',
            'akadal'                => 'akadal-technology',
            'microsoft'             => 'microsoft',
            'is bankasi'            => 'is-bankasi',
            'isbank'                => 'is-bankasi',
            'tumosan'               => 'tumosan',
            'trakya birlik'         => 'trakya-birlik',
            'trakyabirlik'          => 'trakya-birlik',
            'fiskobirlik'           => 'fiskobirlik',
            'fisko birlik'          => 'fiskobirlik',
        ];
        $name = trim((string)$name);
        if ($name === '') {
            return null;
        }
        $normal = strtr($name, ['İ' => 'i', 'I' => 'ı']);
        $normal = mb_strtolower($normal, 'UTF-8');
        $normal = strtr($normal, ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u']);
        $normal = trim((string)preg_replace('/[^a-z0-9]+/', ' ', $normal));
        foreach ($aliases as $needle => $file) {
            if (str_contains(' ' . $normal . ' ', $needle)
                && is_file(dirname(__DIR__, 2) . '/assets/img/logos/' . $file . '.png')) {
                return '/assets/img/logos/' . $file . '.png';
            }
        }
        return null;
    }

    /** Kare şirket işareti: logo varsa görsel, yoksa renkli baş harf kutusu. $class: kutunun stil sınıfı. */
    function ui_company_mark(?string $name, string $class = 'company-logo'): string
    {
        $logo = ui_company_logo($name);
        if ($logo !== null) {
            return '<img src="' . htmlspecialchars($logo) . '" alt="" class="' . htmlspecialchars($class) . ' company-logo-img" loading="lazy" decoding="async">';
        }
        return '<div class="' . htmlspecialchars($class) . '" style="' . ui_avatar_style($name) . '">' . htmlspecialchars(ui_initials($name)) . '</div>';
    }

    /** Satır içi küçük şirket işareti (metnin önünde): logo varsa 18 px görsel, yoksa bina ikonu. */
    function ui_company_icon(?string $name): string
    {
        $logo = ui_company_logo($name);
        if ($logo !== null) {
            return '<img src="' . htmlspecialchars($logo) . '" alt="" class="company-inline-logo" loading="lazy" decoding="async">';
        }
        return '<i class="bi bi-building" aria-hidden="true"></i>';
    }

    /** "₺45.000" biçimi (para birimi sembolüyle, Türkçe binlik ayracı). */
    function ui_money(float|int|string|null $amount, ?string $currency): string
    {
        if ($amount === null || $amount === '') {
            return '-';
        }
        $symbols = ['TRY' => '₺', 'USD' => '$', 'EUR' => '€'];
        $code = strtoupper((string)($currency ?: 'TRY'));
        return ($symbols[$code] ?? $code . ' ') . number_format((float)$amount, 0, ',', '.');
    }

    /** İlan son 7 günde mi açıldı? */
    function ui_is_new(?string $createdAt): bool
    {
        $ts = $createdAt ? strtotime($createdAt) : false;
        return $ts !== false && $ts >= strtotime('-7 days');
    }

    /** Son başvuruya kalan gün: ['label' => '12 gün kaldı', 'urgent' => bool] veya null. */
    function ui_deadline(?string $deadline): ?array
    {
        if (!$deadline) {
            return null;
        }
        $end = strtotime(date('Y-m-d', strtotime($deadline)));
        $today = strtotime(date('Y-m-d'));
        if ($end === false || $end < $today) {
            return null;
        }
        $days = (int)round(($end - $today) / 86400);
        return [
            'label'  => $days === 0 ? __('Bugün son gün') : __('{days} gün kaldı', ['days' => $days]),
            'urgent' => $days <= 7,
        ];
    }

    /** Mesaj zamanı: bugün "14:05", dün "Dün 14:05", daha eski "13.12.2026 14:05" */
    function ui_message_time(?string $at): string
    {
        $ts = $at ? strtotime($at) : false;
        if ($ts === false) {
            return '';
        }
        $day = date('Y-m-d', $ts);
        if ($day === date('Y-m-d')) {
            return date('H:i', $ts);
        }
        if ($day === date('Y-m-d', strtotime('-1 day'))) {
            return __('Dün') . ' ' . date('H:i', $ts);
        }
        return date('d.m.Y H:i', $ts);
    }
}
