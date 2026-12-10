<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obd_templates', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->unsignedBigInteger('business_id')->index();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('created_by');
            $t->string('name', 120);
            $t->text('script')->nullable();
            $t->string('audio_path');
            $t->decimal('duration_seconds', 7, 3);
            $t->string('status', 30)->default('pending_review');
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->text('review_note')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('obd_campaigns', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->unsignedBigInteger('business_id')->index();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('created_by');
            $t->unsignedBigInteger('template_id');
            $t->unsignedBigInteger('submenu_template_id')->nullable();
            $t->string('name', 120);
            $t->boolean('is_dtmf')->default(false);
            $t->date('start_date');
            $t->date('end_date');
            $t->time('start_time');
            $t->json('additional_params')->nullable();
            $t->string('provider_campaign_id')->nullable()->unique();
            $t->string('status', 30)->default('draft');
            $t->text('error')->nullable();
            $t->timestamps();
        });
        Schema::create('obd_batches', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->unsignedBigInteger('campaign_id')->index();
            $t->uuid('request_key');
            $t->string('status', 30)->default('queued');
            $t->unsignedInteger('recipient_count');
            $t->unsignedBigInteger('created_by');
            $t->timestamp('consent_confirmed_at');
            $t->text('error')->nullable();
            $t->timestamps();
            $t->unique(['campaign_id', 'request_key']);
        });
        Schema::create('obd_recipients', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('batch_id')->index();
            $t->unsignedBigInteger('campaign_id')->index();
            $t->string('phone', 15);
            $t->string('tracking_id')->nullable()->unique();
            $t->string('status', 40)->default('queued');
            $t->string('customer_status')->nullable();
            $t->string('user_input', 64)->nullable();
            $t->timestamp('call_time')->nullable();
            $t->timestamp('customer_answer_time')->nullable();
            $t->timestamp('hangup_time')->nullable();
            $t->unsignedInteger('bill_sec')->default(0);
            $t->decimal('total_credit', 14, 4)->default(0);
            $t->timestamp('dlr_received_at')->nullable();
            $t->json('additional_params')->nullable();
            $t->timestamps();
            $t->unique(['batch_id', 'phone']);
        });
        Schema::create('obd_dlr_events', function (Blueprint $t) {
            $t->id();
            $t->char('event_hash', 64)->unique();
            $t->string('tracking_id')->index();
            $t->unsignedBigInteger('campaign_id')->index();
            $t->json('payload');
            $t->timestamp('received_at');
            $t->timestamp('processed_at')->nullable();
        });
        foreach (['view', 'manage', 'approve'] as $action) {
            DB::table('permissions')->updateOrInsert(['code' => 'voice.'.$action], [
                'module' => 'voice', 'name' => ucfirst($action).' voice calling', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('mobile_navigation_items')->updateOrInsert(['code' => 'more_voice'], [
            'surface' => 'more', 'section' => 'My Work', 'title' => 'Voice Calling',
            'employee_title' => 'Voice Calling', 'subtitle' => 'Audio templates, campaigns and call reports',
            'route' => '/voice-calling', 'icon' => 'campaign', 'permission_codes' => json_encode(['voice.view']),
            'match_all_permissions' => false, 'sort_order' => 36, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('mobile_navigation_items')->where('code', 'more_voice')->delete();
        foreach (['obd_dlr_events', 'obd_recipients', 'obd_batches', 'obd_campaigns', 'obd_templates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
