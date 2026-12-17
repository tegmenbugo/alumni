<?php
namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Clock · Uygulamanın saati (Hafta 14)
 *
 * Sunucu UTC'de çalışır ve zaman damgaları (created_at, applied_at, read_at ...) veritabanına UTC olarak
 * yazılır. Kullanıcıya gösterirken ve "bugün" gibi takvim günü kararlarında İstanbul saati kullanılır.
 * Böylece eski ve yeni kayıtlar aynı kalır; yalnızca gösterim 3 saat ileri alınır.
 *
 * İstisna: etkinlik saatleri (events.starts_at/ends_at) düzenleyicinin girdiği İstanbul saatiyle saklanır
 * ve dönüştürülmeden gösterilir (bkz. App\Models\Event).
 */
final class Clock
{
    public const TIMEZONE = 'Europe/Istanbul';

    private static function zone(): DateTimeZone
    {
        static $zone = null;
        return $zone ??= new DateTimeZone(self::TIMEZONE);
    }

    /** Şu an, İstanbul saatiyle */
    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::zone());
    }

    /** İstanbul'da bugünün tarihi: "2026-12-17" */
    public static function today(): string
    {
        return self::now()->format('Y-m-d');
    }

    /** İstanbul'da içinde bulunulan yıl */
    public static function year(): int
    {
        return (int)self::now()->format('Y');
    }

    /** Veritabanındaki UTC zaman damgası -> İstanbul saati (boş veya geçersizse null) */
    public static function local(?string $utc): ?DateTimeImmutable
    {
        if ($utc === null || trim($utc) === '') {
            return null;
        }
        try {
            return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(self::zone());
        } catch (\Exception) {
            return null;
        }
    }

    /** UTC zaman damgasını İstanbul saatiyle biçimlendirir: Clock::format('d.m.Y H:i', $row['applied_at']) */
    public static function format(string $format, ?string $utc): string
    {
        return self::local($utc)?->format($format) ?? '';
    }
}
