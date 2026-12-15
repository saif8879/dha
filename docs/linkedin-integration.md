# LinkedIn publishing

Dhanode can connect LinkedIn accounts and write, approve, schedule and publish LinkedIn posts. It uses only LinkedIn's official APIs. There is no scraping, browser automation or saved LinkedIn password.

- **Web:** Business panel → **LinkedIn Automation** (`/admin/linkedin`; the old `/automation/linkedin` redirects there).
- **Mobile app:** More → **LinkedIn** (`/linkedin`).
- **Platform admin:** Super Admin → **LinkedIn Publishing** (`/super-admin/operations-support/linkedin-monitor`).

LinkedIn is off until the server has LinkedIn app keys and `LINKEDIN_ENABLED=true`. Until then the page shows "Setup required", and businesses can still write and save drafts.

## 1. LinkedIn Developer Portal

1. Sign in at <https://www.linkedin.com/developers/apps> with the LinkedIn account that will own the app, and choose **Create app**.
   - **App name:** Dhanode
   - **LinkedIn Page:** the Dhanode company page. Every app must be linked to a page.
   - **Privacy policy URL:** `https://dhanode.com/privacy-policy`
   - **App logo:** square, at least 100×100 px.
2. **Verify the page link.** On the app's **Settings** tab, choose **Verify** next to the company page. Send the generated link to an admin of that page and ask them to approve it. Restricted products cannot be requested until this is done.
3. On the **Products** tab, request:
   - **Sign In with LinkedIn using OpenID Connect**: scopes `openid`, `profile`. Self-serve, granted at once.
   - **Share on LinkedIn**: scope `w_member_social`. Self-serve, granted at once.
   - Only if company pages or analytics are wanted, **Community Management API**. This one is restricted: LinkedIn reviews the application and the use case, and may ask for a screencast. It grants `w_organization_social`, `r_organization_social`, `rw_organization_admin` and `r_member_postAnalytics`. LinkedIn may require this product to be the only product on its app. If so, read "Known limitations" below before applying.
4. On the **Auth** tab, under **Authorized redirect URLs for your app**, add exactly:

   ```
   https://dhanode.com/api/v1/linkedin/callback
   ```

   Add a staging or local URL only for an environment that will really use it, e.g. `https://staging.dhanode.com/api/v1/linkedin/callback`. LinkedIn compares the URL character for character.
5. On the same tab, copy the **Client ID** and **Primary Client Secret**. Put them in the server's secret store (AWS Secrets Manager, see `docs/aws-secrets-manager.md`). Never put them in Git, a ticket or chat.

Email (`email` scope) is not requested. Dhanode does not need the member's email.

## 2. Server settings

| Variable | Value |
|---|---|
| `LINKEDIN_ENABLED` | `true` once the keys are set |
| `LINKEDIN_CLIENT_ID` | Client ID from the Auth tab |
| `LINKEDIN_CLIENT_SECRET` | Primary Client Secret (secret store only) |
| `LINKEDIN_REDIRECT_URI` | Leave empty to use `${APP_URL}/api/v1/linkedin/callback`. It must match the portal exactly. |
| `LINKEDIN_API_VERSION` | `YYYYMM` sent as the `Linkedin-Version` header. Empty = `202611`. LinkedIn supports each version for about a year; move it forward after testing. |
| `LINKEDIN_ORGANIZATION_ENABLED` | `true` only after Community Management API is approved (company pages) |
| `LINKEDIN_ANALYTICS_ENABLED` | `true` only after Community Management API is approved (post numbers) |
| `LINKEDIN_LEAD_FORMS_ENABLED` | Leave `false`. Lead Gen Forms sync is not built yet (see limitations). |
| `LINKEDIN_DEFAULT_ACCOUNT_LIMIT` / `_MONTHLY_POSTS` / `_SCHEDULED_POSTS` | Used when a business plan has no LinkedIn rule. Defaults are 5 / 300 / 100. |
| `LINKEDIN_AI_CREDITS_PER_POST` | AI credits charged for each generated post (default 1) |

After changing settings, run `php artisan config:cache` and then `php artisan linkedin:check`. That command lists each requirement as OK or missing. It never prints a secret.

## 3. Queue worker and scheduler

**Publish now** sends text, link, photo and document posts during the click itself when their files add up to 25 MB or less. The person sees LinkedIn's real answer at once, with no worker involved. Everything else runs on the queue named **`linkedin`** (not `default`): videos, larger files, waiting while LinkedIn processes a video or document, scheduled and recurring posts, retries and analytics. See `deployment/linkedin/README.md`.

