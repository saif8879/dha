# AI video and image worker

Both submission and video status checks use the Laravel queue named `ai-generation`.
A worker listening to `default` alone leaves these jobs waiting. Keep the existing
workers for other queues running.

## Linux deployment

If a process manager already runs a worker for `ai-generation`, restart that worker
after deploying the code. Otherwise use the systemd unit below. Check its app
directory, PHP path and service user against the server first. Use the same
configuration, storage permissions and provider credentials as the web app.
The queue retry interval must exceed the 900 second job timeout. The project's
database and Redis defaults are 1200 seconds.

Run these commands from the deployed Laravel directory on a systemd host.

```sh
sudo install -m 0644 deployment/ai-generation/dhanode-ai-generation.service /etc/systemd/system/dhanode-ai-generation.service
sudo systemctl daemon-reload
sudo systemctl enable --now dhanode-ai-generation.service
sudo systemctl status dhanode-ai-generation.service --no-pager
```

On other hosts, supervise the following command with automatic restart.

```sh
php artisan queue:work --queue=ai-generation --sleep=1 --timeout=900 --memory=512 --max-time=3600
```

## Verification

Check that the existing entries in **Scheduled Work** move from **Queued** to
**Processing**, then check the Video Library. Each queued request is separate
and can consume its reserved credits. Do not submit replacements to test the worker.
If jobs stay queued, compare the web app and worker queue connections and check
`php artisan queue:failed` and the worker logs. Do not blindly retry failed paid jobs.

With the database or Redis driver, an existing Laravel scheduler running
`php artisan schedule:run` every minute can also start a short background worker
while the queue has work. It consumes the same messages, including delayed status
checks. This fallback requires a running scheduler and permission to start background
processes. The systemd worker handles new jobs between scheduler runs.
