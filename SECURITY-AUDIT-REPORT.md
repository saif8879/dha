# DHANODE — Security Audit and Fix Report

**Date:** 9 December 2026 (second check added — this replaces the 8 December report and package)
**Code checked:** `dhanode.zip` (Laravel backend, web panel, super admin panel, mobile API, Node WhatsApp QR service, deployment files, both Flutter app folders)
**Checklists used:** World of Rhodium PHP (334 cases) and Ubuntu Linux (462 cases) research registers — see section 7.

---

## 1. Read this first

- **Malicious code:** nothing malicious is left in the files I checked (PHP code, routes, views, front-end JS, `public/`, `storage/`, console commands, scripts, lock files). The bundled Bootstrap, Bootstrap Icons and Alpine files are byte-for-byte the same as the official releases.
- **Holes found:** 45 real security holes in two checks — **9 critical, 15 high, 16 medium, 5 low.** First check (8 Dec): 25. Second check (9 Dec): **20 more**, listed in section 3A. All 45 are fixed in this package, except the server-side parts marked **SERVER** (section 4).
- **One of the 20 was a gap in my own first fix:** the permission checks added on 8 December could be skipped by writing one letter of the URL in `%` form (N2). **Use this package, not the 8 December one.**
- **Proof:** 23 attack tests (`tests/Feature/SecurityAuditRegressionTest.php`). **All 23 succeed against the old code** (the hole is real) and **all 23 are blocked by the new code.** 9 of the 20 new findings are fixed by code review only, without an attack test — marked in section 3A. The project's own test suite still passes (section 8).
- **Because malicious code was already found once, treat the server and every password/key as stolen.** Clean code alone does not remove a backdoor sitting on the server. The server expert must finish section 4 **before** this code goes live.
- **Honest limit:** nobody can promise 100%. This was a deep code review plus automated tests, not a live attack on your running server. Section 9 lists exactly what was not covered.

---

## 2. Critical holes (fixed)

| # | What was wrong (simple words) | What an attacker could do | Fixed in |
|---|---|---|---|
| C1 | The app gives a "login token" as soon as someone types an email or mobile — **before** any OTP. That token worked as a full login on every API. | Log in as **any** user, including any business owner, knowing only their email or mobile. | `AppServiceProvider.php`, `Api/V1/AuthController.php` |
| C2 | A wrong OTP increased the "attempts" counter and then the same step undid it (database rollback). The counter never moved. | Guess 6-digit OTPs without any limit. | `Api/V1/AuthController.php` (`consumeOtp`) |
| C3 | `/subscription/change` switched a business to **any paid plan for free** (code even saved `gateway_bypassed`). `/subscription/preview-change`, `/cancel`, `/resume` inserted a new active subscription with whatever plan and dates the caller sent. | Get every paid plan free, forever. | `Api/V1/BillingController.php`, `Services/Api/ApiEndpointService.php` |
| C4 | Web sign-up: the steps after "Registration start" never checked that the OTP was verified, and the last step could be submitted again and again. Each submit created a **new business with 100 free credits.** | Unlimited free credits (real AI cost to you); create accounts on emails they don't own. | `Web/BusinessAdmin/RegistrationOnboardingController.php` |
| C5 | The generic API engine had no proper business filter on some tables. | Logged-in user of any business could list **every business on the platform** (name, email, phone, GST) through `/profile-completion`, read other businesses' AI prompts and feedback; anyone **without login** could list all feedback requests through `/feedback/{anything}` and insert fake feedback; any user could post a message into **anyone's support ticket** as any sender, even as an internal note. | `Services/Api/ApiEndpointService.php`, new `Services/Api/TenantReferences.php` |
| C6 | "Edit employee" on the web let anyone with employee-manage rights change **any member's login email/mobile — including the owner's.** User accounts are shared across businesses. | Change the owner's email to their own, log in by OTP, own the business. Also take over a person's account in **another** business they own. | `Web/BusinessAdmin/TeamAccessController.php` |
| C7 | Invites (web and API) accepted any system role. | A branch manager could invite a new account as **business admin or owner** and take full control. | `Services/Auth/RbacService.php`, `Actions/Tenant/InviteEmployeeAction.php`, `Api/V1/EmployeeController.php` |

## 3. High and medium holes (fixed)

