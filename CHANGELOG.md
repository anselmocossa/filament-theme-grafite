# Changelog

All notable changes to `anselmocossa/filament-theme-grafite` are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [1.4.4] - 2026-12-09

### Fixed

- On a screen scaled to 110%, 125% or 150%, a hairline crossed the page panel 12px under its top edge, over the
  Launchpad sub-menu or the top of the page. It was the bottom of the strip that keeps the round corners in place
  when the page scrolls: clipped right at its last pixel, the edge fell between two device pixels and let a row of
  its grey shadow through. The strip is now 1px taller and that pixel is clipped away, so the cut falls inside its
  own colour. At 100% and 200% nothing changes.

## [1.4.3] - 2026-12-07

### Changed

- A doughnut, pie or polar area in a row with a taller card goes on top, bigger (up to 320px), with its parts
  listed under it at full width, when the card has the height for it. Before, the figure and the parts stayed side
  by side at the top of the card and the rest of the card was left empty. Every chart is measured at once from the
  side-by-side layout, so two of them in the same row do not grow each other; the card never gets taller than its
  row, and the narrow layout is as it was.

## [1.4.2] - 2026-12-07

### Fixed

- The current space in the Launchpad sub-menu (`subNavigation()`) shows again. It took the topbar's mark, a pill
  in the panel colour, which on that bar (itself on the panel) did not show; with a theme without the ring
  (`--g-side-act-ring: none`) the current space had no mark at all. It is now a pill tinted with the primary
  colour, its icon in the primary colour.

## [1.4.1] - 2026-12-07

### Fixed

- A polar area chart gets the full chart treatment, as a pie does: the parts listed beside it with their value
  and share, the chart/table switch, the tooltip with the share and the keys. Before, `polarArea` was left out of
  the chart types the theme styles in full, so it only took the colours. Its rings stay as faint guides, a few,
  with the values small at their edge and no white box behind them.
- The search results page no longer fails on a result with an empty or numeric detail. A resource whose
  `getGlobalSearchResultDetails()` gave `null` (or a number) made the page answer 500 on Enter; an empty detail
  is now left out and a number is shown as text.

## [1.4.0] - 2026-12-07

### Added

- Dark mode can have a background image of its own. In the editor, the Dark tab of the background image has
  "Image in dark mode": the same as light mode (as before) or one chosen for dark. A light pattern under the dark
  veil came out grey, with its lines too strong. The check over the image measures each mode on the image it
  shows, a copy of the theme copies both images, and publishing removes the dark one once it is no longer used.

### Fixed

- The search field shows ⌘K (Ctrl K on Windows and Linux) also when the panel set the Cmd+K / Ctrl+K bindings
  itself. Before, a panel with bindings of its own lost the label: the shortcut worked, but nobody saw it. A
  suffix of the panel's own, or bindings on other keys, stay as they are.
- On a coloured bar, the search field has no square corners outside its rounded border. The field colour also
  painted the `.fi-global-search-field` around the rounded wrapper, a box with square corners, so its white (or
  the light tint of a dark bar) showed in the four corners. Only the rounded wrapper takes it now.
- The theme editor's breadcrumb separator is again the same markup as Filament's. Filament 5.12 draws it with
  `aria-hidden` and its classes before the icon's; the editor kept the old form.

## [1.3.2] - 2026-12-07

### Fixed

- No empty strip under a chart. Filament 5.10 added three colour spans for the tooltip to the chart container;
  the theme keeps the others out of its column, not these, so each took a 14px gap and the card ended with about
  40px of blank space under the axis.

## [1.3.1] - 2026-12-07

### Changed

- The chart of a stat keeps a ring on its last point at rest, as on a Launchpad KPI tile; over the chart it moves
  to the point under the pointer and comes back on leaving. The line ends 20px before the right edge and keeps 6px
  from the top and the bottom, so the ring shows whole and on the line: at the right end it sat in the card's
  round corner and was cut.

### Fixed

- A stat chart whose values are all zero draws its line on the base, where the zeros of any other chart sit.
  Chart.js centres a series with no variation, so a period with no sales showed the line halfway up with the fill
  under it, as if there had been some. Only that case changes: a poll that brings real values draws them as
  before. Both are part of `charts()`.

## [1.3.0] - 2026-12-07

### Added

- Over the chart of a stat, the point under the pointer shows its value, as on a Launchpad KPI tile: a guide down
  the chart and a ring on the point, in the chart colour, and the description reads that point's value
  (`label: value` when the chart was given labelled keys, the value alone for 0, 1, 2...). Leaving the chart puts
  the description back, with its own HTML. A stats overview polls every 5 seconds; with the pointer still on the
  chart, the value comes back after each refresh. Part of `charts()`: `charts(false)` leaves Filament's stats as
  they were.

