@extends('layouts.admin')

@section('content')
<x-page-header
    :title="$kit ? 'Edit Brand Kit' : 'Create Brand Kit'"
    subtitle="AI images follow the logo, colours and tone you save here"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Brand kits' => '/admin/ai-content/brand-kits', ($kit ? 'Edit' : 'Create') => '#']"
/>

@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ $kit ? route('admin.ai-content.brand-kits.update', $kit->id) : route('admin.ai-content.brand-kits.store') }}" enctype="multipart/form-data" class="card card-custom p-4">
    @csrf
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="kitName">Name</label>
            <input id="kitName" type="text" name="name" maxlength="150" required class="form-control" value="{{ old('name', $kit->name ?? '') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="kitLogo">Logo</label>
            <input id="kitLogo" type="file" name="logo_file" accept=".png,.jpg,.jpeg,.webp" class="form-control">
            <div class="form-text">{{ filled($kit->logo_path ?? null) ? 'A logo is saved. Choose a file only to replace it.' : 'PNG, JPG or WebP, up to 4 MB.' }}</div>
        </div>
        @foreach(['primary_color' => 'Main colour', 'secondary_color' => 'Second colour', 'accent_color' => 'Highlight colour'] as $field => $label)
        <div class="col-md-4">
            <label class="form-label fw-semibold" for="kit_{{ $field }}">{{ $label }}</label>
            <input id="kit_{{ $field }}" type="text" name="{{ $field }}" maxlength="7" placeholder="#1A2B3C" class="form-control" value="{{ old($field, $kit->$field ?? '') }}">
        </div>
        @endforeach
        @foreach(['font_heading' => 'Heading font', 'font_body' => 'Text font'] as $field => $label)
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="kit_{{ $field }}">{{ $label }}</label>
            <input id="kit_{{ $field }}" type="text" name="{{ $field }}" maxlength="100" class="form-control" value="{{ old($field, $kit->$field ?? '') }}">
        </div>
        @endforeach
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="kitTone">Tone</label>
            <textarea id="kitTone" name="tone_of_voice" maxlength="500" rows="4" class="form-control" placeholder="For example: friendly and simple">{{ old('tone_of_voice', $kit->tone_of_voice ?? '') }}</textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="kitRules">Rules, one on each line</label>
            <textarea id="kitRules" name="brand_rules" maxlength="5000" rows="4" class="form-control" placeholder="For example: keep the logo on a white background">{{ old('brand_rules', $rulesText) }}</textarea>
        </div>
        <div class="col-12">
            @if($isDefault)
                <p class="text-muted mb-0">AI images use this kit.</p>
            @else
                <label class="form-check"><input type="checkbox" name="is_default" value="1" class="form-check-input" @checked(old('is_default'))> <span class="form-check-label">Use this kit for AI images</span></label>
            @endif
        </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
        <a href="{{ route('admin.ai-content.brand-kits') }}" class="btn btn-light">Cancel</a>
        <button type="submit" class="btn btn-navy">Save brand kit</button>
    </div>
</form>
@endsection
