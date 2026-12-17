@extends('layouts.admin')

@push('page-styles')
<style>
    .sales-board { scroll-snap-type: x proximity; }
    .sales-board-column { width: 280px; scroll-snap-align: start; }
    .sales-board-column.is-empty { width: 170px; }
    .sales-board-column.is-drop-target { outline: 2px dashed #0a6cff; outline-offset: 2px; }
    .sales-board-card[draggable="true"] { cursor: grab; }
</style>
@endpush

@section('content')
<x-page-header
    title="Sales Board"
    subtitle="Every lead, grouped by stage. Drag a card to another stage, or use Move on the card."
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Sales Board' => '#']"
>
    <x-slot:actions>
        <a href="{{ route('admin.leads.lead-list') }}" class="btn btn-outline-navy btn-sm"><i class="bi bi-list-ul me-1"></i> List View</a>
        <a href="{{ route('admin.leads.create-lead') }}" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Lead</a>
    </x-slot:actions>
</x-page-header>

@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

{{-- One column for every stage, also an empty one, so no lead is hidden. The board scrolls sideways. --}}
<div class="sales-board d-flex gap-3 overflow-auto pb-3 align-items-start" tabindex="0" aria-label="Sales Board stages">
    @foreach($columns as $column)
        <section class="sales-board-column card card-custom bg-light p-3 border-top border-4 flex-shrink-0 {{ $column->total ? '' : 'is-empty' }}"
            style="border-top-color: {{ $column->status->color ?: '#082B54' }} !important;"
            data-stage="{{ $column->status->code }}" data-open="{{ $column->closed ? 0 : 1 }}"
            aria-label="{{ $column->status->name }}: {{ $column->total }} {{ \Illuminate\Support\Str::plural('lead', $column->total) }}">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h6 fw-bold text-navy mb-0">{{ $column->status->name }}</h2>
                <span class="badge bg-secondary rounded-pill">{{ $column->total }}</span>
            </div>
            <div class="d-flex flex-column gap-2">
                @forelse($column->leads as $lead)
                    @php($name = trim($lead->first_name.' '.$lead->last_name) ?: 'Unnamed lead')
                    @php($budget = \App\Services\Crm\LeadCatalog::budget($lead->budget_min_minor, $lead->budget_max_minor, $lead->currency))
                    <article class="sales-board-card card p-3 shadow-sm bg-white" data-lead-card draggable="{{ $column->closed ? 'false' : 'true' }}">
                        <a href="{{ route('admin.leads.lead-details', $lead->id) }}" class="fw-bold text-navy text-decoration-none" style="overflow-wrap:anywhere">{{ $name }}</a>
                        <span class="text-muted small">{{ $lead->mobile ?: ($lead->email ?: 'No contact detail') }}</span>
                        <span class="text-muted small mt-1">{{ $lead->assigned_to_name ?: 'Unassigned' }} · {{ \App\Services\Crm\LeadCatalog::priority($lead->priority) }} priority</span>
                        @if($budget)<span class="small mt-1">{{ $budget }}</span>@endif
                        @unless($column->closed)
                            <form method="POST" action="{{ route('admin.leads.progress', $lead->id) }}" class="d-flex gap-1 mt-2" data-move-form>
                                @csrf
                                <label class="visually-hidden" for="move-{{ $lead->id }}">Move {{ $name }} to</label>
                                <select id="move-{{ $lead->id }}" name="status" class="form-select form-select-sm">
                                    @foreach($openStatuses as $status)<option value="{{ $status->code }}" @selected($status->code === $column->status->code)>{{ $status->name }}</option>@endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-navy">Move</button>
                            </form>
                        @endunless
                    </article>
                @empty
                    <p class="text-muted small mb-0">No leads</p>
                @endforelse
                @if($column->total > $column->leads->count())
                    <a class="small" href="{{ route('admin.leads.lead-list', ['status' => $column->status->code]) }}">See all {{ $column->total }} leads</a>
                @endif
            </div>
        </section>
    @endforeach
</div>
<p class="small text-muted mt-2 mb-0">To close a lead as Won, Lost or Not Interested, open the lead and use Close lead.</p>

<script>
(function () {
    // Dropping a card on another open stage sends the card's own Move form, so it works the same as the button.
    let dragged = null;
    document.querySelectorAll('[data-lead-card][draggable="true"]').forEach(function (card) {
        card.addEventListener('dragstart', function (event) {
            dragged = card;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', '');
            card.classList.add('opacity-50');
        });
        card.addEventListener('dragend', function () {
            card.classList.remove('opacity-50');
            dragged = null;
            document.querySelectorAll('.sales-board-column.is-drop-target').forEach(column => column.classList.remove('is-drop-target'));
        });
    });
    document.querySelectorAll('.sales-board-column[data-open="1"]').forEach(function (column) {
        column.addEventListener('dragover', function (event) {
            if (dragged) {
                event.preventDefault();
                column.classList.add('is-drop-target');
            }
        });
        column.addEventListener('dragleave', function (event) {
            if (! column.contains(event.relatedTarget)) {
                column.classList.remove('is-drop-target');
            }
        });
        column.addEventListener('drop', function (event) {
            event.preventDefault();
            column.classList.remove('is-drop-target');
            const form = dragged && dragged.querySelector('[data-move-form]');
            if (! form || form.querySelector('select').value === column.dataset.stage) {
                return;
            }
            form.querySelector('select').value = column.dataset.stage;
            form.submit();
        });
    });
})();
</script>
@endsection
