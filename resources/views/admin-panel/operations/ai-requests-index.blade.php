@extends('admin-panel.layout')
@section('title', 'AI Requests & Generations')

@section('content')
<style>
.ai-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 20px;
}
.ai-tabs-container {
    display: flex;
    gap: 10px;
    border-bottom: 2px solid var(--line);
    margin: 18px 0 20px;
    padding-bottom: 0;
}
.ai-tab {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 20px;
    font-size: 14px;
    font-weight: 700;
    color: var(--muted);
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    text-decoration: none;
    transition: all 0.2s ease;
    border-top-left-radius: 8px;
    border-top-right-radius: 8px;
}
.ai-tab:hover {
    color: var(--blue);
    background: #f0f6ff;
}
.ai-tab.active {
    color: var(--blue);
    border-bottom-color: var(--blue);
    background: #ffffff;
    box-shadow: 0 -3px 10px rgba(22, 119, 255, 0.05);
}
.ai-tab-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 800;
    background: #edf2f9;
    color: var(--muted);
    transition: all 0.2s ease;
}
.ai-tab.active .ai-tab-badge {
    background: #e7f1ff;
    color: var(--blue);
}
.media-thumbnail-btn {
    position: relative;
    width: 46px;
    height: 46px;
    border-radius: 8px;
    overflow: hidden;
    background: #f1f5f9;
    border: 1.5px solid #e2e8f0;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}
.media-thumbnail-btn:hover {
    transform: scale(1.08);
    border-color: var(--blue);
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.25);
}
.media-thumbnail-btn img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.video-play-overlay {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    transition: background 0.2s ease;
}
.media-thumbnail-btn:hover .video-play-overlay {
    background: rgba(22, 119, 255, 0.7);
}
.media-placeholder-icon {
    color: #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
}
.table-ai th {
    white-space: nowrap;
    background: #f8fafc;
}
.table-ai td {
    vertical-align: middle;
}
.badge-prompt {
    max-width: 220px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    display: inline-block;
    color: #475569;
    font-size: 12px;
}
.actions-cell {
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}
.action-icon-btn {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    padding: 0;
    text-decoration: none;
    box-sizing: border-box;
}
.action-icon-btn.view-btn {
    background: #eef5ff;
    color: #1677ff;
    border-color: #d4e5fb;
}
.action-icon-btn.view-btn:hover {
    background: #1677ff;
    color: #ffffff;
    border-color: #1677ff;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(22, 119, 255, 0.3);
}
.action-icon-btn.delete-btn {
    background: #fee2e2;
    color: #b91c1c;
    border-color: #fecaca;
}
.action-icon-btn.delete-btn:hover {
    background: #dc2626;
    color: #ffffff;
    border-color: #dc2626;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(220, 38, 38, 0.3);
}

