<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AI Calling on top of the HSPSMS voice broadcast: AI-written scripts turned into recordings, keypress
 * meanings per campaign, audiences from the CRM, scheduled and retried sends, call outcomes, a do-not-call
 * list and AI campaign insights.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obd_templates', function (Blueprint $t) {
            $t->string('source', 20)->default('upload')->after('status'); // upload | ai_voice
            $t->string('voice', 60)->nullable()->after('source');
            $t->string('language', 12)->nullable()->after('voice');
            $t->unsignedBigInteger('ai_generation_id')->nullable()->after('language');
        });
        Schema::table('obd_campaigns', function (Blueprint $t) {
            $t->text('description')->nullable()->after('name');
            $t->string('goal', 40)->nullable()->after('description');
            $t->json('key_actions')->nullable()->after('additional_params');
            $t->unsignedTinyInteger('retry_max_attempts')->default(1)->after('key_actions');
            $t->unsignedSmallInteger('retry_after_minutes')->default(60)->after('retry_max_attempts');
            $t->json('ai_insights')->nullable()->after('error');
            $t->timestamp('ai_insights_at')->nullable()->after('ai_insights');
        });
        Schema::table('obd_batches', function (Blueprint $t) {
            $t->string('kind', 20)->default('manual')->after('status'); // manual | scheduled | retry
            $t->timestamp('scheduled_at')->nullable()->after('kind');
            $t->json('audience')->nullable()->after('scheduled_at');
            $t->unsignedInteger('skipped_count')->default(0)->after('recipient_count');
            $t->index(['status', 'scheduled_at'], 'idx_obd_batches_status_scheduled_at');
        });
        Schema::table('obd_recipients', function (Blueprint $t) {
            $t->string('name', 120)->nullable()->after('phone');
            $t->unsignedBigInteger('customer_id')->nullable()->after('name');
            $t->unsignedBigInteger('lead_id')->nullable()->after('customer_id');
            $t->unsignedTinyInteger('attempt')->default(1)->after('lead_id');
            $t->unsignedBigInteger('retry_of_id')->nullable()->after('attempt');
            $t->string('outcome', 30)->nullable()->after('user_input');
            $t->timestamp('retried_at')->nullable()->after('dlr_received_at');
            $t->index(['campaign_id', 'status'], 'idx_obd_recipients_campaign_id_status');
            $t->index(['campaign_id', 'outcome'], 'idx_obd_recipients_campaign_id_outcome');
            $t->index('updated_at', 'idx_obd_recipients_updated_at');
        });
        Schema::create('obd_do_not_call', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('phone', 15);
            $t->string('source', 30); // keypress | manual | import
            $t->string('note', 250)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->unique(['business_id', 'phone'], 'uq_obd_do_not_call_business_id_phone');
        });
        DB::table('mobile_navigation_items')->where('code', 'more_voice')->update([
            'title' => 'AI Calling', 'employee_title' => 'AI Calling',
            'subtitle' => 'AI voice campaigns, call outcomes and reports', 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('obd_do_not_call');
        Schema::table('obd_recipients', function (Blueprint $t) {
            $t->dropIndex('idx_obd_recipients_campaign_id_status');
            $t->dropIndex('idx_obd_recipients_campaign_id_outcome');
            $t->dropIndex('idx_obd_recipients_updated_at');
            $t->dropColumn(['name', 'customer_id', 'lead_id', 'attempt', 'retry_of_id', 'outcome', 'retried_at']);
        });
        Schema::table('obd_batches', function (Blueprint $t) {
            $t->dropIndex('idx_obd_batches_status_scheduled_at');
            $t->dropColumn(['kind', 'scheduled_at', 'audience', 'skipped_count']);
        });
        Schema::table('obd_campaigns', function (Blueprint $t) {
            $t->dropColumn(['description', 'goal', 'key_actions', 'retry_max_attempts', 'retry_after_minutes', 'ai_insights', 'ai_insights_at']);
        });
        Schema::table('obd_templates', function (Blueprint $t) {
            $t->dropColumn(['source', 'voice', 'language', 'ai_generation_id']);
        });
    }
};
