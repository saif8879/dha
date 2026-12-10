@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Start New Content Generation Project" 
    subtitle="Define target channel, brand kit styling, and topic prompts for automated AI generation"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Studio' => '/admin/ai-content/content-projects', 'New Project' => '#']"
>
    <x-slot:actions>
        <a href="/admin/ai-content/content-projects" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Projects</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="/admin/ai-content/prompt-studio" method="GET">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Project Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Diwali Offer Marketing Campaign" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Target Platform Channel</label>
                    <select name="platform" class="form-select">
                        <option value="instagram" selected>Instagram Post & Story</option>
                        <option value="facebook">Facebook Ad Campaign</option>
                        <option value="whatsapp">WhatsApp Broadcast Image</option>
                        <option value="linkedin">LinkedIn Professional Post</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Brand Kit Palette</label>
                    <select name="brand_kit" class="form-select">
                        <option value="1" selected>Dhanode Primary Brand Kit (Navy/Emerald)</option>
                        <option value="2">Festive Vibrant Palette</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Asset Aspect Ratio</label>
                    <select name="aspect_ratio" class="form-select">
                        <option value="1:1" selected>1:1 Square (Instagram Post)</option>
                        <option value="9:16">9:16 Vertical (Stories & Reels)</option>
                        <option value="16:9">16:9 Horizontal (Banners & Ads)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Campaign Topic / Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Describe key marketing message, offer details, and visual requirements..."></textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/admin/ai-content/content-projects" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-navy"><i class="bi bi-magic me-1"></i> Proceed to Prompt Studio</button>
            </div>
        </form>
    </div>
</div>
@endsection
