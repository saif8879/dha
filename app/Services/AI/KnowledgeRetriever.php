<?php

namespace App\Services\AI;

use App\Models\KnowledgeChunk;
use Illuminate\Support\Collection;

class KnowledgeRetriever
{
    public function search(int $businessId, ?int $branchId, string $query, int $limit = 6): Collection
    {
        $terms = self::terms($query);
        if ($terms->isEmpty()) {
            return collect();
        }

        return KnowledgeChunk::query()->with('knowledgeDocument.knowledgeSource')->where('business_id', $businessId)
            ->where(fn ($q) => $q->whereNull('branch_id')->when($branchId, fn ($q) => $q->orWhere('branch_id', $branchId)))
            // A removed source (also an older version of the training) must no longer be used in answers.
            ->whereHas('knowledgeDocument', fn ($q) => $q->where('approval_status', 'approved')->whereHas('knowledgeSource'))
            ->get()->map(function ($chunk) use ($terms) {
                $chunk->relevance_score = self::score($chunk->content, $terms);
                $chunk->source_label = $chunk->knowledgeDocument?->knowledgeSource?->title ?: $chunk->knowledgeDocument?->title;

                return $chunk;
            })->filter(fn ($c) => $c->relevance_score > 0)->sortByDesc('relevance_score')->take($limit)->values();
    }

    public static function terms(string $query): Collection
    {
        return collect(preg_split('/[^\pL\pN]+/u', mb_strtolower($query)))->filter(fn ($t) => mb_strlen($t) >= 3)->unique()->take(12)->values();
    }

    public static function score(string $content, Collection $terms): float
    {
        $text = mb_strtolower($content);

        return (float) min(1, $terms->sum(fn ($term) => substr_count($text, $term)) / max(1, $terms->count()));
    }
}
