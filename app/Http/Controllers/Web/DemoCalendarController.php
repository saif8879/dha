<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Google\DemoCalendar;
use App\Services\Google\GoogleClient;
use App\Services\Google\GoogleFailure;
use App\Services\Website\DemoRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class DemoCalendarController extends Controller
{
    public function settings(Request $request, DemoCalendar $calendar)
    {
        $mine = DB::table('google_calendar_connections')->where('user_id', $request->user()->id)->first();
        $rules = json_decode($mine->availability ?? 'null', true) ?? [
            'timezone' => 'Asia/Kolkata', 'start' => '10:00', 'end' => '17:00', 'minutes' => 30, 'days' => [1, 2, 3, 4, 5],
        ];

        return view('admin.google-calendar', ['connected' => (bool) $mine, 'rules' => $rules,
            'active' => (bool) ($mine->availability ?? false), 'other' => $calendar->host() && empty($mine->availability)]);
    }

    public function update(Request $request)
    {
        $own = DB::table('google_calendar_connections')->where('user_id', $request->user()->id);
        abort_unless($own->exists(), 404);
        if ($request->input('action') === 'disconnect') {
            $own->delete();

            return back()->with('success', 'Calendar disconnected. Existing meetings remain on Google Calendar.');
        }
        if ($request->input('action') === 'disable') {
            $own->update(['availability' => null, 'updated_at' => now()]);

            return back()->with('success', 'Online demo slots paused.');
        }
        $data = $request->validate([
            'action' => 'required|in:publish', 'timezone' => 'required|timezone', 'start' => 'required|date_format:H:i',
            'end' => 'required|date_format:H:i|after:start', 'minutes' => ['required', Rule::in([15, 30, 45, 60])],
            'days' => 'required|array|min:1', 'days.*' => 'integer|between:1,7|distinct', 'confirm' => 'accepted',
        ]);
        $data['minutes'] = (int) $data['minutes'];
        if (strtotime($data['end']) - strtotime($data['start']) < $data['minutes'] * 60) {
            return back()->with('error', 'The availability window must fit at least one demo.');
        }
        DB::transaction(function () use ($own, $data) {
            DB::table('google_calendar_connections')->orderBy('id')->lockForUpdate()->get(['id']);
            DB::table('google_calendar_connections')->whereNotNull('availability')->update(['availability' => null]);
            $own->update(['availability' => json_encode($data), 'updated_at' => now()]);
        });

        return back()->with('success', 'Your calendar is now hosting website demos.');
    }

    public function slots(Request $request, DemoCalendar $calendar, GoogleClient $client)
    {
        $demo = $request->session()->get('demo_calendar');
        $host = $calendar->host();
        if (! $host || ! $demo || empty($demo['email']) || $demo['until'] <= now()->timestamp || $host->id != $demo['host']) {
            return redirect()->route('website.demo.google.result')->with('error', 'Booking expired. Our team will follow up by phone.');
        }
        try {
            $slots = $calendar->slots($host, $client->token('calendar', $host->credentials_encrypted));
        } catch (GoogleFailure) {
            return redirect()->route('website.demo.google.result')->with('error', 'Calendar is unavailable. Your demo request is saved.');
        }

        return response()->view('website.demo-slots', [
            'slots' => $slots, 'email' => $demo['email'], 'rules' => json_decode($host->availability, true),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function book(Request $request, DemoCalendar $calendar, DemoRequestService $requests)
    {
        $data = $request->validate(['slot' => 'required|integer', 'invite' => 'accepted']);
        $demo = $request->session()->get('demo_calendar');
        if (empty($demo['email']) || $demo['until'] <= now()->timestamp) {
            return redirect()->route('website.demo.google.result')->with('error', 'The booking window has expired.');
        }
        try {
            $result = $calendar->book($demo, $demo['email'], (int) $data['slot']);
        } catch (GoogleFailure $e) {
            return redirect()->route('website.demo.slots')->with('error', $e->getMessage());
        }
        $request->session()->forget('demo_calendar');
        $requests->recordBooking($demo['target'] ?? [], $result['time']);

        return redirect()->route('website.demo.google.result')->with('success', 'Demo booked for '.$result['time'].'. Your invitation will arrive by email.')
            ->with('meet', $result['meet']);
    }
}
