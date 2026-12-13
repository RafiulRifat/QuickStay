<?php

// Only compiled views and service discovery use the ephemeral filesystem.
foreach ([
    'APP_PACKAGES_CACHE' => '/tmp/quickstay-packages.php',
    'APP_SERVICES_CACHE' => '/tmp/quickstay-services.php',
    'VIEW_COMPILED_PATH' => '/tmp',
    'LOG_CHANNEL' => 'stderr',
    'SESSION_DRIVER' => 'cookie',
    'SESSION_SECURE_COOKIE' => 'true',
    'CACHE_DRIVER' => 'database',
    'APP_ENV' => 'production',
    'DB_CONNECTION' => 'pgsql',
    'DB_SSLMODE' => 'require',
    'APP_DEBUG' => 'false',
    'MAIL_MAILER' => 'array',
] as $key => $value) {
    $_SERVER[$key] = $_ENV[$key] = $value;
}

// Direct TLS keeps PDO prepared statements bound to a single backend.
if ($direct = getenv('DATABASE_URL_UNPOOLED')) {
    $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = $direct;
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$request = \Illuminate\Http\Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
