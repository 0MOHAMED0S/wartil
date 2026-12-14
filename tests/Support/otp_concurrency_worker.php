<?php

/**
 * Child OS worker used by StudentOtpRealConcurrencyTest to fire synchronized
 * parallel HTTP requests against a real MariaDB database & database Cache::lock.
 */
$dbName = $argv[1];
$targetTimestamp = (float) $argv[2];
$method = $argv[3];
$uri = $argv[4];
$payloadJson = base64_decode($argv[5], true);

foreach ([
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_DATABASE' => $dbName,
    'DB_USERNAME' => 'root',
    'DB_PASSWORD' => '',
    'CACHE_STORE' => 'database',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array',
    'BROADCAST_CONNECTION' => 'null',
    'SESSION_DRIVER' => 'array',
    'OTP_QUEUE_MAIL' => 'false',
] as $key => $val) {
    putenv("$key=$val");
    $_ENV[$key] = $val;
    $_SERVER[$key] = $val;
}

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$mailsSent = 0;
\Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSent::class, function () use (&$mailsSent) {
    $mailsSent++;
});

$payload = json_decode($payloadJson ?: '{}', true) ?: [];
$request = \Illuminate\Http\Request::create(
    $uri,
    $method,
    [],
    [],
    [],
    [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'REMOTE_ADDR' => '127.0.0.1',
    ],
    json_encode($payload)
);

// Synchronize all worker processes so requests hit DB/cache lock simultaneously
$waitMicros = (int) (($targetTimestamp - microtime(true)) * 1_000_000);
if ($waitMicros > 0) {
    usleep($waitMicros);
}

$response = $kernel->handle($request);
$kernel->terminate($request, $response);

echo json_encode([
    'status' => $response->getStatusCode(),
    'mailsSent' => $mailsSent,
    'body' => json_decode($response->getContent(), true),
]).PHP_EOL;
