@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Website Knowledge Auto-Scrape Sync" 
    subtitle="Configure website URL crawler to ingest public pages into RAG vector database"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/ai-readiness-dashboard', 'Website Sync' => '#']"
>
    <x-slot:actions>
        <a href="/admin/ai-training/knowledge-sources" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Sources</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Target Website URL <span class="text-danger">*</span></label>
                    <input type="url" name="website_url" class="form-control" placeholder="https://yourbusiness.com" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Max Crawl Depth</label>
                    <select name="depth" class="form-select">
                        <option value="1">1 Level (Target Page Only)</option>
                        <option value="2" selected>2 Levels (Sub-pages e.g. /pricing, /about)</option>
                        <option value="3">3 Levels (Entire Domain)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Auto Sync Frequency</label>
                    <select name="frequency" class="form-select">
                        <option value="daily" selected>Daily Auto Sync</option>
                        <option value="weekly">Weekly Auto Sync</option>
                        <option value="manual">Manual Only</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/admin/ai-training/knowledge-sources" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-navy"><i class="bi bi-globe-americas me-1"></i> Launch Website Crawler</button>
            </div>
        </form>
    </div>
</div>
@endsection
