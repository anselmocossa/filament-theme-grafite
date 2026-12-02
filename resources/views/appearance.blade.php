{{--
    Appearance: the theme and the mode of the person signed in, in this panel.
    A click shows the pick at once: the theme's colours, Filament's primary
    shades, its background image and logos (worked out on the server, see
    GrafitePlugin::preview()) and the mode. Cancel, the cross or Esc put the
    page back as it was. Save keeps it: the mode goes into the browser, where
    Filament's switch reads it (and with themes(appearanceMode: true) into the
    account too), and a new theme reloads the page so every part takes it.
--}}
<div
    x-data="{
        theme: @js($selected),
        mode: @js($mode) ?? (() => { try { return localStorage.getItem('theme') || 'system' } catch (e) { return 'system' } })(),
        initialTheme: @js($selected),
        initialMode: null,
        previews: @js($previews),
        before: null,
        saving: false,
        saved: false,
        init() {
            this.initialMode = this.mode

            try {
                if (sessionStorage.getItem('grafite-appearance-saved')) {
                    sessionStorage.removeItem('grafite-appearance-saved')
                    setTimeout(() => this.notifySaved(), 0)
                }
            } catch (e) {}
        },
        notifySaved() {
            new window.FilamentNotification().title(@js(__($withMode ? 'filament-theme-grafite::themes.appearance.saved' : 'filament-theme-grafite::themes.appearance.theme_saved'))).success().send()
        },
        remember() {
            if (this.before) {
                return
            }

            const text = (id) => { const el = document.getElementById(id); return el ? el.textContent : null }

            this.before = {
                css: text('grafite-primary'),
                image: text('grafite-theme-image'),
                logos: [...document.querySelectorAll('img.fi-logo')].map((el) => [el, el.getAttribute('src')]),
                mode: window.Alpine.store('theme'),
            }
        },
        style(id, css) {
            let el = document.getElementById(id)

            if (css === null) {
                el?.remove()

                return
            }

            if (! el) {
                el = document.createElement('style')
                el.id = id
                document.head.appendChild(el)
            }

            el.textContent = css
        },
        pickTheme(id) {
            this.theme = id

            const p = this.previews[id]

            if (! p) {
                return
            }

            this.remember()
            this.style('grafite-primary', p.css)
            this.style('grafite-preview-primary', p.primary)
            this.style('grafite-theme-image', p.image === '' ? null : p.image)

            document.querySelectorAll('img.fi-logo').forEach((el) => {
                const src = el.classList.contains('fi-logo-dark') ? p.logos.dark : p.logos.light

                if (src) {
                    el.setAttribute('src', src)
                }
            })
        },
        pickMode(mode) {
            this.mode = mode
            this.remember()

            const dark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)
            window.Alpine.store('theme', dark ? 'dark' : 'light')
        },
        restore() {
            if (this.saved) {
                this.saved = false

                return
            }

            const b = this.before
            this.theme = this.initialTheme
            this.mode = this.initialMode

            if (! b) {
                return
            }

            this.style('grafite-primary', b.css)
            this.style('grafite-preview-primary', null)
            this.style('grafite-theme-image', b.image)
            b.logos.forEach(([el, src]) => (src === null ? el.removeAttribute('src') : el.setAttribute('src', src)))
            window.Alpine.store('theme', b.mode)
            this.before = null
        },
        save() {
            this.saving = true
            const newTheme = String(this.theme) !== String(this.initialTheme)

            $wire.save(this.theme, this.mode).then((ok) => {
                this.saving = false

                if (! ok) {
                    return
                }

                // Filament's own event: it keeps the mode in the browser, as its switch does.
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: this.mode }))
                this.saved = true

                if (newTheme) {
                    try {
                        sessionStorage.setItem('grafite-appearance-saved', '1')
                    } catch (e) {}

                    window.location.reload()

                    return
                }

                this.before = null
                this.initialMode = this.mode
                this.$dispatch('close-modal', { id: 'grafite-appearance' })
                this.notifySaved()
            }).catch(() => { this.saving = false })
        },
    }"
    x-on:modal-closed.window="if ($event.detail?.id === 'grafite-appearance') restore()"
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
                                x-on:click="pickTheme({{ $option->getKey() }})"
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
                            x-on:click="pickMode(@js($value))"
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
