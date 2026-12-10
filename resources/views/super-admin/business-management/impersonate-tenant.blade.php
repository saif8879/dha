@extends('layouts.super-admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-info shadow-sm rounded-3">
            <div class="card-body p-4 text-center">
                <i class="bi bi-incognito text-info display-3 mb-2 d-block"></i>
                <h4 class="fw-bold text-navy">Tenant Admin Impersonation</h4>
                <p class="text-muted small mb-4">Log into Dhanode AI Admin Panel as business owner for tenant troubleshooting. All actions will be logged in Super Admin audit logs.</p>

                <form action="/admin/dashboard/owner-dashboard" method="GET">
                    <button type="submit" class="btn btn-info text-white btn-lg px-4 fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i> Start Impersonation Session</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