| # | Level | What was wrong | Fixed in |
|---|---|---|---|
| H1 | High | Permission checks missing. API: only leads/customers/WhatsApp/employees/roles/analytics/billing were checked — business settings, branches, AI training, image/video generation (spends credits), Meta ads, catalog etc. were open to every member. Web panel: almost no page checked permissions. | `Middleware/ResolveTenant.php`, `Middleware/EnsureWebPermission.php`, `Auth/WebTenantAccessService.php` |
| H2 | High | Two-factor: in the app, "OTP" login skipped the authenticator code; a stolen session could replace the authenticator without the current code; no limit on guessing authenticator codes; recovery codes from the app were stored in a format the web login could not check. | `Api/V1/AuthController.php` |
| H3 | High | Super admin login: password only, "remember me" cookie, no lock after wrong tries. Now: 5 wrong tries = 15-minute lock per account, authenticator code required if enabled, no remember-me. | `Web/Admin/AuthController.php`, `admin-panel/auth/login.blade.php` |
| H4 | High | Stored XSS: any business could save JavaScript as a brand-kit colour; it ran inside the **super admin** panel. | `ApiEndpointService.php` (hex colours only), `admin-panel/brand-kits/index.blade.php` |
| H5 | High | If the server ever ran with `APP_ENV=local`, every web OTP became `123456` and OTPs were written to the log. Now needs both a local/testing server **and** `TEMPORARY_LOGIN_OTP_ENABLED=true`. | `Auth/WebAuthenticationService.php`, `WebRegistrationController.php`, `Auth/OtpDeliveryService.php` |
| H6 | High | Public debug page `/hash-password`. Removed. | `routes/web.php` |
| H7 | High | Meta lead webhook accepted unsigned fake leads when the app secret was missing. Now refuses. | `Services/Meta/MetaLeadIngestionService.php` |
| H8 | High | WhatsApp QR service: allowed everything when the API key was empty; instance name could escape the sessions folder (`../`); error text leaked. | `scripts/whatsapp-qr-service.mjs` |
| H9 | High | **SERVER** — Evolution WhatsApp API was published to the internet on plain HTTP. New config: HTTPS only, server-local access only. | `deployment/evolution/*` |
| M1 | Medium | Someone could restart another person's half-done sign-up with a different email/mobile and take it over (API and web). | `AuthController.php`, `WebRegistrationController.php` |
| M2 | Medium | Email/mobile (the login keys) could be changed with no extra check. Now: authenticator code needed when two-factor is on, and the new contact is marked unverified. | `AuthController.php`, `Web/BusinessAdmin/AuthenticationController.php` |
| M3 | Medium | Invoices (GST, address) were saved on the public disk with guessable names. Now private. This also fixes the business "Download invoice" button, which could never find the file before. | `Web/Admin/InvoiceController.php` |
| M4 | Medium | Support staff internal notes were shown to the customer on the web ticket page. | `Web/BusinessAdmin/IntegrationsSystemController.php` |
| M5 | Medium | No rate limits on public login, sign-up, OTP resend, invitation and feedback routes. Added (each group has its own bucket so shared mobile IPs are not blocked together). | `routes/api_v1.php`, `routes/web.php` |
| M6 | Medium | Generic API writes accepted ids from other businesses (e.g. `assigned_to`, `status_id`, `customer_id`) and money/identity tables. Now every id is checked to belong to the same business, and money/identity tables cannot be written there at all. | `ApiEndpointService.php` |
| M7 | Medium | Super admin layout loaded Alpine.js live from a CDN. Now uses the local copy (verified identical to the official 3.17.1 file). | `layouts/super-admin.blade.php` |
| M8 | Medium | Web login looked users up by "email OR mobile" in one query — typing an email could match a user whose mobile was blank. | `Web/BusinessAdmin/AuthenticationController.php` |
| M9 | Medium | Content-Security-Policy had no `object-src`, `base-uri`, `frame-ancestors`, `form-action`. Added. | `config/launch.php` |

**Bug fixed on the way:** the invitation accept page used `ValidationException` without importing it, so some wrong inputs gave a 500 error instead of a message (`EmployeeInvitationController.php`).

## 3A. Second check (9 December) — 20 more holes, all fixed

Order = how easily a real attacker could use it. **Proof** column: *Test* = an attack test proves it on the old code and proves the block on the new code. *Review* = found and fixed by reading the code, no attack test.

