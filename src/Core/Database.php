<?php
namespace App\Core;

use PDO;
use PDOException;

/**
 * Database Bağlantı Yöneticisi (PDO Singleton)
 * SQLite ve MySQL destekli, .env ortam değişkenleriyle yapılandırılan,
 * ddd.md migrasyonlarını otomatik yöneten veritabanı çekirdeği.
 */
class Database
{
    private static ?PDO $instance = null;

    public static function connect(): PDO
    {
        if (self::$instance === null) {
            Env::load();

            $connection = Env::get('DB_CONNECTION', 'sqlite');

            if ($connection === 'mysql') {
                self::$instance = self::connectMysql();
            } else {
                self::$instance = self::connectSqlite();
            }

            // Yeni migrasyonların hocanın talimatı gereği ("just create dont migrate")
            // otomatik uygulanmaması için migrasyonlar php migrate.php ile manuel yürütülür.
            $autoMigrate = Env::get('AUTO_MIGRATE', false);
            if ($autoMigrate) {
                try {
                    Migration::run(self::$instance);
                    if (class_exists(\Database\Seeders\DatabaseSeeder::class)) {
                        \Database\Seeders\DatabaseSeeder::run(self::$instance);
                    }
                } catch (\Exception $e) {
                    error_log("Migrasyon uyarısı: " . $e->getMessage());
                }
            }
        }

        return self::$instance;
    }

    private static function connectSqlite(): PDO
    {
        $dbPath = Env::get('DB_DATABASE', 'data/alumni.sqlite');

        // Göreceli yolları tam dosya yoluna çevir
        if (!str_starts_with($dbPath, '/')) {
            $dbPath = dirname(__DIR__, 2) . '/' . ltrim($dbPath, '/');
        }

        $dbDir = dirname($dbPath);
        if (!is_dir($dbDir)) {
            @mkdir($dbDir, 0777, true);
        }

        try {
            $pdo = new PDO("sqlite:" . $dbPath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec("PRAGMA foreign_keys = ON;");
            return $pdo;
        } catch (PDOException $e) {
            // Hafta 14: Hata ekrana düz metin olarak yazılıp çalışma durdurulmaz (kullanıcı ham SQL hatasını
            // ve dosya yolunu görüyordu, /api/health de JSON yerine düz metin dönüyordu). İstisna fırlatılır:
            // web sayfalarında 5xx Guardian'ın 500 sayfası, API'de JSON hata, sağlık kontrolünde 503 "unhealthy".
            // Ayrıntı (dosya yolu dahil) yalnızca sunucu günlüğüne yazılır.
            error_log('SQLite veritabanı bağlantı hatası: ' . $e->getMessage());
            throw new PDOException('Veritabanına bağlanılamadı.', (int)$e->getCode(), $e);
        }
    }

    private static function connectMysql(): PDO
    {
        $host = Env::get('DB_HOST', 'db');
        $port = Env::get('DB_PORT', '3306');
        $database = Env::get('DB_DATABASE_NAME', 'alumni_db');
        $username = Env::get('DB_USERNAME', 'alumni_user');
        $password = Env::get('DB_PASSWORD', 'alumni_secret_password');

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
            return new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            error_log("MySQL bağlantısı kurulamadı ({$host}:{$port}), SQLite yedeğine dönülüyor: " . $e->getMessage());
            return self::connectSqlite();
        }
    }
}
