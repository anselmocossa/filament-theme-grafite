<?php

namespace Filament\Grafite;

use Filament\Contracts\Plugin;
use Filament\FontProviders\GoogleFontProvider;
use Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Filament\Grafite\Pages\SearchResults;
use Filament\Grafite\Search\GrafiteGlobalSearchProvider;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Platform;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\Facades\FilamentIcon;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

/**
 * Grafite: neutrals do 90% of the screen, colour only marks the primary
 * action, state and selection. Hairlines instead of heavy shadows, one font
 * (Geist), and the page content sits in an inset panel over a grey frame.
 *
 *     ->plugin(GrafitePlugin::make())
 *     ->plugin(GrafitePlugin::make()->primaryColor('#0170B9'))
 */
class GrafitePlugin implements Plugin
{
    public const DEFAULT_PRIMARY = '#18181B';

    public const FONT_URL = 'https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500;600&display=swap';

    protected string $primary = self::DEFAULT_PRIMARY;

    protected bool $hasFont = true;

    protected bool $hasSearchShortcut = true;

    protected bool $hasRoundedPanel = true;

    protected bool $hasInsetPanel = true;

    protected bool $hasBrandDivider = false;

    protected bool $hasCenteredSearch = false;

    protected bool $hasSearchResultsPage = false;

    /**
     * @var array{enabled: bool, palette: bool, animate: bool, table: bool, extras: bool}
     */
    protected array $charts = ['enabled' => true, 'palette' => true, 'animate' => true, 'table' => true, 'extras' => false];

