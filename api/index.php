<?php

/**
 * Vercel Serverless entry point for Laravel 11.
 * Ensures writable /tmp cache paths and decodes optional MYSQL_ATTR_SSL_CA_PEM
 * into /tmp/tera-mysql-ca.pem before Laravel loads config/database.php.
 */
$tmpStorage = '/tmp/tera-storage';
foreach ([
    $tmpStorage . '/framework/views',
    $tmpStorage . '/framework/cache/data',
    $tmpStorage . '/framework/sessions',
    $tmpStorage . '/logs',
    $tmpStorage . '/app/public',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

$caPem = getenv('MYSQL_ATTR_SSL_CA_PEM') ?: ($_ENV['MYSQL_ATTR_SSL_CA_PEM'] ?? ($_SERVER['MYSQL_ATTR_SSL_CA_PEM'] ?? ''));
if ($caPem !== '' && (getenv('MYSQL_ATTR_SSL_CA') === false || getenv('MYSQL_ATTR_SSL_CA') === '')) {
    $pemContent = trim((string) $caPem);
    if (! str_contains($pemContent, 'BEGIN CERTIFICATE')) {
        $decoded = base64_decode($pemContent, true);
        if ($decoded !== false && str_contains($decoded, 'BEGIN CERTIFICATE')) {
            $pemContent = $decoded;
        }
    } else {
        $pemContent = str_replace('\n', "\n", $pemContent);
    }

    $tmpCa = '/tmp/tera-mysql-ca.pem';
    if (! file_exists($tmpCa) || @file_get_contents($tmpCa) !== $pemContent) {
        @file_put_contents($tmpCa, $pemContent);
    }
    if (file_exists($tmpCa)) {
        putenv("MYSQL_ATTR_SSL_CA={$tmpCa}");
        $_ENV['MYSQL_ATTR_SSL_CA'] = $tmpCa;
        $_SERVER['MYSQL_ATTR_SSL_CA'] = $tmpCa;
    }
}

$vercelDefaults = [
    'APP_CONFIG_CACHE'   => '/tmp/config.php',
    'APP_EVENTS_CACHE'   => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE'   => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'VIEW_COMPILED_PATH' => $tmpStorage . '/framework/views',
    'LOG_CHANNEL'        => 'stderr',
    'CACHE_STORE'        => 'array',
    'SESSION_DRIVER'     => 'cookie',
];

foreach ($vercelDefaults as $key => $value) {
    if (getenv($key) === false || getenv($key) === '') {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

require __DIR__ . '/../public/index.php';

