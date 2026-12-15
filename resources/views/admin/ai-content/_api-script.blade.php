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
  return {business, branch, api, post, web, webPost, submitVideoJob, money, escape};
})();
</script>
