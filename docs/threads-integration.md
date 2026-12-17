# Threads in Dhanode

Dhanode uses Meta's official **Threads API** (`graph.threads.net`, version `v1.0`).

Threads is a **separate use case with its own app ID and secret**. An Instagram token cannot publish to Threads,
so each business connects its Threads profile on its own. Tokens stay on the server, encrypted, and are never
sent to the web pages or the mobile app.

## What works

| Feature | Meta permission | Server switch |
|---|---|---|
| Connect, profile | `threads_basic` | `THREADS_ENABLED` |
| Text, photo, video and carousel posts; threads of up to 10 parts; schedule, retry | `threads_content_publish` | `THREADS_ENABLED` |
| Read replies to your posts, reply, hide replies, AI reply suggestions | `threads_read_replies`, `threads_manage_replies` | `THREADS_REPLIES_ENABLED` |
| Views, likes, replies, reposts, quotes, followers | `threads_manage_insights` | `THREADS_INSIGHTS_ENABLED` |
| Mentions of your profile | `threads_manage_mentions` | `THREADS_MENTIONS_ENABLED` |

A permission is only asked for when its switch is on. Switch it on only after Meta approved it.

Multi-part threads publish the first post, then each next part as a reply to the previous one (`reply_to_id`).
They therefore also need `threads_manage_replies`.

## Meta app setup

1. In [Meta for Developers](https://developers.facebook.com/apps), create an app and add the use case
   **Access the Threads API**.
2. Under **Use cases → Customize → Settings**, copy the **Threads app ID** and **Threads app secret** into
   `THREADS_APP_ID` and `THREADS_APP_SECRET`.
3. Add these URLs:
   - Redirect callback URL: `https://<your domain>/api/v1/threads/callback`
   - Uninstall callback URL: `https://<your domain>/api/v1/threads/deauthorize`
   - Delete callback URL: `https://<your domain>/api/v1/threads/data-deletion`
4. Under **Permissions**, add the permissions from the table you need.
5. For webhooks (optional), use callback URL `https://<your domain>/api/v1/webhooks/threads` and set the verify
   token to the value of `THREADS_WEBHOOK_VERIFY_TOKEN`. Without webhooks, `social:sync` fetches new replies and
   mentions every 15 minutes, and **Get new Threads replies** (web) or **Get new replies** (app) fetches them straight away.
6. In development mode, add testers under **App roles → Roles → Threads testers**. Each tester accepts the invite
   in Threads (Settings → Account → Website permissions).

`php artisan social:check` prints the exact URLs this server uses.

## Environment variables

```
THREADS_ENABLED=true
THREADS_APP_ID=
THREADS_APP_SECRET=
THREADS_REDIRECT_URI=            # empty = APP_URL/api/v1/threads/callback
THREADS_WEBHOOK_VERIFY_TOKEN=
THREADS_API_VERSION=             # empty = v1.0
THREADS_REPLIES_ENABLED=false    # after App Review
THREADS_INSIGHTS_ENABLED=false   # after App Review
THREADS_MENTIONS_ENABLED=false   # after App Review
```

## How it works

**Connecting.** Connecting works the same way as Instagram: a single-use 10-minute state tied to the business and
member, a 60-day token stored encrypted, and refresh by `social:maintain`.

**Publishing.**

1. Create a container (`/me/threads`).
2. For photos and videos, wait until it is `FINISHED`.
3. Publish it (`/me/threads_publish`).

A post is marked **Published** only with the Threads post ID. If Threads did not answer in time, the post becomes
**Check needed**: someone confirms with the link or retries. Publishing the same finished container again returns
the same post, so a retry after a timeout does not make a second post.

**Follower growth.** Threads gives the follower count only through insights (`threads_manage_insights`) and only for
today. Dhanode keeps one reading per day (daily at 05:30 by `social:sync --followers`, and with **Sync now**), so the
**Followers** card shows growth from the first reading on. Without the insights permission the card says why.

**Replies and mentions.** These are saved under **Replies**. They can be answered, hidden or made into CRM leads
(sources **Threads Reply** and **Threads Mention**). Threads authors are matched by their Threads handle, never by
display name.

## Limits from Meta

- 250 posts and 1,000 replies per profile per 24 hours.
- Text: 500 characters per post.
- Photos: JPEG or PNG, up to 8 MB.
- Videos: MP4 or MOV, up to 5 minutes and 1 GB.
- Carousel: 2 to 20 items.

## Troubleshooting

| What you see | What to do |
|---|---|
| "Setup required" | Add the Threads app ID and secret, set `THREADS_ENABLED=true`, run `php artisan config:cache`. |
| Sign-in fails with a redirect error | The Redirect callback URL must match `social:check` exactly. |
| "Get new Threads replies" says permission missing | Replies are not approved yet, or the account connected before `THREADS_REPLIES_ENABLED` was on. Reconnect. |
| Analytics say "Not available" | `threads_manage_insights` is not approved or not granted. Numbers are never shown as 0 when Meta did not give them. |
