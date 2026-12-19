# MsgKing WhatsApp integration

## What is implemented

- Server-managed API keys and a signed webhook for the assigned business.
- WABA assignment per Dhanode business to prevent cross-tenant access.
- Cloud WABA, chat, message and campaign-report reads.
- Direct session-message send with a persistent local audit row. A number that asked to stop (replied STOP, or marked opted out on the customer) is refused with error code `WHATSAPP_OPTED_OUT` until it replies START; broadcasts skip it.
- CSV/TXT or pasted-number bulk session campaigns (maximum 5,000 unique recipients per run).
- Queue throttling, retry/backoff and a stable idempotency key per recipient.
- Signed webhook verification, timestamp replay protection and event-id deduplication.
- Delivery updates from the webhook (delivered, read, failed) update each recipient and the broadcast totals. A status only moves forward (delivered, then read); a message WhatsApp could not deliver is marked failed. Events that match no Dhanode message are kept with `processed_at` empty.
- Recipient-level report pages and CSV export, with delivered and read times.
- When the service refuses or cannot be reached, the mobile API answers with error code `WHATSAPP_SERVICE_ERROR` and a plain reason (422, 429, 503 and so on) instead of a server error. Text shown to users never names the service.

## Delivery update format

The client guide does not describe the callback body. Dhanode reads two shapes:

- One status per event: `{"event": "message.status", "waba_id": "…", "data": {"message_id": "…", "status": "delivered"}}`. The status may also come from the event name, such as `message.read`.
- WhatsApp's own list: `{"statuses": [{"id": "…", "status": "read", "timestamp": "…", "errors": [{"title": "…"}]}]}`, also inside `entry.*.changes.*.value`.

The message ID must be the one the send call returned. After the first real broadcast, check that recipients move to Delivered on the report page; if they do not, compare a stored event in `msgking_webhook_events` with these shapes.

## Required API scopes

The MsgKing key should have the scopes documented by the provider:

- `wabas:read`
- `chats:read`
- `reports:read`
- `chats:send`
- `webhooks:receive`

## Setup

1. Apply the Laravel migrations. Confirm the MsgKing and jobs tables exist with `php artisan migrate:status`.
2. Set `MSGKING_ALLOWED_WABA_IDS` to the comma-separated WhatsApp Business Account IDs the server key may use. Enter one combined read/send key in `MSGKING_API_ACCESS_KEY` or use both separate keys. Keep secrets in the server environment.
3. For status callbacks, set `MSGKING_WEBHOOK_SECRET` and register `https://dhanode.com/api/v1/webhooks/msgking` with MsgKing. Use the appropriate public host for other deployments.
4. Refresh cached configuration with `php artisan config:cache` on production and restart long-running queue workers with `php artisan queue:restart`. Run the scheduler every minute and keep a worker on the default queue, for example `php artisan queue:work database --tries=3 --timeout=90` for the database driver. Bulk jobs also use the database queue when the app uses the synchronous driver.
5. Give each business its accounts: as a platform admin, open **Businesses → the business → WhatsApp Broadcast**, tick its WhatsApp accounts and give a reason. Each account can belong to one business only; untick every account to turn the feature off. Every change is in the audit log (`platform.whatsapp_broadcast.accounts`).
6. Open **WhatsApp Broadcast → New Broadcast** as that business and check the account before sending. A read-only key permits inbox access but cannot queue a campaign.

For a single business only, you can instead put its public ID in `MSGKING_BUSINESS_PUBLIC_ID`. The admin card is then read-only.

```dotenv
MSGKING_BASE_URL=https://msgkingcloud.com/api/v1
MSGKING_BUSINESS_PUBLIC_ID=
MSGKING_ALLOWED_WABA_IDS=
MSGKING_API_ACCESS_KEY=
MSGKING_READ_API_KEY=
MSGKING_REPLY_API_KEY=
MSGKING_TIMEOUT=30
MSGKING_WEBHOOK_SECRET=
MSGKING_WEBHOOK_TOLERANCE=300
MSGKING_BULK_PER_MINUTE=30
```

Setting the public ID limits the server credentials and webhook to one active business. Without that ID, each business needs an active `msgking_integrations` row, which the platform admin card creates. Only IDs listed in both the row and the environment are available for messaging. In this mode a callback is accepted with the business's own secret (optional, set on the card) or with `MSGKING_WEBHOOK_SECRET` when the callback names one of the business's accounts. With neither assignment, access stays disabled.

Broadcast reports count numbers skipped because the customer asked to stop, so sent + failed + skipped adds up to the total. Broadcasts sent before this was added get their skipped numbers counted when the migrations run.

## Documented provider boundary

The supplied client guide and Postman collection expose WABA listing, chat listing, message history, campaign/report listing and session-message sending. They do not expose endpoints for contact-list creation, Meta template creation/approval, remote campaign creation or SMS delivery. Dhanode's bulk feature therefore fans out the documented session-message endpoint through its own audited queue. Do not use it for cold marketing or recipients outside the active WhatsApp session window.

No real provider send is performed by automated tests. Tests use Laravel's HTTP fake and cover authentication headers, idempotency, WABA isolation, bulk normalization, webhook signatures and replay deduplication.
