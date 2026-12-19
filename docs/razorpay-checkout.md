# Razorpay checkout

Dhanode uses [Standard Payment Links](https://razorpay.com/docs/api/payments/payment-links/create-standard/) for one-time INR and USD purchases. **Continue to payment** opens the Razorpay-hosted checkout. The Flutter credit screen opens a Payment Link in the browser. Plans are renewed by payment.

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
BILLING_USD_CHECKOUT=true
```

4. If using [AWS Secrets Manager](aws-secrets-manager.md), put the Razorpay keys in the environment's JSON secret. Clear any old configuration cache with `php artisan config:clear` and restart persistent workers. This integration uses the existing billing tables.
5. Enable international payments on the Razorpay account. Test from an Indian IP and an international IP. For each currency, verify that the reviewed total matches the hosted checkout, paid order, subscription and invoice. Retry each webhook and verify that it settles only once.

## Currency and exchange rates

- The billing country decides the currency for a business: its billing address, else India when it has a valid GSTIN. A business billed in India pays in INR with 18% GST; any other country pays in USD without Indian GST (`App\Services\Billing\BillingCountry`). The web pages and the mobile API (`billing` in `GET /businesses/{business}/credits`) use the same rule, and the API refuses a different currency sent by an older app.
- Only without an address or GSTIN, and on the public pricing page, does the visitor's location decide. The website uses Cloudflare IP Geolocation when the request arrives through a trusted Cloudflare proxy. Turn on IP Geolocation at the edge. On other networks, the server uses a country-only [IP lookup](https://ipapi.co/api/). Unresolved locations default to USD.
- The scheduler refreshes the [ECB reference rate through Frankfurter](https://frankfurter.dev/providers/ecb/). To populate it during setup, run `php artisan billing:refresh-exchange-rate`. The app uses the last cached rate during brief outages and the catalog's configured fallback if that cache expires. Dollar package and add-on prices are the rupee price at that rate with no markup (`usd_rule.markup_percent` is 0), rounded up to a whole dollar. Wallet credit rates are separate.
- A reviewed order uses one currency and exact minor units. Orders, captured payments and invoices retain the amounts and currencies recorded for those transactions.
- Package GST uses the saved billing address. An overseas billing address pays in USD with zero Indian GST. An Indian billing address pays in INR under the domestic GST rules (CGST + SGST in the supplier's state, IGST elsewhere). USD orders never carry Indian GST. Run the database migrations to populate the country selector used on the Business Address page. Export zero-rating has separate requirements under the [IGST Act](https://www.indiacode.nic.in/indiacode/handle/123456789/2251?col=123456789%2F1362&view_type=search).

## Operation

- `PAYMENT_GATEWAY=auto` prefers a fully configured Razorpay account, then Instamojo. Choose `instamojo` to keep existing checkout on that provider. With `razorpay` selected explicitly, missing settings disable online checkout. Website requests can still be recorded for manual payment.
- Checkout creation uses the server's price in paise or cents and a stable payment reference. Reuse the same idempotency key when retrying a purchase.
- The browser return at `/payments/razorpay/callback` verifies the signed Payment Link return before fetching the payment. For webhooks, Dhanode [checks the raw signature](https://razorpay.com/docs/webhooks/validate-test/) and verifies the captured payment against the stored link or QR identifier, currency and full amount.
- Keep the [qr_code.credited and qr_code.closed webhooks](https://razorpay.com/docs/webhooks/qr-codes) active until payments from any previously issued Dhanode checkout QR codes are reconciled.
- If a customer reports a debit but the order is pending, compare the payment reference in Razorpay and check webhook delivery. A signature failure returns 401, an unknown link returns 404 and an amount or capture mismatch returns 422. Reconcile any already-paid offline order before taking action on a second charge.
- To switch providers, change `PAYMENT_GATEWAY` for new orders and keep the old webhook active until all outstanding payments are reconciled.
