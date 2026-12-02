{{--
    Appearance: the theme and the mode of the person signed in, in this panel.
    The mode goes into the browser, where Filament's switch reads it, and with
    GrafitePlugin::themes(appearanceMode: true) into the account as well.
    Saving reloads the page, as the colours are written in its head; the
    "saved" note is kept in sessionStorage and shown after the reload.
--}}
<div
    x-data="{
        theme: @js($selected),
        mode: @js($mode) ?? (() => { try { return localStorage.getItem('theme') || 'system' } catch (e) { return 'system' } })(),
        saving: false,
        init() {
            try {
                if (sessionStorage.getItem('grafite-appearance-saved')) {
                    sessionStorage.removeItem('grafite-appearance-saved')
                    setTimeout(() => new window.FilamentNotification().title(@js(__($withMode ? 'filament-theme-grafite::themes.appearance.saved' : 'filament-theme-grafite::themes.appearance.theme_saved'))).success().send(), 0)
                }
            } catch (e) {}
        },
        save() {
            this.saving = true
            $wire.save(this.theme, this.mode).then((ok) => {
                if (! ok) {
                    this.saving = false

                    return
                }

                try {
                    localStorage.setItem('theme', this.mode)
                    sessionStorage.setItem('grafite-appearance-saved', '1')
                } catch (e) {}

                window.location.reload()
            }).catch(() => { this.saving = false })
        },
    }"
>
    <x-filament::modal
        id="grafite-appearance"
        width="lg"
        class="g-ap"
        :heading="__($withMode ? 'filament-theme-grafite::themes.appearance.heading' : 'filament-theme-grafite::themes.appearance.theme_heading')"
        :description="__($withMode ? 'filament-theme-grafite::themes.appearance.description' : 'filament-theme-grafite::themes.appearance.theme_description')"
    >
        <div class="g-ap-body">
            @if ($options !== [])
                <div class="g-ap-field">
                    <span class="g-ap-label" id="g-ap-theme">{{ __('filament-theme-grafite::themes.appearance.theme') }}</span>
                    <div class="g-picks" role="radiogroup" aria-labelledby="g-ap-theme">
                        @foreach ($options as $option)
                            <button
                                type="button"
                                role="radio"
                                class="g-pick"
                                x-bind:aria-checked="String(theme == {{ $option->getKey() }})"
                                x-on:click="theme = {{ $option->getKey() }}"
                            >
                                @include('filament-theme-grafite::themes.thumb-inline', ['style' => $thumb($option), 'size' => 'md'])
                                <span>
                                    {{ $option->name }}
                                    @if ($option->getKey() === $own)
                                        <small>{{ __('filament-theme-grafite::themes.appearance.own') }}</small>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="g-ap-field">
                <span class="g-ap-label" id="g-ap-mode">{{ __('filament-theme-grafite::themes.appearance.mode') }}</span>
                <div class="g-ap-modes" role="radiogroup" aria-labelledby="g-ap-mode">
                    @foreach (['light' => \Filament\Support\Icons\Heroicon::OutlinedSun, 'dark' => \Filament\Support\Icons\Heroicon::OutlinedMoon, 'system' => \Filament\Support\Icons\Heroicon::OutlinedComputerDesktop] as $value => $icon)
                        <button
                            type="button"
                            role="radio"
                            x-bind:aria-checked="String(mode === @js($value))"
                            x-on:click="mode = @js($value)"
                        >
                            <x-filament::icon :icon="$icon" class="g-ap-icon" />
                            {{ __('filament-theme-grafite::themes.appearance.modes.'.$value) }}
                        </button>
                    @endforeach
                </div>
                <small class="g-ap-hint">{{ __('filament-theme-grafite::themes.appearance.mode_hint') }}</small>
            </div>
        </div>

        <x-slot name="footerActions">
            <x-filament::button
                color="gray"
                x-on:click="$dispatch('close-modal', { id: 'grafite-appearance' })"
            >
                {{ __('filament-theme-grafite::themes.appearance.cancel') }}
            </x-filament::button>

            <x-filament::button
                x-on:click="save()"
                x-bind:disabled="saving"
            >
                {{ __('filament-theme-grafite::themes.appearance.save') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</div>
