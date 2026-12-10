<?php

namespace App\Services\AI;

use App\Models\AiModel;
use App\Models\Business;
use App\Models\BusinessAiSetting;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\KnowledgeSource;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Smalot\PdfParser\Parser as PdfParser;
use ZipArchive;

class KnowledgeFileTrainingService
{
    public function import(Business $business, User $user, UploadedFile $file, ?int $branchId = null, ?string $title = null): KnowledgeSource
    {
        $content = $this->extract($file);
        $normalized = preg_replace('/\s+/u', ' ', trim($content)) ?? trim($content);
        if (mb_strlen($normalized) < 20) {
            throw ValidationException::withMessages(['file' => ['No readable training text was found in this document.']]);
        }

        $embeddingModelId = BusinessAiSetting::query()
            ->where('business_id', $business->id)
            ->where(fn ($query) => $query->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')
            ->value('embedding_model_id')
            ?: AiModel::query()->where('model_type', 'embedding')->where('is_active', true)->value('id');
        if (! $embeddingModelId) {
            throw ValidationException::withMessages(['file' => ['Configure an active embedding model before importing training documents.']]);
        }

        $path = $file->store("knowledge/{$business->public_id}", 'local');

        return DB::transaction(function () use ($business, $user, $file, $branchId, $title, $content, $normalized, $embeddingModelId, $path) {
            $source = KnowledgeSource::create([
                'public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $branchId,
                'source_type' => 'file', 'title' => $title ?: $file->getClientOriginalName(), 'file_path' => $path,
                'mime_type' => $file->getMimeType(), 'checksum' => hash_file('sha256', $file->getRealPath()),
                'status' => 'approved', 'version' => 1, 'uploaded_by' => $user->id, 'processed_at' => now(),
                'metadata' => ['original_name' => $file->getClientOriginalName(), 'size' => $file->getSize(), 'direct_training' => true],
            ]);
            $document = KnowledgeDocument::create([
                'knowledge_source_id' => $source->id, 'business_id' => $business->id, 'branch_id' => $branchId,
                'title' => $source->title, 'content' => $content, 'normalized_content' => $normalized,
                'language_code' => 'auto', 'approval_status' => 'approved', 'approved_by' => $user->id,
                'approved_at' => now(), 'version' => 1,
            ]);
            foreach ($this->chunks($normalized) as $index => $chunk) {
                KnowledgeChunk::create([
                    'public_id' => (string) Str::ulid(), 'knowledge_document_id' => $document->id,
                    'business_id' => $business->id, 'branch_id' => $branchId, 'chunk_index' => $index,
                    'content' => $chunk, 'token_count' => (int) ceil(mb_strlen($chunk) / 4),
                    'embedding_model_id' => $embeddingModelId,
                    'metadata' => ['source_public_id' => $source->public_id, 'direct_training' => true],
                ]);
            }

            return $source->load('documents.chunks');
        });
    }

    private function extract(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (in_array($extension, ['txt', 'md', 'csv', 'json'], true)) {
            return (string) file_get_contents($file->getRealPath());
        }
        if ($extension === 'pdf') {
            try {
                return (new PdfParser)->parseFile($file->getRealPath())->getText();
            } catch (\Throwable $error) {
                throw ValidationException::withMessages([
                    'file' => ['This PDF could not be read. Upload a text-based, non-password-protected PDF.'],
                ]);
            }
        }
        if ($extension === 'docx') {
            $zip = new ZipArchive;
            if ($zip->open($file->getRealPath()) !== true) {
                return '';
            }
            $xml = $zip->getFromName('word/document.xml') ?: '';
            $zip->close();
            $xml = str_replace(['</w:p>', '</w:tr>'], ["\n", "\n"], $xml);

            return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
        }

        return '';
    }

    private function chunks(string $content, int $size = 1800, int $overlap = 200): array
    {
        $chunks = [];
        for ($offset = 0, $length = mb_strlen($content); $offset < $length; $offset += max(1, $size - $overlap)) {
            $chunk = trim(mb_substr($content, $offset, $size));
            if ($chunk !== '') {
                $chunks[] = $chunk;
            }
        }

        return $chunks;
    }
}
