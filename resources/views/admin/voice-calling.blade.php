@extends('layouts.admin')
@section('content')
{{-- Same check as the menu's "Soon" badge: until the calling service is set up, only a short "coming soon" page shows. --}}
@php
    $voiceReady = app(\App\Services\Platform\FeatureReadiness::class)->voice();
@endphp
@unless($voiceReady)
<x-page-header title="AI Calling" subtitle="Call your customers with an AI voice message and see who answered" />
<div class="card border-0 shadow-sm rounded-4" data-voice-coming-soon>
    <div class="card-body text-center py-5 px-4">
        <div class="mx-auto mb-3 rounded-4 d-grid" style="width:72px;height:72px;place-items:center;background:#eef2ff;color:#4f46e5;font-size:2rem"><i class="bi bi-telephone-outbound"></i></div>
        <span class="badge rounded-pill text-bg-primary mb-2">Coming soon</span>
        <h2 class="h4 fw-bold text-navy">AI Calling is coming soon</h2>
        <p class="text-muted mx-auto mb-0" style="max-width:560px">Soon you will be able to call many customers at once with an AI voice message, and see who answered and which key they pressed. We'll let you know when it is ready.</p>
    </div>
</div>
@else
<div class="mkt-page vc-page">
<x-page-header title="AI Calling" subtitle="Write a script with AI, give it a voice, call your customers and see who answered · Asia/Kolkata">
    <x-slot:actions>
        <button type="button" class="btn btn-outline-secondary" id="voiceRefresh"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh</button>
        <button type="button" class="btn btn-outline-primary" data-voice-action="goto" data-id="studio" disabled><i class="bi bi-stars" aria-hidden="true"></i> AI script &amp; voice</button>
        <button type="button" class="btn btn-primary" data-voice-action="create" disabled><i class="bi bi-plus-lg" aria-hidden="true"></i> New campaign</button>
    </x-slot:actions>
</x-page-header>

<div id="voiceWorkspace" data-business="{{ $webActiveBusiness->public_id }}" data-branch="{{ $webActiveBranch?->public_id }}">
    <div id="voiceNotice" role="status" aria-live="polite"></div>

    @php
        $vcTabs = [
            ['overview' => ['Overview', 'speedometer2']],
            ['studio' => ['AI Script & Voice', 'stars'], 'campaigns' => ['Campaigns', 'megaphone']],
            ['live' => ['Live Monitor', 'broadcast'], 'history' => ['Call History', 'clock-history']],
            ['dnc' => ['Do Not Call', 'telephone-x']],
        ];
    @endphp
    <ul class="nav mkt-subnav vc-tabs" role="tablist" aria-label="AI Calling sections">
        @foreach($vcTabs as $group)
            @unless($loop->first)<li class="mkt-subnav-sep" role="presentation" aria-hidden="true"></li>@endunless
            @foreach($group as $key => [$label, $icon])
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $key === 'overview' ? 'active' : '' }}" id="voice-tab-{{ $key }}" data-bs-toggle="tab" data-bs-target="#voice-{{ $key }}" data-voice-tab="{{ $key }}"
                            type="button" role="tab" aria-controls="voice-{{ $key }}" aria-selected="{{ $key === 'overview' ? 'true' : 'false' }}">
                        <i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $label }} <span class="badge rounded-pill ms-1 d-none" data-voice-count="{{ $key }}"></span>
                    </button>
                </li>
            @endforeach
        @endforeach
    </ul>

    <div class="tab-content">
        {{-- Overview --}}
        <section id="voice-overview" class="tab-pane fade show active" role="tabpanel" aria-labelledby="voice-tab-overview" tabindex="0">
            <div id="voiceSetup" class="vc-stack"></div>
            <h2 class="visually-hidden">Summary</h2>
            <div id="voiceStats" class="mkt-kpis mb-3" aria-busy="true">
                @for($i = 0; $i < 8; $i++)<div class="mkt-kpi" aria-hidden="true"><span class="mkt-skel w-50"></span><span class="mkt-skel w-25 vc-skel-lg"></span></div>@endfor
                <span class="visually-hidden">Loading AI Calling summary…</span>
            </div>
            <div class="row g-3">
                <div class="col-lg-7">
                    <section class="mkt-panel h-100" aria-labelledby="voiceDailyTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceDailyTitle">Calls in the last 14 days</h2><p>Calls made each day and how many were answered.</p></div></div>
                        <div class="mkt-panel-body" id="voiceDaily"><span class="mkt-skel is-block"></span></div>
                    </section>
                </div>
                <div class="col-lg-5">
                    <section class="mkt-panel h-100" aria-labelledby="voiceOutcomesTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceOutcomesTitle">What people did</h2><p>Outcomes of every reported call.</p></div></div>
                        <div class="mkt-panel-body" id="voiceOutcomes"><span class="mkt-skel w-75"></span><span class="mkt-skel w-50"></span><span class="mkt-skel w-75"></span></div>
                    </section>
                </div>
                <div class="col-lg-7">
                    <section class="mkt-panel" aria-labelledby="voiceRecentTitle">
                        <div class="mkt-panel-head">
                            <div><h2 id="voiceRecentTitle">Recent campaigns</h2><p>The latest campaigns and how they are doing.</p></div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-voice-action="goto" data-id="campaigns">All campaigns</button>
                        </div>
                        <div id="voiceRecentCampaigns"><div class="mkt-panel-body" aria-hidden="true"><span class="mkt-skel w-75"></span><span class="mkt-skel w-50"></span></div></div>
                    </section>
                </div>
                <div class="col-lg-5">
                    <section class="mkt-panel" aria-labelledby="voiceHowTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceHowTitle">How AI Calling works</h2><p>Four steps from idea to answered calls.</p></div></div>
                        <div class="mkt-panel-body">
                            <ol class="vc-steps">
                                <li><strong>Write the script.</strong> Tell the AI what to say; edit the words it suggests.</li>
                                <li><strong>Give it a voice.</strong> An AI voice records the script, or upload your own recording. A teammate approves it.</li>
                                <li><strong>Create the campaign.</strong> Pick the recording, what each key means, the dates and automatic retries.</li>
                                <li><strong>Call and follow up.</strong> Choose customers or leads, send now or later, and watch answers arrive live.</li>
                            </ol>
                            <div class="mkt-quick mt-3">
                                <a href="#voice-studio" data-voice-action="goto" data-id="studio"><i class="bi bi-stars" aria-hidden="true"></i><span>AI script &amp; voice<small>Write and record a message</small></span></a>
                                <a href="#voice-history" data-voice-action="goto" data-id="history"><i class="bi bi-clock-history" aria-hidden="true"></i><span>Call history<small>Every call, outcome and key pressed</small></span></a>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </section>

        {{-- AI Script & Voice --}}
        <section id="voice-studio" class="tab-pane fade" role="tabpanel" aria-labelledby="voice-tab-studio" tabindex="0">
            <div id="voiceStudioNotice"></div>
            <div class="mkt-composer">
                <div class="mkt-gap">
                    <section class="mkt-panel" aria-labelledby="voiceScriptTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceScriptTitle"><i class="bi bi-stars text-primary" aria-hidden="true"></i> 1 · Write the script</h2><p>Describe the call; the AI writes a short message that fits the call time. Edit it freely.</p></div></div>
                        <form id="voiceScriptForm" class="mkt-panel-body" novalidate>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="vsGoal">What is this call for?</label><select class="form-select" id="vsGoal" name="goal"></select></div>
                                <div class="col-md-3"><label class="form-label" for="vsLanguage">Language</label><select class="form-select" id="vsLanguage" name="language"></select></div>
                                <div class="col-md-3"><label class="form-label" for="vsTone">Tone</label><select class="form-select" id="vsTone" name="tone"></select></div>
                                <div class="col-12"><label class="form-label" for="vsDetails">Details for the AI</label><textarea class="form-control" id="vsDetails" name="details" rows="3" maxlength="1500" placeholder="For example: Diwali offer, 20% off on all sarees till 31 October at our Andheri store. Mention free alteration."></textarea><div class="form-text">Only facts you write here go into the script. The AI never invents prices or dates.</div></div>
                                <div class="col-12">
                                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="vsKeypress" name="keypress" checked><label class="form-check-label" for="vsKeypress">Ask the listener to press a key (so you know who is interested)</label></div>
                                    <div id="voiceKeyActions" class="vc-keys mt-2"></div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                                <button type="submit" class="btn btn-primary" id="voiceDraftBtn"><i class="bi bi-stars" aria-hidden="true"></i> Write with AI</button>
                                <span class="small mkt-muted" id="voiceDraftHint"></span>
                            </div>
                        </form>
                    </section>
                    <section class="mkt-panel" aria-labelledby="voiceRecordTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceRecordTitle"><i class="bi bi-mic text-primary" aria-hidden="true"></i> 2 · Give it a voice</h2><p>The AI voice records your script. The recording goes for a quick review by your team before it can be used.</p></div></div>
                        <form id="voiceRecordForm" class="mkt-panel-body" novalidate>
                            <div class="row g-3">
                                <div class="col-12"><label class="form-label d-flex justify-content-between" for="voiceScriptText"><span>Main message (what every listener hears)</span><span class="small mkt-muted" id="voiceScriptMeta"></span></label><textarea class="form-control" id="voiceScriptText" name="script" rows="5" maxlength="1200" placeholder="Type the message here, or write it with AI above."></textarea></div>
                                <div class="col-12" id="voiceFollowUpWrap"><label class="form-label" for="voiceFollowUpText">Follow-up message after a keypress (optional)</label><textarea class="form-control" id="voiceFollowUpText" name="follow_up" rows="2" maxlength="400" placeholder="Thank you. Our team will call you back shortly."></textarea><div class="form-text">Recorded as a second template. Pick it as the follow-up recording when you create the campaign.</div></div>
                                <div class="col-md-5"><label class="form-label" for="voiceTemplateName">Recording name</label><input class="form-control" id="voiceTemplateName" name="name" maxlength="120" placeholder="Diwali offer · Hindi"></div>
                                <div class="col-md-4"><label class="form-label" for="voiceVoice">AI voice</label><select class="form-select" id="voiceVoice" name="voice"></select></div>
                                <div class="col-md-3 d-flex align-items-end"><button type="submit" class="btn btn-primary w-100" id="voiceRecordBtn"><i class="bi bi-soundwave" aria-hidden="true"></i> Record with AI</button></div>
                            </div>
                            <p class="small mkt-muted mt-2 mb-0" id="voiceRecordHint"></p>
                        </form>
                        <details class="mkt-panel-foot vc-upload">
                            <summary class="fw-semibold"><i class="bi bi-upload" aria-hidden="true"></i> Or upload your own recording</summary>
                            <form id="voiceUploadForm" class="row g-2 mt-1 w-100" enctype="multipart/form-data" novalidate>
                                <div class="col-md-4"><label class="form-label" for="vuName">Recording name</label><input class="form-control" id="vuName" name="name" maxlength="120" required></div>
                                <div class="col-md-4"><label class="form-label" for="vuAudio">MP3 or WAV, up to <span data-voice-max-seconds>30</span> seconds</label><input class="form-control" type="file" id="vuAudio" name="audio" accept=".mp3,.wav,audio/mpeg,audio/wav" required></div>
                                <div class="col-md-4"><label class="form-label" for="vuScript">Transcript (optional)</label><input class="form-control" id="vuScript" name="script" maxlength="4000"></div>
                                <div class="col-12"><button type="submit" class="btn btn-outline-primary">Upload for review</button></div>
                            </form>
                        </details>
                    </section>
                </div>
                <aside class="mkt-composer-side">
                    <section class="mkt-panel" aria-labelledby="voiceLibraryTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceLibraryTitle">Recordings</h2><p>Approved recordings can be used in campaigns.</p></div></div>
                        <div id="voiceTemplateRows"><div class="mkt-panel-body" aria-hidden="true"><span class="mkt-skel w-75"></span><span class="mkt-skel w-50"></span></div></div>
                    </section>
                </aside>
            </div>
        </section>

        {{-- Campaigns --}}
        <section id="voice-campaigns" class="tab-pane fade" role="tabpanel" aria-labelledby="voice-tab-campaigns" tabindex="0">
            <div class="mkt-toolbar">
                <h2>Campaigns</h2>
                <div class="mkt-grow"></div>
                <label class="visually-hidden" for="voiceCampaignSearch">Search campaigns</label>
                <input type="search" class="form-control" id="voiceCampaignSearch" placeholder="Search by name">
                <label class="visually-hidden" for="voiceCampaignStatus">Status</label>
                <select class="form-select w-auto" id="voiceCampaignStatus"><option value="">All statuses</option>@foreach(['draft'=>'Draft','ready'=>'Ready','registering'=>'Registering','needs_review'=>'Needs review'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                <button type="button" class="btn btn-primary" data-voice-action="create" disabled><i class="bi bi-plus-lg" aria-hidden="true"></i> New campaign</button>
            </div>
            <div id="voiceCampaignRows"><div class="mkt-panel"><div class="mkt-panel-body" aria-hidden="true"><span class="mkt-skel w-75"></span><span class="mkt-skel w-50"></span></div></div></div>
        </section>

        {{-- Live Monitor --}}
        <section id="voice-live" class="tab-pane fade" role="tabpanel" aria-labelledby="voice-tab-live" tabindex="0">
            <div class="mkt-toolbar"><h2>Live monitor</h2><span class="mkt-status is-plain" id="voiceLiveState">Loading…</span><div class="mkt-grow"></div><span class="small mkt-muted">Updates as the provider reports each call.</span></div>
            <div id="voiceLiveQueue" class="mkt-kpis mb-3"></div>
            <div class="row g-3">
                <div class="col-lg-5">
                    <section class="mkt-panel mb-3" aria-labelledby="voiceLiveBatchesTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceLiveBatchesTitle">Sends in progress</h2><p>Scheduled, queued and submitting batches.</p></div></div>
                        <div id="voiceLiveBatches"></div>
                    </section>
                    <section class="mkt-panel" aria-labelledby="voiceLiveProgressTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceLiveProgressTitle">Campaign progress · last 24 hours</h2><p>Queued, waiting for the provider, and reported.</p></div></div>
                        <div class="mkt-panel-body" id="voiceLiveProgress"></div>
                    </section>
                </div>
                <div class="col-lg-7">
                    <section class="mkt-panel" aria-labelledby="voiceLiveFeedTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceLiveFeedTitle">Latest call results</h2><p>The newest reports first. Open a call for the full story.</p></div></div>
                        <div id="voiceLiveFeed"></div>
                    </section>
                </div>
            </div>
        </section>

        {{-- Call History --}}
        <section id="voice-history" class="tab-pane fade" role="tabpanel" aria-labelledby="voice-tab-history" tabindex="0">
            <form id="voiceReportFilter" class="mkt-panel mb-3" novalidate>
                <div class="mkt-panel-body">
                    <div class="row g-3">
                        <div class="col-md-3"><label class="form-label" for="vrQ">Name or phone</label><input class="form-control" id="vrQ" name="q" maxlength="120"></div>
                        <div class="col-md-3"><label class="form-label" for="vrCampaign">Campaign</label><select class="form-select" id="vrCampaign" name="campaign"><option value="">All campaigns</option></select></div>
                        <div class="col-md-2"><label class="form-label" for="vrOutcome">Outcome</label><select class="form-select" id="vrOutcome" name="outcome"><option value="">All</option>@foreach(\App\Services\Voice\ObdOutcomes::LABELS as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                        <div class="col-md-2"><label class="form-label" for="vrStatus">Status</label><select class="form-select" id="vrStatus" name="status"><option value="">All</option>@foreach(['queued','submitting','accepted','reported','unknown','skipped','failed','cancelled'] as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select></div>
                        <div class="col-md-2"><label class="form-label" for="vrKey">Key pressed</label><input class="form-control" id="vrKey" name="dtmf" maxlength="64"></div>
                        <div class="col-md-2"><label class="form-label" for="vrAttempt">Attempt</label><select class="form-select" id="vrAttempt" name="attempt"><option value="">Any</option><option value="1">First call</option><option value="2">Retry 1</option><option value="3">Retry 2</option></select></div>
                        <div class="col-md-2"><label class="form-label" for="vrFrom">From</label><input class="form-control" type="date" id="vrFrom" name="from"></div>
                        <div class="col-md-2"><label class="form-label" for="vrTo">To</label><input class="form-control" type="date" id="vrTo" name="to"></div>
                    </div>
                </div>
                <div class="mkt-panel-foot"><button class="btn btn-primary">Apply filters</button><button type="reset" class="btn btn-outline-secondary">Clear</button><div class="mkt-grow"></div><button type="button" class="btn btn-outline-primary" data-voice-action="export"><i class="bi bi-download" aria-hidden="true"></i> Download CSV</button></div>
            </form>
            <p class="small mkt-muted">Accepted is not answered. Outcomes, timings and charges come from the provider's report for each call. Provider credits are the calling provider's units, not your Dhanode wallet.</p>
            <div id="voiceReportRows"></div>
        </section>

        {{-- Do Not Call --}}
        <section id="voice-dnc" class="tab-pane fade" role="tabpanel" aria-labelledby="voice-tab-dnc" tabindex="0">
            <div class="row g-3">
                <div class="col-lg-4">
                    <section class="mkt-panel" aria-labelledby="voiceDncTitle">
                        <div class="mkt-panel-head"><div><h2 id="voiceDncTitle">Do-not-call list</h2><p>Numbers here are skipped by every campaign and retry. Anyone who presses the "do not call" key is added automatically.</p></div></div>
                        <form id="voiceDncForm" class="mkt-panel-body" novalidate>
                            <label class="form-label" for="voiceDncNumbers">Mobile numbers (one per line or comma-separated)</label>
                            <textarea class="form-control" id="voiceDncNumbers" name="numbers" rows="4" required></textarea>
                            <label class="form-label mt-3" for="voiceDncNote">Note (optional)</label>
                            <input class="form-control" id="voiceDncNote" name="note" maxlength="250" placeholder="Asked on WhatsApp not to be called">
                            <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-telephone-x" aria-hidden="true"></i> Add to list</button>
                        </form>
                    </section>
                </div>
                <div class="col-lg-8">
                    <div class="mkt-toolbar"><label class="visually-hidden" for="voiceDncSearch">Search numbers</label><input type="search" class="form-control" id="voiceDncSearch" placeholder="Search a number" maxlength="15"></div>
                    <div id="voiceDncRows"></div>
                </div>
            </div>
        </section>
    </div>
</div>

<div class="modal fade" id="voiceModal" tabindex="-1" aria-labelledby="voiceModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" id="voiceModalDialog">
        <form class="modal-content" id="voiceModalForm" novalidate>
            <div class="modal-header"><h2 class="modal-title h5" id="voiceModalTitle"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><div id="voiceModalFields"></div><div id="voiceModalError" class="text-danger mt-3" role="alert"></div></div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary" id="voiceModalSave">Save</button></div>
        </form>
    </div>
</div>
</div>
@if(config('broadcasting.default') === 'reverb')
@php
    $vcRealtime = ['key' => config('broadcasting.connections.reverb.key'), 'endpoint' => config('reverb.public_url'), 'port' => (int) config('broadcasting.connections.reverb.options.port'), 'channel' => 'private-voice.business.'.$webActiveBusiness->public_id];
@endphp
<script type="application/json" id="voiceRealtime">@json($vcRealtime)</script>
@endif
@endunless
@endsection
@if($voiceReady ?? false)
@push('page-styles')
<link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-marketing.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-marketing.css')) }}">
<style>
    .vc-stack { display: grid; gap: 10px; margin-bottom: 14px; }
    .vc-stack:empty { display: none; }
    .vc-skel-lg { height: 24px; margin-top: 10px; }
    .vc-steps { margin: 0; padding-left: 1.2rem; font-size: 13.5px; color: var(--mkt-muted); display: grid; gap: 8px; }
    .vc-steps strong { color: var(--mkt-text); }
    .vc-keys { display: grid; gap: 6px; }
    .vc-key { display: grid; grid-template-columns: 104px minmax(0, 1fr) 190px auto; gap: 6px; align-items: center; }
    .vc-key .btn { padding: 4px 8px; }
    @media (max-width: 575.98px) { .vc-key { grid-template-columns: 70px 1fr; } .vc-key .form-select:last-of-type, .vc-key .btn { grid-column: span 1; } }
    .vc-upload > summary { cursor: pointer; list-style: none; }
    .vc-upload > summary::-webkit-details-marker { display: none; }
    .vc-upload[open] > summary { margin-bottom: 6px; }
    .vc-audio { width: 100%; max-width: 280px; height: 34px; }
    .vc-bars-legend { display: flex; gap: 14px; font-size: 12px; color: var(--mkt-muted); margin-top: 8px; }
    .vc-bars-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
    .mkt-bars > .mkt-bar > span.vc-answered { background: var(--mkt-ok); }
    .mkt-bars > .mkt-bar.vc-calls { background: rgb(var(--mkt-accent-rgb) / 35%); }
    .vc-outcome { display: grid; grid-template-columns: minmax(120px, 1fr) 2fr auto; gap: 10px; align-items: center; font-size: 13px; }
    .vc-outcome + .vc-outcome { margin-top: 10px; }
    .vc-outcome .mkt-meter > span { background: var(--c, var(--mkt-accent)); }
    .vc-stepper-wrap { margin: -4px 0 14px; }
    .vc-step-pane[hidden] { display: none; }
    .vc-review dt { font-weight: 600; }
    .vc-feed-time { font-variant-numeric: tabular-nums; }
    .vc-convo { display: grid; gap: 10px; }
    .vc-bubble { max-width: 92%; padding: 10px 14px; border-radius: 14px; font-size: 13.5px; background: var(--mkt-surface-2); border: 1px solid var(--mkt-line); }
    .vc-bubble.is-ai { border-bottom-left-radius: 4px; }
    .vc-bubble.is-customer { margin-left: auto; background: var(--mkt-accent-soft); border-color: rgb(var(--mkt-accent-rgb) / 30%); border-bottom-right-radius: 4px; }
    .vc-bubble small { display: block; font-weight: 700; color: var(--mkt-muted); margin-bottom: 3px; font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; }
    .vc-min0 { min-width: 0; }
    .vc-insight ul { margin: 4px 0 0; padding-left: 1.1rem; }
    .vc-pill-row { display: flex; flex-wrap: wrap; gap: 6px; }
    .vc-live-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--mkt-ok); margin-right: 6px; animation: vc-pulse 1.6s infinite; }
    @keyframes vc-pulse { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }
    @media (prefers-reduced-motion: reduce) { .vc-live-dot { animation: none; } }
</style>
@endpush
@push('scripts')<script defer src="{{ asset('admin/assets/js/voice-workspace.js') }}?v={{ filemtime(public_path('admin/assets/js/voice-workspace.js')) }}"></script>@endpush
@endif
