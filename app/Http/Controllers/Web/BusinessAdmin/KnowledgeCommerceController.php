<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\AI\AiProviderManager;
use App\AI\Data\ChatRequest;
use App\Http\Controllers\Controller;
use App\Models\BusinessAiSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KnowledgeCommerceController extends Controller
{
    /** Currencies a product price can be in. INR is the default. */
    public const CURRENCIES = ['INR' => 'INR (₹)', 'USD' => 'USD ($)', 'AED' => 'AED (Dirham)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)'];

    /** Product statuses and the words shown for them. */
    public const PRODUCT_STATUSES = ['active' => 'Active', 'inactive' => 'Inactive', 'out_of_stock' => 'Out of stock'];

    public function __construct(private readonly AiProviderManager $providers) {}

    public function qa(Request $r)
    {
        [$b,$branch] = $this->scope($r);
        $search = Str::limit(trim($r->string('search')), 200, '');
        // FAQs search ignores capital letters ("Price" finds "price"), on every database.
        $like = '%'.Str::lower($search).'%';
        $all = DB::table('business_qa_entries as q')->where('q.business_id', $b)->whereNull('q.deleted_at')->when($branch, fn ($x) => $x->where(fn ($s) => $s->whereNull('q.branch_id')->orWhere('q.branch_id', $branch)));
        $hasAny = (clone $all)->exists();
        $rows = $all->leftJoin('branches', 'branches.id', '=', 'q.branch_id')->when($search !== '', fn ($x) => $x->where(fn ($s) => $s->whereRaw('LOWER(q.question) LIKE ?', [$like])->orWhereRaw('LOWER(q.current_answer) LIKE ?', [$like])))->select('q.*', 'branches.name as branch_name')->latest('q.updated_at')->paginate(20)->withQueryString();
        $branches = $this->branches($b);

        return view('admin.ai-training.business-qa', compact('rows', 'branches', 'search', 'hasAny'));
    }

    public function saveQa(Request $r, ?string $entry = null)
    {
        $d = $r->validate(['question' => 'required|string|max:5000', 'answer' => 'required|string|max:20000', 'branch_id' => 'nullable|string|max:26'], [
            'question.required' => 'Please type the customer\'s question.', 'question.max' => 'The question is too long. Keep it under 5,000 letters.',
            'answer.required' => 'Please type your answer.', 'answer.max' => 'The answer is too long. Keep it under 20,000 letters.',
        ]);
        [$b,$branch] = $this->scope($r, $d['branch_id'] ?? null);
        if ($entry) {
            $row = DB::table('business_qa_entries')->where('business_id', $b)->where('public_id', $entry)->whereNull('deleted_at')->firstOrFail();
            $history = json_decode($row->answer_history ?: '[]', true) ?: [];
            $history[] = ['answer' => $row->current_answer, 'edited_at' => now()->toIso8601String(), 'edited_by' => $r->user()->id];
            DB::table('business_qa_entries')->where('id', $row->id)->update(['question' => $d['question'], 'current_answer' => $d['answer'], 'answer_history' => json_encode(array_slice($history, -50)), 'updated_by' => $r->user()->id, 'updated_at' => now()]);
        } else {
            DB::table('business_qa_entries')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $b, 'branch_id' => $branch, 'question' => $d['question'], 'current_answer' => $d['answer'], 'answer_history' => json_encode([]), 'status' => 'active', 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }

return back()->with('success', 'FAQ saved. Your AI will use this answer.');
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

        return back()->with('success', 'FAQ removed.');
    }

    public function products(Request $r)
    {
        [$b,$branch] = $this->scope($r);
        $search = trim((string) preg_replace('/\s+/u', ' ', $r->string('search')->toString()));
        $base = DB::table('catalog_products as p')->where('p.business_id', $b)->whereNull('p.deleted_at')->when($branch, fn ($x) => $x->where(fn ($s) => $s->whereNull('p.branch_id')->orWhere('p.branch_id', $branch)));
        // Search in any letter case: "qa-test-001" finds "QA-TEST-001". LOWER() works on PostgreSQL and SQLite.
        $like = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';
        $rows = (clone $base)->leftJoin('branches', 'branches.id', '=', 'p.branch_id')->when($r->filled('category'), fn ($x) => $x->where('p.category', $r->input('category')))->when($search !== '', fn ($x) => $x->where(fn ($s) => $s->whereRaw("LOWER(p.name) LIKE ? ESCAPE '\\'", [$like])->orWhereRaw("LOWER(COALESCE(p.sku, '')) LIKE ? ESCAPE '\\'", [$like])->orWhereRaw("LOWER(COALESCE(p.description, '')) LIKE ? ESCAPE '\\'", [$like])))->select('p.*', 'branches.name as branch_name', 'branches.public_id as branch_public_id')->latest('p.updated_at')->paginate(20)->withQueryString();
        $branches = $this->branches($b);
        $categories = DB::table('catalog_products')->where('business_id', $b)->whereNull('deleted_at')->whereNotNull('category')->distinct()->pluck('category');
        $hasProducts = $rows->total() > 0 || (clone $base)->exists();

        return view('admin.ai-content.product-catalog', compact('rows', 'branches', 'categories', 'search', 'hasProducts') + [
            'currencies' => self::CURRENCIES, 'statuses' => self::PRODUCT_STATUSES,
        ]);
    }

    public function saveProduct(Request $r, ?string $product = null)
    {
        $b = $this->businessId();
        $saved = $product ? DB::table('catalog_products')->where('business_id', $b)->where('public_id', $product)->whereNull('deleted_at')->firstOrFail() : null;
        $r->merge(['currency' => strtoupper(trim((string) $r->input('currency'))) ?: 'INR']);
        // An old product may have a currency that is not in the list. It can still be saved unchanged.
        $currencies = array_unique(array_merge(array_keys(self::CURRENCIES), $saved ? [strtoupper((string) $saved->currency)] : []));
        $validator = Validator::make($r->all(), ['name' => 'required|string|max:255', 'sku' => 'nullable|string|max:100', 'category' => 'nullable|string|max:150', 'description' => 'nullable|string|max:10000', 'price' => 'required|numeric|min:0|max:9999999999', 'currency' => ['required', Rule::in($currencies)], 'stock_quantity' => 'nullable|integer|min:0', 'status' => ['required', Rule::in(array_keys(self::PRODUCT_STATUSES))], 'branch_id' => 'nullable|string|max:26'], [
            'name.required' => 'Please enter the product name.', 'name.max' => 'Product name can have up to 255 characters.',
            'price.required' => 'Please enter the price.', 'price.numeric' => 'Price must be a number, like 499 or 499.50.',
            'price.min' => 'Price cannot be less than 0.', 'price.max' => 'This price is too large.',
            'currency.required' => 'Please choose a currency.', 'currency.in' => 'Please choose a currency from the list.',
            'status.required' => 'Please choose a status.', 'status.in' => 'Please choose a status from the list.',
            'stock_quantity.integer' => 'Stock must be a whole number.', 'stock_quantity.min' => 'Stock cannot be less than 0.',
        ]);
        if ($validator->fails()) {
            // Problems with a saved product go to that product's own card, not to the add form.
            return $product
                ? redirect()->to(url()->previous(route('admin.ai-content.catalog')).'#product-'.$product)->withErrors($validator, 'product_'.$product)->withInput()
                : back()->withErrors($validator)->withInput();
        }
        $d = $validator->validated();
        [$b,$branch] = $this->scope($r, $d['branch_id'] ?? null);
        $values = ['branch_id' => $branch, 'name' => $d['name'], 'sku' => $d['sku'] ?? null, 'category' => $d['category'] ?? null, 'description' => $d['description'] ?? null, 'price_minor' => (int) round($d['price'] * 100), 'currency' => strtoupper($d['currency']), 'stock_quantity' => $d['stock_quantity'] ?? null, 'status' => $d['status'], 'updated_by' => $r->user()->id, 'updated_at' => now()];
        if ($saved) {
            DB::table('catalog_products')->where('id', $saved->id)->update($values);
        } else {
            DB::table('catalog_products')->insert(array_merge($values, ['public_id' => (string) Str::ulid(), 'business_id' => $b, 'created_by' => $r->user()->id, 'created_at' => now()]));
        }

return back()->with('success', 'Product saved.');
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
