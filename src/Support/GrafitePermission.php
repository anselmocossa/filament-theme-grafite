<?php

namespace Filament\Grafite\Support;

use Spatie\Permission\Models\Role;
use Throwable;

/**
 * Soft bridge to bezhansalleh/filament-shield and spatie/laravel-permission,
 * as in the Launchpad: neither package is required.
 *
 *  - Without spatie/laravel-permission, every ability is granted.
 *  - With it, an ability ("Update:Theme", Shield's naming) is granted to the
 *    Shield super_admin role, and to anyone whose can() grants it.
 *  - A permission Shield has not generated yet does not lock anyone out:
 *    the screen stays open until `shield:generate` creates it, so upgrading
 *    the plugin never closes Settings > Themes by surprise.
 *
 * Settings > Themes changes what everyone sees, so once the permission exists
 * "nobody was given it" means nobody gets in (bar super_admin).
 */
class GrafitePermission
{
    public static function check(mixed $user, string $ability): bool
    {
        if (! class_exists(Role::class)) {
            return true;
        }

        if (! is_object($user) || ! method_exists($user, 'can')) {
            return true;
        }

        if (static::isSuperAdmin($user)) {
            return true;
        }

        if (! static::exists($ability)) {
            return true;
        }

        try {
            return (bool) $user->can($ability);
        } catch (Throwable) {
            return false;
        }
    }

    protected static function exists(string $ability): bool
    {
        $model = config('permission.models.permission');

        if (! is_string($model) || ! class_exists($model)) {
            return false;
        }

        try {
            return $model::query()->where('name', $ability)->exists();
        } catch (Throwable) {
            return false;
        }
    }

    protected static function isSuperAdmin(object $user): bool
    {
        if (! method_exists($user, 'hasRole')) {
            return false;
        }

        try {
            return (bool) $user->hasRole(config('filament-shield.super_admin.name', 'super_admin'));
        } catch (Throwable) {
            return false;
        }
    }
}
