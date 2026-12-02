{{-- "Start from" of a new theme: every theme as a thumbnail to pick. --}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        class="g-picks"
        role="radiogroup"
        aria-label="{{ $getLabel() }}"
        x-data="{ state: $wire.$entangle(@js($getStatePath())) }"
    >
        @foreach ((is_callable($themes) ? $themes() : $themes) as $theme)
            <button
                type="button"
                role="radio"
                class="g-pick"
                x-bind:aria-checked="String(state == {{ $theme->getKey() }})"
                x-on:click="state = {{ $theme->getKey() }}"
            >
                @include('filament-theme-grafite::themes.thumb-inline', ['style' => \Filament\Grafite\Themes\ThemeLibrary::thumbStyle($theme), 'size' => 'md'])
                <span>{{ $theme->name }}</span>
            </button>
        @endforeach
    </div>
</x-dynamic-component>
