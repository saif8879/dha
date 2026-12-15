# LinkedIn publishing worker

**Publish now** sends text, link, photo and document posts to LinkedIn during the click itself, as long as their files
add up to 25 MB or less. The person sees LinkedIn's real answer straight away. Everything else runs on the
Laravel queue named `linkedin`:

- video uploads, and posts whose files are larger than 25 MB;
- waiting while LinkedIn processes a video or document;
- scheduled posts and recurring queue slots, which `linkedin:dispatch` queues every minute;
- retries after a rate limit or a LinkedIn outage;
- analytics synchronisation, when LinkedIn has approved it.

A worker that listens only to `default` leaves these jobs waiting.

## Option 1: the scheduler, with no extra setup

The Laravel scheduler (`php artisan schedule:run` every minute) starts a short `linkedin` worker whenever
that queue has work. This needs the database or Redis queue driver and permission to start background
processes. Jobs start within about a minute.

## Option 2: a dedicated worker (recommended)

A dedicated worker picks up jobs within a second. Before you start, check the app directory, PHP path and
service user in the unit file against the server.

```sh
sudo install -m 0644 deployment/linkedin/dhanode-linkedin.service /etc/systemd/system/dhanode-linkedin.service
sudo systemctl daemon-reload
sudo systemctl enable --now dhanode-linkedin.service
sudo systemctl status dhanode-linkedin.service --no-pager
```

On other hosts, run this command under a process supervisor that restarts it automatically:

```sh
php artisan queue:work --queue=linkedin --sleep=1 --timeout=900 --memory=512 --max-time=3600
```

After every deployment, run `php artisan queue:restart` so that workers load the new code and settings.
A worker started before a deployment keeps running the old code.

## Check it

- `php artisan linkedin:check` reports the settings, the scheduler and the queue. When the scheduler does not run,
  it prints the exact cron line for this server.
- **Scheduler: not running** on the LinkedIn page means no cron runs `php artisan schedule:run`. Add, as the user
  that runs the website (for example `crontab -u www-data -e`):

  ```
  * * * * * cd /path/to/live/release && php artisan schedule:run >> /dev/null 2>&1
  ```

  Check it with `php artisan schedule:list`, then wait one minute and run `php artisan linkedin:check`.
  "LinkedIn step not running" means the cron runs another copy of Dhanode; "LinkedIn step failing" means
  `linkedin:dispatch` stops with an error that `linkedin:check` prints.
- In LinkedIn Automation, open **Overview**. A warning appears when posts have been waiting in the queue for
  more than a few minutes.
- If a post stays in **Publishing soon**, compare the queue connection of the web app and the worker, and
  check `php artisan queue:failed`. Do not publish the same post again by hand: a post marked
  **Check on LinkedIn** may already be live.
