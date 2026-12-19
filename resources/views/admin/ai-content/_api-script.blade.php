{{-- Links and AI Training state for the "why is this button off" note (see gate() below). --}}
@php($aiStudioGate = ['wallet' => route('admin.billing-credits.credit-wallet'), 'training' => route('admin.ai-training.training-session', ['branch_id' => $apiBranch?->public_id ?? 'business']), 'trainingReady' => (bool) ($trainingGate['eligible'] ?? true)])
<script>
window.DhanodeAi = (() => {
  const business = @json($apiBusiness->public_id), branch = @json($apiBranch?->public_id);
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  async function api(path, options = {}) {
    const response = await fetch('/api/v1' + path, {
      credentials: 'same-origin', ...options,
      headers: {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf,'X-Business-Id':business,'X-Requested-With':'XMLHttpRequest',...(options.headers||{})}
    });
    const json = await response.json().catch(() => ({}));
    if (!response.ok || json.success === false) {
      const fields = json.errors || json.error?.fields || {};
      const detail = Object.values(fields).flat().join(' ');
      throw new Error(detail || json.message || `Request failed (${response.status})`);
    }
    return json.data;
  }
  async function web(path, options = {}) {
    const response = await fetch(path, {
      credentials: 'same-origin', ...options,
      headers: {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest',...(options.headers||{})}
    });
    const json = await response.json().catch(() => ({}));
    if (!response.ok || json.success === false) throw new Error(json.message || `Request failed (${response.status})`);
    return json.data ?? json;
  }
  const post = (path, data, key) => api(path, {method:'POST',headers:{'Idempotency-Key':key || `${Date.now()}-${Math.random()}`},body:JSON.stringify(data || {})});
  const webPost = (path, data, key) => web(path, {method:'POST',headers:{'Idempotency-Key':key || `${Date.now()}-${Math.random()}`},body:JSON.stringify(data || {})});
  async function submitVideoJob(path, payload, key, onProgress) {
    const submitted = await webPost(path, payload, key);
    if (['scheduled', 'completed', 'failed'].includes(submitted.status)) return submitted;

    // The enqueue response owns the ID. Older status responses only contain "id".
    const jobId = submitted.job_id ?? submitted.id ?? submitted.job_ids?.[0];
    if (!(typeof jobId === 'string' || Number.isSafeInteger(jobId)) || !/^[1-9]\d*$/.test(String(jobId))) {
      throw new Error('Missing or invalid video job ID. Check Scheduled Work before submitting again.');
    }
    const statusUrl = `${path}/${jobId}`;
    onProgress?.(submitted);
    for (let attempt = 0; attempt < 240; attempt++) {
      await new Promise(resolve => setTimeout(resolve, 5000));
      const current = await web(statusUrl);
      if (['completed', 'failed'].includes(current.status)) return current;
      onProgress?.(current);
    }
    throw new Error('The video may still be in progress. Check Scheduled Work and the Video Library before submitting again.');
  }
  const money = value => new Intl.NumberFormat('en-IN').format(Number(value || 0));
  const escape = value => String(value ?? '').replace(/[&<>'"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
  const walletUrl = @json($aiStudioGate['wallet']), trainingUrl = @json($aiStudioGate['training']), trainingReady = @json($aiStudioGate['trainingReady']);
  // Switches a "create" button off and says why (AI Training not finished for images, or not enough credits).
  // The server still checks both; this only stops people pressing a button that cannot work.
  function gate(button, note, needed, balance, ready = true) {
    let reason = '';
    {{-- Only AI Images have a training rule; the video pages never pass $trainingGate. --}}
    if (!trainingReady) reason = @isset($trainingGate)`Finish AI Training first. <a href="${trainingUrl}">Open AI Training</a>`@else ''@endisset;
    else if (ready && Number(needed) > 0 && Number(balance || 0) < Number(needed)) reason = `You need ${money(needed)} credits and have ${money(balance)}. <a href="${walletUrl}">Top up your wallet</a>`;
    if (button) button.disabled = !!reason || !ready;
    if (note) { note.innerHTML = reason; note.classList.toggle('d-none', !reason); }
    return !reason && ready;
  }
  return {business, branch, api, post, web, webPost, submitVideoJob, money, escape, gate, walletUrl};
})();
</script>