- **A worker for the `linkedin` queue**, under a process supervisor (recommended; unit file in `deployment/linkedin/dhanode-linkedin.service`):

  ```
  php artisan queue:work --queue=linkedin --sleep=1 --timeout=900 --memory=512 --max-time=3600
  ```

  LinkedIn jobs set their own retry rules (5 tries with growing waits, at most 12 hours). The long timeout covers large video uploads. A worker that only listens to `default` never runs these jobs. Run `php artisan queue:restart` after every deploy.
- Without a dedicated worker, the scheduler starts a short `linkedin` worker (`work-linkedin-queue`) every minute while that queue has jobs. This needs the database or Redis queue driver; jobs then start within about a minute.
- **The Laravel scheduler**, once a minute from cron:

  ```
  * * * * * cd /path/to/dhanode && php artisan schedule:run >> /dev/null 2>&1
  ```

  It runs these commands:
  - `linkedin:dispatch` every minute: sends scheduled posts and recurring slots, and recovers stuck jobs.
  - `linkedin:check-tokens` daily at 09:00: warns before access ends and marks expired accounts.
  - `linkedin:sync-analytics` every 6 hours, only when analytics is switched on.

The LinkedIn page, the mobile app and the platform monitor say why scheduled posts wait. They compare two times saved in the cache: the Laravel scheduler's own heartbeat (`scheduler-heartbeat`, every minute) and the time `linkedin:dispatch` last ran.

| Shown | Meaning | Fix |
|---|---|---|
| Not running | Neither ran in the last 5 minutes: no cron runs `schedule:run` | Add the cron line above to the crontab of the user that runs the website (for example `crontab -u www-data -e`), in the folder of the live release |
| LinkedIn step not running | The scheduler runs, but `linkedin:dispatch` does not | The cron runs an older copy of Dhanode (another folder or release), or `php artisan schedule:list` does not show `linkedin:dispatch` |
| LinkedIn step failing | `linkedin:dispatch` runs but stopped with an error | `php artisan linkedin:check` prints the error; often a migration that was not run |

The website and the cron must read the same cache (`CACHE_STORE`; with AWS Secrets Manager the cron needs the same AWS settings as the website). Otherwise the page shows "Not running" while the cron works. After adding the cron, wait a minute and run `php artisan linkedin:check`: all three scheduler lines should say OK.
The LinkedIn overview also warns when posts have waited in the queue for more than 5 minutes, which means no `linkedin` worker is running. `php artisan linkedin:check` prints the `linkedin` queue size and the number of waiting posts.

## 4. How it works

**Connecting**
- A person with the `linkedin.manage` permission taps **Connect LinkedIn**.
- Dhanode creates a single-use, random `state`, valid for 10 minutes and tied to that business and member, then opens LinkedIn's sign-in page.
- LinkedIn sends the person back to `/api/v1/linkedin/callback`. Dhanode checks and uses up the state, exchanges the code on the server, and saves the access token encrypted.
- Tokens never reach the browser or the app.
- On the phone, sign-in opens in the system browser. When the person returns to the app, the LinkedIn screen refreshes itself.

**Access**
- Member access lasts 60 days. LinkedIn issues refresh tokens only to approved partners, so Dhanode shows the end date and reminds people to **Reconnect** 7 days before.
- If LinkedIn later answers 401, the account is marked "Reconnect needed" and its posts wait.
- **Disconnect** deletes the saved token and cancels that account's scheduled posts. LinkedIn has no API for removing the app. The member can remove it under LinkedIn → Settings → Data privacy → Permitted services.

**Who can post where**
- A personal profile can only be used by the person who connected it.
- Company pages appear only when page access is approved and the member is an admin of the page.

**Approval**
- A post is sent only after a person approves its exact text, media and destination. Publish now and Schedule both record that approval.
- If the content changes after approval, the approval is dropped and the post is not sent until it is approved again.
- AI-written posts are always saved as drafts that need approval.

