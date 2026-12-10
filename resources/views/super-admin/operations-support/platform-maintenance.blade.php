@extends('layouts.super-admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-warning shadow-sm rounded-3">
            <div class="card-body p-4 text-center">
                <i class="bi bi-tools text-warning display-3 mb-2 d-block"></i>
                <h4 class="fw-bold text-navy">Platform Maintenance Mode Toggle</h4>
                <p class="text-muted small mb-4">Enabling Maintenance Mode will restrict tenant access and display a scheduled maintenance screen.</p>

                <div class="form-check form-switch d-inline-block mb-4 fs-5">
                    <input class="form-check-input" type="checkbox" id="maintSwitch">
                    <label class="form-check-label fw-bold text-navy" for="maintSwitch">Maintenance Mode OFF</label>
                </div>
                <div>
                    <button class="btn btn-warning px-4"><i class="bi bi-shield-lock me-1"></i> Save Maintenance Setting</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
