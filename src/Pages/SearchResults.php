<?php

namespace Filament\Grafite\Pages;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\Providers\DefaultGlobalSearchProvider;
use Filament\Grafite\Search\GrafiteGlobalSearchProvider;
use Filament\Grafite\Search\Highlight;
use Filament\Launchpad\Filament\Resources\CardResource;
use Filament\Launchpad\LaunchpadPlugin;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Throwable;

/**
 * Where Enter in the global search leads (GrafitePlugin::searchResultsPage()):
 * every result of the search, grouped by resource, with a tab per resource.
 * The groups and their order are the panel's global search, so a resource is
 * here only when it is searchable and has results. Launchpad cards show as
 * their tiles when anselmocossa/filament-launchpad is installed.
 *
 * Nothing scrolls without end: "All" pages its groups, three at a time, each
 * with its first results and a "Show 45 more" that opens its tab, and a tab
 * pages its results. The tab bar keeps four tabs at most; the other groups
 * wait under "More".
 */
class SearchResults extends Page
{
    use WithPagination;

    /** Groups on each page of "All". */
    protected static int $groupsPerPage = 3;

    /** Rows and tiles each group shows under "All". */
    protected static int $previewRows = 5;

    protected static int $previewTiles = 6;

    /** Rows and tiles on each page of a group's tab. */
    protected static int $pageRows = 10;

    protected static int $pageTiles = 12;

    /** Tabs in the bar, "All" included; the other groups go under "More". */
    protected static int $visibleTabs = 4;

    protected static ?string $slug = 'search';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament-theme-grafite::pages.search-results';

    #[Url(as: 'q')]
    public string $q = '';

    #[Url(as: 'group')]
    public ?string $group = null;

    public function getTitle(): string|Htmlable
    {
        return __('filament-theme-grafite::search.page.title');
    }