| # | Level | What was wrong (simple words) | What an attacker could do | Fixed in | Proof |
|---|---|---|---|---|---|
| N1 | Critical | Some web pages opened a record by its number without checking the business: WhatsApp chat with all its messages, generated asset preview, feedback answer. | Any logged-in user of **any** business changes the number in the address bar and reads **other businesses' customer chats.** | `Web/BusinessAdmin/WhatsappController.php`, `AiContentController.php`, `FeedbackReEngagementController.php` | Test (chat), Review (other two) |
| N2 | Critical | The API decided the permission from the typed URL, but Laravel opens the page from the decoded URL. `/%65mployees` opened `/employees` with **no permission check at all.** | Any employee, even view-only, could do admin actions through the API (roles, employees, billing, settings). | `Middleware/ResolveTenant.php`, `Middleware/EnsureWebPermission.php` | Test |
| N3 | High | A file received on WhatsApp was shown inside the Dhanode site with the file type chosen by the **sender**. Also: the media link on the super admin lead page accepted `javascript:` links, and the sender's file name was used when saving. | An outside person sends an HTML file to a business number. When staff open it, its script runs inside the staff member's logged-in session. No Dhanode account needed. | `WhatsappController.php` (`media`), `Services/WhatsApp/EvolutionMessageImporter.php`, `admin-panel/leads/show.blade.php` | Test |
| N4 | High | Brand ambassador monthly renewal: sending the same `Idempotency-Key` again reused the old, already paid booking. (And an honest renewal without that key failed on a duplicate-key error.) | Renew every month **without paying credits.** | `Actions/Commerce/PurchaseBrandAmbassadorAction.php` | Test |
| N5 | High | "Suspended" was only a label. A suspended business or a suspended user kept full access in the app and on the web. | A blocked customer or a removed staff member keeps working and keeps reading data. | `AppServiceProvider.php`, `ResolveTenant.php`, `EnsureWebSessionActive.php`, `WebTenantAccessService.php`, `ApiEndpointService.php`, `Api/V1/DashboardController.php` | Test |
| N6 | High | App session renewal: a stolen refresh token worked for its whole life and nobody would know; logout did not cancel it; a suspended user could keep renewing. | Stay logged in as the victim for weeks, even after the victim logs out. Now: single use, a second use ends that phone's session, logout cancels it. | `Api/V1/AuthController.php` | Test |
| N7 | High | The control center had no page to turn on the authenticator for a super admin, and it was not compulsory. So the strongest account ran on a password alone. | One leaked or guessed super admin password = the whole platform. Now every super admin must set up the authenticator at first login. | `Web/Admin/TwoFactorController.php` (new), `admin-panel/auth/two-factor.blade.php` (new), `Middleware/EnsureSuperAdmin.php`, `routes/web.php`, `config/launch.php` | Test |
| N8 | High | OTP sending had a limit per mobile/email only. Using many different numbers from one place, there was no limit. | Finish your SMS balance with a simple script. Login is OTP-only, so **nobody can log in** until it is refilled. Now 60 SMS and 120 email OTPs per network per hour. | `Services/Auth/OtpDeliveryService.php`, `config/auth_otp.php` | Review |
| N9 | Medium | A custom role named "Owner" or "Admin" was treated as the real owner on the web panel. | Staff with the role-management permission makes such a role and gets owner power. | `Api/V1/RoleController.php`, `WebTenantAccessService.php` | Test |
| N10 | Medium | 17 places in the web code used business number **1** when no business was selected in the session. | A user without a selected business reads or changes Meta Ads, feedback, WhatsApp and AI content data of the first business on the platform. | `WhatsappController.php`, `MetaAdsController.php`, `AiContentController.php`, `FeedbackReEngagementController.php` | Review |
| N11 | Medium | Behind Cloudflare the app saw Cloudflare's address as the visitor. All IP-based limits and locks were shared by every visitor, and login IP records were useless. Also no allow-list of domain names, and API replies had no security headers. | One attacker uses up the shared limit and blocks OTP for everyone, or hides behind it. Now the real visitor IP is taken from Cloudflare's header **only** when the connection really comes from Cloudflare's network. | `Middleware/ResolveClientIp.php` (new), `bootstrap/app.php`, `Middleware/SecurityHeaders.php`, `config/launch.php` | Review |
| N12 | Medium | "Convert lead to customer" worked by just opening a link (GET). | A view-only employee could convert leads; a link sent on WhatsApp or email could make a logged-in user do it without knowing. Now it needs a form post with the page's security token. | `routes/web.php` | Review |
| N13 | Medium | A free trial plan could be started again and again. | Free plan forever. Now once per business, and only if it never had a plan. | `Api/V1/BillingController.php` | Review |
| N14 | Medium | Three API calls accepted a branch of another business (AI settings, knowledge source, ad campaign). | Attach own records to another business's branch. | `Api/V1/AiSettingController.php`, `AiTrainingController.php`, `MarketingController.php` | Review |
| N15 | Medium | No ceiling on API calls per user. | Copy all data in bulk or hammer the server with one account or one stolen token. Now 600 calls per user per minute. | `AppServiceProvider.php`, `bootstrap/app.php`, `config/launch.php` | Test |
| N16 | Low | CSV exports (customers, MsgKing reports, super admin lead-source report) carried cells starting with `=`, `+`, `-`, `@`. Names come from outside people. | A lead named `=HYPERLINK(...)` becomes a live formula when the owner opens the export in Excel. Phone numbers like `+91…` are left as they are. | `Support/CsvSafe.php` (new), `CustomersController.php`, both `MsgKingController.php`, `Web/Admin/ReportController.php` | Test |
| N17 | Low | Laravel's signed file upload/download link for the private disk was switched on, though nothing uses it. | With a leaked `APP_KEY`, write files to the server. Switched off. | `config/filesystems.php` | Review |
| N18 | Low | Files uploaded by staff for WhatsApp were saved with the uploader's own file name and extension. | Odd file names on storage. Now a random name. | `Services/WhatsApp/ConversationService.php` | Review |
| N19 | Low | Credit booking keys were looked up without the business. Keys are long random values, so this was hard to use. | Reuse another business's booking if the key is known. | `Services/Billing/CreditReservationService.php`, `ImageGenerationController.php`, `VideoGenerationController.php` | Review |
| N20 | Low | The phone's push token stayed with the old account after logout or after another account signed in on the same phone. | Old account's notifications reach the wrong person. **Note:** this code saves push tokens but has no code that sends push messages yet, so nothing has leaked so far. | `Api/V1/AuthController.php`, `Api/V1/NotificationController.php` | Test |

