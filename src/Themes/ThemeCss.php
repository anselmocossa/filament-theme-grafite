<?php

namespace Filament\Grafite\Themes;

/**
 * Turns a theme into the CSS variables the Grafite stylesheet reads
 * (--g-*), and into the --s-* values of the small previews (thumbnails, the
 * editor's preview, Appearance). The editor's script computes the same
 * values as you type (resources/js/grafite-theme-editor.js).
 */
class ThemeCss
{
    /**
     * Where a theme of its own reaches beyond the variables the stylesheet
     * already reads: the top bar takes its colour (the main bar only, not the
     * Launchpad's sub-menu bar inside the page), the sidebar sits on the same
     * colour and takes the bar's letters, and the secondary colour
     * marks links, the selected tab and info badges. The built-in Grafite
     * never writes these, so it stays exactly as without themes.
     */
    public const RULES = ''
        .'.fi-topbar:not(.fi-launchpad-bar){background-color:var(--g-bar)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-logo{color:var(--g-bar-text)}'
        .'.fi-topbar:not(.fi-launchpad-bar) :is(.fi-topbar-item-label,.fi-topbar-item-btn>.fi-icon,.fi-topbar-item-btn>.fi-topbar-item-icon,.fi-topbar-item-btn>.fi-topbar-group-toggle-icon,.fi-icon-btn){color:var(--g-bar-muted)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-topbar-item-btn:is(:hover,:focus-visible){background-color:var(--g-bar-hover)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-topbar-item.fi-active .fi-topbar-item-btn{background-color:var(--g-bar-active);box-shadow:var(--g-bar-active-ring)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-topbar-item.fi-active :is(.fi-topbar-item-label,.fi-topbar-item-btn>.fi-icon,.fi-topbar-item-btn>.fi-topbar-item-icon,.fi-topbar-item-btn>.fi-topbar-group-toggle-icon){color:var(--g-bar-active-text)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-topbar-nav-groups::before{background-color:var(--g-bar-divider)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-global-search-field,.fi-topbar:not(.fi-launchpad-bar) .fi-global-search-field .fi-input-wrp{--tw-ring-color:var(--g-bar-field-bd)}'
        // The bar's field colour goes on the rounded .fi-input-wrp only: Filament 5 draws the field there, inside a
        // .fi-global-search-field with square corners, and painting that one too left white corners outside the
        // rounded border. (Where the field is the wrapper itself, the first selector paints it.)
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-global-search-field.fi-input-wrp:not(.fi-disabled),.fi-topbar:not(.fi-launchpad-bar) .fi-global-search-field .fi-input-wrp:not(.fi-disabled){background-color:var(--g-bar-field)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-global-search-field .fi-input{color:var(--g-bar-text)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-global-search-field .fi-input::placeholder,.fi-topbar:not(.fi-launchpad-bar) .fi-global-search-field .fi-input-wrp-prefix>.fi-icon{color:var(--g-bar-muted)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-global-search-field .fi-input-wrp-label{background-color:var(--g-bar-hover);box-shadow:inset 0 0 0 1px var(--g-bar-field-bd);color:var(--g-bar-muted)}'
        .'.fi-topbar:not(.fi-launchpad-bar) .fi-user-avatar{box-shadow:0 0 0 1px var(--g-bar-field-bd)}'
        .'.fi-sidebar-header .fi-logo{color:var(--g-bar-text)}'
        .'.fi-sidebar-item-btn:is(:hover,:focus-visible){background-color:var(--g-bar-hover)}'
        .'.fi-sidebar-item.fi-active>.fi-sidebar-item-btn>:is(.fi-sidebar-item-label,.fi-icon){color:var(--g-bar-active-text)}'
        .'.fi-sidebar :is(.fi-icon-btn,.fi-sidebar-group-collapse-btn,.fi-sidebar-group-btn>.fi-icon){color:var(--g-bar-muted)}'
        .'.fi-sidebar :is(.fi-sidebar-database-notifications-btn-label,.fi-sidebar-footer){color:var(--g-side-ink)}'
        .'.fi-link.fi-color-primary{color:var(--g-s)}'
        .'.fi-tabs-item.fi-active :is(.fi-tabs-item-label,.fi-icon){color:var(--g-s)}'
        .'.fi-tabs:not(.fi-contained) .fi-tabs-item.fi-active{background-color:var(--g-s-soft);box-shadow:none}'
        .':is(.fi-ta-cell,.fi-in-entry) .fi-badge.fi-color-info{--g-dot:var(--g-s)}';

    /**
     * Square corners: Grafite's own radii (the --g-* ones and the fixed ones,
     * which read --g-k), Filament's --radius-* and the Launchpad's go to zero,
     * as do the few parts Filament rounds fully that are boxes (the checkbox,
     * a tooltip, an icon's backdrop, a step of a wizard, a day of the
     * calendar). The avatar, the toggle, the radio and the status dots stay round.
     */
    public const SQUARE = ''
        .':root{--g-k:0;--g-r:0;--g-rc:0;--g-rs:0;--g-panel-r:0;'
        .'--radius-xs:0;--radius-sm:0;--radius-md:0;--radius-lg:0;--radius-xl:0;--radius-2xl:0;--radius-3xl:0;'
        .'--lp-tile-radius:0;--lp-badge-radius:0;--lp-bottom-radius:0;--lp-bottom-pill-radius:0}'
        .'input[type=checkbox].fi-checkbox-input,.tippy-box,'
        .'.fi-empty-state .fi-empty-state-icon-bg,.fi-ta-empty-state .fi-ta-empty-state-icon-bg,'
        .'.fi-modal>.fi-modal-window-ctn>.fi-modal-window .fi-modal-icon-bg,'
        .'.fi-sc-wizard-header .fi-sc-wizard-header-step .fi-sc-wizard-header-step-btn .fi-sc-wizard-header-step-icon-ctn,'
        .'.fi-fo-date-time-picker .fi-fo-date-time-picker-calendar .fi-fo-date-time-picker-calendar-day{border-radius:0}';

    /**
     * The CSS of a theme's corners: nothing for rounded ones, as the
     * stylesheet is rounded already.
     */
    public static function corners(string $corners): string
    {
        return ThemeValues::corners($corners) === ThemeValues::SQUARE ? static::SQUARE : '';
    }

    /**
     * @param  array{light: array<string, string>, dark: array<string, string>}  $values
     */
    public static function css(array $values): string
    {
        return ':root{'.static::declarations(static::vars($values['light'], 'light')).'}'
            .'html.dark{'.static::declarations(static::vars($values['dark'], 'dark')).'}'
            .static::RULES;
    }

    /**
     * @param  array<string, string>  $v
     * @return array<string, string>
     */
    public static function vars(array $v, string $mode): array
    {
        $light = $mode === 'light';
        $p = $v['primary'];

        if ($light) {
            $neutral = ThemeValues::isNeutral($p);
            $out = [
                'p' => $p,
                'p-hover' => $neutral ? '#27272a' : Colour::mix($p, '#000000', 0.12),
                'p-ink' => Colour::luminance($p) > 0.2 ? Colour::mix($p, '#000000', 0.3) : $p,
                'p-soft' => Colour::mix($p, Colour::WHITE, $neutral ? 0.95 : 0.92),
                'ring' => $neutral ? 'rgba(161,161,170,.32)' : Colour::rgba($p, 0.18),
                'focus' => $neutral ? '#a1a1aa' : $p,
                'sel' => $neutral ? '#f6f6f7' : Colour::mix($p, Colour::WHITE, 0.95),
            ];
        } else {
            $neutral = ThemeValues::isNeutralLight($p);
            $out = [
                'p' => $p,
                'p-hover' => $neutral ? '#e4e4e7' : Colour::mix($p, Colour::WHITE, 0.15),
                'p-ink' => $p,
                'p-soft' => Colour::rgba($p, $neutral ? 0.08 : 0.14),
                'ring' => Colour::rgba($p, 0.25),
                'focus' => $neutral ? '#71717a' : $p,
                'sel' => $neutral ? 'rgba(255,255,255,.04)' : Colour::rgba($p, 0.08),
            ];
        }

        $out['on-p'] = Colour::best($p);

        $bar = $v['bar'];
        $barInk = Colour::ink($bar);
        $barMuted = Colour::mix($barInk, $bar, 0.36);
        $barLight = Colour::luminance($bar) > 0.35;
        $barRing = $barLight ? '0 0 0 1px rgba(9,9,11,.09),0 1px 2px rgba(9,9,11,.06)' : '0 0 0 1px rgba(255,255,255,.12)';
        $barItem = $barLight ? Colour::WHITE : 'rgba(255,255,255,.1)';
        $active = static::active($v);

        // The bar and the frame around the page are one colour: the frame is
        // the canvas under the topbar, the sidebar and the corners of the page.
        return $out + [
            'canvas' => $bar,
            'panel' => $v['page'],
            'card' => ThemeChecks::card($v, $mode),
            's' => $v['secondary'],
            's-soft' => Colour::mix($v['page'], $v['secondary'], $light ? 0.1 : 0.18),
            'chart-2' => $v['secondary'],
            'bar' => $bar,
            'bar-text' => $barInk,
            'bar-muted' => $barMuted,
            'bar-item' => $barItem,
            'bar-ring' => $barRing,
            'bar-hover' => $barLight ? 'rgba(9,9,11,.05)' : 'rgba(255,255,255,.08)',
            'bar-field' => $barLight ? Colour::WHITE : 'rgba(255,255,255,.1)',
            'bar-field-bd' => $barLight ? 'rgba(9,9,11,.1)' : 'rgba(255,255,255,.14)',
            'bar-divider' => $barLight ? 'rgba(9,9,11,.16)' : 'rgba(255,255,255,.2)',
            'bar-active' => $active ?? $barItem,
            'bar-active-text' => $active !== null ? Colour::ink($active) : $barInk,
            'bar-active-ring' => $active !== null ? 'none' : $barRing,
            'side-ink' => Colour::mix($barInk, $bar, 0.15),
            'side-ic' => $barMuted,
            'side-muted' => $barMuted,
            'side-act-bg' => $active ?? $barItem,
            'side-act-ring' => $active !== null ? 'none' : $barRing,
        ];
    }

    /**
     * The image behind the page (and behind the sign-in box, when asked):
     * the page colour as a veil over it, per mode. Cards stand out over an
     * image, and the subheading takes the text colour, as grey does not read
     * on a photograph.
     *
     * @param  array{light: array<string, string>, dark: array<string, string>}  $values
     * @param  array{veil: array{light: float, dark: float}}  $background
     * @param  string|null  $darkUrl  the image of dark mode, when it has one of its own
     */
    public static function background(array $values, array $background, string $url, bool $signIn = false, ?string $darkUrl = null): string
    {
        $css = '';

        foreach (ThemeValues::MODES as $mode) {
            $v = $values[$mode];
            $veil = Colour::rgba($v['page'], $background['veil'][$mode]);
            $src = $mode === 'dark' && $darkUrl !== null ? $darkUrl : $url;

            // Fixed to the window, so the panel and the strip that keeps its top
            // edge under the bar (.fi-main-ctn::before) show the same part of it.
            $image = 'linear-gradient('.$veil.','.$veil.'),url('.static::url($src).') center / cover no-repeat fixed';
            $root = $mode === 'light' ? ':root' : 'html.dark';
            $scope = $mode === 'light' ? '' : 'html.dark ';

            $css .= $root.'{'.static::declarations(['card' => ThemeChecks::card($v, $mode, true)]).'}';
            $css .= $signIn
                ? $scope.'.fi-simple-layout{background:'.$image.'}'
                : $scope.'.fi-main-ctn,'.$scope.'.fi-main-ctn::before{background:'.$image.'}';
        }

        return $css.($signIn ? '' : '.fi-header-subheading{color:var(--g-text)}');
    }

    /**
     * The --s-* values of a small preview of the theme (thumbnails, the
     * editor's preview, Appearance), the same as the editor's script computes.
     *
     * @param  array<string, string>  $v
     * @return array<string, string>
     */
    public static function preview(array $v, string $mode, ?float $veil = null, ?string $imageUrl = null, string $corners = ThemeValues::ROUNDED): array
    {
        $light = $mode === 'light';
        $o = $light
            ? ['text' => Colour::INK, 'muted' => '#71717a', 'border' => '#e4e4e7', 'line' => '#efeff1', 'ring' => 'rgba(9,9,11,.07)', 'good' => '#15803d', 'good-bg' => 'rgba(22,163,74,.1)', 'warn' => '#d97706']
            : ['text' => '#fafafa', 'muted' => '#a1a1aa', 'border' => 'rgba(255,255,255,.09)', 'line' => 'rgba(255,255,255,.06)', 'ring' => 'rgba(255,255,255,.07)', 'good' => '#4ade80', 'good-bg' => 'rgba(34,197,94,.14)', 'warn' => '#fbbf24'];

        $bar = $v['bar'];
        $barInk = Colour::ink($bar);
        $barLight = Colour::luminance($bar) > 0.35;
        $image = $imageUrl !== null && $veil !== null;

        $o['frame'] = $bar;
        $o['bar'] = $bar;
        $o['bar-text'] = $barInk;
        $o['bar-muted'] = Colour::mix($barInk, $bar, 0.36);
        $o['bar-item'] = $barLight ? Colour::WHITE : 'rgba(255,255,255,.1)';
        $o['bar-ring'] = $barLight ? 'rgba(9,9,11,.09)' : 'rgba(255,255,255,.12)';
        $active = static::active($v);
        $o['bar-active'] = $active ?? $o['bar-item'];
        $o['bar-active-text'] = $active !== null ? Colour::ink($active) : $barInk;
        $o['bar-active-ring'] = $active !== null ? 'none' : '0 0 0 1px '.$o['bar-ring'];
        $o['panel'] = $v['page'];

        if ($image) {
            $tint = Colour::rgba($v['page'], $veil);
            $o['panel-bg'] = 'linear-gradient('.$tint.','.$tint.'),url('.static::url($imageUrl).') center / cover no-repeat';
        } else {
            $o['panel-bg'] = $v['page'];
        }

        $o['sub'] = $image ? $o['text'] : $o['muted'];
        $o['card'] = ThemeChecks::card($v, $mode, $image);
        $o['primary'] = $v['primary'];
        $o['on-primary'] = Colour::best($v['primary']);
        $o['secondary'] = $v['secondary'];
        $o['secondary-soft'] = Colour::mix($v['page'], $v['secondary'], $light ? 0.1 : 0.18);
        $o['link'] = $v['secondary'];
        // The preview's corners: its radii are multiplied by --s-k.
        $o['k'] = ThemeValues::corners($corners) === ThemeValues::SQUARE ? '0' : '1';

        return $o;
    }

    /**
     * The colour of the bar's active item, or null when it follows the bar.
     *
     * @param  array<string, ?string>  $v
     */
    public static function active(array $v): ?string
    {
        $active = $v['active'] ?? null;

        return is_string($active) && preg_match('/^#[0-9a-f]{6}$/', $active) === 1 ? $active : null;
    }

    /**
     * @param  array<string, string>  $vars
     */
    public static function style(array $vars, string $prefix = '--s-'): string
    {
        $out = [];

        foreach ($vars as $name => $value) {
            $out[] = $prefix.$name.':'.$value;
        }

        return implode(';', $out);
    }

    /**
     * @param  array<string, string>  $vars
     */
    public static function declarations(array $vars): string
    {
        $out = '';

        foreach ($vars as $name => $value) {
            $out .= "--g-{$name}:{$value};";
        }

        return $out;
    }

    /**
     * A URL inside url('...'), safe in a style attribute and a <style> tag.
     */
    public static function url(string $url): string
    {
        return "'".str_replace(['\\', "'", '"', '<', '>', "\n", "\r", ')', '('], ['%5C', '%27', '%22', '%3C', '%3E', '', '', '%29', '%28'], $url)."'";
    }
}
