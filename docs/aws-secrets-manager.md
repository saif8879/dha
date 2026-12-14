# Laravel and AWS Secrets Manager

The production backend reads the current JSON object from `production/dhanode` in Mumbai. It does not list other secrets or write values back to disk. Keep these bootstrap settings in the deployment environment or the server's private `.env` file.

```dotenv
AWS_SECRETS_ID=production/dhanode
AWS_SECRETS_REGION=ap-south-1
AWS_SECRETS_CACHE_SECONDS=60
```

1. Give the server's AWS identity [GetSecretValue access](https://docs.aws.amazon.com/secretsmanager/latest/apireference/API_GetSecretValue.html) for this secret. If it uses a customer-managed KMS key, also grant `kms:Decrypt` on that key. The SDK uses its normal credential chain. Prefer a workload role. Keep credentials needed for the initial read outside the secret.
2. Keep `AWS_DEFAULT_REGION` unchanged for S3. If you omit `AWS_SECRETS_REGION`, the loader uses `AWS_DEFAULT_REGION`. Leave `AWS_SECRETS_ID` blank to disable loading. Tests running with `APP_ENV=testing` skip AWS.
3. Run `php artisan config:clear` once on rollout to remove any old cached configuration. While enabled, the loader skips `config:cache` to prevent saving the resolved values and freezing updates. Use `php artisan optimize --except=config` for other caches.
4. Restart queue workers, Reverb and other persistent processes on rollout and after secret changes. For ordinary web requests APCu caches values in memory for 60 seconds by default. Use a dedicated PHP pool with APCu enabled to avoid a remote read per request. Without APCu or with a zero TTL, each application boot reads AWS.

## Adding a key

Edit the existing secret and add a top-level field such as `NEW_PROVIDER_TOKEN`. Use environment names containing letters, digits and underscores, starting with a letter or underscore. Use strings for credentials. Numbers and booleans are also supported. Keep the object flat. An unreadable secret or invalid payload stops startup.

Laravel loads the fields before evaluating `config/*.php`. Existing config entries using `env('NEW_PROVIDER_TOKEN')` pick up the value automatically. A new integration still needs code that uses the value. Never put private keys in `VITE_*` settings or mobile builds.

Host environment variables take precedence over AWS, then local `.env` entries. AWS bootstrap credentials, `AWS_DEFAULT_REGION` and `AWS_SECRETS_*` settings stay local. Removing a field restores any local fallback at the next refresh. Remove obsolete local credentials after verifying a migration.