---

## 4. SERVER — what the server expert must do (in this order, before go-live)

Only the server expert should do this. Do not share keys over WhatsApp or email.

**Step 1 — Save evidence, then look for backdoors.** Take a full disk snapshot first. Then run:

```bash
APP=/var/www/replica.dhanode.com
# PHP files where they should never be
find $APP/public $APP/storage -type f \( -name "*.php" -o -name "*.phtml" -o -name "*.phar" -o -name ".user.ini" -o -name ".htaccess" \) ! -path "$APP/public/index.php" ! -path "$APP/public/.htaccess"
# Suspicious code outside vendor
grep -rlE "eval\(|gzinflate\(|str_rot13\(|assert\(|shell_exec|passthru|base64_decode\(\\\$_" $APP --include=*.php | grep -v /vendor/
# Compare live code with this clean package (put the package in /root/dhanode-clean first)
diff -rq $APP /root/dhanode-clean --exclude=vendor --exclude=node_modules --exclude=storage --exclude=.env --exclude=build
# PHP auto-run settings
php -i | grep -E "auto_prepend_file|auto_append_file"; find / -name ".user.ini" -not -path "/proc/*" 2>/dev/null
# Scheduled jobs, keys, services, sudo, logins
crontab -l; sudo crontab -l; sudo crontab -u www-data -l; ls -la /etc/cron.* /var/spool/cron/crontabs
sudo cat /root/.ssh/authorized_keys; sudo find /home -name authorized_keys -exec ls -la {} \; -exec cat {} \;
systemctl list-units --type=service --state=running; systemctl list-timers --all; ls -la /etc/systemd/system
sudo ls -la /etc/sudoers.d; sudo grep -v "^#" /etc/sudoers | grep -v "^$"
ps auxf; sudo ss -tulpn
last -a | head -50; sudo grep -i "accepted" /var/log/auth.log* | tail -50
```

Anything unknown = remove it and tell Prince. **Best option:** build a fresh Ubuntu server, deploy this package, and move only the database and the S3 media.

**Step 2 — Change every secret** (the old ones must be treated as stolen):
database password, `APP_KEY`, AWS S3 keys, SendGrid, HSP SMS, MsgKing keys, Evolution API key and webhook secret, Instamojo API key and salt, Meta app secret, Google/YouTube client secret, every AI provider key (OpenAI, Gemini, Anthropic, APIMart, Minimax, Seedance), Firebase server key, Reverb app secret, SSH keys, Git deploy keys, all server user passwords.
For `APP_KEY`: put the old key in `APP_PREVIOUS_KEYS` and a new one in `APP_KEY` so stored encrypted data still opens. Because the old key may be stolen, also ask users who use an authenticator to set it up again, and reconnect Meta/YouTube/WhatsApp accounts.

**Step 3 — Log everyone out** (old stolen tokens stop working):

```sql
DELETE FROM personal_access_tokens;
UPDATE api_refresh_tokens SET revoked_at = NOW() WHERE revoked_at IS NULL;
UPDATE user_sessions SET revoked_at = NOW() WHERE revoked_at IS NULL;
```

**Step 4 — `.env` must have:**

```dotenv
APP_ENV=production
APP_DEBUG=false
TEMPORARY_LOGIN_OTP_ENABLED=false
OTP_DELIVERY_MODE=provider
SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning
# must be set, or these webhooks now refuse all calls:
META_APP_SECRET=...
EVOLUTION_WEBHOOK_SECRET=...

# --- added in the second check ---
TRUSTED_HOSTS=replica.dhanode.com        # EVERY domain that opens this app, comma separated. A missing domain stops working.
TRUST_CLOUDFLARE_PROXY=true              # safe to keep true even if a domain is not behind Cloudflare
SUPER_ADMIN_REQUIRE_2FA=true
OTP_MAX_SMS_PER_IP_PER_HOUR=60           # raise for a day when many people sign up from one Wi-Fi (event, office)
OTP_MAX_EMAIL_PER_IP_PER_HOUR=120
API_REQUESTS_PER_USER_PER_MINUTE=600
```

Three more server points from the second check:

- **Cloudflare:** I do not know if `replica.dhanode.com` is behind Cloudflare. If it is, allow ports 80/443 on the server firewall **only from Cloudflare's IP ranges** (https://www.cloudflare.com/ips/), otherwise an attacker can skip Cloudflare by calling the server IP directly. If some other proxy or load balancer is used instead, tell the developer — it needs one more setting (trusted proxies).
- **Server clock:** authenticator codes depend on the time. `timedatectl status` must show `System clock synchronized: yes`.
- **`TRUSTED_HOSTS`:** after setting it, open the web panel, the app and one webhook to confirm each domain still works.

`replica.dhanode.com` is the live API used by the app, so treat it as production.

**Step 5 — File permissions and old backups.** Earlier deploy scripts copied `.env` into `/var/backups/dhanode/` without locking it.

