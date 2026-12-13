<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\BusinessRecordsService;
use App\Services\WebParity\WorkspaceReportService;

class FeedbackReEngagementController extends Controller
{
    public function __construct(private readonly BusinessRecordsService $records) {}

    // 102: Feedback Forms
    public function forms()
    {
        return $this->records->feedbackForms();
    }

    // 103: Create Feedback Form. Nothing sends a form yet, so the list explains that instead of a form that saves nothing.
    public function createForm()
    {
        return redirect()->route('admin.feedback-re-engagement.feedback-forms');
    }

    // 104: Feedback Requests
    public function requests()
    {
        return $this->records->feedbackRequests();
    }

    // 105: Feedback Response Details
    public function responseDetails($id)
    {
        // SECURITY FIX: only a response that belongs to the active business can be opened.
        return view('admin.feedback-re-engagement.feedback-response-details', ['response' => $this->records->feedbackResponse($id)]);
    }

    // 106: NPS & Sentiment Dashboard
    public function npsDashboard()
    {
        return app(WorkspaceReportService::class)->show('nps');
    }

    // 107: Re-engagement Scores
    public function scores()
    {
        return $this->records->reengagementScores();
    }

    // 108: Customer Re-engagement Segments
    public function segments()
    {
        return $this->records->inactiveCustomers();
    }

    // 109: Re-engagement Campaigns
    public function campaigns()
    {
        return $this->records->reengagementCampaigns();
    }

    // 110: Create Campaign. Nothing sends a campaign yet; the list explains that and links to Bulk WhatsApp.
    public function createCampaign()
    {
        return redirect()->route('admin.feedback-re-engagement.re-engagement-campaigns');
    }

    // 111: Campaign Customer Status
    public function campaignCustomerStatus()
    {
        return $this->records->campaignCustomers();
    }

    // 112: Greeting Automations
    public function greetingAutomations()
    {
        return $this->records->greetings();
    }

    // 113: Scheduled Customer Messages
    public function scheduledMessages()
    {
        return app(WorkspaceReportService::class)->show('scheduled');
    }
}
