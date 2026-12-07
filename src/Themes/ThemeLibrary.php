<?php

namespace Filament\Grafite\Themes;

use Filament\Facades\Filament;
use Filament\Grafite\Models\PanelTheme;
use Filament\Grafite\Models\Theme;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * What Settings > Themes needs around the models: new themes from a base,
 * which panel opens with which theme, and the small previews.
 */
class ThemeLibrary
{
    /**
     * A new draft with the published colours, corners, image and logos of
     * $base. The files are copied, so deleting the base later leaves the copy whole.
     */
    public static function create(Theme $base, string $name): Theme
    {
        $values = $base->values();

        $theme = new Theme([
            'name' => Str::limit(trim($name), 60, ''),
            'corners' => $base->corners(),
            'status' => Theme::DRAFT,
            'in_appearance' => false,
            'light' => $values['light'],
            'dark' => $values['dark'],
            'updated_by' => static::userName(),
        ]);
        $theme->save();

        $background = $base->backgroundImage();

        if ($background !== null && $background['path'] !== null) {
            $background['path'] = static::copyFile($background['path'], $theme, 'background');

            if ($background['dark'] !== null) {
                $darkPath = static::copyFile($background['dark']['path'], $theme, 'background-dark');
                $background['dark'] = $darkPath === null ? null : ['path' => $darkPath] + $background['dark'];
            }

            $theme->background = $background['path'] === null ? null : $background;
        }

        $logos = $base->logoFiles();

        foreach ($logos as $kind => $logo) {
            if ($logo !== null) {
                $path = static::copyFile($logo['path'], $theme, 'logo-'.$kind);
                $logos[$kind] = $path === null ? null : ['path' => $path, 'name' => $logo['name']];
            }
        }

        $theme->logos = $logos;
        $theme->save();

        return $theme;
    }

    protected static function copyFile(string $from, Theme $theme, string $prefix): ?string
    {
        try {
            $disk = Storage::disk(Theme::disk());
            $to = $theme->directory().'/'.$prefix.'-'.Str::lower(Str::random(10)).'.'.pathinfo($from, PATHINFO_EXTENSION);
            $disk->copy($from, $to);

            return $to;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Every panel that uses themes, with the theme it opens with (null: the
     * built-in Grafite), creating the panel's row the first time.
     *
     * @return array<string, array{label: string, path: string, theme: ?int, choice: bool}>
     */
    public static function panels(): array
    {
        $out = [];
        $rows = PanelTheme::query()->get()->keyBy('panel');

        foreach (ThemeResolver::make()->panels() as $id => $panel) {
            $row = $rows[$id] ?? PanelTheme::for($id);
            $out[$id] = $panel + ['theme' => $row->theme_id, 'choice' => $row->user_choice];
        }

        return $out;
    }

    /**
     * The panels that open with $theme today.
     *
     * @param  array<string, array{label: string, path: string, theme: ?int, choice: bool}>|null  $panels
     * @return array<string, string> id => label
     */
    public static function panelsUsing(Theme $theme, ?array $panels = null): array
    {
        $out = [];

        foreach ($panels ?? static::panels() as $id => $panel) {
            $opens = $panel['theme'] === null ? static::isGrafite($theme) : $panel['theme'] === $theme->getKey();

            if ($opens) {
                $out[$id] = $panel['label'];
            }
        }

        return $out;
    }

    /**
     * Opens the given panels with $theme and gives the panels that opened
     * with it and are no longer ticked back to Grafite.
     *
     * @param  list<string>  $panels
     */
    public static function assignPanels(Theme $theme, array $panels): void
    {
        foreach (ThemeResolver::make()->panels() as $id => $panel) {
            $row = PanelTheme::for($id);
            $opens = $row->theme_id === null ? static::isGrafite($theme) : $row->theme_id === $theme->getKey();

            if (in_array($id, $panels, true)) {
                $row->theme_id = $theme->getKey();
            } elseif ($opens) {
                $row->theme_id = null;
            }

            $row->save();
        }

        ThemeResolver::make()->forget();
    }

    /**
     * A panel with no theme of its own opens with the built-in Grafite (not
     * with Clássico, which comes with the plugin too).
     */
    protected static function isGrafite(Theme $theme): bool
    {
        return $theme->is(ThemeResolver::make()->builtIn());
    }

    /**
     * The --s-* style of a theme's thumbnail.
     */
    public static function thumbStyle(Theme $theme, string $mode = 'light'): string
    {
        $background = $theme->backgroundImage();
        $url = $background !== null ? Theme::url(ThemeValues::backgroundFor($background, $mode)['path']) : null;

        return ThemeCss::style(ThemeCss::preview(
            $theme->values()[$mode],
            $mode,
            $url !== null ? $background['veil'][$mode] : null,
            $url,
            $theme->corners(),
        ));
    }

    public static function userName(): ?string
    {
        try {
            $user = Filament::auth()->user();

            return $user === null ? null : Filament::getUserName($user);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * "A, B and C" in the panel's language.
     *
     * @param  array<int|string, string>  $names
     */
    public static function join(array $names): string
    {
        $names = array_values($names);

        if (count($names) < 2) {
            return $names[0] ?? '';
        }

        $last = array_pop($names);

        return implode(', ', $names).' '.__('filament-theme-grafite::themes.editor.and').' '.$last;
    }
}
