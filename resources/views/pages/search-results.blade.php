<x-filament-panels::page>
    {{-- The words of the search stay in the topbar field, as typed. --}}
    <div
        class="g-search"
        x-data
        x-init="
            const field = document.querySelector('.fi-global-search-field input')
            if (field && field.value === '') field.value = @js($query)
        "
    >
        @if ($tileStyles)
            {{ $tileStyles }}
        @endif

        @if ($groups === [])
            <section class="g-search-empty">
                <span class="g-search-empty-icon">
                    {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass) }}
                </span>

                @if ($query === '')
                    <p class="g-search-empty-text">{{ __('filament-theme-grafite::search.page.blank') }}</p>
                @else
                    <h2 class="g-search-empty-heading">{{ __('filament-theme-grafite::search.page.empty_heading', ['query' => $query]) }}</h2>
                    <p class="g-search-empty-text">{{ __('filament-theme-grafite::search.page.empty_hint') }}</p>

                    <x-filament::button
                        color="gray"
                        class="g-search-empty-action"
                        x-on:click="
                            const field = document.querySelector('.fi-global-search-field input')
                            if (field) { field.value = ''; field.dispatchEvent(new Event('input')); field.focus() }
                        "
                    >
                        {{ __('filament-theme-grafite::search.page.clear') }}
                    </x-filament::button>
                @endif
            </section>
        @else
            <nav class="g-search-tabs" aria-label="{{ __('filament-theme-grafite::search.page.tabs_label') }}">
                <button
                    type="button"
                    wire:click="selectGroup(null)"
                    aria-pressed="{{ $activeGroup === null ? 'true' : 'false' }}"
                    @class(['g-search-tab', 'g-is-active' => $activeGroup === null])
                >
                    <span>{{ __('filament-theme-grafite::search.page.all') }}</span>
                    <span class="g-search-tab-count">{{ number_format($total) }}</span>
                </button>

                @foreach ($tabs as $group)
                    <button
                        type="button"
                        wire:click="selectGroup(@js($group['key']))"
                        aria-pressed="{{ $activeGroup === $group['key'] ? 'true' : 'false' }}"
                        @class(['g-search-tab', 'g-is-active' => $activeGroup === $group['key']])
                    >
                        <span>{{ $group['label'] }}</span>
                        <span class="g-search-tab-count">{{ number_format($group['count']) }}</span>
                    </button>
                @endforeach

                @if ($moreTabs !== [])
                    <x-filament::dropdown placement="bottom-start" wire:key="g-search-more-{{ $activeGroup ?? 'all' }}">
                        <x-slot name="trigger">
                            <button type="button" class="g-search-tab g-search-tab-more">
                                <span>{{ __('filament-theme-grafite::search.page.more') }}</span>
                                <span class="g-search-tab-count">{{ number_format(array_sum(array_column($moreTabs, 'count'))) }}</span>
                                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronDown, attributes: (new \Illuminate\View\ComponentAttributeBag)->class(['g-search-tab-chevron'])) }}
                            </button>
                        </x-slot>

                        <x-filament::dropdown.list>
                            @foreach ($moreTabs as $group)
                                <x-filament::dropdown.list.item
                                    :badge="number_format($group['count'])"
                                    badge-color="gray"
                                    :icon="$group['icon']"
                                    wire:click="selectGroup({{ \Illuminate\Support\Js::from($group['key']) }})"
                                    x-on:click="close()"
                                >
                                    {{ $group['label'] }}
                                </x-filament::dropdown.list.item>
                            @endforeach
                        </x-filament::dropdown.list>
                    </x-filament::dropdown>
                @endif
            </nav>

            @foreach ($visibleGroups as $group)
                <section class="g-search-group" aria-labelledby="g-search-group-{{ $group['key'] }}" wire:key="g-search-group-{{ $group['key'] }}">
                    <div class="g-search-group-header">
                        @if ($group['icon'])
                            {{ \Filament\Support\generate_icon_html($group['icon'], attributes: (new \Illuminate\View\ComponentAttributeBag)->class(['g-search-group-icon'])) }}
                        @endif

                        <h2 id="g-search-group-{{ $group['key'] }}" class="g-search-group-heading">{{ $group['label'] }}</h2>
                        <span class="g-search-group-count">{{ number_format($group['count']) }}</span>

                        @if ($group['seeAllUrl'])
                            <a href="{{ $group['seeAllUrl'] }}" class="g-search-see-all">
                                {{ __('filament-theme-grafite::search.page.see_all', ['resource' => $group['label']]) }}
                                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedArrowRight) }}
                            </a>
                        @endif
                    </div>

                    @if ($group['tiles'] !== null)
                        <div class="g-search-tiles">
                            @foreach ($group['tiles'] as $tile)
                                <div class="g-search-tile">
                                    {{ $tile['html'] }}

                                    @if (filled($tile['places']))
                                        <span class="g-search-tile-places">{{ $tile['places'] }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <ul class="g-search-rows">
                            @foreach ($group['rows'] as $row)
                                <li>
                                    <a {{ \Filament\Support\generate_href_html($row['url']) }} class="g-search-row">
                                        <span class="g-search-row-text">
                                            <span class="g-search-row-title">{{ $row['title'] }}</span>

                                            @if ($row['details'] !== [])
                                                <span class="g-search-row-details">
                                                    @foreach ($row['details'] as $detail)
                                                        <span class="g-search-row-detail">
                                                            @if (filled($detail['label']))
                                                                <span>{{ $detail['label'] }}</span>
                                                            @endif
                                                            <span class="g-search-row-value">{{ $detail['value'] }}</span>
                                                        </span>
                                                    @endforeach
                                                </span>
                                            @endif
                                        </span>

                                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedChevronRight, attributes: (new \Illuminate\View\ComponentAttributeBag)->class(['g-search-row-chevron'])) }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($group['more'] > 0)
                        <button
                            type="button"
                            class="g-search-more"
                            wire:click="selectGroup(@js($group['key']))"
                            x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                        >
                            {{ __('filament-theme-grafite::search.page.show_more', ['count' => number_format($group['more'])]) }}
                            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedArrowRight) }}
                        </button>
                    @endif
                </section>
            @endforeach

            {{-- A new page starts at the top, where its first group is. --}}
            @if ($paginator?->hasPages())
                <div x-on:click="if ($event.target.closest('button')) window.scrollTo({ top: 0, behavior: 'smooth' })">
                    <x-filament::pagination
                        :paginator="$paginator"
                        :class="\Illuminate\Support\Arr::toCssClasses(['g-search-pagination', 'g-search-pagination-groups' => $activeGroup === null])"
                    />
                </div>
            @endif

            @if ($hasRows)
                <p class="g-search-note">{{ __('filament-theme-grafite::search.page.limit_note', ['limit' => $limit]) }}</p>
            @endif
        @endif
    </div>
</x-filament-panels::page>
