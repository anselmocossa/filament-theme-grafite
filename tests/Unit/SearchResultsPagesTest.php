<?php

use Filament\Grafite\Pages\SearchResults;

function searchGroup(string $key, int $count, bool $tiles = false): array
{
    $items = array_map(fn (int $index): array => ['title' => "{$key} {$index}"], range(1, $count));

    return [
        'key' => $key,
        'label' => ucfirst($key),
        'icon' => null,
        'count' => $count,
        'limit' => 50,
        'seeAllUrl' => null,
        'rows' => $tiles ? [] : $items,
        'tiles' => $tiles ? $items : null,
    ];
}

function searchPage(int $page = 1): SearchResults
{
    $component = new class extends SearchResults
    {
        public function callPreview(array $group): array
        {
            return $this->preview($group);
        }

        public function callPaginate(array $group): array
        {
            return $this->paginate($group);
        }

        public function callPaginateGroups(array $groups): array
        {
            return $this->paginateGroups($groups);
        }

        public function callTabs(array $groups, ?string $active): array
        {
            return $this->tabs($groups, $active);
        }

        public function callRows(array $results, string $query): array
        {
            return $this->rows($results, $query);
        }
    };

    $component->paginators['page'] = $page;

    return $component;
}

it('shows the first five rows of a group under all, and how many more it holds', function (): void {
    $group = searchPage()->callPreview(searchGroup('posts', 23));

    expect($group['rows'])->toHaveCount(5)
        ->and($group['rows'][0]['title'])->toBe('posts 1')
        ->and($group['more'])->toBe(18);
});

it('shows six cards of a group under all', function (): void {
    $group = searchPage()->callPreview(searchGroup('applications', 8, tiles: true));

    expect($group['tiles'])->toHaveCount(6)
        ->and($group['more'])->toBe(2);
});

it('asks for nothing more when a group fits under all', function (): void {
    expect(searchPage()->callPreview(searchGroup('posts', 3))['more'])->toBe(0);
});

it('pages a group in its own tab, ten rows at a time', function (): void {
    [$group, $paginator] = searchPage(3)->callPaginate(searchGroup('posts', 23));

    expect($group['rows'])->toHaveCount(3)
        ->and($group['rows'][0]['title'])->toBe('posts 21')
        ->and($paginator->total())->toBe(23)
        ->and($paginator->lastPage())->toBe(3)
        ->and($paginator->getPageName())->toBe('page');
});

it('pages cards twelve at a time', function (): void {
    [$group, $paginator] = searchPage()->callPaginate(searchGroup('applications', 30, tiles: true));

    expect($group['tiles'])->toHaveCount(12)
        ->and($paginator->lastPage())->toBe(3);
});

it('falls back to the last page when the page asked for is past it', function (): void {
    [$group, $paginator] = searchPage(9)->callPaginate(searchGroup('posts', 23));

    expect($paginator->currentPage())->toBe(3)
        ->and($group['rows'])->toHaveCount(3);
});

it('keeps four tabs at most, all included, and the rest under more', function (): void {
    $groups = array_map(fn (string $key): array => searchGroup($key, 2), ['a', 'b', 'c', 'd', 'e', 'f']);

    [$tabs, $more] = searchPage()->callTabs($groups, null);

    expect(array_column($tabs, 'key'))->toBe(['a', 'b', 'c'])
        ->and(array_column($more, 'key'))->toBe(['d', 'e', 'f']);
});

it('gives the open group a tab when it sits under more', function (): void {
    $groups = array_map(fn (string $key): array => searchGroup($key, 2), ['a', 'b', 'c', 'd', 'e', 'f']);

    [$tabs, $more] = searchPage()->callTabs($groups, 'e');

    expect(array_column($tabs, 'key'))->toBe(['a', 'b', 'e'])
        ->and(array_column($more, 'key'))->toBe(['c', 'd', 'f']);
});

it('needs no more menu when the groups fit in the tabs', function (): void {
    $groups = array_map(fn (string $key): array => searchGroup($key, 2), ['a', 'b', 'c']);

    [$tabs, $more] = searchPage()->callTabs($groups, null);

    expect($tabs)->toHaveCount(3)->and($more)->toBe([]);
});

it('pages the groups under all, three at a time, each with its first results', function (): void {
    $groups = array_map(fn (string $key): array => searchGroup($key, 9), range('a', 'm'));

    [$page, $paginator] = searchPage(2)->callPaginateGroups($groups);

    expect(array_column($page, 'key'))->toBe(['d', 'e', 'f'])
        ->and($page[0]['rows'])->toHaveCount(5)
        ->and($page[0]['more'])->toBe(4)
        ->and($paginator->lastPage())->toBe(5);
});

it('lists a result with empty details without failing, leaving them out', function (): void {
    $rows = searchPage()->callRows([
        new Filament\GlobalSearch\GlobalSearchResult(
            title: 'Anselmo Cossa',
            url: '/admin/colaboradors/1',
            details: ['Cargo' => null, 'Unidade' => '', 'Numero' => 168],
        ),
    ], 'cossa');

    expect($rows[0]['title']->toHtml())->toBe('Anselmo <mark class="g-hit">Cossa</mark>')
        ->and(array_column($rows[0]['details'], 'label'))->toBe(['Numero'])
        ->and($rows[0]['details'][0]['value']->toHtml())->toBe('168');
});
