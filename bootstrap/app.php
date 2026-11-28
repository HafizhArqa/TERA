<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeadersMiddleware::class);
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL'])) {
    $vercelStorage = '/tmp/tera-storage';
    foreach (['framework/views', 'framework/cache/data', 'framework/sessions', 'logs', 'app/public'] as $subDir) {
        if (! is_dir($vercelStorage.'/'.$subDir)) {
            @mkdir($vercelStorage.'/'.$subDir, 0755, true);
        }
    }
    $app->useStoragePath($vercelStorage);
}

return $app;
