# Deploying Instagram, Threads and the Social Media workspace

This guide covers the server side. See the app setup guides for [Instagram](instagram-integration.md),
[Threads](threads-integration.md), [Facebook Page publishing](facebook-publishing.md) and [Meta App Review](meta-app-review.md).

## 1. Before deploying

- [ ] `APP_URL` is the public **https** address. Meta downloads post files from it and calls the webhooks on it.
- [ ] PHP GD with PNG and JPEG support is enabled in the web and queue worker runtimes for automatic Instagram feed photo conversion.
- [ ] The queue driver is `database` or `redis` (`QUEUE_CONNECTION`). `sync` would publish inside the web request.
- [ ] The Laravel scheduler cron runs for the website's user (step 4).
- [ ] The secrets are in the secret store (AWS Secrets Manager on live), never in Git:
      `INSTAGRAM_APP_SECRET`, `THREADS_APP_SECRET`, `INSTAGRAM_WEBHOOK_VERIFY_TOKEN`,
      `THREADS_WEBHOOK_VERIFY_TOKEN`, `META_WEBHOOK_VERIFY_TOKEN`.

## 2. Settings

Start with everything off; nothing changes for customers until `*_ENABLED` is true.

```
INSTAGRAM_ENABLED=false
INSTAGRAM_APP_ID=
INSTAGRAM_APP_SECRET=
INSTAGRAM_WEBHOOK_VERIFY_TOKEN=
INSTAGRAM_MESSAGING_ENABLED=false
INSTAGRAM_COMMENTS_ENABLED=false
INSTAGRAM_INSIGHTS_ENABLED=false

THREADS_ENABLED=false
THREADS_APP_ID=
THREADS_APP_SECRET=
THREADS_WEBHOOK_VERIFY_TOKEN=
THREADS_REPLIES_ENABLED=false
THREADS_INSIGHTS_ENABLED=false
THREADS_MENTIONS_ENABLED=false

META_WEBHOOK_VERIFY_TOKEN=
META_LEAD_ADS_ENABLED=false
```

The full list with comments is in `.env.example`.

## 3. Deploy

```
php artisan down --render="errors::503"     # optional
php artisan migrate --force
php artisan db:seed --class=AccessControlSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:clear
php artisan queue:restart
php artisan up
```

- The migration `2026_12_17_100000_create_social_media_publishing` only **adds** things: new `social_*` tables,
  two lead columns (`instagram_username`, `threads_username`), lead sources, plan features, `social.*` permissions
  and two mobile menu rows. It does not change or delete existing data.
- `AccessControlSeeder` gives the new `social.*` permissions to existing roles:
  - Owners and admins: everything.
  - Marketing and sales: view, create and inbox.
  - Support: none.

## 4. Scheduler and queue

Scheduled posts, retries, token refresh and Threads reply sync need the scheduler. Add this to the crontab of the
user that runs the website:

```
* * * * * cd /var/www/dhanode_new && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler runs:

| Command | When | What it does |
|---|---|---|
| `social:dispatch` | every minute | Queues posts that are due; recovers posts stuck after a worker restart |
| `social:maintain` | hourly | Refreshes tokens, flags expired accounts, removes old webhook history |
| `social:sync` | every 15 minutes (Threads on) | Fetches new Threads replies and mentions |
| `social:sync --analytics` | every 6 hours | Reads Instagram and Threads numbers |
| `social:sync --followers` | daily at 05:30 | Keeps each account's follower count for the day (and Instagram's follows and unfollows) |
| `queue:work --queue=social` | every minute while jobs wait | Runs publishing, webhook and AI reply jobs |

For a busy inbox, also run the dedicated worker in `deployment/social/` (systemd unit `dhanode-social`). Replies
then go out within seconds.

## 5. Check

```
sudo -u www-data php artisan social:check
```

This prints OK or FAIL for each check: app keys, verify tokens, https, queue driver and scheduler. It also prints
the exact redirect and webhook URLs to copy into the Meta app, how many posts are waiting, and the cron line if it
is missing. It never calls Meta and never prints secrets.

Super Admin → **Instagram & Threads** shows the same for the whole platform:

- Connected accounts.
- Accounts that need reconnecting or whose access ends soon.
- Failed and uncertain posts.
- Webhook errors.
- Queue size and failed jobs.
- Per-business usage.
- The audit log.

## 6. Switch on

1. Set `INSTAGRAM_ENABLED=true` and/or `THREADS_ENABLED=true`, then run `php artisan config:cache` and
   `php artisan queue:restart`.
2. With a test business, connect a tester's account and publish one post. Check it appears on Instagram or Threads
   and that Dhanode shows the link.
3. Switch on messaging, comments, insights, replies or mentions only after Meta approved them
   (`docs/meta-app-review.md`).

## 7. Roll back

- **To switch it off without deploying:**
  1. Set `INSTAGRAM_ENABLED=false` and `THREADS_ENABLED=false`.
  2. Run `php artisan config:cache` and `php artisan queue:restart`.
  3. The pages then show "Setup required", nothing is published, and saved data stays.
- **To remove the code,** deploy the previous release. The new tables can stay; old code does not use them.
- **To remove the tables too,** run `php artisan migrate:rollback --step=1` before deploying the previous release.
  - This deletes all Instagram and Threads posts, messages, comments and connections saved in Dhanode, so take a
    database backup first.
  - Leads made from Instagram or Threads stay in the CRM.

## 8. Privacy

- Tokens are stored encrypted and never leave the server.
- Disconnecting an account deletes its token straight away, cancels its scheduled posts and keeps the history.
- When a person removes the Dhanode app in Instagram or Threads, Meta calls the deauthorize URL and Dhanode marks
  the account disconnected.
- A data deletion request from Meta deletes that person's connection and returns a confirmation code with a status
  page.
- A business's data export includes its social posts, conversations and comments. Business erasure deletes them.
