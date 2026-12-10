@extends('admin-panel.layout')
@section('title', isset($kit) ? 'Edit Brand Kit - ' . $kit->name : 'Create New Brand Kit')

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

.form-group {
    margin-bottom: 18px;
}
.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 750;
    color: #334155;
    margin-bottom: 6px;
}
.form-group .form-help {
    font-size: 11px;
    color: var(--muted);
    margin-top: 4px;
}
.form-group .field-error {
    color: #e11d48;
    font-size: 11px;
    margin-top: 4px;
    font-weight: 600;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
@media (max-width: 640px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

.color-input-wrapper {
    display: flex;
    align-items: center;
    gap: 8px;
}
.color-picker-input {
    width: 44px;
    height: 40px;
    padding: 2px 4px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    cursor: pointer;
    flex-shrink: 0;
}

/* Preset Chips */
.preset-chips-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}
.preset-chip {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
    user-select: none;
}
.preset-chip:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}

/* Live Preview Card */
.preview-sticky {
    position: sticky;
    top: 24px;
}
.brand-kit-preview-box {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}
.preview-banner {
    height: 90px;
    background: linear-gradient(135deg, #082b54 0%, #08a873 100%);
    position: relative;
    display: flex;
    align-items: flex-end;
    padding: 14px 16px;
    transition: background 0.3s ease;
}
.preview-logo-circle {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: #ffffff;
    border: 3px solid #ffffff;
    box-shadow: 0 4px 10px rgba(0,0,0,0.12);
    position: absolute;
    bottom: -22px;
    left: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.preview-logo-circle img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.preview-content {
    padding: 30px 18px 18px;
}
.preview-swatches {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 14px 0;
    padding: 10px;
    background: #f8fafc;
    border-radius: 10px;
    border: 1px solid #f1f5f9;
}
.preview-swatch-pill {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 10px;
    font-family: monospace;
    color: #334155;
    background: #ffffff;
    padding: 3px 6px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
}
.preview-swatch-circle {
    width: 14px;
    height: 14px;
    border-radius: 50%;
}
</style>

<div class="form-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <a href="{{ route('platform-admin.brand-kits.index') }}">Brand Kits</a>
            <span>/</span>
            <span style="color:var(--ink);">{{ isset($kit) ? 'Edit Kit' : 'Create Kit' }}</span>
        </div>
        <h1 style="margin:0; font-size:24px; font-weight:900; color:var(--navy); letter-spacing:-0.4px;">
            {{ isset($kit) ? 'Edit Brand Kit: ' . $kit->name : 'Create New Brand Kit' }}
        </h1>
        <div style="font-size:13px; color:var(--muted); margin-top:4px;">
            Configure colors, typography guidelines, and tone rules for tenant brand consistency across AI generations.
        </div>
    </div>
    <div>
        <a href="{{ route('platform-admin.brand-kits.index') }}" class="btn secondary" style="font-size:13px;">
            Cancel &amp; Return
        </a>
    </div>
</div>

<form action="{{ isset($kit) ? route('platform-admin.brand-kits.update', $kit->id) : route('platform-admin.brand-kits.store') }}" 
      method="POST" 
      enctype="multipart/form-data" 
      id="brandKitForm">
    @csrf
    @if(isset($kit))
        @method('PUT')
    @endif

    <div class="form-layout-grid">
        <!-- Main Form Column -->
        <div>
            <!-- Section 1: Business & Kit Identity -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                    Brand Kit Ownership &amp; Identity
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Tenant Business <span style="color:#e11d48;">*</span></label>
                        <select name="business_id" id="businessSelect" class="input" required style="width:100%;">
                            <option value="">Select Business Tenant...</option>
                            @foreach($businesses as $b)
                                <option value="{{ $b->id }}" data-name="{{ $b->name }}"
                                    {{ (string) old('business_id', $kit->business_id ?? request('business_id')) === (string) $b->id ? 'selected' : '' }}>
                                    {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-help">Tenant organization that owns this brand kit.</div>
                        @error('business_id')<div class="field-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label>Brand Kit Name <span style="color:#e11d48;">*</span></label>
                        <input type="text" name="name" id="kitNameInput" class="input" required 
                               value="{{ old('name', $kit->name ?? '') }}" 
                               placeholder="e.g., Dhanode Primary Brand Identity">
                        <div class="form-help">Distinctive title for this kit configuration.</div>
                        @error('name')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Brand Logo URL / Path</label>
                        <input type="text" name="logo_path" id="logoPathInput" class="input" 
                               value="{{ old('logo_path', $kit->logo_path ?? '') }}" 
                               placeholder="https://... or /storage/brand-kits/...">
                        <div class="form-help">Direct link to logo asset (PNG/SVG recommended).</div>
                        @error('logo_path')<div class="field-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label>Or Upload Logo File</label>
                        <input type="file" name="logo_file" id="logoFileInput" class="input" accept="image/*">
                        <div class="form-help">Supports PNG, JPG, SVG, WebP up to 4MB.</div>
                        @error('logo_file')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:0; padding-top:6px;">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" name="is_default" id="isDefaultCheck" value="1" 
                               {{ old('is_default', $kit->is_default ?? '1') == '1' ? 'checked' : '' }}
                               style="width:16px; height:16px;">
                        <span>Set as Default Brand Kit for this Business</span>
                    </label>
                    <div class="form-help" style="margin-left:24px;">When checked, new AI generations for this business will automatically default to this kit's styling.</div>
                </div>
            </div>

            <!-- Section 2: Color Palette Swatches -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M12 2a7 7 0 0 0 7 7c0 2-2 3-2 3s1 1 1 3a3 3 0 0 1-3 3H9a7 7 0 0 1-7-7c0-5 4.5-9 10-9z"/></svg>
                    Color Palette (Hex Codes)
                </div>

                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:16px;">
                    <!-- Primary Color -->
                    <div class="form-group">
                        <label>Primary Brand Color</label>
                        <div class="color-input-wrapper">
                            <input type="color" id="primaryPicker" class="color-picker-input" 
                                   value="{{ old('primary_color', $kit->primary_color ?? '#082b54') }}">
                            <input type="text" name="primary_color" id="primaryInput" class="input" 
                                   value="{{ old('primary_color', $kit->primary_color ?? '#082b54') }}" 
                                   placeholder="#082b54" maxlength="7">
                        </div>
                        <div class="form-help">Dominant theme &amp; backdrop color.</div>
                        @error('primary_color')<div class="field-error">{{ $message }}</div>@enderror
                    </div>

                    <!-- Secondary Color -->
                    <div class="form-group">
                        <label>Secondary / Supporting Color</label>
                        <div class="color-input-wrapper">
                            <input type="color" id="secondaryPicker" class="color-picker-input" 
                                   value="{{ old('secondary_color', $kit->secondary_color ?? '#08a873') }}">
                            <input type="text" name="secondary_color" id="secondaryInput" class="input" 
                                   value="{{ old('secondary_color', $kit->secondary_color ?? '#08a873') }}" 
                                   placeholder="#08a873" maxlength="7">
                        </div>
                        <div class="form-help">Secondary graphics &amp; key elements.</div>
                        @error('secondary_color')<div class="field-error">{{ $message }}</div>@enderror
                    </div>

                    <!-- Accent Color -->
                    <div class="form-group">
                        <label>Accent Color</label>
                        <div class="color-input-wrapper">
                            <input type="color" id="accentPicker" class="color-picker-input" 
                                   value="{{ old('accent_color', $kit->accent_color ?? '#0e8e8c') }}">
                            <input type="text" name="accent_color" id="accentInput" class="input" 
                                   value="{{ old('accent_color', $kit->accent_color ?? '#0e8e8c') }}" 
                                   placeholder="#0e8e8c" maxlength="7">
                        </div>
                        <div class="form-help">Highlights, badges, &amp; CTAs.</div>
                        @error('accent_color')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <!-- Section 3: Typography & Fonts -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
                    Typography &amp; Font Preferences
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Heading Font Family</label>
                        <input type="text" name="font_heading" id="fontHeadingInput" class="input" 
                               value="{{ old('font_heading', $kit->font_heading ?? 'Plus Jakarta Sans') }}" 
                               placeholder="e.g., Plus Jakarta Sans, Montserrat, Poppins" list="headingFontList">
                        <datalist id="headingFontList">
                            <option value="Plus Jakarta Sans">
                            <option value="Montserrat">
                            <option value="Poppins">
                            <option value="Inter">
                            <option value="Playfair Display">
                            <option value="Outfit">
                            <option value="Space Grotesk">
                            <option value="Roboto">
                            <option value="Lato">
                        </datalist>
                        <div class="form-help">Main title typography for banners &amp; posters.</div>
                        @error('font_heading')<div class="field-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label>Body Font Family</label>
                        <input type="text" name="font_body" id="fontBodyInput" class="input" 
                               value="{{ old('font_body', $kit->font_body ?? 'Inter') }}" 
                               placeholder="e.g., Inter, Open Sans, Roboto" list="bodyFontList">
                        <datalist id="bodyFontList">
                            <option value="Inter">
                            <option value="Open Sans">
                            <option value="Roboto">
                            <option value="Lato">
                            <option value="Plus Jakarta Sans">
                            <option value="Poppins">
                        </datalist>
                        <div class="form-help">Secondary captions, body text, and disclaimers.</div>
                        @error('font_body')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <!-- Section 4: Tone of Voice & Brand Rules -->
            <div class="form-card">
                <div class="form-card-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    Brand Tone of Voice &amp; Custom Rules
                </div>

                <div class="form-group">
                    <label>Tone of Voice Description</label>
                    <textarea name="tone_of_voice" id="toneInput" class="input" rows="3" 
                              placeholder="e.g., Professional, trustworthy, innovative, and data-driven">{{ old('tone_of_voice', $kit->tone_of_voice ?? '') }}</textarea>
                    <div class="form-help">Direct instructions injected into AI generation prompts. Click presets below to append:</div>
                    <div class="preset-chips-wrap">
                        <span class="preset-chip" onclick="addTonePreset('Professional & Trustworthy')">+ Professional &amp; Trustworthy</span>
                        <span class="preset-chip" onclick="addTonePreset('Modern & Friendly')">+ Modern &amp; Friendly</span>
                        <span class="preset-chip" onclick="addTonePreset('Bold & Energetic')">+ Bold &amp; Energetic</span>
                        <span class="preset-chip" onclick="addTonePreset('Luxurious & Refined')">+ Luxurious &amp; Refined</span>
                        <span class="preset-chip" onclick="addTonePreset('Technical & Concise')">+ Technical &amp; Concise</span>
                    </div>
                    @error('tone_of_voice')<div class="field-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label>Brand Rules (Guidelines for AI Generations)</label>
                    @php
                        $rulesRaw = '';
                        if (isset($kit->brand_rules)) {
                            $decoded = is_string($kit->brand_rules) ? json_decode($kit->brand_rules, true) : $kit->brand_rules;
                            if (is_array($decoded)) {
                                $rulesRaw = implode("\n", $decoded);
                            } else {
                                $rulesRaw = (string) $kit->brand_rules;
                            }
                        }
                    @endphp
                    <textarea name="brand_rules" id="brandRulesInput" class="input" rows="4" 
                              placeholder="e.g.&#10;Always include logo in top corner&#10;Do not use red background&#10;Maintain minimal, clean layout">{{ old('brand_rules', $rulesRaw) }}</textarea>
                    <div class="form-help">Enter guidelines separated by lines or enter raw JSON array.</div>
                    @error('brand_rules')<div class="field-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:20px; margin-bottom:30px;">
                <a href="{{ route('platform-admin.brand-kits.index') }}" class="btn secondary" style="padding:11px 22px; font-weight:700;">
                    Cancel
                </a>
                <button type="submit" class="btn" style="padding:11px 26px; font-weight:750; box-shadow: 0 4px 14px rgba(22, 119, 255, 0.28);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="margin-right:6px;"><polyline points="20 6 9 17 4 12"/></svg>
                    {{ isset($kit) ? 'Update Brand Kit' : 'Save Brand Kit' }}
                </button>
            </div>
        </div>

        <!-- Right Column: Live Sticky Preview -->
        <div class="preview-sticky">
            <div class="form-card" style="padding:16px;">
                <div style="font-size:12px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:12px; display:flex; align-items:center; justify-content:space-between;">
                    <span>Live Identity Preview</span>
                    <span style="font-size:10px; background:#f1f5f9; color:#64748b; padding:2px 6px; border-radius:4px;">REAL-TIME</span>
                </div>

                <div class="brand-kit-preview-box">
                    <div class="preview-banner" id="prevBanner">
                        <div class="preview-logo-circle">
                            <img id="prevLogoImg" src="{{ !empty($kit->logo_path) ? $kit->logo_path : 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=100' }}" alt="Logo">
                        </div>
                    </div>

                    <div class="preview-content">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <div>
                                <h3 id="prevKitName" style="margin:0; font-size:16px; font-weight:800; color:var(--navy);">
                                    {{ !empty($kit->name) ? $kit->name : 'Primary Brand Identity' }}
                                </h3>
                                <div id="prevBusinessName" style="font-size:12px; color:var(--muted); margin-top:2px;">
                                    Tenant Business
                                </div>
                            </div>
                            <span id="prevDefaultBadge" class="default-badge" style="{{ (isset($kit) && $kit->is_default) || !isset($kit) ? '' : 'display:none;' }}">
                                DEFAULT
                            </span>
                        </div>

                        <!-- Swatches Live -->
                        <div class="preview-swatches">
                            <div class="preview-swatch-pill">
                                <span class="preview-swatch-circle" id="prevPrimaryDot" style="background:{{ $kit->primary_color ?? '#082b54' }};"></span>
                                <span id="prevPrimaryText">{{ $kit->primary_color ?? '#082b54' }}</span>
                            </div>
                            <div class="preview-swatch-pill">
                                <span class="preview-swatch-circle" id="prevSecondaryDot" style="background:{{ $kit->secondary_color ?? '#08a873' }};"></span>
                                <span id="prevSecondaryText">{{ $kit->secondary_color ?? '#08a873' }}</span>
                            </div>
                            <div class="preview-swatch-pill">
                                <span class="preview-swatch-circle" id="prevAccentDot" style="background:{{ $kit->accent_color ?? '#0e8e8c' }};"></span>
                                <span id="prevAccentText">{{ $kit->accent_color ?? '#0e8e8c' }}</span>
                            </div>
                        </div>

                        <!-- Typography Preview -->
                        <div style="padding:10px; background:#f8fafc; border-radius:10px; border:1px solid #f1f5f9; margin-bottom:12px;">
                            <div style="font-size:10px; font-weight:800; color:var(--muted); text-transform:uppercase; margin-bottom:4px;">Typography Sample:</div>
                            <div id="prevHeadingSample" style="font-size:14px; font-weight:800; color:var(--navy); line-height:1.2;">
                                Headline in <span id="prevHeadingName">{{ $kit->font_heading ?? 'Plus Jakarta Sans' }}</span>
                            </div>
                            <div id="prevBodySample" style="font-size:11px; color:#475569; margin-top:4px;">
                                Body text rendered in <span id="prevBodyName">{{ $kit->font_body ?? 'Inter' }}</span>. Clear visual hierarchy.
                            </div>
                        </div>

                        <!-- Tone Preview -->
                        <div>
                            <div style="font-size:10px; font-weight:800; color:var(--muted); text-transform:uppercase; margin-bottom:4px;">Brand Voice Tone:</div>
                            <div id="prevToneBadge" style="font-size:11px; background:#eff6ff; color:#1d4ed8; padding:4px 8px; border-radius:6px; font-weight:600; line-height:1.4;">
                                {{ !empty($kit->tone_of_voice) ? $kit->tone_of_voice : 'Professional & Trustworthy' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
// Two-way synchronization for Color Pickers & Hex text fields
function syncColor(pickerId, inputId, dotId, textId, updateBanner) {
    const picker = document.getElementById(pickerId);
    const input = document.getElementById(inputId);
    const dot = document.getElementById(dotId);
    const text = document.getElementById(textId);

    function update(color) {
        if (/^#[0-9A-Fa-f]{6}$/.test(color)) {
            picker.value = color;
            input.value = color;
            if (dot) dot.style.background = color;
            if (text) text.textContent = color;
            updateGradientBanner();
        }
    }

    picker.addEventListener('input', (e) => update(e.target.value));
    input.addEventListener('input', (e) => {
        let val = e.target.value.trim();
        if (!val.startsWith('#') && val.length > 0) val = '#' + val;
        update(val);
    });
}

function updateGradientBanner() {
    const p = document.getElementById('primaryInput').value || '#082b54';
    const s = document.getElementById('secondaryInput').value || '#08a873';
    const banner = document.getElementById('prevBanner');
    if (banner) {
        banner.style.background = `linear-gradient(135deg, ${p} 0%, ${s} 100%)`;
    }
}

syncColor('primaryPicker', 'primaryInput', 'prevPrimaryDot', 'prevPrimaryText');
syncColor('secondaryPicker', 'secondaryInput', 'prevSecondaryDot', 'prevSecondaryText');
syncColor('accentPicker', 'accentInput', 'prevAccentDot', 'prevAccentText');
updateGradientBanner();

// Kit Name Live Preview
const kitNameInput = document.getElementById('kitNameInput');
const prevKitName = document.getElementById('prevKitName');
kitNameInput.addEventListener('input', (e) => {
    prevKitName.textContent = e.target.value.trim() || 'Untitled Brand Kit';
});

// Business Selector Live Preview
const businessSelect = document.getElementById('businessSelect');
const prevBusinessName = document.getElementById('prevBusinessName');
function updatePrevBusiness() {
    const opt = businessSelect.options[businessSelect.selectedIndex];
    if (opt && opt.value) {
        prevBusinessName.textContent = opt.getAttribute('data-name') || opt.text;
    } else {
        prevBusinessName.textContent = 'Tenant Business';
    }
}
businessSelect.addEventListener('change', updatePrevBusiness);
updatePrevBusiness();

// Default Checkbox Live Preview
const isDefaultCheck = document.getElementById('isDefaultCheck');
const prevDefaultBadge = document.getElementById('prevDefaultBadge');
isDefaultCheck.addEventListener('change', (e) => {
    prevDefaultBadge.style.display = e.target.checked ? 'inline-flex' : 'none';
});

// Logo Path / File Live Preview
const logoPathInput = document.getElementById('logoPathInput');
const logoFileInput = document.getElementById('logoFileInput');
const prevLogoImg = document.getElementById('prevLogoImg');

logoPathInput.addEventListener('input', (e) => {
    if (e.target.value.trim()) {
        prevLogoImg.src = e.target.value.trim();
    }
});

logoFileInput.addEventListener('change', (e) => {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(evt) {
            prevLogoImg.src = evt.target.result;
        };
        reader.readAsDataURL(e.target.files[0]);
    }
});

// Typography Live Preview
const fontHeadingInput = document.getElementById('fontHeadingInput');
const prevHeadingName = document.getElementById('prevHeadingName');
const prevHeadingSample = document.getElementById('prevHeadingSample');
fontHeadingInput.addEventListener('input', (e) => {
    const val = e.target.value.trim() || 'Default';
    prevHeadingName.textContent = val;
    prevHeadingSample.style.fontFamily = val;
});

const fontBodyInput = document.getElementById('fontBodyInput');
const prevBodyName = document.getElementById('prevBodyName');
const prevBodySample = document.getElementById('prevBodySample');
fontBodyInput.addEventListener('input', (e) => {
    const val = e.target.value.trim() || 'Default';
    prevBodyName.textContent = val;
    prevBodySample.style.fontFamily = val;
});

// Tone Live Preview & Presets
const toneInput = document.getElementById('toneInput');
const prevToneBadge = document.getElementById('prevToneBadge');
toneInput.addEventListener('input', (e) => {
    prevToneBadge.textContent = e.target.value.trim() || 'Standard';
});

function addTonePreset(preset) {
    if (!toneInput.value) {
        toneInput.value = preset;
    } else if (!toneInput.value.includes(preset)) {
        toneInput.value += ', ' + preset;
    }
    prevToneBadge.textContent = toneInput.value;
}
</script>
@endsection