## [1.2.8] - 2026-12-07

### Changed

- Table pagination is Filament's own again, as in its docs: per page in the middle and the page buttons joined in
  one bordered group. The theme had loose page buttons with per page pushed beside them, which read as a different
  control from every other Filament table. The per page select keeps Filament's 36px height and ring there, not the
  theme's 40px field, so it lines up with the page buttons; the counts keep Filament's type too.

### Fixed

- Charts side by side in a schema share their height too, as on a dashboard. On a page that places its widgets
  in a schema (the report pages of filament-reports), a doughnut beside a taller bar chart ended early; the widget
  now fills the cell the grid gives it.
- The table view of a doughnut or a pie takes the whole width of the card. It stayed in the 220px column of the
  ring, so the last column was cut.

## [1.2.7] - 2026-12-07

### Fixed

- Below 768px the topbar keeps one row again when more sits beside the search than the ☰ and the user menu. With
  the Launchpad's `topbarNavigation()`, the bell and the "?" of filament-help, the search kept a fixed width that
  only left room for two buttons, so at 375px everything after the ☰ went down to a second row. The search now
  takes the room that is left, up to 240px, and the buttons keep their size. From 768px up nothing changes.

## [1.2.6] - 2026-12-06

### Changed

- The search suggestions are always as wide as the search field and line up with it, at every screen size
  (Filament made them 384px and pinned them to the right). With `centeredSearch()` this was already so.

## [1.2.5] - 2026-12-06

### Fixed

- The topbar search no longer lies over the bell and the buttons beside it when the panel gives its box less than
  240px (a panel theme that shrinks the search on small screens, for example). The field keeps to its box and stays
  240px where there is room; the centred search (`centeredSearch()`) is unchanged.

## [1.2.4] - 2026-12-04

### Documentation

- Added a security policy with a private reporting contact.
- Updated the README cover to show a full screenshot of the plugin in use.

## [1.2.3] - 2026-12-04

### Fixed

- A chart widget with `maxHeight` on Filament 5 had an empty band under the chart, as tall as the card was wide:
  Filament 5 marks such a chart with `fi-wi-chart-frame-no-aspect-ratio` (Filament 4 used
  `fi-wi-chart-canvas-ctn-no-aspect-ratio`), so the plot box kept its 1.5:1 ratio (1:1 for a doughnut or a pie)
  while the canvas stopped at `maxHeight`. Both names are read now, so the plot is as tall as the canvas and the
  cards beside it are no taller than they need to be.

## [1.2.2] - 2026-12-04

### Fixed

- A theme with a coloured bar painted the global search's letters in the bar's light colour but left the field
  white, so what was typed could not be read. The bar's field colour now reaches the field Filament 5 draws inside
  the search (`.fi-input-wrp`), and the outline follows it.

## [1.2.1] - 2026-12-03

### Fixed

- Stats cards: a long description no longer runs past the card's edge. The description and its pill wrap inside the
  card (the pill grows a line), a long label wraps, and a long value breaks instead of overflowing. Only the bold
  figure inside the pill stays on one line. Short descriptions look the same as before.

## [1.2.0] - 2026-12-02

### Added

- Clássico, a second built-in theme: Grafite's colours with square corners on cards, tables, buttons, fields,
  lists, menus, dialogs, tabs, badges, counters, the wizard steps, the page panel and the active item of the bar.
  The avatar, the toggle, the radio and the status dots stay round. It is offered in Theme and Appearance, and a
  click shows it at once like any other theme. A migration adds it (run `php artisan migrate`).
- Corners (Rounded or Square) in the theme editor, under Shape: any theme can be square, in both modes, with the
  preview and the thumbnails drawn the same way. A duplicate keeps the corners of its source.
- `themes(classic: false)` keeps Clássico out of the user menu.
- `--g-k` in the stylesheet (1, or 0 for a square theme): every fixed radius is multiplied by it, so custom CSS
  can follow the theme. A square theme also sets Filament's `--radius-*` and the Launchpad's tile, badge and
  bottom bar radii to 0.

### Changed

- Theme and Appearance in the user menu show the pick as soon as it is clicked, before Save: the theme's colours,
  Filament's primary shades, its background image and logos, and the mode. Cancel, the cross or Esc put the page
  back as it was. Save keeps it and reloads the page only when the theme changed.

