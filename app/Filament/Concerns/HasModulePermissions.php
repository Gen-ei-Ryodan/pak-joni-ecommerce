<?php

namespace App\Filament\Concerns;

use App\Support\PermissionRegistry;
use Illuminate\Database\Eloquent\Model;

trait HasModulePermissions
{
    public static function getPermissionModule(): string
    {
        return property_exists(static::class, 'permissionModule')
            ? static::$permissionModule
            : '';
    }

    public static function hasModulePermission(string $action): bool
    {
        $module = static::getPermissionModule();
        if ($module === '') {
            return true;
        }

        $user = auth()->user();
        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return $user->hasPermission(PermissionRegistry::permissionKey($module, $action));
    }

    public static function canViewAny(): bool
    {
        return static::hasModulePermission('view_any');
    }

    public static function canView(Model $record): bool
    {
        return static::hasModulePermission('view');
    }

    public static function canCreate(): bool
    {
        return static::hasModulePermission('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::hasModulePermission('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::hasModulePermission('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::hasModulePermission('delete');
    }

    public static function canAccess(): bool
    {
        return static::hasModulePermission('view_any');
    }
}
