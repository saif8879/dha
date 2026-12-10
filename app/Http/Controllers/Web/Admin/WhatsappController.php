<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WhatsappController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = 'connected';

        $query = DB::table('whatsapp_accounts')
            ->leftJoin('businesses', 'businesses.id', '=', 'whatsapp_accounts.business_id')
            ->leftJoin('branches', 'branches.id', '=', 'whatsapp_accounts.branch_id')
            ->leftJoin('users as connected_user', 'connected_user.id', '=', 'whatsapp_accounts.connected_by')
            ->whereNull('whatsapp_accounts.deleted_at')
            ->where('whatsapp_accounts.connection_status', 'connected');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('whatsapp_accounts.display_phone_number', 'like', "%{$q}%")
                  ->orWhere('whatsapp_accounts.business_account_name', 'like', "%{$q}%")
                  ->orWhere('whatsapp_accounts.waba_id', 'like', "%{$q}%")
                  ->orWhere('whatsapp_accounts.phone_number_id', 'like', "%{$q}%")
                  ->orWhere('businesses.name', 'like', "%{$q}%")
                  ->orWhere('branches.name', 'like', "%{$q}%");
            });
        }

        if ($status) {
            $query->where('whatsapp_accounts.connection_status', $status);
        }

        $accounts = $query->select([
            'whatsapp_accounts.*',
            'businesses.name as business_name',
            'businesses.public_id as business_public_id',
            'branches.name as branch_name',
            'branches.public_id as branch_public_id',
            'connected_user.name as connected_user_name',
            'connected_user.email as connected_user_email',
        ])
        ->selectSub(DB::table('whatsapp_contacts')->selectRaw('count(*)')->whereColumn('whatsapp_contacts.whatsapp_account_id', 'whatsapp_accounts.id'), 'contacts_count')
        ->selectSub(DB::table('whatsapp_messages')->selectRaw('count(*)')->whereColumn('whatsapp_messages.whatsapp_account_id', 'whatsapp_accounts.id'), 'messages_count')
        ->latest('whatsapp_accounts.created_at')
        ->paginate(20)
        ->withQueryString();

        $stats = [
            'total' => DB::table('whatsapp_accounts')->whereNull('deleted_at')->count(),
            'connected' => DB::table('whatsapp_accounts')->whereNull('deleted_at')->where('connection_status', 'connected')->count(),
            'disconnected' => DB::table('whatsapp_accounts')->whereNull('deleted_at')->where('connection_status', '!=', 'connected')->count(),
            'messages' => DB::table('whatsapp_messages')->count(),
        ];

        return view('admin-panel.whatsapp.index', compact('accounts', 'q', 'status', 'stats'));
    }

    public function show(string $id)
    {
        $account = DB::table('whatsapp_accounts')
            ->leftJoin('businesses', 'businesses.id', '=', 'whatsapp_accounts.business_id')
            ->leftJoin('branches', 'branches.id', '=', 'whatsapp_accounts.branch_id')
            ->leftJoin('users as connected_user', 'connected_user.id', '=', 'whatsapp_accounts.connected_by')
            ->where(is_numeric($id) ? 'whatsapp_accounts.id' : 'whatsapp_accounts.public_id', $id)
            ->whereNull('whatsapp_accounts.deleted_at')
            ->select([
                'whatsapp_accounts.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'businesses.email as business_email',
                'businesses.phone as business_phone',
                'branches.name as branch_name',
                'branches.public_id as branch_public_id',
                'branches.code as branch_code',
                'connected_user.name as connected_user_name',
                'connected_user.email as connected_user_email',
            ])
            ->first();

        abort_unless($account, 404);

        $contactsCount = DB::table('whatsapp_contacts')->where('whatsapp_account_id', $account->id)->count();
        $conversationsCount = DB::table('whatsapp_conversations')->where('whatsapp_account_id', $account->id)->count();
        $messagesCount = DB::table('whatsapp_messages')->where('whatsapp_account_id', $account->id)->count();
        $templatesCount = DB::table('whatsapp_templates')->where('whatsapp_account_id', $account->id)->count();

        $recentMessages = DB::table('whatsapp_messages')
            ->where('whatsapp_account_id', $account->id)
            ->latest('created_at')
            ->limit(10)
            ->get();

        $recentEvents = DB::table('whatsapp_webhook_events')
            ->where('phone_number_id', $account->phone_number_id)
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin-panel.whatsapp.show', compact('account', 'contactsCount', 'conversationsCount', 'messagesCount', 'templatesCount', 'recentMessages', 'recentEvents'));
    }
}
