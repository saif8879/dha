<?php

namespace App\Jobs;

use App\Models\KnowledgeDocument;
use App\Models\KnowledgeSource;
use App\Services\AI\PublicWebsiteReader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;

class ImportWebsiteKnowledge implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 50;

    public function __construct(public int $sourceId) {}

    public function handle(PublicWebsiteReader $reader): void
    {
        $source = KnowledgeSource::find($this->sourceId);
        if (! $source || $source->status !== 'queued') {
            return;
        }
        $source->update(['status' => 'processing']);
        try {
            $page = $reader->read($source->source_url);
            DB::transaction(function () use ($source, $page) {
                $source = KnowledgeSource::whereKey($source->id)->lockForUpdate()->first();
                if (! $source || $source->status !== 'processing') {
                    return;
                }
                KnowledgeDocument::create(['knowledge_source_id' => $source->id, 'business_id' => $source->business_id, 'branch_id' => $source->branch_id,
                    'title' => $page['title'], 'content' => "Source: {$page['url']}\n\n{$page['content']}", 'normalized_content' => $page['content'],
                    'language_code' => 'auto', 'approval_status' => 'pending', 'version' => 1]);
                $source->update(['title' => $page['title'], 'status' => 'pending_approval', 'checksum' => hash('sha256', $page['content']),
                    'processed_at' => now(), 'error_message' => null, 'metadata' => ['format' => 'clean_text', 'characters' => mb_strlen($page['content']), 'requires_review' => true]]);
            });
        } catch (\Throwable $e) {
            $source->update(['status' => 'failed', 'error_message' => $e instanceof RequestException ? 'Website could not be fetched. Check the public URL and try again.' : mb_substr($e->getMessage(), 0, 300)]);
        }
    }

    public function failed(?\Throwable $e): void
    {
        KnowledgeSource::whereKey($this->sourceId)->whereIn('status', ['queued', 'processing'])->update(['status' => 'failed', 'error_message' => 'Website import timed out. Please try a smaller public page.']);
    }
}
