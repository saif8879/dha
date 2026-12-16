@extends('layouts.admin')
@section('content')
<x-page-header title="YouTube Publishing" subtitle="Connect your channel and publish videos from Dhanode."
    :breadcrumbs="['Dashboard' => route('admin.dashboard.owner-dashboard'), 'YouTube' => '#']">
    <x-slot:actions>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.ai-content.generated-assets', ['tab' => 'video']) }}">
            <i class="bi bi-collection-play me-1"></i> Video Library
        </a>
    </x-slot:actions>
</x-page-header>

@if($notice)
    <div class="alert alert-warning" role="alert">{{ $notice }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
<div class="row g-4 align-items-start">
    <div class="col-lg-4">
        <section class="card card-custom p-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <i class="bi bi-youtube text-danger fs-2" aria-hidden="true"></i>
                <h2 class="h5 mb-0">YouTube channel</h2>
            </div>
            @if($connection)
                <div class="mb-2"><span class="badge bg-success">Connected</span></div>
                <h3 class="h5 text-break">{{ $connection->channel_title }}</h3>
                <a class="small text-break" href="https://www.youtube.com/channel/{{ rawurlencode($connection->channel_id) }}" target="_blank" rel="noopener noreferrer">View channel on YouTube <i class="bi bi-box-arrow-up-right"></i></a>
            @else
                <p>Choose the Google account that manages your YouTube channel.</p>
            @endif
            <hr>
            <p class="fw-semibold mb-2">How Dhanode uses your access</p>
            <ul class="small text-muted ps-3 mb-3">
                <li class="mb-2">Read your channel name and ID so you can check where your video will go.</li>
                <li>Upload the video you select only after you confirm the details.</li>
            </ul>
            @unless($configured)
                <div class="alert alert-warning mb-2">Your administrator needs to configure YouTube OAuth before you can connect or upload.</div>
            @endunless
            @if($connection)
                <form method="post" action="{{ route('admin.youtube.disconnect') }}" id="disconnectYouTube">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger" type="submit">Disconnect channel</button>
                </form>
            @elseif($configured)
                <form method="post" action="{{ route('admin.youtube.connect') }}">
                    @csrf
                    @if($selected && $videos->contains('id', $selected))
                        <input type="hidden" name="asset" value="{{ $selected }}">
                    @endif
                    <button class="btn btn-primary w-100" type="submit">Connect YouTube</button>
                </form>
            @endif
        </section>
    </div>
    <div class="col-lg-8">
        <section class="card card-custom p-4">
            <h2 class="h5 mb-3">Upload a video</h2>
            @if($videos->isEmpty())
                <div class="text-center border rounded-3 py-5 px-3">
                    <i class="bi bi-camera-video text-primary fs-2"></i>
                    <h3 class="h6 mt-3">No completed videos in this library</h3>
                    <p class="text-muted small">Completed videos for the selected business and branch will appear here.</p>
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.ai-content.video-generation') }}">Open AI Video Generator</a>
                </div>
            @elseif(!$connection || !$configured)
                <p class="text-muted mb-0">Connect your channel to choose a video and set its visibility.</p>
            @else
                <form id="youtubeUpload" action="{{ route('admin.youtube.store') }}" method="post">
                    @csrf
                    <input type="hidden" name="channel_id" value="{{ $connection->channel_id }}">
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $requestKey) }}">
                    <label for="ytAsset" class="form-label">Video from your library</label>
                    <select id="ytAsset" class="form-select mb-3" name="asset_id" required>
                        <option value="">Select a completed video</option>
                        @foreach($videos as $video)
                            <option value="{{ $video['id'] }}" data-url="{{ $video['url'] }}" @selected($selected === $video['id'])>{{ $video['label'] }}</option>
                        @endforeach
                    </select>
                    <video hidden controls playsinline preload="metadata" id="ytPreview" class="w-100 bg-dark rounded mb-3" style="max-height:260px"></video>
                    <label class="form-label" for="ytTitle">Title</label>
                    <input class="form-control mb-3" id="ytTitle" name="title" value="{{ old('title') }}" maxlength="100" required>
                    <label class="form-label" for="ytDescription">Description (optional)</label>
                    <textarea class="form-control mb-3" id="ytDescription" name="description" rows="3" maxlength="5000">{{ old('description') }}</textarea>
                    <div class="row g-3 mb-3">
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
                        <div id="ytSchedule" hidden>
                            <label class="form-label" for="ytAt">Public release time in India (IST)</label>
                            <input class="form-control" name="publish_at" id="ytAt" type="datetime-local" value="{{ old('publish_at') }}">
                            <p class="small text-muted mt-1 mb-0">Choose a time more than 10 minutes ahead. YouTube receives the video privately first.</p>
                        </div>
                    </div>
                    <p class="small text-muted">Dhanode sends the original video and discloses AI-generated content. YouTube may keep uploads private while verification is pending.</p>
                    <button type="button" id="ytReview" class="btn btn-primary">Review upload</button>
                    <dialog class="border rounded-4 p-4 shadow" id="ytConfirm" aria-labelledby="ytHeading">
                        <h3 class="h5" id="ytHeading">Confirm YouTube upload</h3>
                        <p class="mb-2">Channel <strong class="text-break">{{ $connection->channel_title }}</strong></p>
                        <p class="text-break" id="ytSummary" style="white-space:pre-line"></p>
                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <button type="button" id="ytCancel" class="btn btn-light">Go back</button>
                            <button type="submit" name="confirmed" value="1" class="btn btn-primary">Confirm upload</button>
                        </div>
                    </dialog>
                </form>
            @endif
        </section>
    </div>
