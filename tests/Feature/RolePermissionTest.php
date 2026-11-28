<?php

namespace Tests\Feature;

use App\Filament\Resources\OrderResource;
use App\Filament\Resources\RoleResource;
use App\Filament\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_role_with_granular_permissions_and_user_assignment(): void
    {
        $role = Role::create([
            'name' => 'Order Viewer',
            'slug' => 'order-viewer',
            'description' => 'Can view orders only',
            'is_super_admin' => false,
            'permissions' => [
                'orders.view_any',
                'orders.view',
            ],
        ]);

        $user = User::factory()->create([
            'role' => 'admin',
            'role_id' => $role->id,
        ]);

        $panel = Filament::getPanel('admin');

        $this->assertTrue($user->canAccessPanel($panel));
        $this->assertTrue($user->hasPermission('orders.view_any'));
        $this->assertTrue($user->hasPermission('orders.view'));
        $this->assertFalse($user->hasPermission('orders.create'));
        $this->assertFalse($user->hasPermission('orders.delete'));
        $this->assertFalse($user->hasPermission('users.view_any'));

        $this->actingAs($user);

        $this->assertTrue(OrderResource::canViewAny());
        $this->assertFalse(OrderResource::canCreate());
        $this->assertFalse(UserResource::canViewAny());
        $this->assertFalse(RoleResource::canViewAny());
    }

    public function test_super_admin_has_all_permissions_and_panel_access(): void
    {
        $superRole = Role::create([
            'name' => 'Super Admin',
            'slug' => 'super-admin',
            'description' => 'Full access',
            'is_super_admin' => true,
            'permissions' => [],
        ]);

        $superAdmin = User::factory()->create([
            'role' => 'admin',
            'role_id' => $superRole->id,
        ]);

        $panel = Filament::getPanel('admin');

        $this->assertTrue($superAdmin->canAccessPanel($panel));
        $this->assertTrue($superAdmin->hasPermission('orders.view_any'));
        $this->assertTrue($superAdmin->hasPermission('orders.create'));
        $this->assertTrue($superAdmin->hasPermission('orders.delete'));
        $this->assertTrue($superAdmin->hasPermission('users.view_any'));
        $this->assertTrue($superAdmin->hasPermission('roles.view_any'));
    }

    public function test_buyer_without_role_cannot_access_panel(): void
    {
        $buyer = User::factory()->create([
            'role' => 'buyer',
            'role_id' => null,
        ]);

        $panel = Filament::getPanel('admin');

        $this->assertFalse($buyer->canAccessPanel($panel));
    }
}
