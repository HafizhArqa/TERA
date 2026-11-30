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
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() === 419 && ! $request->expectsJson()) {
                if ($request->hasSession()) {
                    $request->session()->regenerateToken();
                }

                $target = $request->is('login', 'register', 'forgot-password', 'reset-password')
                    ? url()->current()
                    : ($request->headers->get('referer') ?: route('login'));

                return redirect($target)
                    ->withInput($request->except(['password', 'password_confirmation', '_token']))
                    ->with('error', 'Your session expired due to inactivity. Please try again.');
            }

            return null;
        });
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
