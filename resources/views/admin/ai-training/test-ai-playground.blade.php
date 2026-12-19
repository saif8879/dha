@extends('layouts.admin')

@section('content')
<x-page-header
    title="Test, Approve and Activate"
    subtitle="Try your AI with customer questions before it talks to customers"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Teach AI' => '/admin/ai-training/training-session', 'Test and approve' => '#']"
/>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form method="GET" class="mb-3"><label class="form-label fw-semibold" for="scope">Training for</label>
    <select id="scope" name="branch_id" class="form-select" style="max-width:420px" onchange="this.form.submit()"><option value="business">{{ $business->name }} (whole business)</option>@foreach($branches as $b)<option value="{{ $b->public_id }}" @selected($branch?->public_id === $b->public_id)>{{ $business->name }}, {{ $b->name }}</option>@endforeach</select>
</form>
@include('admin.ai-training.partials.training-steps')

@if($stage === 'train')
    <div class="card card-custom p-5 text-center"><p class="mb-3">Answer the 8 mandatory training questions first. Then you can test the AI here.</p><div><a class="btn btn-primary" href="{{ route('admin.ai-training.training-session', ['branch_id' => $branch?->public_id ?: 'business']) }}">Continue training</a></div></div>
@else
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-custom">
            <div class="p-3 border-bottom"><b>Ask like a customer</b><div class="small text-muted">Free. Nothing is sent to a customer.</div></div>
            <div id="testChat" class="p-3 bg-light d-flex flex-column gap-3" style="height:420px;overflow:auto" aria-live="polite"></div>
            <div class="p-3 border-top">
                <div id="testError" class="alert alert-warning d-none" role="alert"></div>
                <form id="testForm" class="input-group"><input id="testMessage" class="form-control" maxlength="2000" autocomplete="off" placeholder="For example: What are your prices?" aria-label="Customer question"><button class="btn btn-primary" type="submit">Ask</button></form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card card-custom p-4 mb-3">
            <b>Reviewer check</b>
            <p id="stageText" class="small text-muted my-2">
                @switch($stage)
                    @case('test') Ask at least one test question. Then a reviewer can approve. @break
                    @case('approve') Tested {{ $session->last_tested_at->diffForHumans() }}{{ $session->testedBy ? ' by '.$session->testedBy->name : '' }}. Waiting for approval. @break
                    @case('activate') Approved {{ $session->approved_at->diffForHumans() }}{{ $session->approvedBy ? ' by '.$session->approvedBy->name : '' }}. Activate it to use it with customers. @break
                    @default Approved and active{{ $session->approvedBy ? ', reviewed by '.$session->approvedBy->name : '' }}. Your AI uses these answers with customers.
                @endswitch
            </p>
            @if($session->status === 'published' && $stage !== 'active')<p class="small text-muted">Customers still get the earlier approved answers until you activate this change.</p>@endif
            @if(in_array($stage, ['test', 'approve'], true))
                @if($canReview)<form method="POST" action="{{ route('admin.ai-training.approve', $session->public_id) }}">@csrf<button id="approveButton" class="btn btn-success w-100" @disabled($stage === 'test')>Approve training</button></form>
                @else<p class="small mb-0">The owner, an admin or a reviewer must approve this training.</p>@endif
            @elseif($stage === 'activate')
                <form method="POST" action="{{ route('admin.ai-training.publish', $session->public_id) }}">@csrf<button class="btn btn-success w-100">Activate for customers</button></form>
            @endif
        </div>
        <div class="card card-custom p-4">
            <div class="d-flex justify-content-between mb-2"><b>Answers to review</b><a class="small" href="{{ route('admin.ai-training.training-answers', ['branch_id' => $branch?->public_id ?: 'business']) }}">Edit answers</a></div>
            <div style="max-height:360px;overflow:auto">@foreach($answers as $row)<div class="border-bottom py-2"><div class="small fw-semibold">{{ $row->question?->question }}</div><div class="small" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $row->answer_text }}</div></div>@endforeach</div>
        </div>
    </div>
</div>
<script>
(() => {
    const form = document.getElementById('testForm'), input = document.getElementById('testMessage'), chat = document.getElementById('testChat'), error = document.getElementById('testError');
    let busy = false;
    const bubble = (text, own, sources = []) => {
        const box = document.createElement('div');
        box.className = 'rounded-3 p-3 shadow-sm ' + (own ? 'align-self-end bg-primary-subtle' : 'align-self-start bg-white');
        box.style.cssText = 'max-width:85%;white-space:pre-wrap;overflow-wrap:anywhere';
        const body = document.createElement('div');
        body.textContent = text;
        box.append(body);
        if (!own) {
            const note = document.createElement('small');
            note.className = 'text-muted d-block mt-2';
            note.textContent = sources.length ? 'Used: ' + sources.join('; ') : 'No trained answer matches this question. Add it in training if customers ask it.';
            box.append(note);
        }
        const copy = document.createElement('button');
        copy.type = 'button'; copy.className = 'btn btn-link btn-sm p-0 mt-2 text-decoration-none d-block ms-auto'; copy.innerHTML = '<i class="bi bi-clipboard"></i> Copy';
        copy.onclick = async () => { try { await navigator.clipboard.writeText(text); } catch { const t = document.createElement('textarea'); t.value = text; t.style.cssText = 'position:fixed;opacity:0'; document.body.append(t); t.select(); document.execCommand('copy'); t.remove(); } copy.innerHTML = '<i class="bi bi-check2"></i> Copied'; setTimeout(() => copy.innerHTML = '<i class="bi bi-clipboard"></i> Copy', 1500); };
        box.append(copy);
        chat.append(box);
        chat.scrollTop = chat.scrollHeight;
        return box;
    };
    const show = message => { error.textContent = message; error.classList.toggle('d-none', !message); };
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const message = input.value.trim();
        if (busy) return;
        if (!message) { show('Please type a customer question to test.'); input.focus(); return; }
        show(''); busy = true; form.querySelector('button').disabled = true; bubble(message, true);
        try {
            const response = await fetch(@json(route('admin.ai-training.test', $session->public_id)), {method: 'POST', headers: {'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json', 'Content-Type': 'application/json'}, body: JSON.stringify({message})});
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {})[0]?.[0] || result.message || 'The test did not work. Please try again.');
            bubble(result.reply, false, result.sources);
            input.value = '';
            const approve = document.getElementById('approveButton');
            if (approve?.disabled) { approve.disabled = false; document.getElementById('stageText').textContent = 'Tested just now. Check the answers, then approve the training.'; }
        } catch (problem) { show(problem.message); }
        busy = false; form.querySelector('button').disabled = false; input.focus();
    });
})();
</script>
@endif
@endsection
