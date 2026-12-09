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
