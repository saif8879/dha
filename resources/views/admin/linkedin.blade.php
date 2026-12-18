@extends('layouts.admin')
@section('content')
<div class="mkt-page li-page">
<x-page-header title="LinkedIn" subtitle="Connect LinkedIn, write posts with AI, approve, schedule and publish them">
    <x-slot:actions>
        <span class="small mkt-muted d-none" id="liCreateHint">Connect a LinkedIn account to create posts.</span>
        <button type="button" class="btn btn-outline-secondary" id="liRefresh"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh</button>
        <button type="button" class="btn btn-primary" data-li-action="new-post" disabled><i class="bi bi-pencil-square" aria-hidden="true"></i> Create post</button>
    </x-slot:actions>
</x-page-header>

<div id="linkedinWorkspace" data-business="{{ $webActiveBusiness->public_id }}" data-branch="{{ $webActiveBranch?->public_id }}"
     data-status="{{ request('linkedin') }}" data-message="{{ request('message') }}">
    <div id="liNotice" role="status" aria-live="polite"></div>

    {{-- Sections in groups: overview · writing · post lists · numbers · setup. --}}
    @php
        $liGroups = [
            ['overview' => ['Overview', 'speedometer2']],
            ['compose' => ['Create Post', 'pencil-square'], 'ai' => ['AI Writer', 'stars']],
            ['calendar' => ['Calendar', 'calendar3'], 'scheduled' => ['Scheduled', 'clock'], 'drafts' => ['Drafts', 'file-earmark-text'],
                'published' => ['Published', 'check2-circle'], 'failed' => ['Needs attention', 'exclamation-triangle']],
            ['analytics' => ['Analytics', 'graph-up']],
            ['accounts' => ['Accounts', 'person-badge'], 'automation' => ['Automation', 'arrow-repeat'], 'settings' => ['Settings', 'sliders']],
        ];
    @endphp
    <ul class="nav mkt-subnav li-tabs" role="tablist" aria-label="LinkedIn sections">
        @foreach($liGroups as $group)
            @unless($loop->first)<li class="mkt-subnav-sep" role="presentation" aria-hidden="true"></li>@endunless
            @foreach($group as $key => [$label, $icon])
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $key === 'overview' ? 'active' : '' }}" id="li-tab-{{ $key }}" data-bs-toggle="tab" data-bs-target="#li-{{ $key }}" data-li-tab="{{ $key }}"
                            type="button" role="tab" aria-controls="li-{{ $key }}" aria-selected="{{ $key === 'overview' ? 'true' : 'false' }}">
                        <i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $label }} <span class="badge rounded-pill ms-1 d-none" data-li-count="{{ $key }}"></span>
                    </button>
                </li>
            @endforeach
        @endforeach
    </ul>

    <div class="tab-content">
        {{-- Overview --}}
        <section id="li-overview" class="tab-pane fade show active" role="tabpanel" aria-labelledby="li-tab-overview" tabindex="0">
            <div id="liSetup" class="li-stack"></div>
            <h2 class="visually-hidden">Summary</h2>
            <div id="liStats" class="mkt-kpis mb-3" aria-busy="true">
                @for($i = 0; $i < 10; $i++)<div class="mkt-kpi" aria-hidden="true"><span class="mkt-skel w-50"></span><span class="mkt-skel w-25 li-skel-lg"></span></div>@endfor
                <span class="visually-hidden">Loading LinkedIn summary…</span>
            </div>
            <div class="row g-3">
                <div class="col-lg-7">
                    <section class="mkt-panel h-100" aria-labelledby="liUpcomingTitle">
                        <div class="mkt-panel-head">
                            <div><h2 id="liUpcomingTitle">Coming up</h2><p>The next posts waiting to go out.</p></div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-li-goto="calendar">Open calendar</button>
                        </div>
                        <div id="liUpcoming"><div class="mkt-panel-body" aria-hidden="true"><span class="mkt-skel w-75"></span><span class="mkt-skel w-50"></span><span class="mkt-skel w-75"></span></div></div>
                    </section>
                </div>
                <div class="col-lg-5">
                    <section class="mkt-panel h-100" aria-labelledby="liHealthTitle">
                        <div class="mkt-panel-head"><div><h2 id="liHealthTitle">Health and plan</h2><p>Whether posts can go out, and what your plan allows.</p></div></div>
                        <div class="mkt-panel-body" id="liHealth" aria-busy="true"><span class="mkt-skel w-75" aria-hidden="true"></span><span class="mkt-skel w-50" aria-hidden="true"></span><span class="mkt-skel w-75" aria-hidden="true"></span></div>
                    </section>
                </div>
            </div>
        </section>

        {{-- Connected accounts --}}
        <section id="li-accounts" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-accounts" tabindex="0">
            <div class="mkt-toolbar align-items-start">
                <div class="mkt-grow li-min0">
                    <h2>Connected LinkedIn accounts</h2>
                    <p class="small mkt-muted mb-0">Each person connects their own LinkedIn profile. Company pages appear when LinkedIn has approved page access for this app and you are an admin of the page.</p>
                </div>
                <button type="button" class="btn btn-primary" data-li-action="connect" disabled><i class="bi bi-linkedin" aria-hidden="true"></i> Connect LinkedIn</button>
            </div>
            <div id="liAccounts" class="row g-3"></div>
            <p class="small mkt-muted mt-3 mb-0">Disconnecting deletes the saved LinkedIn access in Dhanode and cancels its scheduled posts. To remove Dhanode on LinkedIn as well, open LinkedIn → Settings → Data privacy → Permitted services.</p>
        </section>

        {{-- Create / edit post --}}
        <section id="li-compose" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-compose" tabindex="0">
            <div id="liComposeNeedsAccount" class="mkt-callout is-warn mb-3 d-none">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <div class="flex-grow-1 d-flex flex-wrap gap-2 justify-content-between align-items-center"><span>Connect a LinkedIn account before you write a post.</span><button type="button" class="btn btn-sm btn-outline-secondary" data-li-goto="accounts">Go to accounts</button></div>
            </div>
            <div class="mkt-composer">
                <form id="liComposeForm" class="mkt-panel" novalidate aria-labelledby="liComposeTitle">
                    <div class="mkt-panel-head">
                        <h2 id="liComposeTitle">New LinkedIn post</h2>
                        <span class="li-compose-status small mkt-muted" id="liComposeStatus">Not saved</span>
                    </div>
                    <div class="mkt-panel-body">
                        <input type="hidden" name="id" id="liPostId">
                        <div class="mkt-field-group">
                            <div class="row g-3">
                                <div class="col-md-7"><label class="form-label" for="liDestination">Post as</label><select class="form-select" id="liDestination" name="destination_id" aria-describedby="liDestinationHelp"></select><div class="form-text" id="liDestinationHelp"></div></div>
                                <div class="col-md-5"><label class="form-label" for="liType">Post type</label><select class="form-select" id="liType" name="post_type" aria-describedby="liTypeHelp">
                                    <option value="text">Text</option><option value="article">Link / article</option><option value="image">Photo</option>
                                    <option value="multi_image">Several photos (2–20)</option><option value="video">Video</option><option value="document">Document (PDF, Word, PowerPoint)</option>
                                </select><div class="form-text" id="liTypeHelp"></div></div>
                            </div>
                        </div>
                        <div class="mkt-field-group">
                            <div class="row g-3">
                                <div class="col-md-8"><label class="form-label" for="liTitle">Internal title <span class="mkt-muted fw-normal small">(only you see this)</span></label><input class="form-control" id="liTitle" name="title" maxlength="150"></div>
                                <div class="col-md-4"><label class="form-label" for="liLanguage">Language</label><select class="form-select" id="liLanguage" name="language"><option>English</option><option>Hindi</option><option>Hinglish</option></select></div>
                                <div class="col-12">
                                    <label class="form-label" for="liCommentary">Post text</label>
                                    <textarea class="form-control" id="liCommentary" name="commentary" rows="9" maxlength="3000" aria-describedby="liCommentaryHelp liCount" placeholder="Write your post. Line breaks, emoji, #hashtags, Hindi and English all work."></textarea>
                                    <div class="d-flex justify-content-between gap-3 form-text"><span id="liCommentaryHelp">Hashtags become LinkedIn hashtags. LinkedIn shows "…see more" after about 210 characters. Mentions of people are not supported.</span><span id="liCount" class="text-nowrap">0 / 3000</span></div>
                                </div>
                                <div class="col-12 d-none" id="liArticleFields"><div class="row g-3">
                                    <div class="col-12"><label class="form-label" for="liArticleUrl">Link (https)</label><input class="form-control" type="url" id="liArticleUrl" name="article_url" maxlength="2000" placeholder="https://"></div>
                                    <div class="col-md-6"><label class="form-label" for="liArticleTitle">Link title</label><input class="form-control" id="liArticleTitle" name="article_title" maxlength="200"></div>
                                    <div class="col-md-6"><label class="form-label" for="liArticleDescription">Link description</label><input class="form-control" id="liArticleDescription" name="article_description" maxlength="300"></div>
                                    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="liUtm" name="utm_tracking" value="1"><label class="form-check-label" for="liUtm">Add campaign tracking to the link (utm_source=linkedin)</label></div></div>
                                </div></div>
                            </div>
                        </div>
                        <div id="liMediaBox" class="mkt-field-group d-none">
                            <h3 class="li-subhead" id="liMediaTitle">Photos</h3>
                            <p class="small mkt-muted mb-2" id="liMediaRules"></p>
                            <div class="li-drop mb-2" id="liDrop">
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-6"><label class="form-label small" for="liFile" id="liFileLabel">Choose files</label><input class="form-control" type="file" id="liFile" aria-describedby="liMediaRules"></div>
                                    <div class="col-md-4" id="liAltWrap"><label class="form-label small" for="liAlt">Image description (alt text)</label><input class="form-control" id="liAlt" maxlength="300" placeholder="What the photo shows"></div>
                                    <div class="col-md-2 d-grid"><button type="button" class="btn btn-outline-secondary" data-li-action="upload" id="liUploadBtn">Upload</button></div>
                                </div>
                                <p class="small mkt-muted mb-0 mt-2 d-none d-md-block"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i> You can also drop files here.</p>
                            </div>
                            <div class="mb-2 d-none" id="liUploadProgress">
                                <div class="d-flex justify-content-between small mb-1"><span id="liUploadLabel">Uploading…</span><span id="liUploadPct">0%</span></div>
                                <div class="progress" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="progress-bar" style="width:0%"></div></div>
                            </div>
                            <div id="liMediaList" class="li-media-list"></div>
                        </div>
                        <div id="liComposeError" class="mkt-callout is-bad mt-3 d-none" role="alert"></div>
                        <div id="liComposeResult" class="mt-3" aria-live="polite"></div>
                    </div>
                    <div class="mkt-actionbar">
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-outline-secondary" id="liSaveDraft">Save draft</button>
                            <button type="button" class="btn btn-link text-decoration-none" data-li-action="compose-reset">New</button>
                        </div>
                        <div class="d-flex flex-wrap gap-2 ms-auto justify-content-end">
                            <button type="button" class="btn btn-outline-secondary" data-li-action="compose-queue">Add to recurring queue</button>
                            <button type="button" class="btn btn-outline-secondary" data-li-action="compose-schedule">Schedule</button>
                            <button type="button" class="btn btn-primary" data-li-action="compose-publish" id="liPublishBtn">Publish now</button>
                        </div>
                    </div>
                </form>
                <aside class="mkt-composer-side" aria-labelledby="liPreviewTitle">
                    <section class="mkt-panel">
                        <div class="mkt-panel-head"><h2 id="liPreviewTitle">Preview</h2><span class="mkt-pf is-sm" data-pf="linkedin" aria-hidden="true"><i class="bi bi-linkedin"></i></span></div>
                        <div class="mkt-panel-body">
                            <div class="li-preview" id="liPreview"></div>
                            <p class="small mkt-muted mt-2 mb-0">LinkedIn shortens long posts with "…see more" after about 210 characters. Nothing is sent to LinkedIn until you publish or a scheduled time you approved arrives.</p>
                        </div>
                    </section>
                </aside>
            </div>
        </section>

        {{-- AI writer --}}
        <section id="li-ai" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-ai" tabindex="0">
            <div class="row g-3">
                <div class="col-xl-5">
                    <form id="liAiForm" class="mkt-panel" aria-labelledby="liAiTitle">
                        <div class="mkt-panel-head"><div><h2 id="liAiTitle">AI LinkedIn writer</h2><p>Uses your business profile, brand kit and products. It will not invent customers, numbers or awards; it leaves [placeholders] for facts you must fill in. Everything stays a draft until you approve it.</p></div></div>
                        <div class="mkt-panel-body">
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="liAiMode">What to make</label><select class="form-select" id="liAiMode" name="mode">
                                    <option value="post">One post</option><option value="variations">Several versions</option><option value="plan">Content plan (drafts)</option>
                                    <option value="rewrite">Rewrite my text</option><option value="improve">Fix grammar and clarity</option><option value="hashtags">Suggest hashtags</option></select></div>
                                <div class="col-md-6"><label class="form-label" for="liAiTemplate">Template</label><select class="form-select" id="liAiTemplate" name="template"><option value="">Any</option></select></div>
                                <div class="col-md-4"><label class="form-label" for="liAiTone">Tone</label><select class="form-select" id="liAiTone" name="tone"></select></div>
                                <div class="col-md-4"><label class="form-label" for="liAiLanguage">Language</label><select class="form-select" id="liAiLanguage" name="language"></select></div>
                                <div class="col-md-4"><label class="form-label" for="liAiLength">Length</label><select class="form-select" id="liAiLength" name="length"><option value="short">Short</option><option value="long">Long</option></select></div>
                                <div class="col-md-6" data-ai-for="plan"><label class="form-label" for="liAiDays">Plan length</label><select class="form-select" id="liAiDays" name="days"><option value="7">7 days</option><option value="15">15 days</option><option value="30">30 days</option></select></div>
                                <div class="col-md-6" data-ai-for="variations"><label class="form-label" for="liAiCount">Versions</label><input class="form-control" type="number" id="liAiCount" name="count" min="2" max="5" value="3"></div>
                                <div class="col-12" data-ai-for="post variations plan"><label class="form-label" for="liAiTopic">Topic or brief</label><textarea class="form-control" id="liAiTopic" name="topic" rows="3" maxlength="1000" placeholder="e.g. Launch of our new GST billing feature for small shops"></textarea></div>
                                <div class="col-12" data-ai-for="rewrite improve hashtags"><label class="form-label" for="liAiText">Your text</label><textarea class="form-control" id="liAiText" name="text" rows="5" maxlength="3000"></textarea></div>
                                <div class="col-md-6" data-ai-for="post variations plan"><label class="form-label" for="liAiAudience">Audience</label><input class="form-control" id="liAiAudience" name="audience" maxlength="200" placeholder="e.g. Retail shop owners in Pune"></div>
                                <div class="col-md-6" data-ai-for="post variations plan"><label class="form-label" for="liAiIndustry">Industry</label><input class="form-control" id="liAiIndustry" name="industry" maxlength="100"></div>
                                <div class="col-12" data-ai-for="post variations"><div class="form-check"><input class="form-check-input" type="checkbox" id="liAiSave" name="save_as_drafts" value="1"><label class="form-check-label" for="liAiSave">Save results as drafts</label></div></div>
                            </div>
                            <div id="liAiError" class="mkt-callout is-bad mt-3 d-none" role="alert"></div>
                        </div>
                        <div class="mkt-panel-foot">
                            <button type="submit" class="btn btn-primary" id="liAiGo"><i class="bi bi-stars" aria-hidden="true"></i> Generate</button>
                            <span class="small mkt-muted" id="liAiCost">Uses AI credits from your wallet.</span>
                        </div>
                    </form>
                </div>
                <div class="col-xl-7">
                    <div id="liAiResults" aria-live="polite">
                        <div class="mkt-panel"><div class="mkt-empty">
                            <div class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-stars"></i></div>
                            <p class="mkt-empty-title">Generated posts appear here</p>
                            <p class="mkt-empty-text">Edit them, then save as a draft or open one in the editor. Nothing is published automatically.</p>
                        </div></div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Post lists --}}
        @foreach([
            'drafts' => ['Drafts', 'Posts you or the AI writer saved. Approve one before it can be scheduled.'],
            'scheduled' => ['Scheduled posts', 'Approved posts with a time, and posts waiting in a recurring queue.'],
            'published' => ['Published posts', 'Posts LinkedIn confirmed, newest first.'],
            'failed' => ['Posts that need attention', 'Failed, cancelled and unconfirmed posts. Check LinkedIn before you retry one.'],
        ] as $key => [$label, $hint])
            <section id="li-{{ $key }}" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-{{ $key }}" tabindex="0">
                <form class="mkt-toolbar li-filter" data-list="{{ $key }}" role="search" aria-label="Filter {{ strtolower($label) }}">
                    <label class="visually-hidden" for="li-{{ $key }}-search">Search</label>
                    <input class="form-control form-control-sm" type="search" id="li-{{ $key }}-search" name="search" maxlength="100" placeholder="Search text or title">
                    <label class="visually-hidden" for="li-{{ $key }}-dest">Account or page</label>
                    <select class="form-select form-select-sm w-auto li-dest-filter" id="li-{{ $key }}-dest" name="destination_id"><option value="">All accounts</option></select>
                    @if($key === 'drafts')
                        <label class="visually-hidden" for="li-drafts-source">Source</label>
                        <select class="form-select form-select-sm w-auto" id="li-drafts-source" name="source"><option value="">All sources</option><option value="manual">Written</option><option value="ai">AI</option></select>
                    @endif
                    @if($key === 'failed')
                        <label class="visually-hidden" for="li-failed-status">Status</label>
                        <select class="form-select form-select-sm w-auto" id="li-failed-status" name="status"><option value="failed,verification_required,cancelled">All statuses</option><option value="failed">Failed</option><option value="verification_required">Check on LinkedIn</option><option value="cancelled">Cancelled</option></select>
                    @endif
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Apply</button>
                    <button type="reset" class="btn btn-sm btn-link text-decoration-none">Clear</button>
                </form>
                <section class="mkt-panel" aria-labelledby="li-{{ $key }}-title">
                    <div class="mkt-panel-head">
                        <div><h2 id="li-{{ $key }}-title">{{ $label }}</h2><p>{{ $hint }}</p></div>
                        @if($key === 'drafts')
                            <div class="d-flex flex-wrap gap-2 align-items-center" id="liBulkBar">
                                <span class="small mkt-muted" id="liBulkCount" aria-live="polite">Select drafts to approve or schedule several at once.</span>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="bulk-approve" disabled>Approve selected</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="bulk-schedule" disabled>Schedule selected</button>
                            </div>
                        @endif
                    </div>
                    <div id="li-list-{{ $key }}"></div>
                </section>
            </section>
        @endforeach

        {{-- Calendar --}}
        <section id="li-calendar" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-calendar" tabindex="0">
            <div class="mkt-toolbar">
                <div class="btn-group btn-group-sm" role="group" aria-label="Change month">
                    <button type="button" class="btn btn-outline-secondary" data-li-action="cal-prev" aria-label="Previous month"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-outline-secondary" data-li-action="cal-today">Today</button>
                    <button type="button" class="btn btn-outline-secondary" data-li-action="cal-next" aria-label="Next month"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                </div>
                <h2 id="liCalTitle" aria-live="polite"></h2>
                <span class="mkt-grow" aria-hidden="true"></span>
                <div class="mkt-seg" role="group" aria-label="Calendar view">
                    <button type="button" data-li-action="cal-view" data-id="month" aria-pressed="true">Month</button>
                    <button type="button" data-li-action="cal-view" data-id="list" aria-pressed="false">List</button>
                </div>
            </div>
            <ul class="mkt-legend li-legend mb-2" aria-label="Calendar key">
                <li><span class="bi bi-clock li-st-info" aria-hidden="true"></span> Scheduled or queued</li>
                <li><span class="bi bi-check2-circle li-st-ok" aria-hidden="true"></span> Published</li>
                <li><span class="bi bi-exclamation-triangle li-st-bad" aria-hidden="true"></span> Needs attention</li>
                <li><span class="bi bi-x-circle" aria-hidden="true"></span> Cancelled</li>
                <li><span class="bi bi-arrow-repeat" aria-hidden="true"></span> Open recurring slot</li>
            </ul>
            <div id="liCalendar"></div>
        </section>

        {{-- Analytics --}}
        <section id="li-analytics" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-analytics" tabindex="0">
            <form id="liAnalyticsForm" class="mkt-toolbar" aria-label="Analytics period">
                <label class="li-inline-label" for="liPeriod">Period</label>
                <select class="form-select form-select-sm w-auto" id="liPeriod" name="period"><option value="today">Today</option><option value="7d">Last 7 days</option><option value="30d" selected>Last 30 days</option><option value="90d">Last 90 days</option><option value="custom">Custom</option></select>
                <label class="li-inline-label li-custom d-none" for="liFrom">From</label>
                <input class="form-control form-control-sm w-auto li-custom d-none" type="date" id="liFrom" name="from">
                <label class="li-inline-label li-custom d-none" for="liTo">To</label>
                <input class="form-control form-control-sm w-auto li-custom d-none" type="date" id="liTo" name="to">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Show</button>
                <span class="mkt-grow" aria-hidden="true"></span>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="export"><i class="bi bi-download" aria-hidden="true"></i> Download CSV</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="sync"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Update LinkedIn numbers</button>
            </form>
            <div id="liAnalytics"></div>
        </section>

        {{-- Automation --}}
        <section id="li-automation" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-automation" tabindex="0">
            <div class="mkt-panel mb-3"><div class="mkt-panel-body d-flex flex-wrap gap-3 justify-content-between align-items-center" id="liAutomationState"><span class="mkt-skel w-50" aria-hidden="true"></span></div></div>
            <section class="mkt-panel" aria-labelledby="liSchedulesTitle">
                <div class="mkt-panel-head">
                    <div><h2 id="liSchedulesTitle">Recurring schedules</h2><p>A schedule publishes the next approved post from its queue at each time slot. Empty slots are skipped; nothing is ever written or published without your approval.</p></div>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-li-action="schedule-new" disabled>New schedule</button>
                </div>
                <div id="liSchedules"></div>
            </section>
        </section>

        {{-- Settings --}}
        <section id="li-settings" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-settings" tabindex="0">
            <div class="row g-3">
                <div class="col-lg-6">
                    <form id="liSettingsForm" class="mkt-panel" aria-labelledby="liSettingsTitle">
                        <div class="mkt-panel-head"><h2 id="liSettingsTitle">Publishing settings</h2></div>
                        <div class="mkt-panel-body">
                            <div class="mb-3"><label class="form-label" for="liTz">Time zone for scheduling</label><input class="form-control" id="liTz" name="timezone" list="liTzList" maxlength="64" aria-describedby="liTzHelp"><datalist id="liTzList"><option value="Asia/Kolkata"><option value="Asia/Dubai"><option value="Asia/Singapore"><option value="Europe/London"><option value="America/New_York"><option value="UTC"></datalist><div class="form-text" id="liTzHelp">Schedules and recurring slots use this time zone. Dhanode keeps the exact moment, so changing it later does not move posts already scheduled.</div></div>
                            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="liSetUtm" name="utm_tracking"><label class="form-check-label" for="liSetUtm">Track shared links by default (utm_source=linkedin)</label></div>
                            <div class="mb-3"><label class="form-label" for="liSetCampaign">Campaign name for links</label><input class="form-control" id="liSetCampaign" name="utm_campaign" maxlength="100" pattern="[A-Za-z0-9._-]*" placeholder="Leave empty for one per post" aria-describedby="liSetCampaignHelp"><div class="form-text" id="liSetCampaignHelp">Letters, numbers, dots, dashes and underscores.</div></div>
                            <div><label class="form-label" for="liSetReminder">Reminder before a scheduled post (minutes)</label><input class="form-control" type="number" id="liSetReminder" name="reminder_minutes" min="0" max="1440" aria-describedby="liSetReminderHelp"><div class="form-text" id="liSetReminderHelp">0 turns reminders off.</div></div>
                        </div>
                        <div class="mkt-panel-foot"><button type="submit" class="btn btn-primary" id="liSettingsSave" disabled>Save settings</button></div>
                    </form>
                </div>
                <div class="col-lg-6"><section class="mkt-panel" id="liConnectionSettings" aria-busy="true"><div class="mkt-panel-body" aria-hidden="true"><span class="mkt-skel w-50"></span><span class="mkt-skel w-75"></span><span class="mkt-skel w-75"></span></div></section></div>
            </div>
        </section>
    </div>
