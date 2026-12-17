<?php

namespace Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [['Super Admin', 'platform'], ['Platform Support', 'platform'], ['Business Owner', 'business'], ['Business Admin', 'business'], ['Branch Manager', 'branch'], ['Sales Manager', 'business'], ['Sales Employee', 'branch'], ['Support Employee', 'branch'], ['Marketing Employee', 'branch'], ['Viewer', 'business']];
        $roleModel = new class extends Model
        {
            protected $table = 'roles';

            protected $guarded = [];

            public $timestamps = false;
        };
        foreach ($roles as $role) {
            $roleModel->newQuery()->updateOrCreate(
                ['business_id' => null, 'code' => Str::slug($role[0], '_')],
                ['name' => $role[0], 'description' => null, 'is_system' => true, 'scope_type' => $role[1], 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        DB::table('permissions')->insertOrIgnore(['module'=>'leads','code'=>'leads.followups','name'=>'Schedule and complete lead follow-ups','created_at'=>now(),'updated_at'=>now()]);
        $followupPermission=DB::table('permissions')->where('code','leads.followups')->value('id');
        foreach ($roleModel->newQuery()->where('is_system',true)->whereIn('code',['business_owner','business_admin','branch_manager','sales_manager','sales_employee','support_employee','marketing_employee'])->pluck('id') as $roleId) {
            DB::table('permission_role')->insertOrIgnore(['role_id'=>$roleId,'permission_id'=>$followupPermission]);
        }
        DB::table('permissions')->insertOrIgnore(['module' => 'AI Training', 'code' => 'ai_training.approve', 'name' => 'Approve AI Training', 'created_at' => now(), 'updated_at' => now()]);
        $permissionMatrix = [
            'branch_manager' => [
                'analytics.view',
                'dashboard.view',
                'leads.view',
                'leads.manage',
                'customers.view',
                'employees.view',
                'employees.manage',
                'whatsapp.view',
                'whatsapp.manage',
            ],
            'sales_manager' => [
                'dashboard.view', 'analytics.view', 'reports.view',
                'leads.view', 'customers.view', 'employees.view', 'whatsapp.view', 'linkedin.view', 'social.view', 'social.inbox',
            ],
            'sales_employee' => [
                'dashboard.view', 'leads.view', 'customers.view', 'whatsapp.view', 'social.view', 'social.inbox',
            ],
            'support_employee' => [
                'dashboard.view', 'leads.view', 'customers.view', 'whatsapp.view',
            ],
            'marketing_employee' => [
                'dashboard.view', 'analytics.view', 'reports.view', 'leads.view',
                'customers.view', 'meta.view', 'images.view', 'videos.view', 'content.view',
                'linkedin.view', 'linkedin.create', 'linkedin.update',
                'social.view', 'social.create', 'social.update', 'social.inbox',
            ],
            'viewer' => [
                'dashboard.view', 'analytics.view', 'reports.view',
                'leads.view', 'customers.view', 'linkedin.view', 'social.view',
            ],
        ];

        foreach ($permissionMatrix as $roleCode => $permissionCodes) {
            $roleIds = $roleModel->newQuery()->where('code', $roleCode)->pluck('id');
            $permissionIds = DB::table('permissions')->whereIn('code', $permissionCodes)->pluck('id');
            foreach ($roleIds as $roleId) {
                foreach ($permissionIds as $permissionId) {
                    DB::table('permission_role')->insertOrIgnore([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }
    }
}
