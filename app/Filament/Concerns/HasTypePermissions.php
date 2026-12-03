<?php

namespace App\Filament\Concerns;

use App\Models\CategoryType;
use App\Support\PermissionRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Izin granular per tipe kategori (Motor, ATV, Sparepart) untuk resource yang
 * menu dan halamannya dipisah per tipe, seperti Item dan Kategori.
 */
trait HasTypePermissions
{
    /**
     * Peta nama tipe kategori (huruf kecil) ke modul izin granular.
     * Tipe tanpa pemetaan tidak dibatasi izin granular.
     *
     * @return array<string, string>
     */
    abstract protected static function typePermissionMap(): array;

    /**
     * Tipe kategori pada request berjalan (route byType atau query create).
     */
    public static function currentTypeId(): int | string | null
    {
        return request()?->route('categoryType') ?? request()?->query('category_type_id');
    }

    protected static function typePermissionModule(int | string | null $typeId): ?string
    {
        if ($typeId === null || $typeId === '' || (int) $typeId === 0) {
            return null;
        }

        $type = CategoryType::query()->find($typeId);

        if (! $type) {
            return null;
        }

        return static::typePermissionMap()[Str::lower($type->name)] ?? null;
    }

    public static function canType(string $action, int | string | null $typeId = null): bool
    {
        $module = static::typePermissionModule($typeId ?? static::currentTypeId());

        if ($module === null) {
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
        return static::canType('view_any');
    }

    public static function canView(Model $record): bool
    {
        return static::canType('view', $record->category_type_id ?? null);
    }

    public static function canCreate(): bool
    {
        return static::canType('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::canType('update', $record->category_type_id ?? null);
    }

    public static function canDelete(Model $record): bool
    {
        return static::canType('delete', $record->category_type_id ?? null);
    }

    public static function canDeleteAny(): bool
    {
        return static::canType('delete');
    }

    public static function canAccess(): bool
    {
        return static::canType('view_any');
    }
}
