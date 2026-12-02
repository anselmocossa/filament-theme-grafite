@php
    /** @var \Filament\Grafite\Models\Theme $record */
    $record = $getRecord();
    $names = \Filament\Grafite\Themes\ThemeLibrary::panelsUsing($record, is_callable($panels) ? $panels() : $panels);
@endphp
@if ($names === [])
    <span class="g-muted-text">{{ __('filament-theme-grafite::themes.list.no_panels') }}</span>
@else
    <span class="g-chips">
        @foreach ($names as $name)
            <span class="g-chip">{{ $name }}</span>
        @endforeach
    </span>
@endif
