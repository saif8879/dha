@extends('layouts.admin')
@section('content')
<div class="mkt-page yt-page">
<x-page-header title="YouTube" subtitle="Connect your channel and publish your videos to YouTube."
    :breadcrumbs="['Dashboard' => route('admin.dashboard.owner-dashboard'), 'YouTube' => '#']">
    <x-slot:actions>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.ai-content.generated-assets', ['tab' => 'video']) }}">
            <i class="bi bi-collection-play me-1" aria-hidden="true"></i> Video Library
        </a>
    </x-slot:actions>
</x-page-header>

@if($notice)
    <div class="mkt-callout is-warn mb-3" role="alert"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><div>{{ $notice }}</div></div>
@endif
@if($errors->any())
    <div class="mkt-callout is-bad mb-3" role="alert"><i class="bi bi-exclamation-octagon" aria-hidden="true"></i><div>{{ $errors->first() }}</div></div>
@endif

<div class="row g-3 align-items-start">
    <div class="col-lg-4">
        <section class="mkt-panel" aria-labelledby="ytChannelTitle">
            <div class="mkt-panel-head">
                <div class="d-flex align-items-center gap-2">
                    <span class="mkt-pf" data-pf="youtube" aria-hidden="true"><i class="bi bi-youtube"></i></span>
                    <h2 id="ytChannelTitle">YouTube channel</h2>
                </div>
                @if($connection)
                    <span class="mkt-status is-ok">Connected</span>
                @else
                    <span class="mkt-status">Not connected</span>
                @endif
            </div>
            <div class="mkt-panel-body">
                @if($connection)
                    <p class="yt-channel text-break">{{ $connection->channel_title }}</p>
                    <a class="small text-break" href="https://www.youtube.com/channel/{{ rawurlencode($connection->channel_id) }}" target="_blank" rel="noopener noreferrer">View channel on YouTube <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span class="visually-hidden"> (opens in a new tab)</span></a>
                @else
                    <p class="mb-0">Choose the Google account that manages your YouTube channel.</p>
                @endif
                <h3 class="mkt-section-title mt-3 mb-2">How Dhanode uses your access</h3>
                <ul class="yt-list">
                    <li>Read your channel name and ID so you can check where your video will go.</li>
                    <li>Upload the video you select only after you confirm the details.</li>
                </ul>
                @unless($configured)
                    <div class="mkt-callout is-warn mt-3"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><div>Your administrator needs to configure YouTube OAuth before you can connect or upload.</div></div>
                @endunless
            </div>
            @if($connection)
                <div class="mkt-panel-foot">
                    {{-- Disconnecting asks first in a dialog; the form itself is unchanged. --}}
                    <form method="post" action="{{ route('admin.youtube.disconnect') }}" id="disconnectYouTube">
                        @csrf
                        <button class="btn btn-sm btn-outline-danger" type="submit">Disconnect channel</button>
                        <dialog class="yt-dialog" id="ytDisconnectConfirm" aria-labelledby="ytDisconnectHeading" aria-describedby="ytDisconnectText">
                            <h3 id="ytDisconnectHeading">Disconnect this channel?</h3>
                            <p id="ytDisconnectText">Queued uploads are cancelled. Existing YouTube videos and accepted schedules will remain on YouTube.</p>
                            <div class="yt-dialog-actions">
                                <button type="button" class="btn btn-outline-secondary" id="ytDisconnectCancel">Keep connected</button>
                                <button type="submit" class="btn btn-danger" id="ytDisconnectYes">Disconnect channel</button>
                            </div>
                        </dialog>
                    </form>
                </div>
            @elseif($configured)
                <div class="mkt-panel-foot">
                    <form method="post" action="{{ route('admin.youtube.connect') }}" class="w-100">
                        @csrf
                        @if($selected && $videos->contains('id', $selected))
                            <input type="hidden" name="asset" value="{{ $selected }}">
                        @endif
                        <button class="btn btn-primary w-100" type="submit">Connect YouTube</button>
                    </form>
                </div>
            @endif
        </section>
    </div>
    <div class="col-lg-8">
        <section class="mkt-panel" aria-labelledby="ytUploadTitle">
            <div class="mkt-panel-head">
                <div>
                    <h2 id="ytUploadTitle">Upload a video</h2>
                    <p>Send a completed video from your library to your channel. You review every detail before anything is sent.</p>
                </div>
            </div>
            @if($videos->isEmpty())
                <div class="mkt-empty">
                    <div class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-camera-video"></i></div>
                    <h3 class="mkt-empty-title">No completed videos in this library</h3>
                    <p class="mkt-empty-text">Completed videos for the selected business and branch will appear here.</p>
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.ai-content.video-generation') }}">Open AI Video Generator</a>
                </div>
            @elseif(!$connection || !$configured)
                <div class="mkt-empty is-compact">
                    <div class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-link-45deg"></i></div>
                    <h3 class="mkt-empty-title">{{ $configured ? 'Connect your channel first' : 'YouTube uploads are not set up yet' }}</h3>
                    <p class="mkt-empty-text">{{ $configured ? 'Connect your channel to choose a video and set its visibility.' : 'Uploads open once your administrator finishes the YouTube setup.' }}</p>
                </div>
            @else
                <form id="youtubeUpload" action="{{ route('admin.youtube.store') }}" method="post">
                    @csrf
                    <input type="hidden" name="channel_id" value="{{ $connection->channel_id }}">
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $requestKey) }}">
                    <div class="mkt-panel-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="ytAsset" class="form-label">Video from your library</label>
                                <select id="ytAsset" class="form-select" name="asset_id" required>
                                    <option value="">Select a completed video</option>
                                    @foreach($videos as $video)
                                        <option value="{{ $video['id'] }}" data-url="{{ $video['url'] }}" @selected($selected === $video['id'])>{{ $video['label'] }}</option>
                                    @endforeach
                                </select>
                                <video hidden controls playsinline preload="metadata" id="ytPreview" class="yt-preview mt-3" aria-label="Preview of the selected video"></video>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="ytTitle">Title</label>
                                <input class="form-control" id="ytTitle" name="title" value="{{ old('title') }}" maxlength="100" required aria-describedby="ytTitleHelp">
                                <div class="form-text" id="ytTitleHelp">Up to 100 characters. This is the title people see on YouTube.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="ytDescription">Description <span class="mkt-muted fw-normal">(optional)</span></label>
                                <textarea class="form-control" id="ytDescription" name="description" rows="3" maxlength="5000">{{ old('description') }}</textarea>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="ytKids">Audience</label>
                                <select class="form-select" id="ytKids" name="made_for_kids" required>
                                    <option value="">Choose an audience</option>
                                    <option value="0" @selected(old('made_for_kids') === '0')>Not made for kids</option>
                                    <option value="1" @selected(old('made_for_kids') === '1')>Made for kids</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="ytPrivacy">Visibility</label>
                                <select class="form-select" name="privacy_status" id="ytPrivacy">
                                    @foreach(['private' => 'Private', 'unlisted' => 'Unlisted', 'public' => 'Public', 'scheduled' => 'Schedule public release'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('privacy_status', 'private') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6" id="ytSchedule" hidden>
                                <label class="form-label" for="ytAt">Public release time in India (IST)</label>
                                <input class="form-control" name="publish_at" id="ytAt" type="datetime-local" value="{{ old('publish_at') }}" aria-describedby="ytAtHelp">
                                <p class="form-text mb-0" id="ytAtHelp">Choose a time more than 10 minutes ahead. YouTube receives the video privately first.</p>
                            </div>
                        </div>
                    </div>
                    <div class="mkt-panel-foot">
                        <p class="small mkt-muted mb-0 flex-grow-1 yt-foot-note">Dhanode sends the original video and discloses AI-generated content. YouTube may keep uploads private while verification is pending.</p>
                        <button type="button" id="ytReview" class="btn btn-primary">Review upload</button>
                    </div>
                    <dialog class="yt-dialog" id="ytConfirm" aria-labelledby="ytHeading">
                        <h3 id="ytHeading">Confirm YouTube upload</h3>
                        <p>Channel <strong class="text-break">{{ $connection->channel_title }}</strong></p>
                        <dl class="mkt-dl" id="ytSummary"></dl>
                        <div class="yt-dialog-actions">
                            <button type="button" id="ytCancel" class="btn btn-outline-secondary">Go back</button>
                            <button type="submit" name="confirmed" value="1" class="btn btn-primary">Confirm upload</button>
                        </div>
                    </dialog>
                </form>
            @endif
        </section>
    </div>
</div>

<section class="mkt-panel mt-3" aria-labelledby="ytUploadsTitle">
    <div class="mkt-panel-head">
        <div>
            <h2 id="ytUploadsTitle">Your uploads and schedules</h2>
            <p>Newest first. The status changes when YouTube confirms each upload.</p>
        </div>
        <a href="{{ route('admin.youtube.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh status</a>
    </div>
    @if($posts->isEmpty())
        <div class="mkt-empty">
            <div class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-cloud-arrow-up"></i></div>
            <h3 class="mkt-empty-title">No uploads yet</h3>
            <p class="mkt-empty-text">Videos you send to YouTube from this page appear here with their status, and a link once YouTube accepts them.</p>
        </div>
    @else
        @php($ytTones = ['queued' => 'is-info', 'uploading' => 'is-info', 'scheduled' => 'is-info', 'uploaded' => 'is-ok', 'uploaded_private' => 'is-ok', 'failed' => 'is-bad'])
        <div class="table-responsive">
            <table class="table mkt-table">
                <caption class="visually-hidden">Your YouTube uploads, newest first</caption>
                <thead><tr><th scope="col">Video</th><th scope="col">Requested visibility</th><th scope="col">Status</th><th scope="col" class="text-end">Link or retry</th></tr></thead>
                <tbody>
                @foreach($posts as $post)
                    @php($ytTone = $post->status !== 'failed' && $post->error_message ? 'is-warn' : ($ytTones[$post->status] ?? ''))
                    <tr>
                        <td class="text-break">
                            <span class="fw-semibold">{{ $post->title }}</span>
                            @if($post->created_at)<div class="small mkt-muted">Added {{ $post->created_at->timezone('Asia/Kolkata')->format('d M Y, H:i') }} IST</div>@endif
                        </td>
                        <td>{{ $post->publish_at ? 'Public on '.$post->publish_at->timezone('Asia/Kolkata')->format('d M Y, H:i').' IST' : ucfirst($post->privacy_status) }}</td>
                        <td>
                            <span class="mkt-status {{ $ytTone }}">{{ \Illuminate\Support\Str::headline($post->status) }}</span>
                            @if($post->error_message)<div class="small mt-1 yt-note {{ $post->status === 'failed' ? 'is-bad' : '' }}">{{ $post->error_message }}</div>@endif
                            @if($post->status === 'queued' && $post->created_at?->lt(now()->subMinutes(\App\Console\Commands\YouTubeRecoverUploads::QUEUED_MINUTES)))
                                <div class="small mkt-muted mt-1">Still waiting for the server's upload worker. Dhanode sends it again automatically every few minutes; if it keeps waiting, contact support.</div>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($post->youtube_video_id)
                                <a href="https://www.youtube.com/watch?v={{ rawurlencode($post->youtube_video_id) }}" target="_blank" rel="noopener noreferrer">View on YouTube<span class="visually-hidden">: {{ $post->title }} (opens in a new tab)</span></a>
                            @elseif($post->status === 'failed')
                                <form method="POST" action="{{ route('admin.youtube.retry', $post->public_id) }}">@csrf<button class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Retry upload<span class="visually-hidden">: {{ $post->title }}</span></button></form>
                            @else
                                <span class="mkt-muted" aria-hidden="true">—</span><span class="visually-hidden">No link yet</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($posts->count() >= 30)
            <div class="mkt-panel-foot small mkt-muted">Showing your 30 most recent uploads. Older uploads are not listed here; they stay on YouTube.</div>
        @endif
    @endif
</section>
</div>
@endsection

@push('page-styles')
<link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-marketing.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-marketing.css')) }}">
<style>
    .yt-page .yt-channel { margin: 0 0 4px; font-size: 15px; font-weight: 800; color: var(--mkt-text); }
    .yt-page .yt-list { margin: 0; padding-left: 18px; font-size: 13px; color: var(--mkt-muted); }
    .yt-page .yt-list li + li { margin-top: 6px; }
    .yt-page .yt-preview { display: block; width: 100%; max-height: 260px; border-radius: var(--mkt-radius-sm); background: #0b0f17; }
    .yt-page .yt-preview[hidden] { display: none; }
    .yt-page .yt-foot-note { flex: 1 1 260px; }
    .yt-page .yt-note { color: var(--mkt-warn); }
    .yt-page .yt-note.is-bad { color: var(--mkt-bad); }
    .yt-dialog { width: min(480px, calc(100vw - 32px)); padding: 20px 22px; border: 1px solid var(--mkt-line); border-radius: var(--mkt-radius); background: var(--mkt-surface); color: var(--mkt-text); box-shadow: var(--mkt-shadow-lg); }
    .yt-dialog::backdrop { background: rgb(11 21 51 / 45%); }
    .yt-dialog h3 { margin: 0 0 8px; font-size: 16px; font-weight: 800; }
    .yt-dialog p { margin: 0 0 12px; font-size: 13.5px; color: var(--mkt-muted); }
    .yt-dialog-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 18px; }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const el = id => document.getElementById(id);
    // Disconnecting asks in a dialog first; only the dialog's own button sends the form.
    const disconnect = el('disconnectYouTube'), disconnectDialog = el('ytDisconnectConfirm');
    if (disconnect && disconnectDialog) {
        disconnect.addEventListener('submit', event => {
            if (disconnectDialog.open && event.submitter?.id === 'ytDisconnectYes') return;
            event.preventDefault();
            if (typeof disconnectDialog.showModal !== 'function') {
                if (confirm('Disconnect this channel and cancel queued uploads? Existing YouTube videos and accepted schedules will remain on YouTube.')) disconnect.submit();
                return;
            }
            if (!disconnectDialog.open) disconnectDialog.showModal();
        });
        el('ytDisconnectCancel').addEventListener('click', () => disconnectDialog.close());
    }
    const form = el('youtubeUpload');
    if (!form) return;
    const asset = el('ytAsset'), preview = el('ytPreview'), privacy = el('ytPrivacy'), at = el('ytAt'), dialog = el('ytConfirm');
    function updateVideo() {
        const url = asset.selectedOptions[0]?.dataset.url;
        preview.hidden = !url;
        if (url) preview.src = url;
        else preview.removeAttribute('src');
        preview.load();
    }
    function updateTime() {
        const scheduled = privacy.value === 'scheduled';
        el('ytSchedule').hidden = at.disabled = !scheduled;
        at.required = scheduled;
    }
    asset.addEventListener('change', updateVideo);
    privacy.addEventListener('change', updateTime);
    updateVideo();
    updateTime();
    function review() {
        if (!form.reportValidity()) return;
        preview.pause();
        const rows = [['Video', asset.selectedOptions[0].text], ['Title', el('ytTitle').value],
            ['Audience', el('ytKids').selectedOptions[0].text], ['Visibility', privacy.selectedOptions[0].text]];
        if (!at.disabled) rows.push(['Public release', at.value.replace('T', ' ') + ' IST']);
        el('ytSummary').replaceChildren(...rows.flatMap(([label, value]) => {
            const dt = document.createElement('dt'), dd = document.createElement('dd');
            dt.textContent = label; dd.textContent = value;
            return [dt, dd];
        }));
        dialog.showModal();
    }
    el('ytReview').addEventListener('click', review);
    el('ytCancel').addEventListener('click', () => dialog.close());
    form.addEventListener('submit', event => {
        if (!dialog.open || event.submitter?.name !== 'confirmed') {
            event.preventDefault();
            review();
        }
    });
})();
</script>
@endpush
