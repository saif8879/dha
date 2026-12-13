@extends('layouts.super-admin')

@section('content')
@php
    $status = \App\Services\Support\SupportDesk::status($ticket->status);
    $finished = in_array($status, \App\Services\Support\SupportDesk::FINISHED, true);
    $when = fn ($date) => filled($date) ? \Illuminate\Support\Carbon::parse($date)->format('d M Y, h:i A') : 'Not recorded';
    $label = fn ($text) => filled($text) ? ucfirst(strtolower(str_replace('_', ' ', $text))) : 'Not recorded';
    $details = [
        'Business' => $ticket->business_name ?: 'Not recorded',
        'From' => ($ticket->user_name ?: 'Deleted user').($ticket->user_email ? ' ('.$ticket->user_email.')' : ''),
        'Sent' => $when($ticket->created_at),
        'Topic' => $label($ticket->category),
        'Priority' => $label($ticket->priority),
        'Status' => \App\Services\Support\SupportDesk::STATUSES[$status],
        'Last message' => $when($ticket->last_response_at),
    ];
@endphp
<x-page-header :title="$ticket->subject ?: 'Support ticket'" :subtitle="$ticket->ticket_number">
    <x-slot:actions>
        @if($ticket->business_public_id)
            <a href="{{ route('platform-admin.businesses.show', $ticket->business_public_id) }}" class="btn btn-outline-primary">Open business</a>
        @endif
        <a href="{{ route('super-admin.operations-support.support-ticket-queue') }}" class="btn btn-primary">All tickets</a>
    </x-slot:actions>
</x-page-header>

<div class="card p-4 mb-4">
    <div class="row g-3">
        @foreach($details as $name => $value)
            <div class="col-sm-6 col-lg-4"><small class="text-muted d-block">{{ $name }}</small>{{ $value }}</div>
        @endforeach
    </div>
</div>

<form method="post" action="{{ route('super-admin.operations-support.support-tickets.status', $ticket->id) }}" class="card p-3 mb-4">
    @csrf
    <label for="ticket-status" class="form-label">Change status</label>
    <div class="d-flex flex-wrap gap-2">
        <select id="ticket-status" name="status" class="form-select w-auto">
            @foreach(\App\Services\Support\SupportDesk::STATUSES as $value => $name)
                <option value="{{ $value }}" @selected($value === $status)>{{ $name }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary">Save status</button>
    </div>
    @error('status')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
</form>

@if($messages->where('sender_user_id', $ticket->user_id)->isEmpty())
    <div class="card p-3 mb-3"><div style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $ticket->description }}</div></div>
@endif
@foreach($messages as $entry)
    <div class="card p-3 mb-3">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
            <div>
                <strong>{{ $entry->sender_name ?: 'Deleted user' }}</strong>
                @if((int) $entry->sender_user_id !== (int) $ticket->user_id)
                    <span class="badge bg-primary">Dhanode team</span>
                @endif
                @if(filter_var($entry->is_internal, FILTER_VALIDATE_BOOLEAN))
                    <span class="badge bg-warning text-dark">Internal note</span>
                @endif
            </div>
            <small class="text-muted">{{ $when($entry->created_at) }}</small>
        </div>
        <div style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $entry->message }}</div>
        @foreach($files[$entry->id] ?? [] as $file)
            <a class="small mt-2" href="{{ route('super-admin.operations-support.support-attachments.download', $file->id) }}"><i class="bi bi-paperclip"></i> Download {{ $file->original_name ?: 'file' }}</a>
        @endforeach
    </div>
@endforeach

<form method="post" action="{{ route('super-admin.operations-support.support-tickets.write', $ticket->id) }}" class="card p-3 mt-4">
    @csrf
    <label for="ticket-message" class="form-label">{{ $finished ? 'Internal note' : 'Your message' }}</label>
    <textarea id="ticket-message" name="message" rows="5" maxlength="10000" required class="form-control">{{ old('message') }}</textarea>
    @error('message')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
    @error('send_as')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
        @unless($finished)
            <button name="send_as" value="reply" class="btn btn-primary">Send to customer</button>
        @endunless
        <button name="send_as" value="note" class="btn btn-outline-primary">Save as internal note</button>
        <small class="text-muted">{{ $finished ? 'To answer the customer, set the status to Open first.' : 'The customer cannot see internal notes.' }}</small>
    </div>
</form>
@endsection
