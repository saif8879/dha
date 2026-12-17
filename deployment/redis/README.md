# Dhanode Redis

Laravel uses the Composer package `predis/predis`. The local Docker service listens on
`127.0.0.1:6379` and is reachable as `dhanode-redis` on `dhanode-preview-network`.
It persists writes in a Docker volume. Use a different Redis instance and password on a live server.

## Local preview

From the repository root, run `composer install`. This Compose file uses the existing
Dhanode preview network, PHP image, local environment file and PostgreSQL container.
On first setup only, create the ignored password file with this command.

```sh
php -r "fwrite(fopen('storage/app/private/dhanode-redis.conf', 'xb'), 'requirepass '.bin2hex(random_bytes(32)).chr(10));"
```

Copy only the generated password into `REDIS_PASSWORD` in the local environment files.
Keep both the configuration file and the passwords private. Set these values in
`storage/app/private/dhanode-local.env`.

```dotenv
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_CONNECTION=session
REDIS_CLIENT=predis
REDIS_HOST=dhanode-redis
REDIS_PORT=6379
REDIS_DB=3
REDIS_CACHE_DB=4
REDIS_SESSION_DB=5
REDIS_CACHE_LOCK_CONNECTION=cache
```

For host PHP using the root `.env`, use `REDIS_HOST=127.0.0.1` and databases
`0`, `1`, and `2` respectively. The `artisan-local.cmd` wrapper connects to the preview
databases via localhost. Keep the database numbers distinct because clearing the
Redis cache flushes its entire logical database.

```sh
docker start dhanode-preview-postgres
docker compose -f deployment/redis/compose.yaml --profile preview up -d --wait
docker start dhanode-local-web
docker exec dhanode-local-web php artisan about --only=drivers
```

The preview worker handles `default`, `ai-generation`, `linkedin`, `youtube` and `social`.
Restart it after changing code or settings. The root environment needs its own
worker if you run the app separately.

## Switching an existing server

Before changing drivers, confirm Redis connectivity from the web and worker hosts.
Check AWS Secrets Manager for overrides. Pause new work and account for queued,
reserved and delayed rows in the existing `jobs` table. Changing the driver does
not migrate them. Drain them with the original database workers, keeping those workers
available for delayed jobs. File sessions do not transfer and users may need to sign in again.

Apply the settings with the server's own credentials, rebuild any cached Laravel
configuration and restart long-running workers through the process manager. Replace
explicit `queue:work database` commands for new jobs. A worker covering all five queues
can run with the following command.

```sh
php artisan queue:work redis --queue=default,ai-generation,linkedin,youtube,social --sleep=2 --timeout=900 --memory=512
```