    public function getHeading(): string|Htmlable
    {
        return blank($this->query())
            ? __('filament-theme-grafite::search.page.title')
            : __('filament-theme-grafite::search.page.heading', ['query' => $this->query()]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        if (blank($this->query())) {
            return null;
        }

        $groups = $this->groups;

        if ($groups === []) {
            return __('filament-theme-grafite::search.page.none');
        }

        $total = array_sum(array_column($groups, 'count'));

        return __('filament-theme-grafite::search.page.summary', [
            'results' => trans_choice('filament-theme-grafite::search.page.results', $total, ['count' => number_format($total)]),
            'resources' => trans_choice('filament-theme-grafite::search.page.resources', count($groups), ['count' => count($groups)]),
        ]);
    }

    public function selectGroup(?string $group = null): void
    {
        $this->group = $group;
        $this->resetPage();
    }

    public function query(): string
    {
        return trim($this->q);
    }

    public function activeGroup(): ?string
    {
        return in_array($this->group, array_column($this->groups, 'key'), true) ? $this->group : null;
    }

    /**
     * @return array<int, array{key: string, label: string, icon: string|BackedEnum|Htmlable|null, count: int, limit: int, seeAllUrl: ?string, rows: array<int, array{title: Htmlable, url: string, details: array<int, array{label: ?string, value: Htmlable}>}>, tiles: array<int, array{html: Htmlable, places: string}>|null}>
     */
    #[Computed]
    public function groups(): array
    {
        $query = $this->query();

        if ($query === '') {
            return [];
        }

        $provider = GrafiteGlobalSearchProvider::inner();

        $groups = $provider instanceof DefaultGlobalSearchProvider
            ? $this->groupsByResource($query)
            : $this->groupsByCategory($query, $provider->getResults($query)?->getCategories()->all() ?? []);

        $keys = [];

        foreach ($groups as $index => $group) {
            $key = $group['key'];
            $suffix = 2;

            while (in_array($key, $keys, true)) {
                $key = $group['key'].'-'.$suffix++;
            }

            $keys[] = $groups[$index]['key'] = $key;
        }

        return $groups;
    }

    /**
     * The groups when the panel searches with Filament's default provider: one per
     * resource, in the same order, so each knows its icon and its list page.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function groupsByResource(string $query): array
    {
        $resources = Filament::getResources();

        usort(
            $resources,
            fn (string $a, string $b): int => ($a::getGlobalSearchSort() ?? 0) <=> ($b::getGlobalSearchSort() ?? 0),
        );

        $groups = [];

        foreach ($resources as $resource) {
            if (! $resource::canGloballySearch()) {
                continue;
            }

            $label = $resource === CardResource::class && method_exists($resource, 'getGlobalSearchGroupLabel')
                ? $resource::getGlobalSearchGroupLabel()
                : Str::ucfirst($resource::getPluralModelLabel());
            $tiles = $this->cardTiles($resource, $query);

            if ($tiles !== null) {
                if ($tiles === []) {
                    continue;
                }

                $groups[] = [
                    'key' => Str::slug($label) ?: 'cards',
                    'label' => $label,
                    'icon' => $resource::getNavigationIcon() ?? 'heroicon-o-squares-2x2',
                    'count' => count($tiles),
                    'limit' => $resource::getGlobalSearchResultsLimit(),
                    'seeAllUrl' => null,
                    'rows' => [],
                    'tiles' => $tiles,
                ];

                continue;
            }

            $results = $resource::getGlobalSearchResults($query);

            if (! $results->count()) {
                continue;
            }

            $groups[] = [
                'key' => Str::slug($label) ?: Str::slug(class_basename($resource)),
                'label' => $label,
                'icon' => $resource::getNavigationIcon(),
                'count' => $results->count(),
                'limit' => $resource::getGlobalSearchResultsLimit(),
                'seeAllUrl' => $this->seeAllUrl($resource, $query),
                'rows' => $this->rows($results->all(), $query),
                'tiles' => null,
            ];
        }

        return $groups;
    }

    /**
     * The groups when the panel has its own search provider: its categories as
     * they come, without an icon or a list page Grafite cannot know.
     *
     * @param  array<string, mixed>  $categories
     * @return array<int, array<string, mixed>>
     */
    protected function groupsByCategory(string $query, array $categories): array
    {
        $groups = [];

        foreach ($categories as $label => $results) {
            $results = collect($results)->all();

            if ($results === []) {
                continue;
            }

            $label = GrafiteGlobalSearchProvider::categoryLabel((string) $label);

            $groups[] = [
                'key' => Str::slug($label) ?: 'group',
                'label' => $label,
                'icon' => null,
                'count' => count($results),
                'limit' => count($results),
                'seeAllUrl' => null,
                'rows' => $this->rows($results, $query),
                'tiles' => null,
            ];
        }

        return $groups;
    }

    /**
     * @param  array<int, GlobalSearchResult>  $results
     * @return array<int, array{title: Htmlable, url: string, details: array<int, array{label: ?string, value: Htmlable}>}>
     */
    protected function rows(array $results, string $query): array
    {
        return array_values(array_map(function (GlobalSearchResult $result) use ($query): array {
            $isAssoc = Arr::isAssoc($result->details);
            $details = [];

            foreach ($result->details as $label => $value) {
                // An empty detail would show as a label with nothing after it.
                if ($value === null || $value === '') {
                    continue;
                }

                $details[] = [
                    'label' => $isAssoc ? (string) $label : null,
                    'value' => Highlight::value($value, $query),
                ];
            }

            return [
                'title' => Highlight::value($result->title, $query),
                'url' => $result->url,
                'details' => $details,
            ];
        }, $results));
    }

    /**
     * Launchpad cards as their tiles: null when the resource is not the
     * Launchpad's cards, or when the Launchpad cannot draw them (not on this
     * panel, or a version before 1.18).
     *
     * @param  class-string<resource>  $resource
     * @return array<int, array{html: Htmlable, places: string}>|null
     */
    protected function cardTiles(string $resource, string $query): ?array
    {
        if ($resource !== CardResource::class
            || ! class_exists(LaunchpadPlugin::class)
            || ! method_exists($resource, 'getGlobalSearchCards')
            || ! Filament::getCurrentOrDefaultPanel()->hasPlugin('launchpad')) {
            return null;
        }

        $launchpad = Filament::getCurrentOrDefaultPanel()->getPlugin('launchpad');

        if (! $launchpad instanceof LaunchpadPlugin || ! method_exists($launchpad, 'renderCardTile')) {
            return null;
        }

        $tiles = [];

        foreach ($resource::getGlobalSearchCards($query) as $card) {
            $html = $launchpad->renderCardTile($card, $resource::getGlobalSearchResultUrl($card));

            if ($html === null) {
                continue;
            }

            $tiles[] = [
                'html' => $html,
                'places' => implode(' · ', $resource::getCardPlaces($card)),
            ];
        }

        return $tiles;
    }

    public function tileStyles(): ?Htmlable
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        if (! class_exists(LaunchpadPlugin::class) || ! $panel->hasPlugin('launchpad')) {
            return null;
        }

        $launchpad = $panel->getPlugin('launchpad');

        return method_exists($launchpad, 'renderTileStyles') ? $launchpad->renderTileStyles() : null;
    }

