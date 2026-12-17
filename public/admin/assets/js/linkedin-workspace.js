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
    const STATUS_CLASS = {draft: 'secondary', scheduled: 'primary', in_queue: 'info', queued: 'primary', publishing: 'primary', published: 'success', failed: 'danger', cancelled: 'secondary', verification_required: 'warning'};
    const TYPE_ICON = {text: 'fonts', article: 'link-45deg', image: 'image', multi_image: 'images', video: 'camera-video', document: 'file-earmark-pdf'};
    const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    let ov = null, editing = null, composeKey = null, schedules = [], saving = false, modalAction = null, pendingDate = null;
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
    const badge = status => `<span class="badge text-bg-${STATUS_CLASS[status] || 'secondary'}">${esc(STATUS_LABEL[status] || status)}</span>`;
    const initials = name => esc(String(name || '?').split(/\s+/).map(p => p[0]).slice(0, 2).join('').toUpperCase());
    const avatar = (url, name, size = 48) => url ? `<img src="${esc(url)}" alt="" class="li-avatar" style="width:${size}px;height:${size}px" referrerpolicy="no-referrer">` : `<span class="li-avatar" style="width:${size}px;height:${size}px" aria-hidden="true">${initials(name)}</span>`;
    const linkedinUrl = url => typeof url === 'string' && /^https:\/\/www\.linkedin\.com\//.test(url) ? url : null;
    const metric = value => value === null || value === undefined ? '<span class="text-muted small">Not available</span>' : esc(Number(value).toLocaleString('en-IN'));
    const destLabel = d => d ? `${d.name} · ${d.type === 'organization' ? 'Company page' : 'Personal profile'}` : 'Not chosen';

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
    function notice(html, type = 'info') { $('liNotice').innerHTML = html ? `<div class="alert alert-${type}">${html}</div>` : ''; }
    const fail = error => toast(error.message, 'danger');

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
        const cards = [
            ['Connected accounts', s.connected_accounts, 'person-badge'], ['Published', s.published, 'check2-circle'], ['Scheduled', s.scheduled, 'clock'],
            ['Drafts', s.drafts, 'file-earmark-text'], ['Failed', s.failed, 'x-octagon'], ['Next 7 days', s.upcoming_7_days, 'calendar-week'],
            ['Success rate', s.success_rate === null ? null : `${s.success_rate}%`, 'percent', 'Dhanode publishing'],
            ['Impressions', s.impressions, 'eye', 'From LinkedIn'], ['Engagement', s.engagement, 'hand-thumbs-up', 'From LinkedIn'], ['Followers', s.followers, 'people', 'From LinkedIn'],
        ];
        $('liStats').innerHTML = cards.map(([label, value, icon, source]) => `<div class="col-6 col-md-4 col-xl-3"><div class="card card-body h-100"><span class="text-muted small"><i class="bi bi-${icon}"></i> ${label}</span><strong class="fs-4">${value === null || value === undefined ? '<span class="fs-6 text-muted">Not available</span>' : esc(typeof value === 'number' ? value.toLocaleString('en-IN') : value)}</strong>${source ? `<span class="small text-muted">${source}</span>` : ''}</div></div>`).join('');
        $('liStats').setAttribute('aria-busy', 'false');

        const setup = [];
        if (!ov.configured) setup.push(`<div class="alert alert-info">${esc(ov.setup_message)}</div>`);
        else if (!ov.connections.length) setup.push(`<div class="alert alert-info d-flex flex-wrap gap-2 justify-content-between align-items-center"><span>Connect a LinkedIn profile to start publishing.</span>${can('manage') ? '<button class="btn btn-sm btn-linkedin" data-li-action="connect">Connect LinkedIn</button>' : '<span class="small">Ask a business admin to connect LinkedIn.</span>'}</div>`);
        if (ov.summary.verification_required) setup.push(`<div class="alert alert-warning">${ov.summary.verification_required} post(s) may already be on LinkedIn. <button class="btn btn-sm btn-link p-0 align-baseline" data-li-goto="failed">Check them</button> before trying again.</div>`);
        if (ov.queue?.stuck) setup.push(`<div class="alert alert-danger"><strong>${ov.queue.stuck} post(s) have been waiting to publish for more than 5 minutes.</strong> They will go out as soon as our system catches up. If this message stays, please contact support.</div>`);
        if (ov.settings.automation_paused) setup.push('<div class="alert alert-secondary">Automation is paused. Scheduled posts are waiting. <button class="btn btn-sm btn-link p-0 align-baseline" data-li-goto="automation">Resume</button></div>');
        ov.connections.filter(c => ['expiring', 'expired', 'reconnect_required'].includes(c.token_state)).forEach(c => setup.push(`<div class="alert alert-warning">${esc(c.name)}: ${c.token_state === 'expiring' ? `LinkedIn access ends in ${esc(c.expires_in_days)} day(s).` : 'LinkedIn access has ended.'} Reconnect to keep scheduled posts going. ${c.connected_by_me && can('manage') ? `<button class="btn btn-sm btn-link p-0 align-baseline" data-li-action="connect">Reconnect</button>` : ''}</div>`));
        const sched = schedulerInfo(ov.scheduler);
        if (!sched.ok && ov.configured) setup.push(`<div class="alert alert-danger">Scheduled posts, recurring queues and videos are not being sent: the scheduler ${esc(sched.text)}. Publish now still works for text, link, photo and document posts.</div>`);
        $('liSetup').innerHTML = setup.join('');

        $('liUpcoming').innerHTML = ov.upcoming.length ? `<ul class="list-unstyled mb-0">${ov.upcoming.map(p => `<li class="d-flex gap-2 py-2 border-bottom"><i class="bi bi-${TYPE_ICON[p.post_type] || 'fonts'} text-primary"></i><div class="flex-grow-1 text-truncate"><button class="btn btn-link p-0 text-start text-truncate d-block" data-li-action="details" data-id="${esc(p.id)}">${esc(p.title || p.commentary.slice(0, 90) || 'Untitled')}</button><span class="small text-muted">${esc(p.scheduled_local)} · ${esc(destLabel(p.destination))}</span></div>${badge(p.status)}</li>`).join('')}</ul>` : '<p class="text-muted mb-0">Nothing scheduled. <button class="btn btn-link p-0 align-baseline" data-li-action="new-post">Write a post</button>.</p>';

        const plan = ov.plan, usage = ov.usage, hasAccount = ov.configured && ov.connections.length > 0;
        const limit = (used, max) => max === null ? `${used} (no limit)` : `${used} of ${max}`;
        $('liHealth').innerHTML = `<dl class="row small mb-0">
            <dt class="col-6">LinkedIn</dt><dd class="col-6">${ov.configured ? '<span class="text-success">Ready</span>' : '<span class="text-muted">Not available yet</span>'}</dd>
            <dt class="col-6">Scheduler</dt><dd class="col-6">${(i => `<span class="text-${i.ok ? 'success' : 'danger'}" title="${esc(i.text)}">${esc(i.label)}</span>`)(schedulerInfo(ov.scheduler))}</dd>
            <dt class="col-6">Automation</dt><dd class="col-6">${!hasAccount ? 'Off until a LinkedIn account is connected' : ov.settings.automation_paused ? 'Paused' : 'On'}</dd>
            <dt class="col-6">Accounts</dt><dd class="col-6">${limit(usage.accounts, plan.accounts)}</dd>
            <dt class="col-6">Posts this month</dt><dd class="col-6">${plan.publishing ? limit(usage.monthly_posts, plan.monthly_posts) : 'Not in your plan'}</dd>
            <dt class="col-6">Scheduled posts</dt><dd class="col-6">${limit(usage.scheduled_posts, plan.scheduled_posts)}</dd>
            <dt class="col-6">Company pages</dt><dd class="col-6">${plan.company_pages ? 'Available' : (ov.capabilities.company_pages ? 'Not in your plan' : 'Requires LinkedIn approval')}</dd>
            <dt class="col-6">LinkedIn analytics</dt><dd class="col-6">${ov.analytics.available ? 'Available' : 'Not available'}</dd>
            <dt class="col-6">Time zone</dt><dd class="col-6">${esc(ov.settings.timezone)}</dd></dl>`;

        // Counters on tabs.
        const counts = {drafts: s.drafts, scheduled: s.scheduled, failed: s.failed + s.verification_required};
        root.querySelectorAll('[data-li-count]').forEach(el => { const n = counts[el.dataset.liCount]; el.classList.toggle('d-none', !n); el.textContent = n || ''; el.className = `badge rounded-pill ms-1 ${el.dataset.liCount === 'failed' ? 'text-bg-danger' : 'text-bg-secondary'} ${n ? '' : 'd-none'}`; });
        // Buttons that need a role.
        // Posts need a connected LinkedIn account: until then the create buttons stay off and say why.
        document.querySelectorAll('[data-li-action="new-post"]').forEach(b => { b.disabled = !can('create') || !hasAccount; b.title = hasAccount ? '' : 'Connect a LinkedIn account to create posts.'; });
        $('liCreateHint')?.classList.toggle('d-none', hasAccount || !can('create'));
        root.querySelectorAll('[data-li-action="connect"]').forEach(b => b.disabled = !can('manage') || !ov.configured);
        root.querySelectorAll('[data-li-action="schedule-new"]').forEach(b => b.disabled = !can('manage') || !ov.destinations.length);
        $('liSettingsSave').disabled = !can('manage');
        $('liAiGo').disabled = !can('create') || !ov.plan.ai;
        $('liAiCost').textContent = ov.plan.ai ? 'Uses AI credits from your wallet. Nothing is published automatically.' : 'The AI writer is not part of your plan.';
        // Destination pickers.
        root.querySelectorAll('.li-dest-filter').forEach(sel => { const v = sel.value; sel.innerHTML = '<option value="">All</option>' + ov.destinations.map(d => `<option value="${esc(d.id)}">${esc(destLabel(d))}</option>`).join(''); sel.value = v; });
        fillDestinations(editing?.destination);
        fillAiOptions();
        renderAccounts(); renderSettings();
    }

    // ---- accounts ------------------------------------------------------------------------------
    function renderAccounts() {
        const scopeName = {openid: 'Sign in', profile: 'Name and photo', email: 'Email', w_member_social: 'Post on profile', w_organization_social: 'Post on company pages',
            r_organization_social: 'Read page posts', rw_organization_admin: 'Page admin and statistics', r_member_postAnalytics: 'Post statistics'};
        const state = {valid: ['success', 'Connected'], expiring: ['warning', 'Expires soon'], expired: ['danger', 'Expired'], reconnect_required: ['danger', 'Reconnect needed'], disconnected: ['secondary', 'Disconnected']};
        $('liAccounts').innerHTML = ov.connections.length ? ov.connections.map(c => {
            const [cls, label] = state[c.token_state] || ['secondary', c.token_state];
            return `<div class="col-lg-6"><div class="card h-100"><div class="card-body">
                <div class="d-flex gap-3 align-items-center mb-3">${avatar(c.picture_url, c.name)}<div class="flex-grow-1"><h3 class="h6 mb-0">${esc(c.name)}</h3><span class="small text-muted">Connected by ${esc(c.connected_by_me ? 'you' : c.connected_by)} · ${esc(fmt(c.connected_at))}</span></div><span class="badge text-bg-${cls}">${label}</span></div>
                <p class="small mb-2"><strong>Access ends:</strong> ${c.expires_at ? `${esc(fmt(c.expires_at))} (${esc(c.expires_in_days)} days)` : 'Unknown'} · ${c.auto_refresh ? 'Renews automatically' : 'LinkedIn does not renew it automatically for this app; reconnect before it ends'}</p>
                <p class="small mb-2"><strong>Allowed:</strong> ${(c.scopes || []).map(s => `<span class="badge text-bg-light border me-1">${esc(scopeName[s] || s)}</span>`).join('') || '—'}</p>
                ${c.last_checked_at ? `<p class="small text-muted mb-2">Last checked ${esc(fmt(c.last_checked_at))}</p>` : ''}
                ${c.last_error ? `<div class="alert alert-warning small py-2">${esc(c.last_error)}</div>` : ''}
                <h4 class="h6 small text-muted mt-3">Can post as</h4><ul class="list-unstyled small mb-0">${(c.destinations || []).map(d => `<li class="d-flex gap-2 align-items-center py-1">${avatar(d.logo_url, d.name, 24)}<span>${esc(d.name)}</span><span class="text-muted">· ${d.type === 'organization' ? `Company page (${esc(d.role)})` : 'Personal profile'}</span>${d.is_active ? '' : '<span class="badge text-bg-secondary">Inactive</span>'}</li>`).join('')}</ul>
            </div><div class="card-footer d-flex flex-wrap gap-2">
                ${can('manage') ? `<button class="btn btn-sm btn-outline-primary" data-li-action="check" data-id="${esc(c.id)}">Check connection</button>` : ''}
                ${can('manage') && c.connected_by_me ? '<button class="btn btn-sm btn-outline-primary" data-li-action="connect">Reconnect</button>' : ''}
                ${can('manage') ? `<button class="btn btn-sm btn-outline-danger" data-li-action="disconnect" data-id="${esc(c.id)}" data-name="${esc(c.name)}">Disconnect</button>` : ''}
            </div></div></div>`;
        }).join('') : `<div class="col-12"><div class="text-center text-muted border rounded py-5"><i class="bi bi-linkedin fs-1 text-primary d-block mb-2"></i>No LinkedIn account connected yet.${!ov.configured ? `<br><span class="small">${esc(ov.setup_message)}</span>` : ''}</div></div>`;
        $('liAccounts').insertAdjacentHTML('beforeend', '<div class="col-12"><p class="small text-muted">Disconnecting deletes the saved LinkedIn access in Dhanode and cancels its scheduled posts. To remove Dhanode on LinkedIn as well, open LinkedIn → Settings → Data privacy → Permitted services.</p></div>');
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
        $('liComposeStatus').innerHTML = (editing ? `${badge(editing.status)}${editing.approved && editing.status !== 'published' ? ' <span class="badge text-bg-light border">Approved</span>' : ''}` : 'Not saved') + extra;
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
        $('liComposeError').classList.add('d-none');
        if (!keepResult) $('liComposeResult').innerHTML = '';
        fillDestinations(post?.destination);
        // A new post needs a connected account; saved posts keep their own edit rights.
        const editable = post ? post.actions.edit : !!ov?.configured && (ov?.connections?.length ?? 0) > 0;
        $('liComposeForm').querySelectorAll('input,textarea,select,button').forEach(el => { if (el.dataset.liAction !== 'compose-reset') el.disabled = !editable || !can('create'); });
        $('liComposeNeedsAccount')?.classList.toggle('d-none', !!post || ((ov?.connections?.length ?? 0) > 0 && !!ov?.configured));
        markClean();
        if (!editable && post) composeStatus(' <span class="small text-muted">Read only in this state</span>');
        updateTypeUI(); renderMedia(); preview(); showOutcome(post);
        setPublishing(publishing);
    }
    // Only the media part changes (after an upload or a removal); what the person is typing stays as it is.
    function applyMedia(post) {
        editing = {...post, title: editing?.title, commentary: editing?.commentary};
        $('liPostId').value = post.id;
        if (TYPES[post.post_type]) $('liType').value = post.post_type;
        updateTypeUI(); renderMedia(); preview();
        composeStatus(dirty ? ' <span class="small text-muted">Unsaved changes</span>' : '');
    }
    function showOutcome(post) {
        if (!post) return;
        const box = $('liComposeResult'), error = $('liComposeError');
        if (post.status === 'published') {
            const url = linkedinUrl(post.linkedin_post_url);
            box.innerHTML = `<div class="alert alert-success d-flex flex-wrap gap-2 align-items-center justify-content-between mb-0"><span><i class="bi bi-check-circle-fill"></i> Published on LinkedIn${post.published_at ? ' on ' + esc(fmt(post.published_at)) : ''}.</span><span class="d-flex flex-wrap gap-2">${url ? `<a class="btn btn-sm btn-success" href="${esc(url)}" target="_blank" rel="noopener noreferrer">View on LinkedIn <i class="bi bi-box-arrow-up-right"></i></a>` : ''}<button type="button" class="btn btn-sm btn-outline-success" data-li-action="compose-reset">Write another post</button></span></div>`;
        } else if (post.status === 'failed' && post.last_error) {
            // What the person can do next depends on why LinkedIn refused it.
            const reconnect = ['LINKEDIN_TOKEN_INVALID', 'LINKEDIN_TOKEN_EXPIRED', 'LINKEDIN_REFRESH_FAILED', 'LINKEDIN_NOT_CONNECTED', 'LINKEDIN_SCOPE_MISSING', 'LINKEDIN_NO_TOKEN'].includes(post.error_code);
            const admin = ['LINKEDIN_VERSION', 'LINKEDIN_PAGES_DISABLED'].includes(post.error_code);
            const owner = ov?.connections.find(c => (c.destinations || []).some(d => d.id === post.destination?.id));
            const next = reconnect ? ((owner ? owner.connected_by_me : true) && can('manage') ? 'Reconnect LinkedIn, then press Publish now again. <button type="button" class="btn btn-sm btn-danger ms-1" data-li-action="connect">Reconnect LinkedIn</button>' : 'Ask the person who connected this LinkedIn account to reconnect it, then press Publish now again.')
                : admin ? 'This needs your platform administrator; the post itself is fine.'
                : 'Change the post if needed, then press Publish now again.';
            error.innerHTML = `<strong>Not published.</strong> ${esc(post.last_error)}<div class="small mt-2">${next}</div>`;
            error.classList.remove('d-none');
        } else if (post.status === 'verification_required') {
            box.innerHTML = `<div class="alert alert-warning mb-0"><i class="bi bi-exclamation-triangle"></i> ${esc(post.last_error || 'LinkedIn did not confirm the post.')} <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-li-action="verify" data-id="${esc(post.id)}">I checked LinkedIn</button></div>`;
        } else if (['queued', 'publishing'].includes(post.status)) {
            box.innerHTML = `<div class="alert alert-info d-flex gap-2 align-items-start mb-0"><span class="spinner-border spinner-border-sm mt-1 flex-none" aria-hidden="true"></span><span>${esc(post.last_error || 'Sending to LinkedIn…')} You can leave this page: the result appears under Published or Needs attention.</span></div>`;
        }
    }

    // Unsaved work: marked, kept in this browser until saved, and the page asks before it is lost.
    function markDirty() {
        if (!dirty) { dirty = true; composeStatus(' <span class="small text-muted">Unsaved changes</span>'); }
        clearTimeout(markDirty.timer); markDirty.timer = setTimeout(backup, 600);
    }
    // Opening or saving a post marks the editor clean; the browser copy is removed only once the text is saved or discarded.
    function markClean() { dirty = false; clearTimeout(markDirty.timer); composeStatus(); }
    function forgetBackup() { try { localStorage.removeItem(backupKey); } catch { /* storage blocked */ } }
    function backup() { if (dirty) try { localStorage.setItem(backupKey, JSON.stringify({id: editing?.id || null, at: Date.now(), ...formData()})); } catch { /* storage full or blocked */ } }
    function savedBackup() { try { return JSON.parse(localStorage.getItem(backupKey) || 'null'); } catch { return null; } }
    function offerRestore() {
        const saved = savedBackup();
        if (!saved || !(saved.commentary || '').trim()) return;
        if (Date.now() - saved.at > 7 * 864e5) { try { localStorage.removeItem(backupKey); } catch { /* ignore */ } return; }
        $('liComposeResult').innerHTML = `<div class="alert alert-info d-flex flex-wrap gap-2 align-items-center justify-content-between mb-0"><span><i class="bi bi-clock-history"></i> You have unsaved post text from ${esc(fmt(new Date(saved.at).toISOString()))}.</span><span class="d-flex gap-2"><button type="button" class="btn btn-sm btn-primary" data-li-action="restore">Restore it</button><button type="button" class="btn btn-sm btn-outline-secondary" data-li-action="discard-backup">Discard</button></span></div>`;
    }
    async function restoreBackup() {
        const saved = savedBackup();
        if (!saved) return;
        let post = null;
        if (saved.id) post = await api(`/posts/${saved.id}`).then(r => r.data, () => null);
        if (post && !post.actions.edit) { post = null; toast('That post can no longer be changed, so the text goes into a new post.', 'info'); }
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
        $('liMediaRules').textContent = files.rule + (rules.min ? ` Add ${rules.min} to ${rules.max} photos (${count} added).` : '');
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
        const media = editing?.media || [], canEdit = !!editing?.actions?.edit && can('create') && !publishing;
        const state = {uploading: ['light border', 'Sending to LinkedIn'], processing: ['light border', 'LinkedIn is processing'], available: ['light border', 'Ready on LinkedIn'], failed: ['danger', 'LinkedIn could not use it']};
        $('liMediaList').innerHTML = media.map(m => `<div class="li-media-item"><div class="li-thumb" data-thumb="${esc(m.id)}">${thumbHtml(m)}</div>
            <div class="li-meta"><span class="li-name" title="${esc(m.name)}">${esc(m.name || m.kind)}</span><span class="text-muted">${mb(m.size_bytes)}${m.alt_text ? ' · has alt text' : ''}</span>
            ${state[m.upload_status] ? `<span class="badge text-bg-${state[m.upload_status][0]} d-block mt-1 text-truncate">${state[m.upload_status][1]}</span>` : ''}
            ${m.error ? `<span class="text-danger d-block small">${esc(m.error)}</span>` : ''}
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
        $('liCount').className = `text-nowrap ${count > max ? 'text-danger fw-semibold' : count > max * 0.9 ? 'text-warning-emphasis fw-semibold' : ''}`;
        const dest = ov?.destinations.find(d => d.id === $('liDestination').value) || editing?.destination;
        const long = count > 210;
        const shown = long ? [...text].slice(0, 210).join('').trimEnd() : text;
        const type = $('liType').value, media = editing?.media || [];
        const images = media.filter(m => m.kind === 'image');
        let content = '';
        if (type === 'article') {
            let host = ''; try { host = new URL($('liArticleUrl').value).host; } catch { host = ''; }
            const thumb = images[0] && thumbs.get(images[0].id);
            if ($('liArticleUrl').value) content = `<div class="li-link mt-2">${thumb ? `<img src="${esc(thumb)}" alt="">` : ''}<div class="p-2 bg-body-tertiary"><strong class="d-block">${esc($('liArticleTitle').value || $('liArticleUrl').value)}</strong><span class="small text-muted">${esc(host)}</span></div></div>`;
        } else if (images.length) {
            const shownImages = images.slice(0, 4);
            content = `<div class="li-media-grid mt-2 ${images.length === 1 ? 'li-one' : ''}">${shownImages.map((m, i) => { const url = thumbs.get(m.id); return `<div>${url ? `<img src="${esc(url)}" alt="${esc(m.alt_text || '')}">` : `<span class="li-media-tile h-100"><i class="bi bi-image fs-4"></i></span>`}${i === 3 && images.length > 4 ? `<span class="li-media-more">+${images.length - 4}</span>` : ''}</div>`; }).join('')}</div>`;
        } else if (media.some(m => m.kind === 'video')) {
            const v = media.find(m => m.kind === 'video');
            content = `<div class="li-media-tile mt-2" style="aspect-ratio:16/9"><span><i class="bi bi-play-circle fs-1 d-block"></i>${esc(v.name)}<span class="d-block text-muted">${mb(v.size_bytes)}</span></span></div>`;
        } else if (media.some(m => m.kind === 'document')) {
            const d = media.find(m => m.kind === 'document');
            content = `<div class="li-doc mt-2"><div class="li-doc-page"><i class="bi bi-${/\.pdf$/i.test(d.name || '') ? 'file-earmark-pdf' : 'file-earmark-richtext'}"></i></div><div class="p-2 small"><strong>${esc(d.name)}</strong></div></div>`;
        } else if (TYPES[type]?.media) {
            content = `<div class="li-media-tile mt-2 text-muted">${type === 'video' ? 'Your video appears here.' : type === 'document' ? 'Your document appears here.' : 'Your photos appear here.'}</div>`;
        }
        $('liPreview').innerHTML = `<div class="card-body"><div class="d-flex gap-2 align-items-center mb-2">${avatar(dest?.logo_url, dest?.name || 'You', 40)}<div><strong class="d-block">${esc(dest?.name || 'Choose who posts')}</strong><span class="small text-muted">${dest ? (dest.type === 'organization' ? 'Company page' : 'Personal profile') + ' · ' : ''}<i class="bi bi-globe2"></i> Anyone</span></div></div>
            <div class="li-text" id="liPreviewText">${text ? formatText(shown) : '<span class="text-muted">Your post text appears here.</span>'}${long ? '<button type="button" class="btn btn-link btn-sm p-0 li-more" data-li-action="see-more">…see more</button>' : ''}</div>${content}
            <div class="d-flex justify-content-around border-top mt-3 pt-2 small text-muted" aria-hidden="true"><span><i class="bi bi-hand-thumbs-up"></i> Like</span><span><i class="bi bi-chat-text"></i> Comment</span><span><i class="bi bi-repeat"></i> Repost</span><span><i class="bi bi-send"></i> Send</span></div></div>`;
    }
    async function saveDraft() {
        $('liComposeError').classList.add('d-none');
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
        const replacing = checkFiles(files);
        const alt = files.length === 1 ? $('liAlt').value.trim() : '';
        uploading = true; $('liFile').disabled = true; $('liUploadBtn').disabled = true;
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
            const editable = !editing || editing.actions.edit;
            $('liFile').disabled = !editable || !can('create'); $('liUploadBtn').disabled = !editable || !can('create');
        }
    }

    // ---- publishing ----------------------------------------------------------------------------
    function setPublishing(on) {
        publishing = on;
        ['liPublishBtn', 'liSaveDraft'].forEach(id => { if (on) $(id).disabled = true; });
        root.querySelectorAll('[data-li-action="compose-schedule"],[data-li-action="compose-queue"]').forEach(b => { if (on) b.disabled = true; });
        $('liPublishBtn').innerHTML = on ? '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Publishing…' : 'Publish now';
        if (!on) {
            const editable = (!editing || editing.actions.edit) && can('create');
            ['liPublishBtn', 'liSaveDraft'].forEach(id => { $(id).disabled = !editable; });
            root.querySelectorAll('[data-li-action="compose-schedule"],[data-li-action="compose-queue"]').forEach(b => { b.disabled = !editable; });
        }
    }
    function publishDialog(post) {
        const slow = post.media.some(m => ['video', 'document'].includes(m.kind)) || post.media.reduce((sum, m) => sum + m.size_bytes, 0) > 25 * 1048576;
        const files = post.media.length ? ` with ${post.media.length === 1 ? 'one file' : post.media.length + ' files'}` : '';
        confirmAction('Publish to LinkedIn now?', `This posts publicly on LinkedIn as <strong>${esc(destLabel(post.destination))}</strong>${files}. It cannot be undone from Dhanode; you can delete it on LinkedIn.${slow ? '<br><span class="small text-muted">LinkedIn first processes videos and documents. Dhanode publishes the post as soon as LinkedIn is ready, usually within a few minutes.</span>' : ''}`, async () => {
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
            <div class="row g-3"><div class="col-md-7"><label class="form-label" for="li-when">Date and time</label><input class="form-control" type="datetime-local" id="li-when" name="when" required value="${esc(preset)}"></div>
            <div class="col-md-5"><label class="form-label" for="li-tz">Time zone</label><input class="form-control" id="li-tz" name="timezone" list="liTzList" value="${esc(tz)}" required></div></div>
            <p class="form-text">From 5 minutes to ${esc(ov.limits.schedule_max_days)} days ahead.</p>`, async form => {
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
        const a = p.actions;
        const btn = (action, label, cls = 'outline-primary', perm = 'create') => can(perm) ? `<button class="btn btn-sm btn-${cls}" data-li-action="${action}" data-id="${esc(p.id)}">${label}</button>` : '';
        const actions = [
            a.edit ? btn('edit', 'Edit') : '',
            a.publish ? btn('publish', 'Publish now', 'linkedin') : '',
            a.schedule ? btn('schedule', p.status === 'scheduled' ? 'Reschedule' : 'Schedule') : '',
            a.approve && !p.approved && list === 'drafts' ? btn('approve', 'Approve') : '',
            a.retry ? btn('retry', 'Retry') : '',
            a.verify ? btn('verify', 'Resolve', 'warning') : '',
            a.unschedule && p.status !== 'failed' && p.status !== 'cancelled' ? btn('unschedule', 'Back to drafts', 'outline-secondary', 'update') : '',
            a.cancel ? btn('cancel', 'Cancel', 'outline-danger', 'delete') : '',
            a.duplicate ? btn('duplicate', 'Duplicate', 'outline-secondary') : '',
            a.view && linkedinUrl(p.linkedin_post_url) ? `<a class="btn btn-sm btn-outline-success" href="${esc(linkedinUrl(p.linkedin_post_url))}" target="_blank" rel="noopener noreferrer">View on LinkedIn <i class="bi bi-box-arrow-up-right"></i></a>` : '',
            a.delete ? btn('delete', 'Delete', 'outline-danger', 'delete') : '',
        ].join('');
        const when = p.status === 'published' ? `Published ${esc(fmt(p.published_at))}` : p.scheduled_local ? `${esc(p.scheduled_local)} (${esc(p.timezone)})` : p.suggested_day ? `Plan day ${esc(p.suggested_day)}` : `Updated ${esc(fmt(p.updated_at))}`;
        return `<div class="list-group-item py-3"><div class="d-flex gap-3">
            ${list === 'drafts' ? `<input class="form-check-input mt-1 flex-none" type="checkbox" data-li-select="${esc(p.id)}" ${selected.has(p.id) ? 'checked' : ''} aria-label="Select ${esc(p.title || 'draft')}">` : ''}
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-1">${badge(p.status)}${p.approved && p.status !== 'published' ? '<span class="badge text-bg-light border">Approved</span>' : ''}${p.source === 'ai' ? '<span class="badge text-bg-light border"><i class="bi bi-stars"></i> AI</span>' : ''}${p.source === 'recurring' || p.schedule_name ? `<span class="badge text-bg-light border"><i class="bi bi-arrow-repeat"></i> ${esc(p.schedule_name || 'Recurring')}</span>` : ''}<span class="small text-muted"><i class="bi bi-${TYPE_ICON[p.post_type] || 'fonts'}"></i> ${esc(p.post_type.replace('_', ' '))}${p.media.length ? ` · ${p.media.length} file(s)` : ''}</span></div>
                <button class="btn btn-link p-0 text-start fw-semibold text-body text-decoration-none" data-li-action="details" data-id="${esc(p.id)}">${esc(p.title || (p.commentary || '').split('\n')[0].slice(0, 100) || 'Untitled post')}</button>
                <p class="small text-muted mb-1 text-truncate">${esc((p.commentary || '').replace(/\s+/g, ' ').slice(0, 220))}</p>
                <p class="small mb-1"><i class="bi bi-person"></i> ${esc(destLabel(p.destination))} · <i class="bi bi-clock"></i> ${when}${p.approved_by ? ` · Approved by ${esc(p.approved_by)}` : ''}</p>
                ${p.last_error && p.status !== 'published' ? `<p class="small text-danger mb-1"><i class="bi bi-exclamation-circle"></i> ${esc(p.last_error)}</p>` : ''}
                <div class="d-flex flex-wrap gap-2 mt-2">${actions}</div>
            </div></div></div>`;
    }
    async function loadList(list, page = pages[list]) {
        pages[list] = page;
        const container = $(`li-list-${list}`);
        container.innerHTML = '<div class="list-group placeholder-glow">' + '<div class="list-group-item py-3"><span class="placeholder col-3"></span><span class="placeholder col-10 mt-2"></span><span class="placeholder col-6 mt-2"></span></div>'.repeat(3) + '</div>';
        try {
            const {data} = await api(`/posts?${new URLSearchParams({...filtersFor(list), page, per_page: 10})}`);
            const empty = {drafts: 'No drafts. Write a post or use the AI writer.', scheduled: 'Nothing scheduled.', published: 'Nothing published yet.', failed: 'Nothing needs attention.'}[list];
            container.innerHTML = data.data.length ? `<div class="list-group">${data.data.map(p => postRow(p, list)).join('')}</div>
                <div class="d-flex justify-content-between align-items-center mt-2 small"><span>Page ${data.current_page} of ${data.last_page} · ${data.total} post(s)</span><div class="d-flex gap-2"><button class="btn btn-sm btn-outline-secondary" data-li-action="page" data-list="${list}" data-id="${data.current_page - 1}" ${data.current_page <= 1 ? 'disabled' : ''}>Previous</button><button class="btn btn-sm btn-outline-secondary" data-li-action="page" data-list="${list}" data-id="${data.current_page + 1}" ${data.current_page >= data.last_page ? 'disabled' : ''}>Next</button></div></div>`
                : `<div class="text-center text-muted border rounded py-5">${empty}${list === 'drafts' && can('create') ? '<div class="mt-2"><button class="btn btn-sm btn-linkedin" data-li-action="new-post">Create post</button> <button class="btn btn-sm btn-outline-primary" data-li-goto="ai">AI writer</button></div>' : ''}</div>`;
        } catch (error) {
            container.innerHTML = `<div class="alert alert-danger">${esc(error.message)} <button class="btn btn-sm btn-link" data-li-action="page" data-list="${list}" data-id="${page}">Try again</button></div>`;
        }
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
        open(p.title || 'LinkedIn post', `<div class="row g-3"><div class="col-md-7"><div class="li-preview card"><div class="card-body"><div class="d-flex gap-2 align-items-center mb-2">${avatar(pv.author_image, pv.author || '?', 40)}<strong>${esc(pv.author || 'No account chosen')}</strong></div><div class="li-text">${formatText(pv.text)}</div>${p.media.length ? `<p class="small text-muted mt-2 mb-0">${p.media.map(m => esc(m.name)).join(', ')}</p>` : ''}${p.article_url ? `<div class="border rounded p-2 mt-2 small">${esc(p.article_title || p.article_url)}</div>` : ''}</div></div>
            <p class="small text-muted mt-1">${pv.characters} of ${pv.max_characters} characters${pv.see_more ? ' · LinkedIn will show "…see more"' : ''}${pv.hashtags.length ? ' · Hashtags: ' + pv.hashtags.map(h => '#' + esc(h)).join(' ') : ''}</p></div>
            <div class="col-md-5"><dl class="small mb-0"><dt>Status</dt><dd>${badge(p.status)}</dd><dt>Posts as</dt><dd>${esc(destLabel(p.destination))}</dd><dt>When</dt><dd>${p.published_at ? 'Published ' + esc(fmt(p.published_at)) : p.scheduled_local ? esc(p.scheduled_local) + ' (' + esc(p.timezone) + ')' : '—'}</dd>
            <dt>Approval</dt><dd>${p.approved ? `Approved by ${esc(p.approved_by)} · ${esc(fmt(p.approved_at))}` : 'Not approved'}</dd><dt>Created by</dt><dd>${esc(p.created_by)}${p.source === 'ai' ? ' (AI draft)' : ''}</dd>
            ${linkedinUrl(p.linkedin_post_url) ? `<dt>On LinkedIn</dt><dd><a href="${esc(linkedinUrl(p.linkedin_post_url))}" target="_blank" rel="noopener noreferrer">View post</a></dd>` : ''}${p.last_error ? `<dt>Last error</dt><dd class="text-danger">${esc(p.last_error)}</dd>` : ''}</dl></div></div>
            ${p.attempt_log.length ? `<h3 class="h6 mt-3">Publishing attempts</h3><div class="table-responsive"><table class="table table-sm small"><thead><tr><th>#</th><th>Result</th><th>HTTP</th><th>Message</th><th>Time</th></tr></thead><tbody>${p.attempt_log.map(a => `<tr><td>${a.attempt}</td><td>${esc(a.outcome)}</td><td>${esc(a.http_status ?? '')}</td><td>${esc(a.message ?? '')}</td><td>${esc(fmt(a.started_at))}</td></tr>`).join('')}</tbody></table></div>` : ''}`, null);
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
            <div class="form-check"><input class="form-check-input" type="radio" name="outcome" id="li-v1" value="published" required><label class="form-check-label" for="li-v1">It is on LinkedIn</label></div>
            <div class="ms-4 mb-2"><label class="form-label small" for="li-vurl">Post link (optional)</label><input class="form-control form-control-sm" type="url" id="li-vurl" name="url" placeholder="https://www.linkedin.com/feed/update/..."></div>
            <div class="form-check"><input class="form-check-input" type="radio" name="outcome" id="li-v2" value="not_published"><label class="form-check-label" for="li-v2">It is not on LinkedIn (allow retry)</label></div>`, async form => {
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
        $('liAiResults').innerHTML = '<div class="card card-body placeholder-glow"><span class="placeholder col-4"></span><span class="placeholder col-12 mt-2"></span><span class="placeholder col-10 mt-2"></span><span class="placeholder col-8 mt-2"></span><p class="small text-muted mt-2 mb-0">Writing… this can take up to a minute.</p></div>';
        const {data, message} = await api('/ai/generate', {method: 'POST', body});
        toast(message);
        if (data.drafts.length) {
            $('liAiResults').innerHTML = `<div class="alert alert-success">${esc(message)} <button class="btn btn-sm btn-link p-0 align-baseline" data-li-goto="drafts">Open drafts</button></div><div class="list-group">${data.drafts.map(p => postRow(p, 'ai')).join('')}</div>`;
            refreshAll();
            return;
        }
        $('liAiResults').innerHTML = `<p class="small text-muted">Credits used: ${esc(data.credits_charged)}. Edit freely; nothing is saved or published until you choose.</p>` + data.posts.map((p, i) => `<div class="card mb-3"><div class="card-body"><label class="form-label small text-muted" for="li-ai-${i}">${esc(p.title || `Version ${i + 1}`)}</label><textarea class="form-control" id="li-ai-${i}" rows="8">${esc(p.commentary)}</textarea>${p.hashtags?.length ? `<p class="small text-muted mt-2 mb-0">Hashtags: ${p.hashtags.map(h => esc(h.startsWith('#') ? h : '#' + h)).join(' ')}</p>` : ''}</div><div class="card-footer d-flex gap-2 flex-wrap"><button class="btn btn-sm btn-primary" data-li-action="ai-use" data-id="${i}">Open in editor</button><button class="btn btn-sm btn-outline-primary" data-li-action="ai-save" data-id="${i}">Save as draft</button><button class="btn btn-sm btn-outline-secondary" data-li-action="ai-again">Regenerate</button></div></div>`).join('');
        $('liAiResults').dataset.titles = JSON.stringify(data.posts.map(p => p.title || null));
    }

    // ---- calendar ------------------------------------------------------------------------------
    const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    async function loadCalendar() {
        const first = new Date(calMonth);
        const start = new Date(first); start.setDate(1 - ((first.getDay() + 6) % 7));
        const end = new Date(start); end.setDate(start.getDate() + 41);
        $('liCalTitle').textContent = first.toLocaleDateString('en-IN', {month: 'long', year: 'numeric'});
        $('liCalendar').innerHTML = '<div class="text-muted py-4 text-center">Loading calendar…</div>';
        const {data} = await api(`/calendar?${new URLSearchParams({from: iso(start), to: iso(end)})}`);
        const byDay = {};
        data.posts.forEach(p => (byDay[p.calendar_date] ||= []).push({kind: 'post', time: p.calendar_time, p}));
        data.slots.forEach(s => { const [date, time] = s.local.split(' '); (byDay[date] ||= []).push({kind: 'slot', time, s}); });
        Object.values(byDay).forEach(items => items.sort((a, b) => (a.time || '').localeCompare(b.time || '')));
        const color = st => st === 'published' ? 'bg-success' : ['failed', 'verification_required'].includes(st) ? 'bg-danger' : st === 'cancelled' ? 'bg-secondary' : 'bg-primary';
        const chip = item => item.kind === 'post'
            ? `<button class="li-chip ${color(item.p.status)}" data-li-action="details" data-id="${esc(item.p.id)}" title="${esc(STATUS_LABEL[item.p.status])}: ${esc(item.p.title || item.p.commentary)}">${esc(item.time)} ${esc(item.p.title || item.p.commentary.slice(0, 40))}</button>`
            : `<span class="li-chip li-chip-slot" title="Recurring slot: ${esc(item.s.name)} · ${esc(item.s.destination)}">${esc(item.time)} ${esc(item.s.name)}</span>`;
        const today = iso(new Date());
        if (calView === 'list') {
            const days = Object.keys(byDay).sort().filter(d => d >= iso(start) && d <= iso(end));
            $('liCalendar').innerHTML = days.length ? `<div class="list-group">${days.map(d => `<div class="list-group-item"><strong class="d-block mb-1">${new Date(d + 'T00:00').toLocaleDateString('en-IN', {weekday: 'long', day: 'numeric', month: 'long'})}</strong>${byDay[d].map(chip).join('')}</div>`).join('')}</div>` : '<div class="text-center text-muted border rounded py-5">Nothing in these weeks.</div>';
            return;
        }
        let html = WEEKDAYS.map(w => `<div class="li-cal-head">${w}</div>`).join('');
        for (let i = 0; i < 42; i++) {
            const d = new Date(start); d.setDate(start.getDate() + i);
            const key = iso(d), items = byDay[key] || [], out = d.getMonth() !== first.getMonth();
            html += `<div class="${out ? 'li-cal-out' : ''} ${items.length ? '' : 'li-cal-empty'} ${key === today ? 'li-cal-today' : ''}"><div class="d-flex justify-content-between"><span>${d.getDate()}<span class="d-md-none"> ${d.toLocaleDateString('en-IN', {weekday: 'short', month: 'short'})}</span></span>${key >= today && can('create') ? `<button class="btn btn-link btn-sm p-0 lh-1" data-li-action="cal-add" data-id="${key}" aria-label="New post on ${key}"><i class="bi bi-plus-circle"></i></button>` : ''}</div>${items.map(chip).join('')}</div>`;
        }
        $('liCalendar').innerHTML = `<div class="li-cal">${html}</div><p class="small text-muted mt-2">Times are shown in ${esc(data.timezone)}.</p>`;
    }

    // ---- analytics -----------------------------------------------------------------------------
    function analyticsQuery() { return new URLSearchParams(Object.fromEntries([...new FormData($('liAnalyticsForm'))].filter(([, v]) => v !== ''))); }
    async function loadAnalytics() {
        $('liAnalytics').innerHTML = '<div class="text-muted py-4 text-center">Loading…</div>';
        const {data} = await api(`/analytics?${analyticsQuery()}`);
        const l = data.local, li = data.linkedin, av = li.availability;
        const trend = Object.entries(data.local_trend || {});
        const max = Math.max(1, ...trend.map(([, v]) => v));
        const totals = li.totals;
        const metrics = [['impressions', 'Impressions'], ['members_reached', 'Members reached'], ['reactions', 'Reactions'], ['comments', 'Comments'], ['reshares', 'Reposts'], ['clicks', 'Clicks']];
        const engagementRate = totals && totals.impressions ? ((['reactions', 'comments', 'reshares', 'clicks'].reduce((sum, k) => sum + (totals[k] || 0), 0) * 100) / totals.impressions).toFixed(2) + '%' : null;
        $('liAnalytics').innerHTML = `
            <h2 class="h6">Dhanode publishing <span class="small text-muted fw-normal">(counted by Dhanode)</span></h2>
            <div class="row g-3 mb-4">${[['Published', l.published], ['Failed', l.failed], ['Check on LinkedIn', l.verification_required], ['Scheduled now', l.scheduled], ['Drafts now', l.drafts], ['Success rate', l.success_rate === null ? null : l.success_rate + '%']].map(([k, v]) => `<div class="col-6 col-md-4 col-xl-2"><div class="card card-body"><span class="small text-muted">${k}</span><strong class="fs-5">${v === null ? '<span class="fs-6 text-muted">No data</span>' : esc(v)}</strong></div></div>`).join('')}</div>
            <div class="card mb-4"><div class="card-body"><h3 class="h6">Posts published per day</h3>${trend.length ? `<div class="li-bars" role="img" aria-label="Posts published per day">${trend.map(([d, v]) => `<div style="height:${Math.round(v * 100 / max)}%" title="${esc(d)}: ${v}"></div>`).join('')}</div><div class="d-flex justify-content-between small text-muted mt-1"><span>${esc(trend[0][0])}</span><span>${esc(trend[trend.length - 1][0])}</span></div>` : '<p class="text-muted mb-0">No posts published in this period.</p>'}</div></div>
            <h2 class="h6">From LinkedIn <span class="small text-muted fw-normal">(numbers LinkedIn reports${av.last_synced_at ? ', last updated ' + esc(fmt(av.last_synced_at)) : ''})</span></h2>
            ${av.available ? `<div class="row g-3 mb-3">${metrics.map(([k, label]) => `<div class="col-6 col-md-4 col-xl-2"><div class="card card-body"><span class="small text-muted">${label}</span><strong class="fs-5">${totals ? metric(totals[k]) : metric(null)}</strong></div></div>`).join('')}<div class="col-6 col-md-4 col-xl-2"><div class="card card-body"><span class="small text-muted">Engagement rate</span><strong class="fs-5">${engagementRate ?? '<span class="small text-muted">Not available</span>'}</strong></div></div><div class="col-6 col-md-4 col-xl-2"><div class="card card-body"><span class="small text-muted">Followers</span><strong class="fs-6 text-muted">Not available</strong><span class="small text-muted">${esc(av.followers_reason)}</span></div></div></div>
                ${totals ? '' : '<p class="text-muted">No LinkedIn numbers yet. Press "Update LinkedIn numbers" or wait for the next automatic update.</p>'}
                ${li.best_hour ? `<div class="alert alert-light border"><strong>Best time to post:</strong> ${esc(li.best_hour.label)} (${esc(data.range.timezone)}), based on ${esc(li.best_hour.based_on_posts)} post(s). Small numbers of posts make this a rough guide.</div>` : ''}
                ${li.best_posts.length ? `<div class="card"><div class="card-header"><h3 class="h6 mb-0">Best performing posts</h3></div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Post</th><th>Impressions</th><th>Engagement</th><th>Published</th></tr></thead><tbody>${li.best_posts.map(p => `<tr><td>${linkedinUrl(p.url) ? `<a href="${esc(linkedinUrl(p.url))}" target="_blank" rel="noopener noreferrer">${esc(p.title)}</a>` : esc(p.title)}</td><td>${metric(p.impressions)}</td><td>${metric(p.engagement)}</td><td>${esc(fmt(p.published_at))}</td></tr>`).join('')}</tbody></table></div></div>` : ''}`
                : `<div class="alert alert-secondary"><strong>LinkedIn numbers are not available.</strong> ${esc(av.reason)}</div>`}`;
        root.querySelector('[data-li-action="sync"]').disabled = !av.available;
    }

    // ---- automation ----------------------------------------------------------------------------
    const freqText = s => s.frequency === 'daily' ? 'Every day' : s.frequency === 'weekly' ? 'Every ' + (s.weekdays || []).map(d => WEEKDAYS[d - 1]).join(', ') : s.frequency === 'monthly' ? `Every month on day ${s.day_of_month}` : `Every ${s.interval_days} days`;
    async function loadAutomation() {
        schedules = (await api('/schedules')).data;
        const st = ov.settings;
        if (!ov.configured || !ov.connections.length) {
            // Nothing can be published without an account, so automation is not on.
            $('liAutomationState').innerHTML = `<div><h2 class="h6 mb-1"><i class="bi bi-pause-circle text-secondary"></i> Automation is off</h2><p class="small text-muted mb-0">${ov.configured ? 'It starts working after you connect a LinkedIn account.' : esc(ov.setup_message)}</p></div>${ov.configured && can('manage') ? '<button class="btn btn-linkedin" data-li-action="connect"><i class="bi bi-linkedin"></i> Connect LinkedIn</button>' : ''}`;
        } else $('liAutomationState').innerHTML = `<div><h2 class="h6 mb-1">${st.automation_paused ? '<i class="bi bi-pause-circle text-warning"></i> Automation is paused' : '<i class="bi bi-play-circle text-success"></i> Automation is on'}</h2><p class="small text-muted mb-0">${st.automation_paused ? `Paused ${esc(fmt(st.paused_at))}. Scheduled and recurring posts wait. Posts more than 24 hours late are not sent and need a new time.` : 'Approved scheduled posts and recurring queues publish on time.'} Scheduler: ${(i => i.ok ? 'running' : `<span class="text-danger">${esc(i.text)}</span>`)(schedulerInfo(ov.scheduler))}.</p></div>
            ${can('manage') ? (st.automation_paused ? '<button class="btn btn-success" data-li-action="resume">Resume automation</button>' : '<button class="btn btn-outline-warning" data-li-action="pause">Pause all automation</button>') : ''}`;
        $('liSchedules').innerHTML = schedules.length ? `<div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Name</th><th>Posts as</th><th>When</th><th>Next slot</th><th>Queue</th><th>Status</th><th></th></tr></thead><tbody>${schedules.map(s => `<tr><td><strong>${esc(s.name)}</strong></td><td class="small">${esc(destLabel(s.destination))}</td><td class="small">${esc(freqText(s))} at ${esc(s.time_of_day)}<br><span class="text-muted">${esc(s.timezone)}</span></td><td class="small">${s.status === 'active' ? esc(s.next_run_local) : '—'}</td><td>${s.queued_posts} post(s)</td><td><span class="badge text-bg-${s.status === 'active' ? 'success' : 'secondary'}">${esc(s.status)}</span></td>
            <td class="text-end text-nowrap">${can('manage') ? `<button class="btn btn-sm btn-outline-primary" data-li-action="schedule-edit" data-id="${esc(s.id)}">Edit</button> ${s.status === 'active' ? `<button class="btn btn-sm btn-outline-secondary" data-li-action="schedule-pause" data-id="${esc(s.id)}">Pause</button>` : `<button class="btn btn-sm btn-outline-success" data-li-action="schedule-resume" data-id="${esc(s.id)}">Resume</button>`} <button class="btn btn-sm btn-outline-danger" data-li-action="schedule-cancel" data-id="${esc(s.id)}">Delete</button>` : ''}</td></tr>`).join('')}</tbody></table></div></div>`
            : '<div class="text-center text-muted border rounded py-5">No recurring schedules. Create one, then add approved posts to its queue from Drafts or the editor.</div>';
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
            <div class="col-12" data-freq="weekly"><span class="form-label d-block">Days</span>${WEEKDAYS.map((w, i) => `<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="weekdays" value="${i + 1}" id="ls-w${i}" ${(s?.weekdays || [1, 3, 5]).includes(i + 1) ? 'checked' : ''}><label class="form-check-label" for="ls-w${i}">${w}</label></div>`).join('')}</div>
            <div class="col-md-4" data-freq="monthly"><label class="form-label" for="ls-dom">Day of month</label><input class="form-control" type="number" min="1" max="31" id="ls-dom" name="day_of_month" value="${esc(s?.day_of_month || 1)}"><div class="form-text">31 means the last day in shorter months.</div></div>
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
        const row = (label, value) => `<dt class="col-6">${label}</dt><dd class="col-6">${value}</dd>`;
        $('liConnectionSettings').innerHTML = `<h2 class="h6">Connection and access</h2><dl class="row small mb-3">
            ${row('LinkedIn', ov.configured ? '<span class="text-success">Ready</span>' : '<span class="text-muted">Not available yet</span>')}
            ${row('LinkedIn API version', esc(cap.api_version))}
            ${row('Personal profile posting', 'Available')}
            ${row('Company page posting', cap.company_pages ? (ov.plan.company_pages ? 'Available' : 'Not in your plan') : 'Requires LinkedIn approval')}
            ${row('LinkedIn analytics', cap.analytics ? (ov.plan.analytics ? 'Available' : 'Not in your plan') : 'Requires LinkedIn approval')}
            ${row('Lead Gen Forms sync', cap.lead_forms ? 'Enabled' : 'Requires LinkedIn approval')}
            ${row('Automatic token renewal', 'Only for LinkedIn-approved partners; reconnect every 60 days')}
            ${row('AI writer', ov.plan.ai ? 'Available' : 'Not in your plan')}</dl>
            <h3 class="h6">LinkedIn leads in the CRM</h3><p class="small mb-2">Add people who contact you through LinkedIn as leads with the source <strong>LinkedIn</strong> and their profile link. Dhanode does not read LinkedIn profiles or send messages for you.</p>
            <a class="btn btn-sm btn-outline-primary" href="/admin/leads/create-lead?source=linkedin">Add a LinkedIn lead</a>`;
    }

    // ---- navigation and wiring -------------------------------------------------------------------
    function show(tab) { const btn = $(`li-tab-${tab}`); if (btn) bootstrap.Tab.getOrCreateInstance(btn).show(); }
    const loaded = new Set();
    function onTab(tab) {
        if (Object.keys(LISTS).includes(tab)) return loadList(tab).catch(fail);
        if (tab === 'calendar') return loadCalendar().catch(error => { $('liCalendar').innerHTML = `<div class="alert alert-danger">${esc(error.message)}</div>`; });
        if (tab === 'analytics') return loadAnalytics().catch(error => { $('liAnalytics').innerHTML = `<div class="alert alert-danger">${esc(error.message)}</div>`; });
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
            case 'disconnect': return confirmAction(`Disconnect ${esc(el.dataset.name)}?`, 'Dhanode deletes its saved LinkedIn access for this account, cancels its scheduled posts and pauses its recurring schedules. Published posts stay on LinkedIn.', async () => { const r = await api(`/accounts/${id}/disconnect`, {method: 'POST', body: {}}); toast(r.message); refreshAll(); }, 'Disconnect', true);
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
            case 'cal-view': calView = id; root.querySelectorAll('[data-li-action="cal-view"]').forEach(b => b.classList.toggle('active', b.dataset.id === id)); return loadCalendar();
            case 'cal-add': return leaveCompose(() => { pendingDate = id; composeKey = null; setCompose(null); toast(`Write the post, then press Schedule. The date ${id} is filled in.`, 'info'); show('compose'); });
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
        if (go) { event.preventDefault(); modal.hide(); return show(go.dataset.liGoto); }
        const el = event.target.closest('[data-li-action]');
        if (!el || el.disabled) return; // data-li-action is only used by this page
        if (el.tagName === 'A') return;
        event.preventDefault();
        if (el.dataset.liAction.startsWith('page') || el.dataset.liAction === 'see-more') return handle(el.dataset.liAction, el).catch(fail);
        if (el.closest('#liModal') && el.dataset.liAction === 'details') modal.hide();
        el.disabled = true;
        handle(el.dataset.liAction, el).catch(error => { if ($('liModal').classList.contains('show')) $('liModalError').textContent = error.message; else if (el.closest('#liComposeForm')) { $('liComposeError').textContent = error.message; $('liComposeError').classList.remove('d-none'); } else fail(error); })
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
        $('liComposeError').classList.add('d-none');
        uploadFiles(e.dataTransfer.files).then(msg => toast(msg)).catch(error => { $('liComposeError').textContent = error.message; $('liComposeError').classList.remove('d-none'); });
    });
    // Leaving the page with unsaved text or a running upload asks first (the text is also kept in this browser).
    window.addEventListener('beforeunload', e => { if (dirty || uploading) { backup(); e.preventDefault(); e.returnValue = ''; } });
    $('liComposeForm').addEventListener('submit', async e => {
        e.preventDefault();
        if (publishing || uploading || $('liSaveDraft').disabled) return;
        $('liSaveDraft').disabled = true;
        try { const r = await saveDraft(); toast(r.message || 'Draft saved.'); refreshAll(); }
        catch (error) { $('liComposeError').textContent = error.message; $('liComposeError').classList.remove('d-none'); }
        finally { $('liSaveDraft').disabled = publishing || !((!editing || editing.actions.edit) && can('create')); }
    });
    $('liAiMode').addEventListener('change', aiFields);
    $('liAiForm').addEventListener('submit', async e => {
        e.preventDefault(); $('liAiError').classList.add('d-none'); $('liAiGo').disabled = true;
        try { await generate(e.currentTarget); }
        catch (error) { $('liAiResults').innerHTML = ''; $('liAiError').textContent = error.message; $('liAiError').classList.remove('d-none'); }
        finally { $('liAiGo').disabled = !can('create') || !ov.plan.ai; }
    });
    $('liAnalyticsForm').addEventListener('submit', e => { e.preventDefault(); loadAnalytics().catch(fail); });
    $('liPeriod').addEventListener('change', () => root.querySelectorAll('.li-custom').forEach(el => el.classList.toggle('d-none', $('liPeriod').value !== 'custom')));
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
        notice(esc(root.dataset.message || (status === 'connected' ? 'LinkedIn connected.' : 'LinkedIn was not connected.')), type === 'secondary' ? 'secondary' : type);
        history.replaceState(null, '', window.location.pathname);
        if (status === 'connected') setTimeout(() => show('accounts'), 0);
    }
    const hash = window.location.hash.replace('#', '');
    refreshAll().then(() => { setCompose(null); offerRestore(); if (hash && $(`li-tab-${hash}`)) show(hash); })
        .catch(error => { $('liStats').innerHTML = `<div class="col-12"><div class="alert alert-danger">LinkedIn could not be loaded: ${esc(error.message)}. Press Refresh to try again.</div></div>`; $('liStats').setAttribute('aria-busy', 'false'); });
});
