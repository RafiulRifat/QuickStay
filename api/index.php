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
    'APP_DEBUG' => 'false',
    'MAIL_MAILER' => 'array',
] as $key => $value) {
    $_SERVER[$key] = $_ENV[$key] = $value;
}

require __DIR__.'/../public/index.php';
