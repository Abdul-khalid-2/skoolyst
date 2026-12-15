<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            'schools.view',
            'schools.create',
            'schools.edit',
            'schools.delete',
            'schools.manage', // For managing their own school only
            'branches.view',
            'branches.create',
            'branches.edit',
            'branches.delete',
            'events.view',
            'events.create',
            'events.edit',
            'events.delete',
            'reviews.view',
            'reviews.create',
            'reviews.edit',
            'reviews.delete',
            'users.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles and assign permissions
        $superAdmin = Role::create(['name' => 'super-admin']);
        $superAdmin->givePermissionTo(Permission::all());

        $schoolAdmin = Role::create(['name' => 'school-admin']);
        $schoolAdmin->givePermissionTo([
            'schools.manage',
            'branches.view',
            'branches.create',
            'branches.edit',
            'branches.delete',
            'events.view',
            'events.create',
            'events.edit',
            'events.delete',
            'reviews.view',
            'reviews.create',
            'reviews.edit',
            'reviews.delete',
        ]);

        $schoolUser = Role::create(['name' => 'school-user']);
        $schoolUser->givePermissionTo([
            'branches.view',
            'events.view',
            'reviews.view',
            'reviews.create',
        ]);
        // [SK-CLEAN-008 | 2026-12-13] shop-owner role seeder se hata diya (Shop module alag app hai; DB mein purani role row abhi nahi chhedi).

        // [SK-SEC-003 | 2026-12-15] Hardcoded password hata diya: SEED_SUPER_ADMIN_PASSWORD (.env) se lo, na ho to random banao aur sirf ek baar console par dikhao.
        $superAdminPassword = env('SEED_SUPER_ADMIN_PASSWORD') ?: Str::random(24);

        // Create a super admin user
        $user = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@skoolyst.com',
            'password' => Hash::make($superAdminPassword),
        ]);
        $user->assignRole('super-admin');

        if (! env('SEED_SUPER_ADMIN_PASSWORD')) {
            $this->command?->warn('Super admin ka random password (sirf abhi dikh raha hai, note kar lo): ' . $superAdminPassword);
        }
    }



    // $schoolUser = Role::create(['name' => 'parent-role']);
    // $schoolUser->givePermissionTo([
    //     'branches.view',
    //     'events.view',
    //     'reviews.view',
    //     'reviews.create',
    // ]);
    // $schoolUser = Role::create(['name' => 'student-role']);
    // $schoolUser->givePermissionTo([
    //     'branches.view',
    //     'events.view',
    //     'reviews.view',
    //     'reviews.create',
    // ]);
}
