<?php

use App\Http\Middleware\EnsureDemoRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'demo.role' => EnsureDemoRole::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// Vercel's serverless filesystem is read-only outside /tmp.
if (getenv('VERCEL') || isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL'])) {
    $vercelStorage = '/tmp/storage';
    foreach ([
        $vercelStorage.'/app/public',
        $vercelStorage.'/framework/cache/data',
        $vercelStorage.'/framework/sessions',
        $vercelStorage.'/framework/views',
        $vercelStorage.'/logs',
    ] as $directory) {
        if (! is_dir($directory)) {
            @mkdir($directory, 0777, true);
        }
    }
    $app->useStoragePath($vercelStorage);
}

return $app;
