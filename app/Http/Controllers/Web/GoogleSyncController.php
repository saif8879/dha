<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoogleSyncSource;
use App\Models\IntegrationConnection;
use App\Models\WhatsappAccount;
use App\Services\Auth\RbacService;
use App\Services\Google\GoogleAds;
use App\Services\Google\GoogleClient;
use App\Services\Google\GoogleFailure;
use App\Services\Google\GoogleSheets;
use App\Services\Google\GoogleSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class GoogleSyncController extends Controller
{
    public function __construct(private GoogleClient $api, private GoogleSheets $sheets, private GoogleSync $sync) {}

    private function accounts()
    {
        $business = (int) session('active_business_id');
        abort_unless($business && app(RbacService::class)->isBusinessAdmin(auth()->id(), $business), 403);

        return IntegrationConnection::where('business_id', $business)->where('branch_id', session('active_branch_id'))
            ->where('connected_by', auth()->id())->where('status', 'connected')->whereIn('provider', ['google_ads', 'google_sheets']);
    }

    private function senders()
    {
        return WhatsappAccount::where('business_id', session('active_business_id'))->where('branch_id', session('active_branch_id'))
            ->where('connection_status', 'connected')->where('provider', 'evolution');
    }

    public function index()
    {
        $accounts = $this->accounts()->get(['id', 'provider', 'connection_name', 'public_id']);
        $sources = GoogleSyncSource::where('business_id', session('active_business_id'))->whereIn('connection_id', $accounts->modelKeys())
            ->latest('id')->get()->groupBy('connection_id');

        return view('admin.integrations-system.google', [
            'accounts' => $accounts, 'sources' => $sources, 'columns' => GoogleSheets::COLUMNS,
            'senders' => $this->senders()->get(['public_id', 'display_phone_number']),
        ]);
    }

    private function sheet(Request $request): array
    {
        $values = $request->validate(['sheet' => ['required', 'string', 'max:500'], 'tab' => ['required', 'string', 'max:100']]);
        if (! preg_match('~^(?:https://docs\.google\.com/spreadsheets/d/)?([A-Za-z0-9_-]{10,150})(?:[/?#].*)?$~D', $values['sheet'], $match)) {
            throw ValidationException::withMessages(['sheet' => 'Enter a Google Sheets link or spreadsheet ID.']);
        }

        return ['sheet' => $match[1], 'tab' => $values['tab']];
    }

    public function inspect(Request $request, string $account)
    {
        $connection = $this->accounts()->where('provider', 'google_sheets')->where('public_id', $account)->firstOrFail();
        $values = $this->sheet($request);
        try {
            $headings = $this->sheets->headers($this->api->token('sheets', $connection->credentials_encrypted), $values['sheet'], $values['tab']);
        } catch (GoogleFailure $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
        $request->session()->put('google_inspect', $values + compact('account', 'headings') + ['nonce' => Str::random(32)]);

        return redirect()->route('google.sync.index', ['map' => $account])->with('success', 'Headings loaded. Choose the contact columns below.');
    }

    public function save(Request $request, string $account)
    {
        $connection = $this->accounts()->where('public_id', $account)->firstOrFail();
        abort_if($connection->provider === 'google_ads' && ! config('google.ads_enabled'), 404);
        $data = $request->validate([
            'country' => ['required', 'regex:/^\+[1-9]\d{0,3}$/D'],
            'enabled' => 'nullable|boolean', 'message' => 'nullable|string|max:1000',
            'whatsapp' => 'nullable|required_with:message|string', 'allow_welcome' => 'nullable|boolean',
        ]);
        if (! empty($data['message'])) {
            if (! $request->boolean('allow_welcome') || ! $this->senders()->where('public_id', $data['whatsapp'])->exists()) {
                return back()->with('error', 'Confirm automatic messages and select a connected WhatsApp number.');
            }
        }
        $options = ['revision' => (string) Str::ulid(), 'country' => $data['country'],
            'message' => $data['message'] ?? null, 'whatsapp' => $data['whatsapp'] ?? null];
        if ($connection->provider === 'google_sheets') {
            $preview = $request->session()->get('google_inspect');
            if (($preview['account'] ?? null) !== $account || ! isset($preview['nonce']) || $preview['nonce'] !== $request->input('preview')) {
                return back()->with('error', 'Inspect this sheet again before mapping its columns.');
            }
            $map = $request->validate([
                'map' => ['required', 'array:'.implode(',', array_keys(GoogleSheets::COLUMNS))],
                'map.*' => ['nullable', 'integer', 'distinct', Rule::in(array_keys(array_filter($preview['headings'])))],
            ])['map'];
            $map = array_filter($map, fn ($value) => filled($value));
            if (! isset($map['phone']) && ! isset($map['email'])) {
                return back()->with('error', 'Select an email or phone column.');
            }
            $options += ['sheet' => $preview['sheet'], 'tab' => $preview['tab'], 'map' => $map,
                'headers' => array_map(fn ($index) => $preview['headings'][$index], $map)];
            $key = $preview['sheet'].'|'.$preview['tab'];
        } else {
            $request->merge(['customer' => str_replace('-', '', (string) $request->string('customer')),
                'manager' => str_replace('-', '', (string) $request->string('manager')) ?: null]);
            $options += $request->validate(['customer' => 'required|digits:10', 'manager' => 'nullable|digits:10']);
            $key = $options['customer'];
        }

        $source = GoogleSyncSource::firstOrNew(['connection_id' => $connection->id, 'source_key' => hash('sha256', $key)]);
        $source->public_id ??= (string) Str::ulid();
        $lock = Cache::lock('google-sync-'.$source->public_id, 30);
        if (! $lock->get()) {
            return back()->with('error', 'A sync or change is in progress. Try again later.');
        }
        try {
            // Reconfiguration can expose historical rows. Treat this import as a new baseline.
            $source->synced_at = null;
            $source->report = null;
            $source->fill(['business_id' => $connection->business_id,
                'options' => $options, 'enabled' => $request->boolean('enabled')]);
            $source->save();
            if ($connection->provider === 'google_sheets') {
                $request->session()->forget('google_inspect');
            }
        } finally {
            $lock->release();
        }

        return $this->run($source);
    }

    private function source(string $id): GoogleSyncSource
    {
        return GoogleSyncSource::where('business_id', session('active_business_id'))->whereIn('connection_id', $this->accounts()->select('id'))
            ->when(! config('google.ads_enabled'), fn ($query) => $query->whereRelation('connection', 'provider', 'google_sheets'))
            ->where('public_id', $id)->firstOrFail();
    }

    private function run(GoogleSyncSource $source)
    {
        try {
            $report = $this->sync->run($source);

            return redirect()->route('google.sync.index')->with('success', "Imported {$report['created']} new leads. Skipped {$report['duplicate']} duplicates and {$report['invalid']} invalid rows.");
        } catch (GoogleFailure $e) {
            return redirect()->route('google.sync.index')->with('error', $e->getMessage());
        }
    }

    public function action(Request $request, string $id)
    {
        $source = $this->source($id);
        $action = $request->validate(['action' => 'required|in:sync,pause,resume,stop_messages,remove'])['action'];
        if ($action === 'sync') {
            return $this->run($source);
        }
        if ($action === 'remove') {
            $source->delete();
        } elseif ($action === 'stop_messages') {
            $source->update(['options' => array_replace($source->options, ['message' => null, 'whatsapp' => null])]);
        } else {
            $source->update(['enabled' => $action === 'resume']);
        }

        return redirect()->route('google.sync.index')->with('success', 'Source updated. Imported CRM records are retained.');
    }

    public function campaign(Request $request, string $id, GoogleAds $ads)
    {
        $source = $this->source($id);
        $connection = $source->connection;
        abort_unless($connection->provider === 'google_ads' && GoogleSync::authorized($connection), 403);
        $data = $request->validate(['campaign' => 'required|regex:/^\d{1,20}$/D', 'status' => 'required|in:ENABLED,PAUSED', 'confirm' => 'accepted']);
        $lock = Cache::lock('google-sync-'.$source->public_id, 60);
        if (! $lock->get()) {
            return back()->with('error', 'A sync or change is in progress. Try again later.');
        }
        try {
            $report = $source->refresh()->report;
            $campaign = $data['campaign'];
            $status = $report['campaigns'][$campaign]['status'] ?? null;
            abort_unless(in_array($status, ['ENABLED', 'PAUSED'], true) && $status !== $data['status'], 422);
            $ads->changeStatus($this->api->token('ads', $connection->credentials_encrypted), $source->options, $campaign, $data['status']);
            $report['campaigns'][$campaign]['status'] = $data['status'];
            $source->forceFill(['report' => $report])->save();

            return back()->with('success', 'Campaign status updated in Google Ads.');
        } catch (GoogleFailure $e) {
            return back()->with('error', $e->getMessage());
        } finally {
            $lock->release();
        }
    }

    public function disconnect(string $account)
    {
        $this->accounts()->where('public_id', $account)->firstOrFail()->delete();

        return redirect()->route('google.sync.index')->with('success', 'Disconnected from Dhanode. Imported leads have been kept.');
    }
}
