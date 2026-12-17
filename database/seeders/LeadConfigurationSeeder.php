<?php

namespace Database\Seeders;

use App\Services\Crm\LeadCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LeadConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $statusModel = new class extends Model
        {
            protected $table = 'lead_statuses';

            protected $guarded = [];

            public $timestamps = false;
        };
        // The same stages, names and order as the website and the lead screens.
        $index = 0;
        foreach (LeadCatalog::STATUSES as $code => [$name, $category, $color]) {
            $statusModel->newQuery()->updateOrCreate(
                ['business_id' => null, 'code' => $code],
                ['name' => $name, 'category' => $category, 'color' => $color, 'sort_order' => ++$index, 'is_system' => true, 'is_final' => in_array($category, ['won', 'lost'], true), 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $pipelineModel = new class extends Model
        {
            protected $table = 'lead_pipelines';

            protected $guarded = [];

            public $timestamps = false;
        };
        $stageModel = new class extends Model
        {
            protected $table = 'lead_pipeline_stages';

            protected $guarded = [];

            public $timestamps = false;
        };
        foreach (DB::table('businesses')->select('id')->cursor() as $business) {
            $pipeline = $pipelineModel->newQuery()->updateOrCreate(
                ['business_id' => $business->id, 'branch_id' => null, 'name' => 'Default Pipeline'],
                ['public_id' => (string) Str::ulid(), 'description' => null, 'is_default' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]
            );
            $stages = [['New', 10], ['Contacted', 20], ['Qualified', 40], ['Follow-up', 55], ['Proposal Sent', 70], ['Negotiation', 85], ['Converted', 100], ['Lost', 0]];
            foreach ($stages as $index => $stage) {
                $stageModel->newQuery()->updateOrCreate(
                    ['pipeline_id' => $pipeline->id, 'code' => Str::slug($stage[0], '_')],
                    ['lead_status_id' => null, 'name' => $stage[0], 'color' => null, 'sort_order' => $index + 1, 'win_probability' => $stage[1], 'is_won' => $stage[0] === 'Converted', 'is_lost' => $stage[0] === 'Lost', 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }
}
