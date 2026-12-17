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

    /**
     * Rol etiketi. Hafta 14: Bootstrap'ın pastel renkleri yerine sitenin lacivert-altın etiket sistemi
     * (.badge.tag-* stilleri head_meta.php içinde): mezun lacivert, öğrenci çerçeveli, akademisyen altın, admin koyu.
     */
    function ui_role_badge_class(?string $role): string
    {
        return match ($role) {
            'admin'   => 'tag tag-ink',
            'faculty' => 'tag tag-gold',
            'student' => 'tag tag-outline',
            default   => 'tag tag-navy',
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

    /** Hesap durumu etiketi. Herkese açık sayfalar "Aktif"i göstermez, yalnızca istisnaları (ui_status_is_notable). */
    function ui_status_badge(?string $status): array
    {
        return match ($status) {
            'pending'   => ['tag tag-gold', __('Onay Bekliyor')],
            'suspended' => ['tag tag-danger', __('Askıda')],
            default     => ['tag tag-quiet', __('Aktif')],
        };
    }

    /** Durum gösterilmeye değer mi? (aktif hesaplarda etiket kalabalık yaratır) */
    function ui_status_is_notable(?string $status): bool
    {
        return in_array($status, ['pending', 'suspended'], true);
    }

    /** Başvuru durumu rozeti: [css sınıfı, Türkçe etiket]. */
    function ui_application_status(?string $status): array
    {
        return match ($status) {
            'reviewing' => ['tag tag-gold', __('İnceleniyor')],
            'interview' => ['tag tag-navy', __('Mülakat Aşamasında')],
            'accepted'  => ['tag tag-ok', __('Kabul Edildi')],
            'rejected'  => ['tag tag-danger', __('Olumsuz Sonuçlandı')],
            'withdrawn' => ['tag tag-quiet', __('Geri Çekildi')],
            default     => ['tag tag-outline', __('Başvuru Alındı')],
        };
    }

    /** İlan yayın durumu: [rozet sınıfı, okunur etiket]. */
    function ui_job_status(?string $status): array
    {
        return match ($status) {
            'closed'   => ['tag tag-quiet', __('Kapandı')],
            'draft'    => ['tag tag-gold', __('Taslak')],
            'archived' => ['tag tag-quiet', __('Arşivlendi')],
            default    => ['tag tag-navy', __('Yayında')],
        };
    }

    /** Çalışma tipi etiketi: tek, sakin bir stil (tür metinden okunur); staj öğrenciler için altınla öne çıkar. */
    function ui_employment_badge_class(?string $type): string
    {
        return $type === 'Staj' ? 'tag tag-gold' : 'tag tag-outline';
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
            ' bmo '                 => 'bmo', // boşluklu: kelime içinde geçen "bmo" eşleşmesin
            'chobani'               => 'chobani',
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
        // Son başvuru bir takvim günüdür; "bugün" İstanbul'a göre (sunucu UTC'de)
        $end = strtotime(date('Y-m-d', strtotime($deadline)));
        $today = strtotime(\App\Core\Clock::today());
        if ($end === false || $end < $today) {
            return null;
        }
        $days = (int)round(($end - $today) / 86400);
        return [
            'label'  => $days === 0 ? __('Bugün son gün') : __('{days} gün kaldı', ['days' => $days]),
            'urgent' => $days <= 7,
        ];
    }

    /** Mesaj zamanı (UTC kayıt, İstanbul saatiyle): bugün "14:05", dün "Dün 14:05", daha eski "13.12.2026 14:05" */
    function ui_message_time(?string $at): string
    {
        $local = \App\Core\Clock::local($at);
        if ($local === null) {
            return '';
        }
        $now = \App\Core\Clock::now();
        $day = $local->format('Y-m-d');
        if ($day === $now->format('Y-m-d')) {
            return $local->format('H:i');
        }
        if ($day === $now->modify('-1 day')->format('Y-m-d')) {
            return __('Dün') . ' ' . $local->format('H:i');
        }
        return $local->format('d.m.Y H:i');
    }

    /** UTC zaman damgası -> İstanbul saatiyle "17.12.2026 20:14" (boşsa $empty) */
    function ui_datetime(?string $at, string $empty = '—'): string
    {
        $text = \App\Core\Clock::format('d.m.Y H:i', $at);
        return $text !== '' ? $text : $empty;
    }
}

if (!function_exists('ui_event_date')) {
    /**
     * Etkinlik tarihi parçaları (Hafta 14). Saatler İstanbul saatiyle saklandığı için dönüştürülmez.
     *   day "27", month "Aralık", month_short "Ara", weekday "Cumartesi", year "2026", time "18:30"
     *   long: TR "27 Aralık 2026, Cumartesi" · EN "Saturday, 27 December 2026"
     */
    function ui_event_date(?string $at): array
    {
        static $months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
        static $days = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
        $ts = $at ? strtotime($at) : false;
        if ($ts === false) {
            return ['day' => '', 'month' => '', 'month_short' => '', 'weekday' => '', 'year' => '', 'time' => '', 'long' => ''];
        }
        $month = __($months[(int)date('n', $ts) - 1]);
        $weekday = __($days[(int)date('N', $ts) - 1]);
        $day = date('j', $ts);
        $year = date('Y', $ts);
        return [
            'day'         => $day,
            'month'       => $month,
            'month_short' => mb_substr($month, 0, 3),
            'weekday'     => $weekday,
            'year'        => $year,
            'time'        => date('H:i', $ts),
            'long'        => \App\Core\Lang::current() === 'en'
                ? "{$weekday}, {$day} {$month} {$year}"
                : "{$day} {$month} {$year}, {$weekday}",
        ];
    }

    /** "27 Aralık 2026, Cumartesi · 18:30–21:30" (bitiş başka gündeyse bitiş tarihi de yazılır) */
    function ui_event_when(array $event): string
    {
        $start = ui_event_date($event['starts_at'] ?? null);
        $text = $start['long'] . ' · ' . $start['time'];
        if (!empty($event['ends_at'])) {
            $end = ui_event_date($event['ends_at']);
            $sameDay = substr((string)$event['ends_at'], 0, 10) === substr((string)$event['starts_at'], 0, 10);
            $text .= $sameDay ? '–' . $end['time'] : ' – ' . $end['long'] . ' · ' . $end['time'];
        }
        return $text;
    }

    /** Etkinlik türü etiketi (çevrilmiş) */
    function ui_event_type(?string $type): string
    {
        return __(\App\Models\Event::TYPES[$type ?? ''] ?? 'Etkinlik');
    }

    /** Katılım biçimi: [ikon, çevrilmiş etiket] */
    function ui_event_format(?string $format): array
    {
        return match ($format) {
            'online' => ['bi-camera-video', __('Çevrim içi')],
            'hybrid' => ['bi-broadcast', __('Hibrit')],
            default  => ['bi-geo-alt', __('Yüz yüze')],
        };
    }
}

if (!function_exists('ui_announcement_category')) {
    /** Duyuru kategorisi: [ikon, çevrilmiş etiket] (Hafta 14) */
    function ui_announcement_category(?string $category): array
    {
        $label = __(\App\Models\Announcement::CATEGORIES[$category ?? ''] ?? 'Genel');
        return match ($category) {
            'career'      => ['bi-briefcase', $label],
            'academic'    => ['bi-mortarboard', $label],
            'scholarship' => ['bi-award', $label],
            default       => ['bi-megaphone', $label],
        };
    }

    /** UTC zaman damgasının İstanbul'daki tarih parçaları (ui_event_date ile aynı biçim) */
    function ui_local_date_parts(?string $utc): array
    {
        return ui_event_date(\App\Core\Clock::format('Y-m-d H:i:s', $utc) ?: null);
    }
}
