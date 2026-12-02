<?php

namespace Filament\Grafite\Policies;

use Filament\Grafite\Models\Theme;
use Filament\Grafite\Support\GrafitePermission;

/**
 * Settings > Themes, through Shield's permissions for the Theme model
 * (ViewAny:Theme, Create:Theme, Update:Theme, Delete:Theme...). The built-in
 * Grafite can be opened and duplicated, never changed or deleted.
 */
class ThemePolicy
{
    public function viewAny(mixed $user): bool
    {
        return GrafitePermission::check($user, 'ViewAny:Theme');
    }

    public function view(mixed $user, Theme $theme): bool
    {
        return GrafitePermission::check($user, 'View:Theme');
    }

    public function create(mixed $user): bool
    {
        return GrafitePermission::check($user, 'Create:Theme');
    }

    public function update(mixed $user, Theme $theme): bool
    {
        return ! $theme->built_in && GrafitePermission::check($user, 'Update:Theme');
    }

    public function delete(mixed $user, Theme $theme): bool
    {
        return ! $theme->built_in && GrafitePermission::check($user, 'Delete:Theme');
    }

    public function deleteAny(mixed $user): bool
    {
        return GrafitePermission::check($user, 'DeleteAny:Theme');
    }
}
