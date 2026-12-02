<?php

namespace Filament\Grafite\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The theme a panel opens with (none: the built-in Grafite), and whether its
 * people may pick another one in Appearance.
 *
 * @property int $id
 * @property string $panel
 * @property int|null $theme_id
 * @property bool $user_choice
 * @property-read Theme|null $theme
 */
class PanelTheme extends Model
{
    protected $table = 'grafite_panel_themes';

    protected $guarded = ['id'];

    protected $attributes = [
        'user_choice' => true,
    ];

    protected function casts(): array
    {
        return [
            'theme_id' => 'integer',
            'user_choice' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Theme, $this>
     */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class, 'theme_id');
    }

    public static function for(string $panel): self
    {
        return static::query()->firstOrCreate(['panel' => $panel]);
    }
}
