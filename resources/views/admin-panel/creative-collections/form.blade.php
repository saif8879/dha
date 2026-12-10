@extends('admin-panel.layout')
@section('title', isset($item) ? 'Edit Creative - ' . $item->title : 'Upload Media / Add Creative')

@section('content')
<style>
.form-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 22px;
}
.breadcrumbs {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    color: var(--muted);
    margin-bottom: 6px;
}
.breadcrumbs a {
    color: var(--muted);
    text-decoration: none;
    transition: color 0.15s;
}
.breadcrumbs a:hover {
    color: var(--blue);
}

.form-layout-grid {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 24px;
    align-items: start;
}
@media (max-width: 1024px) {
    .form-layout-grid {
        grid-template-columns: 1fr;
    }
}

.form-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
    border: 1px solid #e2e8f0;
    margin-bottom: 20px;
}
.form-card-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    margin: 0 0 16px 0;
    display: flex;
    align-items: center;
    gap: 9px;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 12px;
}
.form-card-title svg {
    color: var(--blue);
}

.form-group {
    margin-bottom: 16px;
}
.form-group:last-child {
    margin-bottom: 0;
}
.form-label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: var(--navy);
    margin-bottom: 6px;
}
.form-label .required-star {
    color: #ef4444;
}
.form-hint {
    font-size: 11px;
    color: var(--muted);
    margin-top: 4px;
    line-height: 1.4;
}

.form-row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}
@media (max-width: 640px) {
    .form-row-2 {
        grid-template-columns: 1fr;
    }
}

.form-control-input, .form-control-textarea, .form-control-select {
    width: 100%;
    padding: 10px 13px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    font-size: 13px;
    color: var(--navy);
    outline: none;
    transition: all 0.2s ease;
    box-sizing: border-box;
    font-family: inherit;
}
.form-control-input:focus, .form-control-textarea:focus, .form-control-select:focus {
    border-color: var(--blue);
    box-shadow: 0 0 0 3px rgba(22, 119, 255, 0.12);
}
.is-invalid {
    border-color: #ef4444 !important;
    background-color: #fffafb !important;
}
.invalid-feedback {
    font-size: 11px;
    color: #ef4444;
    font-weight: 600;
    margin-top: 4px;
}

/* Media Type Radio Selector */
.type-radio-group {
    display: flex;
    gap: 12px;
    margin-bottom: 16px;
}
.type-radio-option {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 16px;
    border-radius: 12px;
    border: 2px solid #e2e8f0;
    background: #f8fafc;
    cursor: pointer;
    font-weight: 700;
    font-size: 13px;
    color: var(--navy);
    transition: all 0.2s ease;
}
.type-radio-option input {
    display: none;
}
.type-radio-option:hover {
    border-color: #bfdbfe;
    background: #eff6ff;
}
.type-radio-option.active {
    border-color: var(--blue);
    background: #eff6ff;
    color: var(--blue);
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.12);
}

/* Dropzone Upload Box */
.dropzone-box {
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    padding: 24px 20px;
    text-align: center;
    background: #fafcff;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
}
.dropzone-box:hover {
    border-color: var(--blue);
    background: #eff6ff;
}
.dropzone-box input[type="file"] {
    position: absolute;
    inset: 0;
    opacity: 0;
    cursor: pointer;
    width: 100%;
    height: 100%;
}

/* Variable token buttons */
.var-token-btn {
    display: inline-flex;
    align-items: center;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    font-family: monospace;
    cursor: pointer;
    transition: all 0.15s ease;
}
.var-token-btn:hover {
    background: #1d4ed8;
    color: #ffffff;
    border-color: #1d4ed8;
}

/* Live Reactive Preview Box */
.preview-sticky-wrap {
    position: sticky;
    top: 90px;
}
.preview-card {
    background: #ffffff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
    border: 1px solid #e2e8f0;
}
.preview-media-box {
    position: relative;
    width: 100%;
    height: 240px;
    background: #0f172a;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.preview-media-box img,
.preview-media-box video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.preview-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(6, 26, 58, 0.15) 0%, rgba(6, 26, 58, 0.8) 100%);
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    pointer-events: none;
}
.preview-body {
    padding: 16px;
    background: #ffffff;
}

