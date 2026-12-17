@extends('layouts.admin')
@section('content')
<x-page-header title="{{ $item['name'] }}" subtitle="See this AI face, its preview video and the monthly price before you add it" :breadcrumbs="['Dashboard'=>route('admin.dashboard.owner-dashboard'),'AI Faces'=>route('admin.ai-content.brand-ambassadors'),$item['name']=>'#']" />
<div class="row g-4">
<div class="col-lg-7">
    <div class="card border-0 shadow-sm overflow-hidden bg-dark position-relative"><img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="w-100" style="max-height:72vh;object-fit:contain;cursor:zoom-in" data-bs-toggle="modal" data-bs-target="#ambassadorZoom"><button class="btn btn-light position-absolute bottom-0 end-0 m-3" data-bs-toggle="modal" data-bs-target="#ambassadorZoom"><i class="bi bi-zoom-in"></i> Zoom</button></div>
    @if($item['video_url'])
    {{-- If the file is missing or the browser cannot play its format, show the photo with a short note instead of a broken player. --}}
    <div class="card border-0 shadow-sm mt-4 overflow-hidden" data-ambassador-video>
        <video class="w-100 bg-black" controls playsinline preload="metadata" @if($item['image_url']) poster="{{ $item['image_url'] }}" @endif><source src="{{ $item['video_url'] }}" type="{{ $item['video_mime_type'] ?: 'video/mp4' }}">Preview not available.</video>
        <div class="position-relative bg-dark d-none" data-video-fallback>
            @if($item['image_url'])<img src="{{ $item['image_url'] }}" alt="" class="w-100 opacity-50" style="max-height:360px;object-fit:cover">@endif
            <div class="position-absolute top-50 start-50 translate-middle text-white text-center"><i class="bi bi-camera-video-off fs-1 d-block"></i><strong>Preview not available</strong></div>
        </div>
    </div>
    <script>
    (()=>{const box=document.querySelector('[data-ambassador-video]'),video=box.querySelector('video'),source=video.querySelector('source');
    const fail=()=>{video.pause();video.classList.add('d-none');box.querySelector('[data-video-fallback]').classList.remove('d-none');};
    if(!video.canPlayType(source.type))fail();
    source.addEventListener('error',fail);video.addEventListener('error',fail);})();
    </script>
    @endif
</div>
<div class="col-lg-5"><div class="card border-0 shadow-sm p-4 p-xl-5 sticky-top" style="top:90px">
    <div><span class="badge {{ $item['owned'] ? 'bg-success' : ($item['is_exclusive'] ? 'bg-warning text-dark' : 'bg-primary') }}">{{ $item['owned'] ? 'YOURS' : ($item['is_exclusive'] ? 'ONLY FOR ONE BUSINESS' : 'MONTHLY') }}</span></div>
    <h2 class="mt-3 mb-1">{{ $item['name'] }}</h2><p class="text-primary fw-semibold">{{ $item['tagline'] }}</p><p class="text-muted" style="white-space:pre-line">{{ $item['description'] ?: 'A ready-made AI face for your brand\'s images and videos.' }}</p>
    <hr><div class="d-flex justify-content-between"><span class="text-muted">Industry</span><strong>{{ $item['industry'] ?: 'Multi-industry' }}</strong></div><div class="d-flex justify-content-between mt-2"><span class="text-muted">Billing</span><strong>Monthly</strong></div><div class="d-flex justify-content-between mt-2"><span class="text-muted">License</span><strong>{{ $item['is_exclusive'] ? 'Single business' : 'Business subscription' }}</strong></div>
    <div class="rounded-4 bg-primary bg-opacity-10 p-4 my-4"><small class="text-uppercase text-muted">Monthly price</small>@if($item['monthly_credits'] > 0)<div class="display-6 fw-bold text-primary">{{ number_format($item['monthly_credits']) }} <span class="fs-6">credits</span></div>@else<div class="h4 fw-bold text-primary mb-0 mt-1">Price coming soon</div><div class="small text-muted">This face cannot be added yet.</div>@endif</div>
    @if($item['owned'])<div class="alert alert-success mb-0"><i class="bi bi-check-circle-fill me-2"></i>Yours until {{ \Carbon\Carbon::parse($item['subscription_ends_at'])->format('d M Y') }}. You can use it in AI Images and AI Videos.</div>
    @elseif($item['available'] && $item['monthly_credits'] > 0)<form method="post" action="{{ route('admin.ai-content.brand-ambassadors.purchase', $item['id']) }}">@csrf<div class="mb-3"><label class="form-label">Type <strong>{{ $item['name'] }}</strong> to confirm</label><input name="confirm_name" class="form-control @error('confirm_name') is-invalid @enderror" autocomplete="off" required>@error('confirm_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div><label class="form-check mb-3"><input type="checkbox" name="confirm" value="1" class="form-check-input" required><span class="form-check-label">I agree to pay {{ number_format($item['monthly_credits']) }} credits every month for this face.</span></label><button class="btn btn-primary btn-lg w-100"><i class="bi bi-bag-check me-2"></i>Confirm purchase</button></form>@endif
</div></div></div>
<div class="modal fade" id="ambassadorZoom" tabindex="-1"><div class="modal-dialog modal-fullscreen"><div class="modal-content bg-black"><div class="modal-header border-0"><h5 class="text-white">{{ $item['name'] }}</h5><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body d-flex align-items-center justify-content-center overflow-auto"><img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }} enlarged" style="max-width:100%;max-height:90vh;object-fit:contain"></div></div></div></div>
@endsection