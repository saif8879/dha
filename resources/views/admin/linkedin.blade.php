@extends('layouts.admin')
@section('content')
<x-page-header title="LinkedIn" subtitle="Connect LinkedIn, write posts with AI, approve, schedule and publish them">
    <x-slot:actions>
        <span class="small text-muted d-none" id="liCreateHint">Connect a LinkedIn account to create posts.</span>
        <button type="button" class="btn btn-outline-primary" id="liRefresh"><i class="bi bi-arrow-clockwise"></i> Refresh</button>
        <button type="button" class="btn btn-linkedin" data-li-action="new-post" disabled><i class="bi bi-pencil-square"></i> Create post</button>
    </x-slot:actions>
</x-page-header>

<div id="linkedinWorkspace" data-business="{{ $webActiveBusiness->public_id }}" data-branch="{{ $webActiveBranch?->public_id }}"
     data-status="{{ request('linkedin') }}" data-message="{{ request('message') }}">
    <div id="liNotice" role="status" aria-live="polite"></div>

    <ul class="nav nav-pills li-tabs mb-4" role="tablist" aria-label="LinkedIn sections">
        @foreach([
            'overview' => ['Overview', 'speedometer2'], 'accounts' => ['Accounts', 'person-badge'], 'compose' => ['Create Post', 'pencil-square'],
            'ai' => ['AI Writer', 'stars'], 'drafts' => ['Drafts', 'file-earmark-text'], 'scheduled' => ['Scheduled', 'clock'],
            'calendar' => ['Calendar', 'calendar3'], 'published' => ['Published', 'check2-circle'], 'failed' => ['Needs attention', 'exclamation-triangle'],
            'analytics' => ['Analytics', 'graph-up'], 'automation' => ['Automation', 'arrow-repeat'], 'settings' => ['Settings', 'sliders'],
        ] as $key => [$label, $icon])
            <li class="nav-item" role="presentation">
                <button class="nav-link text-nowrap {{ $loop->first ? 'active' : '' }}" id="li-tab-{{ $key }}" data-bs-toggle="pill" data-bs-target="#li-{{ $key }}" data-li-tab="{{ $key }}"
                        type="button" role="tab" aria-controls="li-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                    <i class="bi bi-{{ $icon }}"></i> {{ $label }} <span class="badge rounded-pill ms-1 d-none" data-li-count="{{ $key }}"></span>
                </button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">
        {{-- 1. Overview --}}
        <section id="li-overview" class="tab-pane fade show active" role="tabpanel" aria-labelledby="li-tab-overview" tabindex="0">
            <div id="liSetup"></div>
            <div id="liStats" class="row g-3 mb-4" aria-busy="true">
                @for($i = 0; $i < 8; $i++)<div class="col-6 col-xl-3"><div class="card card-body placeholder-glow"><span class="placeholder col-6"></span><span class="placeholder col-4 mt-2 fs-4"></span></div></div>@endfor
            </div>
            <div class="row g-3">
                <div class="col-lg-7"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center"><h2 class="h6 mb-0">Coming up</h2><button class="btn btn-sm btn-link" data-li-goto="calendar">Open calendar</button></div><div class="card-body" id="liUpcoming"></div></div></div>
                <div class="col-lg-5"><div class="card h-100"><div class="card-header"><h2 class="h6 mb-0">Health</h2></div><div class="card-body" id="liHealth"></div></div></div>
            </div>
        </section>

        {{-- 2. Connected accounts --}}
        <section id="li-accounts" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-accounts" tabindex="0">
            <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 justify-content-between align-items-center">
                <div><h2 class="h5 mb-1">Connected LinkedIn accounts</h2><p class="text-muted mb-0 small">Each person connects their own LinkedIn profile. Company pages appear when LinkedIn has approved page access for this app and you are an admin of the page.</p></div>
                <button class="btn btn-linkedin" data-li-action="connect" disabled><i class="bi bi-linkedin"></i> Connect LinkedIn</button>
            </div></div>
            <div id="liAccounts" class="row g-3"></div>
        </section>

        {{-- 3. Create / edit post --}}
        <section id="li-compose" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-compose" tabindex="0">
            <div class="row g-4">
                <div class="col-xl-7">
                    <div id="liComposeNeedsAccount" class="alert alert-info d-none"><div class="d-flex flex-wrap gap-2 justify-content-between align-items-center"><span>Connect a LinkedIn account before you write a post.</span><button type="button" class="btn btn-sm btn-linkedin" data-li-goto="accounts">Go to accounts</button></div></div>
                    <form id="liComposeForm" class="card" novalidate>
                        <div class="card-header d-flex justify-content-between align-items-center"><h2 class="h6 mb-0" id="liComposeTitle">New LinkedIn post</h2><span class="badge text-bg-light" id="liComposeStatus">Not saved</span></div>
                        <div class="card-body">
                            <input type="hidden" name="id" id="liPostId">
                            <div class="row g-3">
                                <div class="col-md-7"><label class="form-label" for="liDestination">Post as</label><select class="form-select" id="liDestination" name="destination_id"></select><div class="form-text" id="liDestinationHelp"></div></div>
                                <div class="col-md-5"><label class="form-label" for="liType">Post type</label><select class="form-select" id="liType" name="post_type">
                                    <option value="text">Text</option><option value="article">Link / article</option><option value="image">Photo</option>
                                    <option value="multi_image">Several photos (2–20)</option><option value="video">Video</option><option value="document">Document (PDF, Word, PowerPoint)</option>
                                </select><div class="form-text" id="liTypeHelp"></div></div>
                                <div class="col-12"><label class="form-label" for="liTitle">Internal title <span class="text-muted small">(only you see this)</span></label><input class="form-control" id="liTitle" name="title" maxlength="150"></div>
                                <div class="col-12">
                                    <label class="form-label" for="liCommentary">Post text</label>
                                    <textarea class="form-control" id="liCommentary" name="commentary" rows="9" maxlength="3000" placeholder="Write your post. Line breaks, emoji, #hashtags, Hindi and English all work."></textarea>
                                    <div class="d-flex justify-content-between gap-3 form-text"><span>Hashtags become LinkedIn hashtags. LinkedIn shows "…see more" after about 210 characters. Mentions of people are not supported.</span><span id="liCount" class="text-nowrap" aria-live="polite">0 / 3000</span></div>
                                </div>
                                <div class="col-12 d-none" id="liArticleFields"><div class="row g-3">
                                    <div class="col-12"><label class="form-label" for="liArticleUrl">Link (https)</label><input class="form-control" type="url" id="liArticleUrl" name="article_url" maxlength="2000" placeholder="https://"></div>
                                    <div class="col-md-6"><label class="form-label" for="liArticleTitle">Link title</label><input class="form-control" id="liArticleTitle" name="article_title" maxlength="200"></div>
                                    <div class="col-md-6"><label class="form-label" for="liArticleDescription">Link description</label><input class="form-control" id="liArticleDescription" name="article_description" maxlength="300"></div>
                                    <div class="col-12 form-check ms-1"><input class="form-check-input" type="checkbox" id="liUtm" name="utm_tracking" value="1"><label class="form-check-label" for="liUtm">Add campaign tracking to the link (utm_source=linkedin)</label></div>
                                </div></div>
                                <div class="col-md-4"><label class="form-label" for="liLanguage">Language</label><select class="form-select" id="liLanguage" name="language"><option>English</option><option>Hindi</option><option>Hinglish</option></select></div>
                            </div>
                            <div id="liMediaBox" class="d-none">
                                <hr>
                                <h3 class="h6" id="liMediaTitle">Photos</h3>
                                <p class="small text-muted mb-2" id="liMediaRules"></p>
                                <div class="li-drop rounded border border-2 p-3 mb-2" id="liDrop">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-6"><label class="form-label small" for="liFile" id="liFileLabel">Choose files</label><input class="form-control" type="file" id="liFile"></div>
                                        <div class="col-md-4" id="liAltWrap"><label class="form-label small" for="liAlt">Image description (alt text)</label><input class="form-control" id="liAlt" maxlength="300" placeholder="What the photo shows"></div>
                                        <div class="col-md-2 d-grid"><button type="button" class="btn btn-outline-primary" data-li-action="upload" id="liUploadBtn">Upload</button></div>
                                    </div>
                                    <p class="small text-muted mb-0 mt-2 d-none d-md-block"><i class="bi bi-cloud-arrow-up"></i> You can also drop files here.</p>
                                </div>
                                <div class="mb-2 d-none" id="liUploadProgress">
                                    <div class="d-flex justify-content-between small mb-1"><span id="liUploadLabel">Uploading…</span><span id="liUploadPct">0%</span></div>
                                    <div class="progress" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%"></div></div>
                                </div>
                                <div id="liMediaList" class="li-media-list"></div>
                            </div>
                            <div id="liComposeError" class="alert alert-danger mt-3 d-none" role="alert"></div>
                            <div id="liComposeResult" class="mt-3" aria-live="polite"></div>
                        </div>
                        <div class="card-footer d-flex flex-wrap gap-2 justify-content-between">
                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-outline-primary" id="liSaveDraft">Save draft</button>
                                <button type="button" class="btn btn-outline-secondary" data-li-action="compose-reset">New</button>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-outline-primary" data-li-action="compose-queue">Add to recurring queue</button>
                                <button type="button" class="btn btn-outline-primary" data-li-action="compose-schedule">Schedule</button>
                                <button type="button" class="btn btn-linkedin" data-li-action="compose-publish" id="liPublishBtn">Publish now</button>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="col-xl-5">
                    <div class="position-sticky" style="top:1rem">
                        <h2 class="h6 text-muted">Preview</h2>
                        <div class="li-preview card" id="liPreview" aria-live="polite"></div>
                        <p class="small text-muted mt-2">LinkedIn shortens long posts with "…see more" after about 210 characters. Nothing is sent to LinkedIn until you publish or a scheduled time you approved arrives.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. AI writer --}}
        <section id="li-ai" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-ai" tabindex="0">
            <div class="row g-4">
                <div class="col-xl-5">
                    <form id="liAiForm" class="card card-body">
                        <h2 class="h6">AI LinkedIn writer</h2>
                        <p class="small text-muted">Uses your business profile, brand kit and products. It will not invent customers, numbers or awards; it leaves [placeholders] for facts you must fill in. Everything stays a draft until you approve it.</p>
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
                            <div class="col-12 form-check ms-1" data-ai-for="post variations"><input class="form-check-input" type="checkbox" id="liAiSave" name="save_as_drafts" value="1"><label class="form-check-label" for="liAiSave">Save results as drafts</label></div>
                        </div>
                        <div class="d-flex gap-2 mt-3 align-items-center"><button class="btn btn-linkedin" id="liAiGo"><i class="bi bi-stars"></i> Generate</button><span class="small text-muted" id="liAiCost">Uses AI credits from your wallet.</span></div>
                        <div id="liAiError" class="alert alert-danger mt-3 d-none" role="alert"></div>
                    </form>
                </div>
                <div class="col-xl-7"><div id="liAiResults"><div class="text-muted text-center py-5 border rounded">Generated posts appear here. Edit, then save as draft or open in the editor.</div></div></div>
            </div>
        </section>

        {{-- 5–9. Post lists --}}
        @foreach(['drafts' => 'Drafts', 'scheduled' => 'Scheduled posts', 'published' => 'Published posts', 'failed' => 'Posts that need attention'] as $key => $label)
            <section id="li-{{ $key }}" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-{{ $key }}" tabindex="0">
                <form class="card card-body mb-3 li-filter" data-list="{{ $key }}"><div class="row g-2 align-items-end">
                    <div class="col-md-4"><label class="form-label small" for="li-{{ $key }}-search">Search</label><input class="form-control" id="li-{{ $key }}-search" name="search" maxlength="100" placeholder="Text or title"></div>
                    <div class="col-md-3"><label class="form-label small" for="li-{{ $key }}-dest">Account / page</label><select class="form-select li-dest-filter" id="li-{{ $key }}-dest" name="destination_id"><option value="">All</option></select></div>
                    @if($key === 'drafts')<div class="col-md-2"><label class="form-label small" for="li-drafts-source">Source</label><select class="form-select" id="li-drafts-source" name="source"><option value="">All</option><option value="manual">Written</option><option value="ai">AI</option></select></div>@endif
                    @if($key === 'failed')<div class="col-md-2"><label class="form-label small" for="li-failed-status">Status</label><select class="form-select" id="li-failed-status" name="status"><option value="failed,verification_required,cancelled">All</option><option value="failed">Failed</option><option value="verification_required">Check on LinkedIn</option><option value="cancelled">Cancelled</option></select></div>@endif
                    <div class="col-md-auto d-flex gap-2"><button class="btn btn-primary">Apply</button><button type="reset" class="btn btn-outline-secondary">Clear</button></div>
                </div></form>
                @if($key === 'drafts')
                    <div class="d-flex flex-wrap gap-2 mb-2 align-items-center" id="liBulkBar"><span class="small text-muted" id="liBulkCount">Select drafts to approve or schedule several at once.</span>
                        <button class="btn btn-sm btn-outline-primary" data-li-action="bulk-approve" disabled>Approve selected</button>
                        <button class="btn btn-sm btn-outline-primary" data-li-action="bulk-schedule" disabled>Schedule selected</button></div>
                @endif
                <h2 class="visually-hidden">{{ $label }}</h2>
                <div id="li-list-{{ $key }}"></div>
            </section>
        @endforeach

        {{-- 7. Calendar --}}
        <section id="li-calendar" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-calendar" tabindex="0">
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                <div class="btn-group" role="group" aria-label="Month"><button class="btn btn-outline-secondary" data-li-action="cal-prev" aria-label="Previous month"><i class="bi bi-chevron-left"></i></button><button class="btn btn-outline-secondary" data-li-action="cal-today">Today</button><button class="btn btn-outline-secondary" data-li-action="cal-next" aria-label="Next month"><i class="bi bi-chevron-right"></i></button></div>
                <h2 class="h5 mb-0" id="liCalTitle"></h2>
                <div class="btn-group" role="group" aria-label="View"><button class="btn btn-outline-secondary active" data-li-action="cal-view" data-id="month">Month</button><button class="btn btn-outline-secondary" data-li-action="cal-view" data-id="list">List</button></div>
            </div>
            <div class="small text-muted mb-2"><span class="li-dot bg-primary"></span> Scheduled <span class="li-dot bg-success ms-2"></span> Published <span class="li-dot bg-danger ms-2"></span> Needs attention <span class="li-dot li-dot-slot ms-2"></span> Open recurring slot</div>
            <div id="liCalendar"></div>
        </section>

        {{-- 10. Analytics --}}
        <section id="li-analytics" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-analytics" tabindex="0">
            <form id="liAnalyticsForm" class="card card-body mb-3"><div class="row g-2 align-items-end">
                <div class="col-md-3"><label class="form-label small" for="liPeriod">Period</label><select class="form-select" id="liPeriod" name="period"><option value="today">Today</option><option value="7d">Last 7 days</option><option value="30d" selected>Last 30 days</option><option value="90d">Last 90 days</option><option value="custom">Custom</option></select></div>
                <div class="col-md-2 li-custom d-none"><label class="form-label small" for="liFrom">From</label><input class="form-control" type="date" id="liFrom" name="from"></div>
                <div class="col-md-2 li-custom d-none"><label class="form-label small" for="liTo">To</label><input class="form-control" type="date" id="liTo" name="to"></div>
                <div class="col-md-auto d-flex flex-wrap gap-2"><button class="btn btn-primary">Show</button><button type="button" class="btn btn-outline-primary" data-li-action="export"><i class="bi bi-download"></i> Download CSV</button><button type="button" class="btn btn-outline-primary" data-li-action="sync"><i class="bi bi-arrow-repeat"></i> Update LinkedIn numbers</button></div>
            </div></form>
            <div id="liAnalytics"></div>
        </section>

        {{-- 11. Automation --}}
        <section id="li-automation" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-automation" tabindex="0">
            <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 justify-content-between align-items-center" id="liAutomationState"></div></div>
            <div class="d-flex justify-content-between align-items-center mb-2"><div><h2 class="h5 mb-0">Recurring schedules</h2><p class="small text-muted mb-0">A schedule publishes the next approved post from its queue at each time slot. Empty slots are skipped; nothing is ever written or published without your approval.</p></div><button class="btn btn-primary" data-li-action="schedule-new" disabled>New schedule</button></div>
            <div id="liSchedules"></div>
        </section>

        {{-- 12. Settings --}}
        <section id="li-settings" class="tab-pane fade" role="tabpanel" aria-labelledby="li-tab-settings" tabindex="0">
            <div class="row g-4">
                <div class="col-lg-6"><form id="liSettingsForm" class="card card-body">
                    <h2 class="h6">Publishing settings</h2>
                    <div class="mb-3"><label class="form-label" for="liTz">Time zone for scheduling</label><input class="form-control" id="liTz" name="timezone" list="liTzList" maxlength="64"><datalist id="liTzList"><option value="Asia/Kolkata"><option value="Asia/Dubai"><option value="Asia/Singapore"><option value="Europe/London"><option value="America/New_York"><option value="UTC"></datalist><div class="form-text">Schedules and recurring slots use this time zone. Dhanode keeps the exact moment, so changing it later does not move posts already scheduled.</div></div>
                    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="liSetUtm" name="utm_tracking"><label class="form-check-label" for="liSetUtm">Track shared links by default (utm_source=linkedin)</label></div>
                    <div class="mb-3"><label class="form-label" for="liSetCampaign">Campaign name for links</label><input class="form-control" id="liSetCampaign" name="utm_campaign" maxlength="100" pattern="[A-Za-z0-9._-]*" placeholder="Leave empty for one per post"></div>
                    <div class="mb-3"><label class="form-label" for="liSetReminder">Reminder before a scheduled post (minutes)</label><input class="form-control" type="number" id="liSetReminder" name="reminder_minutes" min="0" max="1440"><div class="form-text">0 turns reminders off.</div></div>
                    <div><button class="btn btn-primary" id="liSettingsSave" disabled>Save settings</button></div>
                </form></div>
                <div class="col-lg-6"><div class="card card-body" id="liConnectionSettings"></div></div>
            </div>
        </section>
    </div>
