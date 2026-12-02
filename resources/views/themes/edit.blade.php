{{--
    The theme editor. The form and the preview are drawn by the editor's script
    (resources/js/grafite-theme-editor.js) inside this wire:ignore region, so
    Livewire leaves them alone; the script calls the page only to upload and save.
--}}
<x-filament-panels::page>
    @if ($this->record?->exists)
    <div
        wire:ignore
        class="g-ed"
        x-load
        x-load-src="{{ $this->editorScript() }}"
        x-data="grafiteThemeEditor(@js($this->editorConfig()))"
    >
        <div class="g-ed-loading" aria-busy="true">{{ $this->record->name }}</div>
    </div>
    @endif
</x-filament-panels::page>
