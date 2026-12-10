@extends('admin-panel.layout')
@section('title', 'Brand Ambassador - ' . $ambassador->name)

@section('content')
<style>
.amb-show-header {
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

.kpi-amb-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}
@media (max-width: 900px) {
    .kpi-amb-summary {
        grid-template-columns: 1fr 1fr;
    }
}

.cool-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
    margin-bottom: 22px;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.cool-card:hover {
    box-shadow: 0 10px 25px -4px rgba(22, 119, 255, 0.08);
}

.section-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    margin: 0 0 18px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.section-title svg {
    color: var(--blue);
}

.amb-show-grid {
    display: grid;
    grid-template-columns: 380px 1fr;
    gap: 22px;
    margin-bottom: 22px;
}
@media (max-width: 960px) {
    .amb-show-grid {
        grid-template-columns: 1fr;
    }
}

.meta-table {
    width: 100%;
    border-collapse: collapse;
}
.meta-table tr:hover td, .meta-table tr:hover th {
    background: #f8fbff;
}
.meta-table th {
    width: 34%;
    font-size: 12px;
    color: var(--muted);
    padding: 10px 8px;
    border-bottom: 1px solid #f1f5f9;
    font-weight: 600;
    text-align: left;
}
.meta-table td {
    padding: 10px 8px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    color: var(--ink);
}
</style>

<div class="amb-show-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <a href="{{ route('platform-admin.brand-ambassadors.index') }}">Brand Ambassadors</a>
            <span>/</span>
            <span style="color:var(--blue);">{{ $ambassador->name }}</span>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <h1 class="title" style="margin:0;">{{ $ambassador->name }}</h1>
            @if(!empty($ambassador->industry))
                <span style="font-size:14px; color:var(--muted); font-weight:600;">({{ $ambassador->industry }})</span>
            @endif
            <span class="badge {{ $ambassador->status === 'available' ? 'active' : ($ambassador->status === 'sold' ? 'failed' : '') }}" style="font-size:11px; padding:3px 10px;">
                {{ strtoupper($ambassador->status) }}
            </span>
            @if($ambassador->is_exclusive)
                <span style="font-size:11px; font-weight:800; background:#fef3c7; color:#b45309; padding:3px 9px; border-radius:8px;">
                    EXCLUSIVE LICENSE
                </span>
            @endif
        </div>
        <div class="subtitle" style="margin-top:4px;">
            Public ID: <b>{{ $ambassador->public_id }}</b> &bull; Added {{ \Carbon\Carbon::parse($ambassador->created_at)->format('d M Y, h:i A') }} ({{ \Carbon\Carbon::parse($ambassador->created_at)->diffForHumans() }})
        </div>
    </div>
    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <a href="{{ route('platform-admin.brand-ambassadors.index') }}" class="btn secondary" style="font-size:13px;">
            &larr; Back to Ambassadors
        </a>
        <a href="{{ route('platform-admin.brand-ambassadors.edit', $ambassador->public_id) }}" class="btn" style="font-size:13px; display:inline-flex; align-items:center; gap:6px; background:#eff6ff; color:#1677ff; border:1px solid #bfdbfe; text-decoration:none; font-weight:700;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
            Edit Ambassador
        </a>
        <form method="POST" action="{{ route('platform-admin.brand-ambassadors.destroy', $ambassador->public_id) }}" onsubmit="return confirm('Are you sure you want to delete ambassador &quot;{{ addslashes($ambassador->name) }}&quot;? This cannot be undone.');" style="margin:0; display:inline;">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn danger" style="font-size:13px; display:inline-flex; align-items:center; gap:6px; background:#fef2f2; color:#ef4444; border:1px solid #fecaca; cursor:pointer; font-weight:700;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                Delete
            </button>
        </form>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="kpi-amb-summary">
    <div class="card kpi" style="border-top: 3px solid var(--blue);">
        <span>Pricing Rate</span>
        <b style="color:var(--blue); font-size:20px;">{{ number_format($ambassador->monthly_credits) }}</b>
        <span style="font-size:11px;">credits charged per month</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #10b981;">
        <span>Active Subscriptions</span>
        <b style="font-size:20px; color:#059669;">{{ count($subscriptions) }}</b>
        <span style="font-size:11px;">tenant businesses licensed</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #f59e0b;">
        <span>Exclusivity Mode</span>
        <b style="font-size:17px; color:#d97706;">
            {{ $ambassador->is_exclusive ? 'Exclusive Talent' : 'Open Marketplace' }}
        </b>
        <span style="font-size:11px;">{{ $ambassador->purchased_by_business_id ? 'Sold to Tenant' : 'Available for license' }}</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #8b5cf6;">
        <span>Media Formats</span>
        <b style="font-size:17px; color:#7c3aed;">
            {{ !empty($ambassador->video_url) ? 'Photo & Video' : 'High-Res Photo' }}
        </b>
        <span style="font-size:11px;">{{ !empty($ambassador->video_url) ? 'MP4 Video available' : 'Standard 2D Portrait' }}</span>
    </div>
