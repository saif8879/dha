<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Instagram and Threads: shared social tables (one row per provider account, post, destination, message ...).
 * New tables use the social_ prefix and a provider column. The old social_accounts table is left alone:
 * several Meta Ads screens list every social_accounts row without a provider filter (see the LinkedIn migration).
 * Only new tables and new rows: nothing existing is changed or removed.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'social.view' => ['Social Media', 'View Instagram and Threads accounts, posts, messages and reports'],
        'social.create' => ['Social Media', 'Create, schedule and publish Instagram and Threads posts'],
        'social.update' => ['Social Media', 'Edit drafts and scheduled social posts'],
        'social.delete' => ['Social Media', 'Delete drafts and cancel scheduled social posts'],
        'social.manage' => ['Social Media', 'Connect and disconnect Instagram and Threads accounts and change automation'],
        'social.inbox' => ['Social Media', 'Read and answer Instagram messages and comments'],
    ];

    private const FEATURES = [
        'instagram_accounts' => ['Instagram connected accounts', 'limit', 'Instagram accounts'],
        'instagram_publishing' => ['Instagram posts per month', 'limit', 'Instagram posts / month'],
        'instagram_scheduled_posts' => ['Instagram scheduled posts', 'limit', 'scheduled Instagram posts'],
        'instagram_messaging' => ['Instagram messages and comments inbox', 'boolean', null],
        'instagram_ai_replies' => ['Instagram AI replies per month', 'limit', 'AI replies / month'],
        'instagram_analytics' => ['Instagram analytics', 'boolean', null],
        'threads_accounts' => ['Threads connected accounts', 'limit', 'Threads accounts'],
        'threads_publishing' => ['Threads posts per month', 'limit', 'Threads posts / month'],
        'threads_scheduled_posts' => ['Threads scheduled posts', 'limit', 'scheduled Threads posts'],
        'threads_analytics' => ['Threads analytics', 'boolean', null],
        'social_ai_content' => ['AI social captions and hashtags', 'boolean', null],
    ];

    private const LEAD_SOURCES = [
        'instagram_dm' => 'Instagram DM',
        'instagram_comment' => 'Instagram Comment',
        'instagram_lead_ads' => 'Instagram Lead Ads',
        'instagram_reel' => 'Instagram Reel Enquiry',
        'threads_reply' => 'Threads Reply',
        'threads_mention' => 'Threads Mention',
    ];

    public function up(): void
    {
        Schema::create('social_connections', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('provider', 20);
            $t->string('provider_user_id', 64);
            $t->string('alt_user_id', 64)->nullable();
            $t->string('username', 100)->nullable();
            $t->string('name', 200)->nullable();
            $t->text('profile_picture_url')->nullable();
            $t->string('account_type', 40)->nullable();
            $t->unsignedBigInteger('followers_count')->nullable();
            $t->unsignedBigInteger('media_count')->nullable();
            $t->text('access_token');
            $t->timestamp('expires_at')->nullable();
            $t->json('scopes')->nullable();
            $t->string('status', 30)->default('connected');
            $t->timestamp('webhook_subscribed_at')->nullable();
            $t->string('webhook_error', 500)->nullable();
            $t->timestamp('last_checked_at')->nullable();
            $t->timestamp('last_synced_at')->nullable();
            $t->timestamp('token_refreshed_at')->nullable();
            $t->string('last_error', 500)->nullable();
            $t->timestamp('expiry_warned_at')->nullable();
            $t->timestamps();
            $t->unique(['business_id', 'provider', 'provider_user_id'], 'social_connection_account_unique');
            $t->index(['provider', 'provider_user_id']);
            $t->index(['provider', 'alt_user_id']);
            $t->index(['status', 'expires_at']);
        });

        Schema::create('social_posts', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title', 150)->nullable();
            $t->text('caption')->nullable();
            $t->string('status', 30)->default('draft');
            $t->string('source', 20)->default('manual');
            $t->timestamp('scheduled_at')->nullable();
            $t->string('timezone', 64)->default('Asia/Kolkata');
            $t->timestamp('approved_at')->nullable();
            $t->char('approved_hash', 64)->nullable();
            $t->timestamp('published_at')->nullable();
            $t->string('idempotency_key', 100)->nullable();
            $t->json('metadata')->nullable();
            $t->timestamps();
            $t->unique(['business_id', 'idempotency_key'], 'social_post_idempotency_unique');
            $t->index(['status', 'scheduled_at']);
            $t->index(['business_id', 'status']);
        });

        Schema::create('social_media', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('post_id')->constrained('social_posts')->cascadeOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('kind', 20);
            $t->string('role', 20)->default('item');
            $t->string('disk', 30);
            $t->string('path', 500);
            $t->string('original_name', 200)->nullable();
            $t->string('mime', 100);
            $t->unsignedBigInteger('size_bytes');
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->decimal('duration_seconds', 8, 2)->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['post_id', 'sort_order']);
        });

        Schema::create('social_post_destinations', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('post_id')->constrained('social_posts')->cascadeOnDelete();
            $t->foreignId('connection_id')->nullable()->constrained('social_connections')->nullOnDelete();
            $t->string('provider', 20);
            $t->string('format', 20);
            $t->text('caption')->nullable();
            $t->json('options')->nullable();
            $t->string('status', 30)->default('pending');
            $t->string('container_id', 64)->nullable();
            $t->json('child_container_ids')->nullable();
            $t->timestamp('container_created_at')->nullable();
            $t->timestamp('publish_requested_at')->nullable();
            $t->string('provider_post_id', 64)->nullable();
            $t->text('permalink')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('next_attempt_at')->nullable();
            $t->string('error_code', 60)->nullable();
            $t->string('last_error', 500)->nullable();
            $t->json('metadata')->nullable();
            $t->timestamps();
            $t->unique(['post_id', 'connection_id', 'format'], 'social_destination_unique');
            $t->index(['status', 'next_attempt_at']);
            $t->index(['connection_id', 'provider_post_id']);
        });

        Schema::create('social_publish_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('destination_id')->constrained('social_post_destinations')->cascadeOnDelete();
            $t->unsignedSmallInteger('attempt');
            $t->string('stage', 30);
            $t->string('outcome', 30);
            $t->unsignedSmallInteger('http_status')->nullable();
            $t->string('error_code', 60)->nullable();
            $t->string('message', 500)->nullable();
            $t->json('response')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['destination_id', 'attempt']);
        });

        Schema::create('social_conversations', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('connection_id')->constrained('social_connections')->cascadeOnDelete();
            $t->string('provider', 20);
            $t->string('channel', 30);
            $t->string('participant_id', 64);
            $t->string('participant_username', 100)->nullable();
            $t->string('participant_name', 200)->nullable();
            $t->text('participant_picture_url')->nullable();
            $t->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('handling_mode', 20)->default('ai');
            $t->boolean('ai_enabled')->default(true);
            $t->string('status', 20)->default('open');
            $t->unsignedInteger('unread_count')->default(0);
            $t->json('tags')->nullable();
            $t->timestamp('last_message_at')->nullable();
            $t->timestamp('last_inbound_at')->nullable();
            $t->timestamp('human_takeover_at')->nullable();
            $t->text('ai_summary')->nullable();
            $t->timestamps();
            $t->unique(['connection_id', 'participant_id'], 'social_conversation_participant_unique');
            $t->index(['business_id', 'status', 'last_message_at']);
        });

        Schema::create('social_messages', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('conversation_id')->constrained('social_conversations')->cascadeOnDelete();
            $t->string('provider_message_id', 191)->nullable();
            $t->string('direction', 10);
            $t->string('sender_type', 20);
            $t->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('message_type', 20)->default('text');
            $t->text('text')->nullable();
            $t->json('attachments')->nullable();
            $t->string('status', 20)->default('received');
            $t->string('error', 500)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
            $t->unique(['conversation_id', 'provider_message_id'], 'social_message_provider_unique');
            $t->index(['conversation_id', 'id']);
        });

        Schema::create('social_conversation_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained('social_conversations')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('social_comments', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('connection_id')->constrained('social_connections')->cascadeOnDelete();
            $t->string('provider', 20);
            $t->string('provider_comment_id', 64);
            $t->string('provider_media_id', 64)->nullable();
            $t->string('parent_provider_id', 64)->nullable();
            $t->string('kind', 20)->default('comment');
            $t->string('media_product_type', 20)->nullable();
            $t->text('media_permalink')->nullable();
            $t->string('author_id', 64)->nullable();
            $t->string('author_username', 100)->nullable();
            $t->text('text')->nullable();
            $t->timestamp('commented_at')->nullable();
            $t->boolean('is_own')->default(false);
            $t->boolean('hidden')->default(false);
            $t->string('status', 20)->default('new');
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $t->timestamp('replied_at')->nullable();
            $t->text('reply_text')->nullable();
            $t->string('reply_provider_id', 64)->nullable();
            $t->timestamp('private_reply_sent_at')->nullable();
            $t->foreignId('automation_rule_id')->nullable();
            $t->timestamps();
            $t->unique(['connection_id', 'provider_comment_id'], 'social_comment_provider_unique');
            $t->index(['business_id', 'provider', 'status']);
            $t->index(['connection_id', 'provider_media_id']);
        });

        Schema::create('social_automation_rules', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('connection_id')->nullable()->constrained('social_connections')->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('provider', 20);
            $t->string('trigger', 30);
            $t->json('keywords')->nullable();
            $t->string('match_type', 20)->default('contains');
            $t->string('action', 30);
            $t->text('response_text')->nullable();
            $t->text('comment_reply_text')->nullable();
            $t->boolean('create_lead')->default(true);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('times_used')->default(0);
            $t->timestamps();
            $t->index(['business_id', 'provider', 'trigger', 'is_active']);
        });

        Schema::create('social_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->string('provider', 20);
            $t->json('settings');
            $t->timestamps();
            $t->unique(['business_id', 'provider']);
        });

        Schema::create('social_webhook_events', function (Blueprint $t) {
            $t->id();
            $t->string('provider', 20);
            $t->char('event_key', 64)->unique();
            $t->string('account_id', 64)->nullable();
            $t->string('field', 40)->nullable();
            $t->json('payload');
            $t->string('status', 20)->default('received');
            $t->string('error', 500)->nullable();
            $t->timestamp('received_at')->useCurrent();
            $t->timestamp('processed_at')->nullable();
            $t->index(['provider', 'status', 'received_at']);
        });

        Schema::create('social_analytics_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('connection_id')->constrained('social_connections')->cascadeOnDelete();
            $t->foreignId('destination_id')->nullable()->constrained('social_post_destinations')->cascadeOnDelete();
            $t->string('provider', 20);
            $t->string('scope', 20);
            $t->string('provider_media_id', 64)->nullable();
            $t->date('captured_on');
            $t->json('metrics');
            $t->timestamp('captured_at');
            $t->timestamps();
            $t->unique(['connection_id', 'scope', 'provider_media_id', 'captured_on'], 'social_snapshot_unique');
            $t->index(['business_id', 'provider', 'captured_on']);
        });

        Schema::create('social_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('provider', 20);
            $t->string('action', 60);
            $t->string('subject_type', 40)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('details')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['business_id', 'created_at']);
            $t->index(['provider', 'action']);
        });

        // CRM: built-in lead sources for every business.
        foreach (self::LEAD_SOURCES as $code => $name) {
            if (! DB::table('lead_sources')->whereNull('business_id')->where('code', $code)->exists()) {
                DB::table('lead_sources')->insert(['business_id' => null, 'code' => $code, 'name' => $name, 'source_type' => 'social',
                    'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        foreach (['leads', 'customers'] as $table) {
            foreach (['instagram_username' => 100, 'threads_username' => 100] as $column => $length) {
                if (Schema::hasTable($table) && ! Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $t) => $t->string($column, $length)->nullable());
                }
            }
        }

        foreach (self::PERMISSIONS as $code => [$module, $name]) {
            DB::table('permissions')->updateOrInsert(['code' => $code], ['module' => $module, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        $marketing = DB::table('roles')->where('is_system', true)->where('code', 'marketing_employee')->pluck('id');
        $grant = DB::table('permissions')->whereIn('code', ['social.view', 'social.create', 'social.update', 'social.inbox'])->pluck('id');
        foreach ($marketing as $roleId) {
            foreach ($grant as $permissionId) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }
        $sales = DB::table('roles')->where('is_system', true)->whereIn('code', ['sales_manager', 'sales_employee'])->pluck('id');
        $inbox = DB::table('permissions')->whereIn('code', ['social.view', 'social.inbox'])->pluck('id');
        foreach ($sales as $roleId) {
            foreach ($inbox as $permissionId) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }
        $viewer = DB::table('roles')->where('is_system', true)->where('code', 'viewer')->pluck('id');
        $view = DB::table('permissions')->where('code', 'social.view')->value('id');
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
            foreach ([
                'more_instagram' => ['Instagram', 'Posts, Reels, messages and comments', '/instagram', 'photo_camera', 38],
                'more_threads' => ['Threads', 'Write, schedule and track Threads posts', '/threads', 'forum', 39],
            ] as $code => [$title, $subtitle, $route, $icon, $sort]) {
                DB::table('mobile_navigation_items')->updateOrInsert(['code' => $code], [
                    'surface' => 'more', 'section' => 'Marketing', 'title' => $title, 'employee_title' => $title,
                    'subtitle' => $subtitle, 'route' => $route, 'icon' => $icon,
                    'permission_codes' => json_encode(['social.view']), 'match_all_permissions' => false, 'sort_order' => $sort,
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mobile_navigation_items')) {
            DB::table('mobile_navigation_items')->whereIn('code', ['more_instagram', 'more_threads'])->delete();
        }
        $featureIds = DB::table('features')->whereIn('code', array_keys(self::FEATURES))->pluck('id');
        DB::table('plan_features')->whereIn('feature_id', $featureIds)->delete();
        DB::table('features')->whereIn('id', $featureIds)->delete();
        $permissionIds = DB::table('permissions')->whereIn('code', array_keys(self::PERMISSIONS))->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        foreach (['user_permission_overrides', 'business_role_permission_overrides'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'permission_id')) {
                DB::table($table)->whereIn('permission_id', $permissionIds)->delete();
            }
        }
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        // A lead source stays when leads already point at it, so no lead loses its source.
        foreach (array_keys(self::LEAD_SOURCES) as $code) {
            $source = DB::table('lead_sources')->whereNull('business_id')->where('code', $code)->value('id');
            if ($source && ! DB::table('leads')->where('source_id', $source)->exists()) {
                DB::table('lead_sources')->where('id', $source)->delete();
            }
        }
        foreach (['leads', 'customers'] as $table) {
            foreach (['instagram_username', 'threads_username'] as $column) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropColumn($column));
                }
            }
        }
        foreach (['social_audit_logs', 'social_analytics_snapshots', 'social_webhook_events', 'social_settings', 'social_automation_rules', 'social_comments',
            'social_conversation_notes', 'social_messages', 'social_conversations', 'social_publish_attempts', 'social_post_destinations', 'social_media',
            'social_posts', 'social_connections'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
