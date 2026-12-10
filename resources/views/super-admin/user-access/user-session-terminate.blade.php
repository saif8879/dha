@extends('layouts.super-admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-danger shadow-sm rounded-3 text-center p-4">
            <i class="bi bi-x-circle text-danger display-3 mb-2 d-block"></i>
            <h4 class="fw-bold text-navy">Emergency Session Revocation</h4>
            <p class="text-muted small mb-4">Instantly terminate all active sessions and OAuth refresh tokens for user account across all devices</p>

            <form action="#" method="POST">
                @csrf
                <button type="submit" class="btn btn-danger btn-lg px-4"><i class="bi bi-shield-slash me-1"></i> Revoke All Active Sessions</button>
            </form>
        </div>
    </div>
</div>
@endsection
