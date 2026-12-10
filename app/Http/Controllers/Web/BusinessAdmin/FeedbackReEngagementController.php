<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\WorkspaceReportService;
use Illuminate\Support\Facades\DB;

class FeedbackReEngagementController extends Controller
{
    // 102: Feedback Forms
    public function forms()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $forms = DB::table('feedback_forms')->where('business_id', $businessId)->get();

        return view('admin.feedback-re-engagement.feedback-forms', compact('forms'));
    }

    // 103: Create Feedback Form
    public function createForm()
    {
        return view('admin.feedback-re-engagement.create-feedback-form');
    }

    // 104: Feedback Requests
    public function requests()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $requests = DB::table('feedback_requests')->where('business_id', $businessId)->get();

        return view('admin.feedback-re-engagement.feedback-requests', compact('requests'));
    }

    // 105: Feedback Response Details
    public function responseDetails($id)
    {
        // SECURITY FIX: only a response that belongs to the active business can be opened.
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $response = DB::table('feedback_responses')
            ->join('feedback_requests', 'feedback_requests.id', '=', 'feedback_responses.feedback_request_id')
            ->where('feedback_requests.business_id', $businessId)
            ->where('feedback_responses.id', $id)
            ->select('feedback_responses.*')
            ->first();
        abort_unless($response, 404);

        return view('admin.feedback-re-engagement.feedback-response-details', compact('response'));
    }

    // 106: NPS & Sentiment Dashboard
    public function npsDashboard()
    {
        return app(WorkspaceReportService::class)->show('nps');
    }

    // 107: Re-engagement Scores
    public function scores()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $scores = DB::table('reengagement_scores')->where('business_id', $businessId)->get();

        return view('admin.feedback-re-engagement.re-engagement-scores', compact('scores'));
    }

    // 108: Customer Re-engagement Segments
    public function segments()
    {
        return view('admin.feedback-re-engagement.customer-re-engagement-segments');
    }

    // 109: Re-engagement Campaigns
    public function campaigns()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $campaigns = DB::table('reengagement_campaigns')->where('business_id', $businessId)->get();

        return view('admin.feedback-re-engagement.re-engagement-campaigns', compact('campaigns'));
    }

    // 110: Create Campaign
    public function createCampaign()
    {
        return view('admin.feedback-re-engagement.create-campaign');
    }

    // 111: Campaign Customer Status
    public function campaignCustomerStatus()
    {
        return view('admin.feedback-re-engagement.campaign-customer-status');
    }

    // 112: Greeting Automations
    public function greetingAutomations()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $automations = DB::table('greeting_automations')->where('business_id', $businessId)->get();

        return view('admin.feedback-re-engagement.greeting-automations', compact('automations'));
    }

    // 113: Scheduled Customer Messages
    public function scheduledMessages()
    {
        return app(WorkspaceReportService::class)->show('scheduled');
    }
}
