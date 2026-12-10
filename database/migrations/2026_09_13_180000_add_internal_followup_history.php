<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_followups', function (Blueprint $t) {
            $t->unsignedBigInteger('rescheduled_from_id')->nullable()->unique();
            $t->timestamp('rescheduled_at')->nullable();
            $t->text('result_note')->nullable();
            $t->unsignedSmallInteger('reminder_minutes')->default(15);
            $t->timestamp('reminder_at')->nullable()->index();
            $t->string('request_key', 64)->nullable();
            $t->unique(['created_by', 'request_key']);
        });
        DB::table('permissions')->insertOrIgnore(['module' => 'leads', 'code' => 'leads.followups', 'name' => 'Schedule and complete lead follow-ups', 'created_at' => now(), 'updated_at' => now()]);
        $permission = DB::table('permissions')->where('code', 'leads.followups')->value('id');
        foreach (DB::table('roles')->where('is_system', true)->whereIn('code', ['business_owner', 'business_admin', 'branch_manager', 'sales_manager', 'sales_employee', 'support_employee', 'marketing_employee'])->pluck('id') as $role) {
            DB::table('permission_role')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('lead_followups')->whereIn('status', ['pending', 'scheduled'])->whereNotNull('scheduled_at')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $f) {
                DB::table('lead_followups')->where('id', $f->id)->update(['reminder_at' => Carbon::parse($f->scheduled_at)->subMinutes(15)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('lead_followups', function (Blueprint $t) {
            $t->dropUnique(['rescheduled_from_id']);
            $t->dropUnique(['created_by', 'request_key']);
            $t->dropIndex(['reminder_at']);
            $t->dropColumn(['rescheduled_from_id', 'rescheduled_at', 'result_note', 'reminder_minutes', 'reminder_at', 'request_key']);
        });
    }
};
