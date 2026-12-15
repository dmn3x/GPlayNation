<?php

use App\Http\Middleware\EnsureRole;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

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
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Uploaded payload is too large.'], 413);
            }

            $field = match (true) {
                str_starts_with($request->path(), 'profile') => 'avatar',
                str_starts_with($request->path(), 'community') => 'image',
                default => 'file',
            };

            return back()
                ->withErrors([$field => 'Ukuran berkas melebihi batas maksimum unggahan server.'])
                ->with('error', 'Ukuran berkas terlalu besar. Silakan pilih berkas yang lebih kecil.');
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            $retryAfter = max(1, (int) ($e->getHeaders()['Retry-After'] ?? 60));

            return back()
                ->withInput($request->except('password', 'password_confirmation', 'current_password'))
                ->withErrors(['email' => "Too many attempts. Please try again in {$retryAfter} seconds."])
                ->with('error', "Terlalu banyak percobaan. Coba lagi dalam {$retryAfter} detik.");
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->expectsJson() || $request->is('webhooks/*', 'cron/*')) {
                return response()->json(['message' => 'Method not allowed.'], 405);
            }

            $referer = $request->headers->get('referer');
            $target = route('home');
            if (is_string($referer) && $referer !== '') {
                $host = parse_url($referer, PHP_URL_HOST);
                $sameHost = $host === null || $host === $request->getHost();
                $sameUrl = strtok($referer, '?') === $request->url();
                if ($sameHost && ! $sameUrl) {
                    $target = $referer;
                }
            }

            return redirect($target)->with('error', 'Halaman atau aksi tersebut tidak dapat diakses langsung.');
        });

        $exceptions->render(function (QueryException $e, Request $request) {
            if (! in_array((string) $e->getCode(), ['22P02', '22003', '22007', '22008'], true)) {
                return null;
            }

            Log::warning('Database rejected invalid input syntax/range', [
                'sqlstate' => $e->getCode(),
                'path' => $request->path(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Invalid input format.'], 422);
            }

            return back()->with('error', 'Input tidak valid. Mohon periksa kembali data yang dimasukkan.');
        });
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
