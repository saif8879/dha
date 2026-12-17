@extends('layouts.admin')

@section('content')
<x-page-header
    title="Test Your AI"
    subtitle="Type a customer message and see how your AI would reply, before your customers do"
    :breadcrumbs="['Dashboard' => route('admin.dashboard.owner-dashboard'), 'Test Your AI' => '#']"
/>

<div class="row g-4">
    <div class="col-lg-6">
        <form id="promptForm" class="card card-custom p-4" action="{{ route('admin.ai-content.prompt-studio.test') }}" novalidate>
            <h2 class="h5 fw-bold text-navy mb-3">Instructions</h2>
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary" for="persona">Start from</label>
                <select id="persona" class="form-select">
                    @foreach($personas as $name => $text)<option value="{{ $text }}">{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary" for="instructions">What the AI should do</label>
                <textarea id="instructions" class="form-control" rows="7" maxlength="4000" required>{{ reset($personas) }}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary" for="message">Customer message</label>
                <input id="message" class="form-control" maxlength="2000" value="Hi, what do you offer and what does it cost?" required>
            </div>
            <div id="promptError" class="alert alert-danger py-2 d-none" role="alert"></div>
            <button type="submit" class="btn btn-navy"><i class="bi bi-play-fill me-1" aria-hidden="true"></i> <span data-label>Run Test Prompt</span></button>
            <p class="form-text mb-0">Free. Uses the live knowledge of {{ $apiBusiness->name }}{{ $apiBranch ? ' — '.$apiBranch->name : '' }}. Nothing is sent to a customer and the instructions are not saved.</p>
        </form>
    </div>

    <div class="col-lg-6">
        <div class="card card-custom p-4 h-100 bg-light">
            <h2 class="h5 fw-bold text-navy mb-3">AI answer</h2>
            <div id="promptReply" class="p-3 bg-white border rounded" style="min-height:250px;white-space:pre-wrap" aria-live="polite"><span class="text-muted">Run a test to see the answer here.</span></div>
            <div id="promptSources" class="small text-muted mt-2"></div>
        </div>
    </div>
</div>
<script>
(() => {
    const form = document.getElementById('promptForm'), error = document.getElementById('promptError'), reply = document.getElementById('promptReply'), sources = document.getElementById('promptSources');
    const button = form.querySelector('button'), label = button.querySelector('[data-label]'), instructions = document.getElementById('instructions'), message = document.getElementById('message');
    document.getElementById('persona').addEventListener('change', event => { instructions.value = event.target.value; });
    const show = text => { error.textContent = text; error.classList.toggle('d-none', !text); };
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        show(''); button.disabled = true; label.textContent = 'Asking the AI…';
        try {
            const response = await fetch(form.action, {method: 'POST', headers: {'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json', 'Content-Type': 'application/json'}, body: JSON.stringify({instructions: instructions.value.trim(), message: message.value.trim()})});
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(Object.values(result.errors || {})[0]?.[0] || result.message || 'The test did not work. Please try again.');
            reply.textContent = result.reply;
            sources.textContent = result.sources.length ? 'Based on: ' + result.sources.join(' · ') : 'No matching approved knowledge was used.';
        } catch (problem) { show(problem.message); }
        button.disabled = false; label.textContent = 'Run Test Prompt';
    });
})();
</script>
@endsection