**Post types** (the composer's file picker follows the chosen type; the server applies the same rules)
- **Text**: no files. Line breaks, emoji, Hindi and `#hashtags` are kept.
- **Link / article**: a public `https` link with a title; optional description and one thumbnail image. LinkedIn does not read the page for API posts, so Dhanode sends the title and thumbnail itself.
- **Photo**: one JPG, PNG or GIF up to 10 MB, with optional alt text.
- **Several photos**: 2 to 20 photos, shown by LinkedIn as a gallery. The app's "image" with more than one photo is stored as this type.
- **Video**: one MP4, 75 KB to 500 MB.
- **Document**: one PDF, DOC, DOCX, PPT or PPTX up to 100 MB.
- A draft keeps its chosen type. Changing to a type that cannot hold the attached files is refused until they are removed. Removing a file keeps the type, so it can be replaced.

**Publishing**
1. Media is uploaded through LinkedIn's Images, Videos (multipart, then finalize) and Documents APIs, and Dhanode waits for processing. Image and document bytes are sent with the member token, as LinkedIn's samples show. Video parts go to LinkedIn's signed part URLs without it.
2. Dhanode then creates the post with the Posts API.
3. A post shows as Published only when LinkedIn returns the post id. That id and the post's link are stored.
4. When LinkedIn refuses a call, its own message is shown to the person and stored with the attempt, for example `LinkedIn said: "Not enough permissions to access: …" (HTTP 403)`. The text is cleaned first: anything that looks like a token or secret is replaced with `[hidden]`. The log entry `LinkedIn API error` carries the action, HTTP status, LinkedIn's code and request id, never the token.
5. Apps with only `w_member_social` may not be allowed to read media status. Dhanode then treats a photo as ready and gives a video or document a 2-minute processing window. The Posts API itself rejects media that is not ready.

**Safety against double posts**
- Each post is reserved for sending by a database update that only one worker can win, and a lock per post blocks a second job.
- If LinkedIn times out after Dhanode sent the post, the post goes to **Check on LinkedIn**. It is never resent automatically: a person opens LinkedIn and chooses "It is on LinkedIn" or "It is not on LinkedIn (allow retry)".
- 429 and 5xx answers are retried with growing waits. 400, 401, 403 and 422 answers stop the post and show what to fix. A 426 answer means `LINKEDIN_API_VERSION` is too old and must be moved forward by the administrator.
- Publish now first moves the post to "queued" with one conditional update, so a second click is refused. If a background run already holds the post, the click hands it to the queue instead of sending it itself.

**Scheduling**
- A post can be scheduled from 5 minutes to 30 days ahead, in the business's time zone (default Asia/Kolkata).
- Recurring schedules (daily, weekly on chosen days, monthly, every N days) each publish the next approved post in their queue.
- If no post is waiting, the slot is skipped. A slot never creates content.
- **Pause automation** holds everything. After a resume, posts more than 24 hours late are marked Missed instead of being sent.

**Analytics**
- Dhanode's own counts are always shown: published, failed, success rate, posts per day.
- LinkedIn's numbers (impressions, reactions, comments, reposts, clicks) appear only when analytics is approved and switched on. Otherwise they show "Not available", never 0.

**CRM**
- Leads and customers have a **LinkedIn profile** field. Only `linkedin.com/in`, `/company`, `/pub` and `/school` addresses are accepted, and they are stored as `https://www.linkedin.com/...`.
- "LinkedIn" is a lead source.
- Leads with the same LinkedIn profile are flagged as possible duplicates.
- Article links get UTM tags (`utm_source=linkedin`) so leads can be traced back.

## 5. API (all under `/api/v1/businesses/{business}/linkedin`)

| Method and path | Permission | Purpose |
|---|---|---|
| `GET /` | view | Overview: setup state, capabilities, plan, accounts, counts, settings |
| `POST /connect` | manage | `{client: web\|mobile}` → LinkedIn sign-in URL |
| `GET /accounts` | view | Connected accounts and their pages |
| `POST /accounts/{id}/check` | manage | Ask LinkedIn whether the access still works |
| `POST /accounts/{id}/disconnect` | manage | Delete saved access, cancel its scheduled posts |
| `PUT /settings` | manage | Time zone, UTM, reminder minutes |
| `POST /automation/pause`, `/automation/resume` | manage | Hold or release all automatic publishing |
| `GET /posts` | view | List, filter by status, search, page |
| `POST /posts` | create | New draft (send `idempotency_key` to avoid doubles) |
| `GET/PUT/DELETE /posts/{id}` | view/update/delete | Read, edit, delete |
| `POST /posts/{id}/media` | update | Upload a file or attach a media-library item |
| `DELETE /posts/{id}/media/{media}` | update | Remove a file |
| `GET /posts/{id}/media/{media}/file` | view | The stored file, for previews in the composer (photos, video and PDF inline; other files as a download) |
| `POST /posts/{id}/approve` | create | Approve the current content |
| `POST /posts/{id}/publish` | create | `{confirm: true}`, send now. **200** with the final post when LinkedIn answered (`published`, `failed` with LinkedIn's message, or `verification_required`); **202** while it continues on the `linkedin` queue (video, large files, media still processing, a retry after a rate limit) |
| `POST /posts/{id}/schedule` | create | `{scheduled_at, timezone}` |
| `POST /posts/{id}/queue` | create | Add to a recurring schedule's queue |
| `POST /posts/{id}/cancel` | delete | Cancel a scheduled post |
| `POST /posts/{id}/unschedule` | update | Move back to drafts |
| `POST /posts/{id}/duplicate` | create | Copy as a new draft |
| `POST /posts/{id}/retry` | create | Retry a failed post (not for "Check on LinkedIn"); answers like `publish` |
| `POST /posts/{id}/verify` | create | `{outcome: published\|not_published, url?}` |
| `POST /posts/bulk-approve`, `/posts/bulk-schedule` | create | Many posts at once |
| `GET /calendar` | view | `from`, `to` (max 2 months): posts and recurring slots |
| `GET/POST /schedules`, `PUT /schedules/{id}`, `POST /schedules/{id}/{pause\|resume\|cancel}` | view/manage | Recurring schedules |
| `POST /ai/generate` | create | `mode: post\|variations\|rewrite\|improve\|hashtags\|plan` |
| `GET /analytics`, `GET /analytics/export` | view | Summary and CSV |
| `POST /analytics/sync` | manage | Fetch LinkedIn numbers now (when approved) |

The public callback is `GET /api/v1/linkedin/callback`. Responses use the usual `{success, message, data}` shape and never contain tokens, file paths or internal ids.

## 6. Testing

**Automated (no LinkedIn calls; every LinkedIn answer is faked)**
- Backend: `php artisan test --filter LinkedIn`.
  - `tests/Feature/LinkedInIntegrationTest.php`: OAuth, publishing, media, scheduling, retries, limits, AI and analytics.
  - `tests/Feature/LinkedInWebTest.php`: web page, CRM field and platform monitor.
- App: `flutter test test/linkedin_screen_test.dart` inside `dhanode_app/`.

**Live check on staging (needs the keys and a test LinkedIn account; posts are real, so use a test profile)**
1. `php artisan linkedin:check` shows every item OK.
2. Connect a test profile from the web page, then from the app (Android and iOS). The account card shows the end date and "Post on profile".
3. Publish a text post. It shows Published within a few seconds, with a working **View on LinkedIn** link.
4. Repeat with a link with a thumbnail, one photo, several photos and a PDF: each should answer at once. Then an MP4: it shows "Sending to LinkedIn…" and turns to Published after LinkedIn processes it (needs the `linkedin` worker or the scheduler). Check each on LinkedIn.
5. Schedule a post 10 minutes ahead and confirm it goes out at the right local time. Pause automation and check that a due post waits.
6. Disconnect and confirm its scheduled posts are cancelled.
7. After Community Management approval: switch on the flags, reconnect, post to the company page, then run `php artisan linkedin:sync-analytics` and check the numbers.

## 7. Deploying and rolling back

**Deploy**
1. Merge the PR into `main`.
2. Deploy.
3. `php artisan migrate --force`. This migration only adds tables and two nullable columns.
4. `php artisan db:seed --class=AccessControlSeeder --force`. This adds `linkedin.view` to the sales manager and viewer roles and view/create/update to marketing staff. Owners and admins already have every permission.
5. Set the variables in section 2.
6. `php artisan config:cache`, then `php artisan queue:restart`. Make sure a worker listens to the `linkedin` queue (section 3).
7. Run `php artisan linkedin:check`.

**Turn it off without a deploy:** set `LINKEDIN_ENABLED=false` and run `config:cache`. No post is sent, and the pages show "Setup required".

**Roll back the schema:** `php artisan migrate:rollback --step=1` drops the LinkedIn tables and the two `linkedin_profile_url` columns. It also removes the LinkedIn permissions, plan features and app menu item. It keeps the "LinkedIn" lead source if any lead uses it. This deletes all LinkedIn drafts, history and saved access, so export what is needed first.

## 8. Known limitations

- **Company pages and LinkedIn analytics** need the restricted Community Management API. The code is built and tested against mocked answers only, so live verification waits for LinkedIn's approval. If LinkedIn insists that this product lives on a separate app, Dhanode would need a second set of keys; today it supports one LinkedIn app.
- **Follower growth** is not built. The overview shows "Not available".
- **Lead Gen Forms sync** is not built. It needs LinkedIn's restricted Lead Sync API. LinkedIn leads are added by hand with the "LinkedIn" source.
- **One post to several networks at once** is not offered. Dhanode has no organic Facebook or Instagram publishing to combine with, and YouTube publishing is a separate mobile flow. LinkedIn posts are published from the LinkedIn page and app.
- **Returning to the app after sign-in** is manual: the person switches back from the browser. No deep link is registered, and tokens never travel to the app either way.
- **Video uploads** are limited to MP4 up to 500 MB through this server. The server streams them to LinkedIn in 4 MB parts. Videos always publish in the background.
- **Video preview** in the composer shows the file name and size, not the video itself: the site's security policy does not allow `blob:` media, and it was not loosened for this.
- **Mentions** of people or pages are not supported; `@name` is sent as plain text.