```bash
sudo chown root:www-data /var/www/replica.dhanode.com/.env && sudo chmod 640 /var/www/replica.dhanode.com/.env
sudo find /var/backups/dhanode -type f -exec chmod 600 {} \;   # or delete old .env copies after rotation
```

**Step 6 — Evolution WhatsApp API.** Issue the certificate (`certbot certonly --apache -d whatsapp-api.dhanode.com`), then run `deployment/evolution/install.sh`. The site will answer only the server itself; add an office/VPN IP on the `Require ip` line only if someone must open the Evolution manager. The webhook secret travels in the URL (`?secret=`), so make sure Apache access logs for `replica.dhanode.com` are readable only by root.

**Step 7 — Check the database for damage already done:**

```sql
-- 1. Super admins: every row must be a known person
SELECT id, email, status, last_login_at, last_login_ip, created_at FROM users WHERE platform_role = 'super_admin';
-- 2. Paid plans that were never paid (C3)
SELECT s.id, b.name, p.code, s.status, s.provider, s.metadata, s.created_at FROM subscriptions s
JOIN businesses b ON b.id = s.business_id JOIN plans p ON p.id = s.plan_id
WHERE p.price_minor > 0 AND (s.metadata LIKE '%gateway_bypassed%' OR s.provider IS NULL OR s.provider = 'direct');
SELECT * FROM credit_transactions WHERE metadata LIKE '%gateway_bypassed%';
-- 3. Owners with many businesses (C4 replay) and their free wallets
SELECT owner_user_id, COUNT(*) AS businesses FROM businesses GROUP BY owner_user_id HAVING COUNT(*) > 1 ORDER BY businesses DESC;
-- 4. Admin/owner invitations not sent by the owner (C7)
SELECT ei.id, b.name, ei.email, r.code, ei.invited_by, ei.status FROM employee_invitations ei
JOIN roles r ON r.id = ei.role_id JOIN businesses b ON b.id = ei.business_id
WHERE r.code IN ('business_owner','owner','business_admin','admin') AND ei.invited_by <> b.owner_user_id;
-- 5. Support messages written into someone else's ticket (C5)
SELECT m.id, m.ticket_id, m.sender_user_id, t.user_id AS ticket_owner, m.created_at FROM support_ticket_messages m
JOIN support_tickets t ON t.id = m.ticket_id JOIN users u ON u.id = m.sender_user_id
WHERE m.sender_user_id <> t.user_id AND u.platform_role <> 'super_admin';
-- 6. Script hidden in brand-kit colours (H4)
SELECT id, business_id, primary_color, secondary_color, accent_color FROM brand_kits
WHERE CONCAT_WS('', primary_color, secondary_color, accent_color) REGEXP '[^#0-9A-Fa-f]';
-- 7. Fake feedback (C5)
SELECT fr.* FROM feedback_responses fr LEFT JOIN feedback_requests f ON f.id = fr.feedback_request_id WHERE f.token_hash IS NULL;
-- 8. Custom roles using a built-in owner/admin name (N9)
SELECT id, business_id, code, name FROM roles WHERE business_id IS NOT NULL AND code IN ('business_owner','owner','business_admin','admin','super_admin');
-- 9. Ambassador renewals that were not charged (N4): the period started long after the last real charge
SELECT s.id, s.business_id, s.current_period_start, t.created_at AS last_charge FROM brand_ambassador_subscriptions s
JOIN credit_transactions t ON t.id = s.credit_transaction_id WHERE s.current_period_start > DATE_ADD(t.created_at, INTERVAL 1 DAY);
-- 10. WhatsApp media links that are not normal web links (N3)
SELECT id, business_id, conversation_id, media_url FROM whatsapp_messages
WHERE media_url IS NOT NULL AND media_url <> '' AND media_url NOT REGEXP '^https?://';
```

For N3 also look for web-page files among saved WhatsApp media (on the server; if media is on S3, look under `private/whatsapp-media/` in the bucket):

```bash
find /var/www/replica.dhanode.com/storage/app/private/whatsapp-media -type f \( -iname "*.htm*" -o -iname "*.svg" -o -iname "*.xml" -o -iname "*.js" -o -iname "*.php" \)
```

Any file found = someone may have tried N3 on that business. Tell Prince which business; its staff sessions should be logged out (step 3 already does this for everyone).

**Before deploy, check statuses (N5).** After this deploy only users with status `active` can use the app or web (`pending` = sign-up not finished; login already worked this way, now running sessions follow it too). A business is blocked only when its status is `suspended`.

```sql
SELECT status, COUNT(*) FROM users GROUP BY status;
SELECT status, COUNT(*) FROM businesses GROUP BY status;
```

If real working users show any status other than `active`, or a real customer's business shows `suspended`, stop and tell the developer before deploy.

