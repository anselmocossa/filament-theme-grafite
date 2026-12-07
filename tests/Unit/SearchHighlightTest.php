<?php

use Filament\GlobalSearch\GlobalSearchResult;
use Filament\Grafite\GrafitePlugin;
use Filament\Grafite\Search\Highlight;
use Illuminate\Support\HtmlString;

it('marks the search in a text, whatever the case', function (): void {
    expect(Highlight::text('Ms. Aileen Roberts', 'roberts')->toHtml())
        ->toBe('Ms. Aileen <mark class="g-hit">Roberts</mark>');
});

it('marks every word of the search on its own', function (): void {
    expect(Highlight::text('Katherine Roberts V', 'roberts katherine')->toHtml())
        ->toBe('<mark class="g-hit">Katherine</mark> <mark class="g-hit">Roberts</mark> V');
});

it('marks the longest word first, so a shorter one does not split it', function (): void {
    expect(Highlight::text('Encomendas pagas', 'encomenda encomendas')->toHtml())
        ->toBe('<mark class="g-hit">Encomendas</mark> pagas');
});

it('escapes the text around and inside the marks', function (): void {
    expect(Highlight::text('<b>Roberts</b> & co', 'roberts')->toHtml())
        ->toBe('&lt;b&gt;<mark class="g-hit">Roberts</mark>&lt;/b&gt; &amp; co');
});

it('takes the words of the search literally, not as a pattern', function (): void {
    expect(Highlight::text('Price (USD)', '(usd)')->toHtml())
        ->toBe('Price <mark class="g-hit">(USD)</mark>');
});

it('leaves a text alone when the search is blank', function (): void {
    expect(Highlight::text('Roberts & co', '  ')->toHtml())->toBe('Roberts &amp; co');
});

it('leaves a title the resource built as HTML untouched', function (): void {
    $title = new HtmlString('<em>Roberts</em>');

    expect(Highlight::value($title, 'roberts'))->toBe($title);
});

it('takes a missing or numeric value without failing', function (): void {
    expect(Highlight::value(null, 'cossa')->toHtml())->toBe('')
        ->and(Highlight::value(1234, '23')->toHtml())->toBe('1<mark class="g-hit">23</mark>4');
});

it('marks the title and the details of a result and keeps the rest', function (): void {
    $result = Highlight::result(new GlobalSearchResult(
        title: 'OR593716',
        url: '/shop/orders/1',
        details: ['Customer' => 'Mitchel Roberts'],
    ), 'roberts');

    expect($result->url)->toBe('/shop/orders/1')
        ->and($result->title->toHtml())->toBe('OR593716')
        ->and(array_keys($result->details))->toBe(['Customer'])
        ->and($result->details['Customer']->toHtml())->toBe('Mitchel <mark class="g-hit">Roberts</mark>');
});

it('keeps the plain search unless the results page is asked for', function (): void {
    expect((new GrafitePlugin)->hasSearchResultsPage())->toBeFalse()
        ->and((new GrafitePlugin)->searchResultsPage()->hasSearchResultsPage())->toBeTrue()
        ->and((new GrafitePlugin)->getInnerSearchProvider())->toBeNull();
});
