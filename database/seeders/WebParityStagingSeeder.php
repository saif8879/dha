<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class WebParityStagingSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('WebParityStagingSeeder is disabled in production.');
        }
        $language = DB::table('languages')->value('id');
        $category = DB::table('business_categories')->value('id');
        $roles = DB::table('roles')->whereIn('code', ['business_owner', 'branch_manager', 'sales_employee'])->pluck('id', 'code');
        if (! $language || ! $category || $roles->count() < 3) {
            throw new RuntimeException('Run DatabaseSeeder before WebParityStagingSeeder.');
        }
        $users = [];
        foreach ([['owner', 'Business Owner'], ['manager', 'Branch Manager'], ['employee', 'Employee']] as [$key,$name]) {
            $email = "parity.$key@example.test";
            DB::table('users')->updateOrInsert(['email' => $email], ['public_id' => (string) Str::ulid(), 'name' => "Parity $name", 'mobile_country_code' => '+91', 'password' => Hash::make('Parity@1234'), 'email_verified_at' => now(), 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active', 'onboarding_completed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            $users[$key] = DB::table('users')->where('email', $email)->value('id');
        }
        foreach (['north' => 'Parity North Retail', 'south' => 'Parity South Services'] as $key => $name) {
            $slug = "web-parity-$key";
            DB::table('businesses')->updateOrInsert(['slug' => $slug], ['public_id' => (string) Str::ulid(), 'owner_user_id' => $users['owner'], 'category_id' => $category, 'name' => $name, 'default_language_id' => $language, 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'onboarding_completed_at' => now(), 'created_by' => $users['owner'], 'created_at' => now(), 'updated_at' => now()]);
            $business = DB::table('businesses')->where('slug', $slug)->value('id');
            foreach ([['owner', 'business_owner', 1], ['manager', 'branch_manager', 0], ['employee', 'sales_employee', 0]] as [$user,$role,$primary]) {
                DB::table('business_user')->updateOrInsert(['business_id' => $business, 'user_id' => $users[$user]], ['role_id' => $roles[$role], 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => $primary, 'created_by' => $users['owner'], 'created_at' => now(), 'updated_at' => now()]);
            }
            foreach ([1, 2] as $number) {
                $code = strtoupper(substr($key, 0, 1)).str_pad((string) $number, 3, '0', STR_PAD_LEFT);
                DB::table('branches')->updateOrInsert(['business_id' => $business, 'code' => $code], ['public_id' => (string) Str::ulid(), 'manager_user_id' => $number === 1 ? $users['manager'] : null, 'name' => "$name Branch $number", 'timezone' => 'Asia/Kolkata', 'is_head_office' => $number === 1, 'status' => 'active', 'created_by' => $users['owner'], 'created_at' => now(), 'updated_at' => now()]);
                $branch = DB::table('branches')->where(['business_id' => $business, 'code' => $code])->value('id');
                foreach (['manager', 'employee'] as $user) {
                    $businessUser = DB::table('business_user')->where(['business_id' => $business, 'user_id' => $users[$user]])->value('id');
                    DB::table('branch_user')->updateOrInsert(['branch_id' => $branch, 'user_id' => $users[$user]], ['business_user_id' => $businessUser, 'is_primary' => $number === 1, 'assigned_at' => now(), 'created_by' => $users['owner'], 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }
}