</div>

{{-- Shared dialog --}}
<div class="modal fade" id="liModal" tabindex="-1" aria-labelledby="liModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><form class="modal-content" id="liModalForm" novalidate>
    <div class="modal-header"><h2 class="modal-title h5" id="liModalTitle"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div id="liModalBody"></div><div id="liModalError" class="text-danger mt-3" role="alert"></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary" id="liModalSave">Save</button></div>
</form></div></div>
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="liToasts" aria-live="polite" aria-atomic="true"></div>
@endsection

@push('styles')
<style>
    .btn-linkedin { --bs-btn-color:#fff; --bs-btn-bg:#0a66c2; --bs-btn-border-color:#0a66c2; --bs-btn-hover-color:#fff; --bs-btn-hover-bg:#004182; --bs-btn-hover-border-color:#004182; --bs-btn-disabled-bg:#0a66c2; --bs-btn-disabled-border-color:#0a66c2; --bs-btn-disabled-color:#fff; }
    /* 12 tabs: they wrap on wide screens and scroll sideways on phones instead of running off the page. */
    .li-tabs { gap:.25rem; flex-wrap:nowrap; overflow-x:auto; scrollbar-width:thin; padding-bottom:2px; }
    @media (min-width: 992px) { .li-tabs { flex-wrap:wrap; overflow-x:visible; } }
    .li-tabs .nav-link { color: var(--dn-text-muted, #6b7280); }
    .li-tabs .nav-link.active { background:#0a66c2; color:#fff; }
    .li-avatar { width:48px; height:48px; border-radius:50%; object-fit:cover; background:#e7f0fa; color:#0a66c2; display:inline-flex; align-items:center; justify-content:center; font-weight:600; flex:none; }
    .li-preview { font-family: -apple-system, "Segoe UI", Roboto, "Noto Sans", "Noto Sans Devanagari", sans-serif; }
    .li-preview .li-text { white-space:pre-wrap; word-break:break-word; }
    .li-preview .li-tag { color:#0a66c2; font-weight:600; }
    .li-preview .li-more { color: var(--dn-text-muted, #6b7280); }
    .li-media-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:2px; margin:0 -1rem; }
    .li-media-grid.li-one { grid-template-columns:1fr; }
    .li-media-grid > div { position:relative; aspect-ratio: 1 / 1; overflow:hidden; background:rgba(10,102,194,.08); }
    .li-media-grid.li-one > div { aspect-ratio:auto; max-height:420px; }
    .li-media-grid img { width:100%; height:100%; object-fit:cover; display:block; }
    .li-media-grid.li-one img { object-fit:contain; max-height:420px; }
    .li-media-more { position:absolute; inset:0; background:rgba(0,0,0,.55); color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.5rem; font-weight:600; }
    .li-media-tile { aspect-ratio: 4 / 3; background:rgba(10,102,194,.08); display:flex; align-items:center; justify-content:center; text-align:center; font-size:.8rem; padding:.5rem; border-radius:4px; }
    .li-doc { border:1px solid var(--bs-border-color); border-radius:6px; margin:0 -1rem; overflow:hidden; }
    .li-doc-page { aspect-ratio: 4 / 3; display:flex; align-items:center; justify-content:center; background:var(--bs-tertiary-bg); font-size:2.5rem; color:#b42318; }
    .li-link { border:1px solid var(--bs-border-color); border-radius:6px; margin:0 -1rem; overflow:hidden; }
    .li-link img { width:100%; aspect-ratio:1.91/1; object-fit:cover; display:block; }
    .li-drop { border-style:dashed !important; transition:background-color .15s, border-color .15s; }
    .li-drop.li-over { background:rgba(10,102,194,.06); border-color:#0a66c2 !important; }
    .li-media-list { display:grid; grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:.5rem; }
    .li-media-item { border:1px solid var(--bs-border-color); border-radius:.5rem; overflow:hidden; font-size:.8rem; background:var(--bs-body-bg); }
    .li-media-item .li-thumb { aspect-ratio: 4 / 3; background:rgba(10,102,194,.08); display:flex; align-items:center; justify-content:center; color:#0a66c2; font-size:1.75rem; }
    .li-media-item .li-thumb img { width:100%; height:100%; object-fit:cover; }
    .li-media-item .li-meta { padding:.4rem .5rem; }
    .li-media-item .li-name { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .li-cal { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); border:1px solid var(--bs-border-color); border-radius:.5rem; overflow:hidden; }
    .li-cal > div { border-right:1px solid var(--bs-border-color); border-bottom:1px solid var(--bs-border-color); min-height:110px; padding:.35rem; font-size:.8rem; }
    .li-cal .li-cal-head { min-height:auto; font-weight:600; text-align:center; background:var(--bs-tertiary-bg); }
    .li-cal .li-cal-out { opacity:.45; }
    .li-cal .li-cal-today { box-shadow: inset 0 0 0 2px #0a66c2; }
    .li-chip { display:block; width:100%; text-align:left; border:0; border-radius:4px; padding:2px 6px; margin-top:3px; font-size:.75rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:#fff; }
    .li-chip-slot { background:transparent; color:inherit; border:1px dashed var(--bs-border-color); }
    .li-dot { display:inline-block; width:10px; height:10px; border-radius:50%; vertical-align:middle; }
    .li-dot-slot { border:1px dashed var(--bs-secondary-color); }
    .li-bars { display:flex; align-items:flex-end; gap:3px; height:140px; }
    .li-bars > div { flex:1; background:#0a66c2; border-radius:3px 3px 0 0; min-height:2px; }
    @media (max-width: 767.98px) { .li-cal { grid-template-columns:1fr; } .li-cal .li-cal-head, .li-cal .li-cal-out.li-cal-empty { display:none; } .li-cal > div { min-height:auto; } }
</style>
@endpush
@push('scripts')<script defer src="{{ asset('admin/assets/js/linkedin-workspace.js') }}?v={{ filemtime(public_path('admin/assets/js/linkedin-workspace.js')) }}"></script>@endpush
