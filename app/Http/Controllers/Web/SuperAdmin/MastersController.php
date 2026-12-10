<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MastersController extends Controller
{
    // 193: Languages
    public function languages()
    {
        $languages = DB::table('languages')->get();
        return view('super-admin.masters.languages', compact('languages'));
    }

    // 194: Countries
    public function countries()
    {
        $countries = DB::table('countries')->get();
        return view('super-admin.masters.countries', compact('countries'));
    }

    // 195: States
    public function states()
    {
        $states = DB::table('states')->get();
        return view('super-admin.masters.states', compact('states'));
    }

    // 196: Cities
    public function cities()
    {
        $cities = DB::table('cities')->get();
        return view('super-admin.masters.cities', compact('cities'));
    }

    // 197: Business Categories
    public function businessCategories()
    {
        $categories = DB::table('business_categories')->get();
        return view('super-admin.masters.business-categories', compact('categories'));
    }

    // 198: Customer Sources
    public function customerSources()
    {
        $sources = DB::table('customer_sources')->get();
        return view('super-admin.masters.customer-sources', compact('sources'));
    }

    // 199: Dhanode Tools
    public function dhanodeTools()
    {
        $tools = DB::table('dhanode_tools')->get();
        return view('super-admin.masters.dhanode-tools', compact('tools'));
    }

    // 200: Acquisition Sources
    public function acquisitionSources()
    {
        $sources = DB::table('acquisition_sources')->get();
        return view('super-admin.masters.acquisition-sources', compact('sources'));
    }

    // 201: Company Roles
    public function companyRoles()
    {
        $roles = DB::table('company_roles')->get();
        return view('super-admin.masters.company-roles', compact('roles'));
    }

    // 202: Lead Sources
    public function leadSources()
    {
        $sources = DB::table('lead_sources')->get();
        return view('super-admin.masters.lead-sources', compact('sources'));
    }

    // 203: Lead Statuses
    public function leadStatuses()
    {
        $statuses = DB::table('lead_statuses')->get();
        return view('super-admin.masters.lead-statuses', compact('statuses'));
    }

    // 204: Lead Lost Reasons
    public function leadLostReasons()
    {
        $reasons = DB::table('lead_lost_reasons')->get();
        return view('super-admin.masters.lead-lost-reasons', compact('reasons'));
    }
}
