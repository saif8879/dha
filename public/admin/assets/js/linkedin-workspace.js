// LinkedIn workspace. Talks only to Dhanode's own API (/api/v1/businesses/{id}/linkedin);
// LinkedIn tokens never reach the browser. Every action is checked again on the server.
document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('#linkedinWorkspace');
    if (!root) return;
    const $ = id => document.getElementById(id);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const base = `/api/v1/businesses/${encodeURIComponent(root.dataset.business)}/linkedin`;
    const headers = {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Business-Id': root.dataset.business, 'X-Requested-With': 'XMLHttpRequest'};
    if (root.dataset.branch) headers['X-Branch-Id'] = root.dataset.branch;

    const LISTS = {drafts: 'draft', scheduled: 'scheduled,in_queue,queued,publishing', published: 'published', failed: 'failed,verification_required,cancelled'};
    const STATUS_LABEL = {draft: 'Draft', scheduled: 'Scheduled', in_queue: 'In recurring queue', queued: 'Publishing soon', publishing: 'Publishing', published: 'Published',
        failed: 'Failed', cancelled: 'Cancelled', verification_required: 'Check on LinkedIn'};
    // A status pill always says its status in words; the tone only supports the text.
    const STATUS_TONE = {draft: '', scheduled: 'is-info', in_queue: 'is-info', queued: 'is-info', publishing: 'is-info', published: 'is-ok', failed: 'is-bad', cancelled: '', verification_required: 'is-warn'};
    const TYPE_ICON = {text: 'fonts', article: 'link-45deg', image: 'image', multi_image: 'images', video: 'camera-video', document: 'file-earmark-pdf'};
    const TYPE_LABEL = {text: 'Text', article: 'Link', image: 'Photo', multi_image: 'Several photos', video: 'Video', document: 'Document'};
    const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    let ov = null, editing = null, composeKey = null, schedules = [], saving = false, modalAction = null, pendingDate = null, calDays = {};
    const pages = {drafts: 1, scheduled: 1, published: 1, failed: 1};
    const selected = new Set();
    let calMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1), calView = 'month';

    // ---- helpers -------------------------------------------------------------------------------
    async function api(path, {method = 'GET', body, raw = false} = {}) {
        const multipart = body instanceof FormData;
        const response = await fetch(base + path, {credentials: 'same-origin', method, headers: {...headers, ...(body !== undefined && !multipart ? {'Content-Type': 'application/json'} : {})},
            body: body === undefined ? undefined : multipart ? body : JSON.stringify(body)});
        if (raw && response.ok) return response.blob();
        const result = await response.json().catch(() => ({}));
        if (!response.ok || result.success === false) {
            const fields = result.errors || result.error?.fields || {};
            const error = new Error(Object.values(fields).flat().join(' ') || result.message || (response.status === 429 ? 'Too many requests. Wait a minute and try again.' : `Request failed (${response.status})`));
            error.fields = fields; error.code = result.error?.code; error.status = response.status;
            throw error;
        }
        return {data: result.data, message: result.message};
    }
    const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2));
    const can = action => !!ov?.permissions?.[action];
    // The API checks linkedin.create to add a post and linkedin.update to change a saved one (its text or its files).
    const canWrite = post => post ? can('update') : can('create');
    const hasAccount = () => !!ov?.configured && (ov?.connections?.length ?? 0) > 0;
    const fmt = iso => iso ? new Date(iso).toLocaleString('en-IN', {dateStyle: 'medium', timeStyle: 'short'}) : '—';
    // Why scheduled posts do or do not go out on time. The server works the state out from two heartbeats:
    // the Laravel scheduler's own one and the one written by the LinkedIn step it runs every minute.
    const schedulerInfo = s => {
        const state = s.state || (s.healthy ? 'running' : 'not_running');
        const ran = iso => iso ? `last ran ${fmt(iso)}` : 'never ran on this server';
        return ({
            running: {ok: true, label: 'Running', text: 'running'},
            failing: {ok: false, label: 'LinkedIn step failing', text: `runs, but its LinkedIn step failed at ${fmt(s.error_at)}. Ask the platform administrator to run "php artisan linkedin:check" on the server`},
            linkedin_stopped: {ok: false, label: 'LinkedIn step not running', text: `the server's scheduler runs, but its LinkedIn step ${ran(s.last_run_at)}. Ask the platform administrator to check that the scheduler runs this version of Dhanode`},
        })[state] || {ok: false, label: 'Not running', text: `not running (${ran(s.platform_last_run_at || s.last_run_at)}). Ask the platform administrator to start the Laravel scheduler: a cron entry that runs "php artisan schedule:run" every minute`};
    };
    const badge = status => `<span class="mkt-status ${STATUS_TONE[status] ?? ''}">${esc(STATUS_LABEL[status] || status)}</span>`;
    const tag = html => `<span class="mkt-status is-plain">${html}</span>`;
    const pill = (ok, label) => `<span class="mkt-status ${ok === true ? 'is-ok' : ok === false ? 'is-bad' : ''}">${esc(label)}</span>`;
    const CALLOUT_ICON = {'': 'info-circle', 'is-ok': 'check-circle', 'is-warn': 'exclamation-triangle', 'is-bad': 'exclamation-octagon'};
    const callout = (html, tone = '', extra = '') => `<div class="mkt-callout ${tone} ${extra}"><i class="bi bi-${CALLOUT_ICON[tone] || 'info-circle'}" aria-hidden="true"></i><div class="flex-grow-1 li-min0">${html}</div></div>`;
    const emptyState = (icon, title, text = '', action = '', compact = false) => `<div class="mkt-empty${compact ? ' is-compact' : ''}"><div class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-${icon}"></i></div><p class="mkt-empty-title">${title}</p>${text ? `<p class="mkt-empty-text">${text}</p>` : ''}${action ? `<div class="d-flex flex-wrap gap-2 justify-content-center">${action}</div>` : ''}</div>`;
    const skeleton = (rows = 3) => `<div class="mkt-panel-body" aria-hidden="true">${'<span class="mkt-skel w-25"></span><span class="mkt-skel w-75"></span><span class="mkt-skel w-50 mb-4"></span>'.repeat(rows)}</div><span class="visually-hidden">Loading…</span>`;
    const initials = name => esc(String(name || '?').split(/\s+/).map(p => p[0]).slice(0, 2).join('').toUpperCase());
    const avatar = (url, name, size = 48) => url ? `<img src="${esc(url)}" alt="" class="li-avatar" style="width:${size}px;height:${size}px" referrerpolicy="no-referrer">` : `<span class="li-avatar" style="width:${size}px;height:${size}px" aria-hidden="true">${initials(name)}</span>`;
    const linkedinUrl = url => typeof url === 'string' && /^https:\/\/www\.linkedin\.com\//.test(url) ? url : null;
    const metric = value => value === null || value === undefined ? '<span class="mkt-na">Not available</span>' : esc(Number(value).toLocaleString('en-IN'));
    const destLabel = d => d ? `${d.name} · ${d.type === 'organization' ? 'Company page' : 'Personal profile'}` : 'Not chosen';
    const postTitle = p => p.title || (p.commentary || '').split('\n')[0].slice(0, 100) || 'Untitled post';
    const typeIcon = type => `<span class="li-type-icon" title="${esc(TYPE_LABEL[type] || type)}"><i class="bi bi-${TYPE_ICON[type] || 'fonts'}" aria-hidden="true"></i><span class="visually-hidden">${esc(TYPE_LABEL[type] || type)} post</span></span>`;
    const external = '<i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span class="visually-hidden"> (opens in a new tab)</span>';

    function toast(message, type = 'success') {
        const el = document.createElement('div');
        el.className = `toast align-items-center text-bg-${type} border-0`;
        el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
        el.innerHTML = `<div class="d-flex"><div class="toast-body">${esc(message)}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
        $('liToasts').appendChild(el);
        const t = new bootstrap.Toast(el, {delay: type === 'danger' ? 9000 : 5000});
        el.addEventListener('hidden.bs.toast', () => el.remove());
        t.show();
    }
    function notice(html, type = 'info') {
        const tone = {success: 'is-ok', danger: 'is-bad', warning: 'is-warn'}[type] || '';
        $('liNotice').innerHTML = html ? callout(html, tone, 'mb-3') : '';
    }
    const fail = error => toast(error.message, 'danger');
    // Error boxes keep their icon: the message goes next to it, never over it.
    function composeError(html) { const box = $('liComposeError'); box.innerHTML = html ? `<i class="bi bi-exclamation-octagon" aria-hidden="true"></i><div class="flex-grow-1 li-min0">${html}</div>` : ''; box.classList.toggle('d-none', !html); }
    function aiError(html) { const box = $('liAiError'); box.innerHTML = html ? `<i class="bi bi-exclamation-octagon" aria-hidden="true"></i><div class="flex-grow-1 li-min0">${html}</div>` : ''; box.classList.toggle('d-none', !html); }

    // ---- shared dialog -------------------------------------------------------------------------
    const modal = new bootstrap.Modal($('liModal'), {backdrop: 'static'});
    $('liModal').addEventListener('hide.bs.modal', e => { if (saving) e.preventDefault(); });
    function open(title, html, action, label = 'Save', danger = false) {
        $('liModalTitle').textContent = title; $('liModalBody').innerHTML = html; $('liModalError').textContent = '';
        $('liModalSave').textContent = label; $('liModalSave').hidden = !action;
        $('liModalSave').className = `btn ${danger ? 'btn-danger' : 'btn-primary'}`;
        modalAction = action; modal.show();
    }
    const confirmAction = (title, text, action, label, danger = false) => open(title, `<p class="mb-0">${text}</p>`, action, label, danger);
    $('liModalForm').addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || !modalAction) return;
        if (!event.currentTarget.checkValidity()) { event.currentTarget.reportValidity(); return; }
        saving = true; $('liModalSave').disabled = true; $('liModalError').textContent = '';
        try { const keepOpen = await modalAction(new FormData(event.currentTarget)); saving = false; if (keepOpen !== true) modal.hide(); }
        catch (error) { $('liModalError').textContent = error.message; }
        finally { saving = false; $('liModalSave').disabled = false; }
    });

    // ---- overview ------------------------------------------------------------------------------
    async function loadOverview() {
        ov = (await api('')).data;
        const s = ov.summary;
        // One strip of numbers. A number LinkedIn or Dhanode does not have is shown as "Not available", never as 0.
        const kpis = [
            ['Connected accounts', s.connected_accounts, 'person-badge', '', 'accounts'], ['Published', s.published, 'check2-circle', '', 'published'],
            ['Scheduled', s.scheduled, 'clock', '', 'scheduled'], ['Drafts', s.drafts, 'file-earmark-text', '', 'drafts'], ['Failed', s.failed, 'x-octagon', '', 'failed'],
            ['Next 7 days', s.upcoming_7_days, 'calendar-week', 'Scheduled', 'calendar'],
            ['Success rate', s.success_rate === null ? null : `${s.success_rate}%`, 'percent', 'Dhanode publishing'],
            ['Impressions', s.impressions, 'eye', 'From LinkedIn'], ['Engagement', s.engagement, 'hand-thumbs-up', 'From LinkedIn'], ['Followers', s.followers, 'people', 'From LinkedIn'],
        ];
        $('liStats').classList.remove('d-none');
        $('liStats').innerHTML = kpis.map(([label, value, icon, hint, tab]) => {
            const shown = value === null || value === undefined ? '<span class="mkt-na">Not available</span>' : esc(typeof value === 'number' ? value.toLocaleString('en-IN') : value);
            const inner = `<p class="mkt-kpi-label"><i class="bi bi-${icon}" aria-hidden="true"></i> ${label}</p><p class="mkt-kpi-value">${shown}</p>${hint ? `<p class="mkt-kpi-hint">${hint}</p>` : ''}`;
            const alert = label === 'Failed' && value > 0 ? ' is-alert' : '';
            return tab ? `<a class="mkt-kpi${alert}" href="#${tab}" data-li-goto="${tab}">${inner}</a>` : `<div class="mkt-kpi">${inner}</div>`;
        }).join('');
        $('liStats').setAttribute('aria-busy', 'false');

        const setup = [];
        if (!ov.configured) setup.push(callout(esc(ov.setup_message)));
        else if (!ov.connections.length) setup.push(callout(`<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center"><span>Connect a LinkedIn profile to start publishing.</span>${can('manage') ? '<button type="button" class="btn btn-sm btn-primary" data-li-action="connect">Connect LinkedIn</button>' : '<span class="small">Ask a business admin to connect LinkedIn.</span>'}</div>`));
        if (s.verification_required) setup.push(callout(`${esc(s.verification_required)} post(s) may already be on LinkedIn. <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-li-goto="failed">Check them</button> before trying again.`, 'is-warn'));
        if (ov.queue?.stuck) setup.push(callout(`<strong>${esc(ov.queue.stuck)} post(s) have been waiting to publish for more than 5 minutes.</strong> They will go out as soon as our system catches up. If this message stays, please contact support.`, 'is-bad'));
        if (ov.settings.automation_paused) setup.push(callout('Automation is paused. Scheduled posts are waiting. <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-li-goto="automation">Resume</button>', 'is-warn'));
        ov.connections.filter(c => ['expiring', 'expired', 'reconnect_required'].includes(c.token_state)).forEach(c => setup.push(callout(`${esc(c.name)}: ${c.token_state === 'expiring' ? `LinkedIn access ends in ${esc(c.expires_in_days)} day(s).` : 'LinkedIn access has ended.'} Reconnect to keep scheduled posts going. ${c.connected_by_me && can('manage') ? '<button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-li-action="connect">Reconnect</button>' : ''}`, c.token_state === 'expiring' ? 'is-warn' : 'is-bad')));
        const sched = schedulerInfo(ov.scheduler);
        if (!sched.ok && ov.configured) setup.push(callout(`Scheduled posts, recurring queues and videos are not being sent: the scheduler ${esc(sched.text)}. Publish now still works for text, link, photo and document posts.`, 'is-bad'));
        $('liSetup').innerHTML = setup.join('');

        $('liUpcoming').innerHTML = ov.upcoming.length
            ? `<ul class="mkt-rows">${ov.upcoming.map(p => `<li class="mkt-row">${typeIcon(p.post_type)}<div class="mkt-row-main"><button type="button" class="li-row-title" data-li-action="details" data-id="${esc(p.id)}">${esc(p.title || (p.commentary || '').slice(0, 90) || 'Untitled')}</button><p class="mkt-row-meta"><span>${esc(p.scheduled_local)}</span><span>${esc(destLabel(p.destination))}</span></p></div><div class="mkt-row-side">${badge(p.status)}</div></li>`).join('')}</ul>`
            : emptyState('calendar2-check', 'Nothing scheduled', 'Posts you schedule appear here, soonest first.', can('create') && hasAccount() ? '<button type="button" class="btn btn-sm btn-outline-primary" data-li-action="new-post">Write a post</button>' : '', true);

        const plan = ov.plan, usage = ov.usage, ready = hasAccount();
        const limit = (used, max) => max === null ? `${esc(used)} (no limit)` : `${esc(used)} of ${esc(max)}`;
        $('liHealth').innerHTML = `<dl class="mkt-dl">
            <dt>LinkedIn</dt><dd>${ov.configured ? pill(true, 'Ready') : pill(null, 'Not available yet')}</dd>
            <dt>Scheduler</dt><dd>${pill(sched.ok, sched.label)}${sched.ok ? '' : `<span class="d-block small mkt-muted mt-1">The scheduler ${esc(sched.text)}.</span>`}</dd>
            <dt>Automation</dt><dd>${!ready ? 'Off until a LinkedIn account is connected' : ov.settings.automation_paused ? pill(null, 'Paused') : pill(true, 'On')}</dd>
            <dt>Accounts</dt><dd>${limit(usage.accounts, plan.accounts)}</dd>
            <dt>Posts this month</dt><dd>${plan.publishing ? limit(usage.monthly_posts, plan.monthly_posts) : 'Not in your plan'}</dd>
            <dt>Scheduled posts</dt><dd>${limit(usage.scheduled_posts, plan.scheduled_posts)}</dd>
            <dt>Company pages</dt><dd>${plan.company_pages ? 'Available' : (ov.capabilities.company_pages ? 'Not in your plan' : 'Requires LinkedIn approval')}</dd>
            <dt>LinkedIn analytics</dt><dd>${ov.analytics.available ? 'Available' : 'Not available'}</dd>
            <dt>Time zone</dt><dd>${esc(ov.settings.timezone)}</dd></dl>`;
        $('liHealth').setAttribute('aria-busy', 'false');

        // Counters on tabs.
        const counts = {drafts: s.drafts, scheduled: s.scheduled, failed: s.failed + s.verification_required};
        root.querySelectorAll('[data-li-count]').forEach(el => { const n = counts[el.dataset.liCount]; el.textContent = n || ''; el.className = `badge rounded-pill ms-1 ${el.dataset.liCount === 'failed' ? 'text-bg-danger' : 'text-bg-secondary'} ${n ? '' : 'd-none'}`; });
        // Buttons that need a role.
        // Posts need a connected LinkedIn account: until then the create buttons stay off and say why.
        document.querySelectorAll('[data-li-action="new-post"]').forEach(b => { b.disabled = !can('create') || !ready; b.title = ready ? '' : 'Connect a LinkedIn account to create posts.'; });
        $('liCreateHint')?.classList.toggle('d-none', ready || !can('create'));
        // The page's Connect button adds an account, so a full plan turns it off. Reconnect buttons on the cards are drawn
        // later (renderAccounts) and stay on: renewing a sign-in is allowed on a full plan.
        const accountsFull = plan.accounts !== null && usage.accounts >= plan.accounts;
        root.querySelectorAll('[data-li-action="connect"]').forEach(b => {
            b.disabled = !can('manage') || !ov.configured || accountsFull;
            b.title = accountsFull ? `Your plan allows ${plan.accounts} LinkedIn account(s). Disconnect one to connect another.` : '';
        });
        root.querySelectorAll('[data-li-action="schedule-new"]').forEach(b => b.disabled = !can('manage') || !ov.destinations.length);
        $('liSettingsSave').disabled = !can('manage');
        $('liAiGo').disabled = !can('create') || !ov.plan.ai;
        $('liAiCost').textContent = ov.plan.ai ? 'Uses AI credits from your wallet. Nothing is published automatically.' : 'The AI writer is not part of your plan.';
        // Destination pickers.
        root.querySelectorAll('.li-dest-filter').forEach(sel => { const v = sel.value; sel.innerHTML = '<option value="">All accounts</option>' + ov.destinations.map(d => `<option value="${esc(d.id)}">${esc(destLabel(d))}</option>`).join(''); sel.value = v; });
        fillDestinations(editing?.destination);
        fillAiOptions();
        renderAccounts(); renderSettings();
    }

    // ---- accounts ------------------------------------------------------------------------------
    function renderAccounts() {
        const scopeName = {openid: 'Sign in', profile: 'Name and photo', email: 'Email', w_member_social: 'Post on profile', w_organization_social: 'Post on company pages',
            r_organization_social: 'Read page posts', rw_organization_admin: 'Page admin and statistics', r_member_postAnalytics: 'Post statistics'};
        const state = {valid: ['is-ok', 'Connected'], expiring: ['is-warn', 'Expires soon'], expired: ['is-bad', 'Expired'], reconnect_required: ['is-bad', 'Reconnect needed'], disconnected: ['', 'Disconnected']};
        $('liAccounts').innerHTML = ov.connections.length ? ov.connections.map(c => {
            const [tone, label] = state[c.token_state] || ['', c.token_state];
            const actions = [
                can('manage') ? `<button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="check" data-id="${esc(c.id)}">Check connection</button>` : '',
                can('manage') && c.connected_by_me ? '<button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="connect">Reconnect</button>' : '',
                can('manage') ? `<button type="button" class="btn btn-sm btn-outline-danger ms-auto" data-li-action="disconnect" data-id="${esc(c.id)}" data-name="${esc(c.name)}">Disconnect</button>` : '',
            ].join('');
            return `<div class="col-lg-6"><section class="mkt-panel h-100 d-flex flex-column" aria-label="${esc(c.name)}">
                <div class="mkt-panel-head"><div class="d-flex gap-3 align-items-center li-min0">${avatar(c.picture_url, c.name, 40)}<div class="li-min0"><h3 class="text-truncate">${esc(c.name)}</h3><p>Connected by ${esc(c.connected_by_me ? 'you' : c.connected_by)} · ${esc(fmt(c.connected_at))}</p></div></div><span class="mkt-status ${tone}">${esc(label)}</span></div>
                <div class="mkt-panel-body flex-grow-1">
                    <dl class="mkt-dl">
                        <dt>Access ends</dt><dd>${c.expires_at ? `${esc(fmt(c.expires_at))} (${esc(c.expires_in_days)} days)` : 'Unknown'}</dd>
                        <dt>Renewal</dt><dd>${c.auto_refresh ? 'Renews automatically' : 'LinkedIn does not renew it automatically for this app; reconnect before it ends'}</dd>
                        <dt>Allowed</dt><dd><span class="d-flex flex-wrap gap-1">${(c.scopes || []).map(s => tag(esc(scopeName[s] || s))).join('') || '—'}</span></dd>
                        ${c.last_checked_at ? `<dt>Last checked</dt><dd>${esc(fmt(c.last_checked_at))}</dd>` : ''}
                    </dl>
                    ${c.last_error ? callout(esc(c.last_error), 'is-warn', 'mt-3') : ''}
                    <h4 class="mkt-section-title mt-3 mb-1">Can post as</h4>
                    <ul class="mkt-rows li-dest-rows">${(c.destinations || []).map(d => `<li class="mkt-row">${avatar(d.logo_url, d.name, 24)}<div class="mkt-row-main"><span class="mkt-row-title">${esc(d.name)}</span><p class="mkt-row-meta">${d.type === 'organization' ? `Company page (${esc(d.role)})` : 'Personal profile'}</p></div>${d.is_active ? '' : '<span class="mkt-status">Inactive</span>'}</li>`).join('') || '<li class="small mkt-muted">No profile or page yet.</li>'}</ul>
                </div>
                ${actions ? `<div class="mkt-panel-foot">${actions}</div>` : ''}
            </section></div>`;
        }).join('') : `<div class="col-12"><div class="mkt-panel">${emptyState('linkedin', 'No LinkedIn account connected yet',
            !ov.configured ? esc(ov.setup_message) : can('manage') ? 'Press Connect LinkedIn to write, schedule and publish posts from Dhanode.' : 'Ask a business admin to connect LinkedIn.')}</div></div>`;
    }
    async function connect() {
        const {data} = await api('/connect', {method: 'POST', body: {client: 'web'}});
        if (!/^https:\/\/www\.linkedin\.com\/oauth\/v2\/authorization\?/.test(data.url)) throw new Error('Unexpected sign-in address. Nothing was opened.');
        window.location.assign(data.url);
    }

    // ---- composer ------------------------------------------------------------------------------
    // What each post type takes. The server applies the same rules (LinkedInPostService::mediaProblem).
    const TYPES = {
        text: {media: null, help: 'Text only. Line breaks, emoji and #hashtags work.'},
        article: {media: 'image', max: 1, title: 'Thumbnail image (optional)', help: 'LinkedIn does not read the page for you: give the link a title. A description and a thumbnail image are optional.'},
        image: {media: 'image', max: 1, title: 'Photo', help: 'One photo with your text.'},
        multi_image: {media: 'image', min: 2, max: 20, title: 'Photos', help: '2 to 20 photos, shown as a gallery.'},
        video: {media: 'video', max: 1, title: 'Video', help: 'One MP4 video. LinkedIn processes it for a few minutes before the post appears.'},
        document: {media: 'document', max: 1, title: 'Document', help: 'One PDF, Word or PowerPoint file. LinkedIn shows it as pages people can swipe through.'},
    };
    const FILES = () => ({
        image: {ext: ['jpg', 'jpeg', 'png', 'gif'], max: (ov?.limits?.image_max_mb || 10) * 1048576, rule: `JPG, PNG or GIF, up to ${ov?.limits?.image_max_mb || 10} MB each.`},
        video: {ext: ['mp4'], min: 75 * 1024, max: (ov?.limits?.video_max_mb || 500) * 1048576, rule: `MP4, 75 KB to ${ov?.limits?.video_max_mb || 500} MB, 3 seconds to 30 minutes.`},
        document: {ext: ['pdf', 'doc', 'docx', 'ppt', 'pptx'], max: (ov?.limits?.document_max_mb || 100) * 1048576, rule: `PDF, DOC, DOCX, PPT or PPTX, up to ${ov?.limits?.document_max_mb || 100} MB and 300 pages.`},
    });
    const mb = bytes => bytes < 1048576 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1048576).toFixed(bytes < 10485760 ? 1 : 0)} MB`;
    const thumbs = new Map(); // media id -> small data: URL of a photo, made once from the chosen file or the stored copy
    let dirty = false, uploading = false, publishing = false;
    const backupKey = `li-compose-${root.dataset.business}`;

    // What the person may do with the post in the editor. These match the API's checks:
    // linkedin.create adds a post and publishes, schedules or queues it; linkedin.update changes a saved post and its files.
    function composeRights() {
        const editable = editing ? !!editing.actions?.edit : hasAccount();
        return {
            editable,
            write: editable && canWrite(editing),
            act: editable && can('create'),
            // A new post is saved first (create), then the file is added to it (update).
            media: editable && can('update') && (!!editing || can('create')),
        };
    }
    function syncMediaControls() {
        const off = !composeRights().media || uploading || publishing;
        ['liFile', 'liAlt', 'liUploadBtn'].forEach(id => { $(id).disabled = off; });
    }

    function fillDestinations(current) {
        const sel = $('liDestination');
        if (!ov) return;
        const options = ov.destinations.slice();
        if (current && !options.some(d => d.id === current.id)) options.push({...current, foreign: true});
        sel.innerHTML = '<option value="">Choose later</option>' + options.map(d => `<option value="${esc(d.id)}" ${d.foreign ? 'disabled' : ''}>${esc(destLabel(d))}${d.foreign ? ' (only its owner can use it)' : ''}</option>`).join('');
        sel.value = current?.id || (ov.destinations.length === 1 ? ov.destinations[0].id : '');
        $('liDestinationHelp').textContent = ov.destinations.length ? 'Personal profiles can only be used by the person who connected them.' : 'Connect LinkedIn in the Accounts tab first.';
    }
    function formData() {
        const type = $('liType').value;
        const data = {title: $('liTitle').value.trim() || null, commentary: $('liCommentary').value, destination_id: $('liDestination').value || null, language: $('liLanguage').value, post_type: type};
        if (type === 'article') Object.assign(data, {article_url: $('liArticleUrl').value.trim() || null, article_title: $('liArticleTitle').value.trim() || null, article_description: $('liArticleDescription').value.trim() || null, utm_tracking: $('liUtm').checked});
        return data;
    }
    function composeStatus(extra = '') {
        $('liComposeStatus').innerHTML = (editing ? `${badge(editing.status)}${editing.approved && editing.status !== 'published' ? ` ${tag('Approved')}` : ''}` : 'Not saved') + extra;
    }
    function setCompose(post, {keepResult = false} = {}) {
        editing = post;
        $('liPostId').value = post?.id || '';
        $('liComposeTitle').textContent = !post ? 'New LinkedIn post' : post.status === 'published' ? 'Published LinkedIn post' : 'Edit LinkedIn post';
        $('liTitle').value = post?.title || '';
        $('liCommentary').value = post?.commentary || '';
        $('liLanguage').value = post?.language || 'English';
        $('liType').value = post?.post_type || 'text';
        $('liArticleUrl').value = post?.article_url || ''; $('liArticleTitle').value = post?.article_title || ''; $('liArticleDescription').value = post?.article_description || '';
        $('liUtm').checked = post ? !!post.utm_tracking : !!ov?.settings?.utm_tracking;
        composeError('');
        if (!keepResult) $('liComposeResult').innerHTML = '';
        fillDestinations(post?.destination);
        // A new post needs a connected account and the create right; a saved post keeps its own edit rights and needs the update right.
        const rights = composeRights();
        $('liComposeForm').querySelectorAll('input,textarea,select,button').forEach(el => { if (el.dataset.liAction !== 'compose-reset') el.disabled = !rights.write; });
        $('liComposeNeedsAccount')?.classList.toggle('d-none', !!post || hasAccount());
        markClean();
        if (post && !rights.write) composeStatus(` <span class="small mkt-muted">${rights.editable ? 'Read only: your role cannot change saved posts' : 'Read only in this state'}</span>`);
        updateTypeUI(); renderMedia(); preview(); showOutcome(post);
        setPublishing(publishing);
    }
    // Only the media part changes (after an upload or a removal); what the person is typing stays as it is.
    function applyMedia(post) {
        editing = {...post, title: editing?.title, commentary: editing?.commentary};
        $('liPostId').value = post.id;
        if (TYPES[post.post_type]) $('liType').value = post.post_type;
        updateTypeUI(); renderMedia(); preview();
        composeStatus(dirty ? ' <span class="small mkt-muted">Unsaved changes</span>' : '');
    }
    function showOutcome(post) {
        if (!post) return;
        const box = $('liComposeResult');
        if (post.status === 'published') {
            const url = linkedinUrl(post.linkedin_post_url);
            box.innerHTML = callout(`<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between"><span>Published on LinkedIn${post.published_at ? ' on ' + esc(fmt(post.published_at)) : ''}.</span><span class="d-flex flex-wrap gap-2">${url ? `<a class="btn btn-sm btn-outline-secondary" href="${esc(url)}" target="_blank" rel="noopener noreferrer">View on LinkedIn ${external}</a>` : ''}<button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="compose-reset">Write another post</button></span></div>`, 'is-ok');
        } else if (post.status === 'failed' && post.last_error) {
            // What the person can do next depends on why LinkedIn refused it.
            const reconnect = ['LINKEDIN_TOKEN_INVALID', 'LINKEDIN_TOKEN_EXPIRED', 'LINKEDIN_REFRESH_FAILED', 'LINKEDIN_NOT_CONNECTED', 'LINKEDIN_SCOPE_MISSING', 'LINKEDIN_NO_TOKEN'].includes(post.error_code);
            const admin = ['LINKEDIN_VERSION', 'LINKEDIN_PAGES_DISABLED'].includes(post.error_code);
            const owner = ov?.connections.find(c => (c.destinations || []).some(d => d.id === post.destination?.id));
            const next = reconnect ? ((owner ? owner.connected_by_me : true) && can('manage') ? 'Reconnect LinkedIn, then press Publish now again. <button type="button" class="btn btn-sm btn-outline-danger ms-1" data-li-action="connect">Reconnect LinkedIn</button>' : 'Ask the person who connected this LinkedIn account to reconnect it, then press Publish now again.')
                : admin ? 'This needs your platform administrator; the post itself is fine.'
                : 'Change the post if needed, then press Publish now again.';
            composeError(`<strong>Not published.</strong> ${esc(post.last_error)}<div class="small mt-2">${next}</div>`);
        } else if (post.status === 'verification_required') {
            box.innerHTML = callout(`${esc(post.last_error || 'LinkedIn did not confirm the post.')} <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-li-action="verify" data-id="${esc(post.id)}">I checked LinkedIn</button>`, 'is-warn');
        } else if (['queued', 'publishing'].includes(post.status)) {
            box.innerHTML = `<div class="mkt-callout" role="status"><span class="spinner-border spinner-border-sm flex-shrink-0 mt-1" aria-hidden="true"></span><div>${esc(post.last_error || 'Sending to LinkedIn…')} You can leave this page: the result appears under Published or Needs attention.</div></div>`;
        }
    }

    // Unsaved work: marked, kept in this browser until saved, and the page asks before it is lost.
    function markDirty() {
        if (!dirty) { dirty = true; composeStatus(' <span class="small mkt-muted">Unsaved changes</span>'); }
        clearTimeout(markDirty.timer); markDirty.timer = setTimeout(backup, 600);
    }
    // Opening or saving a post marks the editor clean; the browser copy is removed only once the text is saved or discarded.
    function markClean() { dirty = false; clearTimeout(markDirty.timer); composeStatus(); }
    function forgetBackup() { try { localStorage.removeItem(backupKey); } catch { /* storage blocked */ } }
    function backup() { if (dirty) try { localStorage.setItem(backupKey, JSON.stringify({id: editing?.id || null, at: Date.now(), ...formData()})); } catch { /* storage full or blocked */ } }
    function savedBackup() { try { return JSON.parse(localStorage.getItem(backupKey) || 'null'); } catch { return null; } }
    function offerRestore() {
        const saved = savedBackup();
        if (!saved || !(saved.commentary || '').trim() || (!can('create') && !can('update'))) return;
        if (Date.now() - saved.at > 7 * 864e5) { try { localStorage.removeItem(backupKey); } catch { /* ignore */ } return; }
        $('liComposeResult').innerHTML = callout(`<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between"><span>You have unsaved post text from ${esc(fmt(new Date(saved.at).toISOString()))}.</span><span class="d-flex gap-2"><button type="button" class="btn btn-sm btn-outline-primary" data-li-action="restore">Restore it</button><button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="discard-backup">Discard</button></span></div>`);
    }
    async function restoreBackup() {
        const saved = savedBackup();
        if (!saved) return;
        let post = null;
        if (saved.id) post = await api(`/posts/${saved.id}`).then(r => r.data, () => null);
        if (post && (!post.actions.edit || !can('update'))) { post = null; toast('That post can no longer be changed, so the text goes into a new post.', 'info'); }
        if (!post && !can('create')) { toast('Your role cannot create LinkedIn posts, so the saved text cannot be restored here.', 'warning'); return; }
        composeKey = null; setCompose(post);
        $('liTitle').value = saved.title || ''; $('liCommentary').value = saved.commentary || ''; $('liLanguage').value = saved.language || 'English';
        if (saved.destination_id && [...$('liDestination').options].some(o => o.value === saved.destination_id && !o.disabled)) $('liDestination').value = saved.destination_id;
        if (TYPES[saved.post_type] && ![...$('liType').options].find(o => o.value === saved.post_type)?.disabled) $('liType').value = saved.post_type;
        $('liArticleUrl').value = saved.article_url || ''; $('liArticleTitle').value = saved.article_title || ''; $('liArticleDescription').value = saved.article_description || '';
        updateTypeUI(); preview(); markDirty(); show('compose');
    }
    // Opening another post or starting a new one first asks before unsaved changes are dropped.
    function leaveCompose(next) {
        if (!dirty) return next();
        confirmAction('Discard unsaved changes?', 'You changed the post in the editor and did not save it.', async () => { markClean(); forgetBackup(); await next(); }, 'Discard changes', true);
    }

    function updateTypeUI() {
        const type = $('liType').value, rules = TYPES[type] || TYPES.text;
        $('liTypeHelp').textContent = rules.help;
        $('liArticleFields').classList.toggle('d-none', type !== 'article');
        $('liMediaBox').classList.toggle('d-none', !rules.media);
        if (!rules.media) return;
        const files = FILES()[rules.media], count = (editing?.media || []).length;
        $('liMediaTitle').textContent = rules.title;
        const rights = composeRights();
        $('liMediaRules').textContent = files.rule + (rules.min ? ` Add ${rules.min} to ${rules.max} photos (${count} added).` : '')
            + (rights.write && !rights.media ? ' Your role can write posts but cannot add files to them.' : '');
        const input = $('liFile');
        input.accept = files.ext.map(e => '.' + e).join(',');
        input.multiple = type === 'multi_image';
        $('liFileLabel').textContent = type === 'multi_image' ? 'Choose photos' : rules.media === 'image' ? (count ? 'Choose another photo' : 'Choose a photo') : rules.media === 'video' ? 'Choose an MP4 video' : 'Choose a document';
        $('liAltWrap').classList.toggle('d-none', rules.media !== 'image');
        $('liUploadBtn').textContent = rules.max === 1 && count ? 'Replace' : 'Upload';
    }
    // Types that cannot hold the attached files cannot be chosen until the files are removed.
    function syncTypeOptions() {
        const kinds = (editing?.media || []).map(m => m.kind);
        [...$('liType').options].forEach(o => {
            const rules = TYPES[o.value];
            o.disabled = kinds.length > 0 && (!rules.media || kinds.some(k => k !== rules.media) || kinds.length > rules.max);
        });
    }
    // The site's security policy allows data: images but not blob: URLs, so a photo is shown as a small JPEG data URL.
    async function thumbnailOf(blob) {
        const bitmap = await createImageBitmap(blob);
        const scale = Math.min(1, 640 / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale)); canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const g = canvas.getContext('2d');
        g.fillStyle = '#fff'; g.fillRect(0, 0, canvas.width, canvas.height);
        g.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();
        return canvas.toDataURL('image/jpeg', 0.82);
    }
    function thumbHtml(m) {
        const url = thumbs.get(m.id);
        if (m.kind === 'image') return url ? `<img src="${esc(url)}" alt="${esc(m.alt_text || '')}">` : '<i class="bi bi-image" aria-hidden="true"></i>';
        if (m.kind === 'video') return '<i class="bi bi-camera-video" aria-hidden="true"></i>';
        return `<i class="bi bi-${/\.pdf$/i.test(m.name || '') ? 'file-earmark-pdf' : /\.pptx?$/i.test(m.name || '') ? 'file-earmark-slides' : 'file-earmark-word'}" aria-hidden="true"></i>`;
    }
    function renderMedia() {
        const media = editing?.media || [], canEdit = !!editing?.actions?.edit && can('update') && !publishing;
        const state = {uploading: ['is-info', 'Sending to LinkedIn'], processing: ['is-info', 'LinkedIn is processing'], available: ['is-ok', 'Ready on LinkedIn'], failed: ['is-bad', 'LinkedIn could not use it']};
        $('liMediaList').innerHTML = media.map(m => `<div class="li-media-item"><div class="li-thumb" data-thumb="${esc(m.id)}">${thumbHtml(m)}</div>
            <div class="li-meta"><span class="li-name" title="${esc(m.name)}">${esc(m.name || m.kind)}</span><span class="mkt-muted">${mb(m.size_bytes)}${m.alt_text ? ' · has alt text' : ''}</span>
            ${state[m.upload_status] ? `<span class="d-block mt-1"><span class="mkt-status ${state[m.upload_status][0]}">${state[m.upload_status][1]}</span></span>` : ''}
            ${m.error ? `<span class="li-text-bad d-block small">${esc(m.error)}</span>` : ''}
            ${canEdit ? `<button type="button" class="btn btn-sm btn-link text-danger p-0 mt-1" data-li-action="remove-media" data-id="${esc(m.id)}" aria-label="Remove ${esc(m.name)}"><i class="bi bi-trash" aria-hidden="true"></i> Remove</button>` : ''}</div></div>`).join('');
        syncTypeOptions();
        loadThumbs(media);
    }
    // Stored photos are fetched once through the API (the browser sends the session; nothing is public).
    async function loadThumbs(media) {
        for (const m of media.filter(x => x.kind === 'image' && !thumbs.has(x.id))) {
            thumbs.set(m.id, null);
            try {
                const blob = await api(`/posts/${editing.id}/media/${m.id}/file`, {raw: true});
                thumbs.set(m.id, await thumbnailOf(blob));
                const el = root.querySelector(`[data-thumb="${CSS.escape(m.id)}"]`);
                if (el) el.innerHTML = thumbHtml(m);
                preview();
            } catch { thumbs.delete(m.id); }
        }
    }
    function forgetThumb(id) { thumbs.delete(id); }
    function formatText(text) {
        return esc(text).replace(/(^|[\s(])#([\p{L}\p{M}\p{N}_]+)/gu, '$1<span class="li-tag">#$2</span>');
    }
    function preview() {
        const text = $('liCommentary').value, max = ov?.limits?.commentary_max || 3000;
        const count = [...text].length;
        $('liCount').textContent = `${count.toLocaleString('en-IN')} / ${max.toLocaleString('en-IN')}`;
        $('liCount').className = `text-nowrap ${count > max ? 'li-text-bad fw-semibold' : count > max * 0.9 ? 'text-warning-emphasis fw-semibold' : ''}`;
        const dest = ov?.destinations.find(d => d.id === $('liDestination').value) || editing?.destination;
        const long = count > 210;
        const shown = long ? [...text].slice(0, 210).join('').trimEnd() : text;
        const type = $('liType').value, media = editing?.media || [];
        const images = media.filter(m => m.kind === 'image');
        let content = '';
        if (type === 'article') {
            let host = ''; try { host = new URL($('liArticleUrl').value).host; } catch { host = ''; }
            const thumb = images[0] && thumbs.get(images[0].id);
            if ($('liArticleUrl').value) content = `<div class="li-link mt-2">${thumb ? `<img src="${esc(thumb)}" alt="">` : ''}<div class="li-link-text"><strong class="d-block">${esc($('liArticleTitle').value || $('liArticleUrl').value)}</strong><span class="small mkt-muted">${esc(host)}</span></div></div>`;
        } else if (images.length) {
            const shownImages = images.slice(0, 4);
            content = `<div class="li-media-grid mt-2 ${images.length === 1 ? 'li-one' : ''}">${shownImages.map((m, i) => { const url = thumbs.get(m.id); return `<div>${url ? `<img src="${esc(url)}" alt="${esc(m.alt_text || '')}">` : '<span class="li-media-tile h-100"><i class="bi bi-image fs-4" aria-hidden="true"></i></span>'}${i === 3 && images.length > 4 ? `<span class="li-media-more">+${images.length - 4}</span>` : ''}</div>`; }).join('')}</div>`;
        } else if (media.some(m => m.kind === 'video')) {
            const v = media.find(m => m.kind === 'video');
            content = `<div class="li-media-tile mt-2" style="aspect-ratio:16/9"><span><i class="bi bi-play-circle fs-1 d-block" aria-hidden="true"></i>${esc(v.name)}<span class="d-block mkt-muted">${mb(v.size_bytes)}</span></span></div>`;
        } else if (media.some(m => m.kind === 'document')) {
            const d = media.find(m => m.kind === 'document');
            content = `<div class="li-doc mt-2"><div class="li-doc-page"><i class="bi bi-${/\.pdf$/i.test(d.name || '') ? 'file-earmark-pdf' : 'file-earmark-richtext'}" aria-hidden="true"></i></div><div class="p-2 small"><strong>${esc(d.name)}</strong></div></div>`;
        } else if (TYPES[type]?.media) {
            content = `<div class="li-media-tile mt-2 mkt-muted">${type === 'video' ? 'Your video appears here.' : type === 'document' ? 'Your document appears here.' : 'Your photos appear here.'}</div>`;
        }
        $('liPreview').innerHTML = `<div class="li-preview-body"><div class="d-flex gap-2 align-items-center mb-2">${avatar(dest?.logo_url, dest?.name || 'You', 40)}<div class="li-min0"><strong class="d-block text-truncate">${esc(dest?.name || 'Choose who posts')}</strong><span class="small mkt-muted">${dest ? (dest.type === 'organization' ? 'Company page' : 'Personal profile') + ' · ' : ''}<i class="bi bi-globe2" aria-hidden="true"></i> Anyone</span></div></div>
            <div class="li-text" id="liPreviewText">${text ? formatText(shown) : '<span class="mkt-muted">Your post text appears here.</span>'}${long ? '<button type="button" class="btn btn-link btn-sm p-0 li-more" data-li-action="see-more">…see more</button>' : ''}</div>${content}
            <div class="li-preview-bar" aria-hidden="true"><span><i class="bi bi-hand-thumbs-up"></i> Like</span><span><i class="bi bi-chat-text"></i> Comment</span><span><i class="bi bi-repeat"></i> Repost</span><span><i class="bi bi-send"></i> Send</span></div></div>`;
    }
    async function saveDraft() {
        composeError('');
        const data = formData();
        const result = editing ? await api(`/posts/${editing.id}`, {method: 'PUT', body: data}) : await api('/posts', {method: 'POST', body: {...data, idempotency_key: composeKey ||= uuid()}});
        forgetBackup();
        setCompose(result.data, {keepResult: true});
        return result;
    }
    // Uploads and publishing work on the saved post: unsaved changes are saved first.
    async function ensureSaved() {
        if (editing && !dirty) return editing;
        return (await saveDraft()).data;
    }

    // ---- media upload --------------------------------------------------------------------------
    /** Checks the chosen files against the post type before anything is sent. Returns true when it replaces the one file. */
    function checkFiles(files) {
        const type = $('liType').value, rules = TYPES[type];
        if (!rules.media) throw new Error('Choose Photo, Several photos, Video, Document or Link as the post type first.');
        if (!files.length) throw new Error(type === 'multi_image' ? 'Choose the photos first.' : 'Choose a file first.');
        const allowed = FILES()[rules.media], have = (editing?.media || []).length, replacing = rules.max === 1 && have === 1;
        if (replacing && files.length > 1) throw new Error('Choose one file.');
        if (!replacing && have + files.length > rules.max) throw new Error(`A post can have at most ${rules.max} photos. You can add ${Math.max(0, rules.max - have)} more.`);
        for (const file of files) {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!allowed.ext.includes(ext)) throw new Error(`"${file.name}" cannot be used here. ${allowed.rule}`);
            if (file.size > allowed.max || (allowed.min && file.size < allowed.min)) throw new Error(`"${file.name}" is ${mb(file.size)}. ${allowed.rule}`);
        }
        return replacing;
    }
    function progress(label, pct) {
        const box = $('liUploadProgress');
        box.classList.toggle('d-none', pct === null);
        if (pct === null) return;
        $('liUploadLabel').textContent = label; $('liUploadPct').textContent = `${pct}%`;
        box.querySelector('.progress').setAttribute('aria-valuenow', pct);
        box.querySelector('.progress-bar').style.width = `${pct}%`;
    }
    // XMLHttpRequest instead of fetch, so the upload can show its progress.
    function sendFile(postId, file, alt, index, total) {
        return new Promise((resolve, reject) => {
            const form = new FormData(); form.append('file', file); if (alt) form.append('alt_text', alt);
            const xhr = new XMLHttpRequest();
            xhr.open('POST', `${base}/posts/${postId}/media`); xhr.withCredentials = true;
            Object.entries(headers).forEach(([k, v]) => xhr.setRequestHeader(k, v));
            const label = total > 1 ? `Uploading ${file.name} (${index + 1} of ${total})` : `Uploading ${file.name}`;
            progress(label, Math.round(index * 100 / total));
            xhr.upload.onprogress = e => { if (e.lengthComputable) progress(label, Math.round((index + e.loaded / e.total) * 100 / total)); };
            xhr.onload = () => {
                let result = {}; try { result = JSON.parse(xhr.responseText); } catch { result = {}; }
                if (xhr.status >= 200 && xhr.status < 300 && result.success !== false) resolve(result.data);
                else reject(new Error(Object.values(result.error?.fields || result.errors || {}).flat().join(' ') || result.message || `Upload of "${file.name}" failed (${xhr.status}).`));
            };
            xhr.onerror = () => reject(new Error('Upload failed. Check your connection and try again.'));
            xhr.send(form);
        });
    }
    async function uploadFiles(fileList) {
        const files = [...fileList];
        if (!composeRights().media) throw new Error('Your role cannot add files to this post.');
        const replacing = checkFiles(files);
        const alt = files.length === 1 ? $('liAlt').value.trim() : '';
        uploading = true; syncMediaControls();
        try {
            let post = await ensureSaved();
            if (replacing) {
                const old = post.media[0];
                post = (await api(`/posts/${post.id}/media/${old.id}`, {method: 'DELETE'})).data;
                forgetThumb(old.id); applyMedia(post);
            }
            for (let i = 0; i < files.length; i++) {
                const before = new Set(post.media.map(m => m.id));
                const data = await sendFile(post.id, files[i], alt, i, files.length);
                post = data.post;
                const added = post.media.find(m => !before.has(m.id));
                if (added?.kind === 'image') try { thumbs.set(added.id, await thumbnailOf(files[i])); } catch { /* shown as an icon */ }
                applyMedia(post);
            }
            $('liFile').value = ''; $('liAlt').value = '';
            return files.length > 1 ? `${files.length} photos added.` : replacing ? 'File replaced.' : 'File added.';
        } finally {
            uploading = false; progress('', null);
            syncMediaControls();
        }
    }

    // ---- publishing ----------------------------------------------------------------------------
    function setPublishing(on) {
        publishing = on;
        const acts = [$('liPublishBtn'), ...root.querySelectorAll('[data-li-action="compose-schedule"],[data-li-action="compose-queue"]')];
        $('liPublishBtn').innerHTML = on ? '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Publishing…' : 'Publish now';
        if (on) [...acts, $('liSaveDraft')].forEach(b => { b.disabled = true; });
        else {
            const rights = composeRights();
            $('liSaveDraft').disabled = !rights.write;
            acts.forEach(b => { b.disabled = !rights.act; });
        }
        syncMediaControls();
    }
    function publishDialog(post) {
        const slow = post.media.some(m => ['video', 'document'].includes(m.kind)) || post.media.reduce((sum, m) => sum + m.size_bytes, 0) > 25 * 1048576;
        const files = post.media.length ? ` with ${post.media.length === 1 ? 'one file' : post.media.length + ' files'}` : '';
        confirmAction('Publish to LinkedIn now?', `This posts publicly on LinkedIn as <strong>${esc(destLabel(post.destination))}</strong>${files}. It cannot be undone from Dhanode; you can delete it on LinkedIn.${slow ? '<br><span class="small mkt-muted">LinkedIn first processes videos and documents. Dhanode publishes the post as soon as LinkedIn is ready, usually within a few minutes.</span>' : ''}`, async () => {
            if (editing?.id === post.id) setPublishing(true);
            try {
                const r = await api(`/posts/${post.id}/publish`, {method: 'POST', body: {confirm: true}});
                afterPublish(r.data, r.message);
            } finally {
                if (editing?.id === post.id || !editing) setPublishing(false);
            }
        }, 'Publish now');
    }
    // Shows LinkedIn's real answer: published only when LinkedIn returned the post id.
    function afterPublish(post, message) {
        if (editing?.id === post.id) setCompose(post, {keepResult: true});
        if (post.status === 'published') toast('Published on LinkedIn.');
        else if (post.status === 'failed') toast(message || `Not published: ${post.last_error || 'LinkedIn refused the post.'}`, 'danger');
        else if (post.status === 'verification_required') toast('LinkedIn did not confirm the post. Check LinkedIn before trying again.', 'warning');
        else { toast(message || 'Sending to LinkedIn…', 'info'); watch(post.id); }
        refreshLists();
        loadOverview().catch(() => {});
    }
    async function watch(id, tries = 0) {
        let post;
        try { post = (await api(`/posts/${id}`)).data; } catch (error) { return fail(error); }
        if (editing?.id === id && !dirty) setCompose(post, {keepResult: true});
        if (['published', 'failed', 'verification_required'].includes(post.status)) return afterPublish(post);
        if (tries >= 60) { toast('Still waiting for LinkedIn. The result will appear under Published or Needs attention.', 'info'); return refreshAll(); }
        setTimeout(() => watch(id, tries + 1), post.last_error?.includes('processing') ? 10000 : 3000);
    }
    function scheduleDialog(post, after) {
        const tz = post.timezone || ov.settings.timezone;
        const preset = pendingDate ? `${pendingDate}T10:00` : (post.scheduled_local || '').replace(' ', 'T');
        open(post.status === 'scheduled' ? 'Reschedule post' : 'Schedule post', `<p>Scheduling approves this exact text, media and account. If anything changes later, it needs approval again.</p>
            <p class="small"><strong>Posts as:</strong> ${esc(destLabel(post.destination))}</p>
            <div class="row g-3"><div class="col-md-7"><label class="form-label" for="li-when">Date and time</label><input class="form-control" type="datetime-local" id="li-when" name="when" required value="${esc(preset)}" aria-describedby="li-when-help"></div>
            <div class="col-md-5"><label class="form-label" for="li-tz">Time zone</label><input class="form-control" id="li-tz" name="timezone" list="liTzList" value="${esc(tz)}" required></div></div>
            <p class="form-text" id="li-when-help">From 5 minutes to ${esc(ov.limits.schedule_max_days)} days ahead.</p>`, async form => {
            const {data, message} = await api(`/posts/${post.id}/schedule`, {method: 'POST', body: {scheduled_at: String(form.get('when')).replace('T', ' '), timezone: form.get('timezone')}});
            pendingDate = null; toast(message); if (editing?.id === data.id) setCompose(data); after?.(); refreshLists();
        }, 'Approve and schedule');
    }
    function queueDialog(post) {
        const active = schedules.filter(s => s.status === 'active');
        if (!active.length) throw new Error('Create a recurring schedule in the Automation tab first.');
        open('Add to a recurring queue', `<p>The post is approved now and published at the next free slot of the schedule you choose.</p><label class="form-label" for="li-sched">Schedule</label><select class="form-select" id="li-sched" name="schedule_id">${active.map(s => `<option value="${esc(s.id)}">${esc(s.name)} · ${esc(destLabel(s.destination))} · next ${esc(s.next_run_local)}</option>`).join('')}</select>`, async form => {
            const {data, message} = await api(`/posts/${post.id}/queue`, {method: 'POST', body: {schedule_id: form.get('schedule_id')}});
            toast(message); if (editing?.id === data.id) setCompose(data); refreshLists();
        }, 'Approve and add');
    }

    // ---- lists ---------------------------------------------------------------------------------
    function filtersFor(list) {
        const form = root.querySelector(`.li-filter[data-list="${list}"]`);
        const values = Object.fromEntries([...new FormData(form)].filter(([, v]) => v !== ''));
        values.status ||= LISTS[list];
        return values;
    }
    function postRow(p, list) {
        const a = p.actions, title = postTitle(p);
        // Each button follows the right the API checks for that action.
        const btn = (action, label, cls = 'outline-secondary', perm = 'create') => can(perm) ? `<button type="button" class="btn btn-sm btn-${cls}" data-li-action="${action}" data-id="${esc(p.id)}">${label}<span class="visually-hidden">: ${esc(title)}</span></button>` : '';
        const actions = [
            a.edit ? btn('edit', 'Edit', 'outline-secondary', 'update') : '',
            a.publish ? btn('publish', 'Publish now', 'outline-primary') : '',
            a.schedule ? btn('schedule', p.status === 'scheduled' ? 'Reschedule' : 'Schedule') : '',
            a.approve && !p.approved && list === 'drafts' ? btn('approve', 'Approve') : '',
            a.retry ? btn('retry', 'Retry') : '',
            a.verify ? btn('verify', 'Resolve', 'outline-warning') : '',
            a.unschedule && p.status !== 'failed' && p.status !== 'cancelled' ? btn('unschedule', 'Back to drafts', 'outline-secondary', 'update') : '',
            a.cancel ? btn('cancel', 'Cancel', 'outline-danger', 'delete') : '',
            a.duplicate ? btn('duplicate', 'Duplicate') : '',
            a.view && linkedinUrl(p.linkedin_post_url) ? `<a class="btn btn-sm btn-outline-secondary" href="${esc(linkedinUrl(p.linkedin_post_url))}" target="_blank" rel="noopener noreferrer">View on LinkedIn ${external}</a>` : '',
            a.delete ? btn('delete', 'Delete', 'outline-danger', 'delete') : '',
        ].join('');
        const when = p.status === 'published' ? `Published ${esc(fmt(p.published_at))}` : p.scheduled_local ? `${esc(p.scheduled_local)} (${esc(p.timezone)})` : p.suggested_day ? `Plan day ${esc(p.suggested_day)}` : `Updated ${esc(fmt(p.updated_at))}`;
        const tags = [
            p.approved && p.status !== 'published' ? tag('Approved') : '',
            p.source === 'ai' ? tag('<i class="bi bi-stars" aria-hidden="true"></i> AI') : '',
            p.source === 'recurring' || p.schedule_name ? tag(`<i class="bi bi-arrow-repeat" aria-hidden="true"></i> ${esc(p.schedule_name || 'Recurring')}`) : '',
        ].join('');
        const excerpt = (p.commentary || '').replace(/\s+/g, ' ').slice(0, 220);
        return `<li class="mkt-row li-post-row">
            ${list === 'drafts' ? `<input class="form-check-input" type="checkbox" data-li-select="${esc(p.id)}" ${selected.has(p.id) ? 'checked' : ''} aria-label="Select ${esc(title)}">` : ''}
            ${typeIcon(p.post_type)}
            <div class="mkt-row-main">
                <button type="button" class="li-row-title" data-li-action="details" data-id="${esc(p.id)}">${esc(title)}</button>
                ${excerpt && excerpt !== title ? `<p class="li-row-text">${esc(excerpt)}</p>` : ''}
                <p class="mkt-row-meta">${badge(p.status)}${tags}<span>${esc(TYPE_LABEL[p.post_type] || p.post_type)}${p.media.length ? ` · ${p.media.length} file(s)` : ''}</span><span><i class="bi bi-person" aria-hidden="true"></i> ${esc(destLabel(p.destination))}</span><span><i class="bi bi-clock" aria-hidden="true"></i> ${when}</span>${p.approved_by ? `<span>Approved by ${esc(p.approved_by)}</span>` : ''}</p>
                ${p.last_error && p.status !== 'published' ? `<p class="li-row-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>${esc(p.last_error)}</span></p>` : ''}
                ${actions ? `<div class="li-row-actions">${actions}</div>` : ''}
            </div></li>`;
    }
    const LIST_EMPTY = {
        drafts: ['file-earmark-text', 'No drafts', 'Write a post or let the AI writer draft one. Drafts wait here until you approve them.'],
        scheduled: ['clock', 'Nothing scheduled', 'Approve a draft and pick a time, or add it to a recurring queue.'],
        published: ['check2-circle', 'Nothing published yet', 'Posts you publish from Dhanode appear here with a link to LinkedIn.'],
        failed: ['check2-all', 'Nothing needs attention', 'Posts that fail, or that LinkedIn did not confirm, appear here.'],
    };
    async function loadList(list, page = pages[list]) {
        pages[list] = page;
        const container = $(`li-list-${list}`);
        container.setAttribute('aria-busy', 'true');
        container.innerHTML = skeleton(3);
        const form = root.querySelector(`.li-filter[data-list="${list}"]`);
        const filtered = [...new FormData(form)].some(([k, v]) => v !== '' && !(k === 'status' && v === LISTS[list]));
        try {
            const {data} = await api(`/posts?${new URLSearchParams({...filtersFor(list), page, per_page: 10})}`);
            const [icon, title, text] = LIST_EMPTY[list];
            container.innerHTML = data.data.length ? `<ul class="mkt-rows">${data.data.map(p => postRow(p, list)).join('')}</ul>
                <div class="mkt-panel-foot justify-content-between"><span class="small mkt-muted">Page ${data.current_page} of ${data.last_page} · ${data.total} post(s)</span><div class="d-flex gap-2"><button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="page" data-list="${list}" data-id="${data.current_page - 1}" ${data.current_page <= 1 ? 'disabled' : ''}>Previous<span class="visually-hidden"> page</span></button><button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="page" data-list="${list}" data-id="${data.current_page + 1}" ${data.current_page >= data.last_page ? 'disabled' : ''}>Next<span class="visually-hidden"> page</span></button></div></div>`
                : filtered ? emptyState('funnel', 'Nothing matches these filters', 'Change the search or press Clear to see everything.')
                : emptyState(icon, title, text, list === 'drafts' && can('create') && hasAccount() ? '<button type="button" class="btn btn-sm btn-primary" data-li-action="new-post">Create post</button><button type="button" class="btn btn-sm btn-outline-secondary" data-li-goto="ai">AI writer</button>' : '');
        } catch (error) {
            container.innerHTML = `<div class="mkt-panel-body">${callout(`${esc(error.message)} <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-li-action="page" data-list="${list}" data-id="${page}">Try again</button>`, 'is-bad')}</div>`;
        }
        container.setAttribute('aria-busy', 'false');
        if (list === 'drafts') updateBulk();
    }
    function refreshLists() { Object.keys(LISTS).forEach(list => loadList(list).catch(fail)); }
    function updateBulk() {
        const n = selected.size;
        $('liBulkCount').textContent = n ? `${n} selected` : 'Select drafts to approve or schedule several at once.';
        root.querySelectorAll('[data-li-action="bulk-approve"],[data-li-action="bulk-schedule"]').forEach(b => b.disabled = !n || !can('create'));
    }
    async function details(id) {
        const p = (await api(`/posts/${id}`)).data;
        const pv = p.preview;
        open(p.title || 'LinkedIn post', `<div class="row g-3"><div class="col-md-7"><div class="li-preview"><div class="li-preview-body"><div class="d-flex gap-2 align-items-center mb-2">${avatar(pv.author_image, pv.author || '?', 40)}<strong>${esc(pv.author || 'No account chosen')}</strong></div><div class="li-text">${formatText(pv.text)}</div>${p.media.length ? `<p class="small mkt-muted mt-2 mb-0">${p.media.map(m => esc(m.name)).join(', ')}</p>` : ''}${p.article_url ? `<div class="li-link mt-2"><div class="li-link-text small">${esc(p.article_title || p.article_url)}</div></div>` : ''}</div></div>
            <p class="small mkt-muted mt-1">${pv.characters} of ${pv.max_characters} characters${pv.see_more ? ' · LinkedIn will show "…see more"' : ''}${pv.hashtags.length ? ' · Hashtags: ' + pv.hashtags.map(h => '#' + esc(h)).join(' ') : ''}</p></div>
            <div class="col-md-5"><dl class="mkt-dl"><dt>Status</dt><dd>${badge(p.status)}</dd><dt>Posts as</dt><dd>${esc(destLabel(p.destination))}</dd><dt>When</dt><dd>${p.published_at ? 'Published ' + esc(fmt(p.published_at)) : p.scheduled_local ? esc(p.scheduled_local) + ' (' + esc(p.timezone) + ')' : '—'}</dd>
            <dt>Approval</dt><dd>${p.approved ? `Approved by ${esc(p.approved_by)} · ${esc(fmt(p.approved_at))}` : 'Not approved'}</dd><dt>Created by</dt><dd>${esc(p.created_by)}${p.source === 'ai' ? ' (AI draft)' : ''}</dd>
            ${linkedinUrl(p.linkedin_post_url) ? `<dt>On LinkedIn</dt><dd><a href="${esc(linkedinUrl(p.linkedin_post_url))}" target="_blank" rel="noopener noreferrer">View post ${external}</a></dd>` : ''}${p.last_error ? `<dt>Last error</dt><dd class="li-text-bad">${esc(p.last_error)}</dd>` : ''}</dl></div></div>
            ${p.attempt_log.length ? `<h3 class="li-subhead mt-3">Publishing attempts</h3><div class="table-responsive"><table class="table mkt-table"><thead><tr><th scope="col">#</th><th scope="col">Result</th><th scope="col">HTTP</th><th scope="col">Message</th><th scope="col">Time</th></tr></thead><tbody>${p.attempt_log.map(a => `<tr><td>${esc(a.attempt)}</td><td>${esc(a.outcome)}</td><td>${esc(a.http_status ?? '')}</td><td>${esc(a.message ?? '')}</td><td>${esc(fmt(a.started_at))}</td></tr>`).join('')}</tbody></table></div>` : ''}`, null);
    }
    async function postAction(type, id) {
        if (type === 'details') return details(id);
        if (type === 'edit') return leaveCompose(async () => { const p = (await api(`/posts/${id}`)).data; composeKey = null; setCompose(p); show('compose'); });
        const p = (await api(`/posts/${id}`)).data;
        if (type === 'publish') return publishDialog(p);
        if (type === 'schedule') return scheduleDialog(p);
        if (type === 'approve') { const r = await api(`/posts/${id}/approve`, {method: 'POST', body: {}}); toast(r.message); return refreshAll(); }
        if (type === 'unschedule') { const r = await api(`/posts/${id}/unschedule`, {method: 'POST', body: {}}); toast(r.message); return refreshAll(); }
        if (type === 'duplicate') { const r = await api(`/posts/${id}/duplicate`, {method: 'POST', body: {}}); toast(r.message); return refreshAll(); }
        if (type === 'cancel') return confirmAction('Cancel this scheduled post?', 'It will not be published. You can schedule it again later.', async () => { const r = await api(`/posts/${id}/cancel`, {method: 'POST', body: {}}); toast(r.message); refreshAll(); }, 'Cancel post', true);
        if (type === 'delete') return confirmAction('Delete this post?', 'The draft and its uploaded files are deleted from Dhanode. This cannot be undone.', async () => { const r = await api(`/posts/${id}`, {method: 'DELETE'}); toast(r.message); if (editing?.id === id) setCompose(null); refreshAll(); }, 'Delete', true);
        if (type === 'retry') return confirmAction('Try publishing again?', `Dhanode will send this post to LinkedIn again as <strong>${esc(destLabel(p.destination))}</strong>.`, async () => { const r = await api(`/posts/${id}/retry`, {method: 'POST', body: {}}); afterPublish(r.data, r.message); }, 'Retry');
        if (type === 'verify') return open('Is this post on LinkedIn?', `<p>Dhanode sent this post but LinkedIn did not confirm it. Open ${esc(destLabel(p.destination))} on LinkedIn and look for it, then tell us what you found. This prevents a duplicate post.</p>
            <fieldset><legend class="visually-hidden">What you found on LinkedIn</legend>
            <div class="form-check"><input class="form-check-input" type="radio" name="outcome" id="li-v1" value="published" required><label class="form-check-label" for="li-v1">It is on LinkedIn</label></div>
            <div class="ms-4 mb-2"><label class="form-label small" for="li-vurl">Post link (optional)</label><input class="form-control form-control-sm" type="url" id="li-vurl" name="url" placeholder="https://www.linkedin.com/feed/update/..."></div>
            <div class="form-check"><input class="form-check-input" type="radio" name="outcome" id="li-v2" value="not_published"><label class="form-check-label" for="li-v2">It is not on LinkedIn (allow retry)</label></div></fieldset>`, async form => {
            const r = await api(`/posts/${id}/verify`, {method: 'POST', body: {outcome: form.get('outcome'), url: form.get('url') || null}}); toast(r.message); refreshAll();
        }, 'Save');
    }

    // ---- AI writer -----------------------------------------------------------------------------
    function fillAiOptions() {
        const fill = (id, values, labels) => { const el = $(id); if (el.options.length > (id === 'liAiTemplate' ? 1 : 0)) return; values.forEach(v => el.insertAdjacentHTML('beforeend', `<option value="${esc(v)}">${esc(labels ? labels[v] : v[0].toUpperCase() + v.slice(1))}</option>`)); };
        fill('liAiTemplate', Object.keys(ov.templates), ov.templates);
        fill('liAiTone', ov.tones, {professional: 'Professional', educational: 'Educational', founder: 'Founder / entrepreneur', sales: 'Sales and marketing', storytelling: 'Storytelling', friendly: 'Friendly'});
        fill('liAiLanguage', ov.languages);
        aiFields();
    }
    function aiFields() { const mode = $('liAiMode').value; root.querySelectorAll('[data-ai-for]').forEach(el => el.classList.toggle('d-none', !el.dataset.aiFor.split(' ').includes(mode))); }
    async function generate(form) {
        const d = Object.fromEntries([...new FormData(form)].filter(([, v]) => v !== ''));
        const mode = d.mode;
        const body = {mode, template: d.template, tone: d.tone, language: d.language, length: d.length};
        if (['post', 'variations', 'plan'].includes(mode)) Object.assign(body, {topic: d.topic, audience: d.audience, industry: d.industry});
        if (['rewrite', 'improve', 'hashtags'].includes(mode)) body.text = d.text;
        if (mode === 'plan') body.days = Number(d.days);
        if (mode === 'variations') body.count = Number(d.count);
        if (d.save_as_drafts && ['post', 'variations'].includes(mode)) body.save_as_drafts = true;
        if (ov.destinations.length === 1) body.destination_id = ov.destinations[0].id;
        $('liAiResults').setAttribute('aria-busy', 'true');
        $('liAiResults').innerHTML = `<div class="mkt-panel">${skeleton(2).replace('<span class="visually-hidden">Loading…</span>', '')}<p class="small mkt-muted px-3 pb-3 mb-0">Writing… this can take up to a minute.</p></div>`;
        try {
            const {data, message} = await api('/ai/generate', {method: 'POST', body});
            toast(message);
            if (data.drafts.length) {
                $('liAiResults').innerHTML = `${callout(`${esc(message)} <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-li-goto="drafts">Open drafts</button>`, 'is-ok', 'mb-3')}<div class="mkt-panel"><ul class="mkt-rows">${data.drafts.map(p => postRow(p, 'ai')).join('')}</ul></div>`;
                refreshAll();
                return;
            }
            $('liAiResults').innerHTML = `<p class="small mkt-muted">Credits used: ${esc(data.credits_charged)}. Edit freely; nothing is saved or published until you choose.</p>` + data.posts.map((p, i) => `<section class="mkt-panel mb-3" aria-labelledby="li-ai-label-${i}"><div class="mkt-panel-body"><label class="form-label fw-semibold" id="li-ai-label-${i}" for="li-ai-${i}">${esc(p.title || `Version ${i + 1}`)}</label><textarea class="form-control" id="li-ai-${i}" rows="8">${esc(p.commentary)}</textarea>${p.hashtags?.length ? `<p class="small mkt-muted mt-2 mb-0">Hashtags: ${p.hashtags.map(h => esc(h.startsWith('#') ? h : '#' + h)).join(' ')}</p>` : ''}</div><div class="mkt-panel-foot"><button type="button" class="btn btn-sm btn-outline-primary" data-li-action="ai-use" data-id="${i}">Open in editor</button><button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="ai-save" data-id="${i}">Save as draft</button><button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="ai-again">Regenerate</button></div></section>`).join('');
            $('liAiResults').dataset.titles = JSON.stringify(data.posts.map(p => p.title || null));
        } finally {
            $('liAiResults').setAttribute('aria-busy', 'false');
        }
    }

    // ---- calendar ------------------------------------------------------------------------------
    const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const longDate = d => d.toLocaleDateString('en-IN', {weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'});
    // Status in the calendar is an icon of its own shape plus the status in words for screen readers, never colour alone.
    const CAL_STATE = {published: ['li-st-ok', 'check2-circle'], failed: ['li-st-bad', 'exclamation-triangle'], verification_required: ['li-st-warn', 'exclamation-triangle'], cancelled: ['', 'x-circle'], draft: ['', 'file-earmark-text']};
    function calChip(item) {
        if (item.kind === 'post') {
            const p = item.p, label = STATUS_LABEL[p.status] || p.status, title = postTitle(p);
            const [tone, icon] = CAL_STATE[p.status] || ['li-st-info', 'clock'];
            const cls = ['failed', 'verification_required'].includes(p.status) ? ' is-failed' : p.status === 'cancelled' ? ' is-cancelled' : '';
            return `<button type="button" class="mkt-cal-chip${cls}" data-pf="linkedin" data-li-action="details" data-id="${esc(p.id)}" aria-label="${esc(`${item.time ? item.time + ', ' : ''}${label}: ${title}`)}" title="${esc(`${label}: ${title}`)}"><span class="mkt-cal-time">${esc(item.time || '')}</span><span class="mkt-cal-text">${esc(title)}</span><span class="mkt-cal-state ${tone}" aria-hidden="true"><i class="bi bi-${icon}"></i></span></button>`;
        }
        return `<span class="mkt-cal-chip li-slot" data-pf="linkedin" title="Open recurring slot: ${esc(item.s.name)}${item.s.destination ? ' · ' + esc(item.s.destination) : ''}"><span class="mkt-cal-time">${esc(item.time)}</span><span class="mkt-cal-text">${esc(item.s.name)}</span><span class="mkt-cal-state" aria-hidden="true"><i class="bi bi-arrow-repeat"></i></span><span class="visually-hidden">, open recurring slot${item.s.destination ? ` for ${esc(item.s.destination)}` : ''}</span></span>`;
    }
    async function loadCalendar() {
        const first = new Date(calMonth);
        const start = new Date(first); start.setDate(1 - ((first.getDay() + 6) % 7));
        const end = new Date(start); end.setDate(start.getDate() + 41);
        const monthLabel = first.toLocaleDateString('en-IN', {month: 'long', year: 'numeric'});
        $('liCalTitle').textContent = monthLabel;
        $('liCalendar').setAttribute('aria-busy', 'true');
        $('liCalendar').innerHTML = `<div class="mkt-panel" aria-hidden="true"><div class="mkt-panel-body"><span class="mkt-skel w-25"></span><span class="mkt-skel is-block mt-3"></span><span class="mkt-skel is-block"></span></div></div><span class="visually-hidden">Loading calendar…</span>`;
        let data;
        try { ({data} = await api(`/calendar?${new URLSearchParams({from: iso(start), to: iso(end)})}`)); }
        finally { $('liCalendar').setAttribute('aria-busy', 'false'); }
        const byDay = {};
        data.posts.forEach(p => (byDay[p.calendar_date] ||= []).push({kind: 'post', time: p.calendar_time, p}));
        data.slots.forEach(s => { const [date, time] = s.local.split(' '); (byDay[date] ||= []).push({kind: 'slot', time, s}); });
        Object.values(byDay).forEach(items => items.sort((a, b) => (a.time || '').localeCompare(b.time || '')));
        calDays = byDay;
        const today = iso(new Date()), tzNote = `<p class="small mkt-muted mt-2 mb-0">Times are shown in ${esc(data.timezone)}.</p>`;
        if (calView === 'list') {
            const days = Object.keys(byDay).sort().filter(d => d >= iso(start) && d <= iso(end));
            $('liCalendar').innerHTML = (days.length ? `<div class="mkt-panel"><ul class="mkt-rows" aria-label="${esc(monthLabel)}">${days.map(d => { const date = new Date(d + 'T00:00'); return `<li class="mkt-row li-cal-list-row"><div class="li-cal-list-date"${d === today ? ' aria-current="date"' : ''}><strong>${esc(date.toLocaleDateString('en-IN', {weekday: 'long'}))}</strong>${esc(date.toLocaleDateString('en-IN', {day: 'numeric', month: 'long'}))}${d === today ? ' · Today' : ''}</div><div class="mkt-row-main d-grid gap-1">${byDay[d].map(calChip).join('')}</div></li>`; }).join('')}</ul></div>`
                : `<div class="mkt-panel">${emptyState('calendar3', 'Nothing in these weeks', 'Scheduled and published posts and open recurring slots for these six weeks appear here.')}</div>`) + tzNote;
            return;
        }
        const MAX = 3;
        let html = WEEKDAYS.map(w => `<div class="mkt-cal-head" aria-hidden="true">${w}</div>`).join('');
        for (let i = 0; i < 42; i++) {
            const d = new Date(start); d.setDate(start.getDate() + i);
            const key = iso(d), items = byDay[key] || [], out = d.getMonth() !== first.getMonth();
            const cls = ['mkt-cal-day', out ? 'is-out' : '', key === today ? 'is-today' : '', key < today && !out ? 'is-past' : '', items.length ? '' : 'is-empty'].filter(Boolean).join(' ');
            const summary = items.length ? `${items.length} ${items.length === 1 ? 'item' : 'items'}` : 'nothing planned';
            html += `<div class="${cls}" role="group" aria-label="${esc(`${longDate(d)}${key === today ? ', today' : ''}, ${summary}`)}"${key === today ? ' aria-current="date"' : ''}>
                <div class="mkt-cal-date"><span class="mkt-cal-num" aria-hidden="true">${d.getDate()}<span class="d-md-none">&nbsp;${esc(d.toLocaleDateString('en-IN', {weekday: 'short', month: 'short'}))}</span></span>${key >= today && can('create') && hasAccount() ? `<button type="button" class="mkt-cal-add" data-li-action="cal-add" data-id="${key}" aria-label="New post on ${esc(longDate(d))}"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>` : ''}</div>
                ${items.slice(0, MAX).map(calChip).join('')}${items.length > MAX ? `<button type="button" class="mkt-cal-more" data-li-action="cal-day" data-id="${key}">+${items.length - MAX} more<span class="visually-hidden"> on ${esc(longDate(d))}</span></button>` : ''}</div>`;
        }
        $('liCalendar').innerHTML = `<div class="mkt-cal" role="group" aria-label="${esc(monthLabel)}">${html}</div>${tzNote}`;
    }

    // ---- analytics -----------------------------------------------------------------------------
    function analyticsQuery() { return new URLSearchParams(Object.fromEntries([...new FormData($('liAnalyticsForm'))].filter(([, v]) => v !== ''))); }
    async function loadAnalytics() {
        $('liAnalytics').setAttribute('aria-busy', 'true');
        $('liAnalytics').innerHTML = `<div class="mkt-skel-grid mb-3" aria-hidden="true">${'<span class="mkt-skel is-block"></span>'.repeat(4)}</div><span class="visually-hidden">Loading…</span>`;
        let data;
        try { ({data} = await api(`/analytics?${analyticsQuery()}`)); }
        finally { $('liAnalytics').setAttribute('aria-busy', 'false'); }
        const l = data.local, li = data.linkedin, av = li.availability;
        const trend = Object.entries(data.local_trend || {});
        const max = Math.max(1, ...trend.map(([, v]) => v));
        const totals = li.totals;
        const metrics = [['impressions', 'Impressions'], ['members_reached', 'Members reached'], ['reactions', 'Reactions'], ['comments', 'Comments'], ['reshares', 'Reposts'], ['clicks', 'Clicks']];
        const engagementRate = totals && totals.impressions ? ((['reactions', 'comments', 'reshares', 'clicks'].reduce((sum, k) => sum + (totals[k] || 0), 0) * 100) / totals.impressions).toFixed(2) + '%' : null;
        const kpi = (label, value, hint = '') => `<div class="mkt-kpi"><p class="mkt-kpi-label">${label}</p><p class="mkt-kpi-value">${value}</p>${hint ? `<p class="mkt-kpi-hint">${hint}</p>` : ''}</div>`;
        const na = text => `<span class="mkt-na">${text}</span>`;
        // The chart's text alternative carries the real numbers: every day for a month or less, otherwise the days with posts.
        const day = d => new Date(d + 'T00:00').toLocaleDateString('en-IN', {day: 'numeric', month: 'short'});
        const total = trend.reduce((sum, [, v]) => sum + v, 0);
        let chart = emptyState('bar-chart', 'No posts published in this period', 'Choose a longer period, or publish a post to see it here.', '', true);
        if (total) {
            const peak = trend.reduce((best, cur) => cur[1] > best[1] ? cur : best, trend[0]);
            const listed = (trend.length <= 31 ? trend : trend.filter(([, v]) => v > 0)).map(([d, v]) => `${day(d)}: ${v}`).join(', ');
            const label = `Posts published per day from ${day(trend[0][0])} to ${day(trend[trend.length - 1][0])}. ${total} in total, most on ${day(peak[0])} (${peak[1]}). ${trend.length <= 31 ? 'Each day' : 'Days with posts'}: ${listed}.`;
            chart = `<div class="mkt-bars" role="img" aria-label="${esc(label)}">${trend.map(([d, v]) => `<div class="mkt-bar" title="${esc(day(d))}: ${v} post${v === 1 ? '' : 's'}"><span style="height:${Math.round(v * 100 / max)}%"></span></div>`).join('')}</div><div class="mkt-axis" aria-hidden="true"><span>${esc(day(trend[0][0]))}</span><span>Most in a day: ${max}</span><span>${esc(day(trend[trend.length - 1][0]))}</span></div>`;
        }
        $('liAnalytics').innerHTML = `
            <h2 class="mkt-section-title">Dhanode publishing <span class="li-section-note">(counted by Dhanode)</span></h2>
            <div class="mkt-kpis mb-3">${[['Published', l.published], ['Failed', l.failed], ['Check on LinkedIn', l.verification_required], ['Scheduled now', l.scheduled], ['Drafts now', l.drafts], ['Success rate', l.success_rate === null ? null : l.success_rate + '%']].map(([k, v]) => kpi(k, v === null || v === undefined ? na('No data') : esc(typeof v === 'number' ? v.toLocaleString('en-IN') : v))).join('')}</div>
            <section class="mkt-panel mb-4" aria-labelledby="liTrendTitle"><div class="mkt-panel-head"><h3 id="liTrendTitle">Posts published per day</h3>${total ? `<span class="small mkt-muted">${total} in this period</span>` : ''}</div><div class="mkt-panel-body">${chart}</div></section>
            <h2 class="mkt-section-title">From LinkedIn <span class="li-section-note">(numbers LinkedIn reports${av.last_synced_at ? ', last updated ' + esc(fmt(av.last_synced_at)) : ''})</span></h2>
            ${av.available ? `<div class="mkt-kpis mb-3">${metrics.map(([k, label]) => kpi(label, totals ? metric(totals[k]) : metric(null))).join('')}${kpi('Engagement rate', engagementRate ?? na('Not available'))}${kpi('Followers', na('Not available'), esc(av.followers_reason))}</div>
                ${totals ? '' : callout('No LinkedIn numbers yet. Press "Update LinkedIn numbers" or wait for the next automatic update.', '', 'mb-3')}
                ${li.best_hour ? callout(`<strong>Best time to post:</strong> ${esc(li.best_hour.label)} (${esc(data.range.timezone)}), based on ${esc(li.best_hour.based_on_posts)} post(s). Small numbers of posts make this a rough guide.`, '', 'mb-3') : ''}
                ${li.best_posts.length ? `<section class="mkt-panel" aria-labelledby="liBestTitle"><div class="mkt-panel-head"><h3 id="liBestTitle">Best performing posts</h3></div><div class="table-responsive"><table class="table mkt-table"><thead><tr><th scope="col">Post</th><th scope="col" class="mkt-num">Impressions</th><th scope="col" class="mkt-num">Engagement</th><th scope="col">Published</th></tr></thead><tbody>${li.best_posts.map(p => `<tr><td>${linkedinUrl(p.url) ? `<a href="${esc(linkedinUrl(p.url))}" target="_blank" rel="noopener noreferrer">${esc(p.title)} ${external}</a>` : esc(p.title)}</td><td class="mkt-num">${metric(p.impressions)}</td><td class="mkt-num">${metric(p.engagement)}</td><td>${esc(fmt(p.published_at))}</td></tr>`).join('')}</tbody></table></div></section>` : ''}`
                : callout(`<strong>LinkedIn numbers are not available.</strong> ${esc(av.reason)}`)}`;
        root.querySelector('[data-li-action="sync"]').disabled = !av.available;
    }

    // ---- automation ----------------------------------------------------------------------------
    const freqText = s => s.frequency === 'daily' ? 'Every day' : s.frequency === 'weekly' ? 'Every ' + (s.weekdays || []).map(d => WEEKDAYS[d - 1]).join(', ') : s.frequency === 'monthly' ? `Every month on day ${s.day_of_month}` : `Every ${s.interval_days} days`;
    async function loadAutomation() {
        schedules = (await api('/schedules')).data;
        const st = ov.settings;
        if (!ov.configured || !ov.connections.length) {
            // Nothing can be published without an account, so automation is not on.
            $('liAutomationState').innerHTML = `<div class="li-min0"><h2 class="li-state-title">Automation <span class="mkt-status">Off</span></h2><p class="small mkt-muted mb-0">${ov.configured ? 'It starts working after you connect a LinkedIn account.' : esc(ov.setup_message)}</p></div>${ov.configured && can('manage') ? '<button type="button" class="btn btn-primary" data-li-action="connect"><i class="bi bi-linkedin" aria-hidden="true"></i> Connect LinkedIn</button>' : ''}`;
        } else {
            const sched = schedulerInfo(ov.scheduler);
            $('liAutomationState').innerHTML = `<div class="li-min0"><h2 class="li-state-title">Automation ${st.automation_paused ? '<span class="mkt-status is-warn">Paused</span>' : '<span class="mkt-status is-ok">On</span>'}</h2><p class="small mkt-muted mb-0">${st.automation_paused ? `Paused ${esc(fmt(st.paused_at))}. Scheduled and recurring posts wait. Posts more than 24 hours late are not sent and need a new time.` : 'Approved scheduled posts and recurring queues publish on time.'} Scheduler: ${sched.ok ? 'running' : `<span class="li-text-bad">${esc(sched.text)}</span>`}.</p></div>
            ${can('manage') ? (st.automation_paused ? '<button type="button" class="btn btn-outline-primary" data-li-action="resume">Resume automation</button>' : '<button type="button" class="btn btn-outline-secondary" data-li-action="pause">Pause all automation</button>') : ''}`;
        }
        const statusText = s => s.status ? s.status[0].toUpperCase() + s.status.slice(1) : '';
        $('liSchedules').innerHTML = schedules.length ? `<div class="table-responsive"><table class="table mkt-table"><thead><tr><th scope="col">Name</th><th scope="col">Posts as</th><th scope="col">When</th><th scope="col">Next slot</th><th scope="col" class="mkt-num">Queue</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead><tbody>${schedules.map(s => `<tr><td class="fw-semibold">${esc(s.name)}</td><td class="small">${esc(destLabel(s.destination))}</td><td class="small">${esc(freqText(s))} at ${esc(s.time_of_day)}<br><span class="mkt-muted">${esc(s.timezone)}</span></td><td class="small">${s.status === 'active' ? esc(s.next_run_local) : '—'}</td><td class="mkt-num">${esc(s.queued_posts)} post(s)</td><td><span class="mkt-status ${s.status === 'active' ? 'is-ok' : ''}">${esc(statusText(s))}</span></td>
            <td class="text-end text-nowrap">${can('manage') ? `<button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="schedule-edit" data-id="${esc(s.id)}">Edit<span class="visually-hidden"> ${esc(s.name)}</span></button> ${s.status === 'active' ? `<button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="schedule-pause" data-id="${esc(s.id)}">Pause<span class="visually-hidden"> ${esc(s.name)}</span></button>` : `<button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="schedule-resume" data-id="${esc(s.id)}">Resume<span class="visually-hidden"> ${esc(s.name)}</span></button>`} <button type="button" class="btn btn-sm btn-outline-danger" data-li-action="schedule-cancel" data-id="${esc(s.id)}">Delete<span class="visually-hidden"> ${esc(s.name)}</span></button>` : ''}</td></tr>`).join('')}</tbody></table></div>`
            : emptyState('arrow-repeat', 'No recurring schedules', 'Create one, then add approved posts to its queue from Drafts or the editor.', can('manage') && ov.destinations.length ? '<button type="button" class="btn btn-sm btn-outline-primary" data-li-action="schedule-new">New schedule</button>' : '');
    }
    function scheduleForm(s) {
        const dests = ov.destinations.map(d => `<option value="${esc(d.id)}" ${s?.destination?.id === d.id ? 'selected' : ''}>${esc(destLabel(d))}</option>`).join('');
        const f = s?.frequency || 'weekly';
        open(s ? 'Edit schedule' : 'New recurring schedule', `<div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="ls-name">Name</label><input class="form-control" id="ls-name" name="name" required maxlength="150" value="${esc(s?.name || '')}" placeholder="Weekday mornings"></div>
            <div class="col-md-6"><label class="form-label" for="ls-dest">Posts as</label><select class="form-select" id="ls-dest" name="destination_id" required>${dests}</select></div>
            <div class="col-md-4"><label class="form-label" for="ls-freq">Repeats</label><select class="form-select" id="ls-freq" name="frequency">${[['daily', 'Daily'], ['weekly', 'Weekly'], ['monthly', 'Monthly'], ['custom', 'Every N days']].map(([v, l]) => `<option value="${v}" ${f === v ? 'selected' : ''}>${l}</option>`).join('')}</select></div>
            <div class="col-md-4"><label class="form-label" for="ls-time">Time</label><input class="form-control" type="time" id="ls-time" name="time_of_day" required value="${esc(s?.time_of_day || '10:00')}"></div>
            <div class="col-md-4"><label class="form-label" for="ls-tz">Time zone</label><input class="form-control" id="ls-tz" name="timezone" list="liTzList" required value="${esc(s?.timezone || ov.settings.timezone)}"></div>
            <fieldset class="col-12" data-freq="weekly"><legend class="form-label fs-6 mb-2">Days</legend>${WEEKDAYS.map((w, i) => `<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="weekdays" value="${i + 1}" id="ls-w${i}" ${(s?.weekdays || [1, 3, 5]).includes(i + 1) ? 'checked' : ''}><label class="form-check-label" for="ls-w${i}">${w}</label></div>`).join('')}</fieldset>
            <div class="col-md-4" data-freq="monthly"><label class="form-label" for="ls-dom">Day of month</label><input class="form-control" type="number" min="1" max="31" id="ls-dom" name="day_of_month" value="${esc(s?.day_of_month || 1)}" aria-describedby="ls-dom-help"><div class="form-text" id="ls-dom-help">31 means the last day in shorter months.</div></div>
            <div class="col-md-4" data-freq="custom"><label class="form-label" for="ls-int">Every how many days</label><input class="form-control" type="number" min="2" max="30" id="ls-int" name="interval_days" value="${esc(s?.interval_days || 2)}"></div>
        </div>`, async form => {
            const body = {name: form.get('name'), destination_id: form.get('destination_id'), frequency: form.get('frequency'), time_of_day: form.get('time_of_day'), timezone: form.get('timezone')};
            if (body.frequency === 'weekly') body.weekdays = form.getAll('weekdays').map(Number);
            if (body.frequency === 'monthly') body.day_of_month = Number(form.get('day_of_month'));
            if (body.frequency === 'custom') body.interval_days = Number(form.get('interval_days'));
            const r = s ? await api(`/schedules/${s.id}`, {method: 'PUT', body}) : await api('/schedules', {method: 'POST', body});
            toast(r.message); loadAutomation().catch(fail); loadCalendar().catch(() => {});
        }, s ? 'Save' : 'Create schedule');
        const sync = () => $('liModalBody').querySelectorAll('[data-freq]').forEach(el => el.classList.toggle('d-none', el.dataset.freq !== $('ls-freq').value));
        $('ls-freq').addEventListener('change', sync); sync();
    }

    // ---- settings ------------------------------------------------------------------------------
    function renderSettings() {
        const st = ov.settings;
        $('liTz').value = st.timezone; $('liSetUtm').checked = !!st.utm_tracking; $('liSetCampaign').value = st.utm_campaign || ''; $('liSetReminder').value = st.reminder_minutes ?? 60;
        const cap = ov.capabilities;
        const row = (label, value) => `<dt>${label}</dt><dd>${value}</dd>`;
        $('liConnectionSettings').innerHTML = `<div class="mkt-panel-head"><h2>Connection and access</h2></div><div class="mkt-panel-body"><dl class="mkt-dl">
            ${row('LinkedIn', ov.configured ? pill(true, 'Ready') : pill(null, 'Not available yet'))}
            ${row('LinkedIn API version', esc(cap.api_version))}
            ${row('Personal profile posting', 'Available')}
            ${row('Company page posting', cap.company_pages ? (ov.plan.company_pages ? 'Available' : 'Not in your plan') : 'Requires LinkedIn approval')}
            ${row('LinkedIn analytics', cap.analytics ? (ov.plan.analytics ? 'Available' : 'Not in your plan') : 'Requires LinkedIn approval')}
            ${row('Lead Gen Forms sync', cap.lead_forms ? 'Enabled' : 'Requires LinkedIn approval')}
            ${row('Automatic token renewal', 'Only for LinkedIn-approved partners; reconnect every 60 days')}
            ${row('AI writer', ov.plan.ai ? 'Available' : 'Not in your plan')}</dl></div>
            <div class="mkt-panel-body border-top"><h3 class="li-subhead">LinkedIn leads in the CRM</h3><p class="small mkt-muted mb-2">Add people who contact you through LinkedIn as leads with the source <strong>LinkedIn</strong> and their profile link. Dhanode does not read LinkedIn profiles or send messages for you.</p>
            <a class="btn btn-sm btn-outline-secondary" href="/admin/leads/create-lead?source=linkedin">Add a LinkedIn lead</a></div>`;
        $('liConnectionSettings').setAttribute('aria-busy', 'false');
    }

    // ---- navigation and wiring -------------------------------------------------------------------
    function show(tab) { const btn = $(`li-tab-${tab}`); if (btn) bootstrap.Tab.getOrCreateInstance(btn).show(); }
    const loaded = new Set();
    function onTab(tab) {
        if (Object.keys(LISTS).includes(tab)) return loadList(tab).catch(fail);
        if (tab === 'calendar') return loadCalendar().catch(error => { $('liCalendar').innerHTML = callout(`${esc(error.message)} <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-li-action="cal-today">Try again</button>`, 'is-bad'); });
        if (tab === 'analytics') return loadAnalytics().catch(error => { $('liAnalytics').innerHTML = callout(esc(error.message), 'is-bad'); });
        if (tab === 'automation') return loadAutomation().catch(fail);
        loaded.add(tab);
    }
    root.querySelectorAll('[data-li-tab]').forEach(btn => btn.addEventListener('shown.bs.tab', () => onTab(btn.dataset.liTab)));
    async function refreshAll() {
        await loadOverview();
        const active = root.querySelector('[data-li-tab].active')?.dataset.liTab;
        if (active) onTab(active);
        loadAutomation().catch(() => {});
    }

    async function handle(type, el) {
        const id = el.dataset.id;
        switch (type) {
            case 'connect': return connect();
            case 'check': { const r = await api(`/accounts/${id}/check`, {method: 'POST', body: {}}); toast(r.message, r.data?.status === 'connected' ? 'success' : 'warning'); return refreshAll(); }
            // The dialog title is plain text, so the name is not escaped twice.
            case 'disconnect': return confirmAction(`Disconnect ${el.dataset.name}?`, 'Dhanode deletes its saved LinkedIn access for this account, cancels its scheduled posts and pauses its recurring schedules. Published posts stay on LinkedIn.', async () => { const r = await api(`/accounts/${id}/disconnect`, {method: 'POST', body: {}}); toast(r.message); refreshAll(); }, 'Disconnect', true);
            case 'new-post': return leaveCompose(() => { composeKey = null; setCompose(null); show('compose'); });
            case 'compose-reset': return leaveCompose(() => { composeKey = null; pendingDate = null; setCompose(null); });
            case 'restore': return restoreBackup();
            case 'discard-backup': forgetBackup(); $('liComposeResult').innerHTML = ''; return;
            case 'upload': { if (uploading) return; const msg = await uploadFiles($('liFile').files); return toast(msg); }
            case 'remove-media': {
                if (uploading || publishing) return;
                const r = await api(`/posts/${editing.id}/media/${id}`, {method: 'DELETE'}); forgetThumb(id); applyMedia(r.data);
                return toast(TYPES[$('liType').value]?.media && !r.data.media.length ? 'File removed. Choose another file, or change the post type.' : r.message);
            }
            case 'compose-publish': { if (publishing || uploading) return; const p = await ensureSaved(); return publishDialog(p); }
            case 'compose-schedule': { const p = await ensureSaved(); return scheduleDialog(p); }
            case 'compose-queue': { const p = await ensureSaved(); schedules = (await api('/schedules')).data; return queueDialog(p); }
            case 'see-more': $('liPreviewText').innerHTML = formatText($('liCommentary').value); return;
            case 'page': return loadList(el.dataset.list, Number(id));
            case 'bulk-approve': { const r = await api('/posts/bulk-approve', {method: 'POST', body: {post_ids: [...selected]}}); bulkResult(r.data); return; }
            case 'bulk-schedule': return bulkScheduleDialog();
            case 'cal-prev': calMonth.setMonth(calMonth.getMonth() - 1); return loadCalendar();
            case 'cal-next': calMonth.setMonth(calMonth.getMonth() + 1); return loadCalendar();
            case 'cal-today': calMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1); return loadCalendar();
            case 'cal-view': calView = id; root.querySelectorAll('[data-li-action="cal-view"]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.id === id))); return loadCalendar();
            case 'cal-add': return leaveCompose(() => { pendingDate = id; composeKey = null; setCompose(null); toast(`Write the post, then press Schedule. The date ${id} is filled in.`, 'info'); show('compose'); });
            case 'cal-day': return open(longDate(new Date(id + 'T00:00')), `<div class="d-grid gap-1">${(calDays[id] || []).map(calChip).join('')}</div>`, null);
            case 'export': {
                const blob = await api(`/analytics/export?${analyticsQuery()}`, {raw: true});
                const a = document.createElement('a'), url = URL.createObjectURL(blob); a.href = url; a.download = 'linkedin-report.csv'; a.click(); setTimeout(() => URL.revokeObjectURL(url), 1000);
                return toast('Report downloaded.');
            }
            case 'sync': { const r = await api('/analytics/sync', {method: 'POST', body: {}}); return toast(r.message, 'info'); }
            case 'pause': return confirmAction('Pause all LinkedIn automation?', 'No scheduled or recurring post is published while paused. Posts more than 24 hours late are not sent later.', async () => { const r = await api('/automation/pause', {method: 'POST', body: {}}); toast(r.message); refreshAll(); }, 'Pause');
            case 'resume': { const r = await api('/automation/resume', {method: 'POST', body: {}}); toast(r.message); return refreshAll(); }
            case 'schedule-new': return scheduleForm(null);
            case 'schedule-edit': return scheduleForm(schedules.find(s => s.id === id));
            case 'schedule-pause': case 'schedule-resume': { const r = await api(`/schedules/${id}/${type.slice(9)}`, {method: 'POST', body: {}}); toast(r.message); return loadAutomation(); }
            case 'schedule-cancel': return confirmAction('Delete this schedule?', 'Posts waiting in its queue go back to drafts. Nothing is deleted from LinkedIn.', async () => { const r = await api(`/schedules/${id}/cancel`, {method: 'POST', body: {}}); toast(r.message); loadAutomation(); refreshLists(); }, 'Delete schedule', true);
            case 'ai-use': case 'ai-save': {
                const text = $(`li-ai-${id}`).value, title = JSON.parse($('liAiResults').dataset.titles || '[]')[Number(id)] || null;
                if (type === 'ai-use') return leaveCompose(() => { composeKey = null; setCompose(null); $('liCommentary').value = text; $('liTitle').value = title || ''; $('liLanguage').value = $('liAiLanguage').value || 'English'; preview(); markDirty(); show('compose'); });
                await api('/posts', {method: 'POST', body: {title, commentary: text, language: $('liAiLanguage').value, destination_id: ov.destinations.length === 1 ? ov.destinations[0].id : null, idempotency_key: uuid()}});
                toast('Saved as a draft. Approve it before scheduling.'); el.disabled = true; el.textContent = 'Saved'; return refreshAll();
            }
            case 'ai-again': return generate($('liAiForm'));
            default: return postAction(type, id);
        }
    }
    function bulkResult(data) {
        toast(`${data.succeeded} done${data.failed ? `, ${data.failed} not done` : ''}.`, data.failed ? 'warning' : 'success');
        if (data.failed) open('Some posts were not changed', `<ul class="small">${data.results.filter(r => !r.ok).map(r => `<li>${esc(r.error)}</li>`).join('')}</ul>`, null);
        selected.clear(); refreshAll();
    }
    function bulkScheduleDialog() {
        const tomorrow = new Date(); tomorrow.setDate(tomorrow.getDate() + 1);
        open(`Schedule ${selected.size} draft(s)`, `<p>Each selected draft is approved and scheduled, one per slot, in the order shown on the Drafts page.</p><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="lb-start">First post</label><input class="form-control" type="datetime-local" id="lb-start" name="start" required value="${iso(tomorrow)}T10:00"></div>
            <div class="col-md-3"><label class="form-label" for="lb-gap">Days between</label><input class="form-control" type="number" id="lb-gap" name="gap" min="1" max="7" value="1" required></div>
            <div class="col-md-3"><label class="form-label" for="lb-tz">Time zone</label><input class="form-control" id="lb-tz" name="timezone" list="liTzList" value="${esc(ov.settings.timezone)}" required></div>
            <div class="col-12"><label class="form-label" for="lb-dest">Post as</label><select class="form-select" id="lb-dest" name="destination_id"><option value="">Keep each draft's account</option>${ov.destinations.map(d => `<option value="${esc(d.id)}">${esc(destLabel(d))}</option>`).join('')}</select></div></div>`, async form => {
            const order = [...root.querySelectorAll('[data-li-select]')].map(el => el.dataset.liSelect).filter(id => selected.has(id));
            [...selected].forEach(id => { if (!order.includes(id)) order.push(id); });
            const [date, time] = String(form.get('start')).split('T'); const gap = Number(form.get('gap'));
            const items = order.map((post_id, i) => { const d = new Date(date + 'T00:00'); d.setDate(d.getDate() + i * gap); return {post_id, scheduled_at: `${iso(d)} ${time}`, ...(form.get('destination_id') ? {destination_id: form.get('destination_id')} : {})}; });
            const r = await api('/posts/bulk-schedule', {method: 'POST', body: {items, timezone: form.get('timezone')}});
            modal.hide(); bulkResult(r.data); return true;
        }, 'Approve and schedule');
    }

    document.addEventListener('click', event => {
        const go = event.target.closest('[data-li-goto]');
        // Jumping to another section moves keyboard focus to its tab, so focus is not lost in the hidden section.
        if (go) { event.preventDefault(); modal.hide(); show(go.dataset.liGoto); $(`li-tab-${go.dataset.liGoto}`)?.focus(); return; }
        const el = event.target.closest('[data-li-action]');
        if (!el || el.disabled) return; // data-li-action is only used by this page
        if (el.tagName === 'A') return;
        event.preventDefault();
        if (el.dataset.liAction.startsWith('page') || el.dataset.liAction === 'see-more') return handle(el.dataset.liAction, el).catch(fail);
        if (el.closest('#liModal') && el.dataset.liAction === 'details') modal.hide();
        el.disabled = true;
        handle(el.dataset.liAction, el).catch(error => { if ($('liModal').classList.contains('show')) $('liModalError').textContent = error.message; else if (el.closest('#liComposeForm')) composeError(esc(error.message)); else fail(error); })
            .finally(() => { el.disabled = false; });
    });
    root.addEventListener('change', event => {
        if (event.target.matches('[data-li-select]')) { event.target.checked ? selected.add(event.target.dataset.liSelect) : selected.delete(event.target.dataset.liSelect); updateBulk(); }
    });
    root.querySelectorAll('.li-filter').forEach(form => {
        form.addEventListener('submit', e => { e.preventDefault(); loadList(form.dataset.list, 1).catch(fail); });
        form.addEventListener('reset', () => setTimeout(() => loadList(form.dataset.list, 1).catch(fail), 0));
    });
    ['input', 'change'].forEach(ev => $('liComposeForm').addEventListener(ev, e => {
        if (['liFile', 'liAlt'].includes(e.target.id)) return;
        if (e.target.id === 'liType') updateTypeUI();
        preview(); markDirty();
    }));
    // Files dropped on the upload box go through the same checks as chosen files.
    const drop = $('liDrop');
    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); if (!$('liFile').disabled) drop.classList.add('li-over'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, () => drop.classList.remove('li-over')));
    drop.addEventListener('drop', e => {
        e.preventDefault();
        if ($('liFile').disabled || uploading || !e.dataTransfer?.files?.length) return;
        composeError('');
        uploadFiles(e.dataTransfer.files).then(msg => toast(msg)).catch(error => composeError(esc(error.message)));
    });
    // Leaving the page with unsaved text or a running upload asks first (the text is also kept in this browser).
    window.addEventListener('beforeunload', e => { if (dirty || uploading) { backup(); e.preventDefault(); e.returnValue = ''; } });
    $('liComposeForm').addEventListener('submit', async e => {
        e.preventDefault();
        if (publishing || uploading || $('liSaveDraft').disabled) return;
        $('liSaveDraft').disabled = true;
        try { const r = await saveDraft(); toast(r.message || 'Draft saved.'); refreshAll(); }
        catch (error) { composeError(esc(error.message)); }
        finally { $('liSaveDraft').disabled = publishing || !composeRights().write; }
    });
    $('liAiMode').addEventListener('change', aiFields);
    $('liAiForm').addEventListener('submit', async e => {
        e.preventDefault(); aiError(''); $('liAiGo').disabled = true;
        try { await generate(e.currentTarget); }
        catch (error) { $('liAiResults').innerHTML = ''; aiError(esc(error.message)); }
        finally { $('liAiGo').disabled = !can('create') || !ov.plan.ai; }
    });
    $('liAnalyticsForm').addEventListener('submit', e => { e.preventDefault(); loadAnalytics().catch(fail); });
    $('liPeriod').addEventListener('change', () => {
        const custom = $('liPeriod').value === 'custom';
        root.querySelectorAll('.li-custom').forEach(el => el.classList.toggle('d-none', !custom));
        // A fixed period shows at once; a custom one waits for its dates and the Show button.
        if (!custom) loadAnalytics().catch(fail);
    });
    $('liSettingsForm').addEventListener('submit', async e => {
        e.preventDefault();
        try {
            const r = await api('/settings', {method: 'PUT', body: {timezone: $('liTz').value.trim(), utm_tracking: $('liSetUtm').checked, utm_campaign: $('liSetCampaign').value.trim(), reminder_minutes: Number($('liSetReminder').value)}});
            toast(r.message); refreshAll();
        } catch (error) { fail(error); }
    });
    $('liRefresh').addEventListener('click', () => refreshAll().catch(fail));

    // Result of the LinkedIn sign-in (the server redirects back here with a short status).
    const status = root.dataset.status;
    if (status) {
        const type = status === 'connected' ? 'success' : status === 'cancelled' ? 'secondary' : 'danger';
        notice(esc(root.dataset.message || (status === 'connected' ? 'LinkedIn connected.' : 'LinkedIn was not connected.')), type);
        history.replaceState(null, '', window.location.pathname);
        if (status === 'connected') setTimeout(() => show('accounts'), 0);
    }
    const hash = window.location.hash.replace('#', '');
    refreshAll().then(() => { setCompose(null); offerRestore(); if (hash && $(`li-tab-${hash}`)) show(hash); })
        .catch(error => {
            $('liStats').classList.add('d-none'); $('liStats').setAttribute('aria-busy', 'false');
            $('liSetup').innerHTML = callout(`LinkedIn could not be loaded: ${esc(error.message)}. Press Refresh to try again.`, 'is-bad');
            $('liUpcoming').innerHTML = '<p class="small mkt-muted px-3 py-3 mb-0">Not loaded.</p>';
            $('liHealth').innerHTML = '<p class="small mkt-muted mb-0">Not loaded.</p>'; $('liHealth').setAttribute('aria-busy', 'false');
        });
});
