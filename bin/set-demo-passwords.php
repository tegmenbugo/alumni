<?php
/**
 * Demo Hesap Parolası Üretici (CLI) - Hafta 13 Güvenlik
 *
 * Canlı sistemde demo hesapların (alumnus / student / faculty) herkese açık bir parolası yoktur.
 * Bu komut her demo hesaba GÜÇLÜ ve RASTGELE bir parola üretir, Bcrypt ile kaydeder ve
 * parolaları YALNIZCA BİR KEZ terminale yazdırır. Parolalar hiçbir dosyaya, loga veya Git'e yazılmaz.
 * Ders yürütücüsüne (değerlendirme için) özel olarak iletilir.
 *
 * Kullanım (sunucuda, uygulama konteynerinin içinde):
 *   php bin/set-demo-passwords.php                       -> varsayılan 3 demo hesap
 *   php bin/set-demo-passwords.php ornek@alumni.iu.edu.tr -> yalnızca verilen hesap(lar)
 *
 * Güvenlik:
 *   - Yalnızca komut satırından çalışır (web'den erişilirse 404).
 *   - admin rolündeki hesapların parolası bu komutla DEĞİŞTİRİLEMEZ.
 *   - Komutu tekrar çalıştırmak eski demo parolalarını geçersiz kılar (parola döndürme).
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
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

use App\Core\Env;
use App\Core\Database;
use App\Models\User;
use App\Models\LoginAttempt;

Env::load();

const DEFAULT_DEMO_ACCOUNTS = [
    'elif.kaya@alumni.iu.edu.tr',
    'ayse.yilmaz@alumni.iu.edu.tr',
    'dr.aydin@iu.edu.tr',
];

/**
 * Okunması ve yazılması kolay, güçlü parola: 4 grup x 4 karakter (ör. "Kp7d-...").
 * Karışabilecek karakterler (0/O, 1/l/I) kullanılmaz. ~92 bit rastgelelik.
 */
function generatePassword(): string
{
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($alphabet) - 1;

    do {
        $groups = [];
        for ($g = 0; $g < 4; $g++) {
            $chunk = '';
            for ($i = 0; $i < 4; $i++) {
                $chunk .= $alphabet[random_int(0, $max)];
            }
            $groups[] = $chunk;
        }
        $password = implode('-', $groups);
    } while (User::validatePasswordStrength($password) !== null
        || !preg_match('/[a-z]/', $password)
        || !preg_match('/[A-Z]/', $password));

    return $password;
}

$emails = array_slice($argv, 1);
if ($emails === []) {
    $emails = DEFAULT_DEMO_ACCOUNTS;
}

$db = Database::connect();
$find = $db->prepare("SELECT id, name, email, role, status FROM users WHERE LOWER(email) = :email LIMIT 1");

$results = [];
foreach ($emails as $email) {
    $email = strtolower(trim($email));
    $find->execute([':email' => $email]);
    $user = $find->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $results[] = [$email, '-', '⚠️  Kullanıcı bulunamadı, atlandı'];
        continue;
    }
    if (($user['role'] ?? '') === 'admin') {
        $results[] = [$email, 'admin', '⛔ admin hesabı bu komutla değiştirilemez, atlandı'];
        continue;
    }

    $password = generatePassword();
    User::updatePassword((int)$user['id'], $password);
    LoginAttempt::clear($email);

    if (($user['status'] ?? 'active') !== 'active') {
        $password .= '   (dikkat: hesap durumu ' . $user['status'] . ')';
    }
    $results[] = [$email, $user['role'], $password];
}

echo "\n🔐 Demo hesap parolaları yenilendi (" . date('Y-m-d H:i') . ")\n";
echo str_repeat('-', 78) . "\n";
printf("%-32s %-10s %s\n", 'E-POSTA', 'ROL', 'YENİ PAROLA');
echo str_repeat('-', 78) . "\n";
foreach ($results as [$email, $role, $info]) {
    printf("%-32s %-10s %s\n", $email, $role, $info);
}
echo str_repeat('-', 78) . "\n";
echo "Bu parolalar yalnızca şimdi gösterildi ve hiçbir yere kaydedilmedi.\n";
echo "Güvenli bir yere not edin; kaybederseniz komutu tekrar çalıştırın (eskiler geçersiz olur).\n\n";
