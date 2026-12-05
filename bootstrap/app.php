<?php

use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->validateCsrfTokens(except: ['webhooks/payment', 'cron/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

$vercelFlag = ($_SERVER['VERCEL'] ?? '') !== ''
    ? $_SERVER['VERCEL']
    : (($_ENV['VERCEL'] ?? '') !== '' ? $_ENV['VERCEL'] : getenv('VERCEL'));

if (filter_var($vercelFlag, FILTER_VALIDATE_BOOL)) {
    $storagePath = '/tmp/storage';
    $compiledViewsPath = ($_SERVER['VIEW_COMPILED_PATH'] ?? '') !== ''
        ? $_SERVER['VIEW_COMPILED_PATH']
        : (($_ENV['VIEW_COMPILED_PATH'] ?? '') !== '' ? $_ENV['VIEW_COMPILED_PATH'] : (getenv('VIEW_COMPILED_PATH') ?: '/tmp/views'));

    foreach ([
        $compiledViewsPath,
        $storagePath.'/app/public',
        $storagePath.'/app/private',
        $storagePath.'/framework/cache/data',
        $storagePath.'/framework/sessions',
        $storagePath.'/framework/views',
        $storagePath.'/logs',
    ] as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
    }

    $app->useStoragePath($storagePath);
}

return $app;
