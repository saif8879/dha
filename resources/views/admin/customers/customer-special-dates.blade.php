@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Customer Special Dates Tracker" 
    subtitle="Track birthdays, anniversaries, renewal milestones, and automated greeting triggers for {{ $customer->first_name ?? 'Customer' }} {{ $customer->last_name ?? '' }}"
    :breadcrumbs="[
        'Dashboard' => '/admin/dashboard/owner-dashboard', 
        'Customers' => '/admin/customers/customer-list', 
        ($customer->first_name ?? 'Profile') => '/admin/customers/customer-details/' . ($id ?? 1),
        'Special Dates' => '#'
    ]"
>
    <x-slot:actions>
        <a href="/admin/customers/customer-details/{{ $id ?? 1 }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Profile</a>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#addDateModal"><i class="bi bi-plus-lg me-1"></i> Add Special Date</button>
    </x-slot:actions>
</x-page-header>

@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
{{-- The add and edit forms are in pop-ups, so problems are listed here after the page reloads. --}}
@if($errors->any())<div class="alert alert-danger" role="alert"><div class="fw-semibold mb-1">The date was not saved:</div><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-calendar-heart me-2 text-danger"></i>Recorded Special Dates</h6>
        <span class="badge bg-light text-dark fw-normal">{{ count($dates) }} Events</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Event Title</th>
                        <th>Event Date</th>
                        <th>Recurrence</th>
                        <th>Auto Greeting Trigger</th>
                        <th>Notes</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dates as $d)
                        @php
                            $icon = match($d->event_type ?? 'custom') {
                                'birthday' => 'bi-gift text-danger',
                                'anniversary' => 'bi-heart-fill text-danger',
                                'renewal' => 'bi-arrow-repeat text-primary',
                                'milestone' => 'bi-trophy-fill text-warning',
                                default => 'bi-calendar-event text-teal'
                            };
                            $eventCarbon = \Carbon\Carbon::parse($d->event_date);
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi {{ $icon }} fs-5"></i>
                                    <div>
                                        <div class="fw-semibold text-navy">{{ $d->event_name }}</div>
                                        <small class="text-muted text-capitalize">{{ str_replace('_', ' ', $d->event_type) }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $eventCarbon->format('d M Y') }}</span>
                            </td>
                            <td>
                                @if($d->recurs_yearly)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Annual</span>
                                @else
                                    <span class="badge bg-light text-muted border">One-time</span>
                                @endif
                            </td>
                            <td>
                                @if($d->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i> Enabled</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border"><i class="bi bi-dash-circle me-1"></i> Disabled</span>
                                @endif
                            </td>
                            <td>
                                <span class="text-muted small">{{ $d->notes ?: '—' }}</span>
                            </td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-light border me-1" title="Edit Date" data-bs-toggle="modal" data-bs-target="#editDateModal{{ $d->id }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="{{ route('admin.customers.customer-special-dates.destroy', [$id, $d->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to remove this special date?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Date">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary"></i>
                                <div class="fw-semibold mb-1">No special dates recorded for this customer yet.</div>
                                <small class="text-muted d-block mb-3">Add birthdays, anniversaries, or subscription renewals to trigger automated greetings.</small>
                                <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#addDateModal">
                                    <i class="bi bi-plus-lg me-1"></i> Add First Special Date
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Special Date Modal -->
<div class="modal fade" id="addDateModal" tabindex="-1" aria-labelledby="addDateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.customers.customer-special-dates.store', $id) }}" method="POST">
                @csrf
                <div class="modal-header bg-navy text-white">
                    <h6 class="modal-title fw-bold" id="addDateModalLabel"><i class="bi bi-calendar-plus me-2"></i>Add Special Date Event</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Event Title <span class="text-danger">*</span></label>
                        <input type="text" name="event_name" class="form-control" placeholder="e.g. Customer Birthday, Work Anniversary" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">Event Type <span class="text-danger">*</span></label>
                            <select name="event_type" class="form-select" required>
                                <option value="birthday">Birthday</option>
                                <option value="anniversary">Anniversary</option>
                                <option value="renewal">Service Renewal</option>
                                <option value="milestone">Milestone</option>
                                <option value="custom">Custom Event</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">Event Date <span class="text-danger">*</span></label>
                            <input type="date" name="event_date" class="form-control" required value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="card bg-light border-0 p-3 mb-3">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="recurs_yearly" id="addRecursYearly" value="1" checked>
                            <label class="form-check-label fw-semibold text-navy small" for="addRecursYearly">Recurs Yearly (Annual event)</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="addAutoGreeting" value="1" checked>
                            <label class="form-check-label fw-semibold text-navy small" for="addAutoGreeting">Enable Automated Greeting Trigger</label>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small text-secondary">Notes (Optional)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Add special reminders or greeting instructions..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Save Event</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modals for Each Date -->
@foreach($dates as $dateItem)
<div class="modal fade" id="editDateModal{{ $dateItem->id }}" tabindex="-1" aria-labelledby="editDateModalLabel{{ $dateItem->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.customers.customer-special-dates.update', [$id, $dateItem->id]) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-navy text-white">
                    <h6 class="modal-title fw-bold" id="editDateModalLabel{{ $dateItem->id }}"><i class="bi bi-pencil-square me-2"></i>Edit Special Date</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Event Title <span class="text-danger">*</span></label>
                        <input type="text" name="event_name" class="form-control" value="{{ $dateItem->event_name }}" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">Event Type <span class="text-danger">*</span></label>
                            <select name="event_type" class="form-select" required>
                                <option value="birthday" {{ ($dateItem->event_type ?? '') === 'birthday' ? 'selected' : '' }}>Birthday</option>
                                <option value="anniversary" {{ ($dateItem->event_type ?? '') === 'anniversary' ? 'selected' : '' }}>Anniversary</option>
                                <option value="renewal" {{ ($dateItem->event_type ?? '') === 'renewal' ? 'selected' : '' }}>Service Renewal</option>
                                <option value="milestone" {{ ($dateItem->event_type ?? '') === 'milestone' ? 'selected' : '' }}>Milestone</option>
                                <option value="custom" {{ ($dateItem->event_type ?? '') === 'custom' ? 'selected' : '' }}>Custom Event</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">Event Date <span class="text-danger">*</span></label>
                            <input type="date" name="event_date" class="form-control" value="{{ \Carbon\Carbon::parse($dateItem->event_date)->format('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="card bg-light border-0 p-3 mb-3">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="recurs_yearly" id="editRecursYearly{{ $dateItem->id }}" value="1" {{ $dateItem->recurs_yearly ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-navy small" for="editRecursYearly{{ $dateItem->id }}">Recurs Yearly (Annual event)</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="editAutoGreeting{{ $dateItem->id }}" value="1" {{ $dateItem->is_active ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-navy small" for="editAutoGreeting{{ $dateItem->id }}">Enable Automated Greeting Trigger</label>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small text-secondary">Notes (Optional)</label>
                        <textarea name="notes" class="form-control" rows="2">{{ $dateItem->notes }}</textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Update Event</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection
