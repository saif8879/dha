@extends('layouts.admin')
@section('content')
<x-page-header title="FAQs" subtitle="Questions customers ask, with your approved answers. Your AI uses these answers when it replies." :breadcrumbs="['Teach AI'=>route('admin.ai-training.training-session'),'FAQs'=>'#']" />
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">Please correct the marked fields.</div>@endif

<div class="card card-custom p-3 mb-3">
    <h2 class="h6 fw-bold text-navy mb-3">Add a question</h2>
    <form id="qaForm" method="POST" action="{{ route('admin.ai-training.business-qa.store') }}" novalidate>@csrf
        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label small fw-semibold" for="qa-branch">For</label>
                <select id="qa-branch" class="form-select" name="branch_id"><option value="business">Whole business</option>@foreach($branches as $b)<option value="{{ $b->public_id }}" @selected(old('branch_id') === $b->public_id)>{{ $b->name }}</option>@endforeach</select>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold" for="q">Customer question <span class="text-danger">*</span></label>
                <input id="q" class="form-control @error('question') is-invalid @enderror" name="question" value="{{ old('question') }}" placeholder="For example: Do you deliver on Sundays?" @error('question') aria-describedby="question-error" @enderror>
                @error('question')<div id="question-error" class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold" for="a">Your answer <span class="text-danger">*</span></label>
                <textarea id="a" class="form-control @error('answer') is-invalid @enderror" name="answer" rows="3" placeholder="The answer your AI should give" @error('answer') aria-describedby="answer-error" @enderror>{{ old('answer') }}</textarea>
                @error('answer')<div id="answer-error" class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6"><button id="suggest" type="button" class="btn btn-outline-primary w-100"><i class="bi bi-stars"></i> Suggest an answer with AI</button></div>
            <div class="col-md-6"><button class="btn btn-primary w-100">Save FAQ</button></div>
        </div>
    </form>
</div>

@if($hasAny)
<form class="card card-custom p-3 mb-3" method="GET" role="search"><div class="row g-2"><div class="col-md-8"><input class="form-control" name="search" value="{{ $search }}" placeholder="Search questions or answers" aria-label="Search FAQs"></div><div class="col-md-4 d-flex gap-2"><button class="btn btn-primary flex-grow-1">Search</button>@if($search !== '')<a class="btn btn-outline-secondary" href="{{ route('admin.ai-training.business-qa') }}">Clear</a>@endif</div></div></form>
@endif

@forelse($rows as $row)<div class="card card-custom p-3 mb-2"><form method="POST" action="{{ route('admin.ai-training.business-qa.update',$row->public_id) }}" novalidate>@csrf @method('PUT')<div class="d-flex justify-content-between"><span class="badge bg-light text-dark">{{ $row->branch_name ?: 'Whole business' }}</span><button form="delete-{{ $row->public_id }}" class="btn btn-sm btn-outline-danger" title="Remove" aria-label="Remove this FAQ"><i class="bi bi-trash"></i></button></div><input class="form-control fw-semibold border-0 px-0" name="question" value="{{ $row->question }}" aria-label="Question"><textarea class="form-control" name="answer" rows="3" aria-label="Answer">{{ $row->current_answer }}</textarea><button class="btn btn-sm btn-outline-primary mt-2">Update</button></form><form id="delete-{{ $row->public_id }}" method="POST" action="{{ route('admin.ai-training.business-qa.delete',$row->public_id) }}" onsubmit="return confirm('Remove this FAQ?')">@csrf @method('DELETE')</form></div>
@empty
    @if($hasAny)
        <x-empty-state icon="bi-search" title="Nothing found" :description="'No question or answer matches “'.$search.'”. Try a shorter word.'" />
    @else
        <x-empty-state icon="bi-chat-square-text" title="No questions yet" description="Add your first question above. Start with what customers ask most: prices, timings, delivery or location." />
    @endif
@endforelse
<div class="mt-3">{{ $rows->links() }}</div>
<script>document.getElementById('suggest').onclick=async()=>{const q=document.getElementById('q').value;if(!q){document.getElementById('q').focus();return;}const fd=new FormData(document.getElementById('qaForm'));const r=await fetch(@json(route('admin.ai-training.business-qa.suggest')),{method:'POST',headers:{'X-CSRF-TOKEN':@json(csrf_token()),Accept:'application/json'},body:fd}),j=await r.json();if(r.ok)document.getElementById('a').value=j.suggested_answer};</script>
@endsection
