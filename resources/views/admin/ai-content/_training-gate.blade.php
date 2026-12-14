{{-- Same progress and scope as the AI Training page. Needs $trainingGate, $apiBusiness and $apiBranch. --}}
@unless($trainingGate['eligible'])
<div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
    <span>AI Training for <b>{{ $apiBusiness->name }}{{ $apiBranch ? ' — '.$apiBranch->name : ' — whole business' }}</b> is {{ $trainingGate['completion_percentage'] + 0 }}% complete. Images and videos need at least {{ $trainingGate['required_percentage'] + 0 }}%.</span>
    <a class="btn btn-sm btn-warning" href="{{ route('admin.ai-training.training-session', ['branch_id' => $apiBranch?->public_id ?? 'business']) }}">Open AI Training</a>
</div>
@endunless
