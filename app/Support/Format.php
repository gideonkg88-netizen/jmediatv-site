<?php

namespace App\Support;

use Carbon\Carbon;

class Format
{
    /** 5400 -> "1h 30m", 300 -> "5m". */
    public static function duration(?float $seconds): ?string
    {
        if ($seconds === null || $seconds <= 0) {
            return null;
        }
        $m = (int) round($seconds / 60);
        $h = intdiv($m, 60);
        return $h > 0 ? ($m % 60 ? "{$h}h " . ($m % 60) . 'm' : "{$h}h") : max($m, 1) . 'm';
    }

    public static function date(?string $iso): ?string
    {
        return $iso ? Carbon::parse($iso)->timezone('Africa/Nairobi')->format('j M Y') : null;
    }

    public static function dateTime(?string $iso): ?string
    {
        return $iso ? Carbon::parse($iso)->timezone('Africa/Nairobi')->format('j M Y, H:i') : null;
    }

    public static function relative(?string $iso): ?string
    {
        if (!$iso) {
            return null;
        }
        $t = Carbon::parse($iso);
        return $t->diffInSeconds() < 60 ? 'just now' : $t->diffForHumans();
    }

    /** 254712345678 -> "0712 345 678". */
    public static function phone(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '254') && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 3);
        }
        return strlen($digits) === 10 ? substr($digits, 0, 4) . ' ' . substr($digits, 4, 3) . ' ' . substr($digits, 7) : $phone;
    }

    public static function progress(?float $position, ?float $duration): ?float
    {
        if (!$position || !$duration || $duration <= 0) {
            return null;
        }
        return max(0, min(1, $position / $duration));
    }

    public static function initials(?string $name): string
    {
        $parts = array_values(array_filter(preg_split('/\s+/', trim((string) $name))));
        return strtoupper(implode('', array_map(fn ($p) => mb_substr($p, 0, 1), array_slice($parts, 0, 2)))) ?: 'J';
    }
}
