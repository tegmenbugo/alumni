<?php
/**
 * Veritabanı Yedekleme Komutu (CLI) - Hafta 13
 *
 * Kullanım (uygulama konteynerinin içinde):
 *   php bin/backup-db.php              -> "manual" etiketli yedek
 *   php bin/backup-db.php daily        -> günlük yedek (Coolify Scheduled Task)
 *   php bin/backup-db.php pre-deploy   -> deploy öncesi yedek (docker/entrypoint.sh)
 *
 * Yedekler data/backups/ altına yazılır; tür başına sınırlı sayıda saklanır (BackupService::RETENTION).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);

spl_autoload_register(function ($class) use ($root) {
    if (str_starts_with($class, 'App\\')) {
        $file = $root . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (file_exists($file)) {
            require $file;
        }
    }
});

// __() çeviri yardımcısı (modeller doğrulama mesajlarında kullanır)
require_once dirname(__DIR__) . '/src/Core/helpers.php';

App\Core\Env::load();

$result = App\Services\BackupService::create($argv[1] ?? 'manual');

echo ($result['success'] ? '💾 ' : '⚠️  ') . $result['message'] . PHP_EOL;
if (!empty($result['size'])) {
    echo '   Boyut: ' . number_format($result['size'] / 1024, 1) . ' KB · Klasör: data/backups' . PHP_EOL;
}

exit($result['success'] ? 0 : 1);