**Step 8 — Deploy this package:**

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force          # no new migrations in this fix, safe to run
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl restart php8.5-fpm    # then restart queue workers, Reverb and the WhatsApp QR service
```

The WhatsApp QR service now **refuses to start** if `AUTHENTICATION_API_KEY` / `EVOLUTION_API_KEY` is not set. That is on purpose.

**Step 9 — Super admin accounts:** reset every super admin password and delete unknown ones. At the first login after this deploy, each super admin is taken to a **Two-factor** page and must scan the QR code with an authenticator app (Google Authenticator, Microsoft Authenticator). The page then shows **recovery codes once** — write them on paper and keep them safe.

If a super admin loses both the phone and the recovery codes, only the server expert can reset it:

```sql
UPDATE users SET two_factor_secret = NULL, two_factor_recovery_codes = NULL, two_factor_confirmed_at = NULL
WHERE email = 'SUPER_ADMIN_EMAIL_HERE' AND platform_role = 'super_admin';
```

---

## 5. What your team will notice (behaviour changes)

1. **Employees need the right permission now.** Owners and business admins are not affected. For employees, the owner must tick the permission in Roles:
   - creating, editing or deleting anything in Business profile, Settings, Branches, AI Training, Business Q&A, Images, Videos, Content, Meta Ads, Catalog, Brand Ambassadors, Voice → that module's create/update/delete permission
   - **generating images or videos spends credits → needs `images.create` / `videos.create`.** The ready-made **Marketing Employee** role only has view, so tick create for marketing staff who should generate.
   - Web panel pages for Leads, Customers, WhatsApp, AI Training, AI Content, Meta Ads, Billing and Integrations need that module's view permission (menus already hide them).
   - In the mobile API, **viewing** these newly checked areas is still open to all members so app screens do not break. Only changes are blocked.
2. **Users with two-factor turned on:** in the app, "OTP" login now also needs the authenticator code. The app already shows a "Switch to Authenticator (2FA)" button, so they can log in that way. The web already worked like this.
3. **Plan change in the app/API:** a paid plan now creates a "pending payment" order (`202`, `gateway_required: true`) instead of switching the plan. Free plans still switch directly. `subscription/preview-change`, `/cancel`, `/resume` now answer `409` (they never had real logic, they only created rows).
4. **Endpoints that only created junk rows** now answer `501 Not available yet`: `assignment-rules/simulate`, `leads/bulk-assign`, `leads/bulk-status`. `POST /api/v1/employee-invitations/{token}/accept` answers `410` — invitations are accepted through the email link (that flow works and is unchanged).
5. **Edit employee (web):** only the owner or an admin can change a member's email/mobile, and only if that person uses Dhanode with this business alone. After the change, that member is logged out everywhere. The owner cannot be edited from this page.
6. **Invites:** only the real owner can give the owner role; only the owner or an admin can give the admin role.
7. **Super admin login** has an "Authenticator code" box and no "remember me".
8. **Public feedback link** `/feedback/{token}` now works only with a real token (matched by its SHA-256 hash) and accepts one answer per link.
9. New invoices are saved privately; the business "Download invoice" button now works.

**Added by the second check:**

10. **Super admin:** first login after deploy opens the Two-factor setup page. Nothing else in the control center opens until it is done.
11. **"Suspended" now really blocks.** A suspended business: nobody from it can use the app or web (`403 BUSINESS_SUSPENDED`). A user whose status is not `active`: logged out everywhere at once. The status check to run before deploy is in section 4, just above step 8.
12. **WhatsApp files:** pictures, video, audio and PDF open in the browser. Every other file type downloads.
13. **Brand ambassador renewals are charged every month now.** Before, a renewal was either free or failed.
14. **OTP limit per network:** 60 SMS and 120 email OTPs per hour from one internet connection. Normal users never reach this. For a sign-up event on one Wi-Fi, raise the value for that day.
15. **API ceiling:** more than 600 calls in a minute by one user gets `429 Too Many Requests`.
16. **Role names** "Owner", "Business Owner", "Admin", "Business Admin", "Super Admin" cannot be used for a custom role.
17. **Free trial plan:** once per business.
18. **App logout** now ends that phone's session fully. If the app's saved session token is ever used twice, that phone is logged out and the user signs in again with OTP.
19. **Exports:** a cell starting with `=`, `@`, or `+`/`-` followed by text gets a `'` in front. Numbers and phone numbers are unchanged.
20. **"Convert lead to customer"** address now accepts only a form post. No screen in the current web panel uses the old link.

---

## 6. Needs your decision, Prince (I did not change these)

1. **Free credits:** web sign-up gives every new business **100 credits**; app sign-up gives **0**. You said "no free trial". Tell the developer which one is correct.
2. **Wrong brand in OTP email:** the email OTP text ends with *"This SMS has been sent from GuestRAR."* (`app/Services/Auth/OtpDeliveryService.php`). Users see this. Should be changed to Dhanode wording.
3. **Meta Pixel id `830164313420063`** is loaded on the logged-in app pages (`resources/views/app.blade.php`). Confirm this pixel belongs to Dhanode's Meta account. If not, remove it — it would send your users' activity to someone else. Also note: the current Content-Security-Policy blocks Facebook scripts unless `WEB_CSP` in `.env` allows them.
4. **Account deletion and data export APIs are empty shells.** `POST /account-deletion-requests` and `POST /data-exports` only answer "queued" — nothing happens. Your privacy policy promises self-service deletion, so this must be built before launch.

