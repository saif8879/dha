# YouTube upload worker

Every YouTube upload runs on the Laravel queue named `youtube`. Until this queue existed, uploads waited on
`default`. A server with no worker for `default` showed them as **Queued** for ever.

## Option 1: the scheduler, with no extra setup

The Laravel scheduler (`php artisan schedule:run` every minute) starts a short `youtube` worker whenever
that queue has work. This needs the database or Redis queue driver and permission to start background
processes. Uploads start within about a minute.

Every five minutes the scheduler also runs `php artisan youtube:recover-uploads`. It sends uploads that still
wait back to the `youtube` queue. That includes uploads that were queued on `default` before this change.
Sending an upload again is safe:

- a copy that finds another copy uploading stops;
- an upload YouTube already started is resumed, never created twice;
- a failed, cancelled or finished upload is left alone.

## Option 2: a dedicated worker (recommended)

A dedicated worker starts uploads within a second. Before you start, check the app directory, PHP path and
service user in the unit file against the server.

```sh
sudo install -m 0644 deployment/youtube/dhanode-youtube.service /etc/systemd/system/dhanode-youtube.service
sudo systemctl daemon-reload
sudo systemctl enable --now dhanode-youtube.service
sudo systemctl status dhanode-youtube.service --no-pager
```

On other hosts, run this command under a process supervisor that restarts it automatically:

```sh
php artisan queue:work --queue=youtube --sleep=1 --timeout=900 --memory=512 --max-time=3600
```

The queue's retry interval must stay above the 900-second upload timeout. The database and Redis defaults
are 1200 seconds. After every deployment, run `php artisan queue:restart` so that workers load the new code.

## Check it

- `sudo -u www-data php artisan youtube:check` reports the YouTube settings, the queue driver, the scheduler,
  waiting uploads and failed upload jobs. When the scheduler does not run, it prints the exact cron line.
- `php artisan youtube:recover-uploads` sends waiting uploads again at once.
- On the YouTube page, a failed upload has a **Retry upload** button. An upload still waiting after
  10 minutes says so.
