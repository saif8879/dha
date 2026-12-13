document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('#voiceWorkspace');
    if (!root) return;
    const $ = id => document.getElementById(id);
    const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const base = `/api/v1/businesses/${encodeURIComponent(root.dataset.business)}/voice-calling`;
    const headers = {Accept:'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content, 'X-Business-Id':root.dataset.business, 'X-Requested-With':'XMLHttpRequest'};
    if (root.dataset.branch) headers['X-Branch-Id'] = root.dataset.branch;
    let overview = {}, templates = [], campaigns = [], saving = false, action = null, batchCampaign = null;
    const pages = {templates:1,campaigns:1,reports:1};
    const filters = () => Object.fromEntries([...new FormData($('voiceReportFilter'))].filter(([,value]) => value !== ''));
    async function api(path, data, raw = false) {
        const multipart = data instanceof FormData;
        const response = await fetch(base + path, {credentials:'same-origin', method:data === undefined ? 'GET':'POST', headers:{...headers,...(data && !multipart ? {'Content-Type':'application/json'}:{})},body:data === undefined ? undefined : multipart ? data : JSON.stringify(data)});
        if (raw && response.ok) return response.blob();
        const result = await response.json().catch(() => ({}));
        if (!response.ok || result.success === false) throw new Error(Object.values(result.errors || result.error?.fields || {}).flat().join(' ') || result.message || `Request failed (${response.status})`);
        return result.data;
    }
    function notice(message, error = false) { $('voiceNotice').innerHTML = `<div class="alert alert-${error ? 'danger':'info'}">${escape(message)}</div>`; }
    async function run(work) { try { await work(); } catch(error) { notice(error.message, true); } }
    const badge = value => `<span class="badge bg-primary-subtle text-primary">${escape(value)}</span>`;
    const button = (label, type, id, disabled = false) => `<button type="button" class="btn btn-sm btn-outline-primary" data-voice-action="${type}" data-id="${escape(id)}" ${disabled ? 'disabled':''}>${label}</button>`;
    function table(headings, rows, page, type) {
        return `<div class="card"><div class="table-responsive" tabindex="0" role="region" aria-label="${type} records"><table class="table"><thead><tr>${headings.map(h=>`<th scope="col">${h}</th>`).join('')}</tr></thead><tbody>${rows.length ? rows.join('') : `<tr><td colspan="${headings.length}" class="text-center text-muted py-5">No records in this scope.</td></tr>`}</tbody></table></div><div class="dn-table-footer"><span>Showing ${page.from ?? 0}–${page.to ?? 0} of ${page.total ?? 0}</span><div class="d-flex gap-2">${button('Previous',`page-${type}`,page.current_page-1,!page.prev_page_url)}<span class="align-self-center">Page ${page.current_page}</span>${button('Next',`page-${type}`,page.current_page+1,!page.next_page_url)}</div></div></div>`;
    }
    async function load(type, page = pages[type]) {
        pages[type] = page;
        const query = new URLSearchParams({page,...(type === 'reports' ? filters():{})});
        const data = await api(`/${type}?${query}`);
        if (type === 'templates') {
            templates = data.data;
            $('voiceTemplateRows').innerHTML = table(['Template','Recording','Review','Actions'], templates.map(r=>`<tr><td><strong>${escape(r.name)}</strong><div class="small text-muted">${escape(r.script || '')}</div><small>${escape(r.created_at)}</small></td><td><audio controls preload="none" src="${escape(r.audio_url)}" style="max-width:260px;width:100%"></audio><small>${escape(r.duration_seconds)} seconds</small></td><td>${badge(r.status)}<div class="small">${escape(r.review_note || '')}</div></td><td>${overview.can_approve && r.status === 'pending_review' ? button('Review','review',r.public_id):'—'}</td></tr>`),data,type);
        } else if (type === 'campaigns') {
            campaigns = data.data;
            $('voiceCampaignRows').innerHTML = table(['Campaign','Schedule · IST','Status','Actions'], campaigns.map(r=>`<tr><td><strong>${escape(r.name)}</strong><div class="small text-muted">${escape(r.provider_campaign_id || 'Not registered')}</div><small>DTMF: ${r.is_dtmf ? 'On':'Off'}</small></td><td>${escape(r.start_date)} → ${escape(r.end_date)}<br>${escape(r.start_time)}</td><td>${badge(r.status)}<div class="small text-danger">${escape(r.error || '')}</div></td><td><div class="d-flex gap-2 flex-wrap">${overview.can_manage && r.status === 'draft' ? button('Register','register',r.public_id,!overview.configured):''}${overview.can_manage && r.status === 'ready' ? button('Send calls','send',r.public_id,!overview.configured):''}${button('Submissions','batches',r.public_id)}</div></td></tr>`),data,type);
        } else {
            $('voiceReportRows').innerHTML = table(['Phone / tracking','Campaign','Outcome / DTMF','Call timing · IST','Charges'],data.data.map(r=>`<tr><td>${escape(r.phone)}<div class="small text-muted">${escape(r.tracking_id || 'Awaiting provider')}</div></td><td>${escape(r.provider_campaign_id || 'Pending')}<div class="small text-muted">${escape(r.additional_params || '')}</div></td><td>${badge(r.status)}<div>${escape(r.customer_status || 'Awaiting report')}</div><small>Key: ${escape(r.user_input ?? '—')}</small></td><td class="small text-nowrap">Submitted: ${escape(r.created_at)}<br>Started: ${escape(r.call_time || '—')}<br>Answered: ${escape(r.customer_answer_time || '—')}<br>Ended: ${escape(r.hangup_time || '—')}</td><td>${escape(r.bill_sec)} seconds<br>${escape(r.total_credit)} provider credits</td></tr>`),data,type);
        }
    }
    async function refresh() {
        try { await loadOverview(); }
        catch(error) {
            // Never leave the page on "Loading…" when the figures cannot be shown.
            $('voiceStats').innerHTML = '<p class="text-muted">Voice calling figures could not be loaded. Press Refresh to try again.</p>';
            throw error;
        } finally { $('voiceStats').setAttribute('aria-busy','false'); }
        await Promise.all(['templates','campaigns','reports'].map(type=>load(type)));
    }
    async function loadOverview() {
        overview = await api('');
        const labels = {campaigns:'Campaigns',templates:'Templates',recipients:'Recipients',answered:'Answered',awaiting_report:'Awaiting report',needs_review:'Needs review',bill_seconds:'Billed seconds',provider_credits:'Provider credits'};
        $('voiceStats').innerHTML = Object.entries(labels).map(([key,label])=>`<div class="col-6 col-xl-3"><div class="card card-body"><span class="text-muted small">${label}</span><strong class="fs-4">${escape(overview.stats[key])}</strong></div></div>`).join('');
        root.querySelectorAll('[data-voice-action="upload"],[data-voice-action="create"]').forEach(b=>b.disabled=!overview.can_manage);
        notice(overview.configured ? overview.approval_note : 'Live calling is unavailable until the administrator completes provider username, confirmed push URL and webhook setup. Templates and drafts can still be prepared.');
    }
    const modal = new bootstrap.Modal($('voiceModal'),{backdrop:'static'});
    $('voiceModal').addEventListener('hide.bs.modal', e=>{if(saving)e.preventDefault();});
    function open(title, fields, submit, label='Save') {
        $('voiceModalTitle').textContent=title; $('voiceModalFields').innerHTML=fields;
        $('voiceModalError').textContent=''; $('voiceModalSave').textContent=label;
        $('voiceModalSave').hidden=!submit; action=submit; modal.show();
    }
    $('voiceModalForm').addEventListener('submit', async event=>{
        event.preventDefault(); if(saving || !action)return;
        saving=true; $('voiceModalError').textContent=''; $('voiceModalSave').disabled=true;
        try { await action(new FormData(event.currentTarget)); saving=false; modal.hide(); await refresh(); }
        catch(error) { $('voiceModalError').textContent=error.message; }
        finally { saving=false; $('voiceModalSave').disabled=false; }
    });
    const field = (label,name,type='text',extra='')=>`<div class="mb-3"><label class="form-label" for="voice-${name}">${label}</label><input id="voice-${name}" name="${name}" type="${type}" class="form-control" ${extra}></div>`;
    const area = (label,name,extra='')=>`<div class="mb-3"><label class="form-label" for="voice-${name}">${label}</label><textarea id="voice-${name}" name="${name}" class="form-control" rows="4" ${extra}></textarea></div>`;
    async function create() {
        let all=[], next=1;
        do { const data=await api(`/templates?page=${next}`); all.push(...data.data); next=data.next_page_url ? next+1 : 0; } while(next);
        const options=all.filter(t=>t.status==='approved').map(t=>`<option value="${escape(t.public_id)}">${escape(t.name)} · ${escape(t.duration_seconds)}s</option>`).join('');
        if(!options)throw new Error('Upload a template and have it approved in this workspace first.');
        open('Create campaign', `${field('Campaign name','name','text','required maxlength="120"')}<div class="mb-3"><label class="form-label" for="voice-template_id">Approved voice template</label><select id="voice-template_id" name="template_id" class="form-select" required>${options}</select></div><div class="form-check mb-3"><input id="voice-dtmf" name="is_dtmf" type="checkbox" class="form-check-input"><label for="voice-dtmf" class="form-check-label">Capture keypad input (DTMF)</label></div><div class="mb-3"><label class="form-label" for="voice-submenu">Follow-up recording after keypress (optional)</label><select id="voice-submenu" name="submenu_template_id" class="form-select"><option value="">None</option>${options}</select></div><div class="row"><div class="col-md-4">${field('Start date · IST','start_date','date','required')}</div><div class="col-md-4">${field('End date · IST','end_date','date','required')}</div><div class="col-md-4">${field('Start time · IST','start_time','time','required step="1"')}</div></div>${area('Additional parameters (optional JSON object)','additional_params')}`,async form=>{
            const data=Object.fromEntries(form); data.is_dtmf=form.has('is_dtmf'); data.submenu_template_id ||= null;
            data.additional_params=data.additional_params.trim() ? JSON.parse(data.additional_params):{};
            if(!data.additional_params || Array.isArray(data.additional_params) || typeof data.additional_params!=='object')throw new Error('Additional parameters must be a JSON object.');
            if(data.start_time.length===5)data.start_time+=':00'; await api('/campaigns',data);
        },'Save draft');
    }
    async function batches(id,page=1) {
        batchCampaign=id;
        const data=await api(`/campaigns/${id}/batches?page=${page}`);
        open('Campaign submissions',table(['Recipients','Status','Submitted','Actions'],data.data.map(r=>`<tr><td>${escape(r.recipient_count)}</td><td>${badge(r.status)}<div class="small text-danger">${escape(r.error || '')}</div></td><td>${escape(r.created_at)}</td><td>${overview.can_manage && r.status==='queued' ? button('Cancel unsent','cancel',r.public_id):'—'}</td></tr>`),data,'batches'),null);
    }
    async function handle(type,id) {
        if(type.startsWith('page-'))return type==='page-batches' ? batches(batchCampaign,Number(id)):load(type.slice(5),Number(id));
        if(type==='upload')return open('New voice template',`<p class="text-muted">MP3 or WAV, maximum 30 seconds and 10 MB. This is workspace review, not provider approval.</p>${field('Template name','name','text','required maxlength="120"')}${area('Script / transcript (optional)','script','maxlength="4000"')}${field('Audio recording','audio','file','required accept=".mp3,.wav,audio/mpeg,audio/wav"')}`,form=>api('/templates',form),'Submit for workspace review');
        if(type==='review')return open('Workspace template review',`<div class="mb-3"><label class="form-label" for="voice-review">Decision</label><select id="voice-review" name="status" class="form-select"><option value="approved">Approve in workspace</option><option value="rejected">Reject</option></select></div>${area('Review note','note','maxlength="1000"')}`,form=>api(`/templates/${id}/review`,Object.fromEntries(form)));
        if(type==='create')return create();
        if(type==='register')return open('Register campaign','<p>This sends the approved recording and campaign schedule to HSPSMS. No recipient calls are sent yet.</p>',()=>api(`/campaigns/${id}/register`,{}),'Register with provider');
        if(type==='send') {
            const key=crypto.randomUUID();
            open('Send voice calls',`<p>Up to 10,000 Indian mobile numbers, delivered in batches of 500. Calls may incur provider charges.</p>${area('Recipient numbers (comma-separated or one per line)','numbers','required')}${field('Import one-column UTF-8 CSV / TXT (optional)','import','file','accept=".csv,.txt"')}<div class="form-check"><input class="form-check-input" type="checkbox" id="voice-consent" name="consent_confirmed" required><label class="form-check-label" for="voice-consent">I have permission to call these recipients and confirm this paid submission.</label></div>`,form=>api(`/campaigns/${id}/push`,{numbers:form.get('numbers'),request_key:key,consent_confirmed:form.has('consent_confirmed')}),'Confirm & queue calls');
            $('voice-import').addEventListener('change',async e=>{try {const f=e.target.files[0];if(!f)return;if(f.size>200000)throw new Error('Import file must be smaller than 200 KB.');$('voice-numbers').value=(await f.text()).replace(/^(phone|mobile|number)\s*\r?\n/i,'');}catch(error){$('voiceModalError').textContent=error.message;}});
            return;
        }
        if(type==='batches')return batches(id);
        if(type==='cancel'){await api(`/campaigns/${batchCampaign}/batches/${id}/cancel`,{});return batches(batchCampaign);}
        if(type==='export') {
            const blob=await api(`/reports/export?${new URLSearchParams(filters())}`,undefined,true);
            const a=document.createElement('a'),url=URL.createObjectURL(blob);a.href=url;a.download='voice-call-reports.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);notice('Call report downloaded.');
        }
    }
    document.addEventListener('click',event=>{
        const button=event.target.closest('[data-voice-action]');if(!button || button.disabled)return;
        button.disabled=true;
        handle(button.dataset.voiceAction,button.dataset.id).catch(error=>{
            if($('voiceModal').classList.contains('show'))$('voiceModalError').textContent=error.message;else notice(error.message,true);
        }).finally(()=>button.disabled=false);
    });
    $('voiceRefresh').addEventListener('click',()=>run(refresh));
    $('voiceReportFilter').addEventListener('submit',event=>{event.preventDefault();run(()=>load('reports',1));});
    $('voiceReportFilter').addEventListener('reset',()=>setTimeout(()=>run(()=>load('reports',1)),0));
    run(refresh);
});
