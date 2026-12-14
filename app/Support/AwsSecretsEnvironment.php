<?php

namespace App\Support;

use Aws\Exception\AwsException;
use Aws\SecretsManager\SecretsManagerClient;
use Dotenv\Repository\RepositoryInterface;
use Illuminate\Support\Env;
use JsonException;
use RuntimeException;

final class AwsSecretsEnvironment
{
    public static function bootstrap(): void
    {
        $id = (string) env('AWS_SECRETS_ID');
        $region = env('AWS_SECRETS_REGION') ?: env('AWS_DEFAULT_REGION');
        if (! $region) {
            throw new RuntimeException('AWS Secrets Manager requires a region.');
        }

        // Laravel's own cache and encryption settings may themselves come from AWS.
        $ttl = (int) env('AWS_SECRETS_CACHE_SECONDS', 60);
        $cache = $ttl > 0 && function_exists('apcu_enabled') && apcu_enabled();
        $key = 'dhanode.secrets.'.hash('sha256', json_encode([base_path(), $region, $id, env('AWS_ACCESS_KEY_ID')]));
        $values = $cache ? apcu_fetch($key) : false;
        if ($values === false) {
            $http = ['connect_timeout' => 3, 'timeout' => 6];
            if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
                $http['curl'][CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
            }

            $client = new SecretsManagerClient([
                'version' => 'latest',
                'region' => $region,
                'http' => $http,
                'retries' => 1,
            ]);
            $values = self::fetch($client, $id);
            if ($cache) {
                apcu_store($key, $values, $ttl);
            }
        }

        self::apply(Env::getRepository(), $values);
    }

    /** @return array<string, string> */
    public static function fetch(SecretsManagerClient $client, string $id): array
    {
        try {
            $result = $client->getSecretValue(['SecretId' => $id]);
            $data = json_decode($result['SecretString'] ?? '', false, 512, JSON_THROW_ON_ERROR);
        } catch (AwsException $e) {
            throw new RuntimeException('AWS Secrets Manager read failed ('.($e->getAwsErrorCode() ?: 'connection error').').');
        } catch (JsonException) {
            throw new RuntimeException('Expected JSON text in AWS Secrets Manager.');
        }

        if (! is_object($data)) {
            throw new RuntimeException('Expected a JSON object in AWS Secrets Manager.');
        }

        $values = [];
        foreach ($data as $key => $value) {
            if (! preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $key)
                || ! is_scalar($value) || str_contains((string) $value, "\0")) {
                throw new RuntimeException('Expected environment keys and scalar values in AWS Secrets Manager.');
            }
            $values[$key] = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }

        return $values;
    }

    public static function apply(RepositoryInterface $environment, #[\SensitiveParameter] array $values): void
    {
        foreach ($values as $key => $value) {
            // Preserve the credentials and settings used to fetch this configuration.
            if (str_starts_with($key, 'AWS_SECRETS_') || in_array($key, [
                'AWS_ACCESS_KEY_ID', 'AWS_SECRET_ACCESS_KEY', 'AWS_SESSION_TOKEN', 'AWS_DEFAULT_REGION',
            ], true)) {
                continue;
            }

            // Laravel's immutable repository protects server variables but allows replacing .env entries.
            $environment->set($key, $value);
        }
    }
}
