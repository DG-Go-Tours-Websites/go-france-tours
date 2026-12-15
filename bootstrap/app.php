<?php

use App\Http\Middleware\CaptureTracking;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\MaintenanceMode;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [SecurityHeaders::class, MaintenanceMode::class, CaptureTracking::class]);
        // With a custom sign-in address the admin must look like it does not exist to visitors who are not signed in.
        $middleware->redirectGuestsTo(fn () => \App\Support\Security\Sec::loginPath() !== '' ? abort(404) : route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        $middleware->alias(['admin.role' => EnsureAdminRole::class, 'admin.ip' => \App\Http\Middleware\AdminIpGuard::class, 'admin.setup' => \App\Http\Middleware\RequireSecuritySetup::class]);
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
