# Razorpay checkout

Dhanode uses [Standard Payment Links](https://razorpay.com/docs/api/payments/payment-links/create-standard/) for one-time INR purchases. Website users can buy credit packs and paid plan periods. The Flutter credit screen opens the same checkout in a browser. Plans do not renew automatically.

## Configure a test environment

1. Use a public HTTPS staging host with its own database. Set `APP_URL` to its canonical origin. Use separate API credentials and webhook secrets for test and live environments.
2. In the Razorpay Dashboard, add an active webhook at `https://<canonical-host>/api/v1/webhooks/payments/razorpay`. The URL must accept POST directly without redirecting to another hostname. Subscribe to [payment_link.paid, payment_link.cancelled and payment_link.expired](https://razorpay.com/docs/webhooks/payment-links/). Set a separate random webhook secret.
3. Set the following server variables using the secrets for that environment. Keep all secrets out of the web and mobile builds.

```dotenv
PAYMENT_GATEWAY=razorpay
RAZORPAY_BASE_URL=https://api.razorpay.com
RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=
```

4. If using [AWS Secrets Manager](aws-secrets-manager.md), put the Razorpay keys in the environment's JSON secret. Clear any old configuration cache with `php artisan config:clear` and restart persistent workers. This integration uses the existing billing tables.
5. Use test mode to buy a credit pack. Confirm one paid order, one wallet entry and one invoice. Retry the webhook and verify that the counts and balance stay unchanged. Repeat with a paid plan, then check cancellation and expiry before enabling live credentials.

## Operation

- `PAYMENT_GATEWAY=auto` prefers a fully configured Razorpay account, then Instamojo. Choose `instamojo` to keep existing checkout on that provider. With `razorpay` selected explicitly, missing settings disable online checkout. Website requests can still be recorded for manual payment.
- Checkout creation uses the server's price in paise and a stable payment reference. Reuse the same idempotency key when retrying a purchase.
- The browser return at `/payments/razorpay/callback` only shows instructions. Dhanode [checks the raw webhook signature](https://razorpay.com/docs/webhooks/validate-test/) and matches the captured payment, link, order, reference, currency and full amount before settlement.
- If a customer reports a debit but the order is pending, compare the payment reference in Razorpay and check webhook delivery. A signature failure returns 401, an unknown link returns 404 and an amount or capture mismatch returns 422. Reconcile any already-paid offline order before taking action on a second charge.
- To switch providers, change `PAYMENT_GATEWAY` for new orders and keep the old webhook active until all outstanding payments are reconciled.
