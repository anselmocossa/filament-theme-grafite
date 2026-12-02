<?php

namespace Filament\Grafite\Themes;

/**
 * The colour maths of the theme editor, the same as its script
 * (resources/js/grafite-theme-editor.js): contrast as WCAG measures it, mixing
 * in sRGB, HSL for the dark tones, and the text colour that reads best on a
 * background. Hex colours are #rrggbb, lower case.
 */
class Colour
{
    public const WHITE = '#ffffff';

    public const INK = '#09090b';

    public static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match('/^#[0-9a-f]{6}$/', $value) === 1;
    }

    public static function normalise(string $value): ?string
    {
        $value = strtolower(trim($value));

        if ($value !== '' && $value[0] !== '#') {
            $value = '#'.$value;
        }

        return static::isHex($value) ? $value : null;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }

    /**
     * @param  array<int, float|int>  $rgb
     */
    public static function hex(array $rgb): string
    {
        return '#'.implode('', array_map(
            fn (float | int $v): string => str_pad(dechex((int) round(max(0, min(255, $v)))), 2, '0', STR_PAD_LEFT),
            array_values($rgb),
        ));
    }

    /**
     * @param  array<int, float|int>  $rgb
     */
    public static function luminanceOfRgb(array $rgb): float
    {
        $c = array_map(function (float | int $v): float {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, array_values($rgb));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    public static function luminance(string $hex): float
    {
        return static::luminanceOfRgb(static::rgb($hex));
    }

    public static function ratioOfLuminance(float $a, float $b): float
    {
        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    public static function ratio(string $a, string $b): float
    {
        return static::ratioOfLuminance(static::luminance($a), static::luminance($b));
    }

    /**
     * $a moved towards $b by $amount (0 keeps $a, 1 gives $b).
     */
    public static function mix(string $a, string $b, float $amount): string
    {
        $x = static::rgb($a);
        $y = static::rgb($b);

        return static::hex(array_map(fn (int $i): float => $x[$i] * (1 - $amount) + $y[$i] * $amount, [0, 1, 2]));
    }

    public static function rgba(string $hex, float $alpha): string
    {
        [$r, $g, $b] = static::rgb($hex);

        return "rgba({$r},{$g},{$b},".static::number($alpha).')';
    }

    /**
     * @return array{0: float, 1: float, 2: float} hue, saturation and lightness, 0 to 1
     */
    public static function toHsl(string $hex): array
    {
        [$r, $g, $b] = array_map(fn (int $v): float => $v / 255, static::rgb($hex));
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $h = 0.0;
        $s = 0.0;
        $l = ($max + $min) / 2;

        if ($max !== $min) {
            $d = $max - $min;
            $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
            $h = match (true) {
                $max === $r => ($g - $b) / $d + ($g < $b ? 6 : 0),
                $max === $g => ($b - $r) / $d + 2,
                default => ($r - $g) / $d + 4,
            };
            $h /= 6;
        }

        return [$h, $s, $l];
    }

    public static function fromHsl(float $h, float $s, float $l): string
    {
        if ($s == 0.0) {
            return static::hex([$l * 255, $l * 255, $l * 255]);
        }

        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;

        $f = function (float $t) use ($p, $q): float {
            if ($t < 0) {
                $t += 1;
            }

            if ($t > 1) {
                $t -= 1;
            }

            return match (true) {
                $t < 1 / 6 => $p + ($q - $p) * 6 * $t,
                $t < 1 / 2 => $q,
                $t < 2 / 3 => $p + ($q - $p) * (2 / 3 - $t) * 6,
                default => $p,
            };
        };

        return static::hex([$f($h + 1 / 3) * 255, $f($h) * 255, $f($h - 1 / 3) * 255]);
    }

    /**
     * White or near-black, whichever reads better on $background.
     */
    public static function best(string $background): string
    {
        return static::ratio(static::WHITE, $background) >= static::ratio(static::INK, $background) ? static::WHITE : static::INK;
    }

    /**
     * The text colour for a bar: white or near-black, tinted with the bar's
     * hue when the bar has colour of its own and the tint still reads (4.5:1).
     */
    public static function ink(string $background): string
    {
        [$h, $s] = static::toHsl($background);
        $white = static::best($background) === static::WHITE;
        $plain = $white ? static::WHITE : static::INK;

        if ($s > 0.25) {
            $tinted = $white ? static::fromHsl($h, min($s, 0.6), 0.95) : static::fromHsl($h, min($s, 0.8), 0.17);

            return static::ratio($tinted, $background) >= 4.5 ? $tinted : $plain;
        }

        return $plain;
    }

    /**
     * A ratio as people read it: one decimal, comma as in the editor ("4,5:1").
     */
    public static function format(float $ratio, string $separator = ','): string
    {
        // Cut, never rounded up: 4.48 is 4.4:1, not a passing 4.5:1.
        return str_replace('.', $separator, number_format(floor($ratio * 10 + 1e-9) / 10, 1, '.', '')).':1';
    }

    public static function number(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');

        return $text === '' || $text === '-0' ? '0' : $text;
    }
}
