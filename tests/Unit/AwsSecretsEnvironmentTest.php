<?php

namespace Tests\Unit;

use App\Support\AwsSecretsEnvironment;
use Aws\Command;
use Aws\Exception\AwsException;
use Aws\MockHandler;
use Aws\Result;
use Aws\SecretsManager\SecretsManagerClient;
use Dotenv\Repository\Adapter\ArrayAdapter;
use Dotenv\Repository\RepositoryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class AwsSecretsEnvironmentTest extends TestCase
{
    public function test_new_and_rotated_keys_load_from_the_current_version_without_a_mapping(): void
    {
        $handler = new MockHandler([
            new Result(['SecretString' => '{"RAZORPAY_KEY_ID":"first"}']),
            new Result(['SecretString' => '{"RAZORPAY_KEY_ID":"second","NEW_TOKEN":"abc$#=","ENABLED":false,"COUNT":0}']),
        ]);
        $client = $this->client($handler);
        $environment = RepositoryBuilder::createWithNoAdapters()->addAdapter(ArrayAdapter::class)->immutable()->make();
        $environment->set('RAZORPAY_KEY_ID', 'local');
        $environment->set('LOCAL_ONLY', 'unchanged');

        AwsSecretsEnvironment::apply($environment, AwsSecretsEnvironment::fetch($client, 'production/dhanode'));
        $this->assertSame('first', $environment->get('RAZORPAY_KEY_ID'));
        $this->assertNull($environment->get('NEW_TOKEN'));

        AwsSecretsEnvironment::apply($environment, AwsSecretsEnvironment::fetch($client, 'production/dhanode'));
        $this->assertSame('GetSecretValue', $handler->getLastCommand()->getName());
        $this->assertSame('production/dhanode', $handler->getLastCommand()['SecretId']);
        $this->assertSame('second', $environment->get('RAZORPAY_KEY_ID'));
        $this->assertSame('abc$#=', $environment->get('NEW_TOKEN'));
        $this->assertSame('false', $environment->get('ENABLED'));
        $this->assertSame('0', $environment->get('COUNT'));
        $this->assertSame('unchanged', $environment->get('LOCAL_ONLY'));
    }

    public function test_host_variables_and_bootstrap_settings_are_preserved(): void
    {
        $adapter = ArrayAdapter::create()->get();
        $adapter->write('HOST_SETTING', 'server');
        $environment = RepositoryBuilder::createWithNoAdapters()->addAdapter($adapter)->immutable()->make();
        $environment->set('AWS_DEFAULT_REGION', 'eu-north-1');
        $environment->set('AWS_SECRETS_ID', 'production/dhanode');

        AwsSecretsEnvironment::apply($environment, [
            'HOST_SETTING' => 'remote',
            'AWS_DEFAULT_REGION' => 'remote',
            'AWS_SECRETS_ID' => 'remote',
            'AWS_SECRET_ACCESS_KEY' => 'remote',
        ]);

        $this->assertSame('server', $environment->get('HOST_SETTING'));
        $this->assertSame('eu-north-1', $environment->get('AWS_DEFAULT_REGION'));
        $this->assertSame('production/dhanode', $environment->get('AWS_SECRETS_ID'));
        $this->assertNull($environment->get('AWS_SECRET_ACCESS_KEY'));
    }

    #[DataProvider('invalidSecrets')]
    public function test_invalid_payloads_fail_before_applying_any_values(array $payload): void
    {
        $client = $this->client(new MockHandler([new Result($payload)]));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('AWS Secrets Manager');
        AwsSecretsEnvironment::fetch($client, 'production/dhanode');
    }

    public static function invalidSecrets(): array
    {
        return [
            [['SecretBinary' => 'binary']],
            [['SecretString' => '{invalid']],
            [['SecretString' => '["invalid"]']],
            [['SecretString' => '{"VALID":"one","INVALID-KEY":"two"}']],
            [['SecretString' => '{"NESTED":{"a":1}}']],
            [['SecretString' => '{"NUL":"\u0000"}']],
        ];
    }

    public function test_read_failure_does_not_expose_the_aws_response(): void
    {
        $error = new AwsException('sensitive data', new Command('GetSecretValue'), ['code' => 'AccessDeniedException']);
        $client = $this->client(new MockHandler([$error]));

        try {
            AwsSecretsEnvironment::fetch($client, 'production/dhanode');
            $this->fail('Expected AWS read failure.');
        } catch (RuntimeException $e) {
            $this->assertSame('AWS Secrets Manager read failed (AccessDeniedException).', $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
    }

    private function client(MockHandler $handler): SecretsManagerClient
    {
        return new SecretsManagerClient([
            'region' => 'ap-south-1',
            'version' => 'latest',
            'credentials' => false,
            'handler' => $handler,
            'retries' => 0,
        ]);
    }
}
