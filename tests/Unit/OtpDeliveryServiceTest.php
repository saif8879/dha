<?php

namespace Tests\Unit;

use App\Services\Auth\OtpDeliveryService;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class OtpDeliveryServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['auth_otp.delivery_mode' => 'provider', 'services.hspsms' => [
            'url' => 'https://sms.test/sendSMS', 'username' => 'test-user',
            'api_key' => 'test-key', 'sender' => 'DHANOD', 'type' => 'TRANS',
        ]]);
        Http::preventStrayRequests();
    }

    public static function acceptedResponses(): array
    {
        return [
            'text success' => ['success'],
            'HSP submission response' => [[['responseCode' => 'Message SuccessFully Submitted'], ['msgid' => 'fixture-123']]],
            'zero error code' => [['ErrorCode' => '000', 'ErrorMessage' => 'Success']],
            'numeric zero error code' => [['error_code' => 0, 'message' => 'Accepted']],
            'no error' => [['ErrorCode' => 0, 'ErrorMessage' => 'No error']],
            'false error flag' => [['error' => false, 'success' => true]],
        ];
    }

    #[DataProvider('acceptedResponses')]
    public function test_successful_sms_responses_are_not_rejected_by_field_names(array|string $body): void
    {
        Http::fake(['sms.test/*' => Http::response($body)]);

        app(OtpDeliveryService::class)->send('mobile', '+919000000001', '654321', 'register');

        Http::assertSentCount(1);
    }

    public static function rejectedResponses(): array
    {
        return [
            'invalid key' => ['Invalid API key', 200],
            'underscored error' => ['INVALID_API_KEY', 200],
            'DLT rejection' => [['ErrorCode' => '105', 'ErrorMessage' => 'Template mismatch'], 200],
            'error code without text' => [['error_code' => 9], 200],
            'false success flag' => [['success' => false], 200],
            'rejected status' => [['status' => 'rejected'], 200],
            'insufficient credits' => [['message' => 'Insufficient credit'], 200],
            'empty response' => ['', 200],
            'http failure' => ['success', 503],
        ];
    }

    #[DataProvider('rejectedResponses')]
    public function test_gateway_rejections_are_reported_even_with_http_200(array|string $body, int $status): void
    {
        Http::fake(['sms.test/*' => Http::response($body, $status)]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SMS OTP provider rejected the request.');

        app(OtpDeliveryService::class)->send('mobile', '+919000000001', '654321', 'register');
    }
}
