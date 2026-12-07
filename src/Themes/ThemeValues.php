<?php

namespace Filament\Grafite\Themes;

/**
 * The values a theme is made of, per mode: the primary and secondary colours,
 * the bar (the top bar and the frame around the page, always one colour), the
 * page itself, the active item of the bar (null: it follows the bar) and
 * whether cards stand out from the page ('raised') or share its colour ('flat').
 *
 * The built-in Grafite keeps them in code: its primary is the one given to
 * GrafitePlugin::primaryColor(), so a panel that set its brand colour keeps it.
 */
class ThemeValues
{
    public const KEYS = ['primary', 'secondary', 'bar', 'page'];

    public const MODES = ['light', 'dark'];

    /**
     * The corners of a theme, the same in both modes: 'rounded' as Grafite,
     * 'square' as the built-in Clássico.
     */
    public const ROUNDED = 'rounded';

    public const SQUARE = 'square';

    public static function corners(mixed $value): string
    {
        return $value === static::SQUARE ? static::SQUARE : static::ROUNDED;
    }

    /**
     * @return array{light: array<string, ?string>, dark: array<string, ?string>}
     */
    public static function builtIn(string $primary = '#18181b'): array
    {
        $primary = strtolower($primary);
        $neutral = static::isNeutral($primary);

        return [
            'light' => [
                'primary' => $primary,
                'secondary' => '#52525b',
                'bar' => '#f4f4f5',
                'page' => '#ffffff',
                'active' => null,
                'cards' => 'raised',
            ],
            'dark' => [
                'primary' => $neutral ? '#fafafa' : Colour::mix($primary, Colour::WHITE, 0.3),
                'secondary' => '#a1a1aa',
                'bar' => '#09090b',
                'page' => '#111113',
                'active' => null,
                'cards' => 'raised',
            ],
        ];
    }

    /**
     * Keeps the known keys, lower-case hex colours and a known cards value;
     * anything missing or malformed falls back to the built-in value. The
     * active item is null (it follows the bar) unless a colour is given.
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, ?string>
     */
    public static function clean(?array $values, string $mode): array
    {
        $fallback = static::builtIn()[$mode];
        $out = [];

        foreach (static::KEYS as $key) {
            $value = is_string($values[$key] ?? null) ? Colour::normalise($values[$key]) : null;
            $out[$key] = $value ?? $fallback[$key];
        }

        $out['active'] = is_string($values['active'] ?? null) ? Colour::normalise($values['active']) : null;
        $out['cards'] = ($values['cards'] ?? null) === 'flat' ? 'flat' : 'raised';

        return $out;
    }

    /**
     * Keeps a background image's settings within range.
     *
     * `dark` is an image of its own for dark mode, or null to use the same one in
     * both modes. A light image under a dark veil shows through as grey, with its
     * lines too strong: the dark mode of a light pattern wants a dark version.
     *
     * @param  array<string, mixed>|null  $background
     * @return array{path: ?string, name: string, where: string, login: bool, veil: array{light: float, dark: float}, sample: ?string, dark: ?array{path: string, name: string, sample: ?string}}|null
     */
    public static function cleanBackground(?array $background): ?array
    {
        if (! is_array($background) || blank($background['path'] ?? null)) {
            return null;
        }

        $veil = is_array($background['veil'] ?? null) ? $background['veil'] : [];
        $dark = is_array($background['dark'] ?? null) && filled($background['dark']['path'] ?? null) ? $background['dark'] : null;

        return [
            'path' => (string) $background['path'],
            'name' => (string) ($background['name'] ?? basename((string) $background['path'])),
            'where' => ($background['where'] ?? 'home') === 'all' ? 'all' : 'home',
            'login' => (bool) ($background['login'] ?? true),
            'veil' => [
                'light' => static::veil($veil['light'] ?? 0.6),
                'dark' => static::veil($veil['dark'] ?? 0.7),
            ],
            'sample' => static::sample($background['sample'] ?? null),
            'dark' => $dark === null ? null : [
                'path' => (string) $dark['path'],
                'name' => (string) ($dark['name'] ?? basename((string) $dark['path'])),
                'sample' => static::sample($dark['sample'] ?? null),
            ],
        ];
    }

