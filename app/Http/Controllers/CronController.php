<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class CronController extends Controller
{
    /**
     * Trigger daily expiration of stale pending transactions via Vercel Schedules.
     */
    public function expireTransactions(Request $request): JsonResponse
    {
        $secret = (string) config('gpn.cron_secret', '');
        $auth = (string) $request->header('Authorization', '');

        if ($secret === '' || ! str_starts_with($auth, 'Bearer ') || ! hash_equals($secret, substr($auth, 7))) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $exitCode = Artisan::call('transactions:expire');

        return response()->json([
            'status' => $exitCode === 0 ? 'ok' : 'error',
            'output' => trim(Artisan::output()),
        ], $exitCode === 0 ? 200 : 500);
    }
}