</div>
<section class="card card-custom mt-4 p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Your uploads and schedules</h2>
        <a href="{{ route('admin.youtube.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i> Refresh status</a>
    </div>
    @if($posts->isEmpty())
        <p class="text-muted small mb-0">No uploads yet.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Video</th><th>Requested visibility</th><th>Status</th><th>Video link</th></tr></thead>
                <tbody>
                @foreach($posts as $post)
                    <tr>
                        <td class="text-break">{{ $post->title }}</td>
                        <td>{{ $post->publish_at ? 'Public on '.$post->publish_at->timezone('Asia/Kolkata')->format('d M Y, H:i').' IST' : ucfirst($post->privacy_status) }}</td>
                        <td>{{ \Illuminate\Support\Str::headline($post->status) }}
                            @if($post->error_message)<div class="small text-danger">{{ $post->error_message }}</div>@endif
                            @if($post->status === 'queued' && $post->created_at?->lt(now()->subMinutes(\App\Console\Commands\YouTubeRecoverUploads::QUEUED_MINUTES)))
                                <div class="small text-muted">Still waiting for the server's upload worker. Dhanode sends it again automatically every few minutes; if it keeps waiting, contact support.</div>
                            @endif
                            @if($post->status === 'failed' && ! $post->youtube_video_id)
                                <form method="POST" action="{{ route('admin.youtube.retry', $post->public_id) }}" class="mt-1">@csrf<button class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Retry upload</button></form>
                            @endif
                        </td>
                        <td>@if($post->youtube_video_id)
                            <a href="https://www.youtube.com/watch?v={{ rawurlencode($post->youtube_video_id) }}" target="_blank" rel="noopener noreferrer">View on YouTube</a>
                        @else — @endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
(() => {
    const el = id => document.getElementById(id);
    el('disconnectYouTube')?.addEventListener('submit', event => {
        if (!confirm('Disconnect this channel and cancel queued uploads? Existing YouTube videos and accepted schedules will remain on YouTube.')) event.preventDefault();
    });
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
        el('ytSummary').textContent = [asset.selectedOptions[0].text, el('ytTitle').value,
            el('ytKids').selectedOptions[0].text, privacy.selectedOptions[0].text,
            at.disabled ? '' : at.value.replace('T', ' ') + ' IST'].join('\n');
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
