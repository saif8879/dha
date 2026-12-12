<?php

namespace Tests\Unit;

use App\Services\Privacy\PersonalDataScrubber;
use PHPUnit\Framework\TestCase;

class PersonalDataScrubberTest extends TestCase
{
    public function test_personal_keys_are_removed_at_every_depth_and_amounts_stay(): void
    {
        $scrubber = new PersonalDataScrubber;
        $json = json_encode([
            'credits' => 500, 'order_number' => 'ORD-9', 'paid_at' => '2026-12-01 10:00:00', 'gst_number' => '27ABCDE1234F1Z5',
            'buyerName' => 'Riya Sharma', 'user_email' => 'riya@example.test', 'Phone-Number' => '9876500011',
            'webhook' => ['amount' => '1180.00', 'buyer' => 'riya@example.test', 'billing_address' => ['line1' => '12 MG Road'], 'ip' => '203.0.113.9'],
            'items' => [['sku' => 'A1', 'customer_name' => 'Riya'], ['sku' => 'B2']],
        ]);

        $clean = json_decode($scrubber->scrubJson($json), true);

        $this->assertSame([
            'credits' => 500, 'order_number' => 'ORD-9', 'paid_at' => '2026-12-01 10:00:00', 'gst_number' => '27ABCDE1234F1Z5',
            'webhook' => ['amount' => '1180.00'],
            'items' => [['sku' => 'A1'], ['sku' => 'B2']],
        ], $clean);
    }

    public function test_known_details_are_erased_from_values_under_harmless_keys(): void
    {
        $scrubber = new PersonalDataScrubber(['Riya Sharma', 'riya@example.test', '9876500011', 'Al', null, '']);

        $clean = json_decode($scrubber->scrubJson(json_encode([
            'note' => 'Refund asked by RIYA SHARMA on call', 'reference' => 'pay-for-riya@example.test', 'status' => 'paid', 'total' => 1180,
            'purpose' => 'Algorithm credits',
        ])), true);

        $this->assertSame(PersonalDataScrubber::ERASED, $clean['note']);
        $this->assertSame(PersonalDataScrubber::ERASED, $clean['reference']);
        $this->assertSame('paid', $clean['status']);
        $this->assertSame(1180, $clean['total']);
        // A two-letter name is too short to match on: ordinary words must not be wiped.
        $this->assertSame('Algorithm credits', $clean['purpose']);
        $this->assertSame(PersonalDataScrubber::ERASED, $scrubber->redactText('Call 9876500011 after 5pm'));
        $this->assertSame('Payment was unsuccessful.', $scrubber->redactText('Payment was unsuccessful.'));
    }

    public function test_values_without_personal_data_come_back_unchanged(): void
    {
        $scrubber = new PersonalDataScrubber(['riya@example.test']);

        $this->assertNull($scrubber->scrubJson(null));
        $this->assertSame('', $scrubber->scrubJson(''));
        $json = '{"credits": 500,  "status":"paid"}';
        $this->assertSame($json, $scrubber->scrubJson($json), 'untouched JSON keeps its exact text');
        $this->assertSame('{}', $scrubber->scrubJson('{"email":"riya@example.test"}'), 'an emptied object stays an object');
        $this->assertSame(PersonalDataScrubber::ERASED, $scrubber->scrubJson('not json but has riya@example.test'));
        $this->assertSame('[1,2,3]', $scrubber->scrubJson('[1,2,3]'));
    }
}
