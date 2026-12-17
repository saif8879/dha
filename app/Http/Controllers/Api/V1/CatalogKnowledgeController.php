<?php

namespace App\Http\Controllers\Api\V1;

use App\AI\AiProviderManager;
use App\AI\Data\ChatRequest;
use App\Http\Controllers\Controller;
use App\Models\BusinessAiSetting;
use App\Models\AiGeneration;
use App\Models\AiGenerationContent;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CatalogKnowledgeController extends Controller
{
    public function __construct(private readonly AiProviderManager $providers) {}

    public function products(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $query = DB::table('catalog_products as products')
            ->leftJoin('branches', 'branches.id', '=', 'products.branch_id')
            ->where('products.business_id', $business->id)->whereNull('products.deleted_at')
            ->when($request->filled('branch_id'), function ($q) use ($request, $business) {
                $branch = $this->branchId($business->id, $request->input('branch_id'));
                $q->where(fn ($scope) => $scope->whereNull('products.branch_id')->orWhere('products.branch_id', $branch));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('products.status', $request->input('status')))
            ->when($request->filled('category'), fn ($q) => $q->where('products.category', $request->input('category')))
            ->when($request->filled('search'), function ($q) use ($request) {
                // Any letter case: "qa-test-001" finds "QA-TEST-001" on PostgreSQL too.
                $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], mb_strtolower(trim((string) $request->input('search')))).'%';
                $q->where(fn ($search) => $search->whereRaw('LOWER(products.name) LIKE ?', [$term])->orWhereRaw("LOWER(COALESCE(products.sku, '')) LIKE ?", [$term])->orWhereRaw("LOWER(COALESCE(products.description, '')) LIKE ?", [$term]));
            })
            ->select('products.*', 'branches.public_id as branch_public_id', 'branches.name as branch_name')
            ->orderBy('products.name');
        $rows = $query->paginate(max(1, min(100, $request->integer('limit', 50))));

        return ApiResponse::success(collect($rows->items())->map(fn ($row) => $this->productData($row))->values(), 'Products loaded', 200, [
            'pagination' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()],
            'filters' => ['categories' => DB::table('catalog_products')->where('business_id', $business->id)->whereNull('deleted_at')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->values()],
        ]);
    }

    public function createProduct(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $this->validateProduct($request);
        $image = $this->storeProductImage($request, $business->id);
        try {
            $id = DB::table('catalog_products')->insertGetId(array_merge([
                'public_id' => (string) Str::ulid(), 'business_id' => $business->id,
                'branch_id' => $this->branchId($business->id, $data['branch_id'] ?? null),
                'name' => $data['name'], 'sku' => $data['sku'] ?? null, 'category' => $data['category'] ?? null,
                'description' => $data['description'] ?? null, 'price_minor' => $data['price_minor'],
                'currency' => Str::upper($data['currency'] ?? $business->currency_code ?? 'INR'),
                'discount_rule' => $data['discount_rule'] ?? null, 'features' => json_encode($data['features'] ?? []),
                'stock_quantity' => $data['stock_quantity'] ?? null, 'status' => $data['status'] ?? 'active',
                'metadata' => json_encode($data['metadata'] ?? []), 'created_by' => $request->user()->id,
                'created_at' => now(), 'updated_at' => now(),
            ], $image));
        } catch (\Throwable $error) {
            $this->deleteProductImage($image);
            throw $error;
        }

        return ApiResponse::success($this->product($business->id, DB::table('catalog_products')->where('id', $id)->value('public_id')), 'Product created', 201);
    }

    public function updateProduct(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $row = $this->product($business->id, $request->route('product'), true);
        $data = $this->validateProduct($request);
        $replaceImage = $request->hasFile('image');
        $removeImage = $request->boolean('remove_image') && ! $replaceImage;
        $image = $replaceImage ? $this->storeProductImage($request, $business->id) : [];
        $imageChanges = $removeImage ? $this->emptyProductImage() : $image;
        try {
            DB::table('catalog_products')->where('id', $row->id)->update(array_merge([
                'branch_id' => $this->branchId($business->id, $data['branch_id'] ?? null),
                'name' => $data['name'], 'sku' => $data['sku'] ?? null, 'category' => $data['category'] ?? null,
                'description' => $data['description'] ?? null, 'price_minor' => $data['price_minor'],
                'currency' => Str::upper($data['currency'] ?? 'INR'), 'discount_rule' => $data['discount_rule'] ?? null,
                'features' => json_encode($data['features'] ?? []), 'stock_quantity' => $data['stock_quantity'] ?? null,
                'status' => $data['status'] ?? 'active', 'metadata' => json_encode($data['metadata'] ?? []),
                'updated_by' => $request->user()->id, 'updated_at' => now(),
            ], $imageChanges));
        } catch (\Throwable $error) {
            $this->deleteProductImage($image);
            throw $error;
        }
        if ($replaceImage || $removeImage) {
            $this->deleteProductImage($row);
        }

        return ApiResponse::success($this->product($business->id, $request->route('product')), 'Product updated');
    }

    public function deleteProduct(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $row = $this->product($business->id, $request->route('product'), true);
        DB::table('catalog_products')->where('id', $row->id)->update(['deleted_at' => now(), 'updated_by' => $request->user()->id, 'updated_at' => now()]);
        $this->deleteProductImage($row);

        return response()->noContent();
    }

    public function qaEntries(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $rows = DB::table('business_qa_entries as qa')->leftJoin('branches', 'branches.id', '=', 'qa.branch_id')
            ->where('qa.business_id', $business->id)->whereNull('qa.deleted_at')
            ->when($request->filled('branch_id'), function ($q) use ($request, $business) {
                $branch = $this->branchId($business->id, $request->input('branch_id'));
                $q->where(fn ($scope) => $scope->whereNull('qa.branch_id')->orWhere('qa.branch_id', $branch));
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $request->input('search')).'%';
                $q->where(fn ($search) => $search->where('qa.question', 'like', $term)->orWhere('qa.current_answer', 'like', $term));
            })
            ->select('qa.*', 'branches.public_id as branch_public_id', 'branches.name as branch_name')
            ->orderBy('qa.created_at')->get();

        return ApiResponse::success($rows->map(fn ($row) => $this->qaData($row))->values(), 'Business Q&A loaded');
    }

    public function createQa(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate(['question' => 'required|string|max:5000', 'answer' => 'nullable|string|max:20000', 'branch_id' => 'nullable|string|max:26']);
        $history = filled($data['answer'] ?? null) ? [['answer' => $data['answer'], 'edited_at' => now()->toIso8601String(), 'edited_by' => $request->user()->id]] : [];
        $id = DB::table('business_qa_entries')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $business->id,
            'branch_id' => $this->branchId($business->id, $data['branch_id'] ?? null),
            'question' => $data['question'], 'current_answer' => $data['answer'] ?? null,
            'answer_history' => json_encode($history), 'status' => 'active', 'created_by' => $request->user()->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return ApiResponse::success($this->qa($business->id, DB::table('business_qa_entries')->where('id', $id)->value('public_id')), 'Q&A created', 201);
    }

    public function updateQa(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $row = $this->qa($business->id, $request->route('entry'), true);
        $data = $request->validate(['question' => 'sometimes|required|string|max:5000', 'answer' => 'required|string|max:20000']);
        $history = json_decode($row->answer_history ?: '[]', true) ?: [];
        $history[] = ['answer' => $data['answer'], 'edited_at' => now()->toIso8601String(), 'edited_by' => $request->user()->id];
        DB::table('business_qa_entries')->where('id', $row->id)->update([
            'question' => $data['question'] ?? $row->question, 'current_answer' => $data['answer'],
            'answer_history' => json_encode(array_slice($history, -50)), 'updated_by' => $request->user()->id, 'updated_at' => now(),
        ]);

        return ApiResponse::success($this->qa($business->id, $request->route('entry')), 'Answer updated');
    }

    public function suggestAnswer(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate(['question' => 'required|string|max:5000', 'branch_id' => 'nullable|string|max:26']);
        $branchId = $this->branchId($business->id, $data['branch_id'] ?? null);
        $past = DB::table('business_qa_entries')->where('business_id', $business->id)->whereNull('deleted_at')
            ->whereNotNull('current_answer')->where(fn ($q) => $q->whereNull('branch_id')->when($branchId, fn ($scope) => $scope->orWhere('branch_id', $branchId)))
            ->latest('updated_at')->limit(20)->get(['question', 'current_answer']);
        $fallback = $past->first()?->current_answer ?? 'I do not have an approved answer yet. Please add the correct business response.';
        $answer = $fallback;
        $source = 'history';
        try {
            $settings = BusinessAiSetting::where('business_id', $business->id)->where(fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))->orderByRaw('branch_id IS NULL')->first();
            $model = $settings?->chatModel()->with('provider')->first();
            if ($settings && $model && $this->providers->configured($model->provider->code)) {
                $context = $past->map(fn ($item) => "Q: {$item->question}\nA: {$item->current_answer}")->implode("\n\n");
                $prompt = "Answer as {$business->name}. Use only the approved past Q&A below. If the answer is not supported, clearly say it needs business confirmation. Return only the suggested answer.\n\n{$context}";
                $messages = [['role' => 'user', 'content' => $data['question']]];
                $generation = AiGeneration::create([
                    'public_id' => (string) Str::ulid(),
                    'business_id' => $business->id,
                    'branch_id' => $branchId,
                    'user_id' => $request->user()->id,
                    'provider_id' => $model->provider_id,
                    'model_id' => $model->id,
                    'generation_type' => 'business_qa_suggestion',
                    'prompt_hash' => hash('sha256', $prompt.json_encode($messages)),
                    'status' => 'processing',
                    'request_metadata' => ['prompt' => $prompt, 'messages' => $messages],
                ]);
                try {
                    $result = $this->providers->driver($model->provider->code)->chat(new ChatRequest($model->code, $prompt, $messages, (float) $settings->temperature, (int) $settings->max_output_tokens));
                    $cost = (int) ceil(($result->inputTokens * (int) $model->input_cost_units + $result->outputTokens * (int) $model->output_cost_units) / 1_000_000);
                    $generation->update([
                        'input_tokens' => $result->inputTokens,
                        'output_tokens' => $result->outputTokens,
                        'provider_cost_minor' => $cost,
                        'currency' => 'INR',
                        'status' => 'completed',
                        'latency_ms' => $result->latencyMs,
                        'response_metadata' => $result->metadata,
                    ]);
                    AiGenerationContent::create(['ai_generation_id' => $generation->id, 'content_type' => 'text', 'content' => $result->text]);
                } catch (\Throwable $error) {
                    $generation->update(['status' => 'failed', 'error_code' => class_basename($error), 'response_metadata' => ['message' => $error->getMessage()]]);
                    throw $error;
                }
                $answer = trim($result->text);
                $source = 'ai';
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return ApiResponse::success(['question' => $data['question'], 'suggested_answer' => $answer, 'source' => $source, 'past_answers_used' => $past->count()], 'Suggested answer generated');
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255', 'sku' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:150', 'description' => 'nullable|string|max:10000',
            'price_minor' => 'required|integer|min:0', 'currency' => 'nullable|string|size:3',
            'discount_rule' => 'nullable|string|max:5000', 'features' => 'nullable|array|max:100',
            'features.*' => 'string|max:500', 'stock_quantity' => 'nullable|integer|min:0',
            'status' => 'nullable|string|in:active,inactive,out_of_stock', 'branch_id' => 'nullable|string|max:26',
            'metadata' => 'nullable|array', 'remove_image' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }

    private function storeProductImage(Request $request, int $businessId): array
    {
        $file = $request->file('image');
        if (! $file) {
            return [];
        }
        $path = $file->store("catalog-products/{$businessId}", 'public');
        abort_unless($path, 500, 'Product image could not be stored.');

        return [
            'image_disk' => 'public',
            'image_path' => $path,
            'image_original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
            'image_mime_type' => $file->getMimeType(),
            'image_size_bytes' => $file->getSize(),
        ];
    }

    private function emptyProductImage(): array
    {
        return [
            'image_disk' => null,
            'image_path' => null,
            'image_original_name' => null,
            'image_mime_type' => null,
            'image_size_bytes' => null,
        ];
    }

    private function deleteProductImage(object|array $image): void
    {
        $disk = data_get($image, 'image_disk');
        $path = data_get($image, 'image_path');
        if ($disk && $path) {
            Storage::disk($disk)->delete($path);
        }
    }

    private function branchId(int $businessId, ?string $publicId): ?int
    {
        if (blank($publicId)) {
            return null;
        }
        $id = DB::table('branches')->where('business_id', $businessId)->where('public_id', $publicId)->whereNull('deleted_at')->value('id');
        abort_unless($id, 422, 'Selected branch does not belong to this business.');

        return (int) $id;
    }

    private function product(int $businessId, string $publicId, bool $raw = false): mixed
    {
        $row = DB::table('catalog_products')->where('business_id', $businessId)->where('public_id', $publicId)->whereNull('deleted_at')->first();
        abort_unless($row, 404);

        return $raw ? $row : $this->productData($row);
    }

    private function qa(int $businessId, string $publicId, bool $raw = false): mixed
    {
        $row = DB::table('business_qa_entries')->where('business_id', $businessId)->where('public_id', $publicId)->whereNull('deleted_at')->first();
        abort_unless($row, 404);

        return $raw ? $row : $this->qaData($row);
    }

    private function productData(object $row): array
    {
        $imageUrl = $row->image_path
            ? Storage::disk($row->image_disk ?: 'public')->url($row->image_path)
            : null;

        return ['public_id' => $row->public_id, 'branch_id' => $row->branch_public_id ?? null, 'branch_name' => $row->branch_name ?? null,
            'name' => $row->name, 'sku' => $row->sku, 'category' => $row->category, 'description' => $row->description,
            'image_url' => $imageUrl, 'image_original_name' => $row->image_original_name,
            'image_mime_type' => $row->image_mime_type, 'image_size_bytes' => $row->image_size_bytes === null ? null : (int) $row->image_size_bytes,
            'price_minor' => (int) $row->price_minor, 'currency' => $row->currency, 'discount_rule' => $row->discount_rule,
            'features' => json_decode($row->features ?: '[]', true) ?: [], 'stock_quantity' => $row->stock_quantity,
            'status' => $row->status, 'metadata' => json_decode($row->metadata ?: '[]', true) ?: [], 'updated_at' => $row->updated_at];
    }

    private function qaData(object $row): array
    {
        return ['public_id' => $row->public_id, 'branch_id' => $row->branch_public_id ?? null, 'branch_name' => $row->branch_name ?? null,
            'question' => $row->question, 'answer' => $row->current_answer,
            'answer_history' => json_decode($row->answer_history ?: '[]', true) ?: [],
            'ai_suggested_answer' => $row->ai_suggested_answer, 'status' => $row->status,
            'created_at' => $row->created_at, 'updated_at' => $row->updated_at];
    }
}