</div>

<!-- Ambassador Media & Specifications Grid -->
<div class="amb-show-grid">
    <!-- Left Column: Portrait & Video Player -->
    <div>
        <div class="cool-card" style="padding:16px;">
            <div style="border-radius:12px; overflow:hidden; background:#0f172a; margin-bottom:14px;">
                <img src="{{ $ambassador->image_url }}" alt="{{ $ambassador->name }}" style="width:100%; height:380px; object-fit:cover; display:block;">
            </div>

            @if(!empty($ambassador->video_url))
                <div style="margin-top:14px;">
                    <div style="font-size:12px; font-weight:800; color:var(--navy); margin-bottom:8px; display:flex; align-items:center; gap:6px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" style="color:var(--blue);"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                        Ambassador Video Preview
                    </div>
                    <video controls playsinline preload="metadata" style="width:100%; border-radius:10px; background:#000000; box-shadow:0 2px 10px rgba(0,0,0,0.1);">
                        <source src="{{ $ambassador->video_url }}" type="{{ $ambassador->video_mime_type ?: 'video/mp4' }}">
                        Your browser does not support the video tag.
                    </video>
                    @if(!empty($ambassador->video_size_bytes))
                        <div style="font-size:11px; color:var(--muted); margin-top:4px; text-align:right;">
                            Size: {{ number_format($ambassador->video_size_bytes / 1048576, 2) }} MB &bull; {{ $ambassador->video_mime_type ?: 'video/mp4' }}
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Right Column: Profile Specs & Prompt Guidelines -->
    <div>
        <!-- Profile Details -->
        <div class="cool-card">
            <h3 class="section-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 1 0-16 0"/></svg>
                Ambassador Profile & Specifications
            </h3>
            <table class="meta-table">
                <tr>
                    <th>Talent Name:</th>
                    <td><b>{{ $ambassador->name }}</b></td>
                </tr>
                <tr>
                    <th>Tagline / Role:</th>
                    <td>{{ $ambassador->tagline ?: 'Digital Brand Ambassador' }}</td>
                </tr>
                <tr>
                    <th>Industry / Domain:</th>
                    <td>{{ $ambassador->industry ?: 'General / Digital Talent' }}</td>
                </tr>
                <tr>
                    <th>Pricing Tier:</th>
                    <td><b style="color:var(--blue);">{{ number_format($ambassador->monthly_credits) }} monthly credits</b></td>
                </tr>
                <tr>
                    <th>Exclusivity:</th>
                    <td>
                        @if($ambassador->is_exclusive)
                            <span style="font-weight:800; color:#b45309; background:#fef3c7; padding:2px 8px; border-radius:6px; font-size:11px;">EXCLUSIVE</span>
                        @else
                            <span style="font-weight:700; color:#059669; background:#ecfdf5; padding:2px 8px; border-radius:6px; font-size:11px;">SHARED MARKETPLACE</span>
                        @endif
                    </td>
                </tr>
                @if(!empty($ambassador->buyer_business_name))
                <tr>
                    <th>Exclusive Buyer:</th>
                    <td>
                        @if(!empty($ambassador->buyer_business_public_id))
                            <a href="{{ route('platform-admin.businesses.show', $ambassador->buyer_business_public_id) }}" style="font-weight:700; color:var(--blue);">
                                {{ $ambassador->buyer_business_name }} &rarr;
                            </a>
                        @else
                            <b>{{ $ambassador->buyer_business_name }}</b>
                        @endif
                        @if(!empty($ambassador->purchased_at))
                            <div style="font-size:11px; color:var(--muted);">Purchased {{ \Carbon\Carbon::parse($ambassador->purchased_at)->format('d M Y') }}</div>
                        @endif
                    </td>
                </tr>
                @endif
            </table>

            @if(!empty($ambassador->description))
                <div style="margin-top:16px;">
                    <span style="font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px;">Bio & Background:</span>
                    <div style="font-size:13px; color:#334155; line-height:1.6; margin-top:6px; background:#f8fafc; padding:12px 14px; border-radius:10px; border:1px solid #f1f5f9;">
                        {{ $ambassador->description }}
                    </div>
                </div>
            @endif
        </div>

        <!-- AI Appearance Prompt / Generation Guidelines -->
        @if(!empty($ambassador->appearance_prompt))
        <div class="cool-card">
            <h3 class="section-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                AI Appearance & Face Consistency Prompt
            </h3>
            <div style="font-size:12px; color:var(--muted); margin-bottom:10px;">
                This system prompt is used by AI image & video diffusion pipelines to ensure facial features, expression, and digital likeness match this ambassador.
            </div>
            <div style="background:#0f172a; color:#f1f5f9; padding:16px; border-radius:12px; font-family:monospace; font-size:12px; line-height:1.6; word-break:break-word;">
                {{ $ambassador->appearance_prompt }}
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Tenant Subscriptions Table -->
<div class="cool-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
        <h3 class="section-title" style="margin:0;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Tenant Subscriptions & Licenses
            <span style="font-size:12px; font-weight:700; color:var(--muted); background:#f1f5f9; padding:2px 8px; border-radius:12px;">{{ count($subscriptions) }}</span>
        </h3>
    </div>

    @if(count($subscriptions) > 0)
        <table class="meta-table">
            <thead>
                <tr style="background:#f8fafc;">
                    <th style="width:22%;">Tenant Business</th>
                    <th style="width:18%;">Subscription ID</th>
                    <th style="width:14%;">Status</th>
                    <th style="width:16%;">Monthly Credits</th>
                    <th style="width:20%;">Current Period</th>
                    <th style="width:10%;">Subscribed</th>
                </tr>
            </thead>
            <tbody>
                @foreach($subscriptions as $sub)
                <tr>
                    <td>
                        @if(!empty($sub->business_public_id))
                            <a href="{{ route('platform-admin.businesses.show', $sub->business_public_id) }}" style="font-weight:750; color:var(--blue); text-decoration:none;">
                                {{ $sub->business_name ?? 'Tenant #' . $sub->business_id }} &rarr;
                            </a>
                            <div style="font-size:11px; color:var(--muted);">{{ $sub->business_email ?: 'Tenant ID: ' . $sub->business_public_id }}</div>
                        @else
                            <b>{{ $sub->business_name ?? 'Tenant #' . $sub->business_id }}</b>
                        @endif
                    </td>
                    <td>
                        <code>{{ $sub->public_id }}</code>
                    </td>
                    <td>
                        <span class="badge {{ $sub->status === 'active' ? 'active' : 'failed' }}" style="font-size:11px;">
                            {{ strtoupper($sub->status) }}
                        </span>
                    </td>
                    <td>
                        <b style="color:var(--navy);">{{ number_format($sub->monthly_credits) }} credits</b>
                    </td>
                    <td>
                        <div style="font-size:12px; font-weight:600; color:var(--navy);">
                            {{ \Carbon\Carbon::parse($sub->current_period_start)->format('d M Y') }} &rarr; {{ \Carbon\Carbon::parse($sub->current_period_end)->format('d M Y') }}
                        </div>
                        <div style="font-size:11px; color:var(--muted);">
                            @if(\Carbon\Carbon::parse($sub->current_period_end)->isFuture())
                                {{ \Carbon\Carbon::parse($sub->current_period_end)->diffForHumans() }}
                            @else
                                Expired {{ \Carbon\Carbon::parse($sub->current_period_end)->diffForHumans() }}
                            @endif
                        </div>
                    </td>
                    <td>
                        <span style="font-size:12px; color:var(--muted);">
                            {{ \Carbon\Carbon::parse($sub->created_at)->format('d M Y') }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div style="text-align:center; padding:36px 20px; color:var(--muted);">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.35; margin-bottom:8px;"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <div style="font-weight:700; font-size:14px;">No active tenant subscriptions</div>
            <div style="font-size:12px; opacity:0.8;">No business has currently licensed this ambassador.</div>
        </div>
    @endif
</div>

@endsection