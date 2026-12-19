<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WhatsappKycRequest;
use App\Services\Notifications\MemberNotifier;
use App\Services\WhatsApp\MetaCloudApiGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Official WhatsApp (Meta Cloud API) for a business: first Dhanode checks the business's documents (KYC),
 * then the business connects its number through Meta's Embedded Signup.
 */
class OfficialWhatsappController extends Controller
{
    public const DISK = 'local';

    public function index()
    {
        $businessId = $this->businessId();
        $kyc = WhatsappKycRequest::latestFor($businessId);
        $approved = $kyc?->status === 'approved';
        $branches = DB::table('branches')->where('business_id', $businessId)->whereNull('deleted_at')->where('status', 'active')->orderBy('name')->get(['public_id', 'name']);
        $hasDefault = DB::table('whatsapp_accounts')->where('business_id', $businessId)->whereNull('deleted_at')->where('connection_status', 'connected')->where('is_default', true)->exists();
        $accounts = WhatsappAccount::where('business_id', $businessId)->where('provider', MetaCloudApiGateway::PROVIDER)->whereNull('deleted_at')->orderByDesc('is_default')->latest('id')->get();
        $cloud = ['ready' => MetaCloudApiGateway::configured(), 'app_id' => (string) config('services.whatsapp_cloud.app_id'),
            'config_id' => (string) config('services.whatsapp_cloud.config_id'), 'graph_version' => (string) config('services.whatsapp_cloud.graph_version', 'v23.0')];

        return view('admin.whatsapp.official-whatsapp', [
            'kyc' => $kyc, 'approved' => $approved, 'branches' => $branches, 'hasDefault' => $hasDefault, 'selectedBranch' => (string) request('branch_id', ''),
            'accounts' => $accounts, 'cloud' => $cloud, 'documentTypes' => WhatsappKycRequest::DOCUMENT_TYPES,
            'business' => DB::table('businesses')->where('id', $businessId)->first(['name', 'phone', 'email', 'public_id']),
        ]);
    }

    public function submitKyc(Request $request)
    {
        $businessId = $this->businessId();
        $latest = WhatsappKycRequest::latestFor($businessId);
        if ($latest && in_array($latest->status, ['pending', 'approved'], true)) {
            return back()->with('error', $latest->status === 'approved' ? 'Your KYC is already approved.' : 'Your KYC is already with our team. We will let you know once it is checked.');
        }
        $files = ['mimes:pdf,jpg,jpeg,png', 'max:8192'];
        $data = $request->validate([
            'legal_name' => ['required', 'string', 'max:190'], 'business_type' => ['nullable', 'string', 'max:60'],
            'registration_number' => ['nullable', 'string', 'max:80'], 'contact_name' => ['required', 'string', 'max:190'],
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+() -]{8,30}$/'], 'website' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'], 'notes' => ['nullable', 'string', 'max:2000'],
            'document_registration' => ['required', 'file', ...$files], 'document_identity' => ['required', 'file', ...$files], 'document_address' => ['nullable', 'file', ...$files],
            'consent' => ['accepted'],
        ], ['document_registration.required' => 'Please attach your business registration proof.', 'document_identity.required' => 'Please attach the owner\'s ID proof.',
            'consent.accepted' => 'Please confirm that the documents belong to this business.']);

        $publicId = (string) Str::ulid();
        $documents = [];
        foreach (array_keys(WhatsappKycRequest::DOCUMENT_TYPES) as $type) {
            $file = $request->file('document_'.$type);
            if (! $file) {
                continue;
            }
            // SECURITY: the stored name is ours (ULID + checked extension), never the uploader's file name.
            // Folder per request (its public id), so account deletion removes the whole folder (ErasureMap).
            $path = $file->storeAs('whatsapp-kyc/'.$publicId, $type.'-'.(string) Str::ulid().'.'.($file->extension() ?: 'bin'), self::DISK);
            $documents[] = ['type' => $type, 'path' => $path, 'name' => Str::limit(preg_replace('/[^A-Za-z0-9._ -]/', '_', $file->getClientOriginalName()) ?: $type, 120, ''),
                'mime' => (string) $file->getMimeType(), 'size' => $file->getSize()];
        }
        $kyc = WhatsappKycRequest::create([
            'public_id' => $publicId, 'business_id' => $businessId, 'status' => 'pending',
            'legal_name' => $data['legal_name'], 'business_type' => $data['business_type'] ?? null, 'registration_number' => $data['registration_number'] ?? null,
            'contact_name' => $data['contact_name'], 'contact_phone' => $data['contact_phone'], 'website' => $data['website'] ?? null, 'address' => $data['address'] ?? null,
            'documents' => $documents, 'notes' => $data['notes'] ?? null, 'submitted_by' => $request->user()->id, 'submitted_at' => now(),
        ]);
        // Dhanode staff see it in the platform admin; an in-app alert makes sure nobody waits for days.
        $businessName = (string) DB::table('businesses')->where('id', $businessId)->value('name');
        foreach (User::where('platform_role', 'super_admin')->where('status', 'active')->pluck('id') as $adminId) {
            rescue(fn () => MemberNotifier::send((int) $adminId, null, 'whatsapp_kyc_submitted', [
                'title' => 'WhatsApp KYC to review', 'message' => $businessName.' sent documents for Official WhatsApp.',
                'url' => route('platform-admin.whatsapp-kyc.index'), 'kyc_id' => $kyc->public_id,
            ]), null, false);
        }

        return redirect()->route('admin.whatsapp.official')->with('success', 'Thank you. Your documents are with our team. We usually check them within 1 to 2 working days and will tell you here and by notification.');
    }

    /** The business can open its own uploaded files again. */
    public function document(string $kyc, int $index): StreamedResponse
    {
        $row = WhatsappKycRequest::where('business_id', $this->businessId())->where('public_id', $kyc)->firstOrFail();

        return self::streamDocument($row, $index);
    }

    public static function streamDocument(WhatsappKycRequest $row, int $index): StreamedResponse
    {
        $document = $row->documents[$index] ?? null;
        abort_unless($document && Storage::disk(self::DISK)->exists($document['path']), 404);
        $mime = in_array($document['mime'] ?? '', ['application/pdf', 'image/jpeg', 'image/png'], true) ? $document['mime'] : 'application/octet-stream';
        $name = trim((string) preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) ($document['name'] ?? 'document')), ' .') ?: 'document';

        return Storage::disk(self::DISK)->download($document['path'], $name, ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"]);
    }

    private function businessId(): int
    {
        $id = (int) session('active_business_id');
        abort_unless($id, 422, 'Select a business before opening WhatsApp.');

        return $id;
    }
}
