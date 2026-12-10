@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Ticket Queue & Agent Workload Assignment</h4>
        <p class="text-muted small mb-0">Re-assign open ticket queues to available Super Admin support specialists</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold">Select Support Agent</label>
                <select name="agent_id" class="form-select">
                    <option value="1">Vikram Support Tech (4 Open Tickets)</option>
                    <option value="2">Ananya Security Lead (1 Open Ticket)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Assign Ticket</button>
        </form>
    </div>
</div>
@endsection
