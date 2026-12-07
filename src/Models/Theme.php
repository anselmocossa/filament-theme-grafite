<?php

namespace Filament\Grafite\Models;

use Filament\Grafite\GrafitePlugin;
use Filament\Grafite\Themes\ThemeValues;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * A theme of Settings > Themes. Published themes reach people; a published
 * theme being changed keeps the changes in `draft` until Publish, so people
 * keep seeing the published colours meanwhile. A theme that was never
 * published keeps its changes in the columns themselves (status 'draft').
 *
 * @property int $id
 * @property string $name
 * @property bool $built_in
 * @property string $corners
 * @property string $status
 * @property bool $in_appearance
 * @property array<string, string>|null $light
 * @property array<string, string>|null $dark
 * @property array<string, mixed>|null $background
 * @property array<string, mixed>|null $logos
 * @property list<string>|null $panels
 * @property array<string, mixed>|null $draft
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Theme extends Model
{
    public const PUBLISHED = 'published';

    public const DRAFT = 'draft';

    protected $table = 'grafite_themes';

    protected $guarded = ['id', 'built_in'];

    protected $attributes = [
        'status' => self::DRAFT,
        'in_appearance' => false,
        'corners' => ThemeValues::ROUNDED,
    ];

    protected function casts(): array
    {
        return [
            'built_in' => 'boolean',
            'in_appearance' => 'boolean',
            'light' => 'array',
            'dark' => 'array',
            'background' => 'array',
            'logos' => 'array',
            'panels' => 'array',
            'draft' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Theme $theme): bool {
            return ! $theme->built_in;
        });

        static::deleted(function (Theme $theme): void {
            $theme->deleteFiles();
        });
    }

    /**
     * The built-in Grafite. The migration adds it; this puts it back if someone removed it.
     */
    public static function builtIn(): self
    {
        return static::shipped('Grafite', ThemeValues::ROUNDED);
    }

    /**
     * The built-in Clássico: Grafite's colours with square corners.
     */
    public static function classic(): self
    {
        return static::shipped('Clássico', ThemeValues::SQUARE);
    }

    /**
     * A theme that comes with the plugin, told apart by its corners.
     */
    protected static function shipped(string $name, string $corners): self
    {
        $query = static::query()->where('built_in', true)->orderBy('id');
        $theme = $corners === ThemeValues::SQUARE
            ? $query->where('corners', ThemeValues::SQUARE)->first()
            : $query->where('corners', '!=', ThemeValues::SQUARE)->first();

        if ($theme !== null) {
            return $theme;
        }

        $theme = new static(['name' => $name, 'status' => self::PUBLISHED, 'in_appearance' => true, 'corners' => $corners]);
        $theme->built_in = true;
        $theme->save();

        return $theme;
    }

    /**
     * The built-in Clássico (the plugin's square theme), not a theme someone
     * made square.
     */
    public function isClassic(): bool
    {
        return $this->built_in && $this->corners() === ThemeValues::SQUARE;
    }

    /**
     * 'rounded' or 'square', the same in both modes.
     */
    public function corners(): string
    {
        return ThemeValues::corners($this->corners);
    }

    /**
     * @param  Builder<Theme>  $query
     * @return Builder<Theme>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::PUBLISHED);
    }

    /**
     * @return HasMany<UserTheme, $this>
     */
    public function choices(): HasMany
    {
        return $this->hasMany(UserTheme::class, 'theme_id');
    }

    /**
     * @return HasMany<PanelTheme, $this>
     */
    public function panelThemes(): HasMany
    {
        return $this->hasMany(PanelTheme::class, 'theme_id');
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    public function hasDraft(): bool
    {
        return $this->isPublished() && is_array($this->draft);
    }

    /**
     * The colours people see: the code's for the built-in Grafite, the
     * columns for the others (a draft of a published theme stays aside).
     *
     * @return array{light: array<string, string>, dark: array<string, string>}
     */
    public function values(): array
    {
        if ($this->built_in) {
            return ThemeValues::builtIn(static::pluginPrimary());
        }

        return [
            'light' => ThemeValues::clean($this->light, 'light'),
            'dark' => ThemeValues::clean($this->dark, 'dark'),
        ];
    }

    /**
     * @return array{path: ?string, name: string, where: string, login: bool, veil: array{light: float, dark: float}, sample: ?string}|null
     */
    public function backgroundImage(): ?array
    {
        return $this->built_in ? null : ThemeValues::cleanBackground($this->background);
    }

    /**
     * @return array{light: ?array{path: string, name: string}, dark: ?array{path: string, name: string}}
     */
    public function logoFiles(): array
    {
        return static::cleanLogos($this->built_in ? null : $this->logos);
    }

    /**
     * Everything the editor works on: the published values, or the draft
     * kept aside for a published theme.
     *
     * @return array{name: string, corners: string, in_appearance: bool, light: array<string, string>, dark: array<string, string>, background: ?array<string, mixed>, logos: array<string, mixed>, panels: ?list<string>}
     */
    public function editable(): array
    {
        $source = $this->hasDraft() ? $this->draft : [
            'name' => $this->name,
            'corners' => $this->corners,
            'in_appearance' => $this->in_appearance,
            'light' => $this->light,
            'dark' => $this->dark,
            'background' => $this->background,
            'logos' => $this->logos,
            'panels' => $this->isPublished() ? null : $this->panels,
        ];

        return [
            'name' => (string) ($source['name'] ?? $this->name),
            'corners' => ThemeValues::corners($source['corners'] ?? $this->corners),
            'in_appearance' => (bool) ($source['in_appearance'] ?? false),
            'light' => ThemeValues::clean($source['light'] ?? null, 'light'),
            'dark' => ThemeValues::clean($source['dark'] ?? null, 'dark'),
            'background' => ThemeValues::cleanBackground($source['background'] ?? null),
            'logos' => static::cleanLogos($source['logos'] ?? null),
            'panels' => isset($source['panels']) && is_array($source['panels']) ? array_values(array_map('strval', $source['panels'])) : null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $logos
     * @return array{light: ?array{path: string, name: string}, dark: ?array{path: string, name: string}}
     */
    public static function cleanLogos(?array $logos): array
    {
        $out = ['light' => null, 'dark' => null];

        foreach (['light', 'dark'] as $kind) {
            $logo = $logos[$kind] ?? null;

            if (is_array($logo) && filled($logo['path'] ?? null)) {
                $out[$kind] = ['path' => (string) $logo['path'], 'name' => (string) ($logo['name'] ?? basename((string) $logo['path']))];
            }
        }

        return $out;
    }

    /**
     * Every file the theme points at, published or in its draft.
     *
     * @return list<string>
     */
    public function files(): array
    {
        $files = [];

        foreach ([$this->background, $this->draft['background'] ?? null] as $background) {
            if (is_array($background) && filled($background['path'] ?? null)) {
                $files[] = (string) $background['path'];
            }

            if (is_array($background) && is_array($background['dark'] ?? null) && filled($background['dark']['path'] ?? null)) {
                $files[] = (string) $background['dark']['path'];
            }
        }

        foreach ([$this->logos, $this->draft['logos'] ?? null] as $logos) {
            foreach (static::cleanLogos(is_array($logos) ? $logos : null) as $logo) {
                if ($logo !== null) {
                    $files[] = $logo['path'];
                }
            }
        }

        return array_values(array_unique($files));
    }

    public function directory(): string
    {
        return 'grafite/themes/'.$this->getKey();
    }

    /**
     * Removes the files of the theme's folder that neither the published
     * theme nor its draft use any more.
     */
    public function deleteUnusedFiles(): void
    {
        try {
            $disk = Storage::disk(static::disk());
            $used = $this->files();

            foreach ($disk->files($this->directory()) as $file) {
                if (! in_array($file, $used, true)) {
                    $disk->delete($file);
                }
            }
        } catch (Throwable) {
            // A disk that cannot list files keeps them; nothing breaks.
        }
    }

    public function deleteFiles(): void
    {
        try {
            Storage::disk(static::disk())->deleteDirectory($this->directory());
        } catch (Throwable) {
            // Nothing to clean up.
        }
    }

    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        try {
            return Storage::disk(static::disk())->url($path);
        } catch (Throwable) {
            return null;
        }
    }

    public static function disk(): string
    {
        return static::plugin()?->getThemesDisk() ?? 'public';
    }

    protected static function pluginPrimary(): string
    {
        return static::plugin()?->getPrimaryColor() ?? GrafitePlugin::DEFAULT_PRIMARY;
    }

    protected static function plugin(): ?GrafitePlugin
    {
        try {
            $panel = filament()->getCurrentOrDefaultPanel();

            if ($panel?->hasPlugin('grafite')) {
                $plugin = $panel->getPlugin('grafite');

                return $plugin instanceof GrafitePlugin ? $plugin : null;
            }
        } catch (Throwable) {
            // Outside a panel (console, tests): the defaults apply.
        }

        return null;
    }
}
