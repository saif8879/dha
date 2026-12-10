@extends('admin-panel.layout')
@section('title', 'Image & Video Collections')

@section('content')
<style>
:root {
    --cc-blue: #1677ff;
    --cc-indigo: #6366f1;
    --cc-purple: #8b5cf6;
    --cc-emerald: #10b981;
    --cc-amber: #f59e0b;
}

.hub-header {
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

/* KPI Cards Grid */
.kpi-cc-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.kpi-cc-card {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 18px 20px;
    border-radius: 16px;
    background: #ffffff;
    box-shadow: 0 4px 18px rgba(6, 26, 58, 0.04);
    text-decoration: none;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.25s ease;
}
.kpi-cc-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(22, 119, 255, 0.08);
}
.kpi-cc-card.active-card {
    border-color: var(--blue);
    background: #fafcff;
}

.card-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: var(--muted);
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.card-icon {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.card-number {
    font-size: 28px;
    font-weight: 850;
    color: var(--navy);
    margin: 10px 0 4px 0;
    letter-spacing: -0.5px;
}
.card-subtext {
    font-size: 12px;
    color: var(--muted);
    font-weight: 500;
}

/* Filter Card */
.filter-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 16px 20px;
    margin-bottom: 22px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.03);
    border: 1px solid #eef2f6;
}

/* Capsule Type Switcher */
.capsule-tabs {
    display: flex;
    gap: 8px;
    margin-bottom: 18px;
    overflow-x: auto;
    padding-bottom: 4px;
}
.capsule-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 24px;
    font-size: 13px;
    font-weight: 700;
    color: var(--muted);
    background: #ffffff;
    border: 1px solid #e2e8f0;
    text-decoration: none;
    transition: all 0.2s ease;
    white-space: nowrap;
}
.capsule-tab-btn:hover {
    color: var(--blue);
    border-color: #bfdbfe;
    background: #eff6ff;
}
.capsule-tab-btn.active {
    background: var(--blue);
    color: #ffffff;
    border-color: var(--blue);
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.25);
}
.capsule-tab-badge {
    background: rgba(0, 0, 0, 0.06);
    padding: 2px 7px;
    border-radius: 10px;
    font-size: 11px;
}
.capsule-tab-btn.active .capsule-tab-badge {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}

/* Creative Media Grid */
.cc-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.cc-card {
    background: #ffffff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 18px rgba(6, 26, 58, 0.04);
    display: flex;
    flex-direction: column;
    transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
    position: relative;
    border: 1px solid #eef2f6;
}
.cc-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 30px rgba(22, 119, 255, 0.12);
}

.cc-media-wrap {
    position: relative;
    width: 100%;
    height: 240px;
    background: #0f172a;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}
.cc-media-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}
.cc-media-wrap video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.cc-card:hover .cc-media-wrap img {
    transform: scale(1.04);
}

.cc-media-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(15, 23, 42, 0.1) 0%, rgba(15, 23, 42, 0.75) 100%);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 12px 14px;
    pointer-events: none;
}

.cc-badges-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 6px;
}

.badge-media-type {
    padding: 4px 9px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    backdrop-filter: blur(6px);
}
.badge-media-type.image {
    background: rgba(22, 119, 255, 0.85);
    color: #ffffff;
}
.badge-media-type.video {
    background: rgba(139, 92, 246, 0.85);
    color: #ffffff;
}

.badge-ratio {
    background: rgba(15, 23, 42, 0.7);
    color: #cbd5e1;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    font-family: monospace;
    backdrop-filter: blur(4px);
}

.badge-status-pill {
    padding: 3px 9px;
    border-radius: 8px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
}
.badge-status-pill.active {
    background: #10b981;
    color: #ffffff;
}
.badge-status-pill.inactive {
    background: #64748b;
    color: #ffffff;
}