    protected ?GlobalSearchProvider $innerSearchProvider = null;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'grafite';
    }

    /**
     * The colour of the primary action, the active state and the focus ring.
     * Charcoal by default; any brand colour works (#0170B9, #2563EB...).
     * A near-black colour is treated as neutral: it turns near-white in dark mode.
     */
    public function primaryColor(string $hex): static
    {
        if (! preg_match('/^#?[0-9a-fA-F]{6}$/', $hex)) {
            throw new InvalidArgumentException("Grafite primaryColor() expects a 6-digit hex colour, got [{$hex}].");
        }

        $this->primary = '#'.strtoupper(ltrim($hex, '#'));

        return $this;
    }

    public function getPrimaryColor(): string
    {
        return $this->primary;
    }

    /**
     * Grafite loads Geist. Pass false to keep the font the panel already sets.
     */
    public function font(bool $condition = true): static
    {
        $this->hasFont = $condition;

        return $this;
    }

    /**
     * Grafite opens the global search with Cmd+K / Ctrl+K and shows the key in
     * the field, unless the panel set its own key bindings. Pass false to skip.
     */
    public function searchShortcut(bool $condition = true): static
    {
        $this->hasSearchShortcut = $condition;

        return $this;
    }

    /**
     * The page sits in a panel with rounded corners over the grey frame.
     * Pass false for straight corners: same frame, same hairline, square edges.
     */
    public function roundedPanel(bool $condition = true): static
    {
        $this->hasRoundedPanel = $condition;

        return $this;
    }

    public function hasRoundedPanel(): bool
    {
        return $this->hasRoundedPanel && $this->hasInsetPanel;
    }

    /**
     * The page sits in a panel inset from the window, with a grey margin and a
     * hairline around it. Pass false to let the panel fill the window under the
     * topbar: no margin, no line around it, straight corners, and the page 16px
     * from the edge like the topbar. The topbar keeps the grey of the frame.
     */
    public function insetPanel(bool $condition = true): static
    {
        $this->hasInsetPanel = $condition;

        return $this;
    }

    public function hasInsetPanel(): bool
    {
        return $this->hasInsetPanel;
    }

    /**
     * The short separator of the design between the logo and the top navigation
     * (20px tall). Off by default; a topbar without navigation never shows it.
     */
    public function brandDivider(bool $condition = true): static
    {
        $this->hasBrandDivider = $condition;

        return $this;
    }

    public function hasBrandDivider(): bool
    {
        return $this->hasBrandDivider;
    }

    /**
     * The global search in the middle of the topbar instead of on the right, and
     * wider (half the window, up to 560px), from 768px up. Only in a topbar
     * without navigation, where the middle is free.
     */
    public function centeredSearch(bool $condition = true): static
    {
        $this->hasCenteredSearch = $condition;

        return $this;
    }

    public function hasCenteredSearch(): bool
    {
        return $this->hasCenteredSearch;
    }

    /**
     * Enter in the global search opens a page with every result, a tab per
     * resource, instead of only the suggestions; the suggestions end with a link
     * to it ("See all 18 results") and mark the words of the search. Off by default.
     */
    public function searchResultsPage(bool $condition = true): static
    {
        $this->hasSearchResultsPage = $condition;

        return $this;
    }

    public function hasSearchResultsPage(): bool
    {
        return $this->hasSearchResultsPage;
    }

    /**
     * Grafite charts, on by default for every ChartWidget of the panel: the eight
     * Grafite colours in a fixed order, thin lines and bars, a dashed series as a
     * grey reference, an HTML tooltip with the change against the reference, the
     * series as keys with their totals, a chart/table switch, the period as
     * buttons, keyboard and screen reader support, an empty state.
     *
     *     ->charts(palette: false)  // keep each widget's own colours
     *     ->charts(animate: false)  // no drawing-in
     *     ->charts(table: false)    // no chart/table switch
     *     ->charts(extras: true)    // the sentence and the peak mark on every chart
     *     ->charts(false)           // Filament's charts, untouched
     *
     * A widget asks for the rest in getOptions(), under 'plugins' => ['grafite' => [...]].
     */
    public function charts(bool $condition = true, bool $palette = true, bool $animate = true, bool $table = true, bool $extras = false): static
    {
        $this->charts = [
            'enabled' => $condition,
            'palette' => $palette,
            'animate' => $animate,
            'table' => $table,
            'extras' => $extras,
        ];

        return $this;
    }

    public function hasCharts(): bool
    {
        return $this->charts['enabled'];
    }

    /**
     * What the chart script reads from window.GrafiteCharts: the panel options
     * and the strings in the panel's language.
     *
     * @return array{palette: bool, animate: bool, table: bool, extras: bool, strings: array<string, string>}
     */
    public function chartSettings(): array
    {
        $strings = __('filament-theme-grafite::charts');

        return [
            'palette' => $this->charts['palette'],
            'animate' => $this->charts['animate'],
            'table' => $this->charts['table'],
            'extras' => $this->charts['extras'],
            'strings' => is_array($strings) ? $strings : [],
        ];
    }

    /**
     * The search provider the panel had before searchResultsPage() wrapped it.
     */
    public function getInnerSearchProvider(): ?GlobalSearchProvider
    {
        return $this->innerSearchProvider;
    }

    /**
     * Icons Grafite swaps through Filament's icon aliases: the Launchpad's spaces
     * menu takes the "collapse" icon of the design (three lines, the last one short).
     *
     * @return array<string, string>
     */
    public function iconAliases(): array
    {
        return [
            'launchpad::spaces-menu' => 'heroicon-o-bars-3-bottom-left',
        ];
    }

    /**
     * The layout variables that depend on the options, written after the stylesheet.
     */
    public function layoutCss(): string
    {
        $vars = [];

        if (! $this->hasRoundedPanel()) {
            $vars['panel-r'] = '0';
        }

        if (! $this->hasInsetPanel) {
            $vars['panel-gap'] = '0';
            $vars['panel-shadow'] = 'none';
            $vars['panel-edge'] = 'none';
            $vars['panel-top'] = '0';
            $vars['page-x'] = '16px';
        }

        if ($this->hasBrandDivider) {
            $vars['brand-divider'] = '""';
            $vars['brand-divider-gap'] = '12px';
            $vars['brand-divider-space'] = '11px';
        }

        if ($this->hasCenteredSearch) {
            $vars['search-position'] = 'absolute';
            $vars['search-shift'] = '-50% 0';
            $vars['search-width'] = 'min(560px, 50vw)';
            $vars['search-results-inset'] = '0';
            $vars['search-results-width'] = 'auto';
            $vars['search-results-max'] = 'none';
        }

        $css = $vars === [] ? '' : ':root{'.$this->cssVars($vars).'}';

        // charts(palette: false) or charts(false): the Launchpad KPI sparklines
        // keep their own colours too (initial makes the tile's fallback apply).
        if (! $this->hasCharts() || ! $this->charts['palette']) {
            $css .= ':root:root:root{--lp-sparkline:initial;}';
        }

        return $css;
    }

    public function register(Panel $panel): void
    {
        $panel->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => $this->renderHead());

        if ($this->hasSearchResultsPage) {
            $panel->pages([SearchResults::class]);
            $panel->renderHook(PanelsRenderHook::BODY_END, fn (): HtmlString => $this->renderSearchEnterScript($panel));
        }
    }

    public function boot(Panel $panel): void
    {
        // boot() runs after the panel registered its own colours and font, so
        // Grafite wins whatever order the provider calls ->colors() and ->plugin() in.
        FilamentColor::register([
            'primary' => $this->isNeutral($this->primary) ? $this->neutralPalette() : $this->primary,
            'gray' => Color::Zinc,
        ]);

        FilamentIcon::register($this->iconAliases());

        if ($this->hasFont) {
            $panel->font('Geist', url: static::FONT_URL, provider: GoogleFontProvider::class);
            $panel->monoFont('Geist Mono', url: static::FONT_URL, provider: GoogleFontProvider::class);
        }

        if ($this->hasSearchResultsPage && $panel->getGlobalSearchProvider() !== null && $this->innerSearchProvider === null) {
            $inner = $panel->getGlobalSearchProvider();

            if (! $inner instanceof GrafiteGlobalSearchProvider) {
                $this->innerSearchProvider = $inner;
                $panel->globalSearch(GrafiteGlobalSearchProvider::class, $panel->getGlobalSearchPosition());
            }
        }

        if ($this->hasSearchShortcut && blank($panel->getGlobalSearchKeyBindings())) {
            $panel
                ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
                ->globalSearchFieldSuffix(fn (): ?string => match (Platform::detect()) {
                    Platform::Mac => '⌘K',
                    Platform::Windows, Platform::Linux => 'Ctrl K',
                    default => null,
                });
        }
    }

    /**
     * Enter in the search field opens the results page for what is typed. The
     * listener sits on the document, so it outlives Livewire re-rendering the field.
     */
    protected function renderSearchEnterScript(Panel $panel): HtmlString
    {
        $url = SearchResults::getUrl(panel: $panel->getId());
        $spa = $panel->hasSpaMode() ? 'true' : 'false';

        return new HtmlString(<<<HTML
            <script data-navigate-once>
                document.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter' || event.isComposing || event.defaultPrevented) return
                    const field = event.target.closest && event.target.closest('.fi-global-search-field input')
                    if (! field || field.value.trim() === '') return
                    event.preventDefault()
                    const url = {$this->jsString($url)} + '?q=' + encodeURIComponent(field.value.trim())
                    if ({$spa} && window.Livewire && window.Livewire.navigate) window.Livewire.navigate(url)
                    else window.location.assign(url)
                })
            </script>
            HTML);
    }

    protected function jsString(string $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '""';
    }

    protected function renderHead(): HtmlString
    {
        $href = FilamentAsset::getStyleHref('grafite', GrafiteServiceProvider::PACKAGE);
        $tokens = $this->primaryTokens();

        $css = ':root{'.$this->cssVars($tokens['light']).'}'
            .'html.dark{'.$this->cssVars($tokens['dark']).'}'
            .$this->layoutCss();

        return new HtmlString(
            '<link rel="stylesheet" href="'.e($href).'" data-navigate-track />'
            .'<style id="grafite-primary">'.$css.'</style>'
            .$this->renderChartsScript()
        );
    }

    /**
     * The chart script goes in the <head>, before Filament loads its chart
     * component: that component registers the plugins it finds when it loads.
     */
    public function renderChartsScript(): string
    {
        if (! $this->hasCharts()) {
            return '';
        }

        $src = FilamentAsset::getScriptSrc('grafite-charts', GrafiteServiceProvider::PACKAGE);
        $settings = json_encode($this->chartSettings(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?: '{}';

        return '<script>window.GrafiteCharts='.$settings.'</script>'
            .'<script src="'.e($src).'" data-navigate-track></script>';
    }

    /**
     * The primary colour and everything derived from it, for light and dark.
     * Same rules as the Grafite design canvas.
     *
     * @return array{light: array<string, string>, dark: array<string, string>}
     */
    public function primaryTokens(): array
    {
        $acc = $this->primary;
        $neutral = $this->isNeutral($acc);

        $light = [
            'p' => $acc,
            'p-hover' => $neutral ? '#27272A' : $this->mix($acc, '#000000', 0.12),
            'p-ink' => $this->luminance($acc) > 0.2 ? $this->mix($acc, '#000000', 0.3) : $acc,
            'p-soft' => $this->mix($acc, '#FFFFFF', $neutral ? 0.95 : 0.92),
            'ring' => $neutral ? 'rgba(161,161,170,.32)' : $this->rgba($acc, 0.18),
            'focus' => $neutral ? '#A1A1AA' : $acc,
            'sel' => $neutral ? '#F6F6F7' : $this->mix($acc, '#FFFFFF', 0.95),
        ];

        $p = $neutral ? '#FAFAFA' : $this->mix($acc, '#FFFFFF', 0.3);

        $dark = [
            'p' => $p,
            'p-hover' => $neutral ? '#E4E4E7' : $this->mix($p, '#FFFFFF', 0.15),
            'p-ink' => $p,
            'p-soft' => $this->rgba($p, $neutral ? 0.08 : 0.14),
            'ring' => $this->rgba($p, 0.25),
            'focus' => $neutral ? '#71717A' : $p,
            'sel' => $neutral ? 'rgba(255,255,255,.04)' : $this->rgba($p, 0.08),
        ];

        $light['on-p'] = $this->luminance($light['p']) > 0.36 ? '#09090B' : '#FAFAFA';
        $dark['on-p'] = $this->luminance($dark['p']) > 0.36 ? '#09090B' : '#FAFAFA';

        return ['light' => $light, 'dark' => $dark];
    }

    /**
     * Charcoal palette for a neutral primary. Filament paints buttons, checked
     * boxes and active text with the 600 shade, so 600 is the charcoal itself.
     *
     * @return array<int, string>
     */
    protected function neutralPalette(): array
    {
        $zinc = Color::Zinc;

        return [
            50 => $zinc[50],
            100 => $zinc[100],
            200 => $zinc[200],
            300 => $zinc[300],
            400 => $zinc[400],
            500 => $zinc[600],
            600 => $zinc[900],
            700 => $zinc[950],
            800 => $zinc[950],
            900 => $zinc[950],
            950 => $zinc[950],
        ];
    }

    public function isNeutral(string $hex): bool
    {
        $rgb = $this->rgb($hex);

        return (max($rgb) - min($rgb)) < 24 && $this->luminance($hex) < 0.05;
    }

    /**
     * @param  array<string, string>  $vars
     */
    protected function cssVars(array $vars): string
    {
        $out = '';

        foreach ($vars as $name => $value) {
            $out .= "--g-{$name}:{$value};";
        }

        return $out;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    protected function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    protected function luminance(string $hex): float
    {
        $channels = array_map(function (int $c): float {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $this->rgb($hex));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * Mix $a towards $b by $amount (0 keeps $a, 1 gives $b).
     */
    protected function mix(string $a, string $b, float $amount): string
    {
        $x = $this->rgb($a);
        $y = $this->rgb($b);

        $c = array_map(fn (int $i): int => (int) round($x[$i] + ($y[$i] - $x[$i]) * $amount), [0, 1, 2]);

        return sprintf('#%02X%02X%02X', ...$c);
    }

    protected function rgba(string $hex, float $alpha): string
    {
        [$r, $g, $b] = $this->rgb($hex);

        return "rgba({$r},{$g},{$b},{$alpha})";
    }
}
