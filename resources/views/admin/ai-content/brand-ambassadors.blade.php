@extends('layouts.admin')
@section('content')
<x-page-header title="AI Faces" subtitle="Pick a ready-made AI face to use in your images and videos, paid monthly in credits" :breadcrumbs="['Dashboard'=>route('admin.dashboard.owner-dashboard'),'AI Faces'=>'#']" />
@if(session('success'))<div class="alert alert-success shadow-sm">{{ session('success') }}</div>@endif
<div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-4">
    <div class="btn-group shadow-sm" role="group">
        <a href="{{ route('admin.ai-content.brand-ambassadors') }}" class="btn {{ $tab === 'available' ? 'btn-primary' : 'btn-light' }}">All faces <span class="badge bg-white text-primary ms-1">{{ count($inventory['available']) }}</span></a>
        <a href="{{ route('admin.ai-content.brand-ambassadors', ['tab'=>'owned']) }}" class="btn {{ $tab === 'owned' ? 'btn-primary' : 'btn-light' }}">My faces <span class="badge bg-white text-primary ms-1">{{ count($inventory['owned']) }}</span></a>
    </div>
    <div class="input-group shadow-sm" style="max-width:380px"><span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span><input id="ambassadorSearch" class="form-control border-start-0" placeholder="Search by name or industry" aria-label="Search AI faces"></div>
</div>
@php($rows = $inventory[$tab])
@php($perPage = 24)
<div class="row g-4" id="ambassadorGrid">
@forelse($rows as $item)
{{-- One short line that is different per face: its own description first; a tagline only when it says more than the industry. --}}
@php($blurb = filled($item['description']) ? Str::limit(preg_replace('/\s+/', ' ', trim($item['description'])), 110) : (filled($item['tagline']) && ! in_array(Str::lower(trim($item['tagline'])), ['digital brand ambassador', 'digital ambassador', Str::lower((string) $item['industry'])], true) ? $item['tagline'] : null))
<div class="col-sm-6 col-xl-4 ambassador-item {{ $loop->index >= $perPage ? 'd-none' : '' }}" data-page-hidden="{{ $loop->index >= $perPage ? 1 : 0 }}" data-search="{{ Str::lower($item['name'].' '.$item['industry'].' '.$item['tagline'].' '.$item['description']) }}">
    <a href="{{ route('admin.ai-content.brand-ambassadors.show', $item['id']) }}" class="card border-0 shadow-sm h-100 overflow-hidden text-decoration-none ambassador-market-card">
        <div class="position-relative bg-dark overflow-hidden" style="min-height:430px">
            <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="w-100 h-100 position-absolute object-fit-cover" loading="lazy">
            <div class="position-absolute top-0 start-0 end-0 p-3 d-flex justify-content-between">
                <span class="badge {{ $item['owned'] ? 'bg-success' : ($item['is_exclusive'] ? 'bg-warning text-dark' : 'bg-primary') }}">{{ $item['owned'] ? 'OWNED' : ($item['is_exclusive'] ? 'EXCLUSIVE' : 'AVAILABLE') }}</span>
                @if($item['video_url'])<span class="badge bg-dark bg-opacity-75"><i class="bi bi-play-circle me-1"></i>Video</span>@endif
            </div>
            <div class="position-absolute bottom-0 start-0 end-0 p-4 text-white" style="background:linear-gradient(transparent,rgba(4,18,45,.95))">
                <div class="small text-uppercase opacity-75">{{ $item['industry'] ?: 'AI face' }}</div><h3 class="mb-1">{{ $item['name'] }}</h3>@if($blurb)<p class="mb-3 opacity-75 small">{{ $blurb }}</p>@else<div class="mb-3"></div>@endif
                <div class="d-flex justify-content-between align-items-center"><strong>@if($item['monthly_credits'] > 0){{ number_format($item['monthly_credits']) }} credits/month @else Price coming soon @endif</strong><span class="btn btn-light btn-sm">View profile</span></div>
            </div>
        </div>
    </a>
</div>
@empty
<div class="col-12"><div class="card border-0 shadow-sm p-5 text-center"><i class="bi bi-person-bounding-box fs-1 text-primary"></i><h4 class="mt-3">{{ $tab === 'owned' ? 'You have no AI faces yet' : 'No AI faces available right now' }}</h4><p class="text-muted mb-0">{{ $tab === 'owned' ? 'Open All faces, pick one you like and add it to your business.' : 'New faces will appear here when they are added.' }}</p></div></div>
@endforelse
</div>
<div id="ambassadorNoMatch" class="card border-0 shadow-sm p-4 text-center text-muted d-none">No AI face matches your search.</div>
@if(count($rows) > $perPage)
<div class="text-center mt-4" id="ambassadorMore"><button type="button" class="btn btn-outline-primary" data-per-page="{{ $perPage }}">Load more faces</button><div class="small text-muted mt-2" data-ambassador-count></div></div>
@endif
<style>.ambassador-market-card{transition:transform .2s ease,box-shadow .2s ease}.ambassador-market-card:hover{transform:translateY(-6px);box-shadow:0 1rem 2.5rem rgba(13,57,120,.18)!important}.object-fit-cover{object-fit:cover}</style>
<script>
(()=>{
    // Shows 24 faces at a time; search looks through all of them.
    const items=[...document.querySelectorAll('.ambassador-item')],more=document.getElementById('ambassadorMore'),noMatch=document.getElementById('ambassadorNoMatch'),search=document.getElementById('ambassadorSearch');
    const button=more?.querySelector('button'),count=more?.querySelector('[data-ambassador-count]'),perPage=Number(button?.dataset.perPage||24);
    let shown=perPage;
    function render(){
        const q=search.value.trim().toLowerCase();
        let visible=0;
        items.forEach((el,i)=>{const show=q?el.dataset.search.includes(q):i<shown;el.classList.toggle('d-none',!show);if(show)visible++;});
        noMatch.classList.toggle('d-none',!(q&&items.length&&!visible));
        if(more){more.classList.toggle('d-none',!!q||shown>=items.length);if(count)count.textContent=`Showing ${Math.min(shown,items.length)} of ${items.length}`;}
    }
    button?.addEventListener('click',()=>{shown+=perPage;render();});
    search.addEventListener('input',render);
    render();
})();
</script>
@endsection