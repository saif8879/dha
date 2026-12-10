<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Ensure the super_admin role exists
        $roleId = DB::table('roles')->where('code', 'super_admin')->value('id');
        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'business_id' => null,
                'code' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'System super administrator with unrestricted access to all platform and business capabilities.',
                'is_system' => 1,
                'scope_type' => 'platform',
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('roles')->where('id', $roleId)->update([
                'name' => 'Super Admin',
                'description' => 'System super administrator with unrestricted access to all platform and business capabilities.',
                'is_system' => 1,
                'scope_type' => 'platform',
                'is_active' => 1,
                'updated_at' => now(),
            ]);
        }

        // 2. Grant all available permissions to the super_admin role
        $permissions = DB::table('permissions')->get(['id', 'code']);
        $permissionCount = 0;
        foreach ($permissions as $permission) {
            DB::table('permission_role')->insertOrIgnore([
                'role_id' => $roleId,
                'permission_id' => $permission->id,
            ]);
            $permissionCount++;
        }

        // 3. Create or update Super Admin user
        $email = env('SUPER_ADMIN_SEEDER_EMAIL', 'superadmin@dhanode.com');
        $password = (string) env('SUPER_ADMIN_SEEDER_PASSWORD', '');
        if (strlen($password) < 12) {
            throw new \RuntimeException('Set SUPER_ADMIN_SEEDER_PASSWORD (at least 12 characters) in .env before running SuperAdminSeeder. No default password is allowed.');
        }
        $name = env('SUPER_ADMIN_SEEDER_NAME', 'Super Admin');
        $mobileCountryCode = env('SUPER_ADMIN_SEEDER_MOBILE_COUNTRY_CODE', '+91');
        $mobile = env('SUPER_ADMIN_SEEDER_MOBILE', '9999999999');

        $languageId = DB::table('languages')->where('code', 'en')->value('id')
            ?: DB::table('languages')->value('id');

        $existingUser = DB::table('users')->where('email', $email)->first();
        $userData = [
            'name' => $name,
            'email' => $email,
            'mobile_country_code' => $mobileCountryCode,
            'mobile' => $mobile,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'mobile_verified_at' => now(),
            'preferred_language_id' => $languageId,
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'super_admin',
            'status' => 'active',
            'onboarding_completed_at' => now(),
            'updated_at' => now(),
        ];

        if (! $existingUser) {
            $userData['public_id'] = (string) Str::ulid();
            $userData['created_at'] = now();
            $userId = DB::table('users')->insertGetId($userData);
        } else {
            DB::table('users')->where('id', $existingUser->id)->update($userData);
            $userId = $existingUser->id;
        }

        // 4. Attach super admin to any existing businesses as active business user
        $businesses = DB::table('businesses')->get(['id']);
        foreach ($businesses as $business) {
            DB::table('business_user')->updateOrInsert(
                ['business_id' => $business->id, 'user_id' => $userId],
                [
                    'role_id' => $roleId,
                    'employment_status' => 'active',
                    'is_primary' => 1,
                    'joined_at' => now(),
                    'created_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 5. Output summary in console
        if ($this->command) {
            $this->command->info('Super Admin seeded successfully!');
            $this->command->table(
                ['Field', 'Value'],
                [
                    ['Name', $name],
                    ['Email', $email],
                    ['Password', '(hidden - taken from .env)'],
                    ['Mobile', "{$mobileCountryCode} {$mobile}"],
                    ['Platform Role', 'super_admin'],
                    ['Status', 'active'],
                    ['Role Assigned', 'Super Admin (platform)'],
                    ['Permissions Granted', "{$permissionCount} permissions"],
                ]
            );
        }
    }
}
