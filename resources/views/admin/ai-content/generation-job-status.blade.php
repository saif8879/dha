@extends('layouts.admin')

@section('content')
<x-page-header 
    title="AI Generation Job Status" 
    subtitle="Track asynchronous image/video rendering job progress and credit reservations"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Studio' => '/admin/ai-content/content-projects', 'Job Status' => '#']"
>
</x-page-header>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 text-center">
                <div class="my-4">
                    <div class="spinner-border text-emerald mb-3" style="width: 3.5rem; height: 3.5rem;" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <h4 class="fw-bold text-navy">Generating Your AI Creative Asset...</h4>
                    <p class="text-muted">Job ID: <code class="text-dark">JOB-2026-0827-0042</code> • Model: Flux-1.1-Pro</p>
                    
                    <div class="progress my-4 mx-auto" style="height: 12px; max-width: 450px;">
                        <div class="progress-bar bg-emerald progress-bar-striped progress-bar-animated" style="width: 78%;">78%</div>
                    </div>
                    <small class="text-muted">Estimated time remaining: ~8 seconds</small>
                </div>

                <div class="d-flex justify-content-center gap-3 pt-3 border-top">
                    <a href="/admin/ai-content/generated-assets" class="btn btn-navy"><i class="bi bi-grid me-1"></i> View Asset Library</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
