<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LEGACY_OMNI = 'gemini-omni-1.1-flash-ext';

    private const SEEDREAM = 'doubao-seedream-5-0-lite';

    public function up(): void
    {
        DB::transaction(function () {
            $provider = DB::table('ai_providers')->where('code', 'apimart')->firstOrFail();
            foreach ($this->videos() as $code => [$name, $source, $settings]) {
                $models = DB::table('ai_models')->where('provider_id', $provider->id)->where('model_type', 'video');
                $template = (clone $models)->where('code', $source)->firstOrFail();
                $model = (clone $models)->where('code', $code)->first();
                $rate = $this->rates($model?->id ?? $template->id)
                    ->orderByDesc('is_active')->orderByDesc('id')->firstOrFail();

                $config = array_replace(json_decode($model?->settings ?? '{}', true), [
                    'api_model' => $code, 'camera_control' => 'prompt', 'verify_resolution' => true,
                    'credits' => $rate->minimum_credits ?: $rate->credits_per_unit,
                    'estimated_seconds' => 300, 'audio_control' => 'output_mute',
                    'generate_audio' => false, 'auto_duration' => false,
                ], $settings);
                $values = ['is_active' => true, 'settings' => json_encode($config, JSON_THROW_ON_ERROR), 'updated_at' => now()];
                if ($model) {
                    $models->where('id', $model->id)->update($values);
                    $id = $model->id;
                } else {
                    $id = $models->insertGetId($values + [
                        'provider_id' => $provider->id, 'code' => $code, 'name' => $name,
                        'model_type' => 'video', 'supports_vision' => true, 'created_at' => now(),
                    ]);
                }

                // Reuse the last model-specific price, or the equivalent existing tier.
                // Keep retired rate periods intact for billing history.
                if (! $this->rates($id)->where('is_active', '1')->exists()) {
                    DB::table('credit_rate_cards')->insert([
                        'provider_id' => $provider->id, 'model_id' => $id, 'feature_code' => 'ai_video_generation',
                        'unit_type' => $rate->unit_type, 'unit_size' => $rate->unit_size,
                        'credits_per_unit' => $rate->credits_per_unit, 'minimum_credits' => $rate->minimum_credits,
                        'is_active' => '1', 'effective_from' => now(), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            // Retain old IDs for status polling and historical assets.
            $this->retire($provider->id, [self::LEGACY_OMNI]);
            $this->seedream($provider->id, 'seedream-5-0-pro');
        });
    }

    private function videos(): array
    {
        $wide = ['16:9', '9:16'];
        $ratios = [...$wide, '1:1', '4:3', '3:4', '21:9'];
        $frames = ['standard', 'start_end', 'any_frame'];
        $audio = ['generate_audio' => true, 'audio_control' => 'native'];
        $hd = ['720p', '1080p'];
        $seedance = [
            'payload_family' => 'seedance', 'modes' => $frames, 'ratios' => [...$ratios, 'adaptive'],
            'duration_default' => 5,
        ] + $audio;

        // Use durations supported by both the web and mobile generator (4-30 seconds).
        return [
            'seedance-2.0' => ['Seedance 2.0', 'seedance-2.0', [
                'credential_key' => 'seedance20', 'resolutions' => ['480p', ...$hd],
                'durations' => range(4, 15), 'max_references' => 9,
            ] + $seedance],
            'seedance-2-5-flash' => ['Seedance 2.5 Flash', 'seedance-2.5', [
                'credential_key' => 'seedance25flash', 'resolutions' => ['480p', '720p'],
                'durations' => range(4, 30), 'auto_duration' => true, 'max_references' => 10,
            ] + $seedance],
            'gemini-omni-1.2-flash-ext' => ['Omni Flash 1.2 Ext', self::LEGACY_OMNI, [
                'credential_key' => 'omni', 'payload_family' => 'omni12', 'modes' => $frames,
                'ratios' => $wide, 'resolutions' => ['360p', ...$hd, '4k'],
                'durations' => range(4, 10), 'duration_default' => 10, 'max_references' => 10,
            ]],
            'veo3.1-fast-official' => ['Veo 3.1 Fast Official', 'veo3.1-fast', [
                'credential_key' => 'veo', 'payload_family' => 'veo_official', 'modes' => ['standard', 'start_end'],
                'ratios' => $wide, 'resolutions' => $hd, 'durations' => [8], 'max_references' => 2,
            ] + $audio],
            'kling-v3-omni' => ['Kling v3 Omni', 'kling-v3-omni', [
                'credential_key' => 'kling', 'payload_family' => 'kling', 'modes' => $frames,
                'ratios' => [...$wide, '1:1'], 'resolutions' => [...$hd, '4k'],
                'durations' => range(4, 15), 'duration_default' => 5, 'max_references' => 3,
            ] + $audio],
            'kling-v4' => ['Kling V4', 'kling-v3-omni', [
                'credential_key' => 'kling4', 'payload_family' => 'kling4', 'modes' => $frames,
                'ratios' => [...$wide, '1:1', '21:9'], 'resolutions' => $hd,
                'durations' => range(4, 30), 'duration_default' => 5, 'max_references' => 10,
            ]],
            'grok-imagine-1.5-video-apimart' => ['Grok Imagine 1.5 Video', 'grok-imagine-1.5-video-apimart', [
                'credential_key' => 'grok', 'payload_family' => 'grok', 'modes' => ['standard', 'any_frame'],
                'ratios' => [...$wide, '1:1'], 'resolutions' => ['480p', '720p'],
                'durations' => range(6, 15), 'max_references' => 7,
            ]],
            'MiniMax-Hailuo-2.3' => ['MiniMax Hailuo 2.3', 'MiniMax-Hailuo-2.3', [
                'credential_key' => 'minimax', 'payload_family' => 'minimax', 'modes' => ['standard'],
                'ratios' => ['16:9'], 'resolutions' => ['768p', '1080p'], 'durations' => [6, 10],
                'duration_by_resolution' => ['768p' => [6, 10], '1080p' => [6]], 'max_references' => 1,
            ]],
            'wan3.0-video' => ['Wan 3.0', 'seedance-2.5', [
                'credential_key' => 'wan', 'payload_family' => 'wan', 'modes' => $frames,
                'ratios' => $ratios, 'resolutions' => ['480p', ...$hd],
                'durations' => range(4, 30), 'duration_default' => 5, 'max_references' => 10,
            ] + $audio],
            'pixverse-v7' => ['PixVerse V7', 'seedance-2.5', [
                'credential_key' => 'pixverse', 'payload_family' => 'pixverse', 'modes' => ['standard', 'any_frame'],
                'ratios' => $ratios, 'resolutions' => ['480p', ...$hd],
                'durations' => range(4, 30), 'duration_default' => 5, 'max_references' => 30,
            ] + $audio],
            'viduq4-preview' => ['Vidu Q4 Preview', 'seedance-2.5', [
                'credential_key' => 'vidu', 'payload_family' => 'vidu', 'modes' => $frames,
                'ratios' => [...$wide, '1:1', '4:3', '3:4'], 'resolutions' => ['720p'],
                'durations' => range(4, 15), 'duration_default' => 5, 'max_references' => 9,
            ] + $audio],
        ];
    }

    private function rates(int $id)
    {
        return DB::table('credit_rate_cards')->where('model_id', $id)->where('feature_code', 'ai_video_generation');
    }

    private function retire(int $provider, array $codes): void
    {
        $models = DB::table('ai_models')->where('provider_id', $provider)->where('model_type', 'video')->whereIn('code', $codes);
        foreach ($models->pluck('id') as $id) {
            $this->rates($id)->where('is_active', '1')->update(['is_active' => '0', 'effective_until' => now(), 'updated_at' => now()]);
        }
        $models->update(['is_active' => false, 'updated_at' => now()]);
    }

    private function seedream(int $provider, string $apiModel): void
    {
        $query = DB::table('ai_models')->where('provider_id', $provider)->where('model_type', 'image')->where('code', self::SEEDREAM);
        $row = $query->first();
        if ($row && $row->name === 'Seedream 5.0 Pro') {
            $settings = json_decode($row->settings, true);
            $settings['api_model'] = $apiModel;
            $query->update(['settings' => json_encode($settings, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::transaction(function () {
            $provider = DB::table('ai_providers')->where('code', 'apimart')->value('id');
            $this->retire($provider, array_keys($this->videos()));
            $omni = DB::table('ai_models')->where('provider_id', $provider)->where('code', self::LEGACY_OMNI);
            $id = $omni->value('id');
            $omni->update(['is_active' => true, 'updated_at' => now()]);
            $this->rates($id)->where('id', $this->rates($id)->max('id'))
                ->update(['is_active' => '1', 'effective_until' => null, 'updated_at' => now()]);
            $this->seedream($provider, self::SEEDREAM);
        });
    }
};