.video-play-center {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(6px);
    border: 2px solid rgba(255, 255, 255, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
    transition: all 0.2s ease;
    pointer-events: none;
}
.cc-card:hover .video-play-center {
    transform: translate(-50%, -50%) scale(1.1);
    background: var(--cc-purple);
    border-color: #ffffff;
}

.cc-body {
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    flex: 1;
    justify-content: space-between;
}

.cc-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    margin: 0 0 6px 0;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.cc-prompt-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 10px;
    font-size: 11.5px;
    color: #475569;
    line-height: 1.45;
    margin-bottom: 12px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    position: relative;
    font-family: inherit;
}

.cc-meta-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 11.5px;
    color: var(--muted);
    margin-bottom: 12px;
    font-weight: 600;
}

/* Card Action Buttons */
.cc-actions {
    display: flex;
    gap: 7px;
    align-items: center;
}

.btn-download-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 8px 11px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
    border-radius: 8px;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.btn-download-action:hover {
    background: #059669;
    color: #ffffff;
    border-color: #059669;
    box-shadow: 0 4px 12px rgba(5, 150, 105, 0.25);
}

.cc-quick-download-btn {
    pointer-events: auto;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(15, 23, 42, 0.7);
    backdrop-filter: blur(6px);
    border: 1px solid rgba(255, 255, 255, 0.25);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
}
.cc-quick-download-btn:hover {
    background: #10b981;
    border-color: #10b981;
    color: #ffffff;
    transform: scale(1.1);
    box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
}

/* Pagination SVG Fix */
.pagination-wrapper nav[role="navigation"] svg,
nav[role="navigation"] svg {
    width: 16px !important;
    height: 16px !important;
    max-width: 16px !important;
    max-height: 16px !important;
    min-width: 16px !important;
    min-height: 16px !important;
    display: inline-block !important;
    vertical-align: middle !important;
}

/* Preview Modal */
.preview-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(5px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 20px;
}
.preview-modal-box {
    background: #ffffff;
    border-radius: 20px;
    max-width: 900px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    position: relative;
    display: flex;
    flex-direction: column;
}
.preview-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 24px;
    border-bottom: 1px solid #e2e8f0;
}
.preview-modal-close {
    background: #f1f5f9;
    border: none;
    border-radius: 50%;
    width: 32px;
    height: 32px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--muted);
    font-size: 16px;
    font-weight: 700;
    transition: all 0.15s;
}
.preview-modal-close:hover {
    background: #e2e8f0;
    color: var(--navy);
}
.preview-modal-content {
    padding: 24px;
}
.modal-media-wrap {
    width: 100%;
    max-height: 480px;
    background: #090d16;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
}
.modal-media-wrap img,
.modal-media-wrap video {
    max-width: 100%;
    max-height: 480px;
    object-fit: contain;
}
</style>

<!-- Top Hub Header -->
<div class="hub-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <span style="color:var(--blue);">Image &amp; Video Collections</span>
        </div>
        <h1 class="title" style="margin:0; display:flex; align-items:center; gap:10px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color:var(--blue);"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            Image &amp; Video Collections
        </h1>
        <div class="subtitle" style="margin-top:4px;">
            Curate, upload, and govern platform-wide AI images and videos with adaptive prompts for tenant businesses.
        </div>
    </div>
    <div style="display:flex; gap:10px; align-items:center;">
        <a href="{{ route('platform-admin.creative-collections.create') }}" class="btn" style="display:inline-flex; align-items:center; gap:8px; padding:10px 18px; font-weight:700; border-radius:10px; box-shadow: 0 4px 14px rgba(22, 119, 255, 0.25); text-decoration:none;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Upload Media / Add Creative
        </a>
    </div>
</div>

