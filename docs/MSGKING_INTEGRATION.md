# MsgKing WhatsApp integration

## What is implemented

- Business-scoped, encrypted read/reply API keys and webhook secret.
- WABA assignment per Dhanode business to prevent cross-tenant access.
- Cloud WABA, chat, message and campaign-report reads.
- Direct session-message send with a persistent local audit row.
- CSV/TXT or pasted-number bulk session campaigns (maximum 5,000 unique recipients per run).
- Queue throttling, retry/backoff and a stable idempotency key per recipient.
- Signed webhook verification, timestamp replay protection and event-id deduplication.
- Recipient-level report pages and CSV export.

## Required API scopes

The MsgKing key should have the scopes documented by the provider:

- `wabas:read`
- `chats:read`
- `reports:read`
- `chats:send`
- `webhooks:receive`

## Setup

1. Run `php artisan migrate --force`.
2. Keep a queue worker running, for example `php artisan queue:work --tries=3` under a process supervisor.
3. Keep Laravel's scheduler running every minute.
4. Open **Bulk WhatsApp > Settings**, save the read/reply keys and webhook secret, then assign one or more returned WABAs to the active business.
5. Configure the MsgKing callback URL shown on that page. Its route is `/api/v1/webhooks/msgking`.

Optional environment defaults:

```dotenv
MSGKING_BASE_URL=https://msgkingcloud.com/api/v1
MSGKING_READ_API_KEY=
MSGKING_REPLY_API_KEY=
MSGKING_WEBHOOK_SECRET=
MSGKING_WEBHOOK_TOLERANCE=300
MSGKING_BULK_PER_MINUTE=30
```

Per-business keys entered in the web panel take precedence over environment keys and are encrypted before storage.

## Documented provider boundary

The supplied client guide and Postman collection expose WABA listing, chat listing, message history, campaign/report listing and session-message sending. They do not expose endpoints for contact-list creation, Meta template creation/approval, remote campaign creation or SMS delivery. Dhanode's bulk feature therefore fans out the documented session-message endpoint through its own audited queue. Do not use it for cold marketing or recipients outside the active WhatsApp session window.

No real provider send is performed by automated tests. Tests use Laravel's HTTP fake and cover authentication headers, idempotency, WABA isolation, bulk normalization, webhook signatures and replay deduplication.
