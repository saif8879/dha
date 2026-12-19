// AI Calling workspace: overview, AI script & voice studio, campaigns (wizard, detail, insights), live monitor,
// call history and the do-not-call list. Talks to /api/v1/businesses/{id}/voice-calling with the web session.
document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('#voiceWorkspace');
    if (!root) return;
    const $ = id => document.getElementById(id);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const base = `/api/v1/businesses/${encodeURIComponent(root.dataset.business)}/voice-calling`;
    const headers = {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Business-Id': root.dataset.business, 'X-Requested-With': 'XMLHttpRequest'};
    if (root.dataset.branch) headers['X-Branch-Id'] = root.dataset.branch;
    const KEEP = Symbol('keep-open');
    const state = {overview: null, studio: null, templates: [], campaigns: [], pages: {campaigns: 1, history: 1, dnc: 1, recipients: 1, batches: 1}, loaded: {}, live: {timer: null, socket: null}, detail: null, wizard: null};
    const STATUS_TONE = {ready: 'is-ok', approved: 'is-ok', submitted: 'is-ok', reported: 'is-ok', accepted: 'is-info', queued: 'is-info', submitting: 'is-info', scheduled: 'is-info', registering: 'is-info', pending_review: 'is-warn', needs_review: 'is-warn', unknown: 'is-warn', rejected: 'is-bad', failed: 'is-bad', cancelled: '', skipped: '', draft: ''};
    const STATUS_LABEL = {ended: 'Ended', pending_review: 'Awaiting review', needs_review: 'Needs review', ready: 'Ready to call', draft: 'Draft', registering: 'Registering', accepted: 'Calling', reported: 'Reported', unknown: 'Unconfirmed', skipped: 'Skipped (do not call)', submitting: 'Sending', queued: 'Queued', scheduled: 'Scheduled', submitted: 'Sent', cancelled: 'Cancelled', failed: 'Failed', approved: 'Approved', rejected: 'Rejected'};
    const OUTCOME_TONE = {interested: 'is-ok', callback: 'is-info', answered: 'is-ok', opt_out: 'is-bad', not_answered: 'is-warn', failed: 'is-bad'};
    const OUTCOME_COLOR = {interested: 'var(--mkt-ok)', callback: 'var(--mkt-info)', answered: 'var(--mkt-accent)', opt_out: 'var(--mkt-bad)', not_answered: 'var(--mkt-warn)', failed: 'var(--mkt-neutral)'};
    const KEYS = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '*', '#'];
    const KEY_OUTCOME_LABEL = {interested: 'Interested', callback: 'Wants a call back', opt_out: 'Do not call again', answered: 'Just confirms'};

    // ---- HTTP -------------------------------------------------------------------------------------------
    async function api(path, data, raw = false) {
        const multipart = data instanceof FormData;
        const response = await fetch(base + path, {credentials: 'same-origin', method: data === undefined ? 'GET' : 'POST',
            headers: {...headers, ...(data && !multipart ? {'Content-Type': 'application/json'} : {})}, body: data === undefined ? undefined : multipart ? data : JSON.stringify(data)});
        if (raw && response.ok) return response.blob();
        const result = await response.json().catch(() => ({}));
        if (!response.ok || result.success === false) {
            throw new Error(Object.values(result.errors || result.error?.fields || {}).flat().join(' ') || result.message || `Request failed (${response.status})`);
        }
        return result.data;
    }
    const query = params => {
        const search = new URLSearchParams();
        Object.entries(params).forEach(([key, value]) => {
            if (Array.isArray(value)) value.forEach(v => search.append(`${key}[]`, v));
            else if (value !== undefined && value !== null && value !== '') search.set(key, value);
        });
        return search.toString();
    };

    // ---- Small view helpers ---------------------------------------------------------------------------------
    const notice = (message, tone = 'is-info') => { $('voiceNotice').innerHTML = message ? callout(esc(message), tone) : ''; };
    const callout = (html, tone = '', extra = '') => `<div class="mkt-callout ${tone} ${extra}"><i class="bi bi-${({'is-warn': 'exclamation-triangle', 'is-bad': 'x-circle', 'is-ok': 'check-circle'})[tone] || 'info-circle'}" aria-hidden="true"></i><div class="flex-grow-1 vc-min0">${html}</div></div>`;
    const pill = status => `<span class="mkt-status ${STATUS_TONE[status] ?? ''}">${esc(STATUS_LABEL[status] || status || '—')}</span>`;
    const outcomePill = (outcome, label) => outcome ? `<span class="mkt-status ${OUTCOME_TONE[outcome] ?? ''}">${esc(label || state.overview?.outcome_labels?.[outcome] || outcome)}</span>` : '<span class="mkt-status is-plain">Awaiting report</span>';
    const kpi = (label, value, hint = '', icon = '') => `<div class="mkt-kpi"><p class="mkt-kpi-label">${icon ? `<i class="bi bi-${icon}" aria-hidden="true"></i> ` : ''}${label}</p><p class="mkt-kpi-value">${value}</p>${hint ? `<p class="mkt-kpi-hint">${hint}</p>` : ''}</div>`;
    const num = n => Number(n ?? 0).toLocaleString('en-IN');
    // Times: the API returns "Y-m-d H:i:s" in the server's timezone (no offset) or ISO strings with one. Everything is shown in India time.
    const SHOW_TZ = 'Asia/Kolkata';
    const tzOffset = (tz, utcMs) => {
        const parts = new Intl.DateTimeFormat('en-US', {timeZone: tz, hourCycle: 'h23', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit'}).formatToParts(new Date(utcMs));
        const get = type => Number(parts.find(p => p.type === type).value);
        return Date.UTC(get('year'), get('month') - 1, get('day'), get('hour') % 24, get('minute'), get('second')) - utcMs;
    };
    const parseTime = value => {
        const text = String(value).trim();
        if (/(?:[zZ]|[+-]\d{2}:?\d{2})$/.test(text)) return new Date(text);
        const m = text.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/);
        if (!m) return new Date(NaN);
        const guess = Date.UTC(+m[1], m[2] - 1, +m[3], +(m[4] || 0), +(m[5] || 0), +(m[6] || 0));
        const tz = state.overview?.app_timezone || 'UTC';
        try { return new Date(guess - tzOffset(tz, guess - tzOffset(tz, guess))); } catch { return new Date(guess); }
    };
    const fmt = value => {
        if (!value) return '—';
        const d = parseTime(value);
        return isNaN(d) ? esc(value) : d.toLocaleString('en-IN', {timeZone: SHOW_TZ, day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit'});
    };
    // A Date as the value of a datetime-local input, in India time.
    const inputValue = date => {
        const shifted = new Date(date.getTime() + tzOffset(SHOW_TZ, date.getTime()));
        return shifted.toISOString().slice(0, 16);
    };
    const fmtDate = value => value ? new Date(value + 'T00:00').toLocaleDateString('en-IN', {day: 'numeric', month: 'short', year: 'numeric'}) : '—';
    const empty = (title, text, icon = 'telephone-outbound', action = '') => `<div class="mkt-empty"><span class="mkt-empty-icon"><i class="bi bi-${icon}" aria-hidden="true"></i></span><p class="mkt-empty-title">${title}</p><p class="mkt-empty-text">${text}</p>${action}</div>`;
    const pager = (page, type) => page.last_page > 1 ? `<div class="mkt-panel-foot"><span class="small mkt-muted">Showing ${page.from ?? 0}–${page.to ?? 0} of ${num(page.total)}</span><div class="mkt-grow"></div><button type="button" class="btn btn-sm btn-outline-secondary" data-voice-action="page-${type}" data-id="${page.current_page - 1}" ${page.prev_page_url ? '' : 'disabled'}>Previous</button><span class="small align-self-center">Page ${page.current_page}</span><button type="button" class="btn btn-sm btn-outline-secondary" data-voice-action="page-${type}" data-id="${page.current_page + 1}" ${page.next_page_url ? '' : 'disabled'}>Next</button></div>` : '';
    const table = (headings, rows, page, type, emptyHtml) => `<div class="mkt-panel">${rows.length ? `<div class="table-responsive"><table class="table mkt-table"><thead><tr>${headings.map(h => `<th scope="col">${h}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table></div>` : emptyHtml}${page ? pager(page, type) : ''}</div>`;
    const can = action => !!state.overview?.[`can_${action}`];
    const field = (label, name, type = 'text', extra = '', help = '') => `<div class="mb-3"><label class="form-label" for="vm-${name}">${label}</label><input id="vm-${name}" name="${name}" type="${type}" class="form-control" ${extra}>${help ? `<div class="form-text">${help}</div>` : ''}</div>`;
    const area = (label, name, extra = '', help = '', value = '') => `<div class="mb-3"><label class="form-label" for="vm-${name}">${label}</label><textarea id="vm-${name}" name="${name}" class="form-control" rows="4" ${extra}>${esc(value)}</textarea>${help ? `<div class="form-text">${help}</div>` : ''}</div>`;
    const select = (label, name, options, extra = '', help = '') => `<div class="mb-3"><label class="form-label" for="vm-${name}">${label}</label><select id="vm-${name}" name="${name}" class="form-select" ${extra}>${options}</select>${help ? `<div class="form-text">${help}</div>` : ''}</div>`;
    const setCount = (key, value) => { const badge = root.querySelector(`[data-voice-count="${key}"]`); if (!badge) return; badge.textContent = value; badge.classList.toggle('d-none', !value); };

    // ---- Keypress editor (studio and campaign wizard) -------------------------------------------------------
    function keyEditor(container, actions) {
        const rows = (actions && actions.length ? actions : (state.studio?.default_key_actions || [])).map(a => ({...a}));
        const render = () => {
            container.innerHTML = rows.map((a, i) => `<div class="vc-key" data-key-row="${i}">
                <select class="form-select form-select-sm" data-key-field="key" aria-label="Key">${KEYS.map(k => `<option value="${k}" ${k === a.key ? 'selected' : ''}>Press ${k}</option>`).join('')}</select>
                <input class="form-control form-control-sm" data-key-field="label" maxlength="40" value="${esc(a.label)}" aria-label="What this key means to the listener" placeholder="What it means">
                <select class="form-select form-select-sm" data-key-field="outcome" aria-label="Outcome">${Object.entries(KEY_OUTCOME_LABEL).map(([v, l]) => `<option value="${v}" ${v === a.outcome ? 'selected' : ''}>${l}</option>`).join('')}</select>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-key-remove="${i}" aria-label="Remove this key" ${rows.length === 1 ? 'disabled' : ''}><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>`).join('') + (rows.length < 6 ? `<div><button type="button" class="btn btn-sm btn-link px-0" data-key-add><i class="bi bi-plus-lg" aria-hidden="true"></i> Add a key</button></div>` : '');
        };
        container.onclick = event => {
            const remove = event.target.closest('[data-key-remove]');
            if (remove) { read(); rows.splice(Number(remove.dataset.keyRemove), 1); render(); return; }
            if (event.target.closest('[data-key-add]')) { read(); const used = rows.map(r => r.key); rows.push({key: KEYS.find(k => !used.includes(k)) || '0', label: '', outcome: 'answered'}); render(); }
        };
        const read = () => container.querySelectorAll('[data-key-row]').forEach((row, i) => {
            if (!rows[i]) return;
            row.querySelectorAll('[data-key-field]').forEach(input => { rows[i][input.dataset.keyField] = input.value; });
        });
        render();
        return () => { read(); return rows.map(r => ({key: r.key, label: r.label.trim() || KEY_OUTCOME_LABEL[r.outcome], outcome: r.outcome})); };
    }

    // ---- Tabs ----------------------------------------------------------------------------------------------
    const loaders = {overview: loadOverview, studio: loadStudio, campaigns: loadCampaigns, live: loadLive, history: loadHistory, dnc: loadDnc};
    function activeTab() { return root.querySelector('[data-voice-tab].active')?.dataset.voiceTab || 'overview'; }
    function show(key) {
        const button = root.querySelector(`[data-voice-tab="${key}"]`);
        if (button) bootstrap.Tab.getOrCreateInstance(button).show();
    }
    root.querySelectorAll('[data-voice-tab]').forEach(button => button.addEventListener('shown.bs.tab', () => {
        const key = button.dataset.voiceTab;
        history.replaceState(null, '', `#${key}`);
        run(() => loaders[key](true));
        if (key !== 'live') stopLivePolling();
    }));
    async function run(work) { try { await work(); } catch (error) { notice(error.message, 'is-bad'); } }

    // ---- Overview -------------------------------------------------------------------------------------------
    async function loadOverview() {
        try {
            state.overview = await api('');
        } catch (error) {
            $('voiceStats').innerHTML = '<p class="p-3 mkt-muted mb-0">AI Calling figures could not be loaded. Press Refresh to try again.</p>';
            throw error;
        } finally { $('voiceStats').setAttribute('aria-busy', 'false'); }
        const ov = state.overview, s = ov.stats;
        document.querySelectorAll('[data-voice-action="create"],[data-voice-action="goto"][data-id="studio"]').forEach(b => { b.disabled = !ov.can_manage; });
        root.querySelectorAll('[data-voice-max-seconds]').forEach(el => { el.textContent = ov.max_audio_seconds; });
        const setup = [];
        if (!ov.configured) setup.push(callout('<strong>Live calling is paused.</strong> Ask your administrator to finish the calling provider setup (username, push URL and report callback). You can still write scripts, record voices and prepare campaigns.', 'is-warn'));
        if (!ov.ai.script && !ov.ai.voice) setup.push(callout('<strong>No AI provider is configured</strong>, so scripts must be typed and recordings uploaded. Once an AI key is added, the studio writes scripts and records the voice.', 'is-warn'));
        else if (!ov.ai.voice) setup.push(callout('AI script writing is on; <strong>AI voice is off</strong> (no text-to-speech key). Upload your own recordings for now.', ''));
        if (s.needs_review) setup.push(callout(`<strong>${num(s.needs_review)} call(s) need a check:</strong> the provider did not confirm them. Support should verify before anything is sent again.`, 'is-bad'));
        if (s.scheduled) setup.push(callout(`<strong>${num(s.scheduled)} scheduled send(s)</strong> are waiting for their time. See them on the Live Monitor.`, ''));
        $('voiceSetup').innerHTML = setup.join('');
        const rate = s.reported ? Math.round(s.answered * 100 / s.reported) : null;
        $('voiceStats').innerHTML = [
            kpi('Calls made', num(s.recipients), `${num(s.today_calls)} today`, 'telephone-outbound'),
            kpi('Answered', num(s.answered), rate === null ? 'No reports yet' : `${rate}% of reported calls`, 'telephone-inbound'),
            kpi('Interested', num(s.interested), 'Pressed the interested key', 'hand-thumbs-up'),
            kpi('Want a call back', num(s.callbacks), 'Follow up from Call History', 'telephone-forward'),
            kpi('In progress', num(s.in_queue + s.awaiting_report), `${num(s.awaiting_report)} waiting for the provider`, 'hourglass-split'),
            kpi('Active campaigns', num(s.active_campaigns), `${num(s.campaigns)} in all`, 'megaphone'),
            kpi('Retries', num(s.retries), 'Automatic second attempts', 'arrow-repeat'),
            kpi('Do not call', num(s.do_not_call), `${num(s.opt_outs)} asked by keypress`, 'telephone-x'),
        ].join('');
        setCount('live', s.in_queue + s.awaiting_report);
        setCount('dnc', s.do_not_call);
        renderDaily(ov.daily);
        renderOutcomes(ov.outcome_breakdown, s.reported);
        const recent = await api(`/campaigns?${query({page: 1})}`);
        $('voiceRecentCampaigns').innerHTML = recent.data.length
            ? `<ul class="mkt-rows">${recent.data.slice(0, 5).map(campaignRow).join('')}</ul>`
            : empty('No campaigns yet', 'Write a script in the studio, record it and create your first campaign.', 'megaphone', ov.can_manage ? '<button type="button" class="btn btn-primary btn-sm" data-voice-action="goto" data-id="studio">Open the studio</button>' : '');
    }
    function renderDaily(days) {
        const max = Math.max(1, ...days.map(d => d.calls));
        $('voiceDaily').innerHTML = days.some(d => d.calls)
            ? `<div class="mkt-bars" role="img" aria-label="Calls per day"> ${days.map(d => `<div class="mkt-bar vc-calls" style="height:${Math.max(d.calls ? 2 : 0, Math.round(d.calls * 100 / max))}%" title="${esc(fmtDate(d.date))}: ${d.calls} call(s), ${d.answered} answered"><span class="vc-answered" style="height:${d.calls ? Math.round(d.answered * 100 / d.calls) : 0}%"></span></div>`).join('')}</div>
               <div class="mkt-axis" aria-hidden="true"><span>${esc(fmtDate(days[0].date))}</span><span>Most in a day: ${max}</span><span>${esc(fmtDate(days[days.length - 1].date))}</span></div>
               <div class="vc-bars-legend"><span><i style="background:rgb(var(--mkt-accent-rgb) / 35%)"></i>Calls</span><span><i style="background:var(--mkt-ok)"></i>Answered</span></div>`
            : empty('No calls in the last 14 days', 'Daily calls and answers appear here once a campaign has run.', 'bar-chart');
    }
    function renderOutcomes(rows, total) {
        if (!total) { $('voiceOutcomes').innerHTML = empty('No reports yet', 'Outcomes show what people did: pressed a key, answered, or did not pick up.', 'pie-chart'); return; }
        const labels = state.overview.outcome_labels;
        $('voiceOutcomes').innerHTML = Object.keys(labels).map(key => {
            const count = Number(rows.find(r => r.outcome === key)?.total || 0);
            return `<div class="vc-outcome"><span>${esc(labels[key])}</span><div class="mkt-meter" style="--c:${OUTCOME_COLOR[key]}"><span style="width:${Math.round(count * 100 / total)}%"></span></div><strong class="mkt-num">${num(count)}</strong></div>`;
        }).join('');
    }

    // ---- Studio -------------------------------------------------------------------------------------------------
    let readStudioKeys = () => [];
    async function loadStudio() {
        if (!state.studio) {
            state.studio = await api('/voices');
            const st = state.studio;
            $('vsGoal').innerHTML = st.goals.map(g => `<option value="${esc(g.code)}">${esc(g.label)}</option>`).join('');
            $('vsLanguage').innerHTML = st.languages.map(l => `<option value="${esc(l.code)}">${esc(l.label)}</option>`).join('');
            $('vsTone').innerHTML = st.tones.map(t => `<option value="${esc(t.code)}">${esc(t.label)}</option>`).join('');
            $('voiceVoice').innerHTML = st.voices.length ? st.voices.map(v => `<option value="${esc(v.id)}" ${v.id === st.default_voice ? 'selected' : ''}>${esc(v.label)}</option>`).join('') : '<option value="">AI voice not configured</option>';
            readStudioKeys = keyEditor($('voiceKeyActions'), st.default_key_actions);
            $('voiceDraftHint').textContent = st.script_ai ? `About ${Math.floor(st.max_audio_seconds * 2.1) - 8} words fit in ${st.max_audio_seconds} seconds.` : 'AI script writing is not configured on this server. Type the script below.';
            $('voiceDraftBtn').disabled = !st.script_ai || !can('manage');
            $('voiceRecordBtn').disabled = !st.voice_ai || !can('manage');
            $('voiceRecordHint').textContent = st.voice_ai ? `Voice by ${st.provider === 'openai' ? 'OpenAI' : 'Gemini'} (${st.model}). Recordings up to ${st.max_audio_seconds} seconds.` : 'AI voice is not configured on this server. Upload a recording below.';
            const notices = [];
            if (!can('manage')) notices.push(callout('Your role can listen to recordings but not create them.', ''));
            $('voiceStudioNotice').innerHTML = notices.join('');
            $('vsKeypress').addEventListener('change', () => { $('voiceKeyActions').hidden = !$('vsKeypress').checked; $('voiceFollowUpWrap').hidden = !$('vsKeypress').checked; });
            $('voiceScriptText').addEventListener('input', scriptMeta);
        }
        await loadTemplates();
    }
    function scriptMeta(estimate) {
        const words = ($('voiceScriptText').value.trim().match(/\S+/g) || []).length;
        const seconds = typeof estimate === 'number' ? estimate : Math.ceil(words / 2.1);
        const max = state.studio?.max_audio_seconds || 30;
        $('voiceScriptMeta').innerHTML = words ? `${words} words · about ${seconds}s${seconds > max ? ' <span class="text-danger">· too long</span>' : ''}` : '';
    }
    $('voiceScriptForm').addEventListener('submit', event => {
        event.preventDefault();
        const button = $('voiceDraftBtn');
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Writing…';
        run(async () => {
            const payload = {goal: $('vsGoal').value, details: $('vsDetails').value.trim(), language: $('vsLanguage').value, tone: $('vsTone').value, keypress: $('vsKeypress').checked, key_actions: $('vsKeypress').checked ? readStudioKeys() : []};
            if (payload.details.length < 10) throw new Error('Tell the AI a little more about the call (at least 10 characters).');
            const draft = await api('/scripts/draft', payload);
            $('voiceScriptText').value = draft.script;
            $('voiceFollowUpText').value = draft.follow_up_script || '';
            if (!$('voiceTemplateName').value) $('voiceTemplateName').value = draft.title;
            scriptMeta(draft.estimated_seconds);
            $('voiceScriptText').focus();
            notice('Script drafted. Read it, change anything you like, then record it.', 'is-ok');
        }).finally(() => { button.disabled = !state.studio?.script_ai || !can('manage'); button.innerHTML = '<i class="bi bi-stars" aria-hidden="true"></i> Write with AI'; });
    });
    $('voiceRecordForm').addEventListener('submit', event => {
        event.preventDefault();
        const button = $('voiceRecordBtn');
        const script = $('voiceScriptText').value.trim(), followUp = $('vsKeypress').checked ? $('voiceFollowUpText').value.trim() : '', name = $('voiceTemplateName').value.trim();
        run(async () => {
            if (!name) throw new Error('Give the recording a name.');
            if (script.length < 5) throw new Error('Write the main message first.');
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Recording…';
            const payload = {name, script, voice: $('voiceVoice').value, language: $('vsLanguage').value};
            const main = await api('/templates/generate', payload);
            let message = `Recorded "${name}" (${main.duration_seconds}s). It is waiting for workspace review.`;
            if (followUp) {
                const second = await api('/templates/generate', {...payload, name: `${name} · follow-up`, script: followUp});
                message += ` The follow-up (${second.duration_seconds}s) is waiting too.`;
            }
            notice(message, 'is-ok');
            await loadTemplates();
        }).finally(() => { button.disabled = !state.studio?.voice_ai || !can('manage'); button.innerHTML = '<i class="bi bi-soundwave" aria-hidden="true"></i> Record with AI'; });
    });
    $('voiceUploadForm').addEventListener('submit', event => {
        event.preventDefault();
        const form = event.currentTarget;
        run(async () => {
            if (!form.name.value.trim() || !form.audio.files[0]) throw new Error('Name the recording and choose an MP3 or WAV file.');
            await api('/templates', new FormData(form));
            form.reset();
            notice('Recording uploaded. It is waiting for workspace review.', 'is-ok');
            await loadTemplates();
        });
    });
    async function loadTemplates() {
        const all = [];
        let next = 1;
        do { const page = await api(`/templates?page=${next}`); all.push(...page.data); next = page.next_page_url && next < 10 ? next + 1 : 0; } while (next);
        state.templates = all;
        $('voiceTemplateRows').innerHTML = all.length ? `<ul class="mkt-rows">${all.map(t => `<li class="mkt-row flex-wrap">
            <div class="mkt-row-main"><span class="mkt-row-title">${esc(t.name)}</span><p class="mkt-row-meta">${pill(t.status)}<span>${esc(Number(t.duration_seconds).toFixed(1))}s</span><span>${t.source === 'ai_voice' ? `<i class="bi bi-stars" aria-hidden="true"></i> AI voice${t.voice ? ` · ${esc(t.voice)}` : ''}` : '<i class="bi bi-upload" aria-hidden="true"></i> Uploaded'}</span>${t.language ? `<span>${esc(state.studio?.languages.find(l => l.code === t.language)?.label || t.language)}</span>` : ''}</p>${t.review_note ? `<p class="mkt-row-meta">Note: ${esc(t.review_note)}</p>` : ''}${t.script ? `<details class="small mt-1"><summary class="mkt-muted">Script</summary><p class="mb-0 mt-1">${esc(t.script)}</p></details>` : ''}</div>
            <div class="d-flex flex-wrap gap-2 align-items-center w-100 mt-2"><audio controls preload="none" class="vc-audio" src="${esc(t.audio_url)}"></audio>${can('approve') && t.status === 'pending_review' ? `<button type="button" class="btn btn-sm btn-outline-primary" data-voice-action="review" data-id="${esc(t.public_id)}">Review</button>` : ''}${can('manage') && t.status === 'approved' ? `<button type="button" class="btn btn-sm btn-primary" data-voice-action="create" data-id="${esc(t.public_id)}">Use in campaign</button>` : ''}</div>
        </li>`).join('')}</ul>` : empty('No recordings yet', 'Write a script and record it with the AI voice, or upload an MP3/WAV.', 'mic');
        setCount('studio', all.filter(t => t.status === 'pending_review').length);
    }

    // ---- Campaigns ---------------------------------------------------------------------------------------------
    function campaignRow(c) {
        const k = c.counts;
        const rate = k.reported ? Math.round(k.answered * 100 / k.reported) : null;
        return `<li class="mkt-row flex-wrap">
            <div class="mkt-row-main"><button type="button" class="btn btn-link p-0 mkt-row-title text-start" data-voice-action="detail" data-id="${esc(c.public_id)}">${esc(c.name)}</button>
            <p class="mkt-row-meta">${pill(c.expired && c.status === 'ready' ? 'ended' : c.status)}<span><i class="bi bi-calendar3" aria-hidden="true"></i> ${esc(fmtDate(c.start_date))} → ${esc(fmtDate(c.end_date))} · ${esc(String(c.start_time).slice(0, 5))} IST</span>${c.is_dtmf ? '<span><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> Keypress</span>' : ''}${c.retry_max_attempts > 1 ? `<span><i class="bi bi-arrow-repeat" aria-hidden="true"></i> ${c.retry_max_attempts} attempts</span>` : ''}${k.scheduled_batches ? `<span><i class="bi bi-clock" aria-hidden="true"></i> ${k.scheduled_batches} scheduled</span>` : ''}</p>
            ${c.error ? `<p class="mkt-row-meta text-danger">${esc(c.error)}</p>` : ''}</div>
            <div class="mkt-row-side flex-wrap"><span class="mkt-num"><strong>${num(k.recipients)}</strong> calls</span><span class="mkt-num"><strong>${num(k.answered)}</strong> answered${rate !== null ? ` (${rate}%)` : ''}</span><span class="mkt-num"><strong>${num(k.interested)}</strong> interested</span></div>
            <div class="d-flex flex-wrap gap-2 w-100 mt-1">${campaignActions(c)}</div></li>`;
    }
    function campaignActions(c) {
        const ov = state.overview || {};
        const buttons = [];
        if (can('manage') && c.status === 'draft') buttons.push(`<button type="button" class="btn btn-sm btn-primary" data-voice-action="register" data-id="${esc(c.public_id)}" ${ov.configured ? '' : 'disabled title="Provider setup incomplete"'}><i class="bi bi-cloud-upload" aria-hidden="true"></i> Register with provider</button>`);
        if (can('manage') && c.status === 'ready' && !c.expired) buttons.push(`<button type="button" class="btn btn-sm btn-primary" data-voice-action="send" data-id="${esc(c.public_id)}" ${ov.configured ? '' : 'disabled'}><i class="bi bi-telephone-outbound" aria-hidden="true"></i> Send calls</button>`);
        buttons.push(`<button type="button" class="btn btn-sm btn-outline-secondary" data-voice-action="detail" data-id="${esc(c.public_id)}">Details &amp; results</button>`);
        if (can('manage') && c.counts.reported) buttons.push(`<button type="button" class="btn btn-sm btn-outline-primary" data-voice-action="insights" data-id="${esc(c.public_id)}"><i class="bi bi-stars" aria-hidden="true"></i> ${c.has_insights ? 'Refresh AI insights' : 'AI insights'}</button>`);
        return buttons.join('');
    }
    async function loadCampaigns(reset = false) {
        if (reset) state.pages.campaigns = 1;
        const page = await api(`/campaigns?${query({page: state.pages.campaigns, q: $('voiceCampaignSearch').value.trim(), status: $('voiceCampaignStatus').value})}`);
        state.campaigns = page.data;
        $('voiceCampaignRows').innerHTML = page.data.length
            ? `<div class="mkt-panel"><ul class="mkt-rows">${page.data.map(campaignRow).join('')}</ul>${pager(page, 'campaigns')}</div>`
            : empty('No campaigns found', 'Create a campaign from an approved recording to start calling.', 'megaphone', can('manage') ? '<button type="button" class="btn btn-primary btn-sm" data-voice-action="create">New campaign</button>' : '');
        setCount('campaigns', page.data.filter(c => c.status === 'ready' && !c.expired).length);
    }
    let searchTimer;
    $('voiceCampaignSearch').addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(() => run(() => loadCampaigns(true)), 300); });
    $('voiceCampaignStatus').addEventListener('change', () => run(() => loadCampaigns(true)));

    // ---- Modal ---------------------------------------------------------------------------------------------------
    const modal = new bootstrap.Modal($('voiceModal'), {backdrop: 'static'});
    let saving = false, action = null;
    $('voiceModal').addEventListener('hide.bs.modal', e => { if (saving) e.preventDefault(); });
    $('voiceModal').addEventListener('hidden.bs.modal', () => { $('voiceModalFields').innerHTML = ''; action = null; });
    function open(title, html, submit, {label = 'Save', size = 'modal-lg'} = {}) {
        $('voiceModalDialog').className = `modal-dialog ${size} modal-dialog-scrollable`;
        $('voiceModalTitle').textContent = title;
        $('voiceModalFields').innerHTML = html;
        $('voiceModalError').textContent = '';
        $('voiceModalSave').textContent = label;
        $('voiceModalSave').hidden = !submit;
        action = submit;
        modal.show();
    }
    $('voiceModalForm').addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || !action) return;
        saving = true;
        $('voiceModalError').textContent = '';
        $('voiceModalSave').disabled = true;
        try {
            const result = await action(new FormData(event.currentTarget));
            saving = false;
            if (result === KEEP) return;
            modal.hide();
            await refresh();
        } catch (error) { $('voiceModalError').textContent = error.message; }
        finally { saving = false; $('voiceModalSave').disabled = false; }
    });

    // ---- Campaign wizard -------------------------------------------------------------------------------------------
    async function createCampaign(templateId) {
        if (!state.studio) state.studio = await api('/voices');
        if (!state.templates.length) await loadTemplates();
        const approved = state.templates.filter(t => t.status === 'approved');
        if (!approved.length) throw new Error('You need an approved recording first. Record one in the studio and have it reviewed.');
        const option = (t, selected) => `<option value="${esc(t.public_id)}" ${selected ? 'selected' : ''}>${esc(t.name)} · ${Number(t.duration_seconds).toFixed(1)}s${t.language ? ` · ${esc(t.language)}` : ''}</option>`;
        const today = new Date().toISOString().slice(0, 10);
        const w = state.wizard = {step: 0, keys: null, data: {}};
        const stepper = () => `<ol class="mkt-stepper vc-stepper-wrap">${['Message', 'Schedule & retries', 'Review'].map((label, i) => `<li class="mkt-step ${i < w.step ? 'is-done' : i === w.step ? 'is-current' : ''}"><span class="mkt-step-dot"></span>${label}</li>`).join('')}</ol>`;
        const html = `${stepper()}
            <div class="vc-step-pane" data-step="0">
                ${field('Campaign name', 'name', 'text', 'required maxlength="120" placeholder="Diwali offer · October"')}
                <div class="row"><div class="col-md-6">${select('Goal', 'goal', '<option value="">Not set</option>' + state.studio.goals.map(g => `<option value="${esc(g.code)}">${esc(g.label)}</option>`).join(''))}</div>
                <div class="col-md-6">${select('Recording everyone hears', 'template_id', approved.map(t => option(t, t.public_id === templateId)).join(''), 'required')}</div></div>
                <div id="vmTemplatePreview" class="mb-3"></div>
                <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="vm-is_dtmf" name="is_dtmf" checked><label class="form-check-label" for="vm-is_dtmf">Capture a keypress and record what each key means</label></div>
                <div id="vmDtmf"><div class="vc-keys mb-3" id="vmKeys"></div>
                ${select('Follow-up recording after a keypress (optional)', 'submenu_template_id', '<option value="">None</option>' + approved.map(t => option(t, false)).join(''), '', 'Played right after the listener presses a key, for example a thank-you.')}</div>
                ${area('Notes for your team (optional)', 'description', 'rows="2" maxlength="1000"')}
            </div>
            <div class="vc-step-pane" data-step="1" hidden>
                <div class="row"><div class="col-md-4">${field('Start date · IST', 'start_date', 'date', `required min="${today}" value="${today}"`)}</div><div class="col-md-4">${field('End date · IST', 'end_date', 'date', `required min="${today}" value="${today}"`)}</div><div class="col-md-4">${field('Start time · IST', 'start_time', 'time', 'required value="10:00"', 'The provider calls from this time on each day.')}</div></div>
                <div class="row"><div class="col-md-6">${select('Attempts per number', 'retry_max_attempts', [1, 2, 3].filter(n => n <= (state.overview?.retry_max_attempts || 3)).map(n => `<option value="${n}" ${n === 2 ? 'selected' : ''}>${n === 1 ? 'Call once, no retry' : `${n} attempts (${n - 1} ${n - 1 === 1 ? 'retry' : 'retries'})`}</option>`).join(''), '', 'Not-answered calls are tried again automatically, never after the end date.')}</div>
                <div class="col-md-6">${select('Wait before a retry', 'retry_after_minutes', [[30, '30 minutes'], [60, '1 hour'], [120, '2 hours'], [240, '4 hours'], [1440, 'Next day']].map(([v, l]) => `<option value="${v}" ${v === 120 ? 'selected' : ''}>${l}</option>`).join(''))}</div></div>
                <details class="small"><summary class="mkt-muted">Advanced: extra parameters returned in every report</summary>${area('JSON object, for example {"source":"dhanode"}', 'additional_params', 'rows="2"')}</details>
            </div>
            <div class="vc-step-pane" data-step="2" hidden><div id="vmReview"></div></div>`;
        const payload = () => {
            const form = $('voiceModalForm');
            const data = Object.fromEntries(new FormData(form));
            data.is_dtmf = form['is_dtmf'].checked;
            data.submenu_template_id = data.is_dtmf ? (data.submenu_template_id || null) : null;
            data.key_actions = data.is_dtmf && w.keys ? w.keys() : [];
            data.goal ||= null;
            data.description = data.description?.trim() || null;
            data.retry_max_attempts = Number(data.retry_max_attempts || 1);
            data.retry_after_minutes = Number(data.retry_after_minutes || 60);
            if (data.start_time && data.start_time.length === 5) data.start_time += ':00';
            const extra = (data.additional_params || '').trim();
            data.additional_params = extra ? JSON.parse(extra) : {};
            if (!data.additional_params || Array.isArray(data.additional_params) || typeof data.additional_params !== 'object') throw new Error('Additional parameters must be a JSON object.');
            return data;
        };
        const showStep = () => {
            $('voiceModalFields').querySelector('.mkt-stepper').outerHTML = stepper();
            $('voiceModalFields').querySelectorAll('.vc-step-pane').forEach(p => { p.hidden = Number(p.dataset.step) !== w.step; });
            $('voiceModalSave').textContent = w.step === 2 ? 'Save campaign draft' : 'Next';
            $('voiceModalError').textContent = '';
        };
        open('New campaign', html, async () => {
            if (w.step === 0) {
                const form = $('voiceModalForm');
                if (!form.name.value.trim()) throw new Error('Give the campaign a name.');
                if (form['is_dtmf'].checked && !form.submenu_template_id.value && $('voiceFollowUpText')) { /* optional */ }
                w.step = 1; showStep(); return KEEP;
            }
            if (w.step === 1) {
                const data = payload();
                if (!data.start_date || !data.end_date || !data.start_time) throw new Error('Choose the start date, end date and start time.');
                if (data.end_date < data.start_date) throw new Error('The end date must be on or after the start date.');
                const t = approved.find(x => x.public_id === data.template_id), s = approved.find(x => x.public_id === data.submenu_template_id);
                $('vmReview').innerHTML = `<dl class="mkt-dl vc-review">
                    <dt>Campaign</dt><dd>${esc(data.name)}${data.goal ? ` · ${esc(state.studio.goals.find(g => g.code === data.goal)?.label || data.goal)}` : ''}</dd>
                    <dt>Recording</dt><dd>${esc(t?.name)} (${Number(t?.duration_seconds).toFixed(1)}s)</dd>
                    <dt>Keypress</dt><dd>${data.is_dtmf ? data.key_actions.map(a => `Press ${esc(a.key)} = ${esc(a.label)}`).join('<br>') : 'Off: everyone hears the message, nothing is captured'}</dd>
                    ${s ? `<dt>Follow-up</dt><dd>${esc(s.name)}</dd>` : ''}
                    <dt>Schedule</dt><dd>${esc(fmtDate(data.start_date))} → ${esc(fmtDate(data.end_date))}, from ${esc(data.start_time.slice(0, 5))} IST</dd>
                    <dt>Retries</dt><dd>${data.retry_max_attempts === 1 ? 'Call once' : `${data.retry_max_attempts} attempts, ${data.retry_after_minutes} minutes apart`}</dd>
                </dl>${callout('Saving creates a draft. Next you <strong>register</strong> it with the calling provider (no calls yet), then choose who to call.', '', 'mt-3')}`;
                w.step = 2; showStep(); return KEEP;
            }
            const created = await api('/campaigns', payload());
            notice('Campaign draft saved. Register it with the provider, then send calls.', 'is-ok');
            show('campaigns');
            return created;
        }, {label: 'Next'});
        const fields = $('voiceModalFields');
        w.keys = keyEditor($('vmKeys'), state.studio.default_key_actions);
        const preview = () => {
            const t = approved.find(x => x.public_id === fields.querySelector('[name="template_id"]').value);
            $('vmTemplatePreview').innerHTML = t ? `<div class="mkt-callout"><i class="bi bi-soundwave" aria-hidden="true"></i><div class="vc-min0 w-100"><audio controls preload="none" class="vc-audio" src="${esc(t.audio_url)}"></audio>${t.script ? `<p class="small mb-0 mt-2">${esc(t.script)}</p>` : ''}</div></div>` : '';
        };
        fields.querySelector('[name="template_id"]').addEventListener('change', preview);
        fields.querySelector('[name="is_dtmf"]').addEventListener('change', e => { $('vmDtmf').hidden = !e.target.checked; });
        fields.querySelector('[name="start_date"]').addEventListener('change', e => { const end = fields.querySelector('[name="end_date"]'); end.min = e.target.value; if (end.value < e.target.value) end.value = e.target.value; });
        preview();
    }

    // ---- Send calls ---------------------------------------------------------------------------------------------
    async function sendCalls(id) {
        const campaign = state.campaigns.find(c => c.public_id === id) || await api(`/campaigns/${id}`);
        const key = crypto.randomUUID();
        let meta = null;
        const html = `<p class="mkt-muted small">Campaign <strong>${esc(campaign.name)}</strong>. Up to ${num(state.overview.max_recipients)} numbers per send, delivered to the provider in batches of 500. Calls may incur provider charges.</p>
            <div class="mkt-field-label"><span><span class="mkt-step-no">1</span>Who to call</span></div>
            <div class="mkt-seg mb-3" role="group" aria-label="Audience source">${[['customers', 'Customers', 'people'], ['leads', 'Leads', 'person-lines-fill'], ['manual', 'Type or import numbers', 'keyboard']].map(([v, l, i], idx) => `<input type="radio" name="source" id="vm-source-${v}" value="${v}" ${idx === 0 ? 'checked' : ''}><label for="vm-source-${v}"><i class="bi bi-${i}" aria-hidden="true"></i> ${l}</label>`).join('')}</div>
            <div data-source-pane="customers"><p class="small mkt-muted mb-2">Customers with a mobile number. Tick statuses to narrow down, or leave all unticked for everyone.</p><div class="vc-pill-row" id="vmCustomerStatuses"><span class="mkt-skel w-50"></span></div></div>
            <div data-source-pane="leads" hidden><p class="small mkt-muted mb-2">Leads with a mobile number. Tick statuses to narrow down.</p><div class="vc-pill-row" id="vmLeadStatuses"></div></div>
            <div data-source-pane="manual" hidden>${area('Mobile numbers (one per line or comma-separated; a name before the number is kept)', 'numbers', 'rows="5" placeholder="Rahul Shah, 98765 43210&#10;9123456789"')}${field('Import a CSV / TXT file (optional)', 'import', 'file', 'accept=".csv,.txt"')}</div>
            ${root.dataset.branch ? '<div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="vm-branch_only" name="branch_only" checked><label class="form-check-label" for="vm-branch_only">Only people of the selected branch</label></div>' : ''}
            <div id="vmAudiencePreview" class="mb-3"></div>
            <div class="mkt-field-label"><span><span class="mkt-step-no">2</span>When</span></div>
            <div class="mkt-seg mb-2" role="group" aria-label="When to call"><input type="radio" name="when" id="vm-when-now" value="now" checked><label for="vm-when-now">Send now</label><input type="radio" name="when" id="vm-when-later" value="later"><label for="vm-when-later">Schedule for later</label></div>
            <div id="vmWhenLater" hidden>${field('Date and time · IST', 'scheduled_at', 'datetime-local', `min="${inputValue(new Date(Date.now() + 5 * 60000))}"`, `Must be on or before the campaign end date (${esc(fmtDate(campaign.end_date))}). The provider starts calling at the campaign's start time.`)}</div>
            <div class="mkt-field-label mt-3"><span><span class="mkt-step-no">3</span>Confirm</span></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" id="vm-consent" name="consent_confirmed" required><label class="form-check-label" for="vm-consent">I have permission to call these people and I confirm this paid send. Numbers on the do-not-call list are skipped automatically.</label></div>`;
        const spec = fd => {
            const source = fd.get('source');
            const s = {source};
            if (source === 'manual') s.numbers = fd.get('numbers') || '';
            if (source === 'customers') s.statuses = fd.getAll('statuses');
            if (source === 'leads') s.lead_statuses = fd.getAll('lead_statuses');
            if (fd.get('branch_only')) s.branch_only = true;
            return s;
        };
        open('Send calls', html, async fd => {
            if (!fd.get('consent_confirmed')) throw new Error('Tick the confirmation before sending.');
            const audience = spec(fd);
            if (audience.source === 'manual' && !audience.numbers.trim()) throw new Error('Enter at least one mobile number.');
            const payload = {request_key: key, consent_confirmed: true, audience};
            if (fd.get('when') === 'later') {
                if (!fd.get('scheduled_at')) throw new Error('Choose the date and time.');
                payload.scheduled_at = String(fd.get('scheduled_at')).replace('T', ' ').slice(0, 16);
            }
            const batch = await api(`/campaigns/${id}/push`, payload);
            const skipped = batch.skipped || {};
            notice(`${batch.status === 'scheduled' ? 'Scheduled' : 'Queued'} ${num(batch.recipient_count)} call(s)${skipped.do_not_call ? `; ${num(skipped.do_not_call)} skipped (do-not-call list)` : ''}${skipped.invalid ? `; ${num(skipped.invalid)} invalid number(s) left out` : ''}. Follow progress on the Live Monitor.`, 'is-ok');
            show('live');
            return batch;
        }, {label: 'Confirm & send calls'});
        const fields = $('voiceModalFields');
        let previewTimer;
        const preview = () => {
            clearTimeout(previewTimer);
            previewTimer = setTimeout(async () => {
                const audience = spec(new FormData($('voiceModalForm')));
                if (!$('vmAudiencePreview')) return;
                if (audience.source === 'manual' && !audience.numbers.trim()) { $('vmAudiencePreview').innerHTML = ''; return; }
                try {
                    const data = await api(`/audience/preview?${query(audience)}`);
                    meta ??= data;
                    const skipped = data.skipped;
                    if ($('vmAudiencePreview')) $('vmAudiencePreview').innerHTML = callout(`<strong>${num(data.count)}</strong> number(s) will be called${skipped.do_not_call ? ` · <strong>${num(skipped.do_not_call)}</strong> on the do-not-call list skipped` : ''}${skipped.invalid ? ` · ${num(skipped.invalid)} invalid` : ''}${skipped.duplicate ? ` · ${num(skipped.duplicate)} duplicate` : ''}${data.sample.length ? `<div class="small mkt-muted mt-1">For example: ${data.sample.map(s => esc(s.name ? `${s.name} (${s.phone})` : s.phone)).join(', ')}</div>` : ''}`, data.count ? 'is-ok' : 'is-warn');
                } catch (error) { if ($('vmAudiencePreview')) $('vmAudiencePreview').innerHTML = callout(esc(error.message), 'is-bad'); }
            }, 250);
        };
        (async () => {
            try {
                const data = await api(`/audience/preview?${query({source: 'customers'})}`);
                meta = data;
                $('vmCustomerStatuses').innerHTML = data.customer_statuses.length ? data.customer_statuses.map(s => `<input type="checkbox" class="btn-check" name="statuses" value="${esc(s.code)}" id="vm-cs-${esc(s.code)}"><label class="btn btn-sm btn-outline-secondary" for="vm-cs-${esc(s.code)}">${esc(String(s.code).replace('_', ' '))} <span class="badge text-bg-light">${num(s.total)}</span></label>`).join('') : '<span class="small mkt-muted">No customers yet.</span>';
                $('vmLeadStatuses').innerHTML = data.lead_statuses.length ? data.lead_statuses.map(s => `<input type="checkbox" class="btn-check" name="lead_statuses" value="${esc(s.code)}" id="vm-ls-${esc(s.code)}"><label class="btn btn-sm btn-outline-secondary" for="vm-ls-${esc(s.code)}">${esc(s.name)} <span class="badge text-bg-light">${num(s.total)}</span></label>`).join('') : '<span class="small mkt-muted">No leads yet.</span>';
                preview();
            } catch (error) { if ($('vmAudiencePreview')) $('vmAudiencePreview').innerHTML = callout(esc(error.message), 'is-bad'); }
        })();
        fields.addEventListener('change', event => {
            if (event.target.name === 'source') fields.querySelectorAll('[data-source-pane]').forEach(p => { p.hidden = p.dataset.sourcePane !== event.target.value; });
            if (event.target.name === 'when') $('vmWhenLater').hidden = event.target.value !== 'later';
            if (event.target.name === 'import') {
                const file = event.target.files[0];
                if (!file) return;
                if (file.size > 400000) { $('voiceModalError').textContent = 'Import file must be smaller than 400 KB.'; return; }
                file.text().then(text => { fields.querySelector('[name="numbers"]').value = text.replace(/^(phone|mobile|number)s?\s*\r?\n/i, ''); preview(); });
                return;
            }
            preview();
        });
        fields.addEventListener('input', event => { if (event.target.name === 'numbers') preview(); });
    }

    // ---- Campaign detail -------------------------------------------------------------------------------------------
    async function campaignDetail(id, page = 1) {
        const c = await api(`/campaigns/${id}`);
        state.detail = c;
        state.pages.recipients = page;
        const recipients = await api(`/campaigns/${id}/recipients?${query({page})}`);
        const st = c.stats;
        const rate = st.reported ? Math.round(st.answered * 100 / st.reported) : null;
        const html = `<div class="d-flex flex-wrap gap-2 align-items-center mb-3">${pill(c.expired && c.status === 'ready' ? 'ended' : c.status)}<span class="small mkt-muted">${esc(fmtDate(c.start_date))} → ${esc(fmtDate(c.end_date))} from ${esc(String(c.start_time).slice(0, 5))} IST</span>${c.provider_campaign_id ? `<span class="small mkt-muted">Provider ID ${esc(c.provider_campaign_id)}</span>` : ''}<div class="mkt-grow"></div>${campaignActions(c)}</div>
            ${c.error ? callout(esc(c.error), 'is-bad', 'mb-3') : ''}
            <div class="mkt-kpis mb-3">${kpi('Calls', num(st.total), st.awaiting ? `${num(st.awaiting)} in progress` : '')}${kpi('Answered', num(st.answered), rate === null ? '' : `${rate}% of ${num(st.reported)} reported`)}${kpi('Interested', num(st.outcomes.interested || 0))}${kpi('Call back', num(st.outcomes.callback || 0))}${kpi('Not answered', num(st.outcomes.not_answered || 0))}${kpi('Listened', st.avg_listen_seconds ? `${st.avg_listen_seconds}s` : '—', 'average per answered call')}</div>
            <div class="row g-3 mb-3">
                <div class="col-md-6"><div class="mkt-panel h-100"><div class="mkt-panel-head"><h3>Message</h3></div><div class="mkt-panel-body">${c.template ? `<audio controls preload="none" class="vc-audio mb-2" src="${esc(c.template.audio_url)}"></audio><p class="small mb-1"><strong>${esc(c.template.name)}</strong> · ${Number(c.template.duration_seconds).toFixed(1)}s${c.template.source === 'ai_voice' ? ' · AI voice' : ''}</p>${c.template.script ? `<p class="small mkt-muted mb-0">${esc(c.template.script)}</p>` : ''}` : '<p class="small mkt-muted mb-0">Recording missing.</p>'}
                    ${c.is_dtmf ? `<hr><p class="small fw-semibold mb-1">Keys</p><ul class="small mb-0 ps-3">${c.key_actions.map(a => `<li>Press ${esc(a.key)}: ${esc(a.label)} <span class="mkt-muted">(${num(st.keys?.[a.key] || 0)} pressed)</span></li>`).join('')}</ul>${c.submenu_template ? `<p class="small mkt-muted mt-2 mb-0">Follow-up: ${esc(c.submenu_template.name)}</p>` : ''}` : ''}</div></div></div>
                <div class="col-md-6"><div class="mkt-panel h-100"><div class="mkt-panel-head"><h3><i class="bi bi-stars text-primary" aria-hidden="true"></i> AI insights</h3>${can('manage') && st.reported ? `<button type="button" class="btn btn-sm btn-outline-primary" data-voice-action="insights" data-id="${esc(c.public_id)}">${c.insights ? 'Refresh' : 'Generate'}</button>` : ''}</div><div class="mkt-panel-body vc-insight" id="vmInsights">${insightsHtml(c.insights, st.reported)}</div></div></div>
            </div>
            ${st.by_attempt?.length > 1 ? `<div class="mkt-panel mb-3"><div class="mkt-panel-head"><h3>Retries</h3><p>How each attempt did.</p></div><div class="mkt-panel-body">${st.by_attempt.map(a => `<div class="vc-outcome"><span>${a.attempt === 1 ? 'First call' : `Retry ${a.attempt - 1}`}</span><div class="mkt-meter"><span style="width:${a.total ? Math.round(a.answered * 100 / a.total) : 0}%"></span></div><span class="mkt-num small">${num(a.answered)} of ${num(a.total)} answered</span></div>`).join('')}</div></div>` : ''}
            <div class="mkt-panel mb-3"><div class="mkt-panel-head"><h3>Sends</h3><p>Each time numbers were submitted, scheduled or retried.</p></div>${c.batches.length ? `<div class="table-responsive"><table class="table mkt-table"><thead><tr><th>When</th><th>Type</th><th>Status</th><th class="mkt-num">Numbers</th><th></th></tr></thead><tbody>${c.batches.map(b => `<tr><td class="small">${fmt(b.created_at)}${b.scheduled_at ? `<br><span class="mkt-muted">for ${fmt(b.scheduled_at)}</span>` : ''}</td><td class="small text-capitalize">${esc(b.kind)}${b.audience?.source && b.audience.source !== 'retry' ? ` · ${esc(b.audience.source)}` : ''}</td><td>${pill(b.status)}${b.error ? `<div class="small text-danger">${esc(b.error)}</div>` : ''}</td><td class="mkt-num">${num(b.recipient_count)}${b.skipped_count ? `<div class="small mkt-muted">${num(b.skipped_count)} skipped</div>` : ''}</td><td>${can('manage') && ['queued', 'scheduled'].includes(b.status) ? `<button type="button" class="btn btn-sm btn-outline-danger" data-voice-action="cancel" data-id="${esc(b.public_id)}" data-campaign="${esc(c.public_id)}">Cancel unsent</button>` : ''}</td></tr>`).join('')}</tbody></table></div>` : '<div class="mkt-panel-body small mkt-muted">No calls sent yet.</div>'}</div>
            <div id="vmRecipients">${recipientsTable(recipients, 'recipients')}</div>`;
        open(c.name, html, null, {size: 'modal-xl'});
    }
    function insightsHtml(insights, reported) {
        if (!insights) return `<p class="small mkt-muted mb-0">${reported ? 'Generate a plain-English reading of these results: what worked, what to change and who to call back first.' : 'Insights appear once calls have been reported.'}</p>`;
        const list = (title, items) => items?.length ? `<p class="small fw-semibold mb-0 mt-2">${title}</p><ul class="small mb-0">${items.map(i => `<li>${esc(i)}</li>`).join('')}</ul>` : '';
        return `<p class="fw-semibold mb-0">${esc(insights.headline)}</p>${list('What worked', insights.what_worked)}${list('What to improve', insights.what_to_improve)}${list('Next steps', insights.next_steps)}<p class="small mkt-muted mt-2 mb-0">Generated ${fmt(insights.generated_at)}</p>`;
    }
    function recipientsTable(page, type) {
        return table(['Person', 'Attempt', 'Status', 'Outcome', 'Timing · IST', 'Listened', ''], page.data.map(r => `<tr>
            <td><strong>${esc(r.name || r.phone)}</strong>${r.name ? `<div class="small mkt-muted">${esc(r.phone)}</div>` : ''}${type === 'history' ? `<div class="small mkt-muted">${esc(r.campaign_name)}</div>` : ''}</td>
            <td class="small">${r.attempt > 1 ? `Retry ${r.attempt - 1}` : 'First call'}</td>
            <td>${pill(r.status)}</td>
            <td>${outcomePill(r.status === 'reported' ? r.outcome : (r.status === 'skipped' ? 'opt_out' : null), r.outcome_label)}${r.user_input ? `<div class="small mkt-muted">Pressed ${esc(r.user_input)}</div>` : ''}</td>
            <td class="small text-nowrap vc-feed-time">${r.customer_answer_time ? `Answered ${fmt(r.customer_answer_time)}` : r.call_time ? `Called ${fmt(r.call_time)}` : `Submitted ${fmt(r.created_at)}`}</td>
            <td class="small mkt-num">${r.bill_sec ? `${r.bill_sec}s` : '—'}</td>
            <td><button type="button" class="btn btn-sm btn-outline-secondary" data-voice-action="call" data-id="${r.id}">Open</button></td></tr>`), page, type,
        `<div class="mkt-panel-body">${empty('No calls match', type === 'history' ? 'Try other filters, or send a campaign first.' : 'Send calls from this campaign to see them here.', 'clock-history')}</div>`);
    }
    async function generateInsights(id) {
        const target = $('vmInsights');
        if (target) target.innerHTML = '<div class="d-flex gap-2 align-items-center small mkt-muted"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Reading the results…</div>';
        else notice('Generating AI insights…');
        const insights = await api(`/campaigns/${id}/insights`, {});
        if ($('vmInsights')) $('vmInsights').innerHTML = insightsHtml(insights, 1);
        else { await campaignDetail(id); }
        notice('AI insights ready.', 'is-ok');
    }

    // ---- Call detail -----------------------------------------------------------------------------------------------
    async function callDetail(id) {
        const d = await api(`/calls/${id}`);
        const c = d.call;
        const html = `<div class="d-flex flex-wrap gap-2 align-items-center mb-3">${pill(c.status)}${outcomePill(c.status === 'reported' ? c.outcome : null, c.outcome_label)}<span class="small mkt-muted">${esc(d.campaign.name)} · ${c.attempt > 1 ? `retry ${c.attempt - 1}` : 'first call'}</span><div class="mkt-grow"></div>${d.lead ? `<a class="btn btn-sm btn-outline-primary" href="/admin/leads/lead-details/${encodeURIComponent(d.lead.public_id)}"><i class="bi bi-person-lines-fill" aria-hidden="true"></i> Lead: ${esc(d.lead.name)}</a>` : ''}${d.customer ? `<a class="btn btn-sm btn-outline-primary" href="/admin/customers/customer-details/${encodeURIComponent(d.customer.public_id)}"><i class="bi bi-person" aria-hidden="true"></i> Customer: ${esc(d.customer.name)}</a>` : ''}</div>
            <div class="row g-3">
                <div class="col-md-7"><div class="mkt-panel h-100"><div class="mkt-panel-head"><h3>What happened on the call</h3></div><div class="mkt-panel-body vc-convo">
                    ${d.conversation.map(m => `<div class="vc-bubble ${m.speaker === 'ai' ? 'is-ai' : 'is-customer'}"><small>${esc(m.label)}${m.duration_seconds ? ` · ${Number(m.duration_seconds).toFixed(1)}s` : ''}</small>${m.text ? `<div>${esc(m.text)}</div>` : '<div class="mkt-muted">No transcript was saved for this recording.</div>'}${m.audio_url ? `<audio controls preload="none" class="vc-audio mt-2" src="${esc(m.audio_url)}"></audio>` : ''}</div>`).join('')}
                    ${c.status === 'reported' ? `<p class="small mkt-muted mb-0">${c.customer_answer_time ? `Answered at ${fmt(c.customer_answer_time)} and listened for ${c.bill_sec}s.` : `Not answered (provider status: ${esc(c.customer_status || 'unknown')}).`}${c.hangup_time ? ` Ended ${fmt(c.hangup_time)}.` : ''}</p>` : `<p class="small mkt-muted mb-0">${({accepted: 'The provider accepted this call; the report arrives after the call.', skipped: 'Skipped: this number is on the do-not-call list.', cancelled: 'Cancelled before the provider was asked to call.', unknown: 'The provider did not confirm this call. Support should check it before anything is sent again.', failed: 'The provider could not place this call.'})[c.status] || 'Not called yet: waiting in the queue.'}</p>`}
                    ${callout('This is a recorded-message call. The customer\'s voice is not recorded; their answer is the key they press.', '', 'mt-2 small')}
                </div></div></div>
                <div class="col-md-5"><div class="mkt-panel mb-3"><div class="mkt-panel-head"><h3>Attempts</h3></div><ul class="mkt-rows">${d.attempts.map(a => `<li class="mkt-row"><div class="mkt-row-main"><span class="mkt-row-title">${a.attempt === 1 ? 'First call' : `Retry ${a.attempt - 1}`}${a.id === c.id ? ' (this one)' : ''}</span><p class="mkt-row-meta">${pill(a.status)}${a.status === 'reported' ? outcomePill(a.outcome, a.outcome_label) : ''}<span>${fmt(a.customer_answer_time || a.call_time || a.created_at)}</span></p></div>${a.id !== c.id ? `<button type="button" class="btn btn-sm btn-link" data-voice-action="call" data-id="${a.id}">Open</button>` : ''}</li>`).join('')}</ul></div>
                <div class="mkt-panel"><div class="mkt-panel-head"><h3>Details</h3></div><div class="mkt-panel-body"><dl class="mkt-dl"><dt>Phone</dt><dd>${esc(c.phone)}</dd>${c.name ? `<dt>Name</dt><dd>${esc(c.name)}</dd>` : ''}<dt>Tracking ID</dt><dd>${esc(c.tracking_id || 'Awaiting provider')}</dd><dt>Provider status</dt><dd>${esc(c.customer_status || '—')}</dd><dt>Key pressed</dt><dd>${esc(c.user_input || '—')}${c.pressed ? ` · ${esc(c.pressed.label)}` : ''}</dd><dt>Provider credits</dt><dd>${esc(c.total_credit)}</dd><dt>Submitted</dt><dd>${fmt(c.created_at)}</dd>${d.events.length ? `<dt>Reports</dt><dd>${d.events.map(e => `${fmt(e.received_at)}: ${esc(e.payload.customer_status || '')}`).join('<br>')}</dd>` : ''}</dl></div></div></div>
            </div>`;
        open(c.name ? `${c.name} · ${c.phone}` : c.phone, html, null, {size: 'modal-xl'});
    }

    // ---- Live monitor ------------------------------------------------------------------------------------------------
    async function loadLive() {
        const live = await api('/live');
        const q = live.queue;
        $('voiceLiveQueue').innerHTML = kpi('Queued to send', num(q.in_queue), 'Waiting for the provider to accept') + kpi('Being called', num(q.awaiting_report), 'Accepted, report not in yet') + kpi('Reported in the last hour', num(q.reported_last_hour));
        $('voiceLiveBatches').innerHTML = live.active_batches.length ? `<ul class="mkt-rows">${live.active_batches.map(b => `<li class="mkt-row"><div class="mkt-row-main"><span class="mkt-row-title">${esc(b.campaign_name)}</span><p class="mkt-row-meta">${pill(b.status)}<span class="text-capitalize">${esc(b.kind)}</span><span>${num(b.sent_count)} of ${num(b.recipient_count)} accepted</span>${b.scheduled_at ? `<span><i class="bi bi-clock" aria-hidden="true"></i> ${fmt(b.scheduled_at)}</span>` : ''}</p><div class="mkt-meter mt-1"><span style="width:${b.recipient_count ? Math.round(b.sent_count * 100 / b.recipient_count) : 0}%"></span></div></div></li>`).join('')}</ul>` : `<div class="mkt-panel-body">${empty('Nothing is sending right now', 'Scheduled and queued sends appear here while they run.', 'broadcast')}</div>`;
        $('voiceLiveProgress').innerHTML = live.progress.length ? live.progress.map(p => { const total = Object.values(p.counts).reduce((a, b) => a + b, 0); const done = p.counts.reported || 0; return `<div class="vc-outcome"><span>${esc(p.campaign_name)}</span><div class="mkt-meter"><span style="width:${total ? Math.round(done * 100 / total) : 0}%"></span></div><span class="small mkt-num">${num(done)} / ${num(total)} reported</span></div>`; }).join('') : '<p class="small mkt-muted mb-0">No campaign activity in the last 24 hours.</p>';
        $('voiceLiveFeed').innerHTML = live.recent.length ? `<ul class="mkt-rows">${live.recent.map(r => `<li class="mkt-row"><div class="mkt-row-main"><span class="mkt-row-title">${esc(r.name || r.phone)}</span><p class="mkt-row-meta">${pill(r.status)}${r.status === 'reported' ? outcomePill(r.outcome, r.outcome_label) : ''}${r.user_input ? `<span>Pressed ${esc(r.user_input)}</span>` : ''}<span>${esc(r.campaign_name)}</span>${r.attempt > 1 ? `<span>Retry ${r.attempt - 1}</span>` : ''}</p></div><div class="mkt-row-side"><span class="vc-feed-time">${fmt(r.updated_at)}</span><button type="button" class="btn btn-sm btn-outline-secondary" data-voice-action="call" data-id="${r.id}">Open</button></div></li>`).join('')}</ul>` : `<div class="mkt-panel-body">${empty('No results yet', 'Each call shows up here as the provider reports it.', 'clock-history')}</div>`;
        $('voiceLiveState').innerHTML = `<span class="vc-live-dot" aria-hidden="true"></span>${state.live.socket ? 'Live' : 'Refreshing every 10 seconds'} · ${new Date().toLocaleTimeString('en-IN', {timeZone: SHOW_TZ, hour: '2-digit', minute: '2-digit', second: '2-digit'})}`;
        startLivePolling();
    }
    function startLivePolling() {
        stopLivePolling();
        state.live.timer = setInterval(() => { if (!document.hidden && activeTab() === 'live' && !saving) loadLive().catch(() => {}); }, 10000);
    }
    function stopLivePolling() { clearInterval(state.live.timer); state.live.timer = null; }

    // ---- Call history -------------------------------------------------------------------------------------------------
    const filters = () => Object.fromEntries([...new FormData($('voiceReportFilter'))].filter(([, value]) => value !== ''));
    async function loadHistory(reset = false) {
        if (reset) state.pages.history = 1;
        if ($('vrCampaign').options.length === 1) {
            const all = [];
            let next = 1;
            do { const page = await api(`/campaigns?page=${next}`); all.push(...page.data); next = page.next_page_url && next < 5 ? next + 1 : 0; } while (next);
            $('vrCampaign').insertAdjacentHTML('beforeend', all.map(c => `<option value="${esc(c.public_id)}">${esc(c.name)}</option>`).join(''));
        }
        const page = await api(`/reports?${query({...filters(), page: state.pages.history})}`);
        $('voiceReportRows').innerHTML = recipientsTable(page, 'history');
    }
    $('voiceReportFilter').addEventListener('submit', event => { event.preventDefault(); run(() => loadHistory(true)); });
    $('voiceReportFilter').addEventListener('reset', () => setTimeout(() => run(() => loadHistory(true)), 0));

    // ---- Do not call ----------------------------------------------------------------------------------------------------
    async function loadDnc(reset = false) {
        if (reset) state.pages.dnc = 1;
        const page = await api(`/do-not-call?${query({page: state.pages.dnc, q: $('voiceDncSearch').value.trim()})}`);
        $('voiceDncRows').innerHTML = table(['Number', 'Added', 'Why', ''], page.data.map(r => `<tr><td class="fw-semibold">${esc(r.phone)}</td><td class="small">${fmt(r.created_at)}</td><td class="small">${esc(r.source === 'keypress' ? 'Pressed the do-not-call key' : r.source === 'manual' ? 'Added by your team' : r.source)}${r.note ? `<div class="mkt-muted">${esc(r.note)}</div>` : ''}</td><td class="text-end">${can('manage') ? `<button type="button" class="btn btn-sm btn-outline-danger" data-voice-action="dnc-remove" data-id="${r.id}">Allow calls again</button>` : ''}</td></tr>`), page, 'dnc',
            `<div class="mkt-panel-body">${empty('Nobody on the list', 'Numbers added here, or by pressing the do-not-call key, are never called by your campaigns.', 'telephone-x')}</div>`);
        setCount('dnc', page.total);
        $('voiceDncForm').querySelector('button').disabled = !can('manage');
    }
    $('voiceDncForm').addEventListener('submit', event => {
        event.preventDefault();
        const form = event.currentTarget;
        run(async () => {
            const result = await api('/do-not-call', {numbers: form.numbers.value, note: form.note.value.trim() || null});
            form.reset();
            notice(`${num(result.added)} number(s) added to the do-not-call list${result.invalid ? `; ${result.invalid} invalid left out` : ''}.`, 'is-ok');
            await loadDnc(true);
        });
    });
    let dncTimer;
    $('voiceDncSearch').addEventListener('input', () => { clearTimeout(dncTimer); dncTimer = setTimeout(() => run(() => loadDnc(true)), 300); });

    // ---- Actions ------------------------------------------------------------------------------------------------------------
    async function handle(type, id, el) {
        if (type.startsWith('page-')) {
            const key = type.slice(5);
            if (key === 'recipients') return campaignDetail(state.detail.public_id, Number(id));
            state.pages[key] = Number(id);
            return loaders[key]();
        }
        switch (type) {
            case 'goto': return show(id);
            case 'create': return createCampaign(id);
            case 'review': return open('Workspace review', `<p class="small mkt-muted">Listen to the recording first. Approval here is your team's review, not the provider's.</p>${select('Decision', 'status', '<option value="approved">Approve: it can be used in campaigns</option><option value="rejected">Reject</option>')}${area('Note for the person who made it (optional)', 'note', 'maxlength="1000" rows="3"')}`, async fd => { const saved = await api(`/templates/${id}/review`, Object.fromEntries(fd)); notice(fd.get('status') === 'approved' ? 'Recording approved. It can be used in campaigns now.' : 'Recording rejected.', 'is-ok'); return saved; }, {label: 'Save review'});
            case 'register': return open('Register with the calling provider', `<p>This sends the approved recording and the schedule to HSPSMS so the campaign gets a provider ID. <strong>No calls are made yet.</strong></p>`, () => api(`/campaigns/${id}/register`, {}), {label: 'Register campaign'});
            case 'send': return sendCalls(id);
            case 'detail': return campaignDetail(id);
            case 'insights': return generateInsights(id);
            case 'call': return callDetail(id);
            case 'cancel': {
                await api(`/campaigns/${el.dataset.campaign}/batches/${id}/cancel`, {});
                notice('Unsent calls cancelled.', 'is-ok');
                return campaignDetail(el.dataset.campaign);
            }
            case 'dnc-remove': {
                await api(`/do-not-call/${id}/remove`, {});
                notice('The number can be called again.', 'is-ok');
                return loadDnc();
            }
            case 'export': {
                const blob = await api(`/reports/export?${query(filters())}`, undefined, true);
                const a = document.createElement('a'), url = URL.createObjectURL(blob);
                a.href = url; a.download = 'voice-call-reports.csv'; a.click();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
                return notice('Call report downloaded.', 'is-ok');
            }
        }
    }
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-voice-action]');
        if (!button || button.disabled) return;
        event.preventDefault();
        button.disabled = true;
        handle(button.dataset.voiceAction, button.dataset.id, button).catch(error => {
            if ($('voiceModal').classList.contains('show')) $('voiceModalError').textContent = error.message; else notice(error.message, 'is-bad');
        }).finally(() => { button.disabled = false; });
    });

    // ---- Realtime (Reverb) -----------------------------------------------------------------------------------------------
    function connectRealtime() {
        const config = JSON.parse($('voiceRealtime')?.textContent || 'null');
        if (!config?.key || !window.WebSocket) return;
        const local = location.protocol === 'http:' && ['localhost', '127.0.0.1'].includes(location.hostname);
        const url = (local ? 'ws://127.0.0.1:' + config.port : (config.endpoint || 'wss://' + location.host)).replace(/\/$/, '') + '/app/' + encodeURIComponent(config.key) + '?protocol=7&client=dhanode-web&version=1.0&flash=false';
        let socket, attempts = 0, stopped = false, pending;
        const refreshSoon = () => { clearTimeout(pending); pending = setTimeout(() => { if (!saving) run(() => loaders[activeTab()]()); }, 800); };
        const connect = () => {
            if (stopped) return;
            const ws = socket = new WebSocket(url);
            const send = (event, data = {}) => ws.send(JSON.stringify({event, data}));
            ws.onmessage = async ({data}) => {
                if (ws !== socket) return;
                try {
                    const frame = JSON.parse(data);
                    const payload = typeof frame.data === 'string' ? JSON.parse(frame.data) : frame.data;
                    if (frame.event === 'pusher:connection_established') {
                        const response = await fetch('/api/v1/broadcasting/auth', {method: 'POST', headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': headers['X-CSRF-TOKEN']}, body: JSON.stringify({socket_id: payload.socket_id, channel_name: config.channel})});
                        if ([401, 403, 419].includes(response.status)) { stopped = true; return; }
                        if (!response.ok) return ws.close();
                        send('pusher:subscribe', {channel: config.channel, auth: (await response.json()).auth});
                    } else if (frame.event === 'pusher:ping') send('pusher:pong');
                    else if (frame.event === 'pusher:error') ws.close();
                    else if (frame.channel === config.channel && frame.event === 'pusher_internal:subscription_succeeded') { attempts = 0; state.live.socket = ws; }
                    else if (frame.channel === config.channel && frame.event === 'voice.calling.updated') refreshSoon();
                } catch { ws.close(); }
            };
            ws.onclose = () => { if (ws !== socket) return; state.live.socket = null; if (!stopped) setTimeout(connect, Math.min(30000, 1000 * 2 ** attempts++)); };
            ws.onerror = () => ws.close();
        };
        connect();
    }

    // ---- Boot -------------------------------------------------------------------------------------------------------------
    async function refresh() {
        await loadOverview();
        const key = activeTab();
        if (key !== 'overview') await loaders[key]();
        if (state.studio) await loadTemplates().catch(() => {});
    }
    $('voiceRefresh').addEventListener('click', () => run(refresh));
    document.addEventListener('visibilitychange', () => { if (!document.hidden && activeTab() === 'live') run(loadLive); });
    run(async () => {
        await loadOverview();
        const wanted = location.hash.replace('#', '').replace('voice-', '');
        if (loaders[wanted] && wanted !== 'overview') show(wanted);
    });
    window.addEventListener('hashchange', () => {
        const key = location.hash.replace('#', '').replace('voice-', '') || 'overview';
        if (loaders[key] && key !== activeTab()) show(key);
    });
    connectRealtime();
});
