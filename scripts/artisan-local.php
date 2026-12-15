<?php

use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Symfony\Component\Console\Input\ArgvInput;

define('LARAVEL_START', microtime(true));
require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->useEnvironmentPath($app->storagePath('app/private'))->loadEnvironmentFrom('dhanode-local.env');

if (! is_file($app->environmentFilePath()) || $app->configurationIsCached()) {
    fwrite(STDERR, "Local preview settings are missing or a cached Laravel configuration is active.\n");
    exit(1);
}

// Reject inherited database overrides before Artisan can execute a command.
$app->afterBootstrapping(LoadConfiguration::class, static function ($app): void {
    $db = $app['config']->get('database.connections.pgsql');
    if (! $app->environment('local') || $app['config']->get('database.default') !== 'pgsql'
        || ! empty($db['url']) || $db['host'] !== '127.0.0.1' || (string) $db['port'] !== '5433'
        || $db['database'] !== 'dhanode_preview') {
        fwrite(STDERR, "Expected the Dhanode local preview database on 127.0.0.1:5433.\n");
        exit(1);
    }
});

exit($app->handleCommand(new ArgvInput));
