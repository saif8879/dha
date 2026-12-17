<?php

namespace App\Services\Billing;

use App\Models\AiModel;
use App\Models\CreditRateCard;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\Video\VideoProviderManager;
use App\Services\Platform\FeatureReadiness;
use Illuminate\Support\Facades\DB;

/**
 * The paid AI actions that are not in config/monthly-bundle.json, priced from the same place the app charges them,
 * so the pricing page cannot drift from what a customer pays:
 * - AI videos and motion videos (the same models): the rate cards that Generation control edits;
 * - AI prompt writing for images and videos: the same rate cards;
 * - AI captions and LinkedIn posts: config/instagram.php and config/linkedin.php;
 * - AI brand ambassadors: the monthly credits on each ambassador in the marketplace.
 */
final class CreditPriceList
{
    /** What MarketingImageService charges for prompt writing when no rate card is set. */
    private const PROMPT_FALLBACK_CREDITS = 2;

    public function __construct(
        private readonly FeatureReadiness $ready,
        private readonly VideoProviderManager $videoProviders,
    ) {}

    /** @return array<int, array{code: string, name: string, unit: string, credits: string, price: array<string, string>, ready: bool}> */
    public function rows(): array
    {
        return array_values(array_filter([
            $this->row('ai_video', 'AI video or motion video', 'per video', $this->videoCredits(), $this->ready->video()),
            $this->row('ai_prompt', 'AI prompt writing for images and videos', 'per prompt', $this->promptCredits()),
            $this->row('social_caption', 'AI caption and hashtags for Instagram or Threads', 'per caption', [(int) config('instagram.ai_credits_per_caption', 1)]),
            $this->row('linkedin_post', 'AI-written LinkedIn post', 'per post', [(int) config('linkedin.ai_credits_per_post', 1)]),
            $this->row('brand_ambassador', 'AI brand ambassador', 'per month', $this->ambassadorCredits()),
        ]));
    }

    /** ₹10, $0.125 or ₹0.25: whole paise or cents when the units allow it, otherwise to the smallest digit. */
    public static function price(int $units, string $currency): string
    {
        $per = MonthlyBundle::unitsPerMinor($currency);
        if ($units % $per === 0) {
            return MonthlyBundle::money(intdiv($units, $per), $currency);
        }
        $value = rtrim(number_format($units / ($per * 100), 6, '.', ''), '0');

        return MonthlyBundle::symbol($currency).$value;
    }

    /** @param array<int, int> $credits One price, or the cheapest and dearest when it depends on the model. */
    private function row(string $code, string $name, string $unit, array $credits, bool $ready = true): ?array
    {
        $credits = array_values(array_filter($credits, fn (int $c) => $c > 0));
        if ($credits === []) {
            return null; // Free, or nothing on sale: no price to show.
        }
        $min = min($credits) * MonthlyBundle::UNITS_PER_CREDIT;
        $max = max($credits) * MonthlyBundle::UNITS_PER_CREDIT;
        $span = fn (callable $show) => $min === $max ? $show($min) : $show($min).' to '.$show($max);

        return [
            'code' => $code, 'name' => $name, 'unit' => $unit, 'ready' => $ready,
            'credits' => $span(fn (int $units) => MonthlyBundle::credits($units, false)),
            'price' => ['INR' => $span(fn (int $units) => self::price($units, 'INR')), 'USD' => $span(fn (int $units) => self::price($units, 'USD'))],
        ];
    }

    /** @return array<int, int> The price of every video model that can be used, or of every listed one while none can. */
    private function videoCredits(): array
    {
        $models = AiModel::with('provider')->where('model_type', 'video')->where('is_active', true)->get();
        $usable = $models->filter(fn (AiModel $model) => $this->videoProviders->configured($model));
        $videos = app(MarketingVideoService::class);

        return ($usable->isNotEmpty() ? $usable : $models)->map(fn (AiModel $model) => (int) $videos->creditsForModel($model))->all();
    }

    /** @return array<int, int> */
    private function promptCredits(): array
    {
        $rates = CreditRateCard::where('feature_code', 'ai_marketing_prompt')->where('is_active', '1')->get()
            ->map(fn (CreditRateCard $rate) => max(1, (int) ($rate->minimum_credits ?: $rate->credits_per_unit)))->all();

        return $rates ?: [self::PROMPT_FALLBACK_CREDITS];
    }

    /** @return array<int, int> */
    private function ambassadorCredits(): array
    {
        return DB::table('brand_ambassadors')->where('status', 'available')->pluck('monthly_credits')->map(fn ($c) => (int) $c)->all();
    }
}