    /**
     * The image of a background in one mode: its own for dark mode when it has
     * one, otherwise the shared one.
     *
     * @param  array<string, mixed>  $background  as cleanBackground() returns it
     * @return array{path: string, name: string, sample: ?string}
     */
    public static function backgroundFor(array $background, string $mode): array
    {
        $dark = $mode === 'dark' && is_array($background['dark'] ?? null) ? $background['dark'] : null;
        $image = $dark ?? $background;

        return [
            'path' => (string) $image['path'],
            'name' => (string) ($image['name'] ?? basename((string) $image['path'])),
            'sample' => is_string($image['sample'] ?? null) ? $image['sample'] : null,
        ];
    }

    protected static function sample(mixed $sample): ?string
    {
        return is_string($sample) && preg_match('/^[0-9a-f]+$/', $sample) ? $sample : null;
    }

    public static function veil(mixed $value): float
    {
        $value = is_numeric($value) ? (float) $value : 0.6;

        // The editor moves in steps of 5%, from 0 to 90%.
        return round(max(0, min(0.9, $value)) * 20) / 20;
    }

    /**
     * Near-black with no colour of its own: Grafite's charcoal and its kin.
     * Such a primary turns near-white in dark mode.
     */
    public static function isNeutral(string $hex): bool
    {
        $rgb = Colour::rgb($hex);

        return (max($rgb) - min($rgb)) < 24 && Colour::luminance($hex) < 0.05;
    }

    /**
     * Near-white with no colour of its own: the dark-mode twin of the charcoal.
     */
    public static function isNeutralLight(string $hex): bool
    {
        $rgb = Colour::rgb($hex);

        return (max($rgb) - min($rgb)) < 24 && Colour::luminance($hex) > 0.8;
    }

    /**
     * Dark tones that go with the light ones: the "Generate" button of the editor.
     *
     * @param  array<string, ?string>  $light
     * @return array<string, ?string>
     */
    public static function deriveDark(array $light): array
    {
        $p = Colour::toHsl($light['primary']);
        $s = Colour::toHsl($light['secondary']);
        $pg = Colour::toHsl($light['page']);
        $b = Colour::toHsl($light['bar']);

        // A light bar (the grey of Grafite) goes almost black, under the page;
        // a coloured one keeps its hue, so the brand still frames the page.
        $bar = Colour::luminance($light['bar']) > 0.35
            ? Colour::fromHsl($b[0], min($b[1], 0.35), 0.045)
            : Colour::fromHsl($b[0], min($b[1], 0.45), 0.14);
        $page = strtolower($light['page']) === Colour::WHITE
            ? Colour::fromHsl($b[0], min($b[1], 0.2), 0.07)
            : Colour::fromHsl($pg[0], min($pg[1], 0.3), 0.075);

        return [
            'primary' => Colour::fromHsl($p[0], min($p[1], 0.7), 0.72),
            'secondary' => Colour::fromHsl($s[0], min($s[1], 0.7), 0.7),
            'bar' => $bar,
            'page' => $page,
            'active' => static::deriveActive($light),
            'cards' => $light['cards'] ?? 'raised',
        ];
    }

    /**
     * The active item in dark mode: lighter than the bar when it was lighter
     * in light mode, darker when it was darker. Automatic stays automatic.
     *
     * @param  array<string, ?string>  $light
     */
    public static function deriveActive(array $light): ?string
    {
        $active = $light['active'] ?? null;

        if (! is_string($active) || ! is_string($light['bar'] ?? null)) {
            return null;
        }

        $a = Colour::toHsl($active);

        return Colour::fromHsl($a[0], min($a[1], 0.45), Colour::luminance($active) > Colour::luminance($light['bar']) ? 0.26 : 0.08);
    }
}
