{{-- Campaign wizard steps. Pass 'step' (1-4), 'campaign' (or null) and optionally 'locked' (no edit links once it is in Meta). --}}
@php
    $madsCampaignId = $campaign->public_id ?? null;
    $madsLocked = $locked ?? false;
    $madsSteps = [
        1 => ['Campaign', $madsCampaignId ? route('admin.meta-ads.create-edit-campaign', ['campaign' => $madsCampaignId]) : null],
        2 => ['Audience & budget', $madsCampaignId ? route('admin.meta-ads.wizard.ad-set', $madsCampaignId) : null],
        3 => ['Ad text', $madsCampaignId ? route('admin.meta-ads.wizard.creative', $madsCampaignId) : null],
        4 => ['Review', $madsCampaignId ? route('admin.meta-ads.wizard.review', $madsCampaignId) : null],
    ];
@endphp
<ol class="mkt-stepper" aria-label="Campaign steps">
    @foreach($madsSteps as $madsNumber => [$madsLabel, $madsUrl])
        @php($madsState = $madsNumber < $step ? 'done' : ($madsNumber === $step ? 'current' : 'todo'))
        <li @class(['mkt-step', 'is-done' => $madsState === 'done', 'is-current' => $madsState === 'current']) @if($madsState === 'current') aria-current="step" @endif>
            @if($madsState === 'done' && $madsUrl && ! $madsLocked)
                <a href="{{ $madsUrl }}"><span class="mkt-step-dot" aria-hidden="true"></span><span>{{ $madsLabel }}<span class="visually-hidden"> (done, select to edit)</span></span></a>
            @else
                <span class="mkt-step-dot" aria-hidden="true"></span><span>{{ $madsLabel }}<span class="visually-hidden">{{ ['done' => ' (done)', 'current' => ' (current step)', 'todo' => ' (not started)'][$madsState] }}</span></span>
            @endif
        </li>
    @endforeach
</ol>