/* Modal Styling */
.ai-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(5px);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 20px;
    opacity: 0;
    transition: opacity 0.25s ease;
}
.ai-modal-backdrop.open {
    display: flex;
    opacity: 1;
}
.ai-modal-dialog {
    background: #ffffff;
    border-radius: 16px;
    max-width: 820px;
    width: 100%;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
    transform: scale(0.96);
    transition: transform 0.25s ease;
}
.ai-modal-backdrop.open .ai-modal-dialog {
    transform: scale(1);
}
.ai-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 22px;
    border-bottom: 1px solid var(--line);
    background: #fafcff;
}
.ai-modal-title {
    font-size: 16px;
    font-weight: 800;
    color: var(--navy);
    display: flex;
    align-items: center;
    gap: 8px;
}
.ai-modal-close {
    background: #f1f5f9;
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    font-size: 20px;
    line-height: 1;
    color: #64748b;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}
.ai-modal-close:hover {
    background: #fee2e2;
    color: #b91c1c;
}
.ai-modal-body {
    padding: 20px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: #090e17;
    min-height: 320px;
}
.ai-modal-media-wrap {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
}
.ai-modal-media-wrap img {
    max-width: 100%;
    max-height: 58vh;
    border-radius: 8px;
    object-fit: contain;
    box-shadow: 0 8px 30px rgba(0,0,0,0.5);
}
.ai-modal-media-wrap video {
    max-width: 100%;
    max-height: 58vh;
    border-radius: 8px;
    background: #000;
    box-shadow: 0 8px 30px rgba(0,0,0,0.5);
}
.ai-modal-footer {
    padding: 14px 22px;
    border-top: 1px solid var(--line);
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.prompt-preview-box {
    width: 100%;
    padding: 10px 14px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 8px;
    color: #e2e8f0;
    font-size: 12px;
    line-height: 1.4;
    margin-top: 12px;
    max-height: 80px;
    overflow-y: auto;
    word-break: break-word;
}
</style>

<div class="ai-header">
    <div>
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
            <a href="{{ route('platform-admin.dashboard') }}" style="color:var(--muted); font-size:12px; font-weight:600;">Dashboard</a>
            <span style="color:var(--muted); font-size:12px;">/</span>
            <span style="color:var(--blue); font-size:12px; font-weight:700;">AI Requests</span>
        </div>
        <h1 class="title">AI Requests & Generations</h1>
        <div class="subtitle">Complete audit of multi-tenant AI images, videos, models, prompts, users, and execution logs.</div>
    </div>
    <div style="display:flex; gap:10px; align-items:center;">
        <a href="{{ route('platform-admin.ai') }}" class="btn secondary" style="font-size:13px;">AI Operations Summary</a>
        <a href="{{ route('platform-admin.generation-control') }}" class="btn secondary" style="font-size:13px;">Generation Models</a>
    </div>
</div>

<!-- KPI Metric Cards -->
<div class="grid kpis" style="margin: 0 0 20px 0;">
    <div class="card kpi">
        <span>Total Generations</span>
        <b>{{ number_format($stats['total']) }}</b>
        <span>all time tasks</span>
    </div>
    <div class="card kpi">
        <span>Image Requests</span>
        <b style="color:var(--blue);">{{ number_format($stats['images']) }}</b>
        <span>text-to-image assets</span>
    </div>
    <div class="card kpi">
        <span>Video Requests</span>
        <b style="color:#8b5cf6;">{{ number_format($stats['videos']) }}</b>
        <span>text-to-video renders</span>
    </div>
    <div class="card kpi">
        <span>Credits Charged</span>
        <b style="color:#079669;">{{ number_format($stats['credits']) }}</b>
        <span>consumed across tenants</span>
    </div>
</div>

<!-- Tabs (Image vs Video) -->
<div class="ai-tabs-container">
    <a href="{{ route('platform-admin.ai-requests.index', ['tab' => 'image', 'q' => $q, 'status' => $status]) }}" 
       class="ai-tab {{ $tab === 'image' ? 'active' : '' }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
            <circle cx="8.5" cy="8.5" r="1.5"></circle>
            <polyline points="21 15 16 10 5 21"></polyline>
        </svg>
        Image Generation
        <span class="ai-tab-badge">{{ number_format($stats['images']) }}</span>
    </a>
    <a href="{{ route('platform-admin.ai-requests.index', ['tab' => 'video', 'q' => $q, 'status' => $status]) }}" 
       class="ai-tab {{ $tab === 'video' ? 'active' : '' }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polygon points="23 7 16 12 23 17 23 7"></polygon>
            <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
        </svg>
        Video Generation
        <span class="ai-tab-badge">{{ number_format($stats['videos']) }}</span>
    </a>
</div>

<!-- Search & Status Filter Form -->
<form class="filter" method="GET" action="{{ route('platform-admin.ai-requests.index') }}">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input class="input" name="q" value="{{ $q }}" placeholder="Search business, user, model, prompt, or public ID...">
    <select name="status">
        <option value="">All Statuses</option>
        <option value="completed" @selected($status === 'completed')>Completed</option>
        <option value="processing" @selected($status === 'processing')>Processing</option>
        <option value="queued" @selected($status === 'queued')>Queued</option>
        <option value="failed" @selected($status === 'failed')>Failed</option>
        <option value="pending" @selected($status === 'pending')>Pending</option>
    </select>
    <button type="submit" class="btn">Filter</button>
    @if($q || $status)
        <a href="{{ route('platform-admin.ai-requests.index', ['tab' => $tab]) }}" class="btn secondary">Reset</a>
    @endif
</form>

<!-- AI Generations Table -->
<div class="card table-wrap">
    <table class="table-ai">
        <thead>
            <tr>
                <th style="width: 54px; text-align: center;">Media</th>
                <th>Business</th>
                <th>Branch</th>
                <th>User</th>
                <th>Conversation</th>
                <th>Lead</th>
                <th>Provider</th>
                <th>Model</th>
                <th>Created By</th>
                <th>Created At</th>
                <th>Status</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
            <tr>
                <!-- Media Preview Icon / Thumbnail -->
                <td style="text-align: center;">
                    <button type="button" 
                            class="media-thumbnail-btn" 
                            onclick="openPreviewModal(
                                '{{ $item->media_kind }}', 
                                '{{ addslashes($item->media_url ?? ($item->thumb_url ?? '')) }}', 
                                '{{ addslashes($item->prompt ?? 'No prompt specified') }}', 
                                '{{ $item->public_id ?? $item->id }}',
                                '{{ route('platform-admin.ai-requests.show', $item->public_id ?? $item->id) }}'
                            )"
                            title="Click to view full preview">
                        @if($item->thumb_url || $item->media_url)
                            @if($item->media_kind === 'video')
                                @if($item->thumb_url && $item->thumb_url !== $item->media_url)
                                    <img src="{{ $item->thumb_url }}" alt="Thumbnail" loading="lazy">
                                @else
                                    <div class="media-placeholder-icon" style="color: #8b5cf6;">
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
                                    </div>
                                @endif
                                <div class="video-play-overlay">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                                </div>
                            @else
                                <img src="{{ $item->thumb_url ?: $item->media_url }}" alt="Thumbnail" loading="lazy">
                            @endif
                        @else
                            <div class="media-placeholder-icon">
                                @if($item->media_kind === 'video')
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
                                @else
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                @endif
                            </div>
                        @endif
                    </button>
                </td>

                <!-- Business -->
                <td>
                    @if(!empty($item->business_public_id))
                        <a href="{{ route('platform-admin.businesses.show', $item->business_public_id) }}" style="font-weight:700; color:var(--blue);">
                            {{ $item->business_name ?? 'Tenant #'.$item->business_id }}
                        </a>
                    @else
                        <span style="font-weight:600;">{{ $item->business_name ?? 'N/A' }}</span>
                    @endif
                </td>

                <!-- Branch -->
                <td>
                    @if(!empty($item->branch_public_id))
                        <a href="{{ route('platform-admin.branches.show', $item->branch_public_id) }}" style="color:var(--ink);">
                            {{ $item->branch_name }}
                        </a>
                    @elseif(!empty($item->branch_name))
                        <span>{{ $item->branch_name }}</span>
                    @else
                        <span style="color:var(--muted); font-style:italic;">Main / All</span>
                    @endif
                </td>

                <!-- User -->
                <td>
                    @if(!empty($item->user_public_id))
                        <a href="{{ route('platform-admin.users.show', $item->user_public_id) }}" style="font-weight:600; color:var(--ink);">
                            {{ $item->user_name ?? 'Account' }}
                        </a>
                        @if(!empty($item->user_email))
                            <div style="font-size:11px; color:var(--muted);">{{ $item->user_email }}</div>
                        @endif
                    @elseif(!empty($item->user_name))
                        <b>{{ $item->user_name }}</b>
                        <div style="font-size:11px; color:var(--muted);">{{ $item->user_email }}</div>
                    @else
                        <span style="color:var(--muted);">System API</span>
                    @endif
                </td>

                <!-- Conversation -->
                <td>
                    @if(!empty($item->conversation_id))
                        <span class="badge" style="background:#f1f5f9; color:#475569; font-weight:600;">
                            #{{ $item->conversation_id }}
                        </span>
                    @else
                        <span style="color:var(--muted);">-</span>
                    @endif
                </td>

                <!-- Lead -->
                <td>
                    @if(!empty($item->lead_first_name) || !empty($item->lead_phone))
                        <div style="font-weight:600; font-size:12px;">
                            {{ trim(($item->lead_first_name ?? '') . ' ' . ($item->lead_last_name ?? '')) ?: 'Lead' }}
                        </div>
                        @if(!empty($item->lead_phone))
                            <div style="font-size:11px; color:var(--muted);">{{ $item->lead_phone }}</div>
                        @endif
                    @else
                        <span style="color:var(--muted);">-</span>
                    @endif
                </td>

                <!-- Provider -->
                <td>
                    <span style="font-weight:600; color:var(--navy);">
                        {{ $item->provider_name ?? 'AI Provider' }}
                    </span>
                </td>

                <!-- Model -->
                <td>
                    <div style="font-weight:600; font-size:12px;">{{ $item->model_name ?? 'Default' }}</div>
                    <div style="font-size:10px; color:var(--muted); text-transform:uppercase;">
                        {{ $item->style ?? $item->generation_type }}
                    </div>
                </td>

                <!-- Created By -->
                <td>
                    <span style="font-size:12px; color:var(--ink);">
                        {{ $item->user_name ?? 'System' }}
                    </span>
                </td>

                <!-- Created At -->
                <td>
                    <div style="font-size:12px; font-weight:600;">
                        {{ \Carbon\Carbon::parse($item->created_at)->format('d M Y, h:i A') }}
                    </div>
                    <div style="font-size:11px; color:var(--muted);">
                        {{ \Carbon\Carbon::parse($item->created_at)->diffForHumans() }}
                    </div>
                </td>

                <!-- Status -->
                <td>
                    <span class="badge {{ $item->status === 'completed' ? 'active' : ($item->status === 'failed' ? 'failed' : '') }}">
                        {{ ucfirst($item->status) }}
                    </span>
                </td>

                <!-- Actions: View & Delete -->
                <td style="text-align: right;">
                    <div class="actions-cell" style="justify-content: flex-end;">
                        <a href="{{ route('platform-admin.ai-requests.show', $item->public_id ?? $item->id) }}" 
                           class="action-icon-btn view-btn" 
                           title="View details">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </a>
                        <form method="POST" 
                              action="{{ route('platform-admin.ai-requests.destroy', $item->public_id ?? $item->id) }}" 
                              onsubmit="return confirm('Are you sure you want to delete this AI generation record ({{ $item->public_id ?? $item->id }})? This will permanently remove its media references.');" 
                              style="display:inline; margin:0;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" 
                                    class="action-icon-btn delete-btn" 
                                    title="Delete generation">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                    <line x1="10" y1="11" x2="10" y2="17"></line>
                                    <line x1="14" y1="11" x2="14" y2="17"></line>
                                </svg>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="12" style="text-align: center; padding: 40px 20px; color: var(--muted);">
                    <div style="font-size: 16px; font-weight: 700; margin-bottom: 6px;">No AI {{ $tab }} generations found</div>
                    <div style="font-size: 13px;">No matching generation logs were detected for the current filter criteria.</div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <div class="pagination" style="padding: 16px 20px;">
        {{ $items->links() }}
    </div>
</div>

<!-- Interactive Media Preview Modal -->
<div id="aiMediaModal" class="ai-modal-backdrop" onclick="handleBackdropClick(event)">
    <div class="ai-modal-dialog">
        <div class="ai-modal-header">
            <div class="ai-modal-title">
                <span id="modalMediaKindBadge" class="badge" style="background:#e0e7ff; color:#4338ca;">Media</span>
                <span id="modalRecordTitle">AI Generation Preview</span>
            </div>
            <button type="button" class="ai-modal-close" onclick="closePreviewModal()">&times;</button>
        </div>
        <div class="ai-modal-body">
            <div id="modalMediaWrap" class="ai-modal-media-wrap">
                <!-- Dynamically populated img or video tag -->
            </div>
            <div id="modalPromptBox" class="prompt-preview-box">
                <b style="color:#93c5fd;">Prompt: </b><span id="modalPromptText"></span>
            </div>
        </div>
        <div class="ai-modal-footer">
            <div id="modalMediaNotice" style="font-size:12px; color:var(--muted);">
                Clicking outside or pressing Escape closes this window.
            </div>
            <div style="display:flex; gap:10px; align-items:center;">
                <a id="modalExternalLink" href="#" target="_blank" class="btn secondary" style="font-size:12px; padding:7px 12px;">Open Media</a>
                <a id="modalShowDetailsBtn" href="#" class="btn" style="font-size:12px; padding:7px 14px;">View Full Details &rarr;</a>
                <button type="button" class="btn secondary" onclick="closePreviewModal()" style="font-size:12px; padding:7px 12px;">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function openPreviewModal(kind, mediaUrl, promptText, publicId, showUrl) {
    const modal = document.getElementById('aiMediaModal');
    const wrap = document.getElementById('modalMediaWrap');
    const title = document.getElementById('modalRecordTitle');
    const kindBadge = document.getElementById('modalMediaKindBadge');
    const promptSpan = document.getElementById('modalPromptText');
    const detailsBtn = document.getElementById('modalShowDetailsBtn');
    const externalLink = document.getElementById('modalExternalLink');

    title.textContent = 'Generation #' + (publicId || 'Preview');
    kindBadge.textContent = kind === 'video' ? 'Video Generation' : 'Image Generation';
    kindBadge.style.background = kind === 'video' ? '#f3e8ff' : '#e0e7ff';
    kindBadge.style.color = kind === 'video' ? '#7c3aed' : '#2563eb';
    promptSpan.textContent = promptText || 'N/A';
    detailsBtn.href = showUrl || '#';

    wrap.innerHTML = '';

    if (mediaUrl && mediaUrl.trim() !== '') {
        externalLink.href = mediaUrl;
        externalLink.style.display = 'inline-block';

        if (kind === 'video') {
            const video = document.createElement('video');
            video.src = mediaUrl;
            video.controls = true;
            video.autoplay = true;
            video.playsInline = true;
            wrap.appendChild(video);
        } else {
            const img = document.createElement('img');
            img.src = mediaUrl;
            img.alt = 'AI Generated Image';
            wrap.appendChild(img);
        }
    } else {
        externalLink.style.display = 'none';
        wrap.innerHTML = '<div style="color:#94a3b8; text-align:center; padding:40px 20px;">' +
            '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 10px; display:block;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>' +
            '<p style="margin:0; font-weight:600;">Media file not yet ready or path unavailable</p>' +
            '<p style="margin:6px 0 0; font-size:12px; color:#64748b;">The generation task may still be processing or stored remotely.</p>' +
            '</div>';
    }

    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closePreviewModal() {
    const modal = document.getElementById('aiMediaModal');
    const wrap = document.getElementById('modalMediaWrap');
    
    // Pause any playing video inside modal
    const video = wrap.querySelector('video');
    if (video) {
        video.pause();
    }
    
    modal.classList.remove('open');
    document.body.style.overflow = '';
}

function handleBackdropClick(event) {
    if (event.target.id === 'aiMediaModal') {
        closePreviewModal();
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closePreviewModal();
    }
});
</script>
@endsection
