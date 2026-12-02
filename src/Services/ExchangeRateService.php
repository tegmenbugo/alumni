<?php
namespace App\Services;

use App\Core\Env;
use App\Middlewares\LoggerMiddleware;

/**
 * ExchangeRateService (Servis Katmanı & Dış Servis Entegrasyonu - Hafta 12 Görev 6)
 *
 * İş ilanlarındaki maaşları (TRY / USD / EUR) diğer para birimlerine çevirmek için
 * Frankfurter API'sinden (Avrupa Merkez Bankası - ECB referans kurları) güncel kurları alır.
 *   - API anahtarı veya hesap gerektirmez: https://frankfurter.dev
 *   - ECB kurları iş günlerinde günde bir kez (~16:00 CET) güncellenir.
 *
 * Dayanıklılık (Resilience) kuralları:
 *   1. Önbellek: Kurlar data/cache/exchange_rates.json dosyasında EXCHANGE_RATE_CACHE_TTL (vars. 6 saat) saklanır;
 *      her sayfa isteğinde dış servise gidilmez.
 *   2. Bayat önbellek (stale cache): Servis çökerse son başarılı kurlar kullanılmaya devam edilir.
 *   3. Geri çekilme (backoff): Başarısız bir istekten sonra 5 dakika boyunca tekrar denenmez (sayfalar yavaşlamaz).
 *   4. Hiç kur yoksa çeviri gösterilmez; uygulama asla çökmez.
 *   5. Veritabanında maaşın orijinal para birimi saklanır; çeviri yalnızca gösterim içindir.
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class ExchangeRateService
{
    /** JobPosting::validate() ile aynı para birimleri (ddd.md Bölüm 9.2 - Kural 3). */
    public const SUPPORTED = ['TRY', 'USD', 'EUR'];

    public const PROVIDER = 'Frankfurter (European Central Bank)';

    private const BASE = 'EUR';
    private const DEFAULT_API_URL = 'https://api.frankfurter.dev/v1';
    private const DEFAULT_CACHE_TTL = 21600;   // 6 saat
    private const FAILURE_BACKOFF = 300;       // 5 dakika
    private const HTTP_TIMEOUT = 5;

    private static ?array $memo = null;

    /**
     * Güncel kurları döner (EUR bazlı).
     *
     * @return array{available: bool, provider: string, base: string, date: ?string,
     *               rates: array<string, float>, source: string, fetched_at: ?string}
     *   source: 'live' | 'cache' | 'stale-cache' | 'unavailable'
     */
    public static function getRates(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        $cache = self::readCache();
        $ttl   = (int)Env::get('EXCHANGE_RATE_CACHE_TTL', self::DEFAULT_CACHE_TTL);
        $now   = time();

        $hasRates   = !empty($cache['rates']);
        $isFresh    = $hasRates && ($now - (int)($cache['fetched_at'] ?? 0)) < $ttl;
        $inBackoff  = ($now - (int)($cache['last_failure_at'] ?? 0)) < self::FAILURE_BACKOFF;

        if ($isFresh) {
            return self::$memo = self::result($cache, 'cache');
        }

        if (!$inBackoff) {
            $live = self::fetchLive();
            if ($live !== null) {
                self::writeCache($live);
                return self::$memo = self::result($live, 'live');
            }
            $cache['last_failure_at'] = $now;
            self::writeCache($cache);
        }

        if ($hasRates) {
            return self::$memo = self::result($cache, 'stale-cache');
        }

        return self::$memo = [
            'available'  => false,
            'provider'   => self::PROVIDER,
            'base'       => self::BASE,
            'date'       => null,
            'rates'      => [],
            'source'     => 'unavailable',
            'fetched_at' => null,
        ];
    }

    /**
     * Tutarı bir para biriminden diğerine çevirir (EUR üzerinden çapraz kur). Kur yoksa null.
     */
    public static function convert(float $amount, string $from, string $to): ?float
    {
        $from = strtoupper(trim($from));
        $to   = strtoupper(trim($to));

        if (!in_array($from, self::SUPPORTED, true) || !in_array($to, self::SUPPORTED, true)) {
            return null;
        }
        if ($from === $to) {
            return $amount;
        }

        $rates = self::getRates();
        if (!$rates['available'] || empty($rates['rates'][$from]) || empty($rates['rates'][$to])) {
            return null;
        }

        return $amount / $rates['rates'][$from] * $rates['rates'][$to];
    }

    /**
     * 1 birim $from'un $to cinsinden değeri. Kur yoksa null.
     */
    public static function rate(string $from, string $to): ?float
    {
        return self::convert(1.0, $from, $to);
    }

    /**
     * Bir ilanın maaş aralığını diğer desteklenen para birimlerine çevirir.
     * Maaş girilmemişse veya kur yoksa null döner.
     *
     * @return array{currency: string, conversions: array<string, array{min: ?float, max: ?float}>,
     *               rate_date: ?string, source: string, provider: string}|null
     */
    public static function convertSalary(array $job): ?array
    {
        $min = isset($job['salary_min']) && $job['salary_min'] !== '' ? (float)$job['salary_min'] : null;
        $max = isset($job['salary_max']) && $job['salary_max'] !== '' ? (float)$job['salary_max'] : null;
        if ($min === null && $max === null) {
            return null;
        }

        $currency = strtoupper((string)($job['salary_currency'] ?? 'TRY'));
        if (!in_array($currency, self::SUPPORTED, true)) {
            return null;
        }

        $rates = self::getRates();
        if (!$rates['available']) {
            return null;
        }

        $conversions = [];
        foreach (self::SUPPORTED as $target) {
            if ($target === $currency) {
                continue;
            }
            $conversions[$target] = [
                'min' => $min !== null ? round(self::convert($min, $currency, $target), 2) : null,
                'max' => $max !== null ? round(self::convert($max, $currency, $target), 2) : null,
            ];
        }

        return [
            'currency'    => $currency,
            'conversions' => $conversions,
            'rate_date'   => $rates['date'],
            'source'      => $rates['source'],
            'provider'    => $rates['provider'],
        ];
    }

    /**
     * İlan listesine 'salary_converted' alanını ekler.
     * Hiçbir ilanda maaş yoksa dış servise hiç istek atılmaz.
     */
    public static function attachSalaryConversions(array $jobs): array
    {
        foreach ($jobs as $i => $job) {
            $jobs[$i]['salary_converted'] = self::convertSalary($job);
        }
        return $jobs;
    }

    /**
     * Görünüm katmanı için para birimi sembolüyle biçimlendirme (örn: "$1.250", "₺45.000").
     */
    public static function format(?float $amount, string $currency): string
    {
        if ($amount === null) {
            return '-';
        }
        $symbols = ['TRY' => '₺', 'USD' => '$', 'EUR' => '€'];
        return ($symbols[$currency] ?? $currency . ' ') . number_format($amount, 0, ',', '.');
    }

    // =========================================================================
    // DIŞ SERVİS İSTEMCİSİ & ÖNBELLEK
    // =========================================================================

    private static function fetchLive(): ?array
    {
        if (!function_exists('curl_init')) {
            self::writeLog('FAIL', 'PHP cURL eklentisi yüklü değil.');
            return null;
        }

        $apiUrl  = rtrim((string)Env::get('EXCHANGE_RATE_API_URL', self::DEFAULT_API_URL), '/');
        $symbols = implode(',', array_diff(self::SUPPORTED, [self::BASE]));
        $url     = $apiUrl . '/latest?base=' . self::BASE . '&symbols=' . rawurlencode($symbols);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 2,
            CURLOPT_TIMEOUT        => self::HTTP_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => self::HTTP_TIMEOUT,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            CURLOPT_USERAGENT      => 'AlumniTrackingSystem/1.0 (PHP cURL)',
        ]);
        $body     = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        unset($ch);

        if ($curlErr !== '' || $httpCode !== 200) {
            self::writeLog('FAIL', $curlErr !== '' ? "Bağlantı hatası: {$curlErr}" : "HTTP {$httpCode}");
            return null;
        }

        $data = json_decode((string)$body, true);
        $rates = [self::BASE => 1.0];
        foreach (self::SUPPORTED as $code) {
            if ($code === self::BASE) {
                continue;
            }
            $value = $data['rates'][$code] ?? null;
            if (!is_numeric($value) || (float)$value <= 0) {
                self::writeLog('FAIL', "Geçersiz yanıt: {$code} kuru bulunamadı.");
                return null;
            }
            $rates[$code] = (float)$value;
        }

        $result = [
            'base'       => self::BASE,
            'date'       => is_string($data['date'] ?? null) ? $data['date'] : null,
            'rates'      => $rates,
            'fetched_at' => time(),
        ];
        self::writeLog('OK', sprintf('ECB %s · 1 EUR = %s USD = %s TRY', $result['date'] ?? '?', $rates['USD'], $rates['TRY']));
        return $result;
    }

    private static function result(array $data, string $source): array
    {
        return [
            'available'  => true,
            'provider'   => self::PROVIDER,
            'base'       => self::BASE,
            'date'       => $data['date'] ?? null,
            'rates'      => $data['rates'],
            'source'     => $source,
            'fetched_at' => !empty($data['fetched_at']) ? date('c', (int)$data['fetched_at']) : null,
        ];
    }

    private static function cacheFile(): string
    {
        return dirname(__DIR__, 2) . '/data/cache/exchange_rates.json';
    }

    private static function readCache(): array
    {
        $file = self::cacheFile();
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string)@file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    private static function writeCache(array $data): void
    {
        $file = self::cacheFile();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }

    private static function writeLog(string $status, string $detail): void
    {
        $line = sprintf("[%s] [%s] provider:frankfurter detail:\"%s\"\n", date('Y-m-d H:i:s'), $status, $detail);
        @file_put_contents(LoggerMiddleware::getLogDirectory() . '/exchange.log', $line, FILE_APPEND | LOCK_EX);
    }
}
