# Instagram in Dhanode

Dhanode uses Meta's **Instagram API with Instagram Login** (`graph.instagram.com`, version `v27.0`).
Businesses connect an Instagram **business or creator** account. Personal Instagram accounts cannot use this API.
Dhanode never asks for an Instagram password and does not scrape anything.

Tokens stay on the server, encrypted in `social_connections.access_token`. The web pages and the mobile app
never receive them.

## What works

| Feature | Meta permission | Server switch |
|---|---|---|
| Connect, profile, followers | `instagram_business_basic` | `INSTAGRAM_ENABLED` |
| Photo, carousel (2–20 items), Reel, Story; schedule, retry | `instagram_business_content_publish` | `INSTAGRAM_ENABLED` |
| Direct messages, AI replies, keyword replies | `instagram_business_manage_messages` | `INSTAGRAM_MESSAGING_ENABLED` |
| Comments: reply, hide, delete, private reply, keyword rules | `instagram_business_manage_comments` | `INSTAGRAM_COMMENTS_ENABLED` |
| Reach, views, likes, saves, shares | `instagram_business_manage_insights` | `INSTAGRAM_INSIGHTS_ENABLED` |
| Follower count per day (follower growth) | `instagram_business_basic` | `INSTAGRAM_ENABLED` |
| New follows and unfollows per day (100+ followers) | `instagram_business_manage_insights` | `INSTAGRAM_INSIGHTS_ENABLED` |

A permission is only asked for when its switch is on. Switch it on **only after Meta App Review approved it**
(see `docs/meta-app-review.md`). Accounts connected before a switch was turned on must reconnect to grant it.

## Meta app setup

1. In [Meta for Developers](https://developers.facebook.com/apps), create an app of type **Business**.
2. Add the use case **Manage messaging & content on Instagram**, then open **API setup with Instagram login**.
3. Copy the **Instagram app ID** and **Instagram app secret** shown there. These are not the Facebook app ID.
   Put them in `INSTAGRAM_APP_ID` and `INSTAGRAM_APP_SECRET`.
4. Under **Set up Instagram business login → Business login settings**, add the OAuth redirect URL exactly:
   `https://<your domain>/api/v1/instagram/callback`
   (it is `APP_URL` + `/api/v1/instagram/callback`; `INSTAGRAM_REDIRECT_URI` overrides it).
5. Under **Configure webhooks**:
   - Callback URL: `https://<your domain>/api/v1/webhooks/instagram`
   - Verify token: the value of `INSTAGRAM_WEBHOOK_VERIFY_TOKEN` (any long random text).
   - Subscribe to the fields `messages` and `comments`.
6. Under **App settings → Basic**:
   - Deauthorize callback URL: `https://<your domain>/api/v1/instagram/deauthorize`
   - Data deletion request URL: `https://<your domain>/api/v1/instagram/data-deletion`
7. In development mode, add each tester's Instagram account under **App roles → Roles → Instagram testers**,
   and accept the invite in Instagram (Settings → Website permissions → Apps and websites → Tester invites).

`php artisan social:check` prints the exact URLs this server uses. It does not call Meta and never prints secrets.

## Environment variables

```
INSTAGRAM_ENABLED=true
INSTAGRAM_APP_ID=
INSTAGRAM_APP_SECRET=
INSTAGRAM_REDIRECT_URI=            # empty = APP_URL/api/v1/instagram/callback
INSTAGRAM_WEBHOOK_VERIFY_TOKEN=
INSTAGRAM_GRAPH_VERSION=           # empty = v27.0
INSTAGRAM_MESSAGING_ENABLED=false  # after App Review
INSTAGRAM_COMMENTS_ENABLED=false   # after App Review
INSTAGRAM_INSIGHTS_ENABLED=false   # after App Review
```

Put real values in the server's secret store (AWS Secrets Manager for live), never in Git.

## How it works

**Connecting.** Dhanode makes a 64-character, single-use `state` tied to the business and the member who clicked
Connect. It lasts 10 minutes. The callback swaps the code for a 60-day token and saves it encrypted. A reused or
expired link is refused. `social:maintain` refreshes tokens before they expire; if refreshing fails, the account
shows **Reconnect required** and scheduled posts to it fail with a clear reason.

**Publishing.** Meta downloads each file from a short-lived signed link. With `MEDIA_STORAGE_DRIVER=s3`, Dhanode
prepares Instagram feed photos as JPEGs before creating the container and signs a direct download from private S3.
Other media uses `/api/v1/social/media/{id}`, which requires a public HTTPS `APP_URL`. The steps are:

1. Create a container (`/me/media`).
2. Wait until its `status_code` is `FINISHED`. Reels can take minutes; the job checks again without blocking.
3. Publish it (`/me/media_publish`).

A post is marked **Published** only when Meta returns the media ID. If Meta does not answer while publishing, the
post becomes **Check needed** instead of being sent again; a person opens Instagram and confirms or retries.

**Messages.** Meta sends messages to the webhook. Each event is stored once (`social_webhook_events.event_key`),
so Meta's retries are ignored. Replies are only allowed within 24 hours of the customer's last message. AI never
answers the business's own messages ("echoes") and stops when a team member takes over a chat.

**Comment to private message.** For a comment that matches a keyword rule (for example "PRICE"), Dhanode can send
**one** private message within 7 days of the comment. It also saves the person as a CRM lead (source
**Instagram Comment** or **Instagram Reel Enquiry**). Dhanode never sends a second automatic message to the same
person for the same post.

**Team.** A chat or comment can be given to any team member whose role can use the social inbox (**Assign to a
team member…** on the web and in the app). That person gets a notification. Lists can be filtered by who has them.

**Follower growth.** Meta gives only today's follower count, so Dhanode keeps one reading per account per day (at
connect, health checks, syncs and daily at 05:30 by `social:sync --followers`). The **Followers** card on Insights
draws these readings. With the insights permission and 100 or more followers, it also shows Meta's new follows and
unfollows per day (`follows_and_unfollows`). Nothing is estimated: days before the first reading stay empty.

**Leads.** Instagram leads are matched by Instagram account ID, never by display name. Lead Ads leads (Facebook
and Instagram forms) arrive through `/api/v1/webhooks/meta/lead-ads`; see `docs/meta-app-review.md`.

## Limits from Meta

- 100 published posts per account per 24 hours (a carousel counts as one).
- Captions: 2,200 characters, 30 hashtags, 20 mentions.
- Photos: JPEG, up to 8 MB, aspect ratio 4:5 to 1.91:1.
- Reels: MP4 or MOV, 3 seconds to 15 minutes, up to 300 MB.
- Story videos: 3 to 60 seconds, up to 100 MB.
- Messages: up to 1,000 bytes of text.

## Troubleshooting

| What you see | What to do |
|---|---|
| "Setup required" | Add the app ID and secret, set `INSTAGRAM_ENABLED=true`, run `php artisan config:cache`. |
| Sign-in says the redirect URL is invalid | The URL in the Meta app must match `social:check` exactly, including https. |
| Posts stay "Queued" | The scheduler or the `social` queue is not running. Run `php artisan social:check`. |
| Photo post fails with "could not download" | Check that a fresh signed URL returns `200 OK` and `image/jpeg` on a GET from outside the app without cookies. Check the status in S3 or the web server logs. Keep the signed URL private. |
| No messages arrive | Webhook fields not subscribed, the verify token differs, or messaging is not approved yet. The account card shows "not receiving". |
| "Reconnect required" | The token expired or the person removed the app in Instagram. Click Reconnect. |
