<?php

namespace App\Services\Website;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * The "Send us a message" form on the public contact page. Every message is kept in
 * website_contact_messages (Super Admin > Contact Messages) and, when a mailer is set up, emailed.
 */
class ContactMessageService
{
    /** Topic code => label. The contact page offers the same list. */
    public const TOPICS = [
        'sales' => 'Sales and pricing',
        'quote' => 'Empire quote request',
        'demo' => 'Product demo',
        'support' => 'Help with my account',
        'partnership' => 'Partnership',
        'billing' => 'Billing',
        'other' => 'Something else',
    ];

    /** @param array{name: string, email: string, phone?: ?string, business?: ?string, topic: string, message: string} $data */
    public function save(array $data): void
    {
        $row = [
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
            'business' => $data['business'] ?? null, 'topic' => $data['topic'], 'message' => $data['message'], 'created_at' => now(),
        ];
        $saved = $this->attempt('inbox', fn () => DB::table('website_contact_messages')->insert($row));
        $mailed = $this->attempt('email', fn () => $this->mail($row));

        if (! $saved && ! $mailed) {
            throw new HttpException(503, 'We could not send your message. Please try again, or write to us by email.');
        }
    }

    private function attempt(string $destination, callable $deliver): bool
    {
        try {
            return $deliver();
        } catch (Throwable $exception) {
            // Exception messages can contain the visitor's contact details.
            logger()->error("Website contact message {$destination} failed.", ['type' => $exception::class, 'code' => $exception->getCode()]);

            return false;
        }
    }

    private function mail(array $row): bool
    {
        $sends = ! in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['log', 'array', null], true);
        $recipient = $sends ? config('mail.website_enquiry_address') : null;
        if (! $recipient) {
            return false;
        }
        $lines = [
            'Name: '.$row['name'], 'Email: '.$row['email'], 'Phone: '.($row['phone'] ?? '-'), 'Business: '.($row['business'] ?? '-'),
            'Topic: '.self::TOPICS[$row['topic']], '', $row['message'],
        ];

        return Mail::raw(implode("\n", $lines), fn ($mail) => $mail->to($recipient)->replyTo($row['email'], $row['name'])
            ->subject('Dhanode website message: '.self::TOPICS[$row['topic']])) !== null;
    }
}
