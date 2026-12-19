<?php

namespace Tests\Unit;

use App\Models\AiModel;
use App\Models\AiProvider;
use App\Services\AI\Video\ApimartVideoProviderAdapter;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApimartVideoProviderAdapterTest extends TestCase
{
    public function test_it_routes_every_model_family_through_its_own_key_and_payload(): void
    {
        $this->configureKeys();
        Http::fake(fn (Request $request) => Http::response(['data' => [['task_id' => 'task-'.$request['model']]]], 200));
        $adapter = app(ApimartVideoProviderAdapter::class);
        $definitions = [
            ['gemini-omni-1.1-flash-ext', 'omni', 'omni_ext', 'omni-key', '4k', 6, ['resolution' => '4k', 'aspect_ratio' => '16:9']],
            ['veo3.1-fast', 'omni', 'veo', 'omni-key', '1080p', 8, ['resolution' => '1080p', 'aspect_ratio' => '16:9']],
            ['seedance-2.5', 'seedance25', 'seedance', 'seedance25-key', '1080p', 10, ['resolution' => '1080p', 'size' => '16:9', 'generate_audio' => true]],
            ['seedance-2.0', 'seedance20', 'seedance', 'seedance20-key', '1080p', 10, ['resolution' => '1080p', 'size' => '16:9', 'generate_audio' => true]],
            ['kling-v3-omni', 'kling', 'kling', 'kling-key', '4k', 10, ['mode' => '4k', 'aspect_ratio' => '16:9', 'audio' => true]],
            ['grok-imagine-1.5-video-apimart', 'grok', 'grok', 'grok-key', '720p', 10, ['resolution' => '720p', 'size' => '16:9']],
            ['MiniMax-Hailuo-2.3', 'minimax', 'minimax', 'minimax-key', '1080p', 6, ['resolution' => '1080p', 'prompt_optimizer' => false]],
        ];

        foreach ($definitions as [$code, $credential, $family, $key, $resolution, $duration, $expected]) {
            $model = $this->model($code, $credential, $family);
            $started = $adapter->start($model, ['prompt' => 'A premium launch film'], [
                'aspectRatio' => '16:9',
                'resolution' => $resolution,
                'durationSeconds' => $duration,
                'generateAudio' => true,
            ]);

            $this->assertNotEmpty($started['operation']);
            Http::assertSent(function (Request $request) use ($code, $key, $expected): bool {
                if ($request->url() !== 'https://api.apimart.test/v1/videos/generations' || $request['model'] !== $code) {
                    return false;
                }
                foreach ($expected as $field => $value) {
                    if ($request[$field] !== $value) {
                        return false;
                    }
                }

                return $request->hasHeader('Authorization', 'Bearer '.$key);
            });
        }

    }

    public function test_upload_and_status_requests_keep_using_the_selected_model_key(): void
    {
        $this->configureKeys();
        Http::fake([
            'https://api.apimart.test/v1/uploads/images' => Http::response(['data' => ['url' => 'https://cdn.test/reference.png']], 200),
            'https://api.apimart.test/v1/videos/generations' => Http::response(['data' => [['task_id' => 'task-123']]], 200),
            'https://api.apimart.test/v1/tasks/task-123*' => Http::response(['data' => ['status' => 'completed', 'result' => ['videos' => [['url' => ['https://cdn.test/video.mp4']]]]]], 200),
        ]);
        $model = $this->model('seedance-2.5', 'seedance25', 'seedance');
        $adapter = app(ApimartVideoProviderAdapter::class);

        $started = $adapter->start($model, [
            'prompt' => 'A launch film',
            'image' => ['mimeType' => 'image/png', 'bytesBase64Encoded' => base64_encode('image-bytes')],
        ], ['aspectRatio' => '16:9', 'resolution' => '1080p', 'durationSeconds' => 10, 'generateAudio' => true]);
        $status = $adapter->status($model, $started['operation']);

        $this->assertTrue($status['done']);
        $this->assertNull($status['error']);
        $this->assertSame('https://cdn.test/video.mp4', $status['video_url']);
        Http::assertSentCount(3);
        foreach (Http::recorded() as [$request]) {
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer seedance25-key'));
        }
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/v1/videos/generations')
            && $request['model'] === 'seedance-2.5'
            && $request['size'] === 'adaptive'
            && $request['image_with_roles'][0]['role'] === 'first_frame');
    }

    public function test_veo_and_kling_omni_images_use_their_documented_image_contracts(): void
    {
        $this->configureKeys();
        $image = ['mimeType' => 'image/png', 'bytesBase64Encoded' => base64_encode('image-bytes')];
        $adapter = app(ApimartVideoProviderAdapter::class);

        Http::fake([
            'https://api.apimart.test/v1/uploads/images' => Http::response(['url' => 'https://cdn.test/reference.png']),
            'https://api.apimart.test/v1/videos/generations' => Http::response(['data' => [['task_id' => 'task-omni']]]),
        ]);
        $adapter->start(
            $this->model('veo3.1-fast', 'omni', 'veo'),
            ['prompt' => 'Animate this frame', 'image' => $image],
            ['aspectRatio' => '16:9', 'resolution' => '1080p', 'durationSeconds' => 8, 'inputMode' => 'standard']
        );
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/v1/videos/generations')
            && $request['model'] === 'veo3.1-fast'
            && $request['generation_type'] === 'frame'
            && count($request['image_urls']) === 1);

        Http::fake([
            'https://api.apimart.test/v1/uploads/images' => Http::response(['url' => 'https://cdn.test/reference.png']),
            'https://api.apimart.test/v1/videos/generations' => Http::response(['data' => [['task_id' => 'task-kling']]]),
        ]);
        $adapter->start(
            $this->model('kling-v3-omni', 'kling', 'kling'),
            ['prompt' => 'Move between these frames', 'image' => $image, 'lastFrame' => $image],
            ['aspectRatio' => '16:9', 'resolution' => '720p', 'durationSeconds' => 5, 'inputMode' => 'start_end']
        );
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/v1/videos/generations')
            && $request['model'] === 'kling-v3-omni'
            && count($request['image_with_roles']) === 2
            && $request['image_with_roles'][0]['role'] === 'first_frame'
            && $request['image_with_roles'][1]['role'] === 'last_frame'
            && ! isset($request['image_urls']));
    }

    public function test_new_models_distinguish_first_frames_and_subject_references(): void
    {
        $this->configureKeys();
        config(['services.apimart.key' => 'shared-key', 'services.apimart.keys.veo' => 'veo-key', 'services.apimart.keys.omni' => null]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.apimart.test/v1/uploads/images' => Http::response(['url' => 'https://cdn.test/frame.png']),
            'https://api.apimart.test/v1/videos/generations' => Http::response(['data' => [['task_id' => 'job']]]),
        ]);
        $adapter = app(ApimartVideoProviderAdapter::class);
        $image = ['mimeType' => 'image/png', 'bytesBase64Encoded' => base64_encode('image')];
        foreach (['veo3.1-fast-official', 'gemini-omni-1.2-flash-ext', 'kling-v4', 'viduq4-preview'] as $code) {
            $adapter->start($this->model($code, '', ''), ['prompt' => 'A walk', 'image' => $image, 'lastFrame' => $image],
                ['inputMode' => 'start_end', 'durationSeconds' => 8]);
            Http::assertSent(fn ($r) => ($r['model'] ?? null) === $code && isset($r['first_frame_image'], $r['last_frame_image'])
                && $r->hasHeader('Authorization', 'Bearer '.($code === 'veo3.1-fast-official' ? 'veo-key' : 'shared-key')));
        }
        foreach (['gemini-omni-1.2-flash-ext', 'kling-v4', 'viduq4-preview', 'wan3.0-video', 'pixverse-v7'] as $code) {
            $adapter->start($this->model($code, '', ''), ['prompt' => 'A walk', 'referenceImages' => [['image' => $image]]],
                ['inputMode' => 'any_frame']);
            Http::assertSent(fn ($r) => ($r['model'] ?? null) === $code && match ($code) {
                'viduq4-preview', 'wan3.0-video' => data_get($r->data(), 'image_with_roles.0.role') === 'reference_image',
                'pixverse-v7' => data_get($r->data(), 'image_references.0.url') === 'https://cdn.test/frame.png',
                default => ($r['omni_reference_task_type'] ?? null) === 'reference' && count($r['image_urls']) === 1,
            });
        }
    }

    public function test_muse_submits_each_image_mode_with_its_own_key_and_native_audio(): void
    {
        $this->configureKeys();
        config(['services.apimart.key' => 'shared-key', 'services.apimart.keys.muse' => 'muse-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.apimart.test/v1/uploads/images' => Http::sequence()
                ->push(['url' => 'https://cdn.test/first.png'])
                ->push(['url' => 'https://cdn.test/first.png'])
                ->push(['url' => 'https://cdn.test/last.png'])
                ->push(['url' => 'https://cdn.test/reference.png']),
            'https://api.apimart.test/v1/videos/generations' => Http::response(['data' => [['task_id' => 'muse-job']]]),
            'https://api.apimart.test/v1/tasks/muse-job*' => Http::response([
                'data' => ['status' => 'completed', 'result' => ['videos' => [['url' => ['https://cdn.test/muse.mp4']]]]],
            ]),
        ]);
        $adapter = app(ApimartVideoProviderAdapter::class);
        $model = $this->model('muse-video-2-ext', '', '');
        $image = ['mimeType' => 'image/png', 'bytesBase64Encoded' => base64_encode('image')];
        $cases = [
            ['standard', [], []],
            ['standard', ['image' => $image], ['generation_type' => 'frame', 'image_urls' => ['https://cdn.test/first.png']]],
            ['start_end', ['image' => $image, 'lastFrame' => $image], ['generation_type' => 'first_last', 'image_urls' => ['https://cdn.test/first.png', 'https://cdn.test/last.png']]],
            ['any_frame', ['referenceImages' => [['image' => $image]]], ['generation_type' => 'reference', 'image_urls' => ['https://cdn.test/reference.png']]],
        ];
        foreach ($cases as [$inputMode, $images, $expected]) {
            $this->assertSame('muse-job', $adapter->start($model, ['prompt' => 'A walk'] + $images, [
                'inputMode' => $inputMode, 'durationSeconds' => 30, 'aspectRatio' => 'adaptive', 'generateAudio' => false,
            ])['operation']);
            Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer muse-key')
                && $request->data() === [
                    'model' => 'muse-video-2-ext', 'prompt' => 'A walk', 'duration' => 30,
                    'resolution' => '720p', 'aspect_ratio' => 'auto', 'generate_audio' => false,
                ] + $expected);
        }
        $status = $adapter->status($model, 'muse-job');
        $this->assertTrue($status['done']);
        $this->assertSame('https://cdn.test/muse.mp4', $status['video_url']);
    }

    public function test_a_model_uses_the_shared_key_when_its_specific_key_is_missing(): void
    {
        $this->configureKeys();
        config()->set('services.apimart.key', 'shared-key');
        config()->set('services.apimart.keys.kling', null);

        $adapter = app(ApimartVideoProviderAdapter::class);
        $model = $this->model('kling-v3-omni', 'kling', 'kling');
        $this->assertTrue($adapter->configured($model));

        config()->set('services.apimart.key', null);
        $this->assertFalse($adapter->configured($model));
    }

    public function test_it_maps_failed_provider_state_to_a_safe_error(): void
    {
        $this->configureKeys();
        Http::fake(['https://api.apimart.test/v1/tasks/task-failed*' => Http::response(['data' => ['status' => 'failed', 'error' => ['message' => 'Prompt rejected']]], 200)]);

        $status = app(ApimartVideoProviderAdapter::class)->status(
            $this->model('seedance-2.5', 'seedance25', 'seedance'),
            'task-failed'
        );

        $this->assertTrue($status['done']);
        $this->assertSame('Prompt rejected', $status['error']);
    }

    public function test_apimart_api_requests_are_forced_over_ipv4_for_key_allowlisting(): void
    {
        $source = file_get_contents(app_path('Services/AI/Video/ApimartVideoProviderAdapter.php'));

        $this->assertIsString($source);
        $this->assertStringContainsString("->withOptions(['force_ip_resolve' => 'v4'])", $source);
    }

    private function configureKeys(): void
    {
        config()->set('services.apimart', [
            'key' => null,
            'keys' => [
                'omni' => 'omni-key',
                'seedance25' => 'seedance25-key',
                'seedance20' => 'seedance20-key',
                'kling' => 'kling-key',
                'grok' => 'grok-key',
                'minimax' => 'minimax-key',
            ],
            'base_url' => 'https://api.apimart.test',
            'video_model' => 'seedance-2.5',
            'submit_timeout' => 30,
        ]);
    }

    private function model(string $code, string $credential, string $family): AiModel
    {
        $provider = (new AiProvider)->forceFill(['code' => 'apimart']);
        $model = (new AiModel)->forceFill([
            'code' => $code,
            'settings' => ['api_model' => $code, 'credential_key' => $credential, 'payload_family' => $family],
        ]);
        $model->setRelation('provider', $provider);

        return $model;
    }
}
