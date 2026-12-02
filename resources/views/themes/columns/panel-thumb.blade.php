@php
    /** @var \Filament\Grafite\Models\PanelTheme $record */
    $record = $getRecord();
    $theme = $record->theme ?? \Filament\Grafite\Themes\ThemeResolver::make()->builtIn();
@endphp
@include('filament-theme-grafite::themes.thumb-inline', ['style' => \Filament\Grafite\Themes\ThemeLibrary::thumbStyle($theme)])