## [1.1.0] - 2026-12-02

### Added

- `themes()`: Settings > Themes, the colours of each panel edited in the panel, without code. A migration adds `grafite_themes`, `grafite_panel_themes` and `grafite_user_themes`, with the
  built-in Grafite as the first theme (it keeps `primaryColor()` and can only be duplicated).
- The list of themes: thumbnails, colours, the panels that open with each one, state, people who picked it, and
  above it the theme of each panel with "Choice in Appearance" per panel. New theme and Duplicate start a draft.
- The theme editor with a live preview of the panel and of the sign-in screen: name, Available in Appearance,
  the panels that open with the theme, and per mode the primary and secondary colours, the bar (the top bar and
  the frame around the page, always one colour), the active item of the bar and the sidebar (Automatic, or a
  colour of its own with light or dark letters chosen for it), the page background and the cards (raised or
  flat). "Generate" derives the dark colours from the light ones, the active item included.
- Background image per theme (JPG, PNG or WebP up to 2 MB): a veil of the page colour per mode, on the home page
  or on every page, and on the sign-in screen if asked. The panel keeps a lighter copy without the camera's data,
  and a drawn sample landscape to try.
- Logos per theme for light and dark bars; the bar and the sign-in box show the one that reads on them.
- Contrast checks as you type (WCAG 4.5:1): button letters, links on the page and on cards, the bar's letters,
  the active item's letters, the text on the page and over the image through the veil. The letters of a
  coloured bar or active item take its hue only while that still reads; otherwise they are plain white or black. Publish stays off while one fails, and the server
  checks again.
- Drafts: a published theme keeps its changes aside until Publish. Delete moves its panels back to Grafite and
  its people to the panel's theme. Leaving with changes asks first.