<!-- KPI Cards -->
<div class="kpi-cc-grid">
    <a href="{{ route('platform-admin.creative-collections.index') }}" class="kpi-cc-card {{ $mediaType === 'all' && $status === 'all' ? 'active-card' : '' }}">
        <div class="card-head">
            <span>Total Creatives</span>
            <div class="card-icon" style="background:#eff6ff; color:#1677ff;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
            </div>
        </div>
        <div class="card-number">{{ number_format($stats['total_items']) }}</div>
        <div class="card-subtext">{{ $stats['total_images'] }} Images &bull; {{ $stats['total_videos'] }} Videos</div>
    </a>

    <a href="{{ route('platform-admin.creative-collections.index', ['type' => 'image']) }}" class="kpi-cc-card {{ $mediaType === 'image' ? 'active-card' : '' }}">
        <div class="card-head">
            <span>AI Images</span>
            <div class="card-icon" style="background:#e0f2fe; color:#0284c7;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#0284c7;">{{ number_format($stats['total_images']) }}</div>
        <div class="card-subtext">Curated photo creatives</div>
    </a>

    <a href="{{ route('platform-admin.creative-collections.index', ['type' => 'video']) }}" class="kpi-cc-card {{ $mediaType === 'video' ? 'active-card' : '' }}">
        <div class="card-head">
            <span>AI Videos</span>
            <div class="card-icon" style="background:#f3e8ff; color:#7c3aed;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#7c3aed;">{{ number_format($stats['total_videos']) }}</div>
        <div class="card-subtext">Video reels and animations</div>
    </a>

    <a href="{{ route('platform-admin.creative-collections.index', ['status' => 'active']) }}" class="kpi-cc-card {{ $status === 'active' ? 'active-card' : '' }}">
        <div class="card-head">
            <span>Active in App</span>
            <div class="card-icon" style="background:#ecfdf5; color:#059669;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#059669;">{{ number_format($stats['total_active']) }}</div>
        <div class="card-subtext">Available to tenant businesses</div>
    </a>
</div>

<!-- Capsule Tabs Switcher -->
<div class="capsule-tabs">
    <a href="{{ route('platform-admin.creative-collections.index', array_merge(request()->except('type', 'page'), ['type' => 'all'])) }}" 
       class="capsule-tab-btn {{ $mediaType === 'all' ? 'active' : '' }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        All Media
        <span class="capsule-tab-badge">{{ $stats['total_items'] }}</span>
    </a>
    <a href="{{ route('platform-admin.creative-collections.index', array_merge(request()->except('type', 'page'), ['type' => 'image'])) }}" 
       class="capsule-tab-btn {{ $mediaType === 'image' ? 'active' : '' }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
        Images Only
        <span class="capsule-tab-badge">{{ $stats['total_images'] }}</span>
    </a>
    <a href="{{ route('platform-admin.creative-collections.index', array_merge(request()->except('type', 'page'), ['type' => 'video'])) }}" 
       class="capsule-tab-btn {{ $mediaType === 'video' ? 'active' : '' }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
        Videos Only
        <span class="capsule-tab-badge">{{ $stats['total_videos'] }}</span>
    </a>
</div>

<!-- Search & Filter Card -->
<div class="filter-card">
    <form method="GET" action="{{ route('platform-admin.creative-collections.index') }}" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
        <input type="hidden" name="type" value="{{ $mediaType }}">

        <input type="text" 
               name="q" 
               value="{{ $q }}" 
               placeholder="Search by title, description, or prompt..." 
               class="input" 
               style="min-width:280px; flex:1;">

        <select name="aspect_ratio" class="input" style="min-width:160px;">
            <option value="all">All Aspect Ratios</option>
            <option value="1:1" {{ $aspectRatio === '1:1' ? 'selected' : '' }}>1:1 (Square)</option>
            <option value="9:16" {{ $aspectRatio === '9:16' ? 'selected' : '' }}>9:16 (Story/Reel)</option>
            <option value="16:9" {{ $aspectRatio === '16:9' ? 'selected' : '' }}>16:9 (Landscape)</option>
            <option value="4:5" {{ $aspectRatio === '4:5' ? 'selected' : '' }}>4:5 (Portrait)</option>
        </select>

        <select name="status" class="input" style="min-width:140px;">
            <option value="all">All Statuses</option>
            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
            <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
        </select>

        <button type="submit" class="btn">Filter</button>

        @if($q !== '' || $aspectRatio !== 'all' || $status !== 'all' || $mediaType !== 'all')
            <a href="{{ route('platform-admin.creative-collections.index') }}" class="btn secondary">Reset</a>
        @endif
    </form>
