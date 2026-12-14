<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Services\CommissionService;
use App\Services\PayoutService;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function index(PayoutService $payouts, CommissionService $commissions): View
    {
        $developer = auth()->user()->developer;
        $currentRate = $commissions->percentageFor(now());

        return view('developer.payouts', [
            'developer' => $developer,
            'balance' => $payouts->unpaidBalance($developer),
            'summary' => $payouts->unpaidSummary($developer),
            'rows' => $payouts->unpaidRows($developer),
            'payouts' => $developer->payouts()->latest()->get(),
            'currentRate' => $currentRate,
            'developerShare' => $commissions->developerShareFor($currentRate),
        ]);
    }
}
