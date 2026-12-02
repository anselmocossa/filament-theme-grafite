# Grafite for Filament

A calm, neutral theme for Filament v4 and v5 panels.

- Neutrals do most of the screen. Colour only marks the primary action, state and selection.
- 1px hairlines instead of heavy shadows. One font: Geist, with tabular numbers in tables and stats.
- The page sits in an inset panel over a grey frame, with a sidebar or with top navigation.
- Dark mode has its own values. It is not an inversion of the light one.
- Plain CSS. No Vite or Tailwind build step in your app.
- Knows [`anselmocossa/filament-launchpad`](https://github.com/anselmocossa/filament-launchpad):
  the tiles follow the theme, and so do the spaces, in the topbar (`topbarNavigation()`) or in the
  sub-menu at the top of the page panel (`subNavigation()`).

## Installation

```bash
composer require anselmocossa/filament-theme-grafite
php artisan filament:assets
```

Register the plugin in the panel provider:

```php
use Filament\Grafite\GrafitePlugin;

$panel->plugin(GrafitePlugin::make());
```

## Options

```php
GrafitePlugin::make()
    ->primaryColor('#0170B9') // default #18181B (charcoal)
    ->font(false)             // keep the font the panel already sets
    ->searchShortcut(false)   // no Cmd+K / Ctrl+K on the global search
    ->roundedPanel(false)     // the page panel with straight corners
    ->insetPanel(false)       // the page panel fills the window, no grey margin around it
    ->brandDivider()          // a short separator between the logo and the top navigation
    ->centeredSearch()        // the global search in the middle of the topbar, wider
    ->searchResultsPage();    // Enter in the global search opens a page with every result
```

- A near-black primary is treated as neutral: buttons are charcoal in light mode and near-white in dark mode.
  Any other colour is kept in light mode and lightened for dark mode.
- Grafite sets the panel's `primary` and `gray` colours and the font when the panel boots, so it wins over
  `->colors()` and `->font()` in the provider, whatever the order.
- The page sits in a panel with rounded corners over the grey frame. `roundedPanel(false)` keeps the frame
  and the hairline and squares the corners. `insetPanel(false)` drops the grey margin at the sides and the
  bottom: the panel fills the window under the grey topbar, with straight corners and no line around it, and
  the page sits 16px from the edge, in line with the topbar.
- The panel has the same hairline all round, the top included, and its top edge stays under the topbar when
  the page scrolls: the rounded corners and the hairline keep their place and the content slides in under them.
- `brandDivider()` draws the separator of the design between the logo and the top navigation: 20px tall,
  12px after the logo and 10px before the first item. It is off by default, and a topbar without navigation
  never shows it.
- `centeredSearch()` puts the global search in the middle of the topbar, half the window wide up to 560px, and
  opens the suggestions as wide as the field.
  It applies from 768px up and only when the topbar has no navigation, where the middle is free.
- The global search opens with Cmd+K (macOS) or Ctrl+K and shows the key inside the field. A panel that sets
  its own `->globalSearchKeyBindings()` keeps them.
- `searchResultsPage()` adds a page at `/search?q=...`. Enter in the global search opens it, and the suggestions
  end with a link to it ("See all 18 results for ..."). The suggestions stay short, without a scroll: the first
  3 groups, 3 results each; the link counts them all. The page lists every result grouped by resource, in the
  order of the global search, with a tab per resource (`&group=posts` in the address), a "See all in ..." link
  to the resource list with the same words in its table search, and an empty state. The words of the search are
  marked in bold and underlined, on the page and in the suggestions. Nothing scrolls without end: "All" pages
  the resources 3 at a time, each with its first 5 results (6 cards) and a "Show 45 more" that opens its tab, and
  a tab pages its results 10 at a time (12 cards). The bar keeps four tabs, "All" included; the other resources wait under
  "More", and the open one always has its tab. Each resource holds up to its global search limit (50 by default). Grafite wraps the panel's own search provider, so a custom provider keeps working: its
  categories show as they come, without icons or "See all" links. With
  [Launchpad](https://github.com/anselmocossa/filament-launchpad) 1.18 or later on the panel, Launchpad cards show
  as their real tiles, with the places where each card sits under it. Off by default.

## Small screens

- Below 768px the topbar keeps one row down to 320px: the global search shrinks and drops the shortcut key, and
  the separator of `brandDivider()` hides once the top navigation folds into its menu.
- Toggle buttons, grouped or inline, are one box with the choices joined by the hairline. Below 768px they stack
  into one list, a choice per line, full width.
- Below 640px the tabs go on to a second row, the table search shrinks beside its buttons and the rich editor
  tools wrap one by one, so nothing runs past the edge.

## Stats

A stat reads as label, figure, then the change. Put the unit in `<small>` and the change in `<strong>`:

```php
use Illuminate\Support\HtmlString;

Stat::make('Revenue', new HtmlString('86,420 <small>MT</small>'))
    ->description(new HtmlString('<strong>+12.4%</strong> vs yesterday'))
    ->descriptionColor('success')
    ->chart($lastTwelveMonths)   // optional: a line along the bottom edge
    ->chartColor('success');     // same colour as the pill
```

- `<strong>` becomes a soft pill in the description colour; the rest of the description stays grey.
- Without `chart()` the card is compact. With it, the line runs along the bottom edge in the chart colour
  (grey when none is set) over a faint fill.

## Updating

The stylesheet is published to `public/css/anselmocossa/filament-theme-grafite/`. Run
`php artisan filament:assets` after every update of the package (Filament's `filament:upgrade` script does it
for you if it is in your `post-autoload-dump`).

## Testing

```bash
composer test
```

## License

MIT. See [LICENSE.md](LICENSE.md).