.submit-bar {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid #e2e8f0;
}
</style>

<div class="form-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <a href="{{ route('platform-admin.creative-collections.index') }}">Image &amp; Video Collections</a>
            <span>/</span>
            <span style="color:var(--blue);">{{ isset($item) ? 'Edit Creative' : 'Upload Creative' }}</span>
        </div>
        <h1 class="title">{{ isset($item) ? 'Edit Creative Asset' : 'Upload Media / Add Creative' }}</h1>
        <div class="subtitle">
            {{ isset($item) ? 'Update creative details, adaptive prompt template, media files, or display sequence.' : 'Add curated AI photos and video reels with customizable prompt templates for businesses.' }}
        </div>
    </div>
    <div>
        <a href="{{ route('platform-admin.creative-collections.index') }}" class="btn secondary">
            &larr; Cancel
        </a>
    </div>
</div>

@if($errors->any())
<div class="error" style="margin-bottom:20px; border-radius:12px;">
    <b>Please resolve the following issues:</b>
    <ul style="margin:6px 0 0 16px; padding:0;">
        @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

<form action="{{ isset($item) ? route('platform-admin.creative-collections.update', $item->public_id) : route('platform-admin.creative-collections.store') }}" 
      method="POST" 
      enctype="multipart/form-data" 
      id="creativeForm">
    @csrf
    @if(isset($item))
        @method('PUT')
    @endif

    <div class="form-layout-grid">
        <!-- Left: Form Input Cards -->
        <div>
            <!-- Card 1: Media Type & Upload -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    <span>Media Type &amp; Asset Upload</span>
                </div>

                <!-- Media Type Radio Switcher -->
                <div class="form-group">
                    <label class="form-label">Creative Media Type <span class="required-star">*</span></label>
                    <div class="type-radio-group">
                        <label class="type-radio-option {{ old('media_type', $item->media_type ?? 'image') === 'image' ? 'active' : '' }}" id="typeOptionImage">
                            <input type="radio" name="media_type" value="image" {{ old('media_type', $item->media_type ?? 'image') === 'image' ? 'checked' : '' }} onchange="switchMediaType('image')">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            AI Photo / Image
                        </label>
                        <label class="type-radio-option {{ old('media_type', $item->media_type ?? '') === 'video' ? 'active' : '' }}" id="typeOptionVideo">
                            <input type="radio" name="media_type" value="video" {{ old('media_type', $item->media_type ?? '') === 'video' ? 'checked' : '' }} onchange="switchMediaType('video')">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                            AI Video / Reel
                        </label>
                    </div>
                </div>

                <!-- File Upload Dropzone -->
                <div class="form-group">
                    <label class="form-label" for="media_file">
                        Upload Media File <span class="required-star" id="fileRequiredStar">{{ isset($item) ? '' : '*' }}</span>
                    </label>
                    <div class="dropzone-box" id="dropzoneWrap">
                        <input type="file" 
                               id="media_file" 
                               name="media_file" 
                               accept="image/*,video/*" 
                               onchange="handleMediaFileSelect(this)">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="color:var(--blue); margin-bottom:8px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <div style="font-weight:700; color:var(--navy); font-size:13px;" id="dropzoneLabel">
                            Click to browse or drag &amp; drop file here
                        </div>
                        <div class="form-hint" id="dropzoneHint">
                            Supports JPG, PNG, WEBP, GIF (up to 20MB) or MP4, WEBM, MOV (up to 100MB)
                        </div>
                    </div>
                    @error('media_file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <!-- External URL option -->
                <div class="form-group" style="margin-top:14px;">
                    <label class="form-label" for="media_url">Or External Media URL (Optional)</label>
                    <input type="url" 
                           id="media_url" 
                           name="media_url" 
                           class="form-control-input @error('media_url') is-invalid @enderror" 
                           placeholder="https://your-cdn.com/creatives/asset.mp4" 
                           value="{{ old('media_url', (isset($item) && str_starts_with($item->media_path, 'http')) ? $item->media_path : '') }}"
                           oninput="handleMediaUrlInput(this.value)">
                    <div class="form-hint">Provide an external hosted URL if the asset is hosted on S3, Cloudflare, or CDN.</div>
                    @error('media_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <!-- Video Thumbnail (Poster) -->
                <div class="form-group" id="thumbSection" style="margin-top:14px;">
                    <label class="form-label" for="thumbnail_file">Cover / Poster Thumbnail (Recommended for Videos)</label>
                    <input type="file" 
                           id="thumbnail_file" 
                           name="thumbnail_file" 
                           class="form-control-input" 
                           accept="image/*"
                           onchange="handleThumbFileSelect(this)">
                    <div class="form-hint">JPG, PNG, or WEBP image to display before playback starts.</div>
                </div>
            </div>

            <!-- Card 2: Creative Information -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                    <span>Creative Title &amp; Display Settings</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="title">Creative Title <span class="required-star">*</span></label>
                    <input type="text" 
                           id="title" 
                           name="title" 
                           class="form-control-input @error('title') is-invalid @enderror" 
                           placeholder="e.g. Modern Minimalist Perfume Studio Shot, Diwali Festival Promo Reel" 
                           value="{{ old('title', $item->title ?? '') }}" 
                           required 
                           maxlength="190"
                           oninput="document.getElementById('previewTitle').textContent = this.value || 'Creative Title'">
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Short Description / Scene Notes</label>
                    <textarea id="description" 
                              name="description" 
                              rows="2" 
                              class="form-control-textarea @error('description') is-invalid @enderror" 
                              placeholder="Brief description of the visual mood, camera angle, and recommended business categories...">{{ old('description', $item->description ?? '') }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label" for="aspect_ratio">Aspect Ratio</label>
                        <select id="aspect_ratio" name="aspect_ratio" class="form-control-select" onchange="document.getElementById('previewRatio').textContent = this.value">
                            <option value="1:1" {{ old('aspect_ratio', $item->aspect_ratio ?? '1:1') === '1:1' ? 'selected' : '' }}>1:1 (Square - Instagram/Facebook)</option>
                            <option value="9:16" {{ old('aspect_ratio', $item->aspect_ratio ?? '') === '9:16' ? 'selected' : '' }}>9:16 (Vertical - Reels/Stories/TikTok)</option>
                            <option value="16:9" {{ old('aspect_ratio', $item->aspect_ratio ?? '') === '16:9' ? 'selected' : '' }}>16:9 (Landscape - YouTube/Web)</option>
                            <option value="4:5" {{ old('aspect_ratio', $item->aspect_ratio ?? '') === '4:5' ? 'selected' : '' }}>4:5 (Portrait - Feed)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="sort_order">Display Priority / Sort Order</label>
                        <input type="number" 
                               id="sort_order" 
                               name="sort_order" 
                               class="form-control-input" 
                               value="{{ old('sort_order', $item->sort_order ?? 0) }}" 
                               min="0" 
                               step="1">
                        <div class="form-hint">Lower numbers appear first (e.g. 0, 1, 2).</div>
                    </div>
                </div>

                <div class="form-group" style="margin-top:14px;">
                    <label class="form-label" for="status">Publication Status <span class="required-star">*</span></label>
                    <select id="status" name="status" class="form-control-select" onchange="updatePreviewStatus(this.value)">
                        <option value="active" {{ old('status', $item->status ?? 'active') === 'active' ? 'selected' : '' }}>Active (Visible to Businesses in App)</option>
                        <option value="inactive" {{ old('status', $item->status ?? '') === 'inactive' ? 'selected' : '' }}>Inactive / Draft (Hidden from Businesses)</option>
                    </select>
                </div>
            </div>

            <!-- Card 3: AI Generation Prompts & Adaptive Templates -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                    <span>AI Generation Prompts &amp; Adaptive Templates</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="original_prompt">
                        Original AI Generation Prompt <span class="required-star">*</span>
                    </label>
                    <textarea id="original_prompt" 
                              name="original_prompt" 
                              rows="4" 
                              class="form-control-textarea @error('original_prompt') is-invalid @enderror" 
                              placeholder="e.g. Ultra photorealistic commercial photography of luxury perfume bottle on marble pedestal, soft ambient cinematic rim lighting, 8k..."
                              required
                              oninput="document.getElementById('previewPrompt').textContent = this.value || 'Prompt snippet will appear here...'">{{ old('original_prompt', $item->original_prompt ?? '') }}</textarea>
                    <div class="form-hint">The master prompt used to generate this creative asset.</div>
                    @error('original_prompt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <label class="form-label" for="adaptive_prompt_template" style="margin-bottom:0;">
                            Adaptive Prompt Template (For Tenant Customization)
                        </label>
                        <button type="button" onclick="copyOriginalToAdaptive()" class="btn secondary" style="font-size:11px; padding:3px 8px;">
                            Copy From Original
                        </button>
                    </div>

                    <!-- Helper variable tags -->
                    <div style="margin-bottom:8px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                        <span style="font-size:11px; color:var(--muted); font-weight:600;">Insert variable:</span>
                        <button type="button" class="var-token-btn" onclick="insertVariable('@{{business_name}}')">+ @{{business_name}}</button>
                        <button type="button" class="var-token-btn" onclick="insertVariable('@{{business_description}}')">+ @{{business_description}}</button>
                        <button type="button" class="var-token-btn" onclick="insertVariable('@{{branch_name}}')">+ @{{branch_name}}</button>
                        <button type="button" class="var-token-btn" onclick="insertVariable('@{{currency}}')">+ @{{currency}}</button>
                        <button type="button" class="var-token-btn" onclick="insertVariable('@{{user_name}}')">+ @{{user_name}}</button>
                    </div>

                    <textarea id="adaptive_prompt_template" 
                              name="adaptive_prompt_template" 
                              rows="4" 
                              class="form-control-textarea @error('adaptive_prompt_template') is-invalid @enderror" 
                              placeholder="e.g. Ultra photorealistic commercial photography for @{{business_name}} showcasing @{{business_description}} on modern studio pedestal, 8k...">{{ old('adaptive_prompt_template', $item->adaptive_prompt_template ?? '') }}</textarea>
                    <div class="form-hint">When tenant businesses use this creative, variables like <code>@{{business_name}}</code> will be dynamically replaced with their real business data.</div>
                    @error('adaptive_prompt_template') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <!-- Submit Bar -->
                <div class="submit-bar">
                    <button type="submit" class="btn" style="padding:11px 24px; font-size:14px; font-weight:800; border-radius:10px; box-shadow: 0 4px 14px rgba(22, 119, 255, 0.25);">
                        {{ isset($item) ? 'Update Creative Asset' : 'Publish Creative to Collection' }}
                    </button>
                    <a href="{{ route('platform-admin.creative-collections.index') }}" class="btn secondary">
                        Cancel
                    </a>
                </div>
            </div>
        </div>

        <!-- Right: Live Reactive Card Preview -->
        <div class="preview-sticky-wrap">
            <div style="font-size:12px; font-weight:800; text-transform:uppercase; color:var(--muted); letter-spacing:0.5px; margin-bottom:10px; display:flex; align-items:center; gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                Live Card Preview
            </div>

            <div class="preview-card">
                <div class="preview-media-box" id="previewMediaBox">
                    @php
                        $initMediaUrl = isset($item) ? \App\Http\Controllers\Web\Admin\CreativeCollectionController::resolveUrl($item->media_path) : '';
                    @endphp

                    @if(isset($item) && $item->media_type === 'video')
                        <video id="previewVideo" src="{{ $initMediaUrl }}" controls style="width:100%; height:100%; object-fit:cover;"></video>
                        <img id="previewImage" src="" alt="Preview" style="display:none; width:100%; height:100%; object-fit:cover;">
                    @elseif(!empty($initMediaUrl))
                        <img id="previewImage" src="{{ $initMediaUrl }}" alt="Preview" style="width:100%; height:100%; object-fit:cover;">
                        <video id="previewVideo" src="" controls style="display:none; width:100%; height:100%; object-fit:cover;"></video>
                    @else
                        <div id="previewPlaceholder" style="color:#64748b; font-size:12px; text-align:center; padding:20px;">
                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.4; margin-bottom:6px;"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            <div>Media preview will appear here</div>
                        </div>
                        <img id="previewImage" src="" alt="Preview" style="display:none; width:100%; height:100%; object-fit:cover;">
                        <video id="previewVideo" src="" controls style="display:none; width:100%; height:100%; object-fit:cover;"></video>
                    @endif

                    <div class="preview-overlay">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span id="previewTypeBadge" style="background:rgba(22, 119, 255, 0.85); color:#ffffff; font-size:10px; font-weight:800; padding:3px 8px; border-radius:6px; text-transform:uppercase;">
                                {{ strtoupper(old('media_type', $item->media_type ?? 'image')) }}
                            </span>
                            <div style="display:flex; gap:6px;">
                                <span id="previewRatio" style="background:rgba(15, 23, 42, 0.7); color:#cbd5e1; font-size:10px; font-weight:700; padding:3px 6px; border-radius:5px; font-family:monospace;">
                                    {{ old('aspect_ratio', $item->aspect_ratio ?? '1:1') }}
                                </span>
                                <span id="previewStatusBadge" style="background:#10b981; color:#ffffff; font-size:10px; font-weight:800; padding:3px 8px; border-radius:6px; text-transform:uppercase;">
                                    {{ strtoupper(old('status', $item->status ?? 'active')) }}
                                </span>
                            </div>
                        </div>
                        <div></div>
                    </div>
                </div>

                <div class="preview-body">
                    <h4 id="previewTitle" style="margin:0 0 8px 0; font-size:15px; font-weight:800; color:var(--navy); line-height:1.3;">
                        {{ old('title', $item->title ?? 'Creative Title') }}
                    </h4>
                    <p id="previewPrompt" style="margin:0; font-size:11.5px; color:#64748b; line-height:1.45; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                        {{ old('original_prompt', $item->original_prompt ?? 'Original AI generation prompt will appear here...') }}
                    </p>

                    @if(isset($item))
                    <div style="margin-top:14px; padding-top:12px; border-top:1px solid #f1f5f9;">
                        <a href="{{ route('platform-admin.creative-collections.download', $item->public_id) }}" 
                           class="btn" 
                           style="width:100%; box-sizing:border-box; display:inline-flex; align-items:center; justify-content:center; gap:6px; background:#ecfdf5; color:#059669; border:1px solid #a7f3d0; text-decoration:none; font-weight:700; font-size:12px; padding:8px 12px; border-radius:8px; transition:all 0.15s ease;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            <span>Download Current {{ ucfirst($item->media_type) }}</span>
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</form>

<script>
let currentMediaType = '{{ old('media_type', $item->media_type ?? 'image') }}';

function switchMediaType(type) {
    currentMediaType = type;
    const isVideo = type === 'video';
    
    // Update radio button styles and checked state
    const radioImg = document.querySelector('input[name="media_type"][value="image"]');
    const radioVid = document.querySelector('input[name="media_type"][value="video"]');
    if (radioImg && radioVid) {
        radioImg.checked = !isVideo;
        radioVid.checked = isVideo;
    }

    document.getElementById('typeOptionImage').classList.toggle('active', !isVideo);
    document.getElementById('typeOptionVideo').classList.toggle('active', isVideo);
    
    // Update live preview badge
    const badge = document.getElementById('previewTypeBadge');
    if (badge) {
        badge.textContent = type.toUpperCase();
        badge.style.background = isVideo ? 'rgba(139, 92, 246, 0.85)' : 'rgba(22, 119, 255, 0.85)';
    }

    // Dynamic file picker accept filter and labels
    const mediaInput = document.getElementById('media_file');
    const dropzoneLabel = document.getElementById('dropzoneLabel');
    const dropzoneHint = document.getElementById('dropzoneHint');
    const thumbSection = document.getElementById('thumbSection');

    if (isVideo) {
        if (mediaInput) mediaInput.accept = 'video/mp4,video/webm,video/quicktime,video/*';
        if (dropzoneLabel && (!mediaInput || !mediaInput.files.length)) {
            dropzoneLabel.textContent = 'Click to browse or drag & drop AI Video file';
        }
        if (dropzoneHint) {
            dropzoneHint.textContent = 'Supports MP4, WEBM, MOV (up to 100MB)';
        }
        if (thumbSection) {
            thumbSection.style.display = 'block';
        }

        // Preview box: show video element
        const img = document.getElementById('previewImage');
        const video = document.getElementById('previewVideo');
        if (img && video && (video.src || video.poster)) {
            img.style.display = 'none';
            video.style.display = 'block';
        }
    } else {
        if (mediaInput) mediaInput.accept = 'image/png,image/jpeg,image/webp,image/gif,image/*';
        if (dropzoneLabel && (!mediaInput || !mediaInput.files.length)) {
            dropzoneLabel.textContent = 'Click to browse or drag & drop AI Photo / Image file';
        }
        if (dropzoneHint) {
            dropzoneHint.textContent = 'Supports JPG, PNG, WEBP, GIF (up to 20MB)';
        }
        if (thumbSection) {
            thumbSection.style.display = 'none';
        }

        // Preview box: show image element
        const img = document.getElementById('previewImage');
        const video = document.getElementById('previewVideo');
        if (img && video && img.src) {
            video.style.display = 'none';
            img.style.display = 'block';
        }
    }
}

function handleMediaFileSelect(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];

    document.getElementById('dropzoneLabel').textContent = 'Selected: ' + file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
    
    const url = URL.createObjectURL(file);
    const placeholder = document.getElementById('previewPlaceholder');
    const img = document.getElementById('previewImage');
    const video = document.getElementById('previewVideo');

    if (placeholder) placeholder.style.display = 'none';

    // Strictly honor user-selected tab - DO NOT change currentMediaType automatically!
    if (currentMediaType === 'video') {
        if (file.type.startsWith('video/')) {
            if (img) img.style.display = 'none';
            if (video) {
                video.style.display = 'block';
                video.src = url;
            }
        } else if (file.type.startsWith('image/')) {
            // User uploaded an image in Video mode (e.g. video poster preview)
            if (img) img.style.display = 'none';
            if (video) {
                video.poster = url;
                video.style.display = 'block';
            }
        }
    } else {
        // Image mode
        if (file.type.startsWith('image/')) {
            if (video) video.style.display = 'none';
            if (img) {
                img.style.display = 'block';
                img.src = url;
            }
        } else if (file.type.startsWith('video/')) {
            if (img) img.style.display = 'none';
            if (video) {
                video.style.display = 'block';
                video.src = url;
            }
        }
    }
}

function handleMediaUrlInput(url) {
    if (!url) return;
    const placeholder = document.getElementById('previewPlaceholder');
    const img = document.getElementById('previewImage');
    const video = document.getElementById('previewVideo');

    if (placeholder) placeholder.style.display = 'none';

    if (currentMediaType === 'video') {
        if (url.match(/\.(mp4|webm|mov)(\?.*)?$/i)) {
            if (img) img.style.display = 'none';
            if (video) {
                video.style.display = 'block';
                video.src = url;
            }
        } else {
            if (video) video.poster = url;
        }
    } else {
        if (video) video.style.display = 'none';
        if (img) {
            img.style.display = 'block';
            img.src = url;
        }
    }
}

function handleThumbFileSelect(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    const url = URL.createObjectURL(file);
    const video = document.getElementById('previewVideo');
    if (video) {
        video.poster = url;
    }
}

function updatePreviewStatus(status) {
    const badge = document.getElementById('previewStatusBadge');
    badge.textContent = status.toUpperCase();
    badge.style.background = status === 'active' ? '#10b981' : '#64748b';
}

function copyOriginalToAdaptive() {
    const orig = document.getElementById('original_prompt').value;
    document.getElementById('adaptive_prompt_template').value = orig;
}

function insertVariable(token) {
    const textarea = document.getElementById('adaptive_prompt_template');
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const val = textarea.value;
    textarea.value = val.substring(0, start) + token + val.substring(end);
    textarea.focus();
    textarea.selectionEnd = start + token.length;
}

document.addEventListener('DOMContentLoaded', function () {
    switchMediaType(currentMediaType);
});
</script>

@endsection
