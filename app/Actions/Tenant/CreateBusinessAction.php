<?php

namespace App\Actions\Tenant;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateBusinessAction
{
    public function execute(int $ownerId, array $data): int
    {
        return DB::transaction(function () use ($ownerId, $data) {
            $businessId = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $ownerId, 'category_id' => $data['category_id'], 'name' => $data['name'], 'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(6)), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_by' => $ownerId, 'created_at' => now(), 'updated_at' => now()]);
            $roleId = DB::table('roles')->whereNull('business_id')->where('code', 'business_owner')->value('id');
            DB::table('business_user')->insert(['business_id' => $businessId, 'user_id' => $ownerId, 'role_id' => $roleId, 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => false, 'created_by' => $ownerId, 'created_at' => now(), 'updated_at' => now()]);

            return $businessId;
        });
    }
}
