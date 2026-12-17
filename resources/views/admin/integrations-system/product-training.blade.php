@extends('layouts.admin')
@section('content')
{{-- The loop variables are not called $slot: the layout prints a variable with that name. --}}
<x-page-header title="Product Training" subtitle="Book a free product training session for this business. Times are in Indian time (IST)." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Help & Support'=>route('admin.integrations-system.support-tickets'),'Product Training'=>'#']"/>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-4"><div class="col-lg-5"><div class="card shadow-sm border-0"><div class="card-body"><form method="post" action="{{ route('admin.integrations-system.product-training.store') }}">@csrf
    <label class="form-label" for="training-topic">Topic</label><input id="training-topic" class="form-control mb-3" name="topic" maxlength="200" required value="{{ old('topic') }}" placeholder="For example: using the WhatsApp inbox">
    <label class="form-label" for="training-slot">Available time</label>
    <select id="training-slot" class="form-select mb-3" name="scheduled_at" required>
        @forelse($trainingSlots as $choice)<option value="{{ $choice['value'] }}" @selected(old('scheduled_at') === $choice['value'])>{{ $choice['label'] }}</option>@empty<option value="" disabled selected>No times free this week</option>@endforelse
    </select>
    <button class="btn btn-navy" @disabled($trainingSlots->isEmpty())>Book session</button></form></div></div></div>
<div class="col-lg-7"><div class="card shadow-sm border-0"><div class="card-header bg-white fw-bold">Bookings</div><div class="table-responsive"><table class="table"><thead><tr><th>When</th><th>Status</th><th>Topic</th></tr></thead><tbody>
    @forelse($bookings as $booking)@php($details = json_decode($booking->payload, true) ?: [])<tr><td class="text-nowrap">{{ \App\Support\IndiaTime::short($booking->scheduled_at) }}</td><td>{{ ucfirst($booking->status) }}</td><td>{{ $details['topic'] ?? 'Product training' }}</td></tr>@empty<tr><td colspan="3" class="text-muted">No bookings yet.</td></tr>@endforelse
</tbody></table></div>@if($bookings->hasPages()){{ $bookings->links() }}@endif</div></div></div>
@endsection
