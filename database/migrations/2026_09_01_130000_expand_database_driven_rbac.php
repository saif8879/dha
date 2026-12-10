<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('business_role_permission_overrides')) {
            Schema::create('business_role_permission_overrides', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->string('effect', 10);
                $table->foreignId('updated_by')->constrained('users');
                $table->timestamps();
                $table->unique(
                    ['business_id', 'role_id', 'permission_id'],
                    'business_role_permission_override_unique'
                );
            });
        }

        $modules = [
            'business' => 'Business',
            'branches' => 'Branches',
            'dashboard' => 'Dashboard',
            'leads' => 'Leads',
            'customers' => 'Customers',
            'employees' => 'Employees',
            'roles' => 'Roles & Permissions',
            'whatsapp' => 'WhatsApp',
            'ai_training' => 'AI Training',
            'images' => 'Image Generation',
            'videos' => 'Video Generation',
            'meta' => 'Meta Ads',
            'catalog' => 'Product Catalog',
            'business_qa' => 'Business Q&A',
            'brand_ambassadors' => 'Brand Ambassadors',
            'content' => 'AI Content',
            'billing' => 'Billing & Credits',
            'settings' => 'Settings',
            'reports' => 'Reports',
        ];
        $actions = [
            'view' => 'View',
            'create' => 'Create',
            'update' => 'Edit / Update',
            'delete' => 'Delete',
        ];

        foreach ($modules as $module => $label) {
            foreach ($actions as $action => $actionLabel) {
                DB::table('permissions')->updateOrInsert(
                    ['code' => $module.'.'.$action],
                    [
                        'module' => $label,
                        'name' => $actionLabel.' '.$label,
                        'description' => $actionLabel.' access for '.$label.' in assigned scope.',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('business_role_permission_overrides');
    }
};
