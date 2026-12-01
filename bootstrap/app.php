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

                // Jika double-submit pada /login dan request pertama sudah berhasil login, langsung arahkan ke dashboard
                if ($request->is('login') && auth()->check()) {
                    $user = auth()->user();
                    return redirect()->route(strtolower((string) $user->role) === 'admin' ? 'admin.dashboard' : 'pelanggan.dashboard');
                }

                // Jika sesi sudah habis lalu klik Logout, arahkan bersih ke halaman login tanpa alert error merah
                if ($request->is('logout')) {
                    return redirect()->route('login')
                        ->with('status_title', 'Session Ended')
                        ->with('status_icon', 'bi-clock-history')
                        ->with('status', 'Your previous session has ended. Please log in again.');
                }

                if ($request->is('login', 'register', 'forgot-password')) {
                    return redirect(url()->current())
                        ->withInput($request->except(['password', 'password_confirmation', '_token']))
                        ->with('status_title', 'Session Refreshed')
                        ->with('status_icon', 'bi-arrow-clockwise')
                        ->with('status', 'The page was idle and has been refreshed automatically. Please submit again.');
                }

                if ($request->is('reset-password', 'verify-otp', 'verify-otp/*', 'register/verify-otp', 'register/resend-otp')) {
                    $authTarget = $request->headers->get('referer') ?: route('login');
                    return redirect($authTarget)
                        ->withInput($request->except(['password', 'password_confirmation', '_token']))
                        ->with('status_title', 'Session Refreshed')
                        ->with('status_icon', 'bi-arrow-clockwise')
                        ->with('status', 'The page was idle and has been refreshed automatically. Please submit again.');
                }

                if (! auth()->check()) {
                    return redirect()->route('login')
                        ->with('status_title', 'Session Expired')
                        ->with('status_icon', 'bi-clock-history')
                        ->with('status', 'Your session expired due to inactivity. Please log in again.');
                }

                $target = $request->headers->get('referer') ?: route('login');

                return redirect($target)
                    ->withInput($request->except(['password', 'password_confirmation', '_token']))
                    ->with('error', 'Sesi formulir sempat kedaluwarsa. Silakan ulangi pengiriman sekali lagi.');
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
