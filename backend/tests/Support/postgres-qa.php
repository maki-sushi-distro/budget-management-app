<?php

use Illuminate\Contracts\Console\Kernel;

// Start an isolated QA database on the configured PostgreSQL server; never wipe its existing database.
require __DIR__.'/../../vendor/autoload.php';
$backend = realpath(__DIR__.'/../..');
$app = require $backend.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    if (config('database.default') !== 'pgsql') {
        throw new RuntimeException('PostgreSQL must be the configured default connection.');
    }

    $connection = $app['db']->connection();
    $config = $connection->getConfig();
    $database = 'budget_planner_qa_'.bin2hex(random_bytes(6));
    $connection->getPdo()->exec('CREATE DATABASE "'.$database.'"');
    $testing = in_array('--test', $argv, true);
    $key = fn () => 'base64:'.base64_encode(random_bytes(32));
    $env = array_merge(getenv(), [
        'APP_ENV' => $testing ? 'testing' : 'local', 'APP_DEBUG' => 'false', 'APP_KEY' => $key(),
        'APP_URL' => 'http://localhost:8000', 'FRONTEND_URL' => 'http://localhost:5173',
        'SANCTUM_STATEFUL_DOMAINS' => $testing ? 'localhost' : 'localhost:5173,127.0.0.1:5173',
        'DB_CONNECTION' => 'pgsql', 'DB_URL' => '', 'DB_DATABASE' => $database,
        'DB_HOST' => (string) $config['host'], 'DB_PORT' => (string) $config['port'],
        'DB_USERNAME' => (string) $config['username'], 'DB_PASSWORD' => (string) $config['password'],
        'DB_SSLMODE' => (string) ($config['sslmode'] ?? 'require'),
        'DATA_SECURITY_CURRENT_KEK_VERSION' => 'v1', 'DATA_SECURITY_KEK_V1' => $key(),
        'DATA_SECURITY_IDENTITY_INDEX_KEY' => $key(),
        'SESSION_DRIVER' => $testing ? 'array' : 'file', 'SESSION_COOKIE' => 'budget_planner_qa_session',
        'SESSION_DOMAIN' => '', 'SESSION_SECURE_COOKIE' => 'false',
        'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'BCRYPT_ROUNDS' => '4',
        'MAIL_MAILER' => $testing ? 'array' : 'smtp', 'MAIL_SCHEME' => 'smtp', 'MAIL_URL' => '',
        'MAIL_HOST' => '127.0.0.1', 'MAIL_PORT' => '2526', 'MAIL_USERNAME' => '', 'MAIL_PASSWORD' => '',
        'MAIL_FROM_ADDRESS' => 'qa@budget-planner.test', 'LOG_CHANNEL' => 'single', 'LOG_LEVEL' => 'error',
        'GOOGLE_CLIENT_ID' => '', 'GOOGLE_CLIENT_SECRET' => '',
        'GOOGLE_REDIRECT_URI' => 'http://localhost:8000/auth/google/callback',
    ]);
    fwrite(STDOUT, "Dedicated PostgreSQL QA database: {$database}\nExisting database preserved. QA mail stays on loopback; Google credentials are disabled.\n");

    $run = function (array $command, string $cwd) use ($env): int {
        $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $cwd, $env);
        if (! is_resource($process)) {
            throw new RuntimeException('Could not start QA child process.');
        }
        $status = proc_get_status($process);
        fwrite(STDOUT, 'QA_CHILD_PID='.$status['pid']."\n");

        return proc_close($process);
    };

    if ($testing) {
        $arguments = array_values(array_filter(array_slice($argv, 1), fn ($a) => $a !== '--test'));
        exit($run([PHP_BINARY, $backend.'/vendor/phpunit/phpunit/phpunit', '--configuration', 'phpunit.pgsql.xml', ...$arguments], $backend));
    }

    if ($run([PHP_BINARY, 'artisan', 'migrate', '--force'], $backend) !== 0) {
        exit(1);
    }

    exit($run([PHP_BINARY, '-S', '127.0.0.1:8000', $backend.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'], $backend.'/public'));
} catch (Throwable $exception) {
    // Connection exceptions can contain credentials. Print a safe class/code only.
    fwrite(STDERR, 'PostgreSQL QA startup failed: '.$exception::class.' (code '.$exception->getCode()."). No existing database was reset.\n");
    exit(1);
}
