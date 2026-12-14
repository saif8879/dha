<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Content projects, prompts and files were saved without a time, and finished projects stayed "active".
 * The AI run behind each prompt has the real time and the files show the real result.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['content_prompts', 'generated_assets'] as $table) {
            DB::table($table)->whereNull('created_at')->whereNotNull('ai_generation_id')->select('id', 'ai_generation_id')->chunkById(200, function ($rows) use ($table): void {
                $times = DB::table('ai_generations')->whereIn('id', $rows->pluck('ai_generation_id'))->pluck('created_at', 'id');
                foreach ($rows as $row) {
                    if ($time = $times[$row->ai_generation_id] ?? null) {
                        DB::table($table)->where('id', $row->id)->update(['created_at' => $time, 'updated_at' => $time]);
                    }
                }
            });
        }
        DB::table('content_projects')->where(fn ($q) => $q->whereNull('created_at')->orWhereIn('status', ['active', 'processing']))->select('id', 'status', 'created_at')->chunkById(200, function ($projects): void {
            $times = DB::table('content_prompts')->whereIn('content_project_id', $projects->pluck('id'))->groupBy('content_project_id')->selectRaw('content_project_id, MIN(created_at) as first')->pluck('first', 'content_project_id');
            $files = DB::table('generated_assets')->whereIn('content_project_id', $projects->pluck('id'))->get(['content_project_id', 'status'])->groupBy('content_project_id');
            foreach ($projects as $project) {
                $statuses = $files->get($project->id, collect())->pluck('status');
                $changes = [];
                if (in_array($project->status, ['active', 'processing'], true)) {
                    $changes['status'] = match (true) {
                        $statuses->contains('ready') => 'completed',
                        $statuses->contains('processing') => 'processing',
                        $statuses->isNotEmpty() => 'failed',
                        // A prompt without a file is finished work. Anything else is left as it is.
                        $times->has($project->id) => 'prompt_ready',
                        default => $project->status,
                    };
                }
                if ($project->created_at === null && ($time = $times[$project->id] ?? null)) {
                    $changes += ['created_at' => $time, 'updated_at' => $time];
                }
                if ($changes) {
                    DB::table('content_projects')->where('id', $project->id)->update($changes);
                }
            }
        });
    }

    /** The earlier empty times and unfinished statuses were wrong, so they are not brought back. */
    public function down(): void {}
};
