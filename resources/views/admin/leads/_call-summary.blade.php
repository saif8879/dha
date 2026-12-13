<details class="card card-custom p-4 mb-4" @if($errors->hasAny(['requirement', 'details', 'next_action', 'transcript', 'scheduled_at'])) open @endif>
    <summary class="fw-bold text-navy">Add a call summary</summary>
    <div class="mt-3" id="callSummary" data-draft-url="{{ route('admin.leads.call-summary.draft', $lead->id) }}">
        <label class="form-label" for="callTranscript">Call notes or transcript</label>
        <textarea id="callTranscript" class="form-control" rows="4" maxlength="20000" placeholder="Paste the transcript or write what was said"></textarea>
        <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="callDraft"><i class="bi bi-stars"></i> Fill the summary with AI</button>
        <div class="small text-danger mt-2" id="callDraftError" role="alert"></div>
        <form method="POST" action="{{ route('admin.leads.call-summary.store', $lead->id) }}" class="row g-3 mt-1">
            @csrf
            <div class="col-12"><label class="form-label" for="callRequirement">Requirement</label><input id="callRequirement" name="requirement" maxlength="1000" class="form-control" value="{{ old('requirement') }}" placeholder="What the customer wants"></div>
            <div class="col-12"><label class="form-label" for="callDetails">Details</label><textarea id="callDetails" name="details" maxlength="4000" rows="3" class="form-control" placeholder="Quantity, budget, location, timing">{{ old('details') }}</textarea></div>
            <div class="col-md-7"><label class="form-label" for="callNext">Next action</label><input id="callNext" name="next_action" maxlength="1000" class="form-control" value="{{ old('next_action') }}" placeholder="What your team does next"></div>
            @unless($terminal)<div class="col-md-5"><label class="form-label" for="callWhen">Schedule a follow-up call (optional)</label><input id="callWhen" type="datetime-local" name="scheduled_at" class="form-control" value="{{ old('scheduled_at') }}"></div>@endunless
            <div class="col-12"><button class="btn btn-navy">Save to this lead</button></div>
        </form>
    </div>
</details>
<script>
document.getElementById('callDraft').addEventListener('click', async function () {
    const box = document.getElementById('callSummary'), error = document.getElementById('callDraftError');
    error.textContent = '';
    this.disabled = true;
    try {
        const response = await fetch(box.dataset.draftUrl, {method: 'POST', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json', 'Content-Type': 'application/json'}, body: JSON.stringify({transcript: document.getElementById('callTranscript').value})});
        const data = await response.json();
        if (!response.ok) throw new Error(Object.values(data.errors || {})[0]?.[0] || data.message || 'The summary could not be made. Please fill it in yourself.');
        document.getElementById('callRequirement').value = data.requirement;
        document.getElementById('callDetails').value = data.details;
        document.getElementById('callNext').value = data.next_action;
    } catch (problem) { error.textContent = problem.message; }
    this.disabled = false;
});
</script>
