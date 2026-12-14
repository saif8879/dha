<?php

namespace App\Services\Auth;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class OtpDeliveryService
{
    public function send(string $channel, string $destination, string $otp, string $purpose): void
    {
        if (config('auth_otp.delivery_mode') === 'log') {
            logger()->info('OTP delivery simulated', ['channel' => $channel, 'destination' => $this->mask($destination), 'purpose' => $purpose]);
            return;
        }

        $this->guardSendVolume($channel);
        $channel === 'email' ? $this->sendEmail($destination, $otp, $purpose) : $this->sendSms($destination, $otp, $purpose);
    }

    /** Stops one network from triggering an unlimited number of OTP SMS / emails (cost and abuse control). */
    private function guardSendVolume(string $channel): void
    {
        $limit = (int) config($channel === 'email' ? 'auth_otp.max_email_sends_per_ip_per_hour' : 'auth_otp.max_sms_sends_per_ip_per_hour');
        // Routed requests also run under CLI-based HTTP servers and feature tests.
        $ip = app()->runningInConsole() && ! request()->route() ? null : request()->ip();
        if ($limit <= 0 || ! $ip) {
            return;
        }
        $key = 'otp-send:'.($channel === 'email' ? 'email' : 'sms').':'.sha1($ip);
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            logger()->warning('OTP send limit reached for one network', ['channel' => $channel, 'ip' => $ip]);
            $retryAfter = max(1, RateLimiter::availableIn($key));
            $minutes = (int) ceil($retryAfter / 60);
            throw new TooManyRequestsHttpException($retryAfter,
                'Too many codes requested from this network. Try again in '.$minutes.($minutes === 1 ? ' minute.' : ' minutes.'));
        }
        RateLimiter::hit($key, 3600);
    }

    private function sendEmail(string $destination, string $otp, string $purpose): void
    {
        $key = (string) config('services.sendgrid.key');
        if ($key === '') {
            // SECURITY: only a local/testing server with TEMPORARY_LOGIN_OTP_ENABLED=true may write OTPs to the log.
            if (config('auth_otp.temporary_enabled') && app()->environment(['local', 'testing']) && ! app()->isProduction()) {
                logger()->info('Email OTP provider not configured, delivery simulated for local/testing.', ['destination' => $this->mask($destination), 'otp' => $otp]);
                return;
            }
            throw new RuntimeException('Email OTP provider is not configured.');
        }

        $response = Http::timeout(15)->retry(2, 250, throw: false)->withToken($key)
            ->post('https://api.sendgrid.com/v3/mail/send', [
                'personalizations' => [['to' => [['email' => $destination]]]],
                'from' => ['email' => config('mail.from.address'), 'name' => config('mail.from.name')],
                'subject' => 'Your Dhanode verification code',
                'content' => [['type' => 'text/plain', 'value' => "{$otp} is the OTP for Dhanode. Please do not share this OTP with anyone. This message is from Dhanode."]],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Email OTP provider rejected the request.');
        }
    }

    private function sendSms(string $destination, string $otp, string $purpose): void
    {
        $config = config('services.hspsms');
        if (empty($config['url']) || empty($config['username']) || empty($config['api_key']) || empty($config['sender'])) {
            // SECURITY: only a local/testing server with TEMPORARY_LOGIN_OTP_ENABLED=true may write OTPs to the log.
            if (config('auth_otp.temporary_enabled') && app()->environment(['local', 'testing']) && ! app()->isProduction()) {
                logger()->info('SMS OTP provider not configured, delivery simulated for local/testing.', ['destination' => $this->mask($destination), 'otp' => $otp]);
                return;
            }
            throw new RuntimeException('SMS OTP provider is not configured.');
        }

        // Keep the exact DHANOD DLT template supplied by the business owner.
        // Only the generated OTP varies; never hard-code the example code.
        $message = "Your Dhanode login OTP is {$otp}. Valid for 5 minutes. Anyone asking you for this code is trying to enter your account. Do not share it. - Dhanode";
        $number = preg_replace('/[^0-9]+/', '', $destination);
        if (strlen($number) === 12 && str_starts_with($number, '91')) {
            $number = substr($number, 2);
        }
        $response = Http::timeout(15)->retry(2, 250, throw: false)->get($config['url'], [
            'username' => $config['username'],
            'apikey' => $config['api_key'],
            'sendername' => $config['sender'],
            'numbers' => $number,
            'message' => $message,
            'smstype' => $config['type'],
        ]);

        if ($this->smsResponseRejected($response)) {
            // Never log the request URL, credentials, OTP or raw provider body.
            // Some gateways return HTTP 200 even when the SMS was rejected.
            $payload = $response->json();
            $fields = is_array($payload) ? array_change_key_case($payload, CASE_LOWER) : [];
            $code = $fields['errorcode'] ?? $fields['error_code'] ?? $fields['code'] ?? null;
            $body = strtolower($response->body());
            $reasons = array_values(array_filter([
                'insufficient balance', 'insufficient credit', 'invalid api',
                'invalid user', 'authentication failed', 'unauthorized',
                'invalid sender', 'sender id', 'template', 'dlt',
                'whitelist', 'ip address', 'invalid number', 'success',
            ], fn (string $reason) => str_contains($body, $reason)));
            logger()->warning('SMS OTP provider response rejected', [
                'purpose' => $purpose,
                'matches_dhanode_sender' => $config['sender'] === 'DHANOD',
                'http_status' => $response->status(),
                'response_format' => is_array($payload) ? 'json' : 'text',
                'error_code' => is_scalar($code) && preg_match('/^[-0-9]{1,8}$/', (string) $code) ? (string) $code : null,
                'reason_categories' => $reasons,
                'has_error_code_field' => isset($fields['errorcode']) || isset($fields['error_code']),
                'body_length' => strlen($response->body()),
            ]);
            throw new RuntimeException('SMS OTP provider rejected the request.');
        }
    }

    private function smsResponseRejected(Response $response): bool
    {
        if (! $response->successful() || trim($response->body()) === '') {
            return true;
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            return $this->hasSmsFailureText($response->body());
        }

        // Inspect values, not JSON field names: ErrorCode=0 and error=false
        // must not invalidate an otherwise successful gateway submission.
        $rejected = false;
        array_walk_recursive($payload, function ($value, $key) use (&$rejected) {
            $field = strtolower(str_replace('_', '', (string) $key));
            if (in_array($field, ['errorcode', 'error'], true)
                && ! in_array($value, [null, false, 0, '', 'false'], true)
                && (! is_scalar($value) || ! preg_match('/^0+$/', (string) $value))) {
                $rejected = true;
            }
            if ($field === 'success'
                && in_array($value, [false, 0, '0', 'false'], true)) {
                $rejected = true;
            }
            if ($field === 'status' && $value === false) {
                $rejected = true;
            }
            if (is_string($value) && $this->hasSmsFailureText($value)) {
                $rejected = true;
            }
        });

        return $rejected;
    }

    private function hasSmsFailureText(string $value): bool
    {
        $value = preg_replace('/\bno errors?\b/i', '', $value);

        return (bool) preg_match('/error|invalid|failed|failure|rejected|denied|unauthorized|unsuccessful|insufficient/i', $value);
    }

    public function sendRegistrationSuccess(?string $email): void
    {
        if (! $email) {
            return;
        }

        $key = (string) config('services.sendgrid.key');
        if ($key === '') {
            throw new RuntimeException('Registration email provider is not configured.');
        }

        $response = Http::timeout(15)->retry(2, 250, throw: false)->withToken($key)->post('https://api.sendgrid.com/v3/mail/send', [
            'personalizations' => [['to' => [['email' => $email]]]],
            'from' => ['email' => config('mail.from.address'), 'name' => config('mail.from.name')],
            'subject' => 'Welcome to Dhanode',
            'content' => [['type' => 'text/plain', 'value' => 'Your Dhanode registration is complete. Your workspace is ready and you can now log in.']],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Registration email provider rejected the request.');
        }
    }

    private function mask(string $value): string
    {
        $at = strpos($value, '@');
        return $at !== false ? substr($value, 0, 1).'***'.substr($value, $at) : str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
    }
}
