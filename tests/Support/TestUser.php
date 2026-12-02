<?php

namespace Filament\Grafite\Tests\Support;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * A bare user for the feature tests, on a `users` table made in TestCase.
 */
class TestUser extends Authenticatable implements FilamentUser
{
    use HasRoles;

    protected $table = 'users';

    protected $guarded = [];

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
