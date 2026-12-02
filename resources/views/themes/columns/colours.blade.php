@php
    /** @var \Filament\Grafite\Models\Theme $record */
    $record = $getRecord();
    $light = $record->values()['light'];
@endphp
<span class="g-swatches">
    @foreach (['bar', 'page', 'primary', 'secondary'] as $key)
        <i style="--c: {{ $light[$key] }}" title="{{ __('filament-theme-grafite::themes.editor.colours.labels.'.$key) }}: {{ $light[$key] }}"></i>
    @endforeach
</span>
