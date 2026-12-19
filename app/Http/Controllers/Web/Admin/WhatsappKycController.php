<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\BusinessAdmin\OfficialWhatsappController;
use App\Models\WhatsappKycRequest;
use App\Services\Notifications\MemberNotifier;
use App\Services\Platform\PlatformAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Dhanode staff check the documents a business sent for Official WhatsApp and approve or reject them. */
class WhatsappKycController extends Controller
{
    public function __construct(private readonly PlatformAuditLogger $audit) {}

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'all'], true) ? $request->query('status') : 'pending';
        $q = trim((string) $request->query('q'));
        $requests = WhatsappKycRequest::query()
            ->join('businesses', 'businesses.id', '=', 'whatsapp_kyc_requests.business_id')
            ->leftJoin('users as submitter', 'submitter.id', '=', 'whatsapp_kyc_requests.submitted_by')
            ->leftJoin('users as reviewer', 'reviewer.id', '=', 'whatsapp_kyc_requests.reviewed_by')
            ->when($status !== 'all', fn ($query) => $query->where('whatsapp_kyc_requests.status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('businesses.name', 'like', "%{$q}%")->orWhere('whatsapp_kyc_requests.legal_name', 'like', "%{$q}%")
                ->orWhere('whatsapp_kyc_requests.registration_number', 'like', "%{$q}%")->orWhere('whatsapp_kyc_requests.contact_phone', 'like', "%{$q}%")))
            ->select(['whatsapp_kyc_requests.*', 'businesses.name as business_name', 'businesses.public_id as business_public_id', 'submitter.name as submitter_name', 'submitter.email as submitter_email', 'reviewer.name as reviewer_name'])
            ->orderByRaw("CASE WHEN whatsapp_kyc_requests.status = 'pending' THEN 0 ELSE 1 END")->orderBy('whatsapp_kyc_requests.submitted_at')
            ->paginate(20)->withQueryString();
        $stats = ['pending' => WhatsappKycRequest::pending()->count(), 'approved' => WhatsappKycRequest::where('status', 'approved')->count(), 'rejected' => WhatsappKycRequest::where('status', 'rejected')->count()];

        return view('admin-panel.whatsapp.kyc', compact('requests', 'status', 'q', 'stats') + ['documentTypes' => WhatsappKycRequest::DOCUMENT_TYPES]);
    }

    public function decide(Request $request, string $kyc)
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected'], 'note' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000']],
            ['note.required_if' => 'Tell the business what to fix before rejecting.']);
        $row = WhatsappKycRequest::where('public_id', $kyc)->firstOrFail();
        abort_unless($row->status === 'pending', 422, 'This KYC request was already decided.');
        $business = DB::table('businesses')->where('id', $row->business_id)->first(['id', 'public_id', 'name', 'owner_user_id']);
        DB::transaction(function () use ($request, $row, $data, $business): void {
            $row->update(['status' => $data['decision'], 'review_note' => $data['note'] ?? null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            $this->audit->record($request, 'platform.whatsapp_kyc.'.$data['decision'], 'WhatsappKycRequest', $row->public_id, ['status' => 'pending'],
                ['status' => $data['decision'], 'business' => $business?->public_id], (string) ($data['note'] ?? 'Documents checked'));
        });
        if ($business?->owner_user_id) {
            $approved = $data['decision'] === 'approved';
            rescue(fn () => MemberNotifier::send((int) $business->owner_user_id, (int) $business->id, 'whatsapp_kyc_decided', [
                'title' => $approved ? 'Official WhatsApp unlocked' : 'WhatsApp KYC needs a change',
                'message' => $approved ? 'Your documents were approved. Open Official WhatsApp to connect your number.' : 'Our team could not approve the documents: '.($data['note'] ?? ''),
                'url' => route('admin.whatsapp.official'), 'kyc_id' => $row->public_id,
            ]), null, false);
        }

        return back()->with('success', ($business?->name ?? 'The business').' KYC '.$data['decision'].'.');
    }

    public function document(string $kyc, int $index): StreamedResponse
    {
        return OfficialWhatsappController::streamDocument(WhatsappKycRequest::where('public_id', $kyc)->firstOrFail(), $index);
    }
}
