<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Billing\PlanCatalogService;
use App\Services\TrainingDemoBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PublicWebsiteController extends Controller
{
    public function home(PlanCatalogService $catalog): Response
    {
        return Inertia::render('Website/Home', ['pricing' => $catalog->forWebsite()]);
    }

    public function pricing(PlanCatalogService $catalog): Response
    {
        return Inertia::render('Website/Pricing', ['pricing' => $catalog->forWebsite()]);
    }

    public function demo(TrainingDemoBookingService $booking): Response
    {
        $start = now(TrainingDemoBookingService::TIMEZONE);
        $end = $start->copy()->addDays(6);
        $dates = collect($booking->slots($start->toDateString(), $end->toDateString()))
            ->map(fn (array $slot) => Carbon::parse($slot['starts_at']))
            ->groupBy(fn (Carbon $slot) => $slot->toDateString())
            ->map(fn ($slots, string $date) => [
                'date' => $date,
                'label' => $slots->first()->format('D, d M'),
                'slots' => $slots->map(fn (Carbon $slot) => [
                    'value' => $slot->format('H:i'),
                    'label' => $slot->format('g:i A'),
                ])->values()->all(),
            ])->values()->all();

        return Inertia::render('Website/Demo', [
            'bookingWindow' => ['min' => $start->toDateString(), 'max' => $end->toDateString()],
            'availableDates' => $dates,
        ]);
    }

    public function contact(Request $request): RedirectResponse
    {
        return $this->sendEnquiry($request->validate($this->enquiryRules()), 'Dhanode website enquiry');
    }

    public function requestDemo(Request $request, TrainingDemoBookingService $booking): RedirectResponse
    {
        $data = $request->validate(array_replace($this->enquiryRules(), [
            'message' => ['nullable', 'string', 'max:3000'],
            'business_type' => ['required', 'string', 'max:120'],
            'team_size' => ['required', 'string', 'max:40'],
            'primary_goal' => ['required', 'string', 'max:200'],
            'preferred_date' => ['required', 'date_format:Y-m-d'],
            'preferred_time' => ['required', 'date_format:H:i'],
        ]));
        $start = now(TrainingDemoBookingService::TIMEZONE);
        $end = $start->copy()->addDays(6);
        $requestedSlot = str_replace(['-', ':'], '', $data['preferred_date'].$data['preferred_time']);
        if (! in_array($requestedSlot, array_column($booking->slots($start->toDateString(), $end->toDateString()), 'slot_id'), true)) {
            throw ValidationException::withMessages(['preferred_time' => 'Choose an available demo time.']);
        }
        $data['timezone'] = TrainingDemoBookingService::TIMEZONE;

        return $this->sendEnquiry($data, 'Dhanode demo request');
    }

    private function enquiryRules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'regex:/^\+?[0-9][0-9 ()-]{5,23}[0-9]$/D'],
            'email' => ['required', 'email', 'max:190'],
            'business_name' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:3000'],
        ];
    }

    private function sendEnquiry(array $data, string $subject): RedirectResponse
    {
        $recipient = config('mail.website_enquiry_address');
        if (! $recipient || in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['log', 'array', null], true)) {
            throw ValidationException::withMessages(['email' => 'Online enquiries are temporarily unavailable.']);
        }
        $lines = [];
        foreach ($data as $name => $value) {
            $lines[] = str_replace('_', ' ', ucfirst($name)).":\n".$value;
        }
        try {
            Mail::raw(implode("\n\n", $lines), fn ($mail) => $mail->to($recipient)->subject($subject));
        } catch (TransportExceptionInterface) {
            throw ValidationException::withMessages(['email' => 'We could not send your enquiry. Please try again later.']);
        }

        return back()->with('success', 'Your request was sent. Our team will contact you.');
    }
}
