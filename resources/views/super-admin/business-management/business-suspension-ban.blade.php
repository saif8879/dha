@extends('layouts.super-admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-warning shadow-sm rounded-3">
            <div class="card-body p-4 text-center">
                <i class="bi bi-slash-circle text-warning display-3 mb-2 d-block"></i>
                <h4 class="fw-bold text-navy">Tenant Suspension & Access Restriction</h4>
                <p class="text-muted small mb-4">Temporarily block tenant login or ban business account due to TOS violation or non-payment</p>

                <form action="#" method="POST">
                    @csrf
                    <div class="mb-3 text-start">
                        <label class="form-label fw-semibold">Suspension Reason</label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="Provide internal notes explaining why tenant access is being restricted..."></textarea>
                    </div>

                    <div class="d-flex justify-content-between pt-3 border-top">
                        <a href="/super-admin/business-management/business-directory" class="btn btn-light">Cancel</a>
                        <button type="submit" class="btn btn-warning"><i class="bi bi-pause-circle me-1"></i> Suspend Business Access</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
