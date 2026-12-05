<?php

/**
 * Vercel serverless entry point.
 *
 * Vercel executes PHP files inside api/ as serverless functions.
 * Ensure writable /tmp directories exist on cold starts before forwarding
 * to Laravel's standard front controller.
 */
if (getenv('VERCEL') === false) {
    putenv('VERCEL=1');
    $_ENV['VERCEL'] = '1';
    $_SERVER['VERCEL'] = '1';
}

$compiledViewsPath = $_ENV['VIEW_COMPILED_PATH']
    ?? $_SERVER['VIEW_COMPILED_PATH']
    ?? (getenv('VIEW_COMPILED_PATH') ?: '/tmp/views');

if (getenv('VIEW_COMPILED_PATH') === false) {
    putenv("VIEW_COMPILED_PATH={$compiledViewsPath}");
    $_ENV['VIEW_COMPILED_PATH'] = $compiledViewsPath;
    $_SERVER['VIEW_COMPILED_PATH'] = $compiledViewsPath;
}

$storageBase = '/tmp/storage';

foreach ([
    $compiledViewsPath,
    $storageBase.'/app/public',
    $storageBase.'/app/private',
    $storageBase.'/framework/cache/data',
    $storageBase.'/framework/sessions',
    $storageBase.'/framework/views',
    $storageBase.'/logs',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

require __DIR__.'/../public/index.php';
