<?php

use Filament\GlobalSearch\GlobalSearchResult;
use Filament\Grafite\Search\GrafiteGlobalSearchProvider;

function suggestions(string $group, int $count): array
{
    return array_map(fn (int $index): GlobalSearchResult => new GlobalSearchResult(title: "{$group} {$index}", url: "/{$group}/{$index}"), range(1, $count));
}

it('keeps the first three groups, three results each', function (): void {
    [$categories] = GrafiteGlobalSearchProvider::shorten([
        'Applications' => suggestions('applications', 2),
        'Authors' => suggestions('authors', 4),
        'Posts' => suggestions('posts', 22),
        'Customers' => suggestions('customers', 50),
    ]);

    expect(array_keys($categories))->toBe(['Applications', 'Authors', 'Posts'])
        ->and($categories['Applications'])->toHaveCount(2)
        ->and($categories['Authors'])->toHaveCount(3)
        ->and($categories['Posts'][2]->title)->toBe('posts 3');
});

it('counts every result, the hidden ones included', function (): void {
    [, $total] = GrafiteGlobalSearchProvider::shorten([
        'Applications' => suggestions('applications', 2),
        'Authors' => suggestions('authors', 4),
        'Posts' => suggestions('posts', 22),
        'Customers' => suggestions('customers', 50),
    ]);

    expect($total)->toBe(78);
});

it('skips an empty group instead of spending a place on it', function (): void {
    [$categories] = GrafiteGlobalSearchProvider::shorten([
        'Applications' => [],
        'Authors' => suggestions('authors', 1),
        'Posts' => collect(suggestions('posts', 1)),
        'Customers' => suggestions('customers', 1),
    ]);

    expect(array_keys($categories))->toBe(['Authors', 'Posts', 'Customers']);
});
