(async function () {
  const A = window.DhanodeAi;
  const notice = document.getElementById('imageAlert');
  const ambassadorMode = document.getElementById('with');
  let cfg;
  let enhanced = false;
  let timer;
  const err = (error) => {
    notice.innerHTML = '<div class="alert alert-danger">' + A.escape(error.message) + '</div>';
  };
  const req = async (url, options = {}) => {
    const response = await fetch(url, {
      credentials: 'same-origin',
      ...options,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        ...(options.headers || {}),
      },
    });
    const json = await response.json().catch(() => ({}));
    if (!response.ok) {
      throw new Error(Object.values(json.errors || {}).flat().join(' ') || json.message || 'Request failed');
    }
    return json;
  };
  const scheduledAt = () => imageSchedule.value ? new Date(imageSchedule.value).toISOString() : null;
  const payload = () => {
    const data = {
      prompt: imagePrompt.value.trim(),
      aspect_ratio: imageRatio.value,
      style: imageStyle.value,
      model_id: Number(imageModel.value),
      specialized_prompt: enhanced,
      use_brand_ambassador: ambassadorMode.checked,
      brand_ambassador_id: ambassadorMode.checked ? ambassador.value : null,
    };
    if (A.branch) data.branch_id = A.branch;
    if (scheduledAt()) {
      data.scheduled_at = scheduledAt();
      data.schedule_frequency = imageFrequency.value;
      data.auto_prompt = imageAutoPrompt.checked;
      if (imageUntil.value) data.schedule_until = new Date(imageUntil.value + 'T23:59:59').toISOString();
    }
    return data;
  };
  const progress = (percent, text) => {
    imageLoader.classList.remove('d-none');
    imageLoader.classList.add('d-flex');
    imageProgress.style.width = percent + '%';
    imageProgressText.textContent = text || percent + '%';
  };
  const stop = () => {
    imageLoader.classList.add('d-none');
    imageLoader.classList.remove('d-flex');
  };
  const poll = async (id) => {
    try {
      const data = await req('/admin/ai-content/image-generation/jobs/' + id);
      progress(data.progress, data.status === 'processing' ? 'Generating in background...' : data.status);
      if (data.status === 'completed') {
        clearInterval(timer);
        stop();
        const result = data.result;
        // Keep the shown balance right, so the button is switched off when the credits run out.
        if (cfg) {
          cfg.wallet_balance = Math.max(0, Number(cfg.wallet_balance || 0) - Number(result.credits_charged || 0));
          wallet.textContent = A.money(cfg.wallet_balance);
        }
        updateCost();
        imageResult.innerHTML =
          '<img src="' + A.escape(result.image_url) + '" class="img-fluid rounded-3 mb-3">' +
          '<strong>' + A.escape(result.model) + '</strong>' +
          '<span class="float-end">' + result.credits_charged + ' credits</span>' +
          '<div class="small text-muted">' + A.escape(result.style || '') + '</div>' +
          '<a href="' + A.escape(result.image_url) + '" download class="btn btn-outline-primary mt-3">Download</a>';
        notice.innerHTML = '<div class="alert alert-success">Image generated and added to your Library.</div>';
      }
      if (data.status === 'failed') {
        clearInterval(timer);
        stop();
        updateCost();
        err(new Error(data.error || 'Generation failed. Reserved credits were refunded.'));
      }
    } catch (_) {
      imageProgressText.textContent = 'Still running in background - reconnecting...';
    }
  };
  try {
    cfg = await A.api('/businesses/' + A.business + '/image-generation/configuration');
    wallet.textContent = A.money(cfg.wallet_balance);
    promptCost.textContent = cfg.prompt_generation_credits;
    imageStyle.innerHTML = cfg.styles.map((item) => '<option>' + A.escape(item) + '</option>').join('');
    imageRatio.innerHTML = cfg.aspect_ratios.map((item) => '<option>' + item + '</option>').join('');
    // A model without its key on the server is listed but cannot be chosen, like on the video pages.
    imageModel.innerHTML = (cfg.default_image_model_id ? '' : '<option value="">No image model is available right now</option>') + cfg.image_models.map((item) =>
      '<option value="' + item.id + '"' + (item.available ? '' : ' disabled') + '>' + A.escape(item.name) + ' - ' + item.credits + ' credits' + (item.available ? '' : ' (not available)') + '</option>'
    ).join('');
    imageModel.value = cfg.default_image_model_id || '';
    if (!cfg.default_image_model_id) {
      err(new Error('No image model is set up on Dhanode yet, so images cannot be generated right now. Please contact support.'));
    }
    ambassador.innerHTML = cfg.brand_ambassadors.map((item) =>
      '<option value="' + item.public_id + '">' + A.escape(item.name) + '</option>'
    ).join('');
  } catch (error) {
    err(error);
  }
  function updateCost() {
    const model = (cfg?.image_models || []).find((item) => String(item.id) === imageModel.value);
    imageCost.textContent = model?.credits || '-';
    A.gate(generateImage, document.getElementById('imageGateNote'), model?.credits, cfg?.wallet_balance, Boolean(model?.available));
  }
  updateCost();
  imageModel.onchange = updateCost;
  ambassadorMode.onchange = without.onchange = () => {
    ambWrap.classList.toggle('d-none', !ambassadorMode.checked);
  };
  imagePrompt.oninput = () => enhanced = false;
  enhanceImage.onclick = async () => {
    if (!imagePrompt.value.trim()) return err(new Error('Enter a creative brief first.'));
    try {
      const data = await A.post('/businesses/' + A.business + '/content/prompts/generate', payload(), 'web-image-prompt-' + Date.now());
      imagePrompt.value = data.prompt;
      imageStyle.value = data.style || imageStyle.value;
      enhanced = true;
    } catch (error) {
      err(error);
    }
  };
  imageSchedule.onchange = () => {
    generateImage.querySelector('span').textContent = scheduledAt() ? 'Schedule Visual' : 'Generate Visual';
  };
  generateImage.onclick = async () => {
    if (!imagePrompt.value.trim()) return err(new Error('Creative brief is required.'));
    generateImage.disabled = true;
    progress(5, 'Reserving credits and creating job...');
    try {
      const data = await req('/admin/ai-content/image-generation/jobs', {
        method: 'POST',
        headers: { 'Idempotency-Key': 'web-image-' + Date.now() },
        body: JSON.stringify(payload()),
      });
      if (scheduledAt() && new Date(scheduledAt()) > new Date()) {
        stop();
        updateCost();
        notice.innerHTML = '<div class="alert alert-success">Scheduled ' + data.occurrences + ' generation(s). Results will appear in Library.</div>';
        return;
      }
      await poll(data.job_id);
      timer = setInterval(() => poll(data.job_id), 3000);
    } catch (error) {
      stop();
      updateCost();
      err(error);
    }
  };
})();
