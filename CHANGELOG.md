# Changelog

All notable changes to `anselmocossa/filament-theme-grafite` are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [0.2.3] - 2026-12-02

### Added

- The `--lp-bottom-*` colours for the bottom navigation of the Launchpad (`bottomNavigation()`), from the
  Grafite panel, border and muted tokens, in light and dark. With `floating: true` the bar keeps the panel's
  side margin and corners, with a line all round and a light lift off the page.

### Changed

- The top edge of the page panel has the hairline of the sides: the panel starts 1px under the topbar, which
  used to cover that line.
- The top edge of the page panel stays under the topbar when the page scrolls: the rounded corners and the
  hairline keep their place and the content slides in under them. `insetPanel(false)` has no edge and is
  left as it was.

## [0.2.2] - 2026-12-02

### Changed

- Inline toggle buttons that are not grouped look grouped: one box, the choices joined by the hairline, like
  `grouped()` ones. Below 768px both stack into one list, a choice per line, full width.
- The spaces menu of Launchpad 1.19 in the topbar (`compactMenu()`) has the look of the one in the bar: a 40px
  button with the 20px grey icon.

### Fixed

- Small screens: nothing runs past the edge any more. Below 768px the global search gives up the room the menu,
  the user menu and a scrollbar need, and drops the shortcut key, so the topbar keeps one row down to 320px; the
  separator of `brandDivider()` hides once the top navigation folds into its menu. Below 640px the tabs go on to a
  second row, the table search shrinks beside its buttons (320px stays the most), and the rich editor tools wrap
  one by one.

## [0.2.1] - 2026-12-01

### Changed

- The search suggestions stay short and never scroll: the first 3 groups, 3 results each. "See all 269 results"
  still counts them all, and the results page shows them all. The list may grow up to 540px to fit them.

## [0.2.0] - 2026-12-01

### Added

- `searchResultsPage()`: Enter in the global search opens a results page (`/search?q=...`) with every result
  grouped by resource, a tab per resource, a "See all in ..." link to each resource list with the search applied,
  and an empty state. The suggestions end with a link to the page ("See all 18 results"), pinned to the bottom of
  the list with the Enter key, and mark the words of the search, as the page does. With Launchpad 1.18 or later,
  Launchpad cards show as their real tiles, first and named "Applications". Off by default.
- The results page never scrolls without end: "All" pages the groups 3 at a time, each with its first 5 results
  (6 cards) and a "Show 45 more" that opens its tab; a tab pages its results 10 at a time (12 cards) with the panel's pagination.
  The tab bar keeps four tabs, "All" included, and the other groups go under "More".
- Translations: English, `pt` and `pt_PT`.

## [0.1.0] - 2026-12-01

### Added

- `GrafitePlugin`: zinc neutrals, charcoal primary (`primaryColor()` takes any brand colour), Geist font
  (`font(false)` keeps the panel's own).
- Plain stylesheet, no build step: grey frame with the page in an inset panel (sidebar and top navigation),
  56px topbar on the frame, white pill for the active item, hairline cards and tables, segmented tabs,
  status badges as neutral pills with a coloured dot, outlined destructive action in the page header.
- Fields with a hairline and a light shadow; on focus a darker hairline and a 3px halo (red when invalid).
  Controls and buttons are 40px with 16px icons; disabled fields on the subtle grey; 13px hints and errors.
- Tables as on the design: 42px header row, toolbar icon buttons as bordered squares, quiet row actions,
  selected rows without the side bar, loose page buttons with the current page lifted, Geist Mono for
  `fontFamily('mono')` columns.
- Status badges and toggle buttons show a coloured dot instead of the icon; the chosen toggle takes the
  primary colour and grouped toggles are joined by a hairline.
- Tabs on the left with plain counts; rich editor with a quiet toolbar; table repeater as flat rows;
  form actions on the right (Cancel, then Save) over a hairline; destructive actions outlined outside modals.
- Stats as on the design: label, figure with a small unit (`<small>` in the value), then the change as a soft
  pill (`<strong>` in the description, in the description colour) followed by what it is compared with.
  With `chart()` the line runs along the bottom edge in the chart colour over a faint fill.
- Top navigation as on the design: 34px items 2px apart with an 18px icon, a small chevron on groups, the
  current item on the panel colour with a hairline ring.
- Global search as on the design: 240px, small glass, Cmd+K / Ctrl+K shortcut shown in the field
  (`searchShortcut(false)` turns it off; a panel with its own key bindings keeps them).
- `roundedPanel(false)`: the page panel with straight corners instead of rounded ones.
- `insetPanel(false)`: the page panel fills the window under the topbar, without the grey margin at the sides
  and the bottom and without the line around it, and the page 16px from the edge, in line with the topbar.
- `brandDivider()`: the separator of the design between the logo and the top navigation, 20px tall
  (off by default).
- Search suggestions as a command list: a card with the hairline and a soft shadow, small grey group titles
  that stay on top while scrolling, rows without rules between them and a rounded fill on hover, the details
  on one line, the Enter key on the row picked with the keyboard, and a centred empty state.
- `centeredSearch()`: the global search in the middle of the topbar, half the window wide up to 560px, with the
  suggestions as wide as the field, from 768px up and only in a topbar without navigation (off by default).
- Dark mode with its own values, not an inversion: near-white primary when the primary is neutral.
- Launchpad support: the `--lp-*` variables of `anselmocossa/filament-launchpad` follow the theme
  (card surface, hairline, dark icons, primary badge). With `subNavigation()` the spaces sit in a bar at the top
  of the page panel, on the panel colour with a hairline under it, in line with the page and sticky under the
  topbar. The spaces menu is the "collapse" button of the design: a 40px square with the three-line icon whose
  last line is short (through the `launchpad::spaces-menu` icon alias of filament-launchpad 1.17.0).
