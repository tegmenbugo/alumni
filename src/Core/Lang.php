<?php
namespace App\Core;

/**
 * Lang (Çok Dilli Arayüz / i18n - Hafta 13 · Feedback 7)
 *
 * Tasarım ilkesi: Türkçe arayüz HİÇ değişmez.
 *   - Çeviri anahtarı Türkçe metnin kendisidir: __('Mezun Rehberi')
 *   - Dil "tr" iken metin olduğu gibi döner (Türkçe çıktı bayt bayt aynıdır).
 *   - Dil "en" iken lang/en.php sözlüğüne bakılır; çevirisi olmayan metin Türkçe gösterilir
 *     (eksik bir çeviri sayfayı asla bozmaz, yalnızca o metin Türkçe kalır).
 *
 * Dil seçimi: varsayılan Türkçe. Navbar'daki TR / EN seçici ?lang=en ile dili değiştirir;
 * seçim 1 yıllık "lang" çerezinde saklanır ve adres temizlenir. Mevcut hiçbir adres değişmez.
 * API (JSON) yanıtları ve e-postalar Türkçe kalır.
 */
class Lang
{
    public const SUPPORTED = ['tr', 'en'];
    public const DEFAULT = 'tr';
    private const COOKIE = 'lang';

    private static ?string $current = null;
    private static ?array $dictionary = null;

    /**
     * Front controller'da her istekte, çıktıdan önce çağrılır.
     * ?lang=xx geldiyse çerezi ayarlar ve parametresiz adrese yönlendirir (yalnızca GET).
     */
    public static function boot(): void
    {
        $requested = isset($_GET['lang']) ? strtolower((string)$_GET['lang']) : null;

        if ($requested !== null && in_array($requested, self::SUPPORTED, true)) {
            self::$current = $requested;
            if (!headers_sent()) {
                setcookie(self::COOKIE, $requested, [
                    'expires'  => time() + 365 * 24 * 3600,
                    'path'     => '/',
                    'secure'   => Security::isHttps(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
                $path  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
                $query = $_GET;
                unset($query['lang']);
                $target = $path . ($query ? '?' . http_build_query($query) : '');
                header('Location: ' . $target, true, 302);
                exit;
            }
            return;
        }

        $cookie = isset($_COOKIE[self::COOKIE]) ? strtolower((string)$_COOKIE[self::COOKIE]) : null;
        self::$current = in_array($cookie, self::SUPPORTED, true) ? $cookie : self::DEFAULT;
    }

    public static function current(): string
    {
        return self::$current ?? self::DEFAULT;
    }

    public static function isEnglish(): bool
    {
        return self::current() === 'en';
    }

    /**
     * Çeviri. $params verilirse {anahtar} yer tutucuları değiştirilir (değerler çağıran tarafından
     * gerekiyorsa htmlspecialchars ile kaçırılmalıdır).
     */
    public static function t(string $text, array $params = []): string
    {
        if (self::current() !== self::DEFAULT) {
            $dictionary = self::dictionary();
            // Boş çeviri bilinçli olabilir (cümle parçası diğer dilde gereksizse); yalnızca anahtar yoksa Türkçe kalır
            if (array_key_exists($text, $dictionary)) {
                $text = $dictionary[$text];
            }
        }

        if ($params === []) {
            return $text;
        }

        $replace = [];
        foreach ($params as $key => $value) {
            $replace['{' . $key . '}'] = (string)$value;
        }
        return strtr($text, $replace);
    }

    /**
     * Aynı sayfanın diğer dildeki adresi (dil seçici için).
     */
    public static function switchUrl(string $lang, bool $keepQuery = true): string
    {
        $path  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        // Hata sayfaları sorgu metnini taşımaz: 404 adresteki ?reason gibi metinleri sayfaya geri yazmamalı
        $query = $keepQuery ? $_GET : [];
        $query['lang'] = $lang;
        return $path . '?' . http_build_query($query);
    }

    /**
     * Serbest metin yer adını (ilan konumu, profil şehri) geçerli dile çevirir.
     * "Berlin, Almanya" -> "Berlin, Germany", "İstanbul / Hibrit" -> "Istanbul / Hybrid".
     * Ayraçlar (virgül, eğik çizgi, tire, orta nokta) ve boşluklar korunur; sözlükte olmayan parça
     * yazıldığı gibi kalır. Türkçe arayüzde metin hiç değişmez.
     */
    public static function place(?string $text): string
    {
        $text = (string)$text;
        if ($text === '' || !self::isEnglish()) {
            return $text;
        }

        static $places = null;
        if ($places === null) {
            $file = dirname(__DIR__, 2) . '/lang/places/en.php';
            $places = is_file($file) ? (array)require $file : [];
        }

        // Önce metnin tamamı (ör. "Uzaktan / Remote"), sonra parçalar
        $whole = trim($text);
        if (isset($places[$whole])) {
            return $places[$whole];
        }

        $parts = preg_split('/(\s*[,\/·–-]\s*)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        foreach ($parts as $i => $part) {
            if ($i % 2 === 1) {
                continue; // ayraç
            }
            $key = trim($part);
            if ($key !== '' && isset($places[$key])) {
                $parts[$i] = str_replace($key, $places[$key], $part);
            }
        }
        return implode('', $parts);
    }

    /**
     * Veritabanı satırındaki alanın geçerli dildeki karşılığı: İngilizce arayüzde "{alan}_en" doluysa
     * o, değilse orijinal alan döner (ör. ilan başlığı). Türkçe arayüzde daima orijinal alan.
     */
    public static function field(array $row, string $field): string
    {
        if (self::isEnglish()) {
            $english = trim((string)($row[$field . '_en'] ?? ''));
            if ($english !== '') {
                return $english;
            }
        }
        return (string)($row[$field] ?? '');
    }

    /** <html lang> ve og:locale için */
    public static function locale(): string
    {
        return self::isEnglish() ? 'en_US' : 'tr_TR';
    }

    private static function dictionary(): array
    {
        if (self::$dictionary === null) {
            $file = dirname(__DIR__, 2) . '/lang/' . self::current() . '.php';
            $loaded = is_file($file) ? require $file : [];
            self::$dictionary = is_array($loaded) ? $loaded : [];
        }
        return self::$dictionary;
    }
}
