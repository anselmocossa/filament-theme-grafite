<?php

namespace Filament\Grafite;

use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\FontProviders\GoogleFontProvider;
use Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Pages\SearchResults;
use Filament\Grafite\Resources\Themes\ThemeResource;
use Filament\Grafite\Search\GrafiteGlobalSearchProvider;
use Filament\Grafite\Themes\Colour;
use Filament\Grafite\Themes\ThemeCss;
use Filament\Grafite\Themes\ThemeResolver;
use Filament\Grafite\Themes\ThemeValues;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Platform;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Support\View\SupportIconAlias;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;
use Throwable;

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

    protected string | BackedEnum $breadcrumbSeparator = 'chevron';

    protected bool $hasCenteredSearch = false;

    protected bool $hasSearchResultsPage = false;

    /**
     * @var array{enabled: bool, palette: bool, animate: bool, table: bool, extras: bool}
     */
    protected array $charts = ['enabled' => true, 'palette' => true, 'animate' => true, 'table' => true, 'extras' => false];

    protected ?GlobalSearchProvider $innerSearchProvider = null;

    protected bool $hasThemes = false;

    protected ?string $themesLabel = null;

    protected bool $hasThemeEditor = true;

    protected bool $hasAppearance = true;

    protected bool $hasAppearanceMode = false;

    protected bool $hasClassicTheme = true;

    protected string | Closure | null $themesNavigationGroup = null;

    protected ?int $themesNavigationSort = null;

    protected string $themesDisk = 'public';

    protected bool $hasWrappedLogos = false;

    /**
     * The panel's own logos, before wrapLogos() put the theme's in front.
     *
     * @var array{light: mixed, dark: mixed}|null
     */
    protected ?array $panelLogos = null;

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
     * the field. Bindings the panel set itself are kept; if they include Cmd+K or
     * Ctrl+K, the key still shows. Pass false to skip.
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
     * The separator between the breadcrumbs of every page of the panel, the
     * theme editor included: 'chevron' (Filament's own, the default), 'slash',
     * or any icon (a Heroicon or a Blade icon name).
     */
    public function breadcrumbSeparator(string | BackedEnum $separator): static
    {
        $this->breadcrumbSeparator = $separator;

        return $this;
    }

    public function getBreadcrumbSeparator(): string | BackedEnum
    {
        return $this->breadcrumbSeparator;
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
     * Themes edited in the panel, without code: the
     * primary and secondary colours, the bar (the top bar and the frame around
     * the page, one colour), the page and its cards, an image behind the page and the logo, for light and dark mode.
     *
     *  - Settings > Themes lists them and opens the editor, with a live preview
     *    and the contrast checks; changes stay in a draft until Publish.
     *  - Every panel opens with a theme (the built-in Grafite until told
     *    otherwise), chosen in Settings > Themes. Clássico comes with the
     *    plugin too: Grafite's colours with square corners.
     *  - Theme, in the user menu, lets each person pick another theme where the
     *    panel allows it, and the mode next to it (kept in the browser, as
     *    Filament's own light, dark and system switch does; that switch stays).
     *  - Or, with appearanceMode, Appearance in the user menu holds the theme
     *    and the mode together, saved in the account so the mode follows the
     *    person to any browser; Filament's switch then goes, as it only
     *    remembers the browser.
     *
     *     ->themes()                                   // all of the above, with Theme in the user menu
     *     ->themes(label: 'Front desk')                // the panel's name in Settings > Themes
     *     ->themes(editor: false)                      // uses the themes, edited in another panel
     *     ->themes(appearance: false)                  // nothing in the user menu
     *     ->themes(appearanceMode: true)               // Appearance: theme and mode in one dialog
     *     ->themes(navigationGroup: 'Settings', navigationSort: 90)
     *     ->themes(disk: 's3')                         // where background images and logos go
     *     ->themes(classic: false)                     // Clássico is not offered in the user menu
     *
     * Settings > Themes asks Shield for the Theme permissions (ViewAny:Theme,
     * Create:Theme, Update:Theme, Delete:Theme) when spatie/laravel-permission
     * is installed. The tables come with the plugin's migration.
     */
    public function themes(
        bool $condition = true,
        ?string $label = null,
        bool $editor = true,
        bool $appearance = true,
        bool $appearanceMode = false,
        string | Closure | null $navigationGroup = null,
        ?int $navigationSort = null,
        string $disk = 'public',
        bool $classic = true,
    ): static {
        $this->hasThemes = $condition;
        $this->themesLabel = $label;
        $this->hasThemeEditor = $editor;
        $this->hasAppearance = $appearance;
        $this->hasAppearanceMode = $appearanceMode;
        $this->themesNavigationGroup = $navigationGroup;
        $this->themesNavigationSort = $navigationSort;
        $this->themesDisk = $disk;
        $this->hasClassicTheme = $classic;

        return $this;
    }

    /**
     * Whether people may pick the built-in Clássico (square corners) in the
     * user menu. A panel can still open with it, set in Settings > Themes.
     */
    public function hasClassicTheme(): bool
    {
        return $this->hasClassicTheme;
    }

    public function hasThemes(): bool
    {
        return $this->hasThemes;
    }

    public function hasThemeEditor(): bool
    {
        return $this->hasThemes && $this->hasThemeEditor;
    }

    public function hasAppearance(): bool
    {
        return $this->hasThemes && $this->hasAppearance;
    }

    /**
     * Appearance with the mode (light, dark, system) next to the theme, in
     * place of Filament's own switch.
     */
    public function hasAppearanceMode(): bool
    {
        return $this->hasAppearance() && $this->hasAppearanceMode;
    }

    /**
     * Whether the person signed in can pick a theme in this panel: the panel
     * allows it and there is more than one theme to pick.
     */
    public function canPickTheme(Panel $panel): bool
    {
        if (! $this->hasThemes) {
            return false;
        }

        try {
            $resolver = ThemeResolver::make();

            return $resolver->allowsChoice($panel->getId()) && $resolver->options($panel->getId())->count() > 1;
        } catch (Throwable) {
            return false;
        }
    }

    public function getThemesLabel(): ?string
    {
        return $this->themesLabel;
    }

    public function getThemesNavigationGroup(): ?string
    {
        $group = $this->themesNavigationGroup instanceof Closure ? ($this->themesNavigationGroup)() : $this->themesNavigationGroup;

        return is_string($group) ? $group : __('filament-theme-grafite::themes.navigation.group');
    }

    public function getThemesNavigationSort(): ?int
    {
        return $this->themesNavigationSort;
    }

    public function getThemesDisk(): string
    {
        return $this->themesDisk;
    }

    /**
     * The theme the signed-in person sees in this panel, and the mode they
     * saved in Appearance. Null without themes, or before the migration ran.
     *
     * @return array{theme: Theme, mode: ?string}|null
     */
    public function currentTheme(Panel $panel): ?array
    {
        if (! $this->hasThemes) {
            return null;
        }

        try {
            $user = Filament::auth()->user();

            return ThemeResolver::make()->current($panel->getId(), $user);
        } catch (Throwable) {
            return null;
        }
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
     * menu takes the "collapse" icon of the design (three lines, the last one short),
     * and the breadcrumbs the separator of breadcrumbSeparator().
     *
     * @return array<string, string|BackedEnum>
     */
    public function iconAliases(): array
    {
        $aliases = [
            'launchpad::spaces-menu' => 'heroicon-o-bars-3-bottom-left',
        ];

        // 'chevron' leaves Filament's separator (or the app's own alias) alone.
        $separator = match ($this->breadcrumbSeparator) {
            'chevron' => null,
            'slash' => Heroicon::Slash,
            default => $this->breadcrumbSeparator,
        };

        if ($separator !== null) {
            $aliases[SupportIconAlias::BREADCRUMBS_SEPARATOR] = $separator;
            $aliases[SupportIconAlias::BREADCRUMBS_SEPARATOR_RTL] = $separator;
        }

        return $aliases;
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
        $panel->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => $this->renderHead($panel));

        if ($this->hasSearchResultsPage) {
            $panel->pages([SearchResults::class]);
            $panel->renderHook(PanelsRenderHook::BODY_END, fn (): HtmlString => $this->renderSearchEnterScript($panel));
        }

        if ($this->hasThemes) {
            if ($this->hasThemeEditor) {
                $panel->resources([ThemeResource::class]);
            }

            $panel->renderHook(PanelsRenderHook::BODY_START, fn (): HtmlString => $this->renderThemeImage($panel));

            if ($this->hasAppearance) {
                $panel->userMenuItems([fn (): Action => $this->appearanceMenuItem($panel)]);
                $panel->renderHook(PanelsRenderHook::BODY_END, fn (): HtmlString => $this->renderAppearance($panel));
            }
        }
    }

    public function boot(Panel $panel): void
    {
        // boot() runs after the panel registered its own colours and font, so
        // Grafite wins whatever order the provider calls ->colors() and ->plugin() in.
        // With themes the primary is the one of the person's theme, known only
        // once the page renders, hence the closure.
        FilamentColor::register(function () use ($panel): array {
            $primary = $this->primary;
            $current = $this->currentTheme($panel);

            if ($current !== null && ! $current['theme']->built_in) {
                $primary = $current['theme']->values()['light']['primary'];
            }

            return [
                'primary' => $this->isNeutral($primary) ? $this->neutralPalette() : $primary,
                'gray' => Color::Zinc,
            ];
        });

        if ($this->hasThemes && ! $this->hasWrappedLogos) {
            $this->wrapLogos($panel);
        }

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

        if ($this->hasSearchShortcut) {
            if (blank($panel->getGlobalSearchKeyBindings())) {
                $panel->globalSearchKeyBindings(['command+k', 'ctrl+k']);
            }

            // The key shows in the field also when the panel set Cmd+K / Ctrl+K
            // itself: before, a panel with its own bindings lost the label, and a
            // shortcut nobody sees is one nobody uses. A suffix of the panel's own
            // stays, and so do bindings on other keys (no label for those).
            $bindings = $panel->getGlobalSearchKeyBindings();

            if (blank($panel->getGlobalSearchFieldSuffix()) && $this->bindsSearchShortcut($bindings)) {
                $panel->globalSearchFieldSuffix(fn (): ?string => $this->searchShortcutLabel($bindings, Platform::detect()));
            }
        }
    }

    /**
     * The label of the search key on this platform, or null when the bindings do
     * not open the search with K there: ⌘K on a Mac, Ctrl K on Windows and Linux.
     *
     * @param  array<int, string>  $bindings
     */
    public function searchShortcutLabel(array $bindings, Platform $platform): ?string
    {
        $bindings = array_map(fn (string $binding): string => strtolower(str_replace(' ', '', $binding)), $bindings);

        return match ($platform) {
            Platform::Mac => array_intersect(['command+k', 'meta+k', 'mod+k'], $bindings) !== [] ? '⌘K' : null,
            Platform::Windows, Platform::Linux => array_intersect(['ctrl+k', 'mod+k'], $bindings) !== [] ? 'Ctrl K' : null,
            default => null,
        };
    }

    /**
     * @param  array<int, string>  $bindings
     */
    protected function bindsSearchShortcut(array $bindings): bool
    {
        return $this->searchShortcutLabel($bindings, Platform::Mac) !== null
            || $this->searchShortcutLabel($bindings, Platform::Windows) !== null;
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

    protected function renderHead(?Panel $panel = null): HtmlString
    {
        $href = FilamentAsset::getStyleHref('grafite', GrafiteServiceProvider::PACKAGE);
        $current = $panel !== null ? $this->currentTheme($panel) : null;
        $withMode = $panel !== null && $this->hasAppearanceMode();

        return new HtmlString(
            '<link rel="stylesheet" href="'.e($href).'" data-navigate-track />'
            .'<style id="grafite-primary">'.$this->themeCss($panel, $current['theme'] ?? null).'</style>'
            .$this->renderModeScript($withMode ? ($current['mode'] ?? null) : null)
            .$this->renderChartsScript()
        );
    }

    /**
     * What the page head holds for a theme: its colours for light and dark,
     * then the layout options. Appearance swaps it to show a theme at once.
     */
    public function themeCss(?Panel $panel, ?Theme $theme): string
    {
        if ($theme !== null && ! $theme->built_in) {
            $css = ThemeCss::css($theme->values());
        } else {
            $tokens = $this->primaryTokens();
            $css = ':root{'.$this->cssVars($tokens['light']).'}'
                .'html.dark{'.$this->cssVars($tokens['dark']).'}';
        }

        $css .= $this->layoutCss();

        // After the layout, so square corners win over roundedPanel().
        $css .= ThemeCss::corners($theme?->corners() ?? ThemeValues::ROUNDED);

        // With appearanceMode, Appearance holds the light/dark switch, so
        // Filament's own one in the user menu goes, to keep a single place for it.
        if ($panel !== null && $this->hasAppearanceMode() && Filament::auth()->check()) {
            $css .= '.fi-dropdown-list:has(>.fi-theme-switcher){display:none}';
        }

        return $css;
    }

    /**
     * Everything Appearance needs to show a theme as soon as it is clicked,
     * before it is saved: the head's colours, Filament's primary shades, the
     * background image of this page and the logos (null: leave the logo alone).
     *
     * @return array{css: string, primary: string, image: string, logos: array{light: ?string, dark: ?string}}
     */
    public function preview(Panel $panel, Theme $theme): array
    {
        return [
            'css' => $this->themeCss($panel, $theme),
            'primary' => $this->primaryShadesCss($theme),
            'image' => $this->themeImageCss($panel, $theme),
            'logos' => [
                'light' => $this->previewLogo($panel, $theme, 'light'),
                'dark' => $this->previewLogo($panel, $theme, 'dark') ?? $this->previewLogo($panel, $theme, 'light'),
            ],
        ];
    }

    /**
     * Filament's --primary-* shades for a theme, as boot() registers them.
     */
    public function primaryShadesCss(Theme $theme): string
    {
        $primary = $theme->built_in ? $this->primary : $theme->values()['light']['primary'];
        $palette = $this->isNeutral($primary) ? $this->neutralPalette() : Color::generatePalette($primary);
        $out = '';

        foreach ($palette as $shade => $value) {
            if (is_string($value)) {
                $out .= '--primary-'.$shade.':'.Color::convertToOklch($value).';';
            }
        }

        return ':root{'.$out.'}';
    }

    protected function previewLogo(Panel $panel, Theme $theme, string $mode): ?string
    {
        if (! $this->hasWrappedLogos || $this->panelLogos === null) {
            return null;
        }

        $logo = $this->themeLogoFor($panel, $theme, $mode, $this->panelLogos['light'], $this->panelLogos['dark']);

        return is_string($logo) && $logo !== '' ? $logo : null;
    }

    /**
     * The mode saved in Appearance follows the person to any browser: it
     * goes into the key Filament reads (localStorage "theme") before the
     * page paints.
     */
    protected function renderModeScript(?string $mode): string
    {
        if ($mode === null) {
            return '';
        }

        return '<script>(function(m){try{if(localStorage.getItem("theme")!==m){localStorage.setItem("theme",m)}}catch(e){}'
            .'var d=m==="dark"||(m==="system"&&window.matchMedia("(prefers-color-scheme: dark)").matches);'
            .'document.documentElement.classList.toggle("dark",d)})('.$this->jsString($mode).')</script>';
    }

    /**
     * The theme's background image, written in the page body so it comes and
     * goes with the page when the panel navigates without reloading: on the
     * home page only, or on every page, and behind the sign-in box when asked.
     */
    protected function renderThemeImage(Panel $panel): HtmlString
    {
        $css = $this->themeImageCss($panel, $this->currentTheme($panel)['theme'] ?? null);

        return new HtmlString($css === '' ? '' : '<style id="grafite-theme-image">'.$css.'</style>');
    }

    /**
     * A theme's background image on this page, or '' where it has none.
     */
    public function themeImageCss(Panel $panel, ?Theme $theme): string
    {
        $background = $theme?->backgroundImage();

        if ($theme === null || $background === null) {
            return '';
        }

        $signIn = $this->isSignInPage($panel);

        if ($signIn ? ! $background['login'] : ($background['where'] === 'home' && ! $this->isHomePage($panel))) {
            return '';
        }

        $url = Theme::url($background['path']);
        $darkUrl = $background['dark'] !== null ? Theme::url($background['dark']['path']) : null;

        return $url === null ? '' : ThemeCss::background($theme->values(), $background, $url, $signIn, $darkUrl);
    }

    public function isSignInPage(Panel $panel): bool
    {
        return request()->routeIs('filament.'.$panel->getId().'.auth.*');
    }

    public function isHomePage(Panel $panel): bool
    {
        $current = rtrim(request()->url(), '/');
        $homes = [rtrim(url($panel->getPath()), '/')];

        try {
            $homes[] = rtrim((string) $panel->getUrl(), '/');
        } catch (Throwable) {
            // A panel that needs a tenant to build its URL: the path is enough.
        }

        return in_array($current, $homes, true);
    }

    protected function appearanceMenuItem(Panel $panel): Action
    {
        $current = $this->currentTheme($panel);

        if (! $this->hasAppearanceMode()) {
            // The theme alone: Filament's switch keeps the mode.
            return Action::make('grafiteAppearance')
                ->label(__('filament-theme-grafite::themes.appearance.theme_menu'))
                ->icon(Heroicon::OutlinedSwatch)
                ->extraAttributes(['class' => 'g-ap-item'])
                ->badge($current['theme']->name ?? null)
                ->badgeColor('gray')
                ->alpineClickHandler("\$dispatch('open-modal', { id: 'grafite-appearance' }); close()")
                ->visible(fn (): bool => $current !== null && $this->canPickTheme($panel))
                ->sort(0);
        }

        $mode = $current['mode'] ?? null;

        // Without a mode saved in Appearance the browser keeps its own, which
        // the server does not know: the theme alone, then.
        $value = match (true) {
            $current === null => null,
            $mode === null => $current['theme']->name,
            default => __('filament-theme-grafite::themes.appearance.value', [
                'theme' => $current['theme']->name,
                'mode' => __('filament-theme-grafite::themes.appearance.modes.'.$mode),
            ]),
        };

        return Action::make('grafiteAppearance')
            ->label(__('filament-theme-grafite::themes.appearance.menu'))
            ->icon(Heroicon::OutlinedSwatch)
            ->extraAttributes(['class' => 'g-ap-item'])
            ->badge($value)
            ->badgeColor('gray')
            // close(): the user menu's dropdown, so it does not stay open over the dialog.
            ->alpineClickHandler("\$dispatch('open-modal', { id: 'grafite-appearance' }); close()")
            ->visible($current !== null)
            ->sort(0);
    }

    protected function renderAppearance(Panel $panel): HtmlString
    {
        if (! Filament::auth()->check() || $this->currentTheme($panel) === null || $this->isSignInPage($panel)) {
            return new HtmlString('');
        }

        if (! $this->hasAppearanceMode() && ! $this->canPickTheme($panel)) {
            return new HtmlString('');
        }

        return new HtmlString(Blade::render('@livewire(\'grafite-appearance\')'));
    }

    /**
     * The theme's logos replace the panel's: the bar shows the one made for
     * its colour (a dark bar in light mode takes the logo for dark bars), and
     * the sign-in box the one for its mode. Without logos of its own a theme
     * falls back to the panel's, so the built-in Grafite changes nothing.
     */
    protected function wrapLogos(Panel $panel): void
    {
        $this->hasWrappedLogos = true;

        $light = (fn () => $this->brandLogo)->call($panel);
        $dark = (fn () => $this->darkModeBrandLogo)->call($panel);
        $this->panelLogos = ['light' => $light, 'dark' => $dark];

        $panel->brandLogo(fn (): string | Htmlable | null => $this->themeLogo($panel, 'light', $light, $dark));
        $panel->darkModeBrandLogo(fn (): string | Htmlable | null => $this->themeLogo($panel, 'dark', $light, $dark));
    }

    /**
     * The panel's own logos (the theme editor shows them where a theme has
     * none of its own). Only addresses: a logo made of HTML counts as none.
     *
     * @return array{light: ?string, dark: ?string}
     */
    public function panelLogos(Panel $panel): array
    {
        $light = $this->panelLogos === null ? $panel->getBrandLogo() : $panel->evaluate($this->panelLogos['light']);
        $dark = $this->panelLogos === null ? $panel->getDarkModeBrandLogo() : $panel->evaluate($this->panelLogos['dark']);
        $light = is_string($light) && $light !== '' ? $light : null;
        $dark = is_string($dark) && $dark !== '' ? $dark : null;

        return ['light' => $light, 'dark' => $dark ?? $light];
    }

    protected function themeLogo(Panel $panel, string $mode, mixed $light, mixed $dark): string | Htmlable | null
    {
        return $this->themeLogoFor($panel, $this->currentTheme($panel)['theme'] ?? null, $mode, $light, $dark);
    }

    protected function themeLogoFor(Panel $panel, ?Theme $theme, string $mode, mixed $light, mixed $dark): string | Htmlable | null
    {
        $ownLight = $panel->evaluate($light);
        $ownDark = $panel->evaluate($dark);

        if ($theme === null || $theme->built_in) {
            return $mode === 'light' ? $ownLight : $ownDark;
        }

        $logos = $theme->logoFiles();
        $forLight = Theme::url($logos['light']['path'] ?? null) ?? $ownLight;
        $forDark = Theme::url($logos['dark']['path'] ?? null) ?? $ownDark ?? $ownLight;

        if ($this->isSignInPage($panel)) {
            return $mode === 'light' ? $forLight : $forDark;
        }

        return Colour::luminance($theme->values()[$mode]['bar']) > 0.35 ? $forLight : $forDark;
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
