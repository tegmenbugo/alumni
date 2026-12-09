<?php
/**
 * Eksik çeviri denetimi (CI): views/ ve src/ içinde __('...') / __js('...') ile işaretlenen her metnin
 * lang/en.php'de karşılığı olmalı. İngilizcede de aynı yazılan metinler (teknik terimler, kişi adları,
 * e-posta adresleri) tests/i18n/same-in-english.json listesindedir.
 *
 * Kullanım: php tests/i18n/check.php   (eksik varsa çıkış kodu 1)
 */
$root = dirname(__DIR__, 2);
$dictionary = require $root . '/lang/en.php';
$sameInEnglish = json_decode((string)file_get_contents(__DIR__ . '/same-in-english.json'), true) ?: [];

$files = [];
foreach (['views', 'src'] as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir));
    foreach ($it as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
sort($files);

$missing = [];
$total = 0;
foreach ($files as $path) {
    $source = (string)file_get_contents($path);
    if (!preg_match_all("/__(?:js)?\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", $source, $m)) {
        continue;
    }
    foreach ($m[1] as $raw) {
        $key = str_replace(["\\'", '\\\\'], ["'", '\\'], $raw); // PHP tek tırnak kaçışlarını çöz
        $total++;
        if (!array_key_exists($key, $dictionary) && !in_array($key, $sameInEnglish, true)) {
            $missing[$key][] = str_replace($root . '/', '', $path);
        }
    }
}

if ($missing) {
    fwrite(STDERR, count($missing) . " metnin İngilizce çevirisi lang/en.php içinde yok:\n");
    foreach ($missing as $key => $where) {
        fwrite(STDERR, "  - " . str_replace("\n", '⏎', mb_substr($key, 0, 100)) . "  (" . implode(', ', array_unique($where)) . ")\n");
    }
    exit(1);
}

echo "i18n: {$total} çeviri çağrısı, " . count($dictionary) . " sözlük girdisi · eksik çeviri yok\n";
