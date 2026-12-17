<?php

namespace App\Support;

/**
 * Small presentation helpers shared by Blade views.
 */
final class Format
{
    /**
     * 5400 => "1h 30m", 2700 => "45m", 0 => "0m".
     */
    public static function duration(int|float $seconds): string
    {
        $seconds = max(0, (int) round($seconds));
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0) {
            return $minutes > 0 ? "{$hours}h {$minutes}m" : "{$hours}h";
        }

        if ($minutes > 0) {
            return "{$minutes}m";
        }

        return $seconds > 0 ? '<1m' : '0m';
    }

    /**
     * 1500 => "25:00".
     */
    public static function clock(int $seconds): string
    {
        $seconds = max(0, $seconds);

        return sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    /**
     * Returns a safe #RRGGBB value or the fallback (colors are user input
     * that ends up in inline styles).
     */
    public static function hexColor(?string $color, string $fallback = '#D9D9D4'): string
    {
        return $color !== null && preg_match('/^#[0-9A-Fa-f]{6}$/D', $color) ? $color : $fallback;
    }
}
