<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = Role::updateOrCreate(
            ['slug' => 'super-admin'],
            [
                'name' => 'Super Admin',
                'description' => 'Full access to all admin modules and settings.',
                'is_super_admin' => true,
                'permissions' => PermissionRegistry::allPermissions(),
            ]
        );

        User::where('role', 'admin')
            ->whereNull('role_id')
            ->update(['role_id' => $superAdmin->id]);
    }
}