    /**
     * The resource's list with the same words in its table search.
     *
     * @param  class-string<resource>  $resource
     */
    protected function seeAllUrl(string $resource, string $query): ?string
    {
        try {
            if (! $resource::hasPage('index') || ! $resource::canAccess()) {
                return null;
            }

            return $resource::getUrl('index', ['search' => $query]);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * A group under "All": its first results, and how many more its tab holds.
     *
     * @param  array<string, mixed>  $group
     * @return array<string, mixed>
     */
    protected function preview(array $group): array
    {
        $field = $group['tiles'] !== null ? 'tiles' : 'rows';
        $size = $field === 'tiles' ? static::$previewTiles : static::$previewRows;

        $group['more'] = max(0, count($group[$field]) - $size);
        $group[$field] = array_slice($group[$field], 0, $size);

        return $group;
    }

    /**
     * A group in its own tab: the results of the current page, and the
     * paginator that leads to the others.
     *
     * @param  array<string, mixed>  $group
     * @return array{0: array<string, mixed>, 1: LengthAwarePaginator<int, mixed>}
     */
    protected function paginate(array $group): array
    {
        $field = $group['tiles'] !== null ? 'tiles' : 'rows';
        $paginator = $this->pageOf($group[$field], $field === 'tiles' ? static::$pageTiles : static::$pageRows);

        $group[$field] = $paginator->items();
        $group['more'] = 0;

        return [$group, $paginator];
    }

    /**
     * The groups of the current page of "All", each with its first results.
     *
     * @param  array<int, array<string, mixed>>  $groups
     * @return array{0: array<int, array<string, mixed>>, 1: LengthAwarePaginator<int, mixed>}
     */
    protected function paginateGroups(array $groups): array
    {
        $paginator = $this->pageOf($groups, static::$groupsPerPage);

        return [array_map(fn (array $group): array => $this->preview($group), $paginator->items()), $paginator];
    }

    /**
     * One page of a list. A page past the last one shows the last one.
     *
     * @param  array<int, mixed>  $items
     * @return LengthAwarePaginator<int, mixed>
     */
    protected function pageOf(array $items, int $perPage): LengthAwarePaginator
    {
        $lastPage = max(1, (int) ceil(count($items) / $perPage));
        $page = min(max(1, (int) $this->getPage()), $lastPage);

        return new LengthAwarePaginator(
            array_slice($items, ($page - 1) * $perPage, $perPage),
            count($items),
            $perPage,
            $page,
            ['pageName' => 'page'],
        );
    }

    /**
     * The tabs in the bar and the groups under "More". The open group always
     * has its tab: when it sits under "More", it takes the last place.
     *
     * @param  array<int, array<string, mixed>>  $groups
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    protected function tabs(array $groups, ?string $active): array
    {
        $tabs = array_slice($groups, 0, max(1, static::$visibleTabs - 1));

        if ($active !== null && ! in_array($active, array_column($tabs, 'key'), true)) {
            array_pop($tabs);
            $tabs[] = collect($groups)->firstWhere('key', $active);
        }

        $keys = array_column($tabs, 'key');

        return [$tabs, array_values(array_filter($groups, fn (array $group): bool => ! in_array($group['key'], $keys, true)))];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $groups = $this->groups;
        $active = $this->activeGroup();
        $paginator = null;

        if ($active === null) {
            [$visibleGroups, $paginator] = $this->paginateGroups($groups);
        } else {
            [$group, $paginator] = $this->paginate(collect($groups)->firstWhere('key', $active));
            $visibleGroups = [$group];
        }

        [$tabs, $moreTabs] = $this->tabs($groups, $active);

        return [
            'query' => $this->query(),
            'groups' => $groups,
            'tabs' => $tabs,
            'moreTabs' => $moreTabs,
            'activeGroup' => $active,
            'visibleGroups' => $visibleGroups,
            'paginator' => $paginator,
            'total' => array_sum(array_column($groups, 'count')),
            'limit' => $groups === [] ? 0 : max(array_column($groups, 'limit')),
            'hasRows' => in_array(true, array_map(fn (array $group): bool => $group['tiles'] === null, $groups), true),
            'tileStyles' => in_array(true, array_map(fn (array $group): bool => $group['tiles'] !== null, $groups), true) ? $this->tileStyles() : null,
        ];
    }
}
