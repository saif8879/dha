<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\AI\AiProviderManager;
use App\AI\Data\ChatRequest;
use App\Http\Controllers\Controller;
use App\Models\BusinessAiSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KnowledgeCommerceController extends Controller
{
    public function __construct(private readonly AiProviderManager $providers) {}

    public function qa(Request $r)
    {
        [$b,$branch] = $this->scope($r);
        $search = trim($r->string('search'));
        $rows = DB::table('business_qa_entries as q')->leftJoin('branches', 'branches.id', '=', 'q.branch_id')->where('q.business_id', $b)->whereNull('q.deleted_at')->when($branch, fn ($x) => $x->where(fn ($s) => $s->whereNull('q.branch_id')->orWhere('q.branch_id', $branch)))->when($search !== '', fn ($x) => $x->where(fn ($s) => $s->where('q.question', 'like', "%$search%")->orWhere('q.current_answer', 'like', "%$search%")))->select('q.*', 'branches.name as branch_name')->latest('q.updated_at')->paginate(20)->withQueryString();
        $branches = $this->branches($b);

        return view('admin.ai-training.business-qa', compact('rows', 'branches'));
    }

    public function saveQa(Request $r, ?string $entry = null)
    {
        $d = $r->validate(['question' => 'required|string|max:5000', 'answer' => 'required|string|max:20000', 'branch_id' => 'nullable|string|max:26']);
        [$b,$branch] = $this->scope($r, $d['branch_id'] ?? null);
        if ($entry) {
            $row = DB::table('business_qa_entries')->where('business_id', $b)->where('public_id', $entry)->whereNull('deleted_at')->firstOrFail();
            $history = json_decode($row->answer_history ?: '[]', true) ?: [];
            $history[] = ['answer' => $row->current_answer, 'edited_at' => now()->toIso8601String(), 'edited_by' => $r->user()->id];
            DB::table('business_qa_entries')->where('id', $row->id)->update(['question' => $d['question'], 'current_answer' => $d['answer'], 'answer_history' => json_encode(array_slice($history, -50)), 'updated_by' => $r->user()->id, 'updated_at' => now()]);
        } else {
            DB::table('business_qa_entries')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $b, 'branch_id' => $branch, 'question' => $d['question'], 'current_answer' => $d['answer'], 'answer_history' => json_encode([]), 'status' => 'active', 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }

return back()->with('success', 'Business Q&A saved.');
    }

    public function suggestQa(Request $r)
    {
        $d = $r->validate(['question' => 'required|string|max:5000', 'branch_id' => 'nullable|string|max:26']);
        [$b,$branch] = $this->scope($r, $d['branch_id'] ?? null);
        $business = DB::table('businesses')->where('id', $b)->first();
        $past = DB::table('business_qa_entries')->where('business_id', $b)->whereNull('deleted_at')->whereNotNull('current_answer')->where(fn ($q) => $q->whereNull('branch_id')->when($branch, fn ($s) => $s->orWhere('branch_id', $branch)))->latest()->limit(20)->get();
        $answer = $past->first()?->current_answer ?: 'No approved answer exists yet. Please enter the correct business answer.';
        try {
            $settings = BusinessAiSetting::where('business_id', $b)->where(fn ($q) => $q->where('branch_id', $branch)->orWhereNull('branch_id'))->orderByRaw('branch_id IS NULL')->first();
            $model = $settings?->chatModel()->with('provider')->first();
            if ($model && $this->providers->configured($model->provider->code)) {
                $context = $past->map(fn ($x) => "Q: $x->question\nA: $x->current_answer")->implode("\n\n");
                $prompt = "You create a suggested answer for {$business->name}. Dhanode is only the software platform and must never appear as the client business. Use only approved context; if unsupported, request business confirmation. Return only the answer.";
                $answer = trim($this->providers->driver($model->provider->code)->chat(new ChatRequest($model->code, $prompt, [['role' => 'user', 'content' => "APPROVED Q&A:\n$context\n\nNEW QUESTION:\n{$d['question']}"]], 0.1, 500))->text);
            }
        } catch (\Throwable $e) {
            report($e);
        }

return response()->json(['suggested_answer' => $answer, 'past_answers_used' => $past->count()]);
    }

    public function deleteQa(string $entry)
    {
        DB::table('business_qa_entries')->where('business_id', $this->businessId())->where('public_id', $entry)->whereNull('deleted_at')->update(['deleted_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Q&A removed.');
    }

    public function products(Request $r)
    {
        [$b,$branch] = $this->scope($r);
        $search = trim($r->string('search'));
        $rows = DB::table('catalog_products as p')->leftJoin('branches', 'branches.id', '=', 'p.branch_id')->where('p.business_id', $b)->whereNull('p.deleted_at')->when($branch, fn ($x) => $x->where(fn ($s) => $s->whereNull('p.branch_id')->orWhere('p.branch_id', $branch)))->when($r->filled('category'), fn ($x) => $x->where('p.category', $r->input('category')))->when($search !== '', fn ($x) => $x->where(fn ($s) => $s->where('p.name', 'like', "%$search%")->orWhere('p.sku', 'like', "%$search%")))->select('p.*', 'branches.name as branch_name')->latest('p.updated_at')->paginate(20)->withQueryString();
        $branches = $this->branches($b);
        $categories = DB::table('catalog_products')->where('business_id', $b)->whereNull('deleted_at')->whereNotNull('category')->distinct()->pluck('category');

        return view('admin.ai-content.product-catalog', compact('rows', 'branches', 'categories'));
    }

    public function saveProduct(Request $r, ?string $product = null)
    {
        $d = $r->validate(['name' => 'required|string|max:255', 'sku' => 'nullable|string|max:100', 'category' => 'nullable|string|max:150', 'description' => 'nullable|string|max:10000', 'price' => 'required|numeric|min:0', 'currency' => 'required|string|size:3', 'stock_quantity' => 'nullable|integer|min:0', 'status' => 'required|in:active,inactive,out_of_stock', 'branch_id' => 'nullable|string|max:26']);
        [$b,$branch] = $this->scope($r, $d['branch_id'] ?? null);
        $values = ['branch_id' => $branch, 'name' => $d['name'], 'sku' => $d['sku'] ?? null, 'category' => $d['category'] ?? null, 'description' => $d['description'] ?? null, 'price_minor' => (int) round($d['price'] * 100), 'currency' => strtoupper($d['currency']), 'stock_quantity' => $d['stock_quantity'] ?? null, 'status' => $d['status'], 'updated_by' => $r->user()->id, 'updated_at' => now()];
        if ($product) {
            DB::table('catalog_products')->where('business_id', $b)->where('public_id', $product)->whereNull('deleted_at')->update($values);
        } else {
            DB::table('catalog_products')->insert(array_merge($values, ['public_id' => (string) Str::ulid(), 'business_id' => $b, 'created_by' => $r->user()->id, 'created_at' => now()]));
        }

return back()->with('success', 'Catalog product saved.');
    }

    public function deleteProduct(string $product)
    {
        DB::table('catalog_products')->where('business_id', $this->businessId())->where('public_id', $product)->whereNull('deleted_at')->update(['deleted_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Product removed.');
    }

    private function businessId(): int
    {
        $id = (int) session('active_business_id');
        abort_unless($id, 422, 'Add or select a business first.');

        return $id;
    }

    private function branches(int $b)
    {
        return DB::table('branches')->where('business_id', $b)->whereNull('deleted_at')->where('status', 'active')->orderBy('name')->get(['public_id', 'name']);
    }

    private function scope(Request $r, ?string $explicit = null): array
    {
        $b = $this->businessId();
        $provided = $explicit !== null || $r->has('branch_id');
        $public = $explicit ?? $r->input('branch_id');
        $branch = null;
        if ($public === 'business') {
        } elseif (filled($public)) {
            $branch = DB::table('branches')->where('business_id',$b)->where('public_id',$public)->whereNull('deleted_at')->value('id');
            abort_unless($branch,422,'Selected branch is unavailable.');
        } elseif (! $provided && session('active_branch_id')) {
            $branch = (int) session('active_branch_id');
        }

return [$b, $branch ? (int) $branch : null];
    }
}