</div>

<!-- Creative Grid -->
@if($items && $items->count() > 0)
    <div class="cc-grid">
        @foreach($items as $item)
        @php
            $rawMediaUrl = \App\Http\Controllers\Web\Admin\CreativeCollectionController::resolveUrl($item->media_path);
            $rawThumbUrl = !empty($item->thumbnail_path) 
                ? \App\Http\Controllers\Web\Admin\CreativeCollectionController::resolveUrl($item->thumbnail_path) 
                : $rawMediaUrl;
            $downloadUrl = route('platform-admin.creative-collections.download', $item->public_id);
        @endphp
        <div class="cc-card">
            <!-- Media Visual Box (Click to preview) -->
            <div class="cc-media-wrap" 
                 style="cursor:pointer;" 
                 title="Click to preview &amp; inspect {{ $item->title }}"
                 onclick="openPreviewModal({
                     title: '{{ addslashes($item->title) }}',
                     mediaType: '{{ $item->media_type }}',
                     mediaUrl: '{{ $rawMediaUrl }}',
                     downloadUrl: '{{ $downloadUrl }}',
                     aspectRatio: '{{ $item->aspect_ratio ?: 'N/A' }}',
                     status: '{{ strtoupper($item->status) }}',
                     originalPrompt: '{{ addslashes($item->original_prompt) }}',
                     adaptivePrompt: '{{ addslashes($item->adaptive_prompt_template) }}',
                     createdAt: '{{ \Carbon\Carbon::parse($item->created_at)->format('d M Y, h:i A') }}'
                 })">
                @if($item->media_type === 'video')
                    <video src="{{ $rawMediaUrl }}" preload="metadata" muted playsinline></video>
                    <div class="video-play-center">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                    </div>
                @else
                    <img src="{{ $rawThumbUrl }}" alt="{{ $item->title }}" loading="lazy">
                @endif

                <!-- Overlay Badges & Quick Actions -->
                <div class="cc-media-overlay">
                    <div class="cc-badges-top">
                        <span class="badge-media-type {{ $item->media_type }}">
                            @if($item->media_type === 'video')
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                VIDEO
                            @else
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                IMAGE
                            @endif
                        </span>
                        
                        <div style="display:flex; gap:6px; align-items:center;">
                            @if(!empty($item->aspect_ratio))
                                <span class="badge-ratio">{{ $item->aspect_ratio }}</span>
                            @endif
                            <span class="badge-status-pill {{ $item->status }}">{{ strtoupper($item->status) }}</span>
                        </div>
                    </div>
                    
                    <!-- Quick 1-Click Fast Download Button -->
                    <div style="display:flex; justify-content:flex-end;">
                        <a href="{{ $downloadUrl }}" 
                           class="cc-quick-download-btn" 
                           title="Fast Download {{ ucfirst($item->media_type) }}"
                           onclick="event.stopPropagation();">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card Content Body -->
            <div class="cc-body">
                <div>
                    <h3 class="cc-title" title="{{ $item->title }}">{{ $item->title }}</h3>

                    <!-- Prompt Snippet -->
                    <div class="cc-prompt-box" title="{{ $item->original_prompt }}">
                        {{ $item->original_prompt }}
                    </div>

                    <div class="cc-meta-row">
                        <span>Order: <b>#{{ $item->sort_order }}</b></span>
                        <span>{{ \Carbon\Carbon::parse($item->created_at)->format('d M Y') }}</span>
                    </div>
                </div>

                <!-- Card Action Buttons -->
                <div class="cc-actions">
                    <button type="button" 
                            class="btn secondary" 
                            style="flex:1; display:inline-flex; align-items:center; justify-content:center; gap:5px; padding:8px 8px; font-size:12px; font-weight:700; border-radius:8px;"
                            onclick="openPreviewModal({
                                title: '{{ addslashes($item->title) }}',
                                mediaType: '{{ $item->media_type }}',
                                mediaUrl: '{{ $rawMediaUrl }}',
                                downloadUrl: '{{ $downloadUrl }}',
                                aspectRatio: '{{ $item->aspect_ratio ?: 'N/A' }}',
                                status: '{{ strtoupper($item->status) }}',
                                originalPrompt: '{{ addslashes($item->original_prompt) }}',
                                adaptivePrompt: '{{ addslashes($item->adaptive_prompt_template) }}',
                                createdAt: '{{ \Carbon\Carbon::parse($item->created_at)->format('d M Y, h:i A') }}'
                            })">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        Preview
                    </button>

                    <a href="{{ $downloadUrl }}" 
                       class="btn-download-action" 
                       title="Download {{ ucfirst($item->media_type) }}">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Download
                    </a>

                    <a href="{{ route('platform-admin.creative-collections.edit', $item->public_id) }}" 
                       class="btn" 
                       style="padding:8px 9px; font-size:12px; font-weight:700; text-decoration:none; background:#eff6ff; color:#1677ff; border:1px solid #bfdbfe; border-radius:8px; display:inline-flex; align-items:center; justify-content:center;"
                       title="Edit Creative">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    </a>

                    <form method="POST" 
                          action="{{ route('platform-admin.creative-collections.destroy', $item->public_id) }}" 
                          onsubmit="return confirm('Are you sure you want to delete &quot;{{ addslashes($item->title) }}&quot;? This cannot be undone.');" 
                          style="margin:0; display:inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                class="btn danger" 
                                style="padding:8px 9px; font-size:12px; font-weight:700; background:#fef2f2; color:#ef4444; border:1px solid #fecaca; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; cursor:pointer;" 
                                title="Delete Creative">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Universal Pagination -->
    <div class="pagination-wrapper">
        {{ $items->links() }}
    </div>
