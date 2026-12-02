@php
    /** @var \Filament\Grafite\Models\Theme $record */
    $record = $getRecord();
    $sub = $record->built_in
        ? __('filament-theme-grafite::themes.list.built_in')
        : ($record->in_appearance ? __('filament-theme-grafite::themes.list.in_appearance') : __('filament-theme-grafite::themes.list.out_of_appearance'));
@endphp
<div class="g-tcell">
    @include('filament-theme-grafite::themes.thumb-inline', ['style' => \Filament\Grafite\Themes\ThemeLibrary::thumbStyle($record)])
    <div class="g-tcell-text">
        <b>{{ $record->name }}</b>
        <small>{{ $sub }}</small>
    </div>
</div>
