<?php

namespace Filament\Grafite\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What a person picked in Appearance, in one panel: a theme (none: the
 * panel's own) and the mode (light, dark or system).
 *
 * @property int $id
 * @property string $user_type
 * @property string $user_id
 * @property string $panel
 * @property int|null $theme_id
 * @property string|null $mode
 * @property-read Theme|null $theme
 */
class UserTheme extends Model
{
    public const MODES = ['light', 'dark', 'system'];

    protected $table = 'grafite_user_themes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'theme_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Theme, $this>
     */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class, 'theme_id');
    }
}