@else
    <div class="card" style="padding:60px 20px; text-align:center; color:var(--muted); border-radius:16px;">
        <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.35; margin-bottom:12px;"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
        <div style="font-weight:800; font-size:16px; color:var(--navy);">No Creative Collections Found</div>
        <div style="font-size:13px; margin-top:6px; max-width:420px; margin-left:auto; margin-right:auto;">
            No media creatives match your selected filters. Start by adding a new image or video creative!
        </div>
        <div style="margin-top:20px;">
            <a href="{{ route('platform-admin.creative-collections.create') }}" class="btn" style="text-decoration:none; padding:10px 18px; font-weight:700;">
                + Upload First Creative
            </a>
        </div>
    </div>
@endif

<!-- Interactive High-Res Preview Modal -->
<div class="preview-modal-backdrop" id="previewModal" onclick="if(event.target === this) closePreviewModal()">
    <div class="preview-modal-box">
        <div class="preview-modal-header">
            <div>
                <h2 id="modalTitle" style="margin:0; font-size:17px; font-weight:800; color:var(--navy);"></h2>
                <div style="display:flex; gap:8px; margin-top:4px; align-items:center;">
                    <span id="modalTypeBadge" class="badge-media-type image" style="font-size:10px; padding:2px 7px;"></span>
                    <span id="modalRatioBadge" class="badge-ratio" style="font-size:10px;"></span>
                    <span id="modalStatusBadge" class="badge-status-pill active" style="font-size:10px;"></span>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <a id="modalDownloadBtn" 
                   href="#" 
                   class="btn" 
                   style="background:#10b981; color:#ffffff; font-weight:700; display:inline-flex; align-items:center; gap:7px; text-decoration:none; padding:8px 16px; border-radius:10px; box-shadow: 0 2px 10px rgba(16, 185, 129, 0.3); font-size:13px; transition:all 0.15s ease;"
                   title="Download Original Media">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span id="modalDownloadText">Download Media</span>
                </a>
                <button type="button" class="preview-modal-close" onclick="closePreviewModal()">&times;</button>
            </div>
        </div>
        
        <div class="preview-modal-content">
            <!-- Media Visual Player/Image -->
            <div class="modal-media-wrap" id="modalMediaContainer"></div>

            <!-- Original Prompt -->
            <div style="margin-bottom:18px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <label style="font-size:12px; font-weight:800; color:var(--navy); text-transform:uppercase; letter-spacing:0.5px;">
                        Original AI Prompt
                    </label>
                    <button type="button" onclick="copyModalPrompt('modalOriginalPrompt')" class="btn secondary" style="font-size:11px; padding:4px 9px;">
                        Copy Prompt
                    </button>
                </div>
                <div id="modalOriginalPrompt" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px; font-size:12.5px; color:#334155; line-height:1.5; white-space:pre-wrap; max-height:140px; overflow-y:auto;"></div>
            </div>

            <!-- Adaptive Prompt Template -->
            <div style="margin-bottom:12px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <label style="font-size:12px; font-weight:800; color:var(--navy); text-transform:uppercase; letter-spacing:0.5px;">
                        Adaptive Prompt Template (For Businesses)
                    </label>
                    <button type="button" onclick="copyModalPrompt('modalAdaptivePrompt')" class="btn secondary" style="font-size:11px; padding:4px 9px;">
                        Copy Template
                    </button>
                </div>
                <div id="modalAdaptivePrompt" style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:12px; font-size:12.5px; color:#1e40af; line-height:1.5; white-space:pre-wrap; max-height:140px; overflow-y:auto; font-family:monospace;"></div>
            </div>
        </div>
    </div>
