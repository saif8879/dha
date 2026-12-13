<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * AI training: who tested it and which reviewer approved it, before it goes live.
 * Business types: the list had no software, food or beauty type, and web registration did not ask for one.
 */
return new class extends Migration
{
    private const NEW_TYPES = [
        'software_it' => 'Software & IT Services', 'marketing_advertising' => 'Marketing & Advertising',
        'food_restaurant' => 'Food & Restaurant', 'beauty_wellness' => 'Beauty & Wellness',
        'construction_interiors' => 'Construction & Interiors', 'logistics' => 'Logistics & Transport',
    ];

    public function up(): void
    {
        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('tested_by')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreign('tested_by', 'fk_training_sessions_tested_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by', 'fk_training_sessions_approved_by')->references('id')->on('users')->nullOnDelete();
        });
        // Training that is live today was published by its own team, so it stays live.
        DB::table('business_training_sessions')->where('status', 'published')->update([
            'approved_at' => DB::raw('COALESCE(published_at, updated_at, created_at)'),
            'last_tested_at' => DB::raw('COALESCE(published_at, updated_at, created_at)'),
        ]);

        Schema::table('registration_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('business_category_id')->nullable();
            $table->foreign('business_category_id', 'fk_registration_profiles_category')->references('id')->on('business_categories')->nullOnDelete();
        });

        $now = now();
        $position = 20;
        foreach (self::NEW_TYPES as $code => $name) {
            if (! DB::table('business_categories')->where('code', $code)->exists()) {
                DB::table('business_categories')->insert(['public_id' => (string) Str::ulid(), 'code' => $code, 'name' => $name,
                    'is_active' => true, 'sort_order' => $position++, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        DB::table('business_categories')->where('code', 'other')->update(['sort_order' => 99]);

        if (! DB::table('permissions')->where('code', 'ai_training.approve')->exists()) {
            DB::table('permissions')->insert(['code' => 'ai_training.approve', 'module' => 'AI Training', 'name' => 'Approve AI Training',
                'description' => 'Review tested AI training and approve it before it goes live.', 'created_at' => $now, 'updated_at' => $now]);
        }
        $permission = DB::table('permissions')->where('code', 'ai_training.approve')->value('id');
        foreach (DB::table('roles')->where('is_system', true)->whereIn('code', ['business_owner', 'business_admin'])->pluck('id') as $role) {
            DB::table('permission_role')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
        }
    }

    public function down(): void
    {
        $permission = DB::table('permissions')->where('code', 'ai_training.approve')->value('id');
        DB::table('permission_role')->where('permission_id', $permission)->delete();
        DB::table('permissions')->where('id', $permission)->delete();
        Schema::table('registration_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_registration_profiles_category');
            $table->dropColumn('business_category_id');
        });
        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->dropForeign('fk_training_sessions_tested_by');
            $table->dropForeign('fk_training_sessions_approved_by');
            $table->dropColumn(['tested_by', 'last_tested_at', 'approved_by', 'approved_at']);
        });
    }
};
