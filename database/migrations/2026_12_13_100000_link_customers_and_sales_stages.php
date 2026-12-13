<?php

use App\Services\Crm\CustomerLinkService;
use App\Services\Crm\LeadLifecycleService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([['contacted', 'Customer Contacted', '#0E8E8C', 2], ['proposal_shared', 'Proposal Shared', '#D97706', 5]] as [$code, $name, $color, $order]) {
            if (! DB::table('lead_statuses')->whereNull('business_id')->where('code', $code)->exists()) {
                DB::table('lead_statuses')->insert([
                    'business_id' => null, 'code' => $code, 'name' => $name, 'category' => 'open', 'color' => $color,
                    'sort_order' => $order, 'is_system' => true, 'is_final' => false, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        foreach (LeadLifecycleService::SALES_STAGES as $code => [$name, , , $status]) {
            $statusId = DB::table('lead_statuses')->whereNull('business_id')->where('code', $status)->value('id');
            // Only stages that still have the old default name are renamed. A name chosen by a business is kept.
            DB::table('lead_pipeline_stages')->where('code', $code)->whereIn('name', ['Contacted', 'Proposal Sent'])->update(['name' => $name, 'updated_at' => now()]);
            DB::table('lead_pipeline_stages')->where('code', $code)->whereNull('lead_status_id')->update(['lead_status_id' => $statusId]);
        }
        $lifecycle = app(LeadLifecycleService::class);
        foreach (DB::table('lead_pipelines')->orderBy('id')->pluck('id') as $pipelineId) {
            $lifecycle->ensureSalesStages((int) $pipelineId);
        }
        // Existing leads and chats get their customer. Leads that are already closed lose their open reminders.
        DB::table('leads')->whereNull('deleted_at')->select('id')->orderBy('id')
            ->chunkById(200, fn ($rows) => $rows->each(fn ($row) => $lifecycle->sync((int) $row->id)));
        $customers = app(CustomerLinkService::class);
        DB::table('whatsapp_contacts')->whereNull('customer_id')->select('id')->orderBy('id')
            ->chunkById(200, fn ($rows) => $rows->each(fn ($row) => $customers->linkContact((int) $row->id)));
    }

    public function down(): void
    {
        // Customers may have been edited since, and leads may use the new stages, so nothing is removed.
    }
};
