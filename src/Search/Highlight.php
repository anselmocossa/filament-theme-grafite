<?php

namespace Filament\Grafite\Search;

use Filament\GlobalSearch\GlobalSearchResult;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Stringable;

/**
 * Marks the words of the search inside a result: <mark class="g-hit">. The text
 * is escaped, so a title can never inject markup. Each word of the search is
 * marked on its own, as Filament searches each word on its own.
 */
class Highlight
{
    public static function text(string $text, string $query): HtmlString
    {
        $words = static::words($query);

        if ($words === [] || $text === '') {
            return new HtmlString(e($text));
        }

        $pattern = '/('.implode('|', array_map(fn (string $word): string => preg_quote($word, '/'), $words)).')/iu';
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return new HtmlString(e($text));
        }

        $html = '';

        foreach ($parts as $index => $part) {
            if ($part === '') {
                continue;
            }

            $html .= $index % 2 === 1 ? '<mark class="g-hit">'.e($part).'</mark>' : e($part);
        }

        return new HtmlString($html);
    }

    /**
     * A title the resource built as HTML is left as it is: marking inside
     * someone else's markup could break it. A detail may come empty or as a
     * number from the resource (getGlobalSearchResultDetails() is not typed):
     * empty gives nothing, a number is marked as text.
     */
    public static function value(mixed $value, string $query): Htmlable
    {
        if ($value instanceof Htmlable) {
            return $value;
        }

        if ($value === null || ! (is_scalar($value) || $value instanceof Stringable)) {
            return new HtmlString('');
        }

        return static::text((string) $value, $query);
    }

    /**
     * The same result with the search marked in its title and its details.
     */
    public static function result(GlobalSearchResult $result, string $query): GlobalSearchResult
    {
        return new GlobalSearchResult(
            title: static::value($result->title, $query),
            url: $result->url,
            details: array_map(fn (mixed $value): mixed => is_string($value) ? static::text($value, $query) : $value, $result->details),
            actions: $result->actions,
        );
    }

    /**
     * The words of the search, longest first so "encomenda" does not split "encomendas".
     *
     * @return array<int, string>
     */
    public static function words(string $query): array
    {
        $words = preg_split('/\s+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_values(array_unique(array_map(fn (string $word): string => trim($word, '"\''), $words)));
        $words = array_values(array_filter($words, fn (string $word): bool => $word !== ''));

        usort($words, fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return $words;
    }
}
