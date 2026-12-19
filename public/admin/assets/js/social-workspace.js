// Instagram, Threads and Social Media workspace. Talks only to Dhanode's own API (/api/v1/businesses/{id}/social);
// Instagram and Threads tokens never reach the browser. Every action is checked again on the server.
document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('#socialWorkspace');
    if (!root) return;
    const PROVIDER = root.dataset.provider; // all | instagram | threads
    const PROVIDERS = PROVIDER === 'all' ? ['instagram', 'threads', 'facebook'] : [PROVIDER];
    const INSIGHT_PROVIDERS = PROVIDERS.filter(p => p !== 'facebook');
    const base = `/api/v1/businesses/${encodeURIComponent(root.dataset.business)}/social`;
    const headers = {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Business-Id': root.dataset.business, 'X-Requested-With': 'XMLHttpRequest'};
    if (root.dataset.branch) headers['X-Branch-Id'] = root.dataset.branch;
    const $ = id => document.getElementById(id);
    const panel = key => root.querySelector(`[data-so-panel="${key}"]`);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const LABEL = {instagram: 'Instagram', threads: 'Threads', facebook: 'Facebook'};
    const ACCOUNT_HELP = {
        instagram: 'Connect a Business or Creator account.',
        threads: 'Connect the Threads profile you publish with. Threads asks for its own permission.',
        facebook: 'Connect a Facebook Page you have permission to publish to.',
    };
    const accountLabel = a => a?.provider === 'facebook' ? a.name : (a?.username ? '@' + a.username : a?.name || '');
    const FORMAT_LABEL = {image: 'Photo', carousel: 'Carousel', reel: 'Reel', story: 'Story', text: 'Text', video: 'Video'};
    const STATUS_LABEL = {draft: 'Draft', scheduled: 'Scheduled', queued: 'Queued', processing: 'Processing', publishing: 'Publishing', published: 'Published',
        partially_published: 'Partially published', failed: 'Failed', cancelled: 'Cancelled', pending: 'Not sent', verification_required: 'Check needed'};
    // Status pills (dhanode-marketing.css): ok, warn, bad, info, or '' for neutral.
    const STATUS_CLASS = {draft: '', scheduled: 'info', queued: 'info', processing: 'info', publishing: 'info', published: 'ok',
        partially_published: 'warn', failed: 'bad', cancelled: '', pending: '', verification_required: 'warn'};
    const HEALTH = {healthy: ['ok', 'Connected'], expiring: ['warn', 'Expires soon'], warning: ['warn', 'Check needed'], reconnect_required: ['bad', 'Reconnect required'], disconnected: ['', 'Disconnected']};
    // Account permissions in plain words instead of API scope names.
    const SCOPE_LABEL = {instagram_business_basic: 'Profile', instagram_business_content_publish: 'Publishing', instagram_business_manage_messages: 'Messages',
        instagram_business_manage_comments: 'Comments', instagram_business_manage_insights: 'Insights', threads_basic: 'Profile', threads_content_publish: 'Publishing',
        threads_manage_replies: 'Manage replies', threads_read_replies: 'Read replies', threads_manage_insights: 'Insights', threads_manage_mentions: 'Mentions', threads_keyword_search: 'Search',
        pages_show_list: 'Page selection', pages_read_engagement: 'Page details', pages_manage_posts: 'Publishing'};
    const LIMIT = {instagram: 2200, threads: 500, facebook: 5000};
    const VIDEO_CHUNK_BYTES = 16 * 1024 * 1024;
    const MIN_VIDEO_CHUNK_BYTES = 512 * 1024;
    const MAX_VIDEO_BYTES = 1024 * 1024 * 1024;
    let ov = null, saving = false, modalAction = null, dirty = false;
    const loaded = new Set();

    // ---- helpers -------------------------------------------------------------------------------
    async function api(path, {method = 'GET', body, raw = false} = {}) {
        const multipart = body instanceof FormData;
        const response = await fetch(base + path, {credentials: 'same-origin', method, headers: {...headers, ...(body !== undefined && !multipart ? {'Content-Type': 'application/json'} : {})},
            body: body === undefined ? undefined : multipart ? body : JSON.stringify(body)});
        if (raw && response.ok) return response.blob();
        const result = await response.json().catch(() => ({}));
        if (!response.ok || result.success === false) {
            const fields = result.errors || result.error?.fields || {};
            const error = new Error(Object.values(fields).flat().join(' ') || result.message || (response.status === 429 ? 'Too many requests. Wait a minute and try again.' : `Request failed (${response.status}).`));
            error.fields = fields; error.code = result.error?.code; error.status = response.status;
            throw error;
        }
        return result.data;
    }
    const fmt = iso => iso ? new Date(iso).toLocaleString('en-IN', {dateStyle: 'medium', timeStyle: 'short'}) : '—';
    /** Minor units in the currency Meta reported (INR, USD ...). */
    function money(minor, currency) {
        try { return new Intl.NumberFormat('en-IN', {style: 'currency', currency: currency || 'INR'}).format(minor / 100); } catch { return `${(minor / 100).toFixed(2)} ${currency || ''}`.trim(); }
    }
    const num = value => value === null || value === undefined ? '<span class="text-muted small" title="Not provided by the platform">Not available</span>' : esc(Number(value).toLocaleString('en-IN'));
    const pill = (tone, text) => `<span class="mkt-status${tone ? ` is-${tone}` : ''}">${esc(text)}</span>`;
    const badge = status => pill(STATUS_CLASS[status] ?? '', STATUS_LABEL[status] || status);
    const health = a => pill(...(HEALTH[a.health] || ['', a.health]));
    const pf = (provider, size = 'sm') => `<span class="mkt-pf ${size ? `is-${size}` : ''}" data-pf="${esc(provider)}" title="${esc(LABEL[provider] || provider)}"><i class="bi bi-${esc(provider)}" aria-hidden="true"></i></span>`;
    const scopeNames = scopes => [...new Set((scopes || []).map(s => SCOPE_LABEL[s] || s.replace(/^(instagram_business_|threads_|pages_)/, '').replaceAll('_', ' ')))];
    // Time zone of the business: calendar days and times are shown in it, the same zone posts are scheduled in.
    const tzDay = (iso, tz = ov?.timezone) => new Intl.DateTimeFormat('en-CA', {timeZone: tz || undefined, year: 'numeric', month: '2-digit', day: '2-digit'}).format(new Date(iso));
    const tzTime = (iso, tz = ov?.timezone) => new Date(iso).toLocaleTimeString('en-IN', {timeZone: tz || undefined, hour: '2-digit', minute: '2-digit'});
    const initials = name => esc(String(name || '?').replace(/^@/, '').split(/\s+/).map(p => p[0]).slice(0, 2).join('').toUpperCase());
    const avatar = (url, name, size = 40) => /^https:\/\//.test(url || '') ? `<img src="${esc(url)}" alt="" class="so-avatar" style="width:${size}px;height:${size}px" referrerpolicy="no-referrer">`
        : `<span class="so-avatar" style="width:${size}px;height:${size}px">${initials(name)}</span>`;
    const safeLink = url => typeof url === 'string' && /^https:\/\/((www\.)?(instagram\.com|threads\.net|threads\.com|fb\.watch)|(www\.|m\.)?facebook\.com)\//.test(url) ? url : null;
    const can = action => !!ov?.permissions?.[action];
    const accounts = (provider = null) => PROVIDERS.flatMap(p => ov?.providers?.[p]?.accounts || []).filter(a => !provider || a.provider === provider);
    const empty = (icon, title, text, action = '') => `<div class="mkt-empty"><span class="mkt-empty-icon"><i class="bi bi-${icon}" aria-hidden="true"></i></span><p class="mkt-empty-title">${esc(title)}</p><p class="mkt-empty-text">${esc(text)}</p>${action}</div>`;
    const errorBox = (error, retry) => `<div class="mkt-callout is-bad align-items-center" role="alert"><i class="bi bi-exclamation-octagon" aria-hidden="true"></i><span class="flex-grow-1">${esc(error.message)}</span>${retry ? `<button class="btn btn-sm btn-outline-danger" data-so-reload="${retry}">Try again</button>` : ''}</div>`;
    /** A plan limit such as "/ 300", or a link to choose a plan when the business has no active plan. */
    const planLimit = (plan, value) => plan?.has_plan === false
        ? ' <a class="small fw-bold" href="/admin/billing-credits/current-plan">Needs a plan</a>'
        : `<small> / ${esc(value ?? 'Unlimited')}</small>`;
    const loading = () => '<div aria-busy="true" aria-label="Loading"><div class="mkt-skel-grid mb-3"><span class="mkt-skel is-block"></span><span class="mkt-skel is-block"></span><span class="mkt-skel is-block"></span></div><span class="mkt-skel" style="width:40%"></span><span class="mkt-skel" style="width:75%"></span><span class="mkt-skel" style="width:60%"></span></div>';

    function toast(message, type = 'success') {
        const el = document.createElement('div');
        el.className = `toast align-items-center text-bg-${type} border-0`;
        el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
        el.innerHTML = `<div class="d-flex"><div class="toast-body">${esc(message)}</div><button type="button" class="btn-close ${type === 'warning' ? '' : 'btn-close-white'} me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
        $('soToasts').appendChild(el);
        const t = new bootstrap.Toast(el, {delay: type === 'danger' ? 9000 : 5000});
        el.addEventListener('hidden.bs.toast', () => el.remove());
        t.show();
    }
    const fail = error => toast(error.message, 'danger');
    function notice(html, type = 'info') { root.querySelector('[data-so-notice]').innerHTML = html ? `<div class="alert alert-${type}">${html}</div>` : ''; }

    const modal = new bootstrap.Modal($('soModal'), {backdrop: 'static'});
    $('soModal').addEventListener('hide.bs.modal', e => { if (saving) e.preventDefault(); });
    function open(title, html, action, label = 'Save', danger = false) {
        $('soModalTitle').textContent = title; $('soModalBody').innerHTML = html; $('soModalError').textContent = '';
        $('soModalSave').textContent = label; $('soModalSave').hidden = !action;
        $('soModalSave').className = `btn ${danger ? 'btn-danger' : 'btn-primary'}`;
        modalAction = action; modal.show();
    }
    $('soModalSave').addEventListener('click', async () => {
        if (!modalAction || saving) return;
        saving = true; $('soModalSave').disabled = true; $('soModalError').textContent = '';
        try { await modalAction(); saving = false; modal.hide(); } catch (error) { $('soModalError').textContent = error.message; } finally { saving = false; $('soModalSave').disabled = false; }
    });
    const confirmThen = (title, text, label, run, danger = false) => open(title, `<p class="mb-0">${esc(text)}</p>`, run, label, danger);
    async function busy(button, run) {
        if (button?.disabled) return;
        // The button keeps its text (and so its accessible name) while the spinner shows.
        if (button) { button.disabled = true; button.setAttribute('aria-busy', 'true'); button.dataset.label = button.innerHTML; button.innerHTML = `<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>${button.textContent.trim() || '<span class="visually-hidden">Working</span>'}`; }
        try { return await run(); } catch (error) { fail(error); } finally { if (button) { button.disabled = false; button.removeAttribute('aria-busy'); button.innerHTML = button.dataset.label; } }
    }

    // ---- loading and tabs ----------------------------------------------------------------------
    async function loadOverview() {
        ov = await api('');
        const sum = key => PROVIDERS.reduce((n, p) => n + (ov.providers[p]?.summary?.[key] || 0), 0);
        // Counts on the tabs: failed posts on Publishing History, unread messages, new comments (every platform of this page), drafts and scheduled.
        setCount('history', sum('failed') + sum('verification_required'), 'danger', 'need attention');
        setCount('messages', ov.providers.instagram?.summary?.unread_messages || 0, 'primary', 'unread');
        setCount('comments', sum('new_comments'), 'primary', 'new');
        if (PROVIDER === 'all') { setCount('drafts', ov.posts?.drafts || 0, 'secondary', 'drafts'); setCount('scheduled', ov.posts?.scheduled || 0, 'secondary', 'scheduled'); }
        const missing = INSIGHT_PROVIDERS.filter(p => !ov.providers[p].configured);
        const alerts = [];
        if (missing.length) alerts.push(missing.map(p => esc(ov.providers[p].setup_message)).join(' '));
        if (!ov.scheduler.running) alerts.push('Scheduled posts are paused right now and will go out when this is fixed. If this message stays, please contact support.');
        root.querySelector('[data-so-notice]').innerHTML = alerts.map(html => `<div class="mkt-callout is-warn mb-3"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span>${html}</span></div>`).join('');
    }
    function setCount(tab, value, tone = 'primary', what = '') {
        const el = root.querySelector(`[data-so-count="${tab}"]`);
        if (!el) return;
        el.innerHTML = value ? `${esc(value)}${what ? `<span class="visually-hidden"> ${esc(what)}</span>` : ''}` : '';
        el.className = `badge rounded-pill ms-1 ${value ? '' : 'd-none'} text-bg-${tone}`;
    }
    const RENDER = {};
    async function show(tab, force = false) {
        if (!RENDER[tab] || (loaded.has(tab) && !force)) return;
        loaded.add(tab);
        const el = panel(tab);
        // First load: a skeleton. Reloading a panel (filters, pages, after an action): the old content dims until the new one arrives.
        if (!el.dataset.ready) el.innerHTML = loading(); else el.classList.add('is-refreshing');
        el.setAttribute('aria-busy', 'true');
        try { await RENDER[tab](el); el.dataset.ready = '1'; } catch (error) { el.innerHTML = errorBox(error, tab); loaded.delete(tab); delete el.dataset.ready; }
        finally { el.classList.remove('is-refreshing'); el.removeAttribute('aria-busy'); }
    }
    const activeTab = () => root.querySelector('[data-so-tab].active')?.dataset.soTab;
    const goto = tab => { const b = root.querySelector(`[data-so-tab="${tab}"]`); if (b) bootstrap.Tab.getOrCreateInstance(b).show(); };
    root.querySelectorAll('[data-so-tab]').forEach(b => b.addEventListener('shown.bs.tab', () => { b.scrollIntoView({block: 'nearest', inline: 'center'}); show(b.dataset.soTab); }));
    document.addEventListener('click', e => {
        const go = e.target.closest('[data-so-goto]');
        if (go) {
            e.preventDefault();
            const target = go.dataset.soGoto;
            if (['compose', 'reels', 'stories'].includes(target) || go.hasAttribute('data-so-create')) {
                if (dirty && post && !confirm('Discard unsaved changes?')) return;
                resetComposer(); if (target === 'posts') postsMode = 'new';
                if (activeTab() === target) show(target, true);
            }
            goto(target);
        }
        const reload = e.target.closest('[data-so-reload]');
        if (reload) { if (reload.dataset.soReload === 'boot') busy(reload, boot); else show(reload.dataset.soReload, true); }
    });
    document.querySelector('[data-so-refresh]')?.addEventListener('click', e => busy(e.currentTarget, async () => { await loadOverview(); loaded.clear(); await show(activeTab(), true); }));
    window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

    // ---- overview ------------------------------------------------------------------------------
    RENDER.overview = async el => {
        const kpi = (label, value, icon, hint = '', {alert = false, go = null} = {}) => {
            const body = `<p class="mkt-kpi-label"><i class="bi bi-${icon}" aria-hidden="true"></i>${esc(label)}</p><p class="mkt-kpi-value">${value}</p>${hint ? `<p class="mkt-kpi-hint">${hint}</p>` : ''}`;
            return go && panel(go) ? `<a href="#so-${go}" class="mkt-kpi ${alert ? 'is-alert' : ''}" data-so-goto="${go}">${body}</a>` : `<div class="mkt-kpi ${alert ? 'is-alert' : ''}">${body}</div>`;
        };
        const sum = key => PROVIDERS.reduce((n, p) => n + (ov.providers[p].summary[key] || 0), 0);
        const all = accounts().filter(a => a.status !== 'disconnected');
        const attention = all.filter(a => a.health !== 'healthy');
        const published = sum('published'), failed = sum('failed'), toCheck = failed + sum('verification_required');
        const single = PROVIDERS.length === 1 ? ov.providers[PROVIDERS[0]] : null;
        const posting = single ? `${esc(single.usage?.monthly_posts ?? 0)}${planLimit(single.plan, single.plan?.monthly_posts)}` : esc(PROVIDERS.reduce((n, p) => n + (ov.providers[p].usage?.monthly_posts || 0), 0));
        let html = `<div class="mkt-kpis mb-4">
            ${kpi('Connected accounts', `${all.length}${single ? planLimit(single.plan, single.plan?.accounts) : ''}`, 'person-badge', attention.length ? `<span class="text-danger fw-bold">${attention.length} need attention</span>` : (all.length ? 'All working' : 'None yet'), {go: 'accounts'})}
            ${kpi('Scheduled', esc(sum('scheduled')), 'clock', 'Waiting to go out', {go: panel('calendar') ? 'calendar' : 'scheduled'})}
            ${kpi('Published', esc(published), 'check2-circle', 'Sent by Dhanode')}
            ${kpi('Failed or to check', esc(toCheck), 'exclamation-triangle', toCheck ? 'Open to retry or confirm' : 'Nothing to fix', {alert: toCheck > 0, go: panel('history') ? 'history' : null})}
            ${panel('messages') ? kpi('Unread messages', esc(ov.providers.instagram?.summary?.unread_messages ?? 0), 'chat-dots', '', {go: 'messages'}) : ''}
            ${panel('comments') ? kpi(PROVIDER === 'threads' ? 'New replies' : 'New comments', esc(sum('new_comments')), 'chat-left-text', '', {go: 'comments'}) : ''}
            ${kpi('Posts this month', posting, 'calendar-check', single?.plan?.has_plan === false ? 'No active plan' : 'Counts toward your plan')}
            ${kpi('Success rate', published + failed ? `${Math.round(published * 100 / (published + failed))}%` : '<span class="mkt-na">No posts yet</span>', 'graph-up', published + failed ? `${esc(published)} of ${esc(published + failed)} sent` : '')}
        </div>`;
        // The Social Media page covers several platforms: one row each, so a weak platform is easy to spot.
        if (PROVIDERS.length > 1) {
            html += `<section class="mkt-panel mb-4" aria-labelledby="soByPlatform"><div class="mkt-panel-head"><h2 id="soByPlatform">By platform</h2></div><div class="table-responsive"><table class="table mkt-table">
                <thead><tr><th scope="col">Platform</th><th scope="col" class="mkt-num">Accounts</th><th scope="col" class="mkt-num">Scheduled</th><th scope="col" class="mkt-num">Published</th><th scope="col" class="mkt-num">Failed or to check</th><th scope="col" class="mkt-num">Posts this month</th><th scope="col">Status</th></tr></thead><tbody>
                ${PROVIDERS.map(p => { const d = ov.providers[p], s = d.summary; const bad = d.accounts.filter(a => a.status !== 'disconnected' && a.health !== 'healthy').length;
                    return `<tr><th scope="row"><span class="mkt-pf-text">${pf(p)} ${LABEL[p]}</span></th><td class="mkt-num">${esc(d.accounts.filter(a => a.status !== 'disconnected').length)}${planLimit(d.plan, d.plan?.accounts)}</td>
                        <td class="mkt-num">${esc(s.scheduled)}</td><td class="mkt-num">${esc(s.published)}</td><td class="mkt-num ${s.failed + s.verification_required ? 'text-danger fw-bold' : ''}">${esc(s.failed + s.verification_required)}</td>
                        <td class="mkt-num">${esc(d.usage?.monthly_posts ?? 0)}${planLimit(d.plan, d.plan?.monthly_posts)}</td>
                        <td>${!d.configured ? pill('', 'Not available yet') : !d.accounts.length ? pill('', 'Not connected') : bad ? pill('warn', `${bad} need attention`) : pill('ok', 'Working')}</td></tr>`; }).join('')}
                </tbody></table></div></section>`;
        }
        const upcoming = await api(`/posts?status=scheduled,queued,processing&per_page=6${PROVIDER === 'all' ? '' : `&provider=${PROVIDER}`}`);
        const providersOf = p => [...new Set(p.destinations.map(d => d.provider))];
        html += `<div class="row g-3"><div class="col-xl-7"><section class="mkt-panel h-100" aria-labelledby="soComing"><div class="mkt-panel-head"><div><h2 id="soComing">Coming up</h2><p>Next posts in ${esc(ov.timezone)}</p></div>${panel('calendar') ? '<button class="btn btn-sm btn-outline-secondary" data-so-goto="calendar"><i class="bi bi-calendar3"></i> Open calendar</button>' : ''}</div>
            ${upcoming.items.length ? `<ul class="mkt-rows">${upcoming.items.map(p => `<li class="mkt-row"><span class="d-flex gap-1">${providersOf(p).map(x => pf(x)).join('')}</span><span class="mkt-row-main"><span class="mkt-row-title">${esc(p.title || (p.caption || '').split('\n')[0] || 'Untitled')}</span><span class="mkt-row-meta">${fmt(p.scheduled_at)}</span></span><span class="mkt-row-side">${badge(p.status)}<button class="btn btn-sm btn-link p-0" data-post-details="${esc(p.id)}">Details</button></span></li>`).join('')}</ul>`
                : `<div class="mkt-panel-body">${empty('calendar-plus', 'Nothing scheduled', 'Schedule a post and it appears here with the time it goes out.', can('create') && (panel('compose') || panel('posts')) ? `<button class="btn btn-primary btn-sm" data-so-goto="${panel('compose') ? 'compose' : 'posts'}" data-so-create><i class="bi bi-pencil-square"></i> Create a post</button>` : '')}</div>`}</section></div>
            <div class="col-xl-5"><section class="mkt-panel h-100" aria-labelledby="soHealth"><div class="mkt-panel-head"><h2 id="soHealth">Account health</h2>${pill(ov.scheduler.running ? 'ok' : 'bad', ov.scheduler.running ? 'Scheduler running' : 'Scheduler paused')}</div>
                ${all.length ? `<ul class="mkt-rows">${all.map(a => `<li class="mkt-row"><span class="position-relative">${avatar(a.picture_url, accountLabel(a), 34)}</span><span class="mkt-row-main"><span class="mkt-row-title">${esc(a.name || a.username)}</span><span class="mkt-row-meta">${pf(a.provider)} ${esc(accountLabel(a))}${a.expires_in_days !== null && a.expires_in_days <= 10 ? ` · <span class="${a.expires_in_days <= 3 ? 'text-danger fw-bold' : ''}">access ends in ${esc(a.expires_in_days)} days</span>` : ''}</span></span><span class="mkt-row-side">${health(a)}${a.health !== 'healthy' && can('manage') ? `<button class="btn btn-sm btn-outline-secondary" data-so-connect="${esc(a.provider)}">Reconnect</button>` : ''}</span></li>`).join('')}</ul>`
                    : `<div class="mkt-panel-body">${empty('person-plus', 'No accounts connected', 'Connect an account to publish, schedule and see results here.', '<button class="btn btn-outline-primary btn-sm" data-so-goto="accounts">Connect an account</button>')}</div>`}
            </section></div></div>`;
        el.innerHTML = html;
    };

    // ---- accounts ------------------------------------------------------------------------------
    RENDER.accounts = async el => {
        el.innerHTML = `<div class="mkt-gap">${PROVIDERS.map(p => {
            const d = ov.providers[p];
            const list = d.accounts;
            // This button adds an account, so a full plan turns it off (Facebook checks when a Page is picked). The Reconnect
            // buttons on the account cards stay on: renewing a sign-in is allowed on a full plan.
            const limit = d.plan?.accounts ?? null;
            const full = p !== 'facebook' && limit !== null && (d.usage?.accounts ?? 0) >= limit;
            const why = !d.configured ? d.setup_message : !can('manage') ? 'Your role cannot connect accounts. Ask the business owner.'
                : full ? `Your plan allows ${limit} ${LABEL[p]} account(s). Disconnect one to connect another.` : '';
            // Instagram reuses the account already signed in there. Adding a second one asks Instagram to show its sign-in, so another account can be chosen.
            const another = p === 'instagram' && list.some(a => a.status !== 'disconnected');
            const note = why || (another ? 'Instagram asks you to sign in, so you can choose a different account.' : '');
            return `<section class="mkt-panel" aria-labelledby="soAcc-${p}"><div class="mkt-panel-head"><div class="d-flex gap-3 align-items-center">${pf(p, 'lg')}<div><h2 id="soAcc-${p}">${p === 'facebook' ? 'Facebook Pages' : LABEL[p] + ' accounts'}</h2><p>${esc(ACCOUNT_HELP[p])}</p></div></div>
                <div class="text-md-end"><button class="btn btn-primary btn-sm" data-so-connect="${p}" ${another ? 'data-so-another' : ''} ${why ? 'disabled' : ''} ${note ? `aria-describedby="soWhy-${p}"` : ''}><i class="bi bi-plus-lg"></i> ${another ? `Add another ${LABEL[p]} account` : `Connect ${LABEL[p]}`}</button>${note ? `<p class="small text-muted mb-0 mt-1" id="soWhy-${p}">${esc(note)}</p>` : ''}</div></div>
                <div class="mkt-panel-body">${list.length ? `<div class="row g-3">${list.map(a => accountCard(a)).join('')}</div>` : empty('person-plus', `No ${LABEL[p]} account connected`, d.configured ? 'Connect an account to publish and manage it here.' : d.setup_message)}</div></section>`;
        }).join('')}</div>`;
    };
    const accountCard = a => {
        const perms = scopeNames(a.scopes);
        return `<div class="col-md-6 col-xxl-4"><article class="mkt-panel h-100 d-flex flex-column" aria-label="${esc(LABEL[a.provider])} account ${esc(accountLabel(a))}"><div class="mkt-panel-body flex-grow-1">
        <div class="d-flex gap-3 align-items-center mb-3"><span class="${a.provider === 'instagram' ? 'so-ig-ring' : ''}">${avatar(a.picture_url, accountLabel(a), 48)}</span>
            <div class="min-w-0 flex-grow-1"><div class="fw-bold text-truncate">${esc(a.name || a.username)}</div><div class="mkt-muted small text-truncate">${esc(accountLabel(a))}${a.account_type ? ` · ${esc(a.account_type)}` : ''}</div></div>${health(a)}</div>
        <dl class="mkt-dl">
            <dt>Followers</dt><dd class="mkt-num">${num(a.followers)}</dd>
            <dt>Access until</dt><dd>${a.expires_at ? `${fmt(a.expires_at)}${a.expires_in_days !== null && a.expires_in_days <= 10 ? ` <span class="${a.expires_in_days <= 3 ? 'text-danger' : 'text-warning-emphasis'} fw-bold">(${esc(a.expires_in_days)} days left)</span>` : ''}` : '—'}</dd>
            ${a.provider === 'instagram' ? `<dt>Message and comment webhooks</dt><dd>${a.webhooks === 'subscribed' ? 'Subscribed' : a.webhooks === 'error' ? '<span class="text-danger fw-bold">Check needed</span>' : 'Not subscribed'}</dd>` : ''}
            <dt>Permissions</dt><dd>${perms.length ? esc(perms.join(', ')) : '—'}</dd>
            <dt>Last check</dt><dd>${fmt(a.last_checked_at)}</dd>
        </dl>
        ${a.last_error ? `<div class="mkt-callout is-warn mt-3"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span>${esc(a.last_error)}</span></div>` : ''}
        ${a.webhook_error ? `<div class="mkt-callout is-warn mt-2"><i class="bi bi-broadcast" aria-hidden="true"></i><span>${esc(a.webhook_error)}</span></div>` : ''}
    </div><div class="mkt-panel-foot">
        ${a.status === 'disconnected' ? '' : `<button class="btn btn-sm btn-outline-secondary" data-so-check="${esc(a.id)}" ${can('manage') ? '' : 'disabled'}><i class="bi bi-heart-pulse"></i> Check</button>`}
        ${a.health !== 'healthy' ? `<button class="btn btn-sm btn-primary" data-so-connect="${esc(a.provider)}" ${can('manage') ? '' : 'disabled'}><i class="bi bi-arrow-repeat"></i> Reconnect</button>` : ''}
        ${a.status === 'disconnected' ? '' : `<button class="btn btn-sm btn-outline-danger ms-auto" data-so-disconnect="${esc(a.id)}" data-name="${esc(accountLabel(a))}" ${can('manage') ? '' : 'disabled'}><i class="bi bi-x-circle"></i> Disconnect</button>`}
    </div></article></div>`;
    };
    root.addEventListener('click', e => {
        const connect = e.target.closest('[data-so-connect]');
        if (connect) busy(connect, async () => { const d = await api(`/connect/${connect.dataset.soConnect}`, {method: 'POST', body: {client: 'web', another_account: connect.hasAttribute('data-so-another')}}); dirty = false; window.location.href = d.url; });
        const check = e.target.closest('[data-so-check]');
        if (check) busy(check, async () => {
            const {result, account} = await api(`/accounts/${check.dataset.soCheck}/check`, {method: 'POST'});
            const warning = result.active ? account.webhook_error : result.message;
            toast(warning || (result.active ? 'The account is connected and working.' : 'The account needs to be reconnected.'), warning || !result.active ? 'warning' : 'success');
            await loadOverview();
            show('accounts', true);
        });
        const disc = e.target.closest('[data-so-disconnect]');
        if (disc) confirmThen('Disconnect account', `Disconnect ${disc.dataset.name}? Scheduled posts to this account are cancelled and nothing more is published or answered through it.`, 'Disconnect', async () => {
            await api(`/accounts/${disc.dataset.soDisconnect}/disconnect`, {method: 'POST'}); toast('Account disconnected.'); await loadOverview(); show('accounts', true);
        }, true);
    });

    // ---- composer ------------------------------------------------------------------------------
    let post = null, composerTab = null, postsMode = null, prefillWhen = null;
    function resetComposer() { post = null; dirty = false; ['compose', 'reels', 'stories', 'posts'].forEach(t => { if (panel(t)) { loaded.delete(t); delete panel(t).dataset.ready; } }); }
    async function edit(id) {
        post = await api(`/posts/${id}`);
        dirty = false;
        const fmtKey = post.destinations.find(d => PROVIDERS.includes(d.provider))?.format;
        const tab = panel('compose') ? 'compose' : fmtKey === 'story' && panel('stories') ? 'stories' : fmtKey === 'reel' && panel('reels') ? 'reels' : 'posts';
        if (tab === 'posts') postsMode = 'new';
        loaded.delete(tab); delete panel(tab).dataset.ready;
        if (activeTab() === tab) show(tab, true); else goto(tab);
    }
    function composer(fixedFormat) {
        return async el => {
            composerTab = el.closest('[data-so-panel]').dataset.soPanel;
            if (!can('create')) { el.innerHTML = empty('lock', 'You cannot create posts', 'Your role can view posts but not create them. Ask the business owner for access.'); return; }
            const providers = fixedFormat ? ['instagram'] : PROVIDERS;
            // The app keys are missing on the server: say so plainly instead of asking to connect an account that cannot be connected.
            if (!providers.some(p => ov.providers[p].configured)) { el.innerHTML = empty('hourglass-split', 'Posting is not available yet', providers.map(p => ov.providers[p].setup_message).join(' ')); return; }
            const list = accounts().filter(a => providers.includes(a.provider) && a.status !== 'disconnected');
            if (!list.length) { el.innerHTML = empty('person-plus', 'Connect an account first', `Publishing needs a connected ${providers.map(p => LABEL[p]).join(' or ')} account.`, `<button class="btn btn-primary so-brand" data-so-goto="accounts">Go to accounts</button>`); return; }
            const p = post || {caption: '', destinations: [], media: [], options: {}};
            const chosen = Object.fromEntries((p.destinations || []).map(d => [d.account?.id, d]));
            const defaultFormat = a => fixedFormat || (a.provider === 'instagram' ? 'image' : 'text');
            const opts = p.options || {};
            const editable = !post || ['draft', 'scheduled'].includes(post.status);
            // A day picked on the calendar ("+" on a day) arrives here as the suggested schedule time.
            const when = p.scheduled_local || (!post && prefillWhen) || '';
            prefillWhen = null;
            let step = 0;
            const group = (title, body, aside = '') => `<div class="mkt-field-group"><div class="mkt-field-label"><span><span class="mkt-step-no" aria-hidden="true">${++step}</span>${title}</span>${aside}</div>${body}</div>`;
            el.innerHTML = `<div class="mkt-composer"><form class="mkt-panel" data-so-form novalidate>
                <div class="mkt-panel-head"><h2>${post ? (editable ? 'Edit post' : 'Post') : fixedFormat === 'reel' ? 'New Reel' : fixedFormat === 'story' ? 'New Story' : PROVIDER === 'threads' ? 'New thread' : 'New post'}</h2><span data-so-status>${post ? badge(post.status) : pill('', 'Not saved')}</span></div>
                <div class="mkt-panel-body"><fieldset ${editable ? '' : 'disabled'}>
                ${group('Where to publish', `<div class="mkt-dest-list" role="group" aria-label="Accounts to publish to">
                    ${list.map(a => { const d = chosen[a.id]; const formats = ov.providers[a.provider].formats.filter(f => !fixedFormat || f === fixedFormat);
                        return `<div class="mkt-dest"><div class="form-check"><input class="form-check-input" type="checkbox" id="soDest${esc(a.id)}" data-dest="${esc(a.id)}" data-provider="${a.provider}" ${d || (!post && list.length === 1) ? 'checked' : ''} ${a.health === 'reconnect_required' ? 'disabled' : ''}>
                        <label class="form-check-label" for="soDest${esc(a.id)}">${pf(a.provider)}${avatar(a.picture_url, accountLabel(a), 22)}<span>${esc(accountLabel(a))}</span></label></div>
                        ${a.health === 'reconnect_required' ? `<div>${pill('bad', 'Reconnect required')}</div>` : ''}
                        <div class="mkt-dest-opts"><select class="form-select form-select-sm" data-format="${esc(a.id)}" aria-label="Format for ${esc(accountLabel(a))}" ${fixedFormat ? 'disabled' : ''}>${formats.map(f => `<option value="${f}" ${(d?.format || defaultFormat(a)) === f ? 'selected' : ''}>${FORMAT_LABEL[f]}</option>`).join('')}</select>
                        ${fixedFormat === 'story' ? '' : `<button type="button" class="btn btn-sm btn-link px-1" data-dcap-toggle="${esc(a.id)}" aria-expanded="${d?.caption ? 'true' : 'false'}"><i class="bi bi-pencil"></i> Own caption</button>`}</div>
                        ${fixedFormat === 'story' ? '' : `<textarea class="form-control form-control-sm ${d?.caption ? '' : 'd-none'}" rows="2" maxlength="${LIMIT[a.provider]}" data-dcap="${esc(a.id)}" aria-label="Caption only for ${esc(accountLabel(a))}" placeholder="Caption only for ${esc(accountLabel(a))}. Leave empty to use the main caption.">${esc(d?.caption || '')}</textarea>`}</div>`; }).join('')}</div>
                    ${(p.destinations || []).filter(d => !providers.includes(d.provider)).map(d => `<div class="small mkt-muted mt-2">${pf(d.provider)} Also goes to ${esc(accountLabel(d.account))} (${LABEL[d.provider]}). Edit it on the Social Media page.</div>`).join('')}`,
                    list.length > 1 ? '<span class="small mkt-muted fw-semibold">One post, many accounts</span>' : '')}
                ${group(fixedFormat === 'story' ? 'Note' : 'Caption', `<label class="visually-hidden" for="soCaption">${fixedFormat === 'story' ? 'Note (Stories show no caption)' : 'Caption'}</label>
                    <textarea class="form-control" id="soCaption" name="caption" rows="7" maxlength="5000" placeholder="${fixedFormat === 'story' ? 'Stories show no caption. Keep a note for your team.' : 'Write your caption. Hashtags, emojis, Hindi and line breaks are kept as written.'}">${esc(p.caption || '')}</textarea>
                    <div class="d-flex justify-content-between small mt-1"><span class="mkt-muted">${fixedFormat === 'story' ? 'Stories show no caption.' : 'Each account can have its own caption: use "Own caption" above.'}</span><span data-so-counter aria-live="polite"></span></div>
                    ${providers.includes('threads') ? `<div class="mt-3" data-so-threadparts><span class="form-label d-block small fw-bold">More posts in this thread <span class="mkt-muted fw-normal">(Threads only, each up to 500 characters)</span></span>
                        <div data-parts>${(opts.thread_parts || []).map((t, i) => partRow(t, i)).join('')}</div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-add-part><i class="bi bi-plus"></i> Add a post to the thread</button></div>
                        <div class="row g-2 mt-1"><div class="col-md-4"><label class="form-label small" for="soTopic">Topic tag</label><input class="form-control form-control-sm" id="soTopic" maxlength="50" value="${esc(opts.topic_tag || '')}"></div>
                        <div class="col-md-4"><label class="form-label small" for="soReplyCtl">Who can reply</label><select class="form-select form-select-sm" id="soReplyCtl">${['everyone', 'accounts_you_follow', 'mentioned_only', 'followers_only'].map(v => `<option value="${v}" ${opts.reply_control === v ? 'selected' : ''}>${v.replaceAll('_', ' ')}</option>`).join('')}</select></div></div>` : ''}
                    ${providers.some(p => p === 'threads' || p === 'facebook') ? `<div class="mt-2"><label class="form-label small" for="soLink">Link card (text posts)</label><input class="form-control form-control-sm" id="soLink" type="url" placeholder="https://" value="${esc(opts.link_attachment || '')}"></div>` : ''}`,
                    `<button type="button" class="btn btn-sm btn-outline-primary" data-so-ai ${ov.providers[providers[0]].plan?.ai_content ? '' : 'disabled aria-describedby="soAiOff"'}><i class="bi bi-stars"></i> Write with AI</button>${ov.providers[providers[0]].plan?.ai_content ? '' : '<span class="visually-hidden" id="soAiOff">AI captions are not part of your plan</span>'}`)}
                ${group('Photos and videos', `<label class="so-drop d-block p-3 text-center small mkt-muted" data-so-drop><input type="file" class="visually-hidden" data-so-file multiple accept="image/jpeg,image/png,video/mp4,video/quicktime">
                        <i class="bi bi-cloud-arrow-up fs-4 d-block" aria-hidden="true"></i><strong class="text-body">Drop files here or <span class="text-primary">choose</span></strong><br>JPEG photos (PNG for Threads) up to 8 MB; MP4 or MOV videos up to 1 GB. ${post ? '' : 'The draft is saved first.'}</label>
                    <div class="progress mt-2 d-none" role="progressbar" aria-label="Upload progress" data-so-progress><div class="progress-bar" style="width:0%"></div></div>
                    <div class="so-media-list mt-2" data-so-media>${(p.media || []).map(mediaTile).join('')}</div>
                    ${fixedFormat === 'reel' || p.media?.some(m => m.kind === 'video') ? `<label class="btn btn-sm btn-outline-secondary mt-2"><input type="file" class="visually-hidden" data-so-cover accept="image/jpeg"><i class="bi bi-image"></i> ${p.media?.some(m => m.role === 'cover') ? 'Replace' : 'Add'} Reel cover (JPEG)</label>` : ''}
                    ${providers.includes('instagram') ? `<div class="row g-2 mt-2"><div class="col-md-8"><label class="form-label small" for="soAlt">Alt text for photos</label><input class="form-control form-control-sm" id="soAlt" maxlength="1000" value="${esc(opts.alt_text || '')}" placeholder="Describe the photo for people who use screen readers"></div>
                        <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="soShareFeed" ${opts.share_to_feed === false ? '' : 'checked'}><label class="form-check-label small" for="soShareFeed">Also show Reels in the feed</label></div></div></div>` : ''}`)}
                ${group('Details', `<label class="form-label small" for="soTitle">Internal title <span class="mkt-muted">(only your team sees this)</span></label><input class="form-control" id="soTitle" name="title" maxlength="150" value="${esc(p.title || '')}" placeholder="e.g. Diwali offer, week 2">`)}
                <div class="text-danger small mt-3 fw-semibold" data-so-form-error role="alert"></div>
                </fieldset></div>
                <div class="mkt-actionbar">
                    ${editable ? `<button type="button" class="btn btn-outline-secondary" data-so-save><i class="bi bi-save"></i> Save draft</button>
                    <div class="mkt-when"><label class="visually-hidden" for="soWhen${composerTab}">Schedule date and time (${esc(ov.timezone)})</label><input type="datetime-local" class="form-control form-control-sm" id="soWhen${composerTab}" data-so-when value="${esc(when)}" aria-describedby="soTz${composerTab}"><span class="small mkt-muted text-nowrap" id="soTz${composerTab}">${esc(ov.timezone)}</span><button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-so-schedule><i class="bi bi-clock"></i> ${post?.status === 'scheduled' ? 'Reschedule' : 'Schedule'}</button></div>
                    <button type="button" class="btn btn-primary ms-auto" data-so-publish><i class="bi bi-send"></i> Publish now</button>` : `<span class="mkt-muted small">This post was already sent and cannot be edited. Duplicate it to reuse the content.</span>`}
                    ${post ? `<button type="button" class="btn btn-outline-secondary ${editable ? '' : 'ms-auto'}" data-so-new><i class="bi bi-plus-lg"></i> New post</button>` : ''}
                </div></form>
                <aside class="mkt-composer-side" aria-label="Preview">
                    <section class="mkt-panel"><div class="mkt-panel-head"><div><h2>Preview</h2><p>How it looks on each platform you picked</p></div></div><div class="mkt-panel-body" data-so-preview></div></section>
                    ${post?.destinations?.length ? `<section class="mkt-panel"><div class="mkt-panel-head"><h3>Destinations</h3></div><ul class="list-group list-group-flush" data-so-dests>${post.destinations.map(destRow).join('')}</ul></section>` : ''}
                </aside></div>`;
            wireComposer(el, fixedFormat);
        };
    }
    const partRow = (text, i) => `<div class="input-group input-group-sm mb-2"><span class="input-group-text">${i + 2}</span><textarea class="form-control" rows="2" maxlength="500" data-part>${esc(text)}</textarea><button type="button" class="btn btn-outline-danger" data-remove-part aria-label="Remove this post"><i class="bi bi-x"></i></button></div>`;
    const mediaTile = m => `<div class="so-media-item" data-media="${esc(m.id)}"><div class="so-thumb">${m.kind === 'image' ? `<img src="${esc(m.url)}" alt="${esc(m.name)}" loading="lazy">` : '<i class="bi bi-camera-video"></i>'}</div>
        <div class="p-1 d-flex justify-content-between align-items-center gap-1"><span class="text-truncate" title="${esc(m.name)}">${m.role === 'cover' ? '<span class="badge text-bg-dark">Cover</span> ' : ''}${esc(m.width && m.height ? `${m.width}×${m.height}` : m.name)}${m.duration_seconds ? ` · ${Math.round(m.duration_seconds)}s` : ''}</span>
        <button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-media="${esc(m.id)}" aria-label="Remove ${esc(m.name)}"><i class="bi bi-trash"></i></button></div></div>`;
    const destRow = d => `<li class="list-group-item small"><div class="d-flex justify-content-between align-items-center gap-2"><span class="mkt-pf-text">${pf(d.provider)} ${esc(accountLabel(d.account))} · ${esc(FORMAT_LABEL[d.format] || d.format)}</span>${badge(d.status)}</div>
        ${d.error ? `<div class="text-danger mt-1">${esc(d.error)}</div>` : ''}${d.next_attempt_at && ['queued', 'processing', 'publishing'].includes(d.status) ? `<div class="text-muted">Next step ${fmt(d.next_attempt_at)}</div>` : ''}
        ${safeLink(d.permalink) ? `<a href="${esc(d.permalink)}" target="_blank" rel="noopener noreferrer">View on ${LABEL[d.provider]} <i class="bi bi-box-arrow-up-right"></i></a>` : ''}</li>`;

    function wireComposer(el, fixedFormat) {
        const caption = el.querySelector('#soCaption');
        const counter = el.querySelector('[data-so-counter]');
        const formError = el.querySelector('[data-so-form-error]');
        const ownCaption = id => el.querySelector(`[data-dcap="${CSS.escape(id)}"]`)?.value.trim() || null;
        const selected = () => [...el.querySelectorAll('[data-dest]:checked')].map(c => ({connection_id: c.dataset.dest, provider: c.dataset.provider,
            format: fixedFormat || el.querySelector(`[data-format="${CSS.escape(c.dataset.dest)}"]`).value, caption: ownCaption(c.dataset.dest)}));
        // Destinations on another platform than this page shows (a post made on the Social Media page) are kept as they are.
        const others = () => (post?.destinations || []).filter(d => !(fixedFormat ? ['instagram'] : PROVIDERS).includes(d.provider) && d.account)
            .map(d => ({connection_id: d.account.id, format: d.format, caption: d.caption || null}));
        const payload = () => {
            const dests = selected();
            const data = {title: el.querySelector('#soTitle').value || null, caption: caption.value, destinations: [...dests.map(({connection_id, format, caption: own}) => ({connection_id, format, caption: own})), ...others()]};
            const parts = [...el.querySelectorAll('[data-part]')].map(t => t.value.trim()).filter(Boolean);
            if (el.querySelector('[data-so-threadparts]')) Object.assign(data, {thread_parts: parts, topic_tag: el.querySelector('#soTopic').value || null, reply_control: el.querySelector('#soReplyCtl').value});
            if (el.querySelector('#soLink')) data.link_attachment = el.querySelector('#soLink').value || null;
            if (el.querySelector('#soAlt')) Object.assign(data, {alt_text: el.querySelector('#soAlt').value || null, share_to_feed: el.querySelector('#soShareFeed').checked});
            return data;
        };
        const update = () => {
            const dests = selected(), shared = dests.filter(d => !d.caption);
            const limit = Math.min(...(shared.length ? shared : [{provider: dests[0]?.provider || PROVIDERS[0]}]).map(d => LIMIT[d.provider]));
            const len = [...caption.value].length, tags = (caption.value.match(/#[\p{L}\p{N}_]+/gu) || []).length;
            counter.innerHTML = `<span class="${len > limit ? 'text-danger fw-semibold' : 'text-muted'}">${len} / ${limit}</span>${tags ? ` · <span class="${tags > 30 ? 'text-danger' : 'text-muted'}">${tags} hashtags</span>` : ''}`;
            preview(el.querySelector('[data-so-preview]'), dests, payload());
        };
        el.addEventListener('input', () => { dirty = true; update(); });
        el.addEventListener('change', update);
        update();
        const save = async () => {
            formError.textContent = '';
            const data = payload();
            try {
                post = post ? await api(`/posts/${post.id}`, {method: 'PUT', body: data}) : await api('/posts', {method: 'POST', body: data});
                dirty = false;
                return post;
            } catch (error) { formError.textContent = error.message; throw error; }
        };
        const rerender = () => { delete el.dataset.ready; show(composerTab, true); };
        el.querySelector('[data-so-save]')?.addEventListener('click', e => busy(e.currentTarget, async () => { await save(); toast('Draft saved.'); rerender(); loaded.delete('drafts'); loadOverview().catch(() => {}); }));
        el.querySelector('[data-so-new]')?.addEventListener('click', () => { if (dirty && !confirm('Discard unsaved changes?')) return; resetComposer(); show(composerTab, true); });
        el.querySelector('[data-so-publish]')?.addEventListener('click', () => {
            const dests = selected();
            if (!dests.length) { formError.textContent = 'Choose at least one account.'; return; }
            open('Publish now', `<p>This post is approved by you and sent now to:</p><ul>${dests.map(d => `<li><i class="bi bi-${d.provider}"></i> ${esc(accountLabel(accounts().find(a => a.id === d.connection_id)))} · ${esc(FORMAT_LABEL[d.format] || d.format)}</li>`).join('')}</ul><p class="small text-muted mb-0">${(() => { const apps = [...new Set(dests.map(d => LABEL[d.provider]))]; return `Dhanode shows "Published" only after ${apps.join(' and ')} ${apps.length > 1 ? 'confirm' : 'confirms'} it.`; })()}</p>`, async () => {
                await save();
                post = await api(`/posts/${post.id}/publish`, {method: 'POST'});
                toast('Sent for publishing. Status updates appear below.', 'info');
                ['drafts', 'scheduled', 'history', 'calendar', 'overview'].forEach(t => loaded.delete(t));
                rerender(); pollPost(post.id); loadOverview().catch(() => {});
            }, 'Publish');
        });
        el.querySelector('[data-so-schedule]')?.addEventListener('click', e => {
            const when = el.querySelector('[data-so-when]').value;
            if (!when) { formError.textContent = `Choose a date and time (${ov.timezone}).`; return; }
            busy(e.currentTarget, async () => {
                await save();
                post = await api(`/posts/${post.id}/schedule`, {method: 'POST', body: {scheduled_at: when, timezone: ov.timezone}});
                toast(`Scheduled for ${fmt(post.scheduled_at)}.`);
                ['drafts', 'scheduled', 'calendar', 'overview'].forEach(t => loaded.delete(t));
                rerender(); loadOverview().catch(() => {});
            });
        });
        el.querySelector('[data-add-part]')?.addEventListener('click', () => {
            const box = el.querySelector('[data-parts]');
            if (box.children.length >= 9) { toast('A thread can have up to 10 posts.', 'warning'); return; }
            box.insertAdjacentHTML('beforeend', partRow('', box.children.length)); dirty = true; update();
        });
        el.addEventListener('click', e => {
            const rm = e.target.closest('[data-remove-part]'); if (rm) { rm.parentElement.remove(); dirty = true; update(); }
            const own = e.target.closest('[data-dcap-toggle]');
            if (own) {
                const area = el.querySelector(`[data-dcap="${CSS.escape(own.dataset.dcapToggle)}"]`);
                const opening = area.classList.contains('d-none');
                area.classList.toggle('d-none', !opening); own.setAttribute('aria-expanded', String(opening));
                if (opening) area.focus(); else { area.value = ''; dirty = true; update(); }
            }
            const rmMedia = e.target.closest('[data-remove-media]');
            // Unsaved text is saved first: the form is drawn again from the saved post afterwards.
            if (rmMedia && post) busy(rmMedia, async () => { if (dirty) await save(); await api(`/posts/${post.id}/media/${rmMedia.dataset.removeMedia}`, {method: 'DELETE'}); post = await api(`/posts/${post.id}`); rerender(); });
            if (e.target.closest('[data-so-ai]')) aiDialog(caption, selected()[0]?.provider || PROVIDERS[0], fixedFormat || selected()[0]?.format, update);
        });
        const drop = el.querySelector('[data-so-drop]');
        ['dragenter', 'dragover'].forEach(n => drop?.addEventListener(n, e => { e.preventDefault(); drop.classList.add('so-over'); }));
        ['dragleave', 'drop'].forEach(n => drop?.addEventListener(n, () => drop.classList.remove('so-over')));
        drop?.addEventListener('drop', e => { e.preventDefault(); upload([...e.dataTransfer.files], 'item'); });
        el.querySelector('[data-so-file]')?.addEventListener('change', e => upload([...e.target.files], 'item'));
        el.querySelector('[data-so-cover]')?.addEventListener('change', e => upload([...e.target.files].slice(0, 1), 'cover'));
        async function upload(files, role) {
            if (!files.length) return;
            try {
                // New post: the draft is saved first. Changed post: the changes are saved first, so the redraw after the upload keeps them.
                if (!post || dirty) await save();
                const postId = post.id;
                const bar = el.querySelector('[data-so-progress]');
                for (const [i, file] of files.entries()) {
                    bar.classList.remove('d-none');
                    await uploadOne(postId, file, role, pct => { bar.firstElementChild.style.width = `${Math.round((i + pct) * 100 / files.length)}%`; });
                }
                if (post?.id !== postId) return;
                post = await api(`/posts/${postId}`);
                toast(files.length > 1 ? `${files.length} files added.` : 'File added.');
                rerender();
            } catch (error) { fail(error); }
        }
    }
    async function uploadOne(postId, file, role, progress) {
        const path = `/posts/${postId}/media`;
        const video = role === 'item' && (/^video\/(mp4|quicktime)$/.test(file.type) || /\.(mp4|mov)$/i.test(file.name));
        if (video && file.size > MAX_VIDEO_BYTES) throw new Error('Videos can be at most 1 GB.');

        let chunkSize = VIDEO_CHUNK_BYTES;
        if (!video || file.size <= VIDEO_CHUNK_BYTES) {
            const body = new FormData();
            body.append('file', file);
            body.append('role', role);
            try {
                return await sendUpload(path, body, file.name, progress);
            } catch (error) {
                if (error.status !== 413) throw error;
                if (!video) throw new Error(`${file.name} exceeds the server upload limit. Choose a smaller file.`);
                chunkSize = Math.max(MIN_VIDEO_CHUNK_BYTES, Math.floor(file.size / 2));
            }
        }
        return uploadVideo(path, file, progress, chunkSize);
    }
    async function uploadVideo(path, file, progress, chunkSize) {
        const id = Array.from(crypto.getRandomValues(new Uint8Array(13)), b => b.toString(16).padStart(2, '0')).join('');
        let offset = 0, retries = 0;
        while (offset < file.size) {
            const end = Math.min(file.size, offset + chunkSize);
            const body = new FormData();
            body.append('chunk', file.slice(offset, end), 'video-part');
            body.append('offset', offset);
            body.append('size', file.size);
            body.append('name', file.name);
            try {
                const result = await sendUpload(`${path}/uploads/${id}`, body, file.name,
                    pct => progress((offset + (end - offset) * pct) / file.size));
                if (result?.id) return result;
                const received = Number(result?.received);
                if (received !== end || received >= file.size) throw new Error('The server did not finish the video upload. Select the file again.');
                offset = received;
                retries = 0;
            } catch (error) {
                if (error.status === 413) {
                    if (end - offset <= MIN_VIDEO_CHUNK_BYTES) throw new Error('The server rejected even the smallest video part. Check the server upload limit.');
                    chunkSize = Math.max(MIN_VIDEO_CHUNK_BYTES, Math.floor((end - offset) / 2));
                    continue;
                }
                if ((error.status === 429 || error.status === 0 || error.status >= 500) && retries < 2) {
                    retries++;
                    await new Promise(resolve => setTimeout(resolve, error.status === 429 ? (error.retryAfter || 60) * 1000 : retries * 1000));
                    continue;
                }
                throw error;
            }
        }
    }
    function sendUpload(path, body, filename, progress) {
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', base + path);
            Object.entries(headers).forEach(([k, v]) => xhr.setRequestHeader(k, v));
            xhr.withCredentials = true;
            xhr.upload.onprogress = e => e.lengthComputable && progress(e.loaded / e.total);
            xhr.onload = () => {
                const result = (() => { try { return JSON.parse(xhr.responseText); } catch { return {}; } })();
                if (xhr.status >= 200 && xhr.status < 300) resolve(result.data);
                else reject(Object.assign(new Error(Object.values(result.error?.fields || result.errors || {}).flat().join(' ') || result.message || `${filename} could not be uploaded (${xhr.status}).`),
                    {status: xhr.status, retryAfter: Number(xhr.getResponseHeader('Retry-After'))}));
            };
            xhr.onerror = () => reject(Object.assign(new Error(`No connection. ${filename} was not uploaded.`), {status: 0}));
            xhr.send(body);
        });
    }
    function preview(box, dests, data) {
        const providers = [...new Set(dests.map(d => d.provider))];
        const media = (post?.media || []).filter(m => m.role === 'item');
        if (!providers.length) { box.innerHTML = empty('eye', 'Nothing to preview yet', 'Pick at least one account under "Where to publish" to see how the post will look.'); return; }
        box.innerHTML = providers.map(p => {
            const d = dests.find(x => x.provider === p);
            return `<p class="small fw-bold mb-2 d-flex align-items-center gap-2">${pf(p)} ${LABEL[p]} · ${esc(FORMAT_LABEL[d.format] || d.format)}${dests.filter(x => x.provider === p).length > 1 ? ` <span class="mkt-muted fw-semibold">(+${dests.filter(x => x.provider === p).length - 1} more account${dests.filter(x => x.provider === p).length > 2 ? 's' : ''})</span>` : ''}</p>${previewCard(p, d)}`;
        }).join('');
        function previewCard(p, d) {
            const a = accounts(p).find(x => x.id === d.connection_id) || {}, text = d.caption || data.caption;
            const mediaHtml = media.length ? `<div class="so-preview-media ${d.format === 'story' || d.format === 'reel' ? 'so-story' : ''}" style="${d.format === 'story' || d.format === 'reel' ? '' : 'aspect-ratio:4/5'}">${media[0].kind === 'image' ? `<img src="${esc(media[0].url)}" alt="">` : '<i class="bi bi-play-circle text-white fs-1"></i>'}${media.length > 1 ? `<span class="so-count">1/${media.length}</span>` : ''}</div>` : '';
            if (p === 'threads' || p === 'facebook') {
                const parts = [text, ...(p === 'threads' ? data.thread_parts || [] : [])];
                return `<div class="so-preview mb-3"><div class="so-preview-head">${avatar(a.picture_url, accountLabel(a), 36)}<strong>${esc(accountLabel(a))}</strong><span class="text-muted small ms-auto">${LABEL[p]}</span></div>
                    <div class="so-preview-text">${esc(parts[0] || 'Your text appears here.')}${data.link_attachment && !media.length ? `<div class="border rounded p-2 mt-2 small text-muted text-truncate"><i class="bi bi-link-45deg"></i> ${esc(data.link_attachment)}</div>` : ''}</div>${media.length ? `<div class="px-3 pb-2">${mediaHtml}</div>` : ''}
                    ${parts.slice(1).map(t => `<div class="so-thread-line"><div class="so-preview-text">${esc(t)}</div></div>`).join('')}</div>`;
            }
            return `<div class="so-preview mb-3"><div class="so-preview-head"><span class="so-ig-ring">${avatar(a.picture_url, accountLabel(a), 32)}</span><strong>${esc(a.username || 'your.account')}</strong><span class="text-muted small ms-auto">${esc(FORMAT_LABEL[d.format] || d.format)}</span></div>
                ${mediaHtml || `<div class="so-preview-media text-white-50 small" style="aspect-ratio:${d.format === 'story' || d.format === 'reel' ? '9/16;max-height:320px' : '1/1'}">Add ${d.format === 'reel' ? 'a video' : d.format === 'story' ? 'a photo or video' : 'a photo'}</div>`}
                ${d.format === 'story' ? '' : `<div class="so-preview-text"><i class="bi bi-heart"></i> <i class="bi bi-chat ms-2"></i> <i class="bi bi-send ms-2"></i><br><strong>${esc(a.username || '')}</strong> ${esc(text || 'Your caption appears here.')}</div>`}</div>`;
        }
    }
    function aiDialog(target, provider, format, after) {
        open('Write with AI', `<div class="row g-2">
            <div class="col-12"><label class="form-label" for="soAiTopic">What is the post about?</label><textarea class="form-control" id="soAiTopic" rows="3" maxlength="1000" placeholder="e.g. Diwali offer on silk sarees, 20% off till Sunday"></textarea>
                <div class="form-text">Use only true details. AI does not invent offers, prices or customer stories.</div></div>
            <div class="col-md-4"><label class="form-label" for="soAiMode">Task</label><select class="form-select" id="soAiMode"><option value="caption">New caption</option><option value="variations">3 variations</option>${target.value ? '<option value="rewrite">Rewrite my text</option>' : ''}<option value="hashtags">Hashtags only</option></select></div>
            <div class="col-md-4"><label class="form-label" for="soAiTone">Tone</label><select class="form-select" id="soAiTone">${['friendly', 'professional', 'educational', 'promotional', 'storytelling', 'festive', 'witty'].map(t => `<option>${t}</option>`).join('')}</select></div>
            <div class="col-md-4"><label class="form-label" for="soAiLang">Language</label><select class="form-select" id="soAiLang"><option>English</option><option>Hindi</option><option>Hinglish</option></select></div>
            <div class="col-12" id="soAiOut"></div></div>`, async () => {
            const mode = $('soAiMode').value;
            const result = await api('/ai/captions', {method: 'POST', body: {mode, platform: provider, format, topic: $('soAiTopic').value || null, text: target.value || null, tone: $('soAiTone').value, language: $('soAiLang').value, count: mode === 'variations' ? 3 : undefined}});
            $('soAiOut').innerHTML = `<p class="small text-muted mt-2">${result.credits_charged ? `${result.credits_charged} credit(s) used. ` : ''}Choose one to put it in the editor. You can still change it.</p>` + result.items.map((item, i) => `<div class="border rounded p-2 mb-2"><div style="white-space:pre-wrap">${esc(item.caption)}</div><div class="small text-primary">${item.hashtags.map(h => `#${esc(h)}`).join(' ')}</div><button type="button" class="btn btn-sm btn-outline-primary mt-1" data-ai-use="${i}">Use this</button></div>`).join('');
            $('soAiOut').querySelectorAll('[data-ai-use]').forEach(b => b.addEventListener('click', () => {
                const item = result.items[Number(b.dataset.aiUse)];
                const tags = item.hashtags.map(h => `#${h}`).join(' ');
                target.value = mode === 'hashtags' ? `${target.value.trim()}\n\n${tags}`.trim() : `${item.caption}${tags ? `\n\n${tags}` : ''}`;
                dirty = true; after(); modal.hide();
            }));
            throw Object.assign(new Error(''), {keepOpen: true});
        }, 'Generate');
        // The dialog stays open to show the results: an empty error keeps it open without a message.
    }
    async function pollPost(id, tries = 0) {
        if (tries > 40) return;
        await new Promise(r => setTimeout(r, tries < 5 ? 4000 : 15000));
        try {
            const fresh = await api(`/posts/${id}`);
            // Only the status and the destination list change while a post is being sent: the rest of the page stays as it is.
            if (post?.id === id) {
                post = fresh;
                const el = panel(composerTab);
                el?.querySelector('[data-so-status]')?.replaceChildren(document.createRange().createContextualFragment(badge(fresh.status)));
                const list = el?.querySelector('[data-so-dests]');
                if (list) list.innerHTML = fresh.destinations.map(destRow).join('');
            }
            if (['queued', 'processing', 'publishing'].includes(fresh.status)) pollPost(id, tries + 1);
            else { toast(fresh.status === 'published' ? 'Published.' : fresh.status === 'partially_published' ? 'Published on some accounts; see the failed ones.' : `Status: ${STATUS_LABEL[fresh.status] || fresh.status}`, fresh.status === 'published' ? 'success' : 'warning'); await loadOverview(); }
        } catch { /* the next refresh shows the status */ }
    }
    RENDER.compose = composer(null);
    RENDER.reels = async el => { await composer('reel')(el); await appendFormatList(el, 'reel'); };
    RENDER.stories = async el => { await composer('story')(el); await appendFormatList(el, 'story'); };
    async function appendFormatList(el, format) {
        if (!can('create') || !accounts('instagram').length) return;
        const data = await api('/posts?provider=instagram&per_page=50');
        const items = data.items.filter(p => p.destinations.some(d => d.format === format));
        el.insertAdjacentHTML('beforeend', `<h2 class="h6 mt-4">Your ${format === 'reel' ? 'Reels' : 'Stories'} in Dhanode</h2>${items.length ? `<div class="vstack gap-2">${items.map(postCard).join('')}</div>` : '<p class="text-muted small">None yet.</p>'}`);
    }

    // ---- lists ---------------------------------------------------------------------------------
    const LISTS = {drafts: 'draft', scheduled: 'scheduled,queued,processing', history: 'published,partially_published,failed,cancelled,processing',
        mine: 'draft,scheduled,queued,processing,published,partially_published,failed,cancelled'};
    const pages = {drafts: 1, scheduled: 1, history: 1, mine: 1};
    const filters = {history: '', mine: ''};
    const query = {drafts: '', scheduled: '', history: '', mine: ''};
    const postCard = p => {
        const thumb = p.media?.find(m => m.kind === 'image' && m.role === 'item');
        const needsCheck = p.destinations.filter(d => d.status === 'verification_required');
        return `<article class="mkt-panel"><div class="mkt-panel-body d-flex gap-3">
            <div class="so-post-thumb">${thumb ? `<img src="${esc(thumb.url)}" alt="" loading="lazy">` : `<div><i class="bi bi-${p.media?.length ? 'camera-video' : 'fonts'}" aria-hidden="true"></i></div>`}</div>
            <div class="flex-grow-1 min-w-0"><div class="d-flex justify-content-between align-items-start gap-2"><h3 class="h6 fw-bold mb-0 text-truncate">${esc(p.title || (p.caption || '').split('\n')[0] || 'Untitled')}</h3>${badge(p.status)}</div>
                <div class="small mkt-muted text-truncate">${esc(p.caption || '')}</div>
                <div class="d-flex flex-wrap gap-2 mt-2 small">${p.destinations.map(d => `<span class="d-inline-flex align-items-center gap-1 text-nowrap">${pf(d.provider)} ${esc(accountLabel(d.account))} <span class="mkt-muted">${esc(FORMAT_LABEL[d.format] || d.format || '')}</span> ${p.destinations.length > 1 || d.status !== p.status ? badge(d.status) : ''}${safeLink(d.permalink) ? ` <a href="${esc(d.permalink)}" target="_blank" rel="noopener noreferrer" aria-label="View on ${LABEL[d.provider]}"><i class="bi bi-box-arrow-up-right"></i></a>` : ''}</span>`).join('')}</div>
                ${p.destinations.filter(d => d.error).map(d => `<div class="small text-danger mt-1"><strong>${LABEL[d.provider]}:</strong> ${esc(d.error)}</div>`).join('')}
                <div class="small mkt-muted mt-1"><i class="bi bi-${p.scheduled_at && ['scheduled', 'queued'].includes(p.status) ? 'clock' : p.published_at ? 'check2-circle' : 'pencil'}" aria-hidden="true"></i> ${p.scheduled_at && ['scheduled', 'queued'].includes(p.status) ? `Goes out ${fmt(p.scheduled_at)}` : p.published_at ? `Published ${fmt(p.published_at)}` : `Updated ${fmt(p.updated_at)}`}</div>
            </div></div>
            <div class="mkt-panel-foot">
                ${['draft', 'scheduled'].includes(p.status) && can('update') ? `<button class="btn btn-sm btn-outline-primary" data-post-edit="${esc(p.id)}"><i class="bi bi-pencil"></i> Edit</button>` : ''}
                ${p.status === 'scheduled' && can('update') ? `<button class="btn btn-sm btn-outline-secondary" data-post-act="unschedule" data-id="${esc(p.id)}">Back to draft</button>` : ''}
                ${p.destinations.some(d => d.can_cancel) && can('delete') && p.status !== 'draft' ? `<button class="btn btn-sm btn-outline-warning" data-post-act="cancel" data-id="${esc(p.id)}">Cancel</button>` : ''}
                ${p.destinations.some(d => d.can_retry) && can('create') ? `<button class="btn btn-sm btn-outline-primary" data-post-act="retry" data-id="${esc(p.id)}"><i class="bi bi-arrow-repeat"></i> Retry failed</button>` : ''}
                ${needsCheck.map(d => `<button class="btn btn-sm btn-warning" data-post-resolve="${esc(d.id)}" data-provider="${d.provider}">Check ${LABEL[d.provider]} result</button>`).join('')}
                ${can('create') ? `<button class="btn btn-sm btn-outline-secondary" data-post-act="duplicate" data-id="${esc(p.id)}"><i class="bi bi-copy"></i> Duplicate</button>` : ''}
                <button class="btn btn-sm btn-outline-secondary" data-post-details="${esc(p.id)}">Details</button>
                ${['draft', 'cancelled', 'failed'].includes(p.status) && can('delete') ? `<button class="btn btn-sm btn-outline-danger ms-auto" data-post-act="delete" data-id="${esc(p.id)}"><i class="bi bi-trash"></i> Delete</button>` : ''}
            </div></article>`;
    };
    /** Page links: first, last and two either side of the current page, so 40 pages do not print 40 buttons. */
    const pager = (page, pages) => {
        if (pages <= 1) return '';
        const want = [...new Set([1, pages, page - 2, page - 1, page, page + 1, page + 2])].filter(n => n >= 1 && n <= pages).sort((a, b) => a - b);
        const items = [];
        want.forEach((n, i) => { if (i && n - want[i - 1] > 1) items.push('<li class="page-item disabled"><span class="page-link">…</span></li>'); items.push(`<li class="page-item ${n === page ? 'active' : ''}"><button class="page-link" data-page="${n}" ${n === page ? 'aria-current="page"' : ''} aria-label="Page ${n}">${n}</button></li>`); });
        return `<nav class="mt-3 d-flex align-items-center gap-3" aria-label="Pages"><ul class="pagination pagination-sm mb-0">
            <li class="page-item ${page <= 1 ? 'disabled' : ''}"><button class="page-link" data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''} aria-label="Previous page"><i class="bi bi-chevron-left"></i></button></li>${items.join('')}
            <li class="page-item ${page >= pages ? 'disabled' : ''}"><button class="page-link" data-page="${page + 1}" ${page >= pages ? 'disabled' : ''} aria-label="Next page"><i class="bi bi-chevron-right"></i></button></li></ul><span class="small mkt-muted">Page ${page} of ${pages}</span></nav>`;
    };
    // key: drafts | scheduled | history, or "mine" (every post of this page, shown inside the Posts tab).
    const listRenderer = key => async el => {
        const tab = key === 'mine' ? 'posts' : key, filtered = key === 'history' || key === 'mine';
        const status = filtered && filters[key] ? filters[key] : LISTS[key];
        const data = await api(`/posts?status=${status}&per_page=15&page=${pages[key]}${PROVIDER === 'all' ? '' : `&provider=${PROVIDER}`}${query[key] ? `&q=${encodeURIComponent(query[key])}` : ''}`);
        if (key === 'drafts' && !query[key]) setCount('drafts', data.total, 'secondary', 'drafts');
        if (key === 'scheduled' && !query[key]) setCount('scheduled', data.total, 'secondary', 'scheduled');
        const bulk = key === 'drafts' && can('create') && data.items.length > 1;
        const options = [['', 'All'], ...(key === 'mine' ? [['draft', 'Drafts'], ['scheduled,queued', 'Scheduled']] : []), ['published', 'Published'], ['partially_published', 'Partially published'], ['failed', 'Failed'], ['processing', 'Processing'], ['cancelled', 'Cancelled']];
        const searching = query[key] || (filtered && filters[key]);
        el.innerHTML = `<div class="mkt-toolbar"><input type="search" class="form-control" placeholder="Search captions, then press Enter" aria-label="Search captions" data-list-q value="${esc(query[key])}">
            ${filtered ? `<select class="form-select w-auto" data-list-status aria-label="Status">${options.map(([v, l]) => `<option value="${v}" ${filters[key] === v ? 'selected' : ''}>${l}</option>`).join('')}</select>` : ''}
            <span class="mkt-grow small mkt-muted" aria-live="polite">${esc(data.total)} post${data.total === 1 ? '' : 's'}</span>
            ${bulk ? `<button class="btn btn-outline-primary" data-bulk><i class="bi bi-calendar-plus"></i> Schedule selected</button>` : ''}
            ${key !== 'mine' && can('create') && panel('compose') ? '<button class="btn btn-primary" data-so-goto="compose" data-so-create><i class="bi bi-plus-lg"></i> New post</button>' : ''}</div>
            ${bulk ? '<p class="small mkt-muted mb-2"><i class="bi bi-info-circle"></i> Tick drafts, then "Schedule selected" to spread them out over days or hours.</p>' : ''}
            ${data.items.length ? `<div class="vstack gap-2">${data.items.map(p => bulk ? `<div class="d-flex gap-2 align-items-start"><input class="form-check-input mt-4" type="checkbox" data-pick="${esc(p.id)}" aria-label="Select ${esc(p.title || 'post')}"><div class="flex-grow-1 min-w-0">${postCard(p)}</div></div>` : postCard(p)).join('')}</div>`
                : searching ? empty('funnel', 'Nothing matches', 'Change the search or the status filter to see more posts.')
                : empty(key === 'drafts' ? 'file-earmark-text' : key === 'scheduled' ? 'clock' : 'clock-history', key === 'drafts' ? 'No drafts' : key === 'scheduled' ? 'Nothing scheduled' : key === 'mine' ? 'No posts yet' : 'Nothing published yet',
                    key === 'drafts' ? 'Save a post as a draft to finish it later.' : key === 'scheduled' ? 'Scheduled posts wait here until they go out.' : 'Posts you publish appear here with their results.',
                    can('create') && panel('compose') ? '<button class="btn btn-primary" data-so-goto="compose" data-so-create>Create a post</button>' : '')}
            ${pager(data.page, data.pages)}`;
        el.querySelector('[data-list-q]').addEventListener('change', e => { query[key] = e.target.value.trim(); pages[key] = 1; show(tab, true); });
        el.querySelector('[data-list-status]')?.addEventListener('change', e => { filters[key] = e.target.value; pages[key] = 1; show(tab, true); });
        el.querySelectorAll('[data-page]').forEach(b => b.addEventListener('click', () => { pages[key] = Number(b.dataset.page); show(tab, true); }));
        el.querySelector('[data-bulk]')?.addEventListener('click', () => {
            const ids = [...el.querySelectorAll('[data-pick]:checked')].map(c => c.dataset.pick);
            if (!ids.length) { toast('Tick the drafts to schedule first.', 'warning'); return; }
            open(`Schedule ${ids.length} drafts`, `<p class="small text-muted">Each draft is approved for the accounts it already has. Times are in ${esc(ov.timezone)}.</p>
                <label class="form-label" for="soBulkStart">First post</label><input type="datetime-local" class="form-control mb-2" id="soBulkStart">
                <label class="form-label" for="soBulkGap">Then one post every</label><select class="form-select" id="soBulkGap"><option value="1440">day</option><option value="720">12 hours</option><option value="10080">week</option><option value="60">hour</option></select>
                <div class="small mt-2" id="soBulkOut"></div>`, async () => {
                const start = $('soBulkStart').value;
                if (!start) throw new Error('Choose when the first post goes out.');
                const gap = Number($('soBulkGap').value), first = new Date(start);
                const local = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}T${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
                const items = ids.map((id, i) => ({post_id: id, scheduled_at: local(new Date(first.getTime() + i * gap * 60000))}));
                const result = await api('/posts/bulk-schedule', {method: 'POST', body: {items, timezone: ov.timezone}});
                const failed = result.filter(r => !r.ok);
                ['drafts', 'scheduled', 'calendar', 'overview'].forEach(t => loaded.delete(t));
                await loadOverview(); show('drafts', true);
                if (failed.length) { $('soBulkOut').innerHTML = `<div class="text-danger">${failed.length} not scheduled:<br>${failed.map(r => esc(r.error)).join('<br>')}</div>`; throw new Error(`${result.length - failed.length} scheduled.`); }
                toast(`${result.length} posts scheduled.`);
            }, 'Schedule');
        });
    };
    for (const key of ['drafts', 'scheduled', 'history']) RENDER[key] = listRenderer(key);
    root.addEventListener('click', e => {
        const editBtn = e.target.closest('[data-post-edit]');
        if (editBtn) busy(editBtn, () => edit(editBtn.dataset.postEdit));
        const act = e.target.closest('[data-post-act]');
        if (act) {
            const id = act.dataset.id, what = act.dataset.postAct;
            const run = async () => {
                if (what === 'delete') await api(`/posts/${id}`, {method: 'DELETE'});
                else { const r = await api(`/posts/${id}/${what}`, {method: 'POST'}); if (what === 'duplicate') { toast('Copied as a new draft.'); await edit(r.id); } if (what === 'retry') pollPost(r.id); }
                if (what !== 'duplicate') toast({delete: 'Post deleted.', cancel: 'Cancelled. Nothing more is sent.', unschedule: 'Moved back to drafts.', retry: 'Retrying the failed accounts only.'}[what]);
                ['drafts', 'scheduled', 'history', 'calendar', 'overview'].forEach(t => loaded.delete(t));
                await loadOverview(); show(activeTab(), true);
            };
            if (['delete', 'cancel'].includes(what)) confirmThen(what === 'delete' ? 'Delete post' : 'Cancel post', what === 'delete' ? 'Delete this post and its uploaded files from Dhanode? Posts already on Instagram or Threads stay there.' : 'Stop the accounts that have not been sent yet? Already published accounts stay published.', what === 'delete' ? 'Delete' : 'Cancel post', run, true);
            else busy(act, run);
        }
        const resolve = e.target.closest('[data-post-resolve]');
        if (resolve) open(`Check the ${LABEL[resolve.dataset.provider]} result`, `<p>${LABEL[resolve.dataset.provider]} did not answer clearly whether this post was published, so Dhanode did not send it again. Open the account and look for the post.</p>
            <label class="form-label" for="soPermalink">If it is there, paste its link</label><input class="form-control" id="soPermalink" type="url" placeholder="https://www.instagram.com/p/…">
            <div class="form-check mt-3"><input class="form-check-input" type="checkbox" id="soNotThere"><label class="form-check-label" for="soNotThere">It is not there: mark it as failed so I can retry</label></div>`, async () => {
            const notThere = $('soNotThere').checked;
            await api(`/destinations/${resolve.dataset.postResolve}/resolve`, {method: 'POST', body: {published: !notThere, permalink: notThere ? null : $('soPermalink').value}});
            toast('Saved.'); await loadOverview(); show(activeTab(), true);
        });
        const details = e.target.closest('[data-post-details]');
        if (details) postDetails(details);
    });
    function postDetails(details) {
        busy(details, async () => {
            const p = await api(`/posts/${details.dataset.postDetails}`);
            const editable = ['draft', 'scheduled'].includes(p.status) && can('update');
            open('Post details', `<div class="d-flex flex-wrap align-items-center gap-2 mb-2">${badge(p.status)}<span class="small mkt-muted">${p.scheduled_at && ['scheduled', 'queued'].includes(p.status) ? `Goes out ${fmt(p.scheduled_at)}` : p.published_at ? `Published ${fmt(p.published_at)}` : `Updated ${fmt(p.updated_at)}`}</span>
                ${editable ? `<button type="button" class="btn btn-sm btn-outline-primary ms-auto" data-post-edit="${esc(p.id)}"><i class="bi bi-pencil"></i> ${p.status === 'scheduled' ? 'Edit or reschedule' : 'Edit'}</button>` : ''}</div>
                <p style="white-space:pre-wrap">${esc(p.caption || '')}</p>${p.destinations.map(d => `<h3 class="h6 mt-3 d-flex flex-wrap align-items-center gap-2">${pf(d.provider)} ${esc(accountLabel(d.account))} · ${esc(FORMAT_LABEL[d.format] || d.format)} ${badge(d.status)}</h3>
                ${d.provider_post_id ? `<div class="small">Post ID ${esc(d.provider_post_id)}</div>` : ''}${d.error ? `<div class="small text-danger">${esc(d.error)}</div>` : ''}
                <table class="table table-sm small mt-2"><thead><tr><th>When</th><th>Step</th><th>Result</th><th>Message</th></tr></thead><tbody>${(d.attempts_log || []).map(a => `<tr><td class="text-nowrap">${fmt(a.at)}</td><td>${esc(a.stage)}</td><td>${esc(a.outcome)}${a.http_status ? ` (${esc(a.http_status)})` : ''}</td><td>${esc(a.message || '')}</td></tr>`).join('') || '<tr><td colspan="4" class="text-muted">No attempts recorded yet.</td></tr>'}</tbody></table>`).join('')}`, null);
        });
    }

    // ---- calendar ------------------------------------------------------------------------------
    // Days are "YYYY-MM-DD" keys in the business time zone (the zone posts are scheduled in), not the browser's.
    const dayUTC = k => { const [y, m, d] = k.split('-').map(Number); return new Date(Date.UTC(y, m - 1, d, 12)); };
    const addDays = (k, n) => { const d = dayUTC(k); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };
    const weekday = k => (dayUTC(k).getUTCDay() + 6) % 7; // Monday = 0
    const monthStart = k => `${k.slice(0, 8)}01`;
    const addMonths = (k, n) => { const d = dayUTC(monthStart(k)); d.setUTCMonth(d.getUTCMonth() + n); return d.toISOString().slice(0, 10); };
    const dayLabel = (k, opts) => dayUTC(k).toLocaleDateString('en-IN', {timeZone: 'UTC', ...opts});
    const CAL_STATE = {published: 'check2-circle', partially_published: 'exclamation-circle', failed: 'x-circle', verification_required: 'question-circle',
        scheduled: 'clock', queued: 'hourglass-split', processing: 'hourglass-split', publishing: 'send'};
    let calCursor = null, calView = 'month', calPf = '', calItems = [], calDrag = null;
    RENDER.calendar = async el => {
        const today = tzDay(new Date());
        calCursor ||= today;
        const days = calView === 'week' ? 7 : 42;
        const from = calView === 'week' ? addDays(calCursor, -weekday(calCursor)) : addDays(monthStart(calCursor), -weekday(monthStart(calCursor)));
        const to = addDays(from, days - 1);
        const pfFilter = PROVIDER === 'all' ? calPf : PROVIDER;
        // One extra day either side: the server reads dates in its own zone, the grid uses the business zone.
        const items = await api(`/calendar?from=${addDays(from, -1)}&to=${addDays(to, 1)}${pfFilter ? `&provider=${pfFilter}` : ''}`);
        const when = p => p.scheduled_at || p.published_at;
        const byDay = {};
        items.forEach(p => { const k = tzDay(when(p)); if (k >= from && k <= to) (byDay[k] ||= []).push(p); });
        calItems = items;
        const mayCreate = can('create') && !!panel('compose'), mayMove = can('create');
        const provOf = p => { const s = [...new Set(p.destinations.map(d => d.provider))]; return s.length > 1 ? 'mixed' : s[0]; };
        const titleOf = p => p.title || (p.caption || '').split('\n')[0] || 'Post';
        const chip = p => {
            const t = tzTime(when(p)), names = [...new Set(p.destinations.map(d => LABEL[d.provider] || d.provider))].join(' and ');
            const drag = mayMove && p.status === 'scheduled';
            return `<div class="mkt-cal-chip ${['failed', 'partially_published'].includes(p.status) ? 'is-failed' : ''}" role="button" tabindex="0" data-pf="${provOf(p)}" data-post-details="${esc(p.id)}"
                ${drag ? `draggable="true" data-drag-post="${esc(p.id)}"` : ''} aria-label="${esc(`${t}, ${titleOf(p)}, ${STATUS_LABEL[p.status] || p.status}, ${names}${drag ? '. Drag to another day to reschedule' : ''}`)}" title="${esc(`${titleOf(p)} · ${STATUS_LABEL[p.status] || p.status}`)}">
                <span class="mkt-cal-time">${esc(t)}</span><span class="mkt-cal-text">${esc(titleOf(p))}</span><i class="bi bi-${CAL_STATE[p.status] || 'circle'} mkt-cal-state" aria-hidden="true"></i></div>`;
        };
        const cell = k => {
            const list = byDay[k] || [], cap = calView === 'week' ? 12 : 3, out = calView !== 'week' && k.slice(0, 7) !== calCursor.slice(0, 7);
            return `<div class="mkt-cal-day ${out ? 'is-out' : ''} ${k === today ? 'is-today' : ''} ${list.length || k === today ? '' : 'is-empty'}" data-cal-day="${k}" role="group" aria-label="${esc(dayLabel(k, {weekday: 'long', day: 'numeric', month: 'long'}))}${k === today ? ', today' : ''}${list.length ? `, ${list.length} post${list.length > 1 ? 's' : ''}` : ''}">
                <div class="mkt-cal-date"><span class="mkt-cal-num" aria-hidden="true">${calView === 'week' || (window.innerWidth < 768) ? esc(dayLabel(k, {weekday: 'short', day: 'numeric'})) : Number(k.slice(8))}</span>
                ${mayCreate && k >= today ? `<button type="button" class="mkt-cal-add" data-cal-add="${k}" aria-label="New post on ${esc(dayLabel(k, {day: 'numeric', month: 'long'}))}" title="New post on this day"><i class="bi bi-plus-lg"></i></button>` : ''}</div>
                ${list.slice(0, cap).map(chip).join('')}${list.length > cap ? `<button type="button" class="mkt-cal-more" data-cal-more="${k}">+${list.length - cap} more</button>` : ''}</div>`;
        };
        const heading = calView === 'week' ? `${dayLabel(from, {day: 'numeric', month: 'short'})} – ${dayLabel(to, {day: 'numeric', month: 'short', year: 'numeric'})}` : dayLabel(monthStart(calCursor), {month: 'long', year: 'numeric'});
        const unit = calView === 'week' ? 'week' : 'month';
        let html = `<div class="mkt-toolbar"><div class="btn-group" role="group" aria-label="Change ${unit}"><button class="btn btn-outline-secondary btn-sm" data-cal="-1" aria-label="Previous ${unit}"><i class="bi bi-chevron-left"></i></button><button class="btn btn-outline-secondary btn-sm" data-cal="0">Today</button><button class="btn btn-outline-secondary btn-sm" data-cal="1" aria-label="Next ${unit}"><i class="bi bi-chevron-right"></i></button></div>
            <h2 class="mkt-grow" aria-live="polite">${esc(heading)}</h2>
            ${PROVIDER === 'all' ? `<div class="mkt-seg" role="group" aria-label="Platform">${[['', 'All platforms'], ...PROVIDERS.map(p => [p, LABEL[p]])].map(([v, l]) => `<button type="button" data-cal-pf="${v}" aria-pressed="${calPf === v}">${v ? pf(v) : ''}${l}</button>`).join('')}</div>` : ''}
            <div class="mkt-seg" role="group" aria-label="Calendar view">${[['month', 'Month'], ['week', 'Week'], ['list', 'List']].map(([v, l]) => `<button type="button" data-cal-view="${v}" aria-pressed="${calView === v}">${l}</button>`).join('')}</div>
            ${mayCreate ? '<button class="btn btn-sm btn-primary" data-so-goto="compose" data-so-create><i class="bi bi-plus-lg"></i> New post</button>' : ''}</div>`;
        if (calView === 'list') {
            const keys = Object.keys(byDay).filter(k => k.slice(0, 7) === calCursor.slice(0, 7)).sort();
            html += keys.length ? `<div class="mkt-panel">${keys.map(k => `<h3 class="px-3 pt-3 pb-1 mb-0 small fw-bold ${k === today ? 'text-primary' : 'mkt-muted'}">${esc(dayLabel(k, {weekday: 'long', day: 'numeric', month: 'long'}))}${k === today ? ' · Today' : ''}</h3>
                <ul class="mkt-rows">${byDay[k].map(p => `<li class="mkt-row"><span class="mkt-num small fw-bold" style="min-width:52px">${esc(tzTime(when(p)))}</span><span class="d-flex gap-1">${[...new Set(p.destinations.map(d => d.provider))].map(x => pf(x)).join('')}</span>
                    <span class="mkt-row-main"><span class="mkt-row-title">${esc(titleOf(p))}</span><span class="mkt-row-meta">${p.destinations.map(d => `${esc(accountLabel(d.account))}`).join(', ')}</span></span>
                    <span class="mkt-row-side">${badge(p.status)}<button class="btn btn-sm btn-outline-secondary" data-post-details="${esc(p.id)}">Details</button></span></li>`).join('')}</ul>`).join('')}</div>`
                : `<div class="mkt-panel">${empty('calendar3', 'Nothing this month', 'Scheduled and published posts appear here.', mayCreate ? '<button class="btn btn-primary btn-sm" data-so-goto="compose" data-so-create>Create a post</button>' : '')}</div>`;
        } else {
            html += `<div class="mkt-cal ${calView === 'week' ? 'is-week' : ''}" aria-label="${esc(heading)}">${Array.from({length: 7}, (_, i) => `<div class="mkt-cal-head" aria-hidden="true">${esc(dayLabel(addDays(from, i), {weekday: 'short'}))}</div>`).join('')}${Array.from({length: days}, (_, i) => cell(addDays(from, i))).join('')}</div>`;
            const shown = Array.from({length: days}, (_, i) => addDays(from, i)).some(k => byDay[k]?.length);
            if (!shown) html += `<p class="mkt-cal-none">Nothing planned this ${unit}.${mayCreate ? ' Use + on a day, or New post.' : ''}</p>`;
        }
        html += `<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2"><ul class="mkt-legend" aria-label="Colours">${PROVIDERS.map(p => `<li><i style="--c:var(--mkt-${p})"></i>${LABEL[p]}</li>`).join('')}${PROVIDERS.length > 1 ? '<li><i style="--c:var(--mkt-mixed)"></i>Several platforms</li>' : ''}</ul>
            <p class="small mkt-muted mb-0">Times in ${esc(ov.timezone)}.${mayMove && calView !== 'list' ? '<span class="d-none d-md-inline"> Drag a scheduled post to another day to reschedule it.</span>' : ''}</p></div>`;
        el.innerHTML = html;
        el.querySelectorAll('[data-cal]').forEach(b => b.addEventListener('click', () => {
            const s = Number(b.dataset.cal);
            calCursor = !s ? today : calView === 'week' ? addDays(calCursor, 7 * s) : addMonths(calCursor, s);
            show('calendar', true);
        }));
        el.querySelectorAll('[data-cal-view]').forEach(b => b.addEventListener('click', () => { calView = b.dataset.calView; show('calendar', true); }));
        el.querySelectorAll('[data-cal-pf]').forEach(b => b.addEventListener('click', () => { calPf = b.dataset.calPf; show('calendar', true); }));
        el.querySelectorAll('[data-cal-more]').forEach(b => b.addEventListener('click', () => {
            const k = b.dataset.calMore;
            open(dayLabel(k, {weekday: 'long', day: 'numeric', month: 'long'}), `<ul class="mkt-rows">${(byDay[k] || []).map(p => `<li class="mkt-row px-0"><span class="mkt-num small fw-bold" style="min-width:52px">${esc(tzTime(when(p)))}</span><span class="d-flex gap-1">${[...new Set(p.destinations.map(d => d.provider))].map(x => pf(x)).join('')}</span><span class="mkt-row-main"><span class="mkt-row-title">${esc(titleOf(p))}</span></span><span class="mkt-row-side">${badge(p.status)}<button class="btn btn-sm btn-outline-secondary" data-post-details="${esc(p.id)}">Details</button></span></li>`).join('')}</ul>`, null);
        }));
        if (el.dataset.calWired) return;
        // Wired once: the panel element stays, only its content is replaced on each render.
        el.dataset.calWired = '1';
        el.addEventListener('click', e => {
            const add = e.target.closest('[data-cal-add]');
            if (!add) return;
            if (dirty && post && !confirm('Discard unsaved changes?')) return;
            const k = add.dataset.calAdd;
            const hour = Number(new Intl.DateTimeFormat('en-GB', {timeZone: ov.timezone, hour: '2-digit', hourCycle: 'h23'}).format(new Date()));
            resetComposer();
            prefillWhen = `${k}T${k === tzDay(new Date()) ? `${String(Math.min(hour + 1, 23)).padStart(2, '0')}:00` : '10:00'}`;
            goto('compose');
        });
        el.addEventListener('keydown', e => {
            const c = e.target.closest('.mkt-cal-chip');
            if (c && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); c.click(); }
        });
        el.addEventListener('dragstart', e => {
            const c = e.target.closest('[data-drag-post]');
            if (!c) return;
            calDrag = c.dataset.dragPost;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', calDrag);
            c.classList.add('is-dragging');
        });
        el.addEventListener('dragend', () => { calDrag = null; el.querySelectorAll('.is-dragging, .is-drop').forEach(x => x.classList.remove('is-dragging', 'is-drop')); });
        el.addEventListener('dragover', e => {
            const day = e.target.closest('[data-cal-day]');
            if (!calDrag || !day || day.dataset.calDay < tzDay(new Date())) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            el.querySelectorAll('.is-drop').forEach(x => x !== day && x.classList.remove('is-drop'));
            day.classList.add('is-drop');
        });
        el.addEventListener('dragleave', e => { const day = e.target.closest('[data-cal-day]'); if (day && !day.contains(e.relatedTarget)) day.classList.remove('is-drop'); });
        el.addEventListener('drop', e => {
            const day = e.target.closest('[data-cal-day]');
            if (!calDrag || !day) return;
            e.preventDefault();
            day.classList.remove('is-drop');
            reschedule(calDrag, day.dataset.calDay);
        });
    };
    /** Drag-and-drop on the calendar: the person confirms the new day and time before anything changes. */
    function reschedule(id, day) {
        const p = calItems.find(x => x.id === id);
        if (!p || p.status !== 'scheduled') return;
        const local = p.scheduled_local || '';
        if (local.slice(0, 10) === day) return;
        open('Reschedule post', `<p class="mb-3">Move <strong>${esc(p.title || (p.caption || '').split('\n')[0] || 'this post')}</strong>, now set for ${esc(fmt(p.scheduled_at))}, to:</p>
            <div class="row g-2"><div class="col-sm-7"><label class="form-label small fw-bold" for="soMoveDay">Day</label><input type="date" class="form-control" id="soMoveDay" value="${esc(day)}" min="${esc(tzDay(new Date()))}"></div>
            <div class="col-sm-5"><label class="form-label small fw-bold" for="soMoveTime">Time (${esc(ov.timezone)})</label><input type="time" class="form-control" id="soMoveTime" value="${esc(local.slice(11, 16) || '10:00')}"></div></div>
            <p class="small mkt-muted mt-3 mb-0">It still goes to ${p.destinations.map(d => `${esc(accountLabel(d.account))} (${esc(LABEL[d.provider] || d.provider)})`).join(', ')}. Nothing is published now.</p>`, async () => {
            const d = $('soMoveDay').value, t = $('soMoveTime').value;
            if (!d || !t) throw new Error('Choose a day and a time.');
            const moved = await api(`/posts/${id}/schedule`, {method: 'POST', body: {scheduled_at: `${d}T${t}`, timezone: ov.timezone}});
            toast(`Rescheduled for ${fmt(moved.scheduled_at)}.`);
            ['scheduled', 'overview'].forEach(t => loaded.delete(t));
            show('calendar', true);
        }, 'Reschedule');
    }

    // ---- media library -------------------------------------------------------------------------
    RENDER.library = async el => {
        const data = await api('/posts?per_page=50');
        const media = data.items.flatMap(p => (p.media || []).map(m => ({...m, post: p})));
        el.innerHTML = media.length ? `<p class="text-muted small">Photos and videos uploaded to your posts. Open a post to reuse its media: Duplicate copies the files into a new draft.</p><div class="so-media-list">${media.map(m => `<div class="so-media-item"><div class="so-thumb">${m.kind === 'image' ? `<img src="${esc(m.url)}" alt="${esc(m.name)}" loading="lazy">` : '<i class="bi bi-camera-video"></i>'}</div>
            <div class="p-1"><div class="text-truncate" title="${esc(m.name)}">${esc(m.name)}</div><div class="d-flex justify-content-between align-items-center">${badge(m.post.status)}${can('create') ? `<button class="btn btn-sm btn-link p-0" data-post-act="duplicate" data-id="${esc(m.post.id)}">Reuse</button>` : ''}</div></div></div>`).join('')}</div>`
            : empty('images', 'No media yet', 'Photos and videos you upload to posts appear here.');
    };

    // ---- remote posts (live from Instagram / Threads) ------------------------------------------
    // Posts tab: write a post (Instagram page), every post made in Dhanode, and the account's posts read live from the app.
    RENDER.posts = async el => {
        const modes = [...(panel('compose') || !can('create') ? [] : [['new', post ? 'Edit post' : 'New post', post ? 'pencil' : 'plus-lg']]), ['mine', 'In Dhanode', 'collection'], ['live', `On ${LABEL[PROVIDER] || 'the app'}`, PROVIDER]];
        if (!modes.some(m => m[0] === postsMode)) postsMode = modes[0][0];
        el.innerHTML = `<div class="btn-group mb-3 flex-wrap" role="group" aria-label="Posts view">${modes.map(([key, label, icon]) => `<button type="button" class="btn btn-outline-secondary ${postsMode === key ? 'active' : ''}" data-posts-mode="${key}" aria-pressed="${postsMode === key}"><i class="bi bi-${icon}"></i> ${esc(label)}</button>`).join('')}</div><div data-posts-body>${loading()}</div>`;
        el.querySelectorAll('[data-posts-mode]').forEach(b => b.addEventListener('click', () => {
            if (postsMode === 'new' && dirty && !confirm('Discard unsaved changes?')) return;
            if (postsMode === 'new') { post = null; dirty = false; }
            postsMode = b.dataset.postsMode; show('posts', true);
        }));
        const body = el.querySelector('[data-posts-body]');
        if (postsMode === 'new') await composer(null)(body);
        else if (postsMode === 'mine') await listRenderer('mine')(body);
        else await livePosts(body);
    };
    const livePosts = async el => {
        const list = accounts().filter(a => a.status === 'connected');
        if (!list.length) { el.innerHTML = empty('grid-3x3', 'No connected account', 'Connect an account to see its posts.', '<button class="btn btn-primary so-brand" data-so-goto="accounts">Go to accounts</button>'); return; }
        el.innerHTML = `<div class="d-flex flex-wrap gap-2 mb-3 align-items-center"><label class="visually-hidden" for="soPostsAcct">Account</label><select class="form-select w-auto" id="soPostsAcct">${list.map(a => `<option value="${esc(a.id)}">${esc(accountLabel(a))}</option>`).join('')}</select>
            <span class="small text-muted">Read live from ${LABEL[PROVIDER] || 'the app'}, including posts made outside Dhanode.</span></div><div data-remote>${loading()}</div>`;
        const load = async (after = null) => {
            const box = el.querySelector('[data-remote]');
            try {
                const data = await api(`/accounts/${el.querySelector('#soPostsAcct').value}/posts${after ? `?after=${encodeURIComponent(after)}` : ''}`);
                const rows = data.data || [];
                const html = rows.map(r => {
                    const img = /^https:\/\//.test(r.thumbnail_url || '') ? r.thumbnail_url : /^https:\/\//.test(r.media_url || '') && r.media_type !== 'VIDEO' ? r.media_url : null;
                    return `<div class="card">${img ? `<img src="${esc(img)}" class="card-img-top" alt="" loading="lazy" referrerpolicy="no-referrer">` : ''}<div class="card-body p-2 small">
                        <div class="text-truncate">${esc(r.caption || r.text || '')}</div><div class="text-muted">${fmt(r.timestamp)} · ${esc((r.media_product_type || r.media_type || '').toLowerCase())}</div>
                        ${r.like_count !== undefined ? `<div><i class="bi bi-heart"></i> ${num(r.like_count)} <i class="bi bi-chat ms-2"></i> ${num(r.comments_count)}</div>` : ''}
                        <div class="d-flex gap-2 mt-1">${safeLink(r.permalink) ? `<a href="${esc(r.permalink)}" target="_blank" rel="noopener noreferrer">Open</a>` : ''}${PROVIDER === 'instagram' && can('inbox') ? `<button class="btn btn-sm btn-link p-0" data-media-comments="${esc(r.id)}">Comments</button>` : ''}</div></div></div>`;
                }).join('');
                if (!after) box.innerHTML = rows.length ? `<div class="so-post-grid">${html}</div>` : empty('grid-3x3', 'No posts on this account yet', 'Published posts appear here.');
                else box.querySelector('.so-post-grid').insertAdjacentHTML('beforeend', html);
                box.querySelector('[data-more]')?.remove();
                if (data.next) { box.insertAdjacentHTML('beforeend', '<button class="btn btn-outline-secondary mt-3" data-more>Load more</button>'); box.querySelector('[data-more]').addEventListener('click', () => load(data.next)); }
            } catch (error) { box.innerHTML = errorBox(error, 'posts'); }
        };
        el.querySelector('#soPostsAcct').addEventListener('change', () => { el.querySelector('[data-remote]').innerHTML = loading(); load(); });
        el.addEventListener('click', e => {
            const btn = e.target.closest('[data-media-comments]');
            if (btn) busy(btn, async () => {
                const rows = await api(`/accounts/${el.querySelector('#soPostsAcct').value}/media/${btn.dataset.mediaComments}/comments`);
                open('Comments on this post', rows.length ? rows.map(commentItem).join('') : '<p class="text-muted mb-0">No comments yet.</p>', null);
            });
        });
        load();
    };

    // ---- team assignment -----------------------------------------------------------------------
    let team = null;
    const loadTeam = async () => (team ??= await api('/team'));
    const assignedLabel = a => !a ? 'Nobody' : (a.public_id === ov.me.id ? 'You' : a.name);
    const assignedOptions = current => `<option value="" ${current === '' ? 'selected' : ''}>Anyone</option><option value="me" ${current === 'me' ? 'selected' : ''}>Me</option><option value="none" ${current === 'none' ? 'selected' : ''}>Nobody</option>${(team || []).filter(m => !m.is_me).map(m => `<option value="${esc(m.id)}" ${current === m.id ? 'selected' : ''}>${esc(m.name)}</option>`).join('')}`;
    const assignDialog = (title, current, save) => loadTeam().then(list => open(title, `<label class="form-label" for="soAssignee">Give it to</label>
        <select class="form-select" id="soAssignee"><option value="">Nobody</option>${list.map(m => `<option value="${esc(m.id)}" ${current === m.id ? 'selected' : ''}>${esc(m.name)}${m.is_me ? ' (you)' : ''} · ${esc(m.role)}</option>`).join('')}</select>
        <p class="small text-muted mt-2 mb-0">Only team members whose role can use the social inbox are listed. The person gets a notification.</p>`, async () => { await save($('soAssignee').value || null); }, 'Assign'));

    // ---- comments / replies --------------------------------------------------------------------
    const cFilter = {status: 'all', q: '', assigned: '', provider: PROVIDER === 'all' ? '' : PROVIDER};
    const commentItem = c => `<div class="border rounded p-2 mb-2" data-comment="${esc(c.id)}">
        <div class="d-flex justify-content-between gap-2 small"><span><i class="bi bi-${c.provider}"></i> <strong>@${esc(c.author || 'unknown')}</strong> ${c.kind === 'mention' ? '<span class="badge text-bg-info">Mention</span>' : ''} ${c.media_type === 'REELS' ? '<span class="badge text-bg-dark">Reel</span>' : ''} ${c.hidden ? '<span class="badge text-bg-secondary">Hidden</span>' : ''} ${c.assigned_to ? `<span class="badge text-bg-light border"><i class="bi bi-person"></i> ${esc(assignedLabel(c.assigned_to))}</span>` : ''}</span><span class="text-muted">${fmt(c.commented_at)}</span></div>
        <div class="my-1" style="white-space:pre-wrap">${esc(c.text)}</div>
        ${c.reply_text ? `<div class="small border-start ps-2 text-muted">Your reply: ${esc(c.reply_text)}</div>` : ''}${c.private_reply_sent ? '<div class="small text-success">Private message sent</div>' : ''}
        ${c.is_own ? '<div class="small text-muted">Your own comment</div>' : `<div class="d-flex flex-wrap gap-2 mt-1">
            <button class="btn btn-sm btn-outline-primary" data-c-act="reply">Reply</button>
            <button class="btn btn-sm btn-outline-secondary" data-c-act="suggest"><i class="bi bi-stars"></i> AI reply</button>
            ${c.can_private_reply ? '<button class="btn btn-sm btn-outline-secondary" data-c-act="private">Private message</button>' : ''}
            <button class="btn btn-sm btn-outline-secondary" data-c-act="${c.hidden ? 'unhide' : 'hide'}">${c.hidden ? 'Unhide' : 'Hide'}</button>
            ${c.provider === 'instagram' ? '<button class="btn btn-sm btn-outline-danger" data-c-act="delete">Delete</button>' : ''}
            ${c.lead_id ? `<a class="btn btn-sm btn-outline-success" href="/admin/leads/lead-details/${esc(c.lead_id)}">Lead</a>` : '<button class="btn btn-sm btn-outline-success" data-c-act="lead">Make lead</button>'}
            <button class="btn btn-sm btn-outline-secondary" data-c-act="assign" data-assigned="${esc(c.assigned_to?.public_id || '')}"><i class="bi bi-person"></i> ${c.assigned_to ? 'Reassign' : 'Assign'}</button>
            ${safeLink(c.permalink) ? `<a class="btn btn-sm btn-link" href="${esc(c.permalink)}" target="_blank" rel="noopener noreferrer">Post</a>` : ''}</div>`}</div>`;
    RENDER.comments = async el => {
        const [data] = await Promise.all([api(`/comments?status=${cFilter.status}${cFilter.provider ? `&provider=${cFilter.provider}` : ''}${cFilter.assigned ? `&assigned=${encodeURIComponent(cFilter.assigned)}` : ''}${cFilter.q ? `&q=${encodeURIComponent(cFilter.q)}` : ''}`), loadTeam().catch(() => [])]);
        const threads = PROVIDERS.includes('threads');
        el.innerHTML = `<div class="d-flex flex-wrap gap-2 mb-3"><input type="search" class="form-control w-auto" placeholder="Search" aria-label="Search comments" data-c-q value="${esc(cFilter.q)}">
            <select class="form-select w-auto" data-c-status aria-label="Status">${[['all', 'All'], ['new', 'New'], ['replied', 'Replied'], ['hidden', 'Hidden']].map(([v, l]) => `<option value="${v}" ${cFilter.status === v ? 'selected' : ''}>${l}</option>`).join('')}</select>
            <select class="form-select w-auto" data-c-assigned aria-label="Assigned to">${assignedOptions(cFilter.assigned)}</select>
            ${threads ? '<button class="btn btn-outline-primary ms-auto" data-c-sync><i class="bi bi-arrow-repeat"></i> Get new Threads replies</button>' : ''}</div>
            ${PROVIDERS.includes('instagram') && !ov.providers.instagram?.capabilities?.comments ? '<div class="alert alert-warning small">Instagram comments need the comments permission switched on for this server (INSTAGRAM_COMMENTS_ENABLED) and approved by Meta.</div>' : ''}
            ${data.items.length ? data.items.map(commentItem).join('') : (cFilter.assigned || cFilter.q) ? empty('funnel', 'Nothing matches these filters', 'Change the filters to see more.') : empty('chat-left-text', threads ? 'No replies yet' : 'No comments yet', threads ? 'Replies to your published threads appear after a sync (every 15 minutes, or now with the button).' : 'Comments arrive in real time once Instagram sends them.')}`;
        el.querySelector('[data-c-q]').addEventListener('change', e => { cFilter.q = e.target.value; show('comments', true); });
        el.querySelector('[data-c-status]').addEventListener('change', e => { cFilter.status = e.target.value; show('comments', true); });
        el.querySelector('[data-c-assigned]').addEventListener('change', e => { cFilter.assigned = e.target.value; show('comments', true); });
        el.querySelector('[data-c-sync]')?.addEventListener('click', e => busy(e.currentTarget, async () => { const r = await api('/threads/sync', {method: 'POST'}); toast(r.map(x => x.error ? `@${x.account}: ${x.error}` : `@${x.account}: ${x.replies ?? 0} new replies`).join(' · ') || 'No connected Threads account.', r.some(x => x.error) ? 'warning' : 'success'); show('comments', true); }));
    };
    // Comment buttons live in the Comments tab and in the shared dialog ("Comments on this post"), which sits outside #socialWorkspace.
    const onCommentAction = e => {
        const btn = e.target.closest('[data-c-act]');
        if (!btn) return;
        const id = btn.closest('[data-comment]').dataset.comment, act = btn.dataset.cAct;
        const refresh = () => { if (activeTab() === 'comments') show('comments', true); };
        if (act === 'reply' || act === 'private') open(act === 'reply' ? 'Public reply' : 'Private message', `<label class="form-label" for="soReplyText">${act === 'reply' ? 'Everyone can see this reply.' : 'Sent once to the person in Instagram Direct (allowed within 7 days of the comment).'}</label><textarea class="form-control" id="soReplyText" rows="4" maxlength="${act === 'reply' ? 2200 : 1000}"></textarea>`, async () => {
            const text = $('soReplyText').value.trim(); if (!text) throw new Error('Write the reply first.');
            await api(`/comments/${id}/${act === 'reply' ? 'reply' : 'private-reply'}`, {method: 'POST', body: {text}}); toast('Sent.'); refresh();
        }, 'Send');
        if (act === 'suggest') busy(btn, async () => { const r = await api(`/comments/${id}/suggest`, {method: 'POST'}); open('AI reply', `<label class="form-label" for="soReplyText">Check and edit before sending.</label><textarea class="form-control" id="soReplyText" rows="4" maxlength="2200">${esc(r.text)}</textarea>`, async () => { await api(`/comments/${id}/reply`, {method: 'POST', body: {text: $('soReplyText').value}}); toast('Reply sent.'); refresh(); }, 'Send reply'); });
        if (act === 'hide' || act === 'unhide') busy(btn, async () => { await api(`/comments/${id}/hide`, {method: 'POST', body: {hide: act === 'hide'}}); toast(act === 'hide' ? 'Hidden.' : 'Visible again.'); refresh(); });
        if (act === 'delete') confirmThen('Delete comment', 'Delete this comment from Instagram? This cannot be undone.', 'Delete', async () => { await api(`/comments/${id}`, {method: 'DELETE'}); toast('Deleted.'); refresh(); }, true);
        if (act === 'lead') busy(btn, async () => { await api(`/comments/${id}/lead`, {method: 'POST'}); toast('Saved as a CRM lead.'); refresh(); });
        if (act === 'assign') busy(btn, () => assignDialog('Assign comment', btn.dataset.assigned, async member => { await api(`/comments/${id}`, {method: 'PUT', body: {assigned_to: member}}); toast(member ? 'Assigned.' : 'Unassigned.'); refresh(); }));
    };
    root.addEventListener('click', onCommentAction);
    $('soModal').addEventListener('click', e => {
        onCommentAction(e);
        // "Details" in a dialog list (a busy calendar day) replaces the list with that post's details.
        const det = e.target.closest('[data-post-details]');
        if (det) postDetails(det);
        // "Edit" in the post details dialog: close the dialog, then open the post in the composer.
        const editBtn = e.target.closest('[data-post-edit]');
        if (editBtn) { if (dirty && post && !confirm('Discard unsaved changes?')) return; modal.hide(); busy(editBtn, () => edit(editBtn.dataset.postEdit)); }
    });

    // ---- Instagram messages --------------------------------------------------------------------
    let convo = null, inboxTimer = null, inboxRefreshing = false, inboxListHtml = '';
    const iFilter = {status: 'open', q: '', mode: '', assigned: '', unread: false};
    function inboxConversations() {
        const query = new URLSearchParams({status: iFilter.status});
        for (const field of ['mode', 'assigned', 'q']) {
            if (iFilter[field]) query.set(field, iFilter[field]);
        }
        if (iFilter.unread) query.set('unread', '1');
        return api(`/conversations?${query}`);
    }
    function renderInboxList(list, data) {
        setCount('messages', data.unread_total);
        const html = data.items.length ? data.items.map(c => `<button type="button" data-convo="${esc(c.id)}" ${convo?.id === c.id ? 'aria-current="true"' : ''}>${avatar(c.participant.picture_url, c.participant.name || c.participant.username, 40)}
            <span class="flex-grow-1 min-w-0"><span class="d-flex justify-content-between"><strong class="text-truncate">${esc(c.participant.name || `@${c.participant.username || 'Instagram user'}`)}</strong><small class="text-muted text-nowrap">${c.last_message_at ? new Date(c.last_message_at).toLocaleDateString('en-IN', {day: 'numeric', month: 'short'}) : ''}</small></span>
            <span class="d-block small text-muted text-truncate">${esc(c.last_message || '')}</span><span class="small">${c.handling_mode === 'ai' ? '<span class="badge text-bg-info">AI</span>' : '<span class="badge text-bg-secondary">Team</span>'} ${c.unread_count ? `<span class="badge text-bg-primary">${c.unread_count}</span>` : ''} ${c.tags.map(t => `<span class="badge text-bg-light border">${esc(t)}</span>`).join(' ')} ${c.assigned_to ? `<span class="text-muted"><i class="bi bi-person"></i> ${esc(assignedLabel(c.assigned_to))}</span>` : ''}</span></span></button>`).join('')
            : `<div class="p-4">${(iFilter.assigned || iFilter.q || iFilter.mode || iFilter.unread) ? empty('funnel', 'Nothing matches these filters', 'Change the filters to see more.') : empty('chat-dots', 'No conversations', 'Instagram messages to your connected accounts appear here.')}</div>`;
        if (html === inboxListHtml && list.firstElementChild) return;
        const focused = list.contains(document.activeElement) ? document.activeElement.dataset.convo : null;
        inboxListHtml = html;
        list.innerHTML = html;
        if (focused) list.querySelector(`[data-convo="${CSS.escape(focused)}"]`)?.focus({preventScroll: true});
    }
    RENDER.messages = async el => {
        clearInterval(inboxTimer);
        if (!ov.providers.instagram?.plan?.messaging) { el.innerHTML = empty('lock', 'The Instagram inbox is not part of your plan', 'Ask the business owner to upgrade the plan to answer Instagram messages in Dhanode.'); return; }
        if (!can('inbox')) { el.innerHTML = empty('lock', 'You cannot open the inbox', 'Your role does not include the social inbox.'); return; }
        const [data] = await Promise.all([inboxConversations(), loadTeam().catch(() => [])]);
        el.innerHTML = `${ov.providers.instagram.capabilities.messaging ? '' : '<div class="alert alert-warning small">Instagram messages need the messaging permission switched on for this server (INSTAGRAM_MESSAGING_ENABLED) and approved by Meta.</div>'}
            <div class="d-flex flex-wrap gap-2 mb-3"><input type="search" class="form-control w-auto" placeholder="Search people or messages" aria-label="Search conversations" data-i-q value="${esc(iFilter.q)}">
            <select class="form-select w-auto" data-i-status aria-label="Status"><option value="open" ${iFilter.status === 'open' ? 'selected' : ''}>Open</option><option value="closed" ${iFilter.status === 'closed' ? 'selected' : ''}>Closed</option><option value="all" ${iFilter.status === 'all' ? 'selected' : ''}>All</option></select>
            <select class="form-select w-auto" data-i-mode aria-label="Handled by"><option value="">AI and team</option><option value="ai" ${iFilter.mode === 'ai' ? 'selected' : ''}>AI replying</option><option value="human" ${iFilter.mode === 'human' ? 'selected' : ''}>Team replying</option></select>
            <select class="form-select w-auto" data-i-assigned aria-label="Assigned to">${assignedOptions(iFilter.assigned)}</select>
            <div class="form-check align-self-center"><input class="form-check-input" type="checkbox" id="soUnread" data-i-unread ${iFilter.unread ? 'checked' : ''}><label class="form-check-label" for="soUnread">Unread</label></div></div>
            <div class="so-inbox ${convo ? 'so-open' : ''}"><div class="so-inbox-list" role="group" aria-label="Conversations"></div><div class="so-thread" data-thread>${convo ? '' : '<div class="m-auto text-muted p-4 text-center">Choose a conversation.</div>'}</div></div>`;
        el.querySelector('[data-i-q]').addEventListener('change', e => { iFilter.q = e.target.value; show('messages', true); });
        el.querySelector('[data-i-status]').addEventListener('change', e => { iFilter.status = e.target.value; show('messages', true); });
        el.querySelector('[data-i-mode]').addEventListener('change', e => { iFilter.mode = e.target.value; show('messages', true); });
        el.querySelector('[data-i-assigned]').addEventListener('change', e => { iFilter.assigned = e.target.value; show('messages', true); });
        el.querySelector('[data-i-unread]').addEventListener('change', e => { iFilter.unread = e.target.checked; show('messages', true); });
        const list = el.querySelector('.so-inbox-list');
        renderInboxList(list, data);
        list.addEventListener('click', e => {
            const button = e.target.closest('[data-convo]');
            if (button) openConvo(button.dataset.convo).catch(fail);
        });
        if (convo) await openConvo(convo.id, true);
        clearInterval(inboxTimer);
        inboxTimer = setInterval(async () => {
            if (activeTab() !== 'messages' || document.hidden || !list.isConnected || el.hasAttribute('aria-busy') || inboxRefreshing) return;
            inboxRefreshing = true;
            try {
                await Promise.all([
                    inboxConversations().then(updated => {
                        if (list.isConnected && !el.hasAttribute('aria-busy')) renderInboxList(list, updated);
                    }).catch(() => {}),
                    loadThread(false),
                ]);
            } finally {
                inboxRefreshing = false;
            }
        }, 15000);
    };
    async function openConvo(id, quiet = false) {
        convo = await api(`/conversations/${id}`);
        const box = panel('messages').querySelector('[data-thread]');
        panel('messages').querySelector('.so-inbox').classList.add('so-open');
        panel('messages').querySelectorAll('[data-convo]').forEach(b => b.setAttribute('aria-current', String(b.dataset.convo === id)));
        const c = convo;
        box.innerHTML = `<div class="border-bottom p-2 d-flex flex-wrap gap-2 align-items-center"><button class="btn btn-sm btn-link d-md-none" data-back aria-label="Back to conversations"><i class="bi bi-arrow-left"></i></button>
            ${avatar(c.participant.picture_url, c.participant.name || c.participant.username, 36)}<div class="min-w-0"><strong>${esc(c.participant.name || '')}</strong> <span class="text-muted small">@${esc(c.participant.username || '')}</span><div class="small text-muted">${c.handling_mode === 'ai' ? 'AI is replying' : 'Your team is replying'}${c.assigned_to ? ` · ${esc(assignedLabel(c.assigned_to))}` : ''}${c.lead_id ? ` · <a href="/admin/leads/lead-details/${esc(c.lead_id)}">CRM lead</a>` : ''}</div></div>
            <div class="ms-auto d-flex flex-wrap gap-1">
                ${c.handling_mode === 'ai' ? '<button class="btn btn-sm btn-outline-primary" data-i-act="takeover">Take over</button>' : '<button class="btn btn-sm btn-outline-secondary" data-i-act="release">Hand back to AI</button>'}
                <div class="dropdown"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">More</button><ul class="dropdown-menu dropdown-menu-end">
                    <li><button class="dropdown-item" data-i-act="assign">${c.assigned_to?.public_id === ov.me.id ? 'Unassign me' : 'Assign to me'}</button></li>
                    <li><button class="dropdown-item" data-i-act="assign-to">Assign to a team member…</button></li>
                    <li><button class="dropdown-item" data-i-act="ai">${c.ai_enabled ? 'Switch AI off for this chat' : 'Switch AI on for this chat'}</button></li>
                    <li><button class="dropdown-item" data-i-act="tags">Tags</button></li><li><button class="dropdown-item" data-i-act="note">Add note</button></li>
                    <li><button class="dropdown-item" data-i-act="summary">AI summary</button></li>${c.lead_id ? '<li><button class="dropdown-item" data-i-act="followup">Follow-up reminder</button></li>' : ''}
                    <li><hr class="dropdown-divider"></li><li><button class="dropdown-item" data-i-act="status">${c.status === 'open' ? 'Close conversation' : 'Reopen'}</button></li></ul></div></div></div>
            ${c.ai_summary ? `<div class="alert alert-light small m-2 mb-0"><strong>Summary:</strong> ${esc(c.ai_summary)}</div>` : ''}
            <div class="so-messages" data-msgs aria-live="polite">${loading()}</div>
            <form class="border-top p-2" data-i-send>${c.can_reply ? '' : `<div class="small text-warning mb-1">Instagram allows replies only within 24 hours of the customer's last message. This window closed ${fmt(c.reply_window_ends_at)}.</div>`}
                <div class="input-group"><textarea class="form-control" rows="2" maxlength="1000" placeholder="${c.can_reply ? 'Write a reply' : 'Waiting for the customer to write again'}" aria-label="Reply" ${c.can_reply ? '' : 'disabled'}></textarea>
                <button type="button" class="btn btn-outline-secondary" data-i-act="suggest" ${c.can_reply ? '' : 'disabled'} title="Suggest a reply with AI"><i class="bi bi-stars"></i></button><button class="btn btn-primary so-brand" ${c.can_reply ? '' : 'disabled'}><i class="bi bi-send"></i><span class="visually-hidden">Send</span></button></div></form>
            ${c.notes?.length ? `<details class="p-2 small"><summary>Notes (${c.notes.length})</summary>${c.notes.map(n => `<div class="border-start ps-2 my-1">${esc(n.body)}<div class="text-muted">${esc(n.author)} · ${fmt(n.at)}</div></div>`).join('')}</details>` : ''}`;
        box.querySelector('[data-back]').addEventListener('click', () => { convo = null; panel('messages').querySelector('.so-inbox').classList.remove('so-open'); });
        box.querySelector('[data-i-send]').addEventListener('submit', e => {
            e.preventDefault();
            const area = box.querySelector('textarea'), text = area.value.trim(); if (!text) return;
            busy(e.submitter || box.querySelector('[data-i-send] .so-brand'), async () => {
                // A refused reply is saved as "Not sent" with the reason: show it, and keep the text so it can be sent again.
                try { await api(`/conversations/${c.id}/messages`, {method: 'POST', body: {text}}); } catch (error) { await loadThread(true); throw error; }
                area.value = ''; await show('messages', true);
            });
        });
        box.querySelectorAll('[data-i-act]').forEach(b => b.addEventListener('click', () => convoAction(b.dataset.iAct, b)));
        await loadThread(true);
        if (!quiet && c.unread_count) { await api(`/conversations/${c.id}/read`, {method: 'POST'}); loadOverview(); }
    }
    async function loadThread(scroll) {
        if (!convo) return;
        const id = convo.id;
        const box = panel('messages').querySelector('[data-msgs]');
        if (!box) return;
        const msgs = await api(`/conversations/${id}/messages`).catch(() => null);
        if (!msgs || !box.isConnected || convo?.id !== id) return;
        box.innerHTML = msgs.length ? msgs.map(m => `<div class="so-bubble ${m.direction === 'inbound' ? 'in' : 'out'}">${esc(m.text || `[${m.type}]`)}${(m.attachments || []).filter(a => /^https:\/\//.test(a.url || '')).map(a => `<div><a href="${esc(a.url)}" target="_blank" rel="noopener noreferrer" class="${m.direction === 'inbound' ? '' : 'text-white'}">${esc(a.type || 'attachment')}</a></div>`).join('')}
            <small>${m.sender_type === 'ai' ? 'AI · ' : m.sender_type === 'human' && m.direction === 'outbound' ? 'Team · ' : ''}${fmt(m.sent_at)}${m.status === 'failed' ? ` · <span class="text-warning">Not sent${m.error ? `: ${esc(m.error)}` : ''}</span>` : ''}</small></div>`).join('') : '<p class="text-muted small m-auto">No messages yet.</p>';
        if (scroll) box.scrollTop = box.scrollHeight;
    }
    async function convoAction(act, button) {
        const c = convo, path = `/conversations/${c.id}`;
        const after = async () => { await show('messages', true); };
        if (act === 'takeover' || act === 'release') return busy(button, async () => { await api(`${path}/${act}`, {method: 'POST'}); toast(act === 'takeover' ? 'You are replying now. The AI is paused for this chat.' : 'The AI replies again.'); await after(); });
        if (act === 'assign') return busy(button, async () => { await api(path, {method: 'PUT', body: {assigned_to: c.assigned_to?.public_id === ov.me.id ? null : ov.me.id}}); await after(); });
        if (act === 'assign-to') return busy(button, () => assignDialog('Assign chat', c.assigned_to?.public_id || '', async member => { await api(path, {method: 'PUT', body: {assigned_to: member}}); toast(member ? 'Assigned.' : 'Unassigned.'); await after(); }));
        if (act === 'ai') return busy(button, async () => { await api(path, {method: 'PUT', body: {ai_enabled: !c.ai_enabled}}); toast(c.ai_enabled ? 'AI switched off for this chat.' : 'AI switched on for this chat.'); await after(); });
        if (act === 'status') return busy(button, async () => { await api(path, {method: 'PUT', body: {status: c.status === 'open' ? 'closed' : 'open'}}); toast(c.status === 'open' ? 'Closed.' : 'Reopened.'); convo = null; show('messages', true); });
        if (act === 'tags') return open('Tags', `<label class="form-label" for="soTags">Separate tags with commas</label><input class="form-control" id="soTags" value="${esc(c.tags.join(', '))}">`, async () => { await api(path, {method: 'PUT', body: {tags: $('soTags').value.split(',').map(t => t.trim()).filter(Boolean)}}); await after(); });
        if (act === 'note') return open('Add note', '<label class="form-label" for="soNote">Only your team sees notes. They are added to the CRM lead too.</label><textarea class="form-control" id="soNote" rows="4" maxlength="2000"></textarea>', async () => { await api(`${path}/notes`, {method: 'POST', body: {body: $('soNote').value}}); toast('Note added.'); await after(); });
        if (act === 'summary') return busy(button, async () => { const r = await api(`${path}/summarize`, {method: 'POST'}); open('AI summary', `<p style="white-space:pre-wrap" class="mb-0">${esc(r.summary)}</p>`, null); await after(); });
        if (act === 'followup') return open('Follow-up reminder', '<label class="form-label" for="soFollowAt">When</label><input class="form-control" type="datetime-local" id="soFollowAt"><label class="form-label mt-2" for="soFollowNote">Note</label><textarea class="form-control" id="soFollowNote" rows="2" maxlength="1000"></textarea>', async () => { await api(`${path}/follow-up`, {method: 'POST', body: {at: $('soFollowAt').value, notes: $('soFollowNote').value || null}}); toast('Reminder saved on the lead.'); });
        if (act === 'suggest') return busy(button, async () => { const r = await api(`${path}/suggest`, {method: 'POST'}); const area = panel('messages').querySelector('[data-i-send] textarea'); area.value = r.text; area.focus(); toast('Check the suggestion before sending.', 'info'); });
    }

    // ---- AI automation and rules ---------------------------------------------------------------
    RENDER.automation = async el => {
        const [s, rules] = await Promise.all([api('/settings/instagram'), api('/rules?provider=instagram')]);
        const manage = can('manage');
        const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        el.innerHTML = `<div class="row g-4"><div class="col-xl-6"><form class="card" data-auto-form><div class="card-header"><h2 class="h6 mb-0">AI replies to Instagram messages</h2></div><div class="card-body"><fieldset ${manage ? '' : 'disabled'}>
            ${ov.providers.instagram.plan?.monthly_ai_replies === 0 ? '<div class="alert alert-warning small">AI replies are not part of your plan.</div>' : ''}
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="aAuto" ${s.auto_reply ? 'checked' : ''}><label class="form-check-label" for="aAuto">Let AI answer new messages</label></div>
            <div class="mb-2"><label class="form-label small" for="aHours">When</label><select class="form-select form-select-sm" id="aHours"><option value="always" ${s.ai_hours === 'always' ? 'selected' : ''}>Always</option><option value="outside_hours" ${s.ai_hours === 'outside_hours' ? 'selected' : ''}>Only outside business hours</option></select></div>
            <div class="border rounded p-2 mb-2"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="aBh" ${s.business_hours.enabled ? 'checked' : ''}><label class="form-check-label small" for="aBh">Business hours (${esc(ov.timezone)})</label></div>
                <div class="d-flex flex-wrap gap-2 my-1">${days.map((d, i) => `<div class="form-check form-check-inline me-0"><input class="form-check-input" type="checkbox" id="aDay${i + 1}" data-day="${i + 1}" ${s.business_hours.days.includes(i + 1) ? 'checked' : ''}><label class="form-check-label small" for="aDay${i + 1}">${d}</label></div>`).join('')}</div>
                <div class="d-flex gap-2"><input type="time" class="form-control form-control-sm" id="aStart" value="${esc(s.business_hours.start)}" aria-label="Opens"><input type="time" class="form-control form-control-sm" id="aEnd" value="${esc(s.business_hours.end)}" aria-label="Closes"></div></div>
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="aConf" ${s.confidence_fallback ? 'checked' : ''}><label class="form-check-label small" for="aConf">When the AI is unsure, send the fallback message and alert the team</label></div>
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="aPause" ${s.pause_ai_on_app_reply ? 'checked' : ''}><label class="form-check-label small" for="aPause">Pause the AI when someone replies from the Instagram app</label></div>
            ${[['aWelcome', 'welcome_message', 'Welcome message (first message only)'], ['aAway', 'away_message', 'Away message (outside business hours, once every 12 hours)'], ['aHandoff', 'handoff_message', 'Message when a person asks for a human'], ['aFallback', 'fallback_message', 'Fallback message']].map(([id, key, label]) => `<div class="mb-2"><label class="form-label small" for="${id}">${label}</label><textarea class="form-control form-control-sm" id="${id}" rows="2" maxlength="900">${esc(s[key] || '')}</textarea></div>`).join('')}
            <div class="mb-2"><label class="form-label small" for="aEsc">Words that hand the chat to your team (comma separated)</label><input class="form-control form-control-sm" id="aEsc" value="${esc(s.escalation_keywords.join(', '))}"></div>
            <h3 class="h6 mt-3">Comments</h3>
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="aCAi" ${s.comment_ai_reply ? 'checked' : ''}><label class="form-check-label small" for="aCAi">AI replies publicly to comments with questions</label></div>
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="aLinks" ${s.auto_hide_links ? 'checked' : ''}><label class="form-check-label small" for="aLinks">Hide comments with links (spam)</label></div>
            <div class="mb-2"><label class="form-label small" for="aHide">Hide comments containing (comma separated)</label><input class="form-control form-control-sm" id="aHide" value="${esc(s.hide_keywords.join(', '))}"></div>
        </fieldset></div>${manage ? '<div class="card-footer"><button class="btn btn-primary so-brand">Save settings</button></div>' : ''}</form></div>
        <div class="col-xl-6"><div class="card"><div class="card-header d-flex justify-content-between align-items-center"><h2 class="h6 mb-0">Keyword rules</h2>${manage ? '<button class="btn btn-sm btn-primary so-brand" data-rule-new>Add rule</button>' : ''}</div>
            <div class="card-body small text-muted pb-0">Example: a comment saying PRICE on a Reel gets one private message with the price and a public "Sent you a DM". Each person gets the automated message once per post.</div>
            <ul class="list-group list-group-flush">${rules.length ? rules.map(r => `<li class="list-group-item"><div class="d-flex justify-content-between gap-2"><span><strong>${r.keywords.map(esc).join(', ')}</strong> <span class="badge text-bg-light border">${r.trigger === 'dm_keyword' ? 'Message' : 'Comment'}</span> → ${esc({reply: 'reply', ai_reply: 'AI reply', private_reply: 'private message', escalate: 'hand to team'}[r.action])} ${r.is_active ? '' : '<span class="badge text-bg-secondary">Off</span>'}</span><span class="text-muted text-nowrap">${r.times_used} uses</span></div>
                ${r.response_text ? `<div class="text-muted small text-truncate">${esc(r.response_text)}</div>` : ''}${manage ? `<div class="mt-1"><button class="btn btn-sm btn-link p-0 me-3" data-rule-edit="${esc(r.id)}">Edit</button><button class="btn btn-sm btn-link text-danger p-0" data-rule-del="${esc(r.id)}">Delete</button></div>` : ''}</li>`).join('') : '<li class="list-group-item text-muted small">No rules yet.</li>'}</ul></div></div></div>`;
        el.querySelector('[data-auto-form]').addEventListener('submit', e => {
            e.preventDefault();
            const v = id => el.querySelector(`#${id}`);
            const list = id => v(id).value.split(',').map(t => t.trim()).filter(Boolean);
            busy(e.submitter, async () => {
                await api('/settings/instagram', {method: 'PUT', body: {auto_reply: v('aAuto').checked, ai_hours: v('aHours').value, confidence_fallback: v('aConf').checked, pause_ai_on_app_reply: v('aPause').checked,
                    business_hours: {enabled: v('aBh').checked, days: [...el.querySelectorAll('[data-day]:checked')].map(c => Number(c.dataset.day)), start: v('aStart').value, end: v('aEnd').value},
                    welcome_message: v('aWelcome').value || null, away_message: v('aAway').value || null, handoff_message: v('aHandoff').value || null, fallback_message: v('aFallback').value || null,
                    escalation_keywords: list('aEsc'), comment_ai_reply: v('aCAi').checked, auto_hide_links: v('aLinks').checked, hide_keywords: list('aHide')}});
                toast('Settings saved.');
            });
        });
        const ruleForm = r => open(r ? 'Edit rule' : 'Add rule', `<div class="row g-2">
            <div class="col-md-6"><label class="form-label" for="rTrigger">When</label><select class="form-select" id="rTrigger"><option value="comment_keyword" ${r?.trigger === 'comment_keyword' ? 'selected' : ''}>A comment contains</option><option value="dm_keyword" ${r?.trigger === 'dm_keyword' ? 'selected' : ''}>A message contains</option></select></div>
            <div class="col-md-6"><label class="form-label" for="rMatch">Match</label><select class="form-select" id="rMatch"><option value="contains">The word anywhere</option><option value="exact" ${r?.match_type === 'exact' ? 'selected' : ''}>Exactly this text</option></select></div>
            <div class="col-12"><label class="form-label" for="rKeywords">Keywords (comma separated)</label><input class="form-control" id="rKeywords" value="${esc((r?.keywords || []).join(', '))}" placeholder="price, cost, kitne ka"></div>
            <div class="col-md-6"><label class="form-label" for="rAction">Then</label><select class="form-select" id="rAction">${[['private_reply', 'Send a private message (comments)'], ['reply', 'Reply with this text'], ['ai_reply', 'Let AI answer'], ['escalate', 'Hand to the team']].map(([v, l]) => `<option value="${v}" ${r?.action === v ? 'selected' : ''}>${l}</option>`).join('')}</select></div>
            <div class="col-md-6 d-flex align-items-end gap-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="rLead" ${r?.create_lead === false ? '' : 'checked'}><label class="form-check-label" for="rLead">Create a CRM lead</label></div><div class="form-check"><input class="form-check-input" type="checkbox" id="rActive" ${r?.is_active === false ? '' : 'checked'}><label class="form-check-label" for="rActive">On</label></div></div>
            <div class="col-12"><label class="form-label" for="rText">Message</label><textarea class="form-control" id="rText" rows="3" maxlength="1000">${esc(r?.response_text || '')}</textarea></div>
            <div class="col-12"><label class="form-label" for="rPublic">Public comment reply (optional)</label><input class="form-control" id="rPublic" maxlength="1000" value="${esc(r?.comment_reply_text || '')}"></div></div>`, async () => {
            await api(r ? `/rules/${r.id}` : '/rules', {method: r ? 'PUT' : 'POST', body: {provider: 'instagram', trigger: $('rTrigger').value, match_type: $('rMatch').value, keywords: $('rKeywords').value.split(',').map(k => k.trim()).filter(Boolean),
                action: $('rAction').value, response_text: $('rText').value || null, comment_reply_text: $('rPublic').value || null, create_lead: $('rLead').checked, is_active: $('rActive').checked}});
            toast('Rule saved.'); show('automation', true);
        });
        el.querySelector('[data-rule-new]')?.addEventListener('click', () => ruleForm(null));
        el.querySelectorAll('[data-rule-edit]').forEach(b => b.addEventListener('click', () => ruleForm(rules.find(r => r.id === b.dataset.ruleEdit))));
        el.querySelectorAll('[data-rule-del]').forEach(b => b.addEventListener('click', () => confirmThen('Delete rule', 'Delete this rule?', 'Delete', async () => { await api(`/rules/${b.dataset.ruleDel}`, {method: 'DELETE'}); toast('Rule deleted.'); show('automation', true); }, true)));
    };

    // ---- Lead Ads ------------------------------------------------------------------------------
    const TARGETS = {name: 'Name', email: 'Email', mobile: 'Mobile', requirement: 'Requirement', company: 'Company', city: 'City'};
    RENDER.leadads = async el => {
        const d = await api('/lead-forms');
        const manage = can('manage');
        el.innerHTML = `<div class="mkt-kpis mb-3">
            <div class="mkt-kpi"><div class="mkt-kpi-label">Instagram Lead Ads leads</div><div class="mkt-kpi-value mkt-num">${esc(d.summary.instagram_leads)}</div></div>
            <div class="mkt-kpi"><div class="mkt-kpi-label">Facebook Lead Ads leads</div><div class="mkt-kpi-value mkt-num">${esc(d.summary.facebook_leads)}</div></div>
            <div class="mkt-kpi${d.summary.failed ? ' is-alert' : ''}"><div class="mkt-kpi-label">Could not be saved</div><div class="mkt-kpi-value mkt-num">${esc(d.summary.failed)}</div>${d.summary.failed && manage ? '<button class="btn btn-sm btn-link p-0 text-start" data-lead-retry>Try again</button>' : ''}</div></div>
            <div class="card mb-3"><div class="card-body small">
                <p class="mb-1"><i class="bi bi-${d.meta_connected ? 'check-circle text-success' : 'x-circle text-danger'}"></i> Meta account ${d.meta_connected ? 'connected' : 'not connected: <a href="/admin/meta-ads/campaign-list">connect it in Meta Ads</a>'}</p>
                <p class="mb-1"><i class="bi bi-${d.webhook_ready ? 'check-circle text-success' : 'exclamation-circle text-warning'}"></i> Lead webhook ${d.webhook_ready ? 'ready' : 'not set up on this server (needs META_APP_SECRET and META_WEBHOOK_VERIFY_TOKEN)'} · <code>${esc(d.webhook_url)}</code></p>
                <p class="mb-0 text-muted">Leads from Instagram and Facebook lead forms are read from Meta and saved in the CRM with the ad and campaign. One person (same email or phone) stays one lead.</p>
                ${d.form_discovery && manage ? '<button class="btn btn-sm btn-outline-primary mt-2" data-lead-discover>Find my lead forms</button>' : ''}</div></div>
            <div class="card mb-3"><div class="card-header"><h2 class="h6 mb-0">Lead forms</h2></div><div class="table-responsive"><table class="table table-sm mb-0 align-middle"><thead><tr><th>Form</th><th>Status</th><th>Leads</th><th>Last lead</th><th></th></tr></thead><tbody>
                ${d.forms.length ? d.forms.map(f => `<tr><td>${esc(f.name)}<div class="small text-muted">${esc(f.form_id)}</div></td><td>${f.status === 'active' ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Paused</span>'}</td><td>${esc(f.leads)}</td><td class="small">${esc(f.last_lead_at || '—')}</td><td>${manage ? `<button class="btn btn-sm btn-outline-primary" data-lead-form="${esc(f.form_id)}">Settings</button>` : ''}</td></tr>`).join('') : '<tr><td colspan="5" class="text-muted small">No forms yet. A form is added automatically when its first lead arrives.</td></tr>'}</tbody></table></div></div>
            <div class="card"><div class="card-header"><h2 class="h6 mb-0">Recent leads received</h2></div><ul class="list-group list-group-flush">${d.events.length ? d.events.map(e => `<li class="list-group-item small d-flex justify-content-between gap-2"><span>${e.platform === 'ig' ? '<i class="bi bi-instagram"></i>' : '<i class="bi bi-facebook"></i>'} Form ${esc(e.form_id)} · ${esc(e.received_at)}${e.error ? ` · <span class="text-danger">${esc(e.error)}</span>` : ''}</span><span>${e.lead_id ? `<a href="/admin/leads/lead-details/${esc(e.lead_id)}">Open lead</a>` : esc(e.status)}</span></li>`).join('') : '<li class="list-group-item text-muted small">No leads received yet.</li>'}</ul></div>`;
        el.querySelector('[data-lead-retry]')?.addEventListener('click', e => busy(e.currentTarget, async () => { const r = await api('/lead-forms/retry', {method: 'POST'}); toast(`Processed: ${Object.entries(r).map(([k, v]) => `${v} ${k}`).join(', ') || 'nothing to retry'}.`); show('leadads', true); }));
        el.querySelectorAll('[data-lead-form]').forEach(b => b.addEventListener('click', () => {
            const f = d.forms.find(x => x.form_id === b.dataset.leadForm), map = Object.entries(f.field_mapping || {});
            open('Lead form settings', `<div class="mb-2"><label class="form-label" for="lfName">Name</label><input class="form-control" id="lfName" value="${esc(f.name)}"></div>
                <div class="mb-2"><label class="form-label" for="lfStatus">Status</label><select class="form-select" id="lfStatus"><option value="active">Active: save leads</option><option value="paused" ${f.status === 'paused' ? 'selected' : ''}>Paused: keep leads waiting</option></select></div>
                <div class="mb-2"><label class="form-label" for="lfPipe">Pipeline</label><select class="form-select" id="lfPipe"><option value="">Default pipeline</option>${d.pipelines.map(p => `<option value="${esc(p.id)}" ${f.pipeline_id === p.id ? 'selected' : ''}>${esc(p.name)}</option>`).join('')}</select></div>
                <p class="form-label mb-1">Custom questions → lead field</p><div data-maps>${[...map, ['', '']].map(([q, t]) => mapRow(q, t)).join('')}</div><button type="button" class="btn btn-sm btn-outline-secondary" data-map-add>Add</button>
                <div class="form-text">Standard questions (full name, email, phone number, city, company name) are saved automatically.</div>`, async () => {
                const field_mapping = Object.fromEntries([...$('soModalBody').querySelectorAll('[data-map]')].map(r => [r.querySelector('input').value.trim(), r.querySelector('select').value]).filter(([q, t]) => q && t));
                await api('/lead-forms', {method: 'PUT', body: {form_id: f.form_id, name: $('lfName').value, status: $('lfStatus').value, pipeline_id: $('lfPipe').value || null, field_mapping}});
                toast('Form saved.'); show('leadads', true);
            });
            $('soModalBody').querySelector('[data-map-add]').addEventListener('click', () => $('soModalBody').querySelector('[data-maps]').insertAdjacentHTML('beforeend', mapRow('', '')));
        }));
        el.querySelector('[data-lead-discover]')?.addEventListener('click', e => busy(e.currentTarget, async () => {
            const forms = await api('/lead-forms/discover');
            open('Lead forms on your Pages', forms.length ? `<ul class="list-group">${forms.map(f => `<li class="list-group-item small d-flex justify-content-between gap-2"><span>${esc(f.page_name || f.page_id)} · ${f.error ? `<span class="text-danger">${esc(f.error)}</span>` : `${esc(f.name)} <span class="text-muted">${esc(f.id)}</span>`}</span>${f.error ? '' : `<span><button class="btn btn-sm btn-outline-primary" data-add-form="${esc(f.id)}" data-name="${esc(f.name)}">Add</button> <button class="btn btn-sm btn-outline-secondary" data-sub-page="${esc(f.page_id)}">Receive leads</button></span>`}</li>`).join('')}</ul>` : '<p class="text-muted mb-0">No lead forms found.</p>', null);
            $('soModalBody').querySelectorAll('[data-add-form]').forEach(b => b.addEventListener('click', () => busy(b, async () => { await api('/lead-forms', {method: 'PUT', body: {form_id: b.dataset.addForm, name: b.dataset.name}}); toast('Form added.'); show('leadads', true); })));
            $('soModalBody').querySelectorAll('[data-sub-page]').forEach(b => b.addEventListener('click', () => busy(b, async () => { await api('/lead-forms/subscribe', {method: 'POST', body: {page_id: b.dataset.subPage}}); toast('The Page now sends its leads to Dhanode.'); })));
        }));
    };
    const mapRow = (q, t) => `<div class="input-group input-group-sm mb-1" data-map><input class="form-control" placeholder="Question key" value="${esc(q)}" aria-label="Question key"><select class="form-select" aria-label="Lead field"><option value="">—</option>${Object.entries(TARGETS).map(([k, l]) => `<option value="${k}" ${t === k ? 'selected' : ''}>${l}</option>`).join('')}</select></div>`;

    // ---- analytics -----------------------------------------------------------------------------
    const aRange = {range: '30d', from: '', to: '', account: ''};
    RENDER.analytics = async el => {
        if (INSIGHT_PROVIDERS.every(p => !ov.providers[p].plan?.analytics)) { el.innerHTML = empty('lock', 'Analytics are not part of your plan', 'Ask the business owner to upgrade the plan.'); return; }
        const q = p => `?provider=${p}&range=${aRange.range}${aRange.range === 'custom' ? `&from=${aRange.from}&to=${aRange.to}` : ''}${aRange.account && PROVIDER !== 'all' ? `&account=${aRange.account}` : ''}`;
        const results = await Promise.all(INSIGHT_PROVIDERS.map(p => api(`/analytics${q(p)}`).then(d => [p, d])));
        el.innerHTML = `<div class="d-flex flex-wrap gap-2 align-items-end mb-3">
            <div><label class="form-label small mb-0" for="anRange">Dates</label><select class="form-select form-select-sm" id="anRange">${[['today', 'Today'], ['7d', 'Last 7 days'], ['30d', 'Last 30 days'], ['90d', 'Last 90 days'], ['custom', 'Custom']].map(([v, l]) => `<option value="${v}" ${aRange.range === v ? 'selected' : ''}>${l}</option>`).join('')}</select></div>
            ${aRange.range === 'custom' ? `<div><label class="form-label small mb-0" for="anFrom">From</label><input type="date" class="form-control form-control-sm" id="anFrom" value="${esc(aRange.from)}"></div><div><label class="form-label small mb-0" for="anTo">To</label><input type="date" class="form-control form-control-sm" id="anTo" value="${esc(aRange.to)}"></div>` : ''}
            ${PROVIDER !== 'all' ? `<div><label class="form-label small mb-0" for="anAcct">Account</label><select class="form-select form-select-sm" id="anAcct"><option value="">All accounts</option>${accounts().map(a => `<option value="${esc(a.id)}" ${aRange.account === a.id ? 'selected' : ''}>${esc(accountLabel(a))}</option>`).join('')}</select></div>` : ''}
            <button class="btn btn-sm btn-outline-primary" data-an-apply>Apply</button><button class="btn btn-sm btn-outline-secondary ms-auto" data-an-sync><i class="bi bi-arrow-repeat"></i> Sync now</button>
            ${INSIGHT_PROVIDERS.map(p => `<button class="btn btn-sm btn-outline-secondary" data-an-csv="${p}"><i class="bi bi-download"></i> ${INSIGHT_PROVIDERS.length > 1 ? LABEL[p] + ' ' : ''}CSV</button>`).join('')}</div>
            ${results.map(([p, d]) => analyticsBlock(p, d)).join('')}`;
        el.querySelector('#anRange').addEventListener('change', e => { aRange.range = e.target.value; if (e.target.value !== 'custom') show('analytics', true); else show('analytics', true); });
        el.querySelector('[data-an-apply]').addEventListener('click', () => { aRange.from = el.querySelector('#anFrom')?.value || ''; aRange.to = el.querySelector('#anTo')?.value || ''; aRange.account = el.querySelector('#anAcct')?.value || ''; show('analytics', true); });
        el.querySelector('[data-an-sync]').addEventListener('click', e => busy(e.currentTarget, async () => {
            const out = (await Promise.all(INSIGHT_PROVIDERS.map(p => api('/analytics/sync', {method: 'POST', body: {provider: p}})))).flat();
            toast(out.map(r => r.error ? `@${r.account}: ${r.error}` : `@${r.account}: updated`).join(' · ') || 'No connected accounts.', out.some(r => r.error) ? 'warning' : 'success'); show('analytics', true);
        }));
        el.querySelectorAll('[data-an-fcsv]').forEach(b => b.addEventListener('click', () => busy(b, async () => {
            const blob = await api(`/analytics/export${q(b.dataset.anFcsv)}&report=followers`, {raw: true});
            const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = `${b.dataset.anFcsv}-followers.csv`; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 2000);
        })));
        el.querySelectorAll('[data-an-csv]').forEach(b => b.addEventListener('click', () => busy(b, async () => {
            const blob = await api(`/analytics/export${q(b.dataset.anCsv)}`, {raw: true});
            const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = `${b.dataset.anCsv}-report.csv`; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 2000);
        })));
    };
    // Follower count as a line; a day before the first reading has no point. Labelled for screen readers.
    function lineChart(points, label) {
        const known = points.filter(([, v]) => v !== null && v !== undefined);
        if (new Set(known.map(([d]) => d)).size < 2) return '';
        const values = known.map(([, v]) => v), min = Math.min(...values), max = Math.max(...values), span = Math.max(1, max - min);
        const W = 600, H = 140, step = W / Math.max(1, points.length - 1);
        let path = '', pen = false;
        points.forEach(([, v], i) => {
            if (v === null || v === undefined) { pen = false; return; }
            path += `${pen ? 'L' : 'M'}${(i * step).toFixed(1)},${(H - 10 - (v - min) * (H - 20) / span).toFixed(1)}`; pen = true;
        });
        const first = known[0], last = known[known.length - 1];
        return `<div class="d-flex justify-content-between small text-muted"><span>${esc(Number(max).toLocaleString('en-IN'))}</span><span>${esc(label)}</span></div>
            <svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" class="so-line" role="img" aria-label="${esc(label)}: ${esc(first[1])} on ${esc(first[0])}, ${esc(last[1])} on ${esc(last[0])}"><path d="${path}" fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke"/></svg>
            <div class="small text-muted">${esc(Number(min).toLocaleString('en-IN'))}</div>
            <div class="d-flex justify-content-between small text-muted border-top pt-1"><span>${esc(points[0][0])}</span><span>${esc(points[points.length - 1][0])}</span></div>`;
    }
    // New follows above the line, unfollows below it.
    function divergeChart(series) {
        const max = Math.max(1, ...series.map(x => Math.max(x.follows || 0, x.unfollows || 0)));
        return `<div class="so-diverge" role="img" aria-label="New follows and unfollows per day">${series.map(x => `<div title="${esc(x.date)}: ${x.follows === null ? 'no number' : `+${esc(x.follows)}`} / ${x.unfollows === null ? 'no number' : `-${esc(x.unfollows)}`}"><span class="up"><i style="height:${(x.follows || 0) * 100 / max}%"></i></span><span class="down"><i style="height:${(x.unfollows || 0) * 100 / max}%"></i></span></div>`).join('')}</div>`;
    }
    function followersBlock(p, g) {
        if (!g) return '';
        const t = g.total, series = g.series || [], fc = g.follow_changes;
        const change = (v, pct) => v === null || v === undefined ? num(null) : `<span class="${v > 0 ? 'text-success' : v < 0 ? 'text-danger' : ''}">${v > 0 ? '+' : ''}${esc(Number(v).toLocaleString('en-IN'))}${pct === null || pct === undefined ? '' : ` <small>(${esc(pct)}%)</small>`}</span>`;
        const hasChanges = series.some(x => x.follows !== null || x.unfollows !== null);
        return `<div class="card mb-3"><div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><h3 class="h6 mb-0">Followers</h3><button class="btn btn-sm btn-outline-secondary" data-an-fcsv="${p}"><i class="bi bi-download"></i> Followers CSV</button></div><div class="card-body">
            ${g.available ? `<div class="row g-2 small mb-2">
                <div class="col-6 col-md-3"><div class="text-muted">Followers</div><div class="fs-5">${num(t.end)}</div></div>
                <div class="col-6 col-md-3"><div class="text-muted">Change in these dates</div><div class="fs-5">${change(t.change, t.change_percent)}</div></div>
                ${fc ? `<div class="col-6 col-md-3"><div class="text-muted">New follows</div><div class="fs-5">${num(t.follows)}</div></div><div class="col-6 col-md-3"><div class="text-muted">Unfollows</div><div class="fs-5">${num(t.unfollows)}</div></div>` : ''}</div>
                ${lineChart(series.map(x => [x.date, x.followers]), 'Followers') || '<p class="small text-muted">The chart appears once Dhanode has follower counts from two different days. Counts are read when an account connects, once a day and with Sync now.</p>'}
                ${fc ? (hasChanges ? `<div class="small text-muted mt-3 mb-1">New follows (green) and unfollows (red) per day, from Instagram</div>${divergeChart(series)}` : `<p class="small text-muted mt-3 mb-0">${esc(fc.reason)}</p>`) : ''}
                <div class="table-responsive mt-3"><table class="table table-sm small mb-0"><caption class="visually-hidden">Followers per account</caption><thead><tr><th scope="col">Account</th><th scope="col">Followers</th><th scope="col">Change</th>${fc ? '<th scope="col">New follows</th><th scope="col">Unfollows</th>' : ''}<th scope="col">Counted</th></tr></thead>
                <tbody>${g.accounts.map(a => `<tr><td>${esc(accountLabel(a))}</td><td>${num(a.end ?? a.current)}</td><td>${change(a.change, a.change_percent)}</td>${fc ? `<td>${num(a.follows)}</td><td>${num(a.unfollows)}</td>` : ''}<td class="text-muted">${esc(a.note || '')}</td></tr>`).join('')}</tbody></table></div>`
            : `<div class="alert alert-light small mb-0"><strong>Not available.</strong> ${esc(g.reason)}</div>`}</div></div>`;
    }
    function analyticsBlock(p, d) {
        const pm = d.provider_metrics, totals = pm.totals || {};
        const names = Object.keys(totals);
        const trendKey = names.find(n => n === 'views') || names.find(n => n === 'reach');
        const trend = Object.entries(pm.trend || {}).map(([day, v]) => [day, v[trendKey]]).filter(([, v]) => v !== null && v !== undefined);
        const max = Math.max(1, ...trend.map(([, v]) => v));
        const topKeys = [...new Set((pm.top_posts || []).flatMap(t => Object.keys(t.metrics || {})))].slice(0, 6);
        return `<h2 class="h6 text-muted text-uppercase mt-3 mb-2"><i class="bi bi-${p}"></i> ${LABEL[p]}</h2>
            <div class="row g-3 mb-3"><div class="col-lg-4"><div class="card h-100"><div class="card-header"><h3 class="h6 mb-0">Publishing in Dhanode</h3></div><div class="card-body"><dl class="row small mb-0">
                <dt class="col-7 fw-normal">Published</dt><dd class="col-5">${num(d.local.published)}</dd><dt class="col-7 fw-normal">Failed</dt><dd class="col-5">${num(d.local.failed)}</dd>
                <dt class="col-7 fw-normal">Scheduled</dt><dd class="col-5">${num(d.local.scheduled)}</dd><dt class="col-7 fw-normal">Success rate</dt><dd class="col-5">${d.local.success_rate === null ? '<span class="text-muted">No posts yet</span>' : `${esc(d.local.success_rate)}%`}</dd>
                ${Object.entries(d.local.by_format || {}).map(([f, n]) => `<dt class="col-7 fw-normal text-muted">${esc(FORMAT_LABEL[f] || f)}</dt><dd class="col-5">${num(n)}</dd>`).join('')}</dl><p class="small text-muted mb-0 mt-2">Counted by Dhanode.</p></div></div></div>
            <div class="col-lg-8"><div class="card h-100"><div class="card-header d-flex justify-content-between"><h3 class="h6 mb-0">From ${LABEL[p]}</h3><span class="small text-muted">Last sync ${fmt(pm.last_synced_at)}</span></div><div class="card-body">
                ${pm.available ? `<div class="row g-2 small">${names.map(n => `<div class="col-6 col-md-3"><div class="text-muted">${esc(n.replaceAll('_', ' '))}</div><div class="fs-5">${num(totals[n])}</div></div>`).join('')}</div>
                    ${trend.length ? `<div class="mt-3"><div class="small text-muted mb-1">${esc(trendKey)} per day</div><div class="so-bars" role="img" aria-label="${esc(trendKey)} per day">${trend.map(([day, v]) => `<div style="height:${Math.max(2, v * 100 / max)}%" title="${esc(day)}: ${esc(v)}"></div>`).join('')}</div></div>` : '<p class="small text-muted mt-3 mb-0">No daily numbers synced for these dates yet.</p>'}`
                    : `<div class="alert alert-light small mb-0"><strong>Not available.</strong> ${esc(pm.reason)}</div>`}</div></div></div></div>
            ${followersBlock(p, d.followers_growth)}
            ${pm.available && pm.top_posts?.length ? `<div class="card mb-3"><div class="card-header"><h3 class="h6 mb-0">Top posts</h3></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Post</th>${topKeys.map(k => `<th>${esc(k)}</th>`).join('')}</tr></thead><tbody>${pm.top_posts.map(t => `<tr><td class="text-truncate" style="max-width:260px">${safeLink(t.permalink) ? `<a href="${esc(t.permalink)}" target="_blank" rel="noopener noreferrer">${esc(t.caption || 'Open')}</a>` : esc(t.caption || '')}</td>${topKeys.map(k => `<td>${num(t.metrics?.[k])}</td>`).join('')}</tr>`).join('')}</tbody></table></div></div>` : ''}
            ${d.ads ? `<div class="card mb-3"><div class="card-header"><h3 class="h6 mb-0">Meta Ads</h3></div><div class="card-body small">${d.ads.available ? `Spend ${esc(money(d.ads.spend_minor, d.ads.currency))} · ${esc(d.ads.leads ?? 'Not available')} leads · cost per lead ${d.ads.cost_per_lead_minor === null ? '<span class="text-muted">Not available</span>' : esc(money(d.ads.cost_per_lead_minor, d.ads.currency))}` : `<span class="text-muted">${esc(d.ads.reason)}</span>`}</div></div>` : ''}`;
    }

    // ---- settings ------------------------------------------------------------------------------
    RENDER.settings = async el => {
        const p = PROVIDERS[0], d = ov.providers[p];
        const s = await api(`/settings/${p}`);
        const caps = Object.entries(d.capabilities).map(([k, v]) => `<li><i class="bi bi-${v ? 'check-circle text-success' : 'dash-circle text-muted'}"></i> ${esc(k.replaceAll('_', ' '))} ${v ? '' : '<span class="text-muted">(not switched on yet)</span>'}</li>`).join('');
        el.innerHTML = `<div class="row g-4"><div class="col-lg-6"><div class="card"><div class="card-header"><h2 class="h6 mb-0">Status</h2></div><div class="card-body small">
            <p class="mb-3">${d.configured ? '<span class="badge text-bg-success">Ready</span>' : `<span class="badge text-bg-secondary">Not available yet</span> ${esc(d.setup_message)}`}</p>
            <p class="mb-1 fw-semibold">Features</p><ul class="list-unstyled mb-3">${caps}</ul>
            <p class="mb-1 fw-semibold">Your plan</p>${d.plan.has_plan === false ? '<p class="mb-0">You have no active plan. <a href="/admin/billing-credits/current-plan">Choose a plan</a></p>' : ''}<ul class="list-unstyled mb-0 ${d.plan.has_plan === false ? 'd-none' : ''}"><li>Accounts: ${esc(d.plan.accounts ?? 'Unlimited')}</li><li>Posts per month: ${esc(d.plan.monthly_posts ?? 'Unlimited')} (${esc(d.usage.monthly_posts ?? 0)} used)</li><li>Scheduled at once: ${esc(d.plan.scheduled_posts ?? 'Unlimited')}</li>${p === 'instagram' ? `<li>AI replies per month: ${esc(d.plan.monthly_ai_replies ?? 'Unlimited')} (${esc(d.usage.monthly_ai_replies ?? 0)} used)</li>` : ''}</ul>
        </div></div></div><div class="col-lg-6">${p === 'threads' ? `<form class="card" data-th-form><div class="card-header"><h2 class="h6 mb-0">Threads defaults</h2></div><div class="card-body"><fieldset ${can('manage') ? '' : 'disabled'}>
            <label class="form-label" for="thReply">Who can reply to new threads</label><select class="form-select mb-3" id="thReply">${['everyone', 'accounts_you_follow', 'mentioned_only', 'followers_only'].map(v => `<option value="${v}" ${s.default_reply_control === v ? 'selected' : ''}>${v.replaceAll('_', ' ')}</option>`).join('')}</select>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="thAi" ${s.reply_ai_suggestions ? 'checked' : ''}><label class="form-check-label" for="thAi">Offer AI reply suggestions</label></div></fieldset></div>
            ${can('manage') ? '<div class="card-footer"><button class="btn btn-primary so-brand">Save</button></div>' : ''}</form>`
            : `<div class="card"><div class="card-body small"><p>Message and comment automation is set in <button class="btn btn-link btn-sm p-0" data-so-goto="automation">AI Automation</button>.</p><p class="mb-0 text-muted">Messages and comments arrive through Meta webhooks. Disconnecting an account stops publishing and answering through it straight away.</p></div></div>`}</div></div>`;
        el.querySelector('[data-th-form]')?.addEventListener('submit', e => { e.preventDefault(); busy(e.submitter, async () => { await api('/settings/threads', {method: 'PUT', body: {default_reply_control: el.querySelector('#thReply').value, reply_ai_suggestions: el.querySelector('#thAi').checked}}); toast('Saved.'); }); });
    };

    // ---- start ---------------------------------------------------------------------------------
    // If the first load fails, the open section shows the error with a "Try again" that runs this again.
    async function boot() {
        try { await loadOverview(); } catch (error) {
            const el = panel(activeTab());
            if (el) { el.innerHTML = errorBox(error, 'boot'); delete el.dataset.ready; } else notice(esc(error.message), 'danger');
            return;
        }
        const result = ['connected', 'cancelled', 'error'].includes(root.dataset.result) ? root.dataset.result : null;
        if (result) { toast(root.dataset.message || (result === 'connected' ? 'Connected.' : 'Not connected.'), result === 'connected' ? 'success' : result === 'cancelled' ? 'info' : 'danger'); history.replaceState(null, '', location.pathname); }
        const want = root.dataset.tab && RENDER[root.dataset.tab] && panel(root.dataset.tab) ? root.dataset.tab : (result ? 'accounts' : null);
        if (root.dataset.conversation) convo = {id: root.dataset.conversation};
        if (want && panel(want)) goto(want);
        show(activeTab());
    }
    boot();
});