</div>

{{-- Shared dialog --}}
<div class="modal fade" id="liModal" tabindex="-1" aria-labelledby="liModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><form class="modal-content" id="liModalForm" novalidate>
    <div class="modal-header"><h2 class="modal-title h5" id="liModalTitle"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div id="liModalBody"></div><div id="liModalError" class="li-text-bad mt-3" role="alert"></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-primary" id="liModalSave">Save</button></div>
</form></div></div>
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="liToasts" aria-live="polite" aria-atomic="true"></div>
</div>
@endsection

@push('page-styles')
<link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-marketing.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-marketing.css')) }}">
<style>
    /* LinkedIn page: only what the shared marketing styles do not cover. */
    .li-page .li-min0 { min-width: 0; }
    .li-page .li-text-bad { color: var(--mkt-bad); }
    .li-page .li-stack { display: grid; gap: 10px; margin-bottom: 16px; }
    .li-page .li-stack:empty { display: none; }
    .li-page .li-skel-lg { height: 20px; }
    .li-page .li-subhead { margin: 0 0 6px; font-size: 13.5px; font-weight: 800; color: var(--mkt-text); }
    .li-page .li-section-note { font-weight: 600; letter-spacing: 0; text-transform: none; }
    .li-page .li-inline-label { margin: 0; font-size: 13px; font-weight: 700; color: var(--mkt-muted); }
    .li-page .li-compose-status { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .li-page a.mkt-kpi:focus-visible { outline: 2px solid var(--mkt-accent); outline-offset: -2px; }
    .li-page .mkt-na { color: var(--mkt-faint); font-weight: 600; }
    .li-page .mkt-panel-body.border-top { border-color: var(--mkt-line) !important; }
    .li-avatar { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; background: var(--mkt-surface-3); color: var(--mkt-muted); display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; flex: none; }

    /* Post rows */
    .li-page .li-type-icon { display: inline-grid; place-items: center; flex: none; width: 30px; height: 30px; border-radius: 8px; background: var(--mkt-surface-3); color: var(--mkt-muted); font-size: 14px; }
    .li-page .li-post-row { align-items: flex-start; }
    .li-page .li-post-row > .form-check-input { flex: none; margin: 8px 0 0; }
    .li-page .li-row-title { display: block; max-width: 100%; padding: 0; border: 0; background: none; color: var(--mkt-text); font-size: 13.5px; font-weight: 750; text-align: left; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .li-page .li-row-title:hover { color: var(--mkt-accent); text-decoration: underline; }
    .li-page .li-row-title:focus-visible { outline: 2px solid var(--mkt-accent); outline-offset: 2px; border-radius: 4px; }
    .li-page .li-row-text { margin: 2px 0 0; font-size: 13px; color: var(--mkt-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .li-page .li-post-row .mkt-row-meta { margin-top: 6px; }
    .li-page .li-row-error { display: flex; gap: 6px; margin: 6px 0 0; font-size: 12.5px; color: var(--mkt-bad); }
    .li-page .li-row-actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
    .li-page .li-dest-rows .mkt-row { padding: 8px 0; }
    .li-page .li-state-title { display: flex; align-items: center; gap: 8px; margin: 0 0 4px; font-size: 14.5px; font-weight: 800; }

    /* Composer, upload box and post preview */
    .li-drop { padding: 14px; border: 1.5px dashed var(--mkt-line-strong); border-radius: 10px; background: var(--mkt-surface-2); transition: background-color .15s, border-color .15s; }
    .li-drop.li-over { border-color: var(--mkt-accent); background: var(--mkt-accent-soft); }
    .li-media-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }
    .li-media-item { border: 1px solid var(--mkt-line); border-radius: 10px; overflow: hidden; font-size: 12.5px; background: var(--mkt-surface); }
    .li-media-item .li-thumb { aspect-ratio: 4 / 3; background: var(--mkt-surface-3); display: flex; align-items: center; justify-content: center; color: var(--mkt-faint); font-size: 1.75rem; }
    .li-media-item .li-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .li-media-item .li-meta { padding: 6px 8px; }
    .li-media-item .li-name { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 700; }
    .li-preview { border: 1px solid var(--mkt-line); border-radius: var(--mkt-radius-sm); background: var(--mkt-surface); overflow: hidden; font-family: -apple-system, "Segoe UI", Roboto, "Noto Sans", "Noto Sans Devanagari", sans-serif; }
    .li-preview-body { padding: 1rem; }
    .li-preview .li-text { white-space: pre-wrap; word-break: break-word; font-size: 14px; }
    .li-preview .li-tag { color: var(--mkt-info); font-weight: 600; }
    .li-preview .li-more { color: var(--mkt-muted); }
    .li-preview-bar { display: flex; justify-content: space-around; margin-top: 1rem; padding-top: .5rem; border-top: 1px solid var(--mkt-line); font-size: 12.5px; color: var(--mkt-muted); }
    .li-media-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px; margin: 0 -1rem; }
    .li-media-grid.li-one { grid-template-columns: 1fr; }
    .li-media-grid > div { position: relative; aspect-ratio: 1 / 1; overflow: hidden; background: var(--mkt-surface-3); }
    .li-media-grid.li-one > div { aspect-ratio: auto; max-height: 420px; }
    .li-media-grid img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .li-media-grid.li-one img { object-fit: contain; max-height: 420px; }
    .li-media-more { position: absolute; inset: 0; background: rgb(0 0 0 / 55%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 700; }
    .li-media-tile { aspect-ratio: 4 / 3; background: var(--mkt-surface-3); display: flex; align-items: center; justify-content: center; text-align: center; font-size: 12.5px; padding: .5rem; border-radius: 6px; }
    .li-doc, .li-link { border: 1px solid var(--mkt-line); border-radius: 6px; overflow: hidden; }
    .li-preview-body > .li-doc, .li-preview-body > .li-link { margin: 0 -1rem; }
    .li-doc-page { aspect-ratio: 4 / 3; display: flex; align-items: center; justify-content: center; background: var(--mkt-surface-3); font-size: 2.5rem; color: var(--mkt-bad); }
    .li-link img { width: 100%; aspect-ratio: 1.91 / 1; object-fit: cover; display: block; }
    .li-link-text { padding: 8px 10px; background: var(--mkt-surface-2); }

    /* Calendar: the status of a post is an icon of its own shape, with the status in words for screen readers. */
    .li-page .li-st-ok { color: var(--mkt-ok); }
    .li-page .li-st-info { color: var(--mkt-info); }
    .li-page .li-st-warn { color: var(--mkt-warn); }
    .li-page .li-st-bad { color: var(--mkt-bad); }
    .li-page .li-legend .bi { font-size: 13px; }
    .li-page .mkt-cal-num { white-space: nowrap; }
    .li-page .mkt-cal-chip.li-slot { border-style: dashed; background: transparent; color: var(--mkt-muted); }
    .li-page .mkt-cal-chip.is-cancelled .mkt-cal-text { text-decoration: line-through; }
    .li-page .li-cal-list-row { align-items: flex-start; }
    .li-page .li-cal-list-date { flex: none; width: 130px; font-size: 12.5px; color: var(--mkt-muted); }
    .li-page .li-cal-list-date strong { display: block; color: var(--mkt-text); }

    /* Analytics bars: a full-height track with the value drawn from the bottom. */
    .li-page .mkt-bars > .mkt-bar { height: 100%; }
    .li-page .mkt-bars > .mkt-bar > span { background: var(--mkt-accent); }

    @media (max-width: 767.98px) { .li-page .li-cal-list-date { width: 96px; } }
    @media (prefers-reduced-motion: reduce) { .li-drop { transition: none; } }
</style>
@endpush
@push('scripts')<script defer src="{{ asset('admin/assets/js/linkedin-workspace.js') }}?v={{ filemtime(public_path('admin/assets/js/linkedin-workspace.js')) }}"></script>@endpush