- Theme in the user menu: the theme of each person (saved in the account) and the mode (in the browser, as
  Filament's switch does), when the panel allows it and there is more than one theme. Filament's light and
  dark switch stays. With `themes(appearanceMode: true)` the item becomes Appearance
  ("Theme · Mode"): the theme and the mode, Light, Dark or System, saved in the account, in place of Filament's
  switch. On a phone the dialog opens from the bottom.
- `breadcrumbSeparator()`: the separator between the breadcrumbs of every page, `'chevron'` (Filament's, the
  default), `'slash'` or any icon. The theme editor draws its breadcrumbs with the same separator and the same
  last crumb as the other pages.
- Permissions by Shield's names (`ViewAny:Theme`, `Create:Theme`, `Update:Theme`, `Delete:Theme`), soft as in the
  Launchpad: nothing locks until Shield generates them.
- Feature tests on Orchestra Testbench.

### Unchanged

- A panel that does not call `themes()`, or keeps the built-in Grafite, gets the same stylesheet as 1.0.0.

## [1.0.0] - 2026-12-02

First release.

### Added

#### Theme

- `GrafitePlugin`: zinc neutrals, charcoal primary (`primaryColor()` takes any brand colour), Geist font
  (`font(false)` keeps the panel's own).
- Plain stylesheet, no build step: grey frame with the page in an inset panel (sidebar and top navigation),
  56px topbar on the frame, white pill for the active item, hairline cards and tables, segmented tabs,
  status badges as neutral pills with a coloured dot, outlined destructive action in the page header.
- The page panel has the same hairline all round, the top included, and its top edge stays under the topbar when
  the page scrolls: the rounded corners and the hairline keep their place and the content slides in under them.
- `roundedPanel(false)`: the page panel with straight corners instead of rounded ones.
- `insetPanel(false)`: the page panel fills the window under the topbar, without the grey margin at the sides
  and the bottom and without the line around it, and the page 16px from the edge, in line with the topbar.
- `brandDivider()`: the separator of the design between the logo and the top navigation, 20px tall
  (off by default).
- Dark mode with its own values, not an inversion: near-white primary when the primary is neutral.

#### Fields, tables and actions

- Fields with a hairline and a light shadow; on focus a darker hairline and a 3px halo (red when invalid).
  Controls and buttons are 40px with 16px icons; disabled fields on the subtle grey; 13px hints and errors.
- Tables as on the design: 42px header row, toolbar icon buttons as bordered squares, quiet row actions,
  selected rows without the side bar, loose page buttons with the current page lifted, Geist Mono for
  `fontFamily('mono')` columns.
- Status badges and toggle buttons show a coloured dot instead of the icon; the chosen toggle takes the
  primary colour. Toggle buttons, grouped or inline, are one box with the choices joined by the hairline.
- Tabs on the left with plain counts; rich editor with a quiet toolbar; table repeater as flat rows;
  form actions on the right (Cancel, then Save) over a hairline; destructive actions outlined outside modals.
- Top navigation as on the design: 34px items 2px apart with an 18px icon, a small chevron on groups, the
  current item on the panel colour with a hairline ring.

#### Stats and charts

- Stats as on the design: label, figure with a small unit (`<small>` in the value), then the change as a soft
  pill (`<strong>` in the description, in the description colour) followed by what it is compared with.
  With `chart()` the line runs along the bottom edge in the chart colour over a faint fill.
- `charts()`: every `ChartWidget` of the panel takes the Grafite look, with no change to the widgets. Eight
  colours in a fixed order that stay apart for colour blindness, with their own dark steps (`--g-chart-1` to
  `--g-chart-8`); a dashed dataset is a reference and takes the grey. Lines with a soft fill, bars with rounded
  ends and a 2px gap, compact numbers on the value axis, the shared year left out of the dates, horizontal bars
  when the labels don't fit. An HTML tooltip with the change against the reference. The series as chips with
  their total, which hide the series on a click. A filter with 2 to 4 options as a segmented control in the
  header, a chart/table switch, an empty state when every value is zero, the doughnut with its total in the
  middle and the slices as a list, the arrow keys through the points with the values read out.
- `charts(palette: false)`, `charts(animate: false)`, `charts(table: false)` and `charts(false)`;
  `charts(extras: true)` puts a sentence under every chart and marks its peak.
- Widget options under `plugins.grafite` in `getOptions()`: `headline`, `unit`, `compare`, `better`, `total`,
  `mark`, `lines`, `emphasis`, `values`, `scale`, `as`, `progress`, `prefix`, `suffix`, `insight`, and the
  panel options for one widget.
- The widget cards in a row share their height, and what sits at the bottom of each card lines up.

#### Global search

- Global search as on the design: 240px, small glass, Cmd+K / Ctrl+K shortcut shown in the field
  (`searchShortcut(false)` turns it off; a panel with its own key bindings keeps them).
- Search suggestions as a command list: a card with the hairline and a soft shadow, small grey group titles,
  rows without rules between them and a rounded fill on hover, the details on one line, the Enter key on the row
  picked with the keyboard, and a centred empty state. They stay short and never scroll: the first 3 groups,
  3 results each.
- `centeredSearch()`: the global search in the middle of the topbar, half the window wide up to 560px, with the
  suggestions as wide as the field, from 768px up and only in a topbar without navigation (off by default).
- `searchResultsPage()`: Enter in the global search opens a results page (`/search?q=...`) with every result
  grouped by resource, a tab per resource, a "See all in ..." link to each resource list with the search applied,
  and an empty state. The suggestions end with a link to the page ("See all 18 results"), pinned to the bottom of
  the list with the Enter key, and mark the words of the search, as the page does. "All" pages the groups 3 at a
  time, each with its first 5 results (6 cards) and a "Show 45 more" that opens its tab; a tab pages its results
  10 at a time (12 cards). The tab bar keeps four tabs, "All" included, and the other groups go under "More".
  With Launchpad 1.18 or later, Launchpad cards show as their real tiles, first and named "Applications".
  Off by default.

#### Small screens

- Below 768px the topbar keeps one row down to 320px: the global search gives up the room the menu, the user
  menu and a scrollbar need, and drops the shortcut key; the separator of `brandDivider()` hides once the top
  navigation folds into its menu. Toggle buttons stack into one list, a choice per line, full width.
- Below 640px the tabs go on to a second row, the table search shrinks beside its buttons (320px at most), and
  the rich editor tools wrap one by one.

#### Launchpad

- The `--lp-*` variables of `anselmocossa/filament-launchpad` follow the theme (card surface, hairline, dark
  icons, primary badge). With `subNavigation()` the spaces sit in a bar at the top of the page panel, on the
  panel colour with a hairline under it, sticky under the topbar. The spaces menu is the "collapse" button of
  the design: a 40px square with the three-line icon whose last line is short (through the
  `launchpad::spaces-menu` alias), in the bar and in the topbar (`compactMenu()`).
- The bottom navigation of phones (`bottomNavigation()`) takes the panel, border and muted colours; with
  `floating: true` the bar keeps the panel's side margin and corners, with a line all round.
- The KPI sparklines (Launchpad 1.21) in the first chart colour over the chart grid line; `charts(palette: false)`
  leaves each tile its own colour.

#### Translations

- English, `pt` and `pt_PT`.
