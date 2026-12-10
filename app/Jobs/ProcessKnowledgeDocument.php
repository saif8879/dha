<?php

namespace App\Jobs;

use App\Models\AiModel;
use App\Models\BusinessAiSetting;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\KnowledgeSource;
use App\Services\AI\DocumentTextExtractor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProcessKnowledgeDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public function __construct(public readonly int $sourceId) {}

    public function handle(DocumentTextExtractor $extractor): void
    {
        $source = KnowledgeSource::findOrFail($this->sourceId);
        try {
            $path = Storage::disk('local')->path($source->file_path);
            $name = data_get($source->metadata, 'original_name', $source->title);
            $content = $extractor->extract($path, $source->mime_type, $name, 500000);
            if (mb_strlen($content) < 20) {
                throw new RuntimeException('No readable text found. Upload a text-based, non-password-protected PDF, DOCX or TXT file.');
            }
            $embeddingId = BusinessAiSetting::where('business_id', $source->business_id)->where(fn ($q) => $q->where('branch_id', $source->branch_id)->orWhereNull('branch_id'))->orderByRaw('branch_id IS NULL')->value('embedding_model_id') ?: AiModel::where('model_type', 'embedding')->where('is_active', true)->value('id');
            if (! $embeddingId) {
                throw new RuntimeException('Configure an active embedding model before uploading documents.');
            }
            DB::transaction(function () use ($source, $content, $embeddingId) {
                $document = KnowledgeDocument::create(['knowledge_source_id' => $source->id, 'business_id' => $source->business_id, 'branch_id' => $source->branch_id, 'title' => $source->title, 'content' => $content, 'normalized_content' => $content, 'language_code' => 'auto', 'approval_status' => 'approved', 'approved_by' => $source->uploaded_by, 'approved_at' => now(), 'version' => $source->version]);
                $index = 0;
                for ($offset = 0,$length = mb_strlen($content); $offset < $length; $offset += 1600) {
                    $chunk = trim(mb_substr($content, $offset, 1800));
                    if ($chunk === '') {
                        continue;
                    }KnowledgeChunk::create(['public_id' => (string) Str::ulid(), 'knowledge_document_id' => $document->id, 'business_id' => $source->business_id, 'branch_id' => $source->branch_id, 'chunk_index' => $index++, 'content' => $chunk, 'token_count' => (int) ceil(mb_strlen($chunk) / 4), 'embedding_model_id' => $embeddingId, 'metadata' => ['source_public_id' => $source->public_id, 'queued_upload' => true]]);
                }
                $source->update(['status' => 'approved', 'processed_at' => now(), 'error_message' => null, 'metadata' => array_merge($source->metadata ?: [], ['chunks' => $index, 'processing' => 'complete'])]);
            });
        } catch (\Throwable $error) {
            $source->update(['status' => 'failed', 'error_message' => Str::limit($error->getMessage(), 2000), 'processed_at' => now(), 'metadata' => array_merge($source->metadata ?: [], ['processing' => 'failed'])]);
            throw $error;
        }
    }
}
