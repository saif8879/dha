<?php

namespace App\Services\AI;

use App\Models\KnowledgeChunk;
use Illuminate\Support\Collection;

class KnowledgeRetriever
{
    public function search(int $businessId, ?int $branchId, string $query, int $limit = 6): Collection
    {
        $terms = collect(preg_split('/[^\pL\pN]+/u', mb_strtolower($query)))->filter(fn ($t) => mb_strlen($t) >= 3)->unique()->take(12);
        if ($terms->isEmpty()) {
            return collect();
        }

        return KnowledgeChunk::query()->where('business_id', $businessId)->where(fn ($q) => $q->whereNull('branch_id')->when($branchId, fn ($q) => $q->orWhere('branch_id', $branchId)))->whereHas('knowledgeDocument', fn ($q) => $q->where('approval_status', 'approved'))->get()->map(function ($chunk) use ($terms) {
            $text = mb_strtolower($chunk->content);
            $hits = $terms->sum(fn ($term) => substr_count($text, $term));
            $chunk->relevance_score = min(1, $hits / max(1, $terms->count()));

            return $chunk;
        })->filter(fn ($c) => $c->relevance_score > 0)->sortByDesc('relevance_score')->take($limit)->values();
    }
}
