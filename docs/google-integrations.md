# Google integrations in Dhanode

## Release

1. Confirm the target database and a current backup. On the original Windows setup use `.vscode\php.cmd` in place of `php` for the PostgreSQL driver. The intended local database is `dhanode` on port 5432. Keep the preview database separate.
2. Run `php artisan migrate:status` and review the pending migrations. Apply `php artisan migrate` as part of the release before serving the updated routes. The Google migration adds schedule settings, a booked time on demo requests and a table for import sources.
3. Build and deploy the website with `npm run build`. Refresh Laravel config and route caches using the deployment process. Restart long-running queue workers.
4. Run Laravel's scheduler every minute and check `php artisan schedule:list`. Use shared cache locks across instances. The scheduler runs `google:sync` every 15 minutes for enabled sources and dispatches due WhatsApp jobs every minute. A queue worker handles asynchronous delivery.
5. Check the connected accounts and test with a dedicated Google account and sample data before enabling schedules or invitations. Opening a callback by itself does not exercise OAuth. Start from Dhanode and finish in the same browser and business session.

## OAuth setup

See the [Google OAuth review checklist](google-oauth-review.md) for the scope justification, recording coverage and release checks.

Google Ads is paused by default. Keep `GOOGLE_ADS_ENABLED=false` during the review without Ads. Refresh the Laravel configuration cache and restart long-running workers on release. Existing accounts can still disconnect. Verify that the Connect an App page offers Sheets and hides Ads, and that an authorized admin visiting `/integrations/google-ads/redirect` returns to the integration page without contacting Google. Only enable Ads after restoring the required scope and completing the relevant review. Enabling it resumes previously enabled schedules.

Register these exact HTTPS redirect paths on the client used for each feature. The base URL on production is `https://dhanode.com`. Use the client ID and secret for the matching app. Calendar, Ads and Sheets fall back to the main Google client when both service-specific variables are empty. YouTube has independent credentials. Keep all secrets on the server.

| Feature | Redirect path | Requested permissions |
| --- | --- | --- |
| Sign in | `/auth/google/callback` | `openid email profile` |
| Host calendar | `/admin/demo-bookings/google/callback` | `openid email` and `calendar.events.owned` |
| Visitor | `/website/demo/google/callback` | `openid email` for booking, or `calendar.events.owned` for a personal reminder |
| Google Ads (when enabled) | `/integrations/google-ads/callback` | `openid email` and `adwords` |
| Sheets | `/integrations/google-sheets/callback` | `openid email` and `spreadsheets.readonly` |
| YouTube | `/api/v1/youtube/callback` | `youtube.upload` and `youtube.readonly` |

Use the prefix `https://www.googleapis.com/auth/` for the API scopes in the table. Enable the matching APIs in Google Cloud. Check [Ads API project access](https://developers.google.com/google-ads/api/docs/api-policy/access-levels) for the target account and permitted operations. See Google's [developer token transition](https://developers.google.com/google-ads/api/docs/api-policy/developer-token) for older deployments.

## Sign in with Google

**Continue with Google** is on the sign-in and Create account pages. The rules are in `app/Services/Auth/GoogleSignIn.php`.

- **Returning Google user**: the Google account's stable id (`sub`) is stored in `user_oauth_identities`, so it signs in to the same account even if the Google email changes.
- **Existing account, same email**: the account is linked and signed in straight to the dashboard. This needs a Gmail address or a Google Workspace account (Google owns those addresses), and the account's own email must be verified. A correct email sign-in code also marks the email as verified.
- **Existing account, email never verified** (for example, signed up with a mobile number): Dhanode emails a code once. After the code is entered, Google is linked and later sign-ins go straight in. This stops a person who typed someone else's email at sign-up from getting that person's Google sign-in.
- **New person**: the account, its first business ("<name>'s Business", renamable in Business profile) and an empty credit wallet are created, and the person goes to the dashboard. The notice below the button confirms 18+ and the Terms, Privacy and Acceptable Use policies. This is saved as `terms_accepted_at`, `terms_version` and `terms_accepted_via = google_oauth`.
- **Refused, with a message on the sign-in page**: an unverified Google email; an address Google does not own (use a code instead); an account linked to a different Google account; suspended or closed accounts; platform staff; accounts with two-step verification (use a code and the authenticator).

The release migration `2026_12_17_130100_mark_emails_verified_by_email_codes` marks an email as verified when a code sent to that exact address was entered. `2026_12_17_130000_add_google_sign_in_identities` refuses to run if two accounts share an email that differs only in capital letters. Merge or change those accounts first.

## Demo calendar

A super admin opens **Demo Requests → Google Calendar and demo slots** at `/admin/demo-bookings/google/settings`. Connect the primary calendar of a Meet-enabled account, select working days, hours, time zone and meeting length, then confirm and publish. One host is active at a time. Reconnecting pauses that host's schedule until it is republished.

After SMS verification, the visitor can choose a time within ten minutes and confirm the invitation to their verified Google email. Dhanode checks the host's busy times again when booking. It offers the current day and the next six days with one hour's notice. Google is asked to create a Meet link and email an invitation. If the link is still processing, open the calendar event. The host gets a 15-minute popup. A visitor may instead add a private reminder for tomorrow.

Check the initial booked time in the CRM lead's activity or the Demo Requests inbox. Later changes made directly in Calendar are not synced back. Pausing availability or disconnecting keeps existing events.

## Imports

A business owner or administrator with settings access selects the correct business and branch, connects an account under **Connected Apps**, then opens **Google imports** at `/integrations/google`. Use the administrator who connected that account. Start with manual sync.

- **Sheets** — Enter the spreadsheet URL or ID and exact tab name. Put headings in row 1 within columns A through AZ. Select **Read headings**, map at least phone or email and confirm the phone country code. This reads the sheet and creates CRM leads with linked customers. Each run rechecks mapped headings and reads the full tab in batches. Correct any changed mapping before retrying.
- **Ads** — Enter the ten-digit customer ID and optional manager ID. Import lead form submissions and view campaign spend, clicks, impressions, Google-reported conversions and cost per form for 30 calendar days including today in the Ads account's time zone. Form count includes duplicate submissions. Pause or resume requires separate confirmation and sufficient Google account access. Resuming can incur spend.
- **Duplicates** — Existing leads matched by external ID, phone or email in the business are skipped. Imports leave existing lead data intact. A phone with a different international prefix requires a separate source or a valid email.
- **WhatsApp** — Delivery is optional. Select a connected Evolution sender in the current branch, enter a message and explicitly enable it. The initial import and each reconfiguration skip automatic messages. On later imports a mapped consent column requires `yes` or `true`. Without a mapped column, including for Ads, an existing CRM WhatsApp opt-in is required. Opt-outs block delivery. Eligible messages are scheduled five minutes after import. The job checks consent, sender, source and destination again. **Pause schedule** stops future scheduled imports. Use **Stop welcome messages** to prevent pending deliveries as well.

Removing a source or disconnecting an account keeps existing CRM data. If Google access expires, reconnect the same account and retry a manual sync.