**Still open (known, lower risk):**
- Changing email/mobile for users **without** two-factor still has no OTP to the new contact. Needs a small new screen (send OTP to new email/mobile, confirm).
- The Content-Security-Policy still allows inline scripts (`'unsafe-inline'`) because many pages use inline `<script>`. Moving them to files would allow removing it.
- `roles.manage` is admin-level power (it can give any permission to anyone). Owners should give it only to people they fully trust.
- **OTP flood from many networks:** the new limit (N8) is per internet connection. An attacker using thousands of connections can still drain SMS. Real protection is outside the code: a Cloudflare rate-limit rule or Turnstile check on the OTP request pages, plus a daily cap and low-balance alert at the SMS provider.
- An authenticator code can be used again inside its own short time window (about 30–90 seconds) by someone who saw it. Low risk, not fixed.

---

## 7. How the two research PDFs were used

Both registers say "research cases, NOT RUN" — they are checklists of **areas to examine**, mostly server and configuration topics. I checked every area that applies to this code. Most of the real holes (C1–C7) were in business logic, which the registers do not cover case by case, so I checked that separately.

| Area | Closest cases | What I found | Result |
|---|---|---|---|
| Private scripts reachable from the web | PHP-177 | `/hash-password` debug route; unrouted methods that granted free credits and "verified" email without an OTP | Removed |
| Environment depends on host setting | PHP-182 | `APP_ENV=local` switched on a fixed OTP | Fixed + `.env` rule |
| `.user.ini`, auto_prepend/append, include path | PHP-204–218 | Only `public/index.php` and the stock `.htaccess` in `public/`; no `.user.ini` | Clean (server command in step 1) |
| Raw vs parsed request body, input shape | PHP-219–238 (221, 235) | Webhooks sign the raw body correctly; generic API copied any input field into database columns | Fixed (C5, M6) |
| Uploads | PHP-239–256 | Support, logo and knowledge uploads check type and size and use private disks. **Second check:** files *received* on WhatsApp were shown with the sender's file type — I missed this on 8 December | Fixed (N3, N18) |
| New files get the right access | PHP-296 | Invoices on the public disk | Fixed (M3) |
| Path resolution | PHP-295 | QR service instance name could leave the sessions folder | Fixed (H8) |
| Outbound requests / SSRF | PHP-257–278 | Website reader blocks private IPs and redirects; other fetches use provider URLs only | Clean |
| Subprocess | PHP-315–334 (316) | ffmpeg/ffprobe use argument lists, no shell | Clean |
| Credential handling | LIN-019–034 (028) | Login token treated as a full credential | Fixed (C1) |
| Attempt counter reset | LIN-191 | OTP counter rolled back | Fixed (C2) |
| Missing secret = allow all | LIN-195 | Meta webhook, QR service | Fixed (H7, H8) |
| Apache proxy / TLS / access | LIN-253–296 (270, 285) | Evolution API public on HTTP | Fixed template (H9, SERVER) |
| Forwarded-address trust | LIN-271–274 | App does not trust `X-Forwarded-For`. **Second check:** behind Cloudflare this made every visitor look like one IP | Fixed (N11): Cloudflare's header is trusted only when the connection comes from Cloudflare's network |
| Backups | LIN-381–402 (383, 387, 402) | `.env` backups not locked; "replica" is really production | SERVER (steps 4–5) |
| Package provenance | LIN-403–424 (421) | Alpine from CDN; vendor JS checked byte-for-byte | Fixed (M7) |
| Logs, secrets in arguments | LIN-465–482 (481) | OTPs in logs; MsgKing deploy script took keys as command arguments | Fixed + script removed + key rotation (step 2) |

---

## 8. Tests run

- **23 security attack tests** (`SecurityAuditRegressionTest.php`): old code **0 of 23 blocked**, new code **23 of 23 blocked**. (11 from the first check, 12 from the second.)
- **Project feature tests:** 528 tests, 523 pass. The 5 that fail **fail the same way on the original code** and have nothing to do with security (route count snapshot, web-parity snapshot, one registration test, branch-manager permission list, a report route name). Developers should fix those separately.
- **Unit tests:** 61 of 61 pass.
- Two project tests were updated to the new secure rules (OTP + authenticator login, and onboarding now needs a verified OTP). In `phpunit.xml`, `SUPER_ADMIN_REQUIRE_2FA` is `false` for the older tests; the rule itself is tested with it switched on.
- Every changed PHP file passes `php -l`; the Node QR service passes `node --check`; all 809 routes load.
- Tests ran on PHP with an in-memory SQLite database, not on your MySQL server.

---

## 9. What was NOT covered (honest limits)

- No test against your **live** server, database or network. A backdoor on the server itself cannot be seen from code — that is why section 4 exists.
- The Flutter app was checked for keys, network security, token storage and login logic, not every screen.
- `vendor/` and `node_modules/` are not in the zip; they come from the lock files at deploy time. **I could not check the packages for known security bugs** — the advisory services are not reachable from my workspace. The server expert must run `composer audit` and `npm audit` after install and send the output to the developer.
- Second check: 9 of the 20 new fixes have no attack test (marked *Review* in section 3A). They are small, direct code changes, but they are not proven by a test.
- Two checks found 45 holes. A third pair of eyes can find more. Before real customer money and data go on this, get a paid penetration test on the live server.
- Payment flow end-to-end with real Instamojo and the voice-calling provider were reviewed in code only.

