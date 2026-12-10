# WhatsApp Dynamic Inbox Plan

## Runtime flow

1. An owner connects a number from WhatsApp settings. The account record belongs to one business and optional branch.
2. Evolution/Meta sends signed webhooks to `/api/v1/webhooks/whatsapp/{provider}`.
3. The webhook is stored idempotently, then contact, open conversation and inbound message are upserted.
4. Inbox reads `/businesses/{business}/conversations`; filters and per-user unread counts come from the database.
5. Opening a chat loads persisted messages and advances that user's read cursor without changing another employee's unread state.
6. Sending calls the provider adapter first and persists the provider message id/status. Status webhooks advance sent → delivered → read or failed.
7. AI only replies while the conversation is in AI mode; Take Over and Release to AI are persisted API actions.

## Linking providers

- Evolution QR: create an isolated instance, configure the callback URL and secret, return QR/pairing data, poll connection status, then persist the connected number. Never expose the global API key to the app.
- Meta Cloud API: use Meta Embedded Signup, exchange the short-lived authorization code on the server, encrypt the token, subscribe the WABA/phone number to webhooks, then persist the account.
- Account list/detail/disconnect must be implemented as provider-specific services. The current generic queued contract for endpoints 89–92 must not be treated as a completed connection.

## Implemented in this increment

- Static Inbox and Chat routes replaced with live conversation/message APIs.
- Per-user unread/read cursor storage and unread/AI/human filters.
- Dynamic contact, last message, assignment and message status rendering.
- Live send-text, periodic incoming refresh, Take Over and Release to AI.
- Webhook idempotency separated from provider message ids.
- Delivery/read/failure status webhook persistence.

## Next provider-hardening increment

- Real QR lifecycle for Evolution and real Embedded Signup exchange for Meta.
- Media download proxy with MIME/size scanning; image, document, audio, video and location UI.
- WebSocket/SSE push instead of eight-second polling.
- Template enforcement outside the 24-hour customer-service window.
- Retry/outbox jobs, dead-letter replay, rate limiting and provider health dashboards.
- Conversation assignment, tags, search, archived/blocked contacts and audit logs.
- Encrypt account tokens using a dedicated application key and rotate secrets without reconnecting accounts.
