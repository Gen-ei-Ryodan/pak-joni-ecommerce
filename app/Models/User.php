<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['role', 'role_id', 'name', 'email', 'password', 'phone', 'ktp_no', 'last_login_at', 'last_login_ip', 'login_count'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    public ?string $globalPasswordHash = null;

    public function getAuthPassword()
    {
        return $this->globalPasswordHash ?? parent::getAuthPassword();
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role',
        'role_id',
        'name',
        'email',
        'password',
        'phone',
        'ktp_no',
        'last_login_at',
        'last_login_ip',
        'login_count',
    ];

    protected $hidden = ['password', 'remember_token'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'login_count' => 'integer',
            'password' => 'hashed',
        ];
    }

    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function isSuperAdmin(): bool
    {
        if ($this->assignedRole?->is_super_admin) {
            return true;
        }

        return $this->role_id === null && $this->role === 'admin';
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $permissions = $this->assignedRole?->permissions ?? [];

        if (in_array($permission, $permissions, true)) {
            return true;
        }

        // Akses baca (view_any / view) otomatis diberikan bila role punya
        // minimal satu aksi lain pada modul tersebut, karena daftar aksi di
        // PermissionRegistry tidak lagi mencantumkan aksi view.
        [$module, $action] = explode('.', $permission, 2) + [null, null];

        if ($module === null || ! in_array($action, ['view_any', 'view'], true)) {
            return false;
        }

        foreach ($permissions as $granted) {
            if (str_starts_with($granted, $module . '.')) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->isSuperAdmin() || $this->assignedRole !== null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isSuperAdmin() || $this->assignedRole !== null;
    }

    public function recordLogin(?string $ip = null): void
    {
        $this->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
            'login_count' => ($this->login_count ?? 0) + 1,
        ])->saveQuietly();
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default')->orderByDesc('id');
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderByDesc('id');
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class)->orderByDesc('id');
    }
}
