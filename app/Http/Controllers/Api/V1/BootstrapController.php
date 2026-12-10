<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class BootstrapController extends Controller
{
    public function getBootstrap(Request $request): Response
    {
        return ApiResponse::success([
            'languages' => $this->masterData('languages', ['code', 'name', 'native_name']),
            'countries' => $this->masterData('countries', ['iso2', 'name', 'dial_code']),
            'business_categories' => $this->masterData('business_categories', ['public_id', 'code', 'name']),
            'customer_sources' => $this->masterData('customer_sources', ['public_id', 'code', 'name']),
            'dhanode_tools' => $this->masterData('dhanode_tools', ['public_id', 'code', 'name']),
            'feature_flags' => [],
            'minimum_app_version' => config('mobile_release.minimum_version', '1.0.4'),
            'minimum_app_build' => (int) config('mobile_release.minimum_build', 4),
            'force_update' => (bool) config('mobile_release.force_update', true),
            'play_store_url' => config('mobile_release.play_store_url'),
            'update_message' => config('mobile_release.update_message'),
        ], 'Application bootstrap loaded');
    }

    private function masterData(string $table, array $columns): array
    {
        $columns = array_values(array_filter(
            $columns,
            fn (string $column): bool => Schema::hasColumn($table, $column)
        ));

        $query = DB::table($table)->where('is_active', true);

        if (Schema::hasColumn($table, 'sort_order')) {
            $query->orderBy('sort_order');
        } elseif (Schema::hasColumn($table, 'name')) {
            $query->orderBy('name');
        }

        return $query
            ->get($columns)
            ->map(fn (object $record): array => (array) $record)
            ->all();
    }
}


