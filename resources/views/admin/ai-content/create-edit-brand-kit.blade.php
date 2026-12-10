@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Create / Edit Brand Kit" 
    subtitle="Set color codes, typography preferences, and visual design rules applied to AI-generated images"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Studio' => '/admin/ai-content/brand-kits', 'Form' => '#']"
>
    <x-slot:actions>
        <a href="/admin/ai-content/brand-kits" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Brand Kits</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Brand Kit Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="Primary Business Brand Kit" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Primary Brand Color (Hex Code)</label>
                    <input type="color" name="primary_color" class="form-control form-control-color w-100" value="#082B54">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Secondary Accent Color (Hex Code)</label>
                    <input type="color" name="secondary_color" class="form-control form-control-color w-100" value="#08A873">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Primary Font Family</label>
                    <select name="font" class="form-select">
                        <option value="Inter" selected>Inter (Modern Sans)</option>
                        <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
                        <option value="Roboto">Roboto</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/admin/ai-content/brand-kits" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Save Brand Kit Config</button>
            </div>
        </form>
    </div>
</div>
@endsection
