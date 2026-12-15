import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../../resources/views/admin/ai-content/_api-script.blade.php', import.meta.url), 'utf8')
    .split('<script>')[1].split('</script>')[0].replace(/@json\([^)]+\)/g, 'null');

function studio(responses) {
    const calls = [];
    const window = {};
    runInNewContext(script, {
        window,
        document: { querySelector: () => null },
        setTimeout: resolve => resolve(),
        fetch: async (url, options) => {
            calls.push([options.method ?? 'GET', url]);
            assert.ok(responses.length, 'Unexpected extra request');
            const reply = responses.shift();
            return { ok: true, json: async () => reply };
        },
    });
    return { calls, submit: window.DhanodeAi.submitVideoJob };
}

for (const name of ['video-generation', 'motion-studio']) {
    const path = '/admin/ai-content/' + name + '/jobs';
    test(name + ' keeps the original ID across repeated legacy status responses', async () => {
        const { calls, submit } = studio([
            { job_id: 42, status: 'queued' },
            { id: 42, status: 'queued' },
            { status: 'processing' },
            { id: 42, status: 'completed', result: { video_url: '/clip.mp4' } },
        ]);
        const result = await submit(path, {}, 'test');
        assert.equal(result.result.video_url, '/clip.mp4');
        assert.deepEqual(calls, [['POST', path], ...Array(3).fill(['GET', path + '/42'])]);
    });
}

test('invalid enqueue IDs never produce a status request or a second submission', async () => {
    for (const job_id of [undefined, null, 'undefined', 'null', 0, -1, true, [], '1/2', 3.5]) {
        const { calls, submit } = studio([{ status: 'queued', job_id }]);
        await assert.rejects(submit('/jobs', {}, 'test'), /invalid video job ID/);
        assert.deepEqual(calls, [['POST', '/jobs']]);
    }
});

test('scheduled submissions skip polling and failed jobs stop polling', async () => {
    const scheduled = studio([{ status: 'scheduled', job_id: 5 }]);
    assert.equal((await scheduled.submit('/jobs', {}, 'test')).status, 'scheduled');
    assert.deepEqual(scheduled.calls, [['POST', '/jobs']]);
    const failed = studio([{ job_id: '6', status: 'queued' }, { status: 'failed', error: 'Failed' }]);
    assert.equal((await failed.submit('/jobs', {}, 'test')).error, 'Failed');
    assert.deepEqual(failed.calls, [['POST', '/jobs'], ['GET', '/jobs/6']]);
});
