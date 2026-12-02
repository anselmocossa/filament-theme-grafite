@php
    /** @var \Filament\Grafite\Models\Theme $record */
    $record = $getRecord();
    $version = \Composer\InstalledVersions::isInstalled('anselmocossa/filament-theme-grafite')
        ? \Composer\InstalledVersions::getPrettyVersion('anselmocossa/filament-theme-grafite')
        : null;
@endphp
<div class="g-updated">
    @if ($record->built_in)
        {{ __('filament-theme-grafite::themes.list.built_in_updated') }}
        @if (filled($version) && preg_match('/^v?\d+\.\d+/', $version))
            <small>{{ __('filament-theme-grafite::themes.list.version', ['version' => ltrim($version, 'v')]) }}</small>
        @endif
    @else
        {{ $record->updated_at?->translatedFormat('d/m/Y') }}
        @if (filled($record->updated_by))
            <small>{{ $record->updated_by }}</small>
        @endif
    @endif
</div>
