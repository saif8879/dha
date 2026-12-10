@extends('admin-panel.layout')
@section('title', isset($ambassador) ? 'Edit Brand Ambassador - ' . $ambassador->name : 'Add New Brand Ambassador')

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

/* Custom switch toggle */
.switch-label-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    cursor: pointer;
    user-select: none;
    transition: all 0.2s ease;
}
.switch-label-wrap:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}
.switch-ui {
    position: relative;
    width: 44px;
    height: 24px;
    background: #cbd5e1;
    border-radius: 20px;
    transition: background 0.25s ease;
    flex-shrink: 0;
}
.switch-ui::after {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 20px;
    height: 20px;
    background: #ffffff;
    border-radius: 50%;
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}
input[type="checkbox"]:checked + .switch-ui {
    background: var(--blue);
}
input[type="checkbox"]:checked + .switch-ui::after {
    transform: translateX(20px);
}

/* Sticky live preview card */
.sticky-preview-wrap {
    position: sticky;
    top: 20px;
}
.preview-card-box {
    background: #ffffff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 12px 30px rgba(6, 26, 58, 0.08);
    border: 1px solid #e2e8f0;
    transition: transform 0.2s ease;
}
.preview-media-box {
    position: relative;
    width: 100%;
    height: 280px;
    background: #0f172a;
    overflow: hidden;
}
.preview-media-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: opacity 0.3s ease;
}
.preview-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(6, 26, 58, 0.2) 0%, rgba(6, 26, 58, 0.88) 100%);
    padding: 16px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.preview-badge-status {
    font-size: 10px;
    font-weight: 800;
    padding: 3px 8px;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: #10b981;
    color: #ffffff;
}
.preview-badge-excl {
    font-size: 10px;
    font-weight: 800;
    padding: 3px 8px;
    border-radius: 6px;
    background: #f59e0b;
    color: #ffffff;
    text-transform: uppercase;
}
.preview-body-box {
    padding: 16px;
    background: #ffffff;
}
.submit-btn-bar {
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
            <a href="{{ route('platform-admin.brand-ambassadors.index') }}">Brand Ambassadors</a>
            <span>/</span>
            <span style="color:var(--blue);">{{ isset($ambassador) ? 'Edit ' . $ambassador->name : 'New Ambassador' }}</span>
        </div>
        <h1 class="title">{{ isset($ambassador) ? 'Edit Brand Ambassador' : 'Add New Brand Ambassador' }}</h1>
        <div class="subtitle">
            {{ isset($ambassador) ? 'Update ambassador persona, appearance prompt, media, and exclusivity settings.' : 'Publish a new digital AI brand ambassador to the platform marketplace.' }}
        </div>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="{{ isset($ambassador) ? route('platform-admin.brand-ambassadors.show', $ambassador->public_id) : route('platform-admin.brand-ambassadors.index') }}" class="btn secondary">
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

<form action="{{ isset($ambassador) ? route('platform-admin.brand-ambassadors.update', $ambassador->public_id) : route('platform-admin.brand-ambassadors.store') }}" 
      method="POST" 
      enctype="multipart/form-data" 
      id="ambassadorForm">
    @csrf
    @if(isset($ambassador))
        @method('PUT')
    @endif

    <div class="form-layout-grid">
        <!-- Left: Form Cards -->
        <div>
            <!-- Card 1: Core Persona & Identity -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="5"></circle>
                        <path d="M20 21a8 8 0 1 0-16 0"></path>
                    </svg>
                    <span>Talent Persona & Identity</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="name">Ambassador Full Name <span class="required-star">*</span></label>
                    <input type="text" 
                           id="name" 
                           name="name" 
                           class="form-control-input @error('name') is-invalid @enderror" 
                           placeholder="e.g. Maya Patel, Liam Vance, Elena Rostova" 
                           value="{{ old('name', $ambassador->name ?? '') }}" 
                           required 
                           maxlength="120">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label" for="tagline">Headline Tagline</label>
                        <input type="text" 
                               id="tagline" 
                               name="tagline" 
                               class="form-control-input @error('tagline') is-invalid @enderror" 
                               placeholder="e.g. Luxury Fashion & Lifestyle Creator" 
                               value="{{ old('tagline', $ambassador->tagline ?? '') }}" 
                               maxlength="180">
                        @error('tagline') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="industry">Industry Category</label>
                        <input type="text" 
                               id="industry" 
                               name="industry" 
                               list="industryOptions" 
                               class="form-control-input @error('industry') is-invalid @enderror" 
                               placeholder="e.g. Technology & SaaS, Fashion & Apparel" 
                               value="{{ old('industry', $ambassador->industry ?? '') }}" 
                               maxlength="150">
                        <datalist id="industryOptions">
                            <option value="Fashion & Luxury">
                            <option value="Technology & SaaS">
                            <option value="Health & Wellness">
                            <option value="E-Commerce & Retail">
                            <option value="Financial Services">
                            <option value="Hospitality & Travel">
                            <option value="Real Estate & Architecture">
                            <option value="Education & Coaching">
                            <option value="Food & Beverage">
                        </datalist>
                        @error('industry') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Detailed Bio & Personality Profile</label>
                    <textarea id="description" 
                              name="description" 
                              rows="3" 
                              class="form-control-textarea @error('description') is-invalid @enderror" 
                              placeholder="Describe the ambassador's tone of voice, style, target audience resonance, and strengths...">{{ old('description', $ambassador->description ?? '') }}</textarea>
                    <div class="form-hint">Visible to tenant businesses in the ambassador marketplace bio card.</div>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <!-- Card 2: AI Generative Appearance Prompt -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                    <span>Generative AI Appearance Prompt</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="appearance_prompt">
                        Master Appearance Prompt <span class="required-star">*</span>
                    </label>
                    <textarea id="appearance_prompt" 
                              name="appearance_prompt" 
                              rows="5" 
                              class="form-control-textarea @error('appearance_prompt') is-invalid @enderror" 
                              placeholder="e.g. Ultra high resolution studio portrait of a charismatic 28-year-old woman with warm hazel eyes, professional navy blazer, soft rim lighting, shallow depth of field, 8k..." 
                              required>{{ old('appearance_prompt', $ambassador->appearance_prompt ?? '') }}</textarea>
                    <div class="form-hint">
                        <b>Critical for AI Generation:</b> This prompt is injected into image and video generation pipelines to maintain visual consistency whenever tenants generate marketing creatives with this ambassador.
                    </div>
                    @error('appearance_prompt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <!-- Card 3: Media & Avatar Assets -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                        <polyline points="21 15 16 10 5 21"></polyline>
                    </svg>
                    <span>Media & Showcase Assets</span>
                </div>

                <!-- Avatar Image -->
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px; margin-bottom:18px;">
                    <label class="form-label" style="font-size:13px;">
                        Avatar / Profile Image <span class="required-star">*</span>
                    </label>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label" for="image_url" style="font-size:11px; color:var(--muted);">Option A: Direct Image URL</label>
                            <input type="url" 
                                   id="image_url" 
                                   name="image_url" 
                                   class="form-control-input @error('image_url') is-invalid @enderror" 
                                   placeholder="https://images.unsplash.com/..." 
                                   value="{{ old('image_url', $ambassador->image_url ?? '') }}" 
                                   maxlength="2048">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="image_file" style="font-size:11px; color:var(--muted);">Option B: Upload New File</label>
                            <input type="file" 
                                   id="image_file" 
                                   name="image_file" 
                                   accept="image/*" 
                                   class="form-control-input @error('image_file') is-invalid @enderror">
                        </div>
                    </div>
                    <div class="form-hint">Accepted formats: JPG, PNG, WEBP, GIF (Max 10 MB). Direct URL takes precedence if both provided.</div>
                    @error('image_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @error('image_file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <!-- Showcase Video -->
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px;">
                    <label class="form-label" style="font-size:13px;">
                        Showcase Video (Optional)
                    </label>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label" for="video_url" style="font-size:11px; color:var(--muted);">Option A: Direct Video URL</label>
                            <input type="url" 
                                   id="video_url" 
                                   name="video_url" 
                                   class="form-control-input @error('video_url') is-invalid @enderror" 
                                   placeholder="https://cdn.example.com/videos/showcase.mp4" 
                                   value="{{ old('video_url', $ambassador->video_url ?? '') }}" 
                                   maxlength="2048">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="video_file" style="font-size:11px; color:var(--muted);">Option B: Upload Video File</label>
                            <input type="file" 
                                   id="video_file" 
                                   name="video_file" 
                                   accept="video/mp4,video/webm,video/quicktime" 
                                   class="form-control-input @error('video_file') is-invalid @enderror">
                        </div>
                    </div>
                    <div class="form-hint">Accepted formats: MP4, MOV, WEBM (Max 50 MB). Displays live playable preview in showcase modal.</div>
                    @error('video_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @error('video_file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <!-- Card 4: Commercial Pricing & Exclusivity Governance -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                        <line x1="1" y1="10" x2="23" y2="10"></line>
                    </svg>
                    <span>Commercial Pricing & Exclusivity</span>
                </div>

                <div class="form-row-2" style="margin-bottom:16px;">
                    <div class="form-group">
                        <label class="form-label" for="monthly_credits">
                            Monthly Subscription Credits <span class="required-star">*</span>
                        </label>
                        <input type="number" 
                               id="monthly_credits" 
                               name="monthly_credits" 
                               class="form-control-input @error('monthly_credits') is-invalid @enderror" 
                               value="{{ old('monthly_credits', $ambassador->monthly_credits ?? 500) }}" 
                               min="1" 
                               step="1" 
                               required>
                        <div class="form-hint">Credits deducted monthly from tenant's wallet for this ambassador.</div>
                        @error('monthly_credits') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="status">
                            Marketplace Status <span class="required-star">*</span>
                        </label>
                        @php
                            $currStatus = old('status', $ambassador->status ?? 'available');
                        @endphp
                        <select id="status" name="status" class="form-control-select @error('status') is-invalid @enderror" required>
                            <option value="available" {{ $currStatus === 'available' ? 'selected' : '' }}>Available (Open for Licensing)</option>
                            <option value="sold" {{ $currStatus === 'sold' ? 'selected' : '' }}>Sold (Exclusive Locked)</option>
                            <option value="archived" {{ $currStatus === 'archived' ? 'selected' : '' }}>Archived (Hidden from Catalog)</option>
                        </select>
                        <div class="form-hint">Only Available ambassadors appear for general tenant subscription.</div>
                        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- Exclusivity Toggle -->
                <div class="form-group" style="margin-bottom:16px;">
                    @php
                        $isExcl = old('is_exclusive', isset($ambassador) ? (bool)$ambassador->is_exclusive : false);
                    @endphp
                    <label class="switch-label-wrap" for="is_exclusive">
                        <div>
                            <div style="font-size:13px; font-weight:800; color:var(--navy);">Exclusive Talent License</div>
                            <div style="font-size:11px; color:var(--muted); margin-top:2px;">
                                When enabled, this talent can only be licensed by a single business entity exclusively.
                            </div>
                        </div>
                        <input type="checkbox" id="is_exclusive" name="is_exclusive" value="1" {{ $isExcl ? 'checked' : '' }} style="display:none;">
                        <span class="switch-ui"></span>
                    </label>
                </div>

                <!-- Exclusive Owner Business Dropdown (conditional) -->
                <div class="form-group" id="ownerBusinessWrap" style="{{ $isExcl || $currStatus === 'sold' ? '' : 'display:none;' }}">
                    <label class="form-label" for="purchased_by_business_id">
                        Assigned Exclusive Tenant Business
                    </label>
                    <select id="purchased_by_business_id" name="purchased_by_business_id" class="form-control-select">
                        <option value="">-- No specific owner (Available for Exclusive Claim) --</option>
                        @foreach($businesses as $b)
                            <option value="{{ $b->id }}" {{ (string) old('purchased_by_business_id', $ambassador->purchased_by_business_id ?? '') === (string) $b->id ? 'selected' : '' }}>
                                {{ $b->name }} ({{ $b->public_id }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">Assign ownership to lock this ambassador exclusively to this tenant business.</div>
                    @error('purchased_by_business_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div class="submit-btn-bar">
                <button type="submit" class="btn" style="padding:12px 24px; font-size:14px; font-weight:800;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="margin-right:6px;"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    {{ isset($ambassador) ? 'Update Brand Ambassador' : 'Publish Brand Ambassador' }}
                </button>
                <a href="{{ isset($ambassador) ? route('platform-admin.brand-ambassadors.show', $ambassador->public_id) : route('platform-admin.brand-ambassadors.index') }}" class="btn secondary" style="padding:12px 20px;">
                    Discard
                </a>
            </div>
        </div>

        <!-- Right: Sticky Live Preview Box -->
        <div class="sticky-preview-wrap">
            <div style="font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:0.6px; color:var(--muted); margin-bottom:10px; display:flex; align-items:center; gap:6px;">
                <span style="width:7px; height:7px; border-radius:50%; background:#10b981; display:inline-block;"></span>
                <span>Live Marketplace Card Preview</span>
            </div>

            <div class="preview-card-box">
                <div class="preview-media-box">
                    <img id="previewImg" 
                         src="{{ old('image_url', $ambassador->image_url ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=800&auto=format&fit=crop&q=80') }}" 
                         alt="Preview" 
                         onerror="this.src='https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=800&auto=format&fit=crop&q=80'">
                    <div class="preview-overlay">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <span class="preview-badge-status" id="previewStatusBadge">AVAILABLE</span>
                            <span class="preview-badge-excl" id="previewExclBadge" style="display:none;">EXCLUSIVE</span>
                        </div>
                        <div>
                            <span style="font-size:11px; text-transform:uppercase; color:#94a3b8; font-weight:700; letter-spacing:0.5px;" id="previewIndustry">
                                DIGITAL TALENT
                            </span>
                            <h3 style="margin:2px 0; color:#ffffff; font-size:20px; font-weight:800;" id="previewName">
                                {{ old('name', $ambassador->name ?? 'Ambassador Name') }}
                            </h3>
                            <p style="margin:0; font-size:12px; color:#cbd5e1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" id="previewTagline">
                                {{ old('tagline', $ambassador->tagline ?? 'Digital Brand Ambassador') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="preview-body-box">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <span style="font-size:12px; color:var(--muted); font-weight:600;">Monthly Rate:</span>
                        <b style="color:var(--blue); font-size:14px;" id="previewCredits">
                            {{ number_format(old('monthly_credits', $ambassador->monthly_credits ?? 500)) }} credits/mo
                        </b>
                    </div>
                    <div style="background:#f1f5f9; border-radius:8px; padding:10px; font-size:11px; color:#475569; line-height:1.4;">
                        <b>Prompt Snippet:</b>
                        <div id="previewPromptSnippet" style="margin-top:3px; color:#64748b; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                            {{ Str::limit(old('appearance_prompt', $ambassador->appearance_prompt ?? 'Master visual appearance generation prompt...'), 100) }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Helpful Guidance Card -->
            <div class="form-card" style="margin-top:20px; background:#f0fdf4; border-color:#bbf7d0;">
                <div style="font-size:12px; font-weight:800; color:#166534; margin-bottom:6px; display:flex; align-items:center; gap:6px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span>Ambassador Best Practices</span>
                </div>
                <div style="font-size:11px; color:#15803d; line-height:1.5;">
                    • Use high-contrast, front-facing studio portraits for avatar photos.<br>
                    • Detailed appearance prompts produce vastly better AI video synthesis results.<br>
                    • Mark as <b>Exclusive</b> if granting dedicated rights to enterprise accounts.
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const nameInput = document.getElementById('name');
    const taglineInput = document.getElementById('tagline');
    const industryInput = document.getElementById('industry');
    const creditsInput = document.getElementById('monthly_credits');
    const statusSelect = document.getElementById('status');
    const exclCheckbox = document.getElementById('is_exclusive');
    const promptInput = document.getElementById('appearance_prompt');
    const imageUrlInput = document.getElementById('image_url');
    const imageFileInput = document.getElementById('image_file');
    const ownerWrap = document.getElementById('ownerBusinessWrap');

    const previewName = document.getElementById('previewName');
    const previewTagline = document.getElementById('previewTagline');
    const previewIndustry = document.getElementById('previewIndustry');
    const previewCredits = document.getElementById('previewCredits');
    const previewStatus = document.getElementById('previewStatusBadge');
    const previewExcl = document.getElementById('previewExclBadge');
    const previewImg = document.getElementById('previewImg');
    const previewPrompt = document.getElementById('previewPromptSnippet');

    function updatePreview() {
        if (previewName) {
            previewName.textContent = nameInput.value.trim() || 'Ambassador Name';
        }
        if (previewTagline) {
            previewTagline.textContent = taglineInput.value.trim() || 'Digital Brand Ambassador';
        }
        if (previewIndustry) {
            previewIndustry.textContent = (industryInput.value.trim() || 'Digital Talent').toUpperCase();
        }
        if (previewCredits) {
            const val = parseInt(creditsInput.value) || 0;
            previewCredits.textContent = val.toLocaleString() + ' credits/mo';
        }
        if (previewStatus) {
            const st = statusSelect.value;
            previewStatus.textContent = st.toUpperCase();
            if (st === 'available') {
                previewStatus.style.background = '#10b981';
            } else if (st === 'sold') {
                previewStatus.style.background = '#ef4444';
            } else {
                previewStatus.style.background = '#64748b';
            }
        }
        if (previewExcl) {
            const isExcl = exclCheckbox.checked;
            previewExcl.style.display = isExcl ? 'inline-block' : 'none';
            if (ownerWrap) {
                ownerWrap.style.display = (isExcl || statusSelect.value === 'sold') ? 'block' : 'none';
            }
        }
        if (previewPrompt) {
            previewPrompt.textContent = promptInput.value.trim().substring(0, 100) || 'Master visual appearance prompt...';
        }
        if (imageUrlInput && imageUrlInput.value.trim() && previewImg) {
            previewImg.src = imageUrlInput.value.trim();
        }
    }

    if (nameInput) nameInput.addEventListener('input', updatePreview);
    if (taglineInput) taglineInput.addEventListener('input', updatePreview);
    if (industryInput) industryInput.addEventListener('input', updatePreview);
    if (creditsInput) creditsInput.addEventListener('input', updatePreview);
    if (statusSelect) statusSelect.addEventListener('change', updatePreview);
    if (exclCheckbox) exclCheckbox.addEventListener('change', updatePreview);
    if (promptInput) promptInput.addEventListener('input', updatePreview);
    if (imageUrlInput) imageUrlInput.addEventListener('input', updatePreview);

    if (imageFileInput) {
        imageFileInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file && previewImg) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    previewImg.src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    updatePreview();
});
</script>
@endsection
