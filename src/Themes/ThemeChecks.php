<?php

namespace Filament\Grafite\Themes;

/**
 * What the editor checks before a theme can be published, per mode. The
 * editor shows the same results as you type; publishing checks again here,
 * so a theme that cannot be read never reaches the people who use it.
 *
 * Every check is WCAG contrast, 4.5:1 for text: the letters on the primary
 * buttons, links in the secondary colour on the page and on cards, the bar's
 * letters, the text on the page, and the text over the background image once
 * the veil is on top (taken at its darkest-reading 10%).
 */
class ThemeChecks
{
    public const MIN = 4.5;

    /**
     * @param  array<string, string>  $values  one mode of a theme
     * @param  array<string, mixed>|null  $background
     * @return array<string, array{state: string, ratio: ?float}>
     */
    public static function mode(array $values, string $mode, ?array $background = null): array
    {
        $light = $mode === 'light';
        $text = $light ? Colour::INK : '#fafafa';
        $muted = $light ? '#71717a' : '#a1a1aa';
        $image = $background !== null;

        $out = [];

        $pr = Colour::ratio(Colour::best($values['primary']), $values['primary']);
        $out['primary'] = ['state' => $pr < self::MIN ? 'bad' : 'ok', 'ratio' => $pr];

        $card = static::card($values, $mode, $image);
        $sr = min(Colour::ratio($values['secondary'], $values['page']), Colour::ratio($values['secondary'], $card));
        $out['secondary'] = ['state' => $sr < self::MIN ? 'bad' : 'ok', 'ratio' => $sr];

        $br = Colour::ratio(Colour::ink($values['bar']), $values['bar']);
        // The bar is also the frame around the page: the same colour as the
        // page leaves the page without its margin (a warning, not a stop).
        $out['bar'] = ['state' => $br < self::MIN ? 'bad' : (Colour::ratio($values['bar'], $values['page']) < 1.04 ? 'warn' : 'ok'), 'ratio' => $br];

        // The active item of the bar, when it has a colour of its own: its
        // letters must read, and it should stand apart from the bar.
        $active = $values['active'] ?? null;

        if (is_string($active)) {
            $ar = Colour::ratio(Colour::ink($active), $active);
            $out['active'] = ['state' => $ar < self::MIN ? 'bad' : (Colour::ratio($active, $values['bar']) < 1.15 ? 'warn' : 'ok'), 'ratio' => $ar];
        } else {
            $out['active'] = ['state' => 'none', 'ratio' => null];
        }

        $tr = Colour::ratio($text, $values['page']);
        $mr = Colour::ratio($muted, $values['page']);
        $out['page'] = ['state' => $tr < self::MIN ? 'bad' : ($mr < self::MIN ? 'warn' : 'ok'), 'ratio' => $tr];

        // Measured on the image this mode shows: dark mode's own, when it has one.
        $sample = $image ? (is_array($background['dark'] ?? null) && $mode === 'dark' ? ($background['dark']['sample'] ?? '') : ($background['sample'] ?? '')) : '';
        $ir = $image ? static::overImage((string) $sample, $text, $values['page'], (float) ($background['veil'][$mode] ?? 0.6)) : null;
        $out['veil'] = $ir === null ? ['state' => 'none', 'ratio' => null] : ['state' => $ir < self::MIN ? 'bad' : 'ok', 'ratio' => $ir];

        return $out;
    }

    /**
     * Every check that fails, as "mode.key" ("dark.secondary").
     *
     * @param  array{light: array<string, string>, dark: array<string, string>}  $values
     * @param  array<string, mixed>|null  $background
     * @return list<string>
     */
    public static function problems(array $values, ?array $background = null): array
    {
        $problems = [];

        foreach (ThemeValues::MODES as $mode) {
            foreach (static::mode($values[$mode], $mode, $background) as $key => $result) {
                if ($result['state'] === 'bad') {
                    $problems[] = "{$mode}.{$key}";
                }
            }
        }

        return $problems;
    }

    /**
     * The colour of cards: white in light mode and a step above the page in
     * dark mode when raised (always, over an image), the page's own when flat.
     *
     * @param  array<string, string>  $values
     */
    public static function card(array $values, string $mode, bool $image = false): string
    {
        if (($values['cards'] ?? 'raised') === 'raised' || $image) {
            return $mode === 'light' ? Colour::WHITE : Colour::mix($values['page'], Colour::WHITE, 0.045);
        }

        return $values['page'];
    }

    /**
     * The contrast of $text over the image with the veil on top, at the 10%
     * of the image that reads worst. $sample is the image shrunk to 48px
     * wide, as hex "rrggbb" per pixel (see ThemeImages::sample()).
     */
    public static function overImage(string $sample, string $text, string $page, float $veil): ?float
    {
        if ($sample === '' || strlen($sample) % 6 !== 0) {
            return null;
        }

        $p = Colour::rgb($page);
        $lt = Colour::luminance($text);
        $ratios = [];

        foreach (str_split($sample, 6) as $pixel) {
            $c = Colour::rgb($pixel);
            $l = Colour::luminanceOfRgb([
                $c[0] * (1 - $veil) + $p[0] * $veil,
                $c[1] * (1 - $veil) + $p[1] * $veil,
                $c[2] * (1 - $veil) + $p[2] * $veil,
            ]);
            $ratios[] = Colour::ratioOfLuminance($l, $lt);
        }

        sort($ratios);

        return $ratios[(int) floor(count($ratios) * 0.1)];
    }
}