</div>

<script>
function openPreviewModal(data) {
    document.getElementById('modalTitle').textContent = data.title;
    
    // Type badge
    const typeBadge = document.getElementById('modalTypeBadge');
    typeBadge.className = 'badge-media-type ' + data.mediaType;
    typeBadge.textContent = data.mediaType.toUpperCase();

    // Ratio badge
    document.getElementById('modalRatioBadge').textContent = 'Ratio: ' + data.aspectRatio;

    // Status badge
    const statusBadge = document.getElementById('modalStatusBadge');
    statusBadge.className = 'badge-status-pill ' + data.status.toLowerCase();
    statusBadge.textContent = data.status;

    // Download Button
    const downloadBtn = document.getElementById('modalDownloadBtn');
    const downloadText = document.getElementById('modalDownloadText');
    if (downloadBtn && data.downloadUrl) {
        downloadBtn.href = data.downloadUrl;
        downloadText.textContent = 'Download ' + (data.mediaType === 'video' ? 'Video' : 'Image');
    }

    // Media element
    const container = document.getElementById('modalMediaContainer');
    container.innerHTML = '';
    if (data.mediaType === 'video') {
        const video = document.createElement('video');
        video.src = data.mediaUrl;
        video.controls = true;
        video.autoplay = true;
        video.style.maxWidth = '100%';
        video.style.maxHeight = '480px';
        container.appendChild(video);
    } else {
        const img = document.createElement('img');
        img.src = data.mediaUrl;
        img.alt = data.title;
        container.appendChild(img);
    }

    // Prompts
    document.getElementById('modalOriginalPrompt').textContent = data.originalPrompt;
    document.getElementById('modalAdaptivePrompt').textContent = data.adaptivePrompt;

    document.getElementById('previewModal').style.display = 'flex';
}

function closePreviewModal() {
    const modal = document.getElementById('previewModal');
    const container = document.getElementById('modalMediaContainer');
    const video = container.querySelector('video');
    if (video) {
        video.pause();
    }
    container.innerHTML = '';
    modal.style.display = 'none';
}

function copyModalPrompt(elementId) {
    const text = document.getElementById(elementId).textContent;
    navigator.clipboard.writeText(text).then(() => {
        alert('Copied to clipboard!');
    });
}
</script>

@endsection
