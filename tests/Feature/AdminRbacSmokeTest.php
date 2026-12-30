<?php

namespace Tests\Feature;

use App\Filament\Resources\RoleResource\Pages\CreateRole;
use App\Models\CategoryType;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminRbacSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $role = Role::create([
            'name' => 'Super Admin',
            'slug' => 'super-admin-' . uniqid(),
            'is_super_admin' => true,
            'permissions' => [],
        ]);

        return User::factory()->create(['role' => 'admin', 'role_id' => $role->id]);
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->superAdmin();

        foreach ([
            '/admin',
            '/admin/orders',
            '/admin/roles',
            '/admin/roles/create',
            '/admin/reports',
            '/admin/users',
            '/admin/customers',
        ] as $uri) {
            $response = $this->actingAs($admin)->get($uri);
            $this->assertSame(200, $response->getStatusCode(), $uri . ' => ' . $response->getStatusCode());
        }
    }

    public function test_admin_type_resource_pages_render(): void
    {
        $admin = $this->superAdmin();
        $type = CategoryType::create(['name' => 'Motor', 'slug' => 'motor', 'is_active' => true, 'sort_order' => 1]);

        $this->actingAs($admin)->get('/admin/items/type/' . $type->id)->assertOk();
        $this->actingAs($admin)->get('/admin/categories/type/' . $type->id)->assertOk();
    }

    public function test_category_buttons_and_menu_description_are_visible(): void
    {
        $admin = $this->superAdmin();
        $motor = CategoryType::create(['name' => 'Motor', 'slug' => 'motor', 'is_active' => true, 'sort_order' => 1]);
        CategoryType::create(['name' => 'Material Pendukung', 'slug' => 'item', 'is_active' => true, 'sort_order' => 2]);
        $this->actingAs($admin)->get('/admin/categories/type/'.$motor->id)->assertOk()
            ->assertSee('Kategori Motor')->assertSee('Kategori Material Pendukung')
            ->assertSee('Kelola kategori produk sesuai jenis yang dipilih.');
    }

    public function test_role_form_lists_new_modules(): void
    {
        $modules = PermissionRegistry::modules();

        foreach (['motors', 'atvs', 'kategori_motor', 'kategori_atv', 'roles', 'parts', 'part_categories'] as $key) {
            $this->assertArrayHasKey($key, $modules, $key);
        }

        foreach (['items', 'categories', 'activity_banners', 'csr_articles', 'dealers', 'quotation_requests', 'maps_locations'] as $key) {
            $this->assertArrayNotHasKey($key, $modules, $key);
        }

        $this->assertSame('Manajemen Role & Akses', PermissionRegistry::modules()['roles']['label']);
        $this->assertSame('Sparepart', PermissionRegistry::modules()['parts']['label']);
        $this->assertSame('Kategori sparepart', PermissionRegistry::modules()['part_categories']['label']);
        $this->assertSame(['export', 'update', 'delete', 'print', 'cancel'], PermissionRegistry::modules()['orders']['actions']);
        $this->assertSame(['create', 'manage', 'update', 'delete'], PermissionRegistry::modules()['motors']['actions']);
        $this->assertSame(['view_any'], PermissionRegistry::modules()['reports']['actions']);

        Livewire::actingAs($this->superAdmin())
            ->test(CreateRole::class)
            ->assertSee('Manajemen Role & Akses')
            ->assertSee('Kategori motor')
            ->assertSee('Kategori ATV');
    }

    public function test_reports_page_renders(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('Export Excel');
    }

    public function test_custom_role_needs_explicit_module_grant(): void
    {
        $role = Role::create([
            'name' => 'Motor Only',
            'slug' => 'motor-only-' . uniqid(),
            'is_super_admin' => false,
            'permissions' => ['motors.create'],
        ]);
        $user = User::factory()->create(['role' => 'admin', 'role_id' => $role->id]);

        $this->assertTrue($user->hasPermission('motors.create'));
        $this->assertTrue($user->hasPermission('motors.view_any'), 'read access implied by write access');
        $this->assertTrue($user->hasPermission('motors.view'));
        $this->assertFalse($user->hasPermission('motors.delete'));
        $this->assertFalse($user->hasPermission('atvs.create'));
        $this->assertFalse($user->hasPermission('orders.view_any'));
    }
}
