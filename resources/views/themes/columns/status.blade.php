@php
    /** @var \Filament\Grafite\Models\Theme $record */
    $record = $getRecord();
@endphp
<div class="g-status">
    @if ($record->isPublished())
        <span class="g-pill g-pill-ok"><i></i>{{ __('filament-theme-grafite::themes.list.status.published') }}</span>
        @if ($record->hasDraft())
            <small>{{ __('filament-theme-grafite::themes.list.status.pending') }}</small>
        @endif
    @else
        <span class="g-pill g-pill-warn"><i></i>{{ __('filament-theme-grafite::themes.list.status.draft') }}</span>
    @endif
</div>
