<?php

namespace App\Console\Commands;

use App\Services\Billing\CheckoutService;
use App\Services\Payments\RazorpayGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

final class CheckRazorpay extends Command
{
    protected $signature = 'billing:razorpay-check
        {--live : Require a live key instead of a test key}
        {--verify-api : Make a read-only Payment Links API request}';

    protected $description = 'Check the Razorpay setup without creating orders or revealing credentials';

    public function handle(RazorpayGateway $gateway, CheckoutService $checkout): int
    {
        $url = rtrim((string) config('app.url'), '/');
        $https = filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https'
            && ! array_intersect(['user', 'pass', 'query', 'fragment'], array_keys(parse_url($url)));
        $checks = [
            'RAZORPAY_KEY_ID ('.($gateway->mode() ?? 'missing or invalid').')' => $gateway->mode() !== null,
            'RAZORPAY_KEY_SECRET' => filled(config('services.razorpay.key_secret')),
            'RAZORPAY_WEBHOOK_SECRET (separate secret)' => $gateway->hasWebhookSecret(),
            'RAZORPAY_BASE_URL' => rtrim((string) config('services.razorpay.base_url'), '/') === 'https://api.razorpay.com',
            'HTTPS APP_URL' => $https,
            'Razorpay selected for checkout' => $checkout->provider() === 'razorpay',
            'Callback and webhook routes registered' => Route::has('payments.razorpay.callback') && Route::has('api.v1.185'),
        ];
        if ($this->option('live')) {
            $checks['Live key required'] = $gateway->mode() === 'live';
        }
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? 'OK   ' : 'FAIL ').$label);
        }
        if ($https) {
            $this->line('Webhook URL  '.$url.'/api/v1/webhooks/payments/razorpay');
        }
        if ($this->option('verify-api') && $gateway->apiConfigured()) {
            if ($error = $gateway->accessError()) {
                $this->error($error);

                return self::FAILURE;
            }
            $this->info('Payment Links read access verified.');
        } else {
            $this->line('API access unchecked. Use --verify-api with configured API keys for a read-only check.');
        }
        if (in_array(false, $checks, true)) {
            $this->error('Razorpay configuration is incomplete.');

            return self::FAILURE;
        }
        $this->warn('Verify webhook delivery and settlement with a test purchase before going live.');

        return self::SUCCESS;
    }
}
