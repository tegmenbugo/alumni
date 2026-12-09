<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use PDO;

/**
 * BackupService (Veritabanı Yedekleme - Hafta 13 Canlı Ortam Sağlamlığı)
 *
 * Canlı sistemin tüm verisi tek bir SQLite dosyasındadır (Docker volume). Bu servis, uygulama
 * çalışırken bile tutarlı bir kopya alan SQLite "VACUUM INTO" komutuyla data/backups/ altına
 * zaman damgalı yedek üretir. Her tür için ayrı saklama sınırı vardır (RETENTION): sık yapılan
 * deploy'lar günlük yedekleri silmez.
 *
 * Yedek ne zaman alınır?
 *   - Her deploy'da migrasyonlardan ÖNCE (docker/entrypoint.sh -> "pre-deploy")
 *   - Coolify "Scheduled Tasks" ile günlük (php bin/backup-db.php daily)
 *   - Admin panelinden elle ("manual"); admin yedeği indirip sunucu dışında saklayabilir
 *
 * Güvenlik: data/ klasörü web'den erişilemez (.htaccess beyaz liste + .sqlite yasağı);
 * indirme yalnızca admin oturumu ve dosya adı doğrulamasıyla yapılır.
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class BackupService
{
    /** Tür başına saklanan en yeni yedek sayısı */
    public const RETENTION = ['daily' => 14, 'pre-deploy' => 7, 'manual' => 10];
    private const NAME_PATTERN = '/^alumni-\d{8}-\d{6}-(manual|daily|pre-deploy)\.sqlite$/';

    public static function directory(): string
    {
        return dirname(__DIR__, 2) . '/data/backups';
    }

    /**
     * Yeni yedek oluşturur.
     * @return array{success: bool, message: string, file?: string, size?: int}
     */
    public static function create(string $label = 'manual'): array
    {
        if (!in_array($label, ['manual', 'daily', 'pre-deploy'], true)) {
            $label = 'manual';
        }

        $driver = strtolower((string)Env::get('DB_CONNECTION', 'sqlite'));
        if ($driver !== 'sqlite') {
            return ['success' => false, 'message' => 'Yedekleme yalnızca SQLite veritabanı için desteklenir (MySQL için mysqldump kullanın).'];
        }

        $dir = self::directory();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            return ['success' => false, 'message' => 'Yedek klasörü oluşturulamadı: data/backups'];
        }

        $name = sprintf('alumni-%s-%s.sqlite', date('Ymd-His'), $label);
        $path = $dir . '/' . $name;

        try {
            $db = Database::connect();
            // VACUUM INTO: çalışan veritabanının tutarlı ve sıkıştırılmış kopyası (SQLite >= 3.27)
            $stmt = $db->prepare('VACUUM INTO :path');
            $stmt->execute([':path' => $path]);
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Yedek alınamadı: ' . $e->getMessage()];
        }

        $removed = self::prune();

        return [
            'success' => true,
            'message' => "Yedek oluşturuldu: {$name}" . ($removed > 0 ? " ({$removed} eski yedek silindi)" : ''),
            'file'    => $name,
            'size'    => (int)@filesize($path),
        ];
    }

    /**
     * Her tür için en yeni RETENTION[tür] yedeği tutar, eskileri siler.
     */
    public static function prune(): int
    {
        $removed = 0;
        $seen = [];
        foreach (self::list() as $file) {
            $label = $file['label'];
            $seen[$label] = ($seen[$label] ?? 0) + 1;
            if ($seen[$label] > (self::RETENTION[$label] ?? 10)
                && @unlink(self::directory() . '/' . $file['name'])) {
                $removed++;
            }
        }
        return $removed;
    }

    /**
     * Yedekler (en yeni önce).
     * @return array<int, array{name: string, size: int, created_at: string, label: string}>
     */
    public static function list(): array
    {
        $dir = self::directory();
        if (!is_dir($dir)) {
            return [];
        }

        $files = [];
        foreach (scandir($dir) ?: [] as $name) {
            if (!preg_match(self::NAME_PATTERN, $name)) {
                continue;
            }
            $full = $dir . '/' . $name;
            preg_match('/-(manual|daily|pre-deploy)\.sqlite$/', $name, $m);
            $files[] = [
                'name'       => $name,
                'size'       => (int)filesize($full),
                'created_at' => date('Y-m-d H:i:s', (int)filemtime($full)),
                'label'      => $m[1] ?? 'manual',
            ];
        }

        usort($files, static fn ($a, $b) => strcmp($b['name'], $a['name']));
        return $files;
    }

    /**
     * Güvenli dosya yolu: yalnızca bu servisin ürettiği adlar kabul edilir (path traversal engeli).
     */
    public static function pathFor(string $name): ?string
    {
        if (!preg_match(self::NAME_PATTERN, $name)) {
            return null;
        }
        $path = self::directory() . '/' . $name;
        return is_file($path) ? $path : null;
    }
}
