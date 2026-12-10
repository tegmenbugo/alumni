<?php
namespace App\Core;

/**
 * Basit sayfalama (Hafta 14 geri bildirim): listeler büyüdükçe sayfa başına 12-15 kayıt gösterilir.
 * Veri zaten filtrelenmiş bir dizi olarak gelir; sayfa numarası URL'deki parametreden (?page=2) okunur.
 * Kayıt sayısı birkaç yüzü geçerse SQL LIMIT/OFFSET'e taşınabilir.
 */
class Paginator
{
    /**
     * @return array{items: array, page: int, pages: int, total: int, perPage: int, param: string, from: int, to: int}
     */
    public static function paginate(array $items, int $perPage, string $param = 'page'): array
    {
        $total = count($items);
        $pages = max(1, (int)ceil($total / max(1, $perPage)));
        $raw = $_GET[$param] ?? 1;
        $page = is_numeric($raw) ? (int)$raw : 1;
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        return [
            'items'   => array_slice(array_values($items), $offset, $perPage),
            'page'    => $page,
            'pages'   => $pages,
            'total'   => $total,
            'perPage' => $perPage,
            'param'   => $param,
            'from'    => $total ? $offset + 1 : 0,
            'to'      => min($offset + $perPage, $total),
        ];
    }

    /** Mevcut sorgu parametreleri korunarak belirli sayfanın adresi */
    public static function url(array $pager, int $page, string $fragment = ''): string
    {
        $query = $_GET;
        if ($page <= 1) {
            unset($query[$pager['param']]);
        } else {
            $query[$pager['param']] = $page;
        }
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return $path . ($query ? '?' . http_build_query($query) : '') . ($fragment !== '' ? '#' . $fragment : '');
    }
}
