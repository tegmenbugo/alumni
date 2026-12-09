<?php
/**
 * Global yardımcı fonksiyonlar (index.php tarafından yüklenir).
 */

use App\Core\Lang;

if (!function_exists('__')) {
    /**
     * Arayüz metnini geçerli dile çevirir. Anahtar Türkçe metnin kendisidir; dil Türkçeyken
     * metin değişmeden döner. Bkz. App\Core\Lang.
     */
    function __(string $text, array $params = []): string
    {
        return Lang::t($text, $params);
    }
}

if (!function_exists('__js')) {
    /**
     * __() çevirisini tek tırnaklı bir JavaScript metninin içine güvenle yerleştirir: '<?= __js("Metin") ?>'
     * Yalnızca ters bölü, tek tırnak, satır sonu ve </script kaçırılır (Türkçe çıktı değişmez).
     */
    function __js(string $text, array $params = []): string
    {
        $escaped = strtr(__($text, $params), ['\\' => '\\\\', "'" => "\\'", "\n" => '\\n']);
        return str_ireplace('</script', '<\\/script', $escaped);
    }
}

if (!function_exists('__place')) {
    /** Yer adı çevirisi (bkz. App\Core\Lang::place). Türkçe arayüzde metin değişmez. */
    function __place(?string $text): string
    {
        return Lang::place($text);
    }
}

if (!function_exists('__field')) {
    /** Veritabanı alanının dile göre karşılığı ("title" -> İngilizcede doluysa "title_en"). Bkz. App\Core\Lang::field */
    function __field(array $row, string $field): string
    {
        return Lang::field($row, $field);
    }
}
