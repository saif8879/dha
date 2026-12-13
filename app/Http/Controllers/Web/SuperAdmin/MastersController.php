<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\ListsPlatformRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class MastersController extends Controller
{
    use ListsPlatformRecords;

    // 193: Languages
    public function languages()
    {
        return $this->catalog('Languages', DB::table('languages'), ['code' => 'Code', 'native_name' => 'Native name']);
    }

    // 194: Countries
    public function countries()
    {
        return $this->catalog('Countries', DB::table('countries'), ['iso2' => 'ISO code', 'phone_code' => 'Phone code', 'currency_code' => 'Currency']);
    }

    // 195: States
    public function states()
    {
        return $this->catalog(
            'States',
            DB::table('states')->join('countries', 'countries.id', '=', 'states.country_id')->addSelect('countries.name as country'),
            ['code' => 'Code', 'country' => 'Country'],
            ['states.code'],
        );
    }

    // 196: Cities
    public function cities()
    {
        return $this->catalog(
            'Cities',
            DB::table('cities')->join('states', 'states.id', '=', 'cities.state_id')
                ->join('countries', 'countries.id', '=', 'states.country_id')
                ->addSelect('states.name as state', 'countries.name as country'),
            ['state' => 'State', 'country' => 'Country'],
            [],
        );
    }

    // 197: Business Categories
    public function businessCategories()
    {
        return $this->catalog('Business Categories', DB::table('business_categories'), ['code' => 'Code', 'description' => 'Description']);
    }

    // 198: Customer Sources
    public function customerSources()
    {
        return $this->catalog('Customer Sources', DB::table('customer_sources'), ['code' => 'Code']);
    }

    // 199: Dhanode Tools
    public function dhanodeTools()
    {
        return $this->catalog('Dhanode Tools', DB::table('dhanode_tools'), ['code' => 'Code', 'description' => 'Description']);
    }

    // 200: Acquisition Sources
    public function acquisitionSources()
    {
        return $this->catalog('Acquisition Sources', DB::table('acquisition_sources'), ['code' => 'Code']);
    }

    // 201: Company Roles
    public function companyRoles()
    {
        return $this->catalog('Company Roles', DB::table('company_roles'), ['code' => 'Code']);
    }

    // 202: Lead Sources
    public function leadSources()
    {
        return $this->catalog('Lead Sources', DB::table('lead_sources')->whereNull('business_id'), ['code' => 'Code', 'source_type' => 'Type']);
    }

    // 203: Lead Statuses
    /** The default statuses every business starts with. */
    public function leadStatuses(): View
    {
        $rows = DB::table('lead_statuses')->whereNull('business_id')->orderBy('sort_order')->orderBy('id')
            ->select('id', 'name', 'code', 'category', 'is_final')->paginate(25)
            ->through(function ($row) {
                $row->is_final = filter_var($row->is_final, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';

                return $this->labels($row, ['category']);
            });

        return $this->platformPage('Lead Statuses', 'The default lead statuses every business can use.', $rows,
            ['name' => 'Status', 'code' => 'Code', 'category' => 'Group', 'is_final' => 'Closes the lead']);
    }

    // 204: Lead Lost Reasons
    public function leadLostReasons()
    {
        return $this->catalog('Lead Lost Reasons', DB::table('lead_lost_reasons')->whereNull('business_id'), ['code' => 'Code']);
    }

    private function catalog(string $title, Builder $query, array $columns, ?array $additionalFields = null)
    {
        $table = $query->from;
        $records = $query->addSelect(["$table.name", "$table.is_active", ...($additionalFields ?? array_keys($columns))])
            ->orderBy("$table.name")->orderBy("$table.id")->paginate(25);

        return view('super-admin.masters.catalog', compact('title', 'columns', 'records'));
    }
}
