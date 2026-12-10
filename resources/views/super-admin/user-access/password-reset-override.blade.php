@extends('layouts.super-admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4">
                <h5 class="fw-bold text-navy mb-3"><i class="bi bi-key me-2"></i>Super Admin Password Reset Override</h5>
                <form action="#" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Target Admin / User Email</label>
                        <input type="email" class="form-control" value="superadmin@dhanode.ai">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">New Master Password</label>
                        <input type="password" class="form-control" placeholder="••••••••••••" required>
                    </div>
                    <div class="d-flex justify-content-end pt-3 border-top">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Override Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
