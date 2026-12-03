<?php

declare(strict_types=1);

namespace BalatD\KernUx\Theme;

/**
 * WCAG 2.x contrast ratio for literal sRGB colours.
 *
 * Only what a site setting can plausibly hold: #rgb, #rrggbb and rgb(r, g, b). Anything
 * else (a var() reference, oklch(), a keyword) returns null, and the caller treats
 * "cannot judge" as "say nothing" rather than as a pass or a fail.
 */
final class Contrast
{
    /**
     * @return array{int, int, int}|null
     */
    public static function parse(string $value): ?array
    {
        $value = strtolower(trim($value));

        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m) === 1) {
            return [(int)hexdec($m[1] . $m[1]), (int)hexdec($m[2] . $m[2]), (int)hexdec($m[3] . $m[3])];
        }

        if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/', $value, $m) === 1) {
            return [(int)hexdec($m[1]), (int)hexdec($m[2]), (int)hexdec($m[3])];
        }

        if (preg_match('/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/', $value, $m) === 1) {
            $channels = [(int)$m[1], (int)$m[2], (int)$m[3]];
            foreach ($channels as $channel) {
                if ($channel > 255) {
                    return null;
                }
            }

            return $channels;
        }

        return null;
    }

    public static function ratio(string $foreground, string $background): ?float
    {
        $a = self::parse($foreground);
        $b = self::parse($background);
        if ($a === null || $b === null) {
            return null;
        }

        $first = self::luminance($a);
        $second = self::luminance($b);

        return (max($first, $second) + 0.05) / (min($first, $second) + 0.05);
    }

    /**
     * @param array{int, int, int} $rgb
     */
    private static function luminance(array $rgb): float
    {
        [$r, $g, $b] = array_map(
            static function (int $channel): float {
                $c = $channel / 255;

                return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            },
            $rgb,
        );

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
