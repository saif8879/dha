<div id="videoJobStatus" class="position-fixed top-0 start-0 w-100 h-100 d-none align-items-center justify-content-center p-4"
     style="background:rgba(4,24,58,.92);z-index:2000" role="status" aria-live="polite">
    <div class="text-center text-white" style="max-width:32rem">
        <div class="spinner-border mb-4" aria-hidden="true"></div>
        <h3 id="videoJobStage"></h3>
        <p id="videoJobHint"></p>
        <a id="videoJobLink" class="btn btn-outline-light" hidden
           href="{{ route('admin.integrations-system.scheduled-jobs') }}">View scheduled work</a>
    </div>
</div>
<script>
function showVideoJobStatus(job) {
    const box = document.getElementById('videoJobStatus');
    box.classList.toggle('d-none', !job);
    box.classList.toggle('d-flex', !!job);
    if (!job) return;

    const accepted = job.status !== 'submitting';
    const processing = job.status === 'processing';
    document.getElementById('videoJobStage').textContent = !accepted ? 'Submitting your video request'
        : processing ? 'Processing your video' : 'Video queued';
    document.getElementById('videoJobHint').textContent = !accepted ? 'Please keep this page open.'
        : processing ? 'You can leave this page. The finished video will appear in your Video Library.'
        : 'Waiting for a worker to start. Your request is saved and will continue in the background.';
    document.getElementById('videoJobLink').hidden = !accepted;
}
</script>
