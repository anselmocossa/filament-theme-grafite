# Changelog

All notable changes to `anselmocossa/filament-theme-grafite` are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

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
