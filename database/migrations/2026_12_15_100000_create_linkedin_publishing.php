<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * LinkedIn publishing. Follows the YouTube precedent (own connection table) instead of social_accounts,
 * because several Meta ads screens list every social_accounts row without a provider filter.
 * Only new tables and new nullable columns: nothing existing is changed or removed.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'view' => 'View LinkedIn posts, accounts and reports',
        'create' => 'Create, approve, schedule and publish LinkedIn posts',
        'update' => 'Edit LinkedIn drafts and scheduled posts',
        'delete' => 'Delete LinkedIn drafts and cancel scheduled posts',
        'manage' => 'Connect and disconnect LinkedIn accounts and change automation settings',
    ];

    private const FEATURES = [
        'linkedin_publishing' => ['LinkedIn posts per month', 'limit', 'LinkedIn posts / month'],
        'linkedin_accounts' => ['LinkedIn connected accounts', 'limit', 'LinkedIn accounts'],
        'linkedin_scheduled_posts' => ['LinkedIn scheduled posts', 'limit', 'scheduled LinkedIn posts'],
        'linkedin_company_pages' => ['LinkedIn company page publishing', 'boolean', null],
        'linkedin_analytics' => ['LinkedIn analytics', 'boolean', null],
        'linkedin_ai' => ['LinkedIn AI writer', 'boolean', null],
    ];

    public function up(): void
    {
        Schema::create('linkedin_connections', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('member_sub', 100);
            $t->string('member_urn', 150);
            $t->string('name', 200);
            $t->string('email', 200)->nullable();
            $t->text('picture_url')->nullable();
            $t->text('access_token');
            $t->text('refresh_token')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('refresh_expires_at')->nullable();
            $t->json('scopes')->nullable();
            $t->string('status', 30)->default('connected');
            $t->timestamp('last_checked_at')->nullable();
            $t->string('last_error', 500)->nullable();
            $t->timestamp('expiry_warned_at')->nullable();
            $t->timestamps();
            $t->unique(['business_id', 'member_sub'], 'linkedin_connection_member_unique');
            $t->index(['status', 'expires_at']);
        });

        Schema::create('linkedin_destinations', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('connection_id')->constrained('linkedin_connections')->cascadeOnDelete();
            $t->string('type', 20);
            $t->string('urn', 150);
            $t->string('name', 200);
            $t->text('logo_url')->nullable();
            $t->string('role', 60)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['connection_id', 'urn'], 'linkedin_destination_unique');
            $t->index(['business_id', 'is_active']);
        });

        Schema::create('linkedin_schedules', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $t->foreignId('destination_id')->constrained('linkedin_destinations')->cascadeOnDelete();
            $t->string('name', 150);
            $t->string('frequency', 20);
            $t->unsignedSmallInteger('interval_days')->nullable();
            $t->json('weekdays')->nullable();
            $t->unsignedTinyInteger('day_of_month')->nullable();
            $t->string('time_of_day', 5);
            $t->string('timezone', 64)->default('Asia/Kolkata');
            $t->string('status', 20)->default('active');
            $t->timestamp('next_run_at')->nullable();
            $t->timestamp('last_run_at')->nullable();
            $t->timestamp('empty_warned_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'next_run_at']);
        });

        Schema::create('linkedin_posts', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('destination_id')->nullable()->constrained('linkedin_destinations')->nullOnDelete();
            $t->foreignId('schedule_id')->nullable()->constrained('linkedin_schedules')->nullOnDelete();
            $t->string('title', 150)->nullable();
            $t->text('commentary');
            $t->string('post_type', 20)->default('text');
            $t->text('article_url')->nullable();
            $t->string('article_title', 200)->nullable();
            $t->string('article_description', 300)->nullable();
            $t->boolean('utm_tracking')->default(true);
            $t->string('status', 30)->default('draft');
            $t->string('source', 20)->default('manual');
            $t->string('language', 20)->nullable();
            $t->timestamp('scheduled_at')->nullable();
            $t->string('timezone', 64)->default('Asia/Kolkata');
            $t->timestamp('approved_at')->nullable();
            $t->char('approved_hash', 64)->nullable();
            $t->timestamp('publish_started_at')->nullable();
            $t->timestamp('post_request_sent_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->string('linkedin_post_urn', 150)->nullable();
            $t->text('linkedin_post_url')->nullable();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->string('error_code', 60)->nullable();
            $t->string('last_error', 500)->nullable();
            $t->string('idempotency_key', 100)->nullable();
            $t->json('metadata')->nullable();
            $t->timestamps();
            $t->unique(['business_id', 'idempotency_key'], 'linkedin_post_idempotency_unique');
            $t->index(['status', 'scheduled_at']);
            $t->index(['business_id', 'status']);
            $t->index(['schedule_id', 'status']);
        });

        Schema::create('linkedin_media', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('post_id')->constrained('linkedin_posts')->cascadeOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('kind', 20);
            $t->string('disk', 20)->default('local');
            $t->string('path', 500);
            $t->boolean('owned_file')->default(true);
            $t->string('original_name', 255)->nullable();
            $t->string('mime', 100)->nullable();
            $t->unsignedBigInteger('size_bytes')->default(0);
            $t->string('alt_text', 300)->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->string('owner_urn', 150)->nullable();
            $t->string('linkedin_urn', 150)->nullable();
            $t->string('upload_status', 30)->default('pending');
            $t->timestamp('upload_started_at')->nullable();
            $t->string('error', 500)->nullable();
            $t->timestamps();
            $t->index(['post_id', 'sort_order']);
        });

        Schema::create('linkedin_publish_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained('linkedin_posts')->cascadeOnDelete();
            $t->unsignedSmallInteger('attempt');
            $t->string('outcome', 30);
            $t->unsignedSmallInteger('http_status')->nullable();
            $t->string('error_code', 60)->nullable();
            $t->string('message', 500)->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });

        Schema::create('linkedin_analytics_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('post_id')->constrained('linkedin_posts')->cascadeOnDelete();
            $t->string('metric', 40);
            $t->unsignedBigInteger('value');
            $t->string('source', 40);
            $t->timestamp('captured_at');
            $t->timestamps();
            $t->unique(['post_id', 'metric'], 'linkedin_snapshot_metric_unique');
        });

        Schema::create('linkedin_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->unique()->constrained('businesses')->cascadeOnDelete();
            $t->boolean('automation_paused')->default(false);
            $t->foreignId('paused_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('paused_at')->nullable();
            $t->string('timezone', 64)->default('Asia/Kolkata');
            $t->boolean('utm_tracking')->default(true);
            $t->string('utm_campaign', 100)->nullable();
            $t->unsignedSmallInteger('reminder_minutes')->default(60);
            $t->timestamps();
        });

        // CRM: keep a LinkedIn profile address on leads and customers.
        foreach (['leads', 'customers'] as $table) {
            if (! Schema::hasColumn($table, 'linkedin_profile_url')) {
                Schema::table($table, fn (Blueprint $t) => $t->string('linkedin_profile_url', 300)->nullable());
            }
        }

        // CRM: LinkedIn as a built-in lead source for every business.
        if (! DB::table('lead_sources')->whereNull('business_id')->where('code', 'linkedin')->exists()) {
            DB::table('lead_sources')->insert(['business_id' => null, 'code' => 'linkedin', 'name' => 'LinkedIn', 'source_type' => 'social',
                'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }

        foreach (self::PERMISSIONS as $action => $name) {
            DB::table('permissions')->updateOrInsert(['code' => 'linkedin.'.$action], ['module' => 'LinkedIn', 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        $marketing = DB::table('roles')->where('is_system', true)->where('code', 'marketing_employee')->pluck('id');
        $grant = DB::table('permissions')->whereIn('code', ['linkedin.view', 'linkedin.create', 'linkedin.update'])->pluck('id');
        foreach ($marketing as $roleId) {
            foreach ($grant as $permissionId) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }
        $viewer = DB::table('roles')->where('is_system', true)->whereIn('code', ['viewer', 'sales_manager'])->pluck('id');
        $view = DB::table('permissions')->where('code', 'linkedin.view')->value('id');
        foreach ($viewer as $roleId) {
            DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $view]);
        }

        // Plan rules. Not attached to any plan: Super Admin decides. Without a rule the config defaults apply.
        foreach (self::FEATURES as $code => [$name, $type, $unit]) {
            if (! DB::table('features')->where('code', $code)->exists()) {
                DB::table('features')->insert(['code' => $code, 'name' => $name, 'feature_type' => $type, 'unit' => $unit, 'description' => null, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        if (Schema::hasTable('mobile_navigation_items')) {
            DB::table('mobile_navigation_items')->updateOrInsert(['code' => 'more_linkedin'], [
                'surface' => 'more', 'section' => 'Marketing', 'title' => 'LinkedIn', 'employee_title' => 'LinkedIn',
                'subtitle' => 'Connect, write, schedule and track LinkedIn posts', 'route' => '/linkedin', 'icon' => 'campaign',
                'permission_codes' => json_encode(['linkedin.view']), 'match_all_permissions' => false, 'sort_order' => 37,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mobile_navigation_items')) {
            DB::table('mobile_navigation_items')->where('code', 'more_linkedin')->delete();
        }
        $featureIds = DB::table('features')->whereIn('code', array_keys(self::FEATURES))->pluck('id');
        DB::table('plan_features')->whereIn('feature_id', $featureIds)->delete();
        DB::table('features')->whereIn('id', $featureIds)->delete();
        $permissionIds = DB::table('permissions')->where('code', 'like', 'linkedin.%')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        if (Schema::hasTable('user_permission_overrides') && Schema::hasColumn('user_permission_overrides', 'permission_id')) {
            DB::table('user_permission_overrides')->whereIn('permission_id', $permissionIds)->delete();
        }
        if (Schema::hasTable('business_role_permission_overrides') && Schema::hasColumn('business_role_permission_overrides', 'permission_id')) {
            DB::table('business_role_permission_overrides')->whereIn('permission_id', $permissionIds)->delete();
        }
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        // The lead source stays when leads already point at it, so no lead loses its source.
        $source = DB::table('lead_sources')->whereNull('business_id')->where('code', 'linkedin')->value('id');
        if ($source && ! DB::table('leads')->where('source_id', $source)->exists()) {
            DB::table('lead_sources')->where('id', $source)->delete();
        }
        foreach (['leads', 'customers'] as $table) {
            if (Schema::hasColumn($table, 'linkedin_profile_url')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('linkedin_profile_url'));
            }
        }
        foreach (['linkedin_settings', 'linkedin_analytics_snapshots', 'linkedin_publish_attempts', 'linkedin_media', 'linkedin_posts', 'linkedin_schedules', 'linkedin_destinations', 'linkedin_connections'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