---

## 10. Files changed

`app/Providers/AppServiceProvider.php` · `app/Http/Controllers/Api/V1/AuthController.php` · `app/Http/Controllers/Api/V1/BillingController.php` (free-credit method removed) · `app/Http/Controllers/Api/V1/EmployeeController.php` · `app/Http/Controllers/EmployeeInvitationController.php` · `app/Http/Controllers/Web/Admin/AuthController.php` · `app/Http/Controllers/Web/Admin/InvoiceController.php` · `app/Http/Controllers/Web/BusinessAdmin/AuthenticationController.php` · `.../IntegrationsSystemController.php` · `.../RegistrationOnboardingController.php` · `.../TeamAccessController.php` · `.../WebRegistrationController.php` · `app/Http/Middleware/EnsureWebPermission.php` · `app/Http/Middleware/ResolveTenant.php` · `app/Services/Api/ApiEndpointService.php` · `app/Services/Api/TenantReferences.php` (new) · `app/Services/Auth/OtpDeliveryService.php` · `app/Services/Auth/RbacService.php` · `app/Services/Auth/WebAuthenticationService.php` · `app/Services/Auth/WebTenantAccessService.php` · `app/Services/Meta/MetaLeadIngestionService.php` · `app/Actions/Tenant/InviteEmployeeAction.php` · `config/launch.php` · `routes/api_v1.php` · `routes/web.php` · `resources/views/admin-panel/auth/login.blade.php` · `resources/views/admin-panel/brand-kits/index.blade.php` · `resources/views/layouts/super-admin.blade.php` · `scripts/whatsapp-qr-service.mjs` · `deployment/evolution/install.sh` · `deployment/evolution/whatsapp-api.dhanode.com.conf` · `tests/Feature/SecurityAuditRegressionTest.php` (new) · `tests/Feature/TwoFactorAuthenticationFlowTest.php` · `tests/Feature/WebAuthenticationPhaseOneTest.php`

**Second check (9 December) — changed:** `.env.example` · `app/Actions/Commerce/PurchaseBrandAmbassadorAction.php` · `app/Http/Controllers/Api/V1/AiSettingController.php` · `.../AiTrainingController.php` · `.../AuthController.php` · `.../BillingController.php` · `.../DashboardController.php` · `.../MarketingController.php` · `.../MsgKingController.php` · `.../NotificationController.php` · `.../RoleController.php` · `app/Http/Controllers/Web/Admin/ReportController.php` · `app/Http/Controllers/Web/BusinessAdmin/AiContentController.php` · `.../CustomersController.php` · `.../FeedbackReEngagementController.php` · `.../ImageGenerationController.php` · `.../MetaAdsController.php` · `.../MsgKingController.php` · `.../VideoGenerationController.php` · `.../WhatsappController.php` · `app/Http/Middleware/EnsureSuperAdmin.php` · `.../EnsureWebPermission.php` · `.../EnsureWebSessionActive.php` · `.../ResolveTenant.php` · `.../SecurityHeaders.php` · `app/Providers/AppServiceProvider.php` · `app/Services/Api/ApiEndpointService.php` · `app/Services/Auth/OtpDeliveryService.php` · `app/Services/Auth/WebTenantAccessService.php` · `app/Services/Billing/CreditReservationService.php` · `app/Services/WhatsApp/ConversationService.php` · `app/Services/WhatsApp/EvolutionMessageImporter.php` · `bootstrap/app.php` · `config/auth_otp.php` · `config/filesystems.php` · `config/launch.php` · `phpunit.xml` · `resources/views/admin-panel/leads/show.blade.php` · `routes/web.php` · `tests/Feature/SecurityAuditRegressionTest.php`

**Second check — new files:** `app/Http/Controllers/Web/Admin/TwoFactorController.php` · `app/Http/Middleware/ResolveClientIp.php` · `app/Support/CsvSafe.php` · `resources/views/admin-panel/auth/two-factor.blade.php`

No database migrations were added or changed.

## 11. Removed from the package (not needed to run the app)

`a.pdf`, root screenshots and logo copies (`current-owner-dashboard.png`, `production-login-ui.png`, `reference-aquiry-dashboard*.png`, `dhanode_logo.png`, `logo.png`, `fav.png` — the app uses its own copies in `public/`), `plan.md`, `plan_extracted.txt`, `deployment_employee_invitation_routes.patch`, `deploy-msgking-env-1.1.29.sh` (took secret keys as command arguments), `deploy-update-gate.sh` (one-time script; left unlocked `.env` backups), `flow_images/` (147 MB of design images), `autobluetick/` (old IDE/build leftovers with a developer's local paths), `resources/views/admin/authentication/otp-verification.blank.php` (stray unused file). They are still in your original `dhanode.zip` if anyone needs them.
