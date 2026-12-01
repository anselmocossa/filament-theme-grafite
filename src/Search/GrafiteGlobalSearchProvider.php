<?php

namespace Filament\Grafite\Search;

use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Filament\GlobalSearch\Providers\DefaultGlobalSearchProvider;
use Filament\Grafite\GrafitePlugin;
use Filament\Grafite\Pages\SearchResults;
use Filament\Launchpad\Filament\Resources\CardResource;
use Illuminate\Support\HtmlString;

/**
 * Wraps the panel's own search provider when GrafitePlugin::searchResultsPage()
 * is on. The suggestions stay the provider's; Grafite marks the search in them
 * and closes the list with a link to the results page: "See all 18 results".
 * That link is the last group of the list, so it takes the keyboard like any
 * result, and grafite.css pins it to the bottom of the list.
 *
 * The list stays short, so it never scrolls: the first three groups, three
 * results each. The link counts them all, and the page shows them all.
 */
class GrafiteGlobalSearchProvider implements GlobalSearchProvider
{
    /** Groups the suggestions show. */
    protected static int $groups = 3;

    /** Results each group of the suggestions shows. */
    protected static int $resultsPerGroup = 3;

    public function getResults(string $query): ?GlobalSearchResults
    {
        $results = static::inner()->getResults($query);

        if ($results === null || $results->getCategories()->isEmpty()) {
            return $results;
        }

        [$categories, $total] = static::shorten($results->getCategories()->all());

        $marked = GlobalSearchResults::make();

        foreach ($categories as $category => $categoryResults) {
            $marked->category(
                static::categoryLabel((string) $category),
                array_map(fn (GlobalSearchResult $result): GlobalSearchResult => Highlight::result($result, $query), $categoryResults),
            );
        }

        return $marked->category(__('filament-theme-grafite::search.dropdown.group'), [
            new GlobalSearchResult(
                title: static::seeAllLabel($query, $total),
                url: SearchResults::getUrl(['q' => trim($query)]),
            ),
        ]);
    }

    /**
     * The first groups with their first results, and how many results there
     * are in all.
     *
     * @param  array<string, mixed>  $categories
     * @return array{0: array<string, array<int, GlobalSearchResult>>, 1: int}
     */
    public static function shorten(array $categories): array
    {
        $kept = [];
        $total = 0;

        foreach ($categories as $category => $results) {
            $results = collect($results)->values();

            if ($results->isEmpty()) {
                continue;
            }

            $total += $results->count();

            if (count($kept) < static::$groups) {
                $kept[(string) $category] = $results->take(static::$resultsPerGroup)->all();
            }
        }

        return [$kept, $total];
    }

    /**
     * Launchpad cards go by the name the Launchpad gives them in a search
     * ("Applications") instead of the catalog's "Cards".
     */
    public static function categoryLabel(string $category): string
    {
        if (! class_exists(CardResource::class) || ! method_exists(CardResource::class, 'getGlobalSearchGroupLabel')) {
            return $category;
        }

        return $category === CardResource::getPluralModelLabel() ? CardResource::getGlobalSearchGroupLabel() : $category;
    }

    /**
     * The provider the panel had before Grafite wrapped it.
     */
    public static function inner(): GlobalSearchProvider
    {
        $plugin = static::plugin();

        return $plugin?->getInnerSearchProvider() ?? app(DefaultGlobalSearchProvider::class);
    }

    protected static function plugin(): ?GrafitePlugin
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        if (! $panel?->hasPlugin('grafite')) {
            return null;
        }

        $plugin = $panel->getPlugin('grafite');

        return $plugin instanceof GrafitePlugin ? $plugin : null;
    }

    protected static function seeAllLabel(string $query, int $total): HtmlString
    {
        $label = trans_choice('filament-theme-grafite::search.dropdown.see_all', $total, [
            'count' => number_format($total),
            'query' => trim($query),
        ]);

        $icon = '<svg class="g-search-all-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">'
            .'<path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>';

        return new HtmlString(
            '<span class="g-search-all">'.$icon.'<span class="g-search-all-label">'.e($label).'</span>'
            .'<kbd class="g-search-all-key" aria-hidden="true">↵</kbd></span>'
        );
    }
}
