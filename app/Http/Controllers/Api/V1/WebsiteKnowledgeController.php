<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ImportWebsiteKnowledge;
use App\Models\KnowledgeSource;
use App\Services\AI\PublicWebsiteReader;
use App\Services\Auth\RbacService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WebsiteKnowledgeController extends Controller
{
    public function store(Request $r, PublicWebsiteReader $reader)
    {
        $d = $r->validate(['url' => 'required|url:http,https|max:1000', 'branch_id' => 'nullable|string|max:26']);
        $b = $r->attributes->get('business');
        abort_unless(app(RbacService::class)->allows($r->attributes->get('business_permissions', []), 'ai_training.update'), 403, 'Your role cannot import training knowledge.');
        $reader->publicAddress($d['url']);
        $branch = $r->attributes->get('branch');
        if (! empty($d['branch_id'])) {
            $branch = DB::table('branches')->where('business_id', $b->id)->where('public_id', $d['branch_id'])->whereNull('deleted_at')->first();
            abort_unless($branch, 422, 'Branch unavailable.');
        }
        $permissions = $r->attributes->get('business_permissions', []);
        if (! in_array('*', $permissions, true)) {
            abort_unless($branch && DB::table('branch_user')->where('branch_id', $branch->id)->where('user_id', $r->user()->id)->exists(), 403, 'Select your assigned branch.');
        }
        $source = KnowledgeSource::create(['public_id' => (string) Str::ulid(), 'business_id' => $b->id, 'branch_id' => $branch?->id,
            'source_type' => 'website', 'source_url' => $d['url'], 'title' => parse_url($d['url'], PHP_URL_HOST), 'status' => 'queued', 'version' => 1, 'uploaded_by' => $r->user()->id]);
        ImportWebsiteKnowledge::dispatch($source->id)->afterCommit();

        return ApiResponse::success($source, 'Website import queued. Review the extracted content before approving training.', 202);
    }
}
