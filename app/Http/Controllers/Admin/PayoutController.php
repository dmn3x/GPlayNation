<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Developer;
use App\Models\Payout;
use App\Services\PayoutService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function index(PayoutService $payouts): View // SRS 3.1.4.3
    {
        $developers = Developer::with('user')
            ->whereHas('games.transaksis.komisiTransaksi', fn ($q) => $q->whereNull('payout_id'))
            ->get()
            ->map(function (Developer $dev) use ($payouts): array {
                $summary = $payouts->unpaidSummary($dev);

                return [
                    'developer' => $dev,
                    'balance' => $summary['net'],
                    'gross' => $summary['gross'],
                    'commission' => $summary['commission'],
                    'count' => $summary['count'],
                ];
            });

        return view('admin.payouts', [
            'balances' => $developers,
            'payouts' => Payout::with('developer')->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function store(Request $request, Developer $developer, PayoutService $payouts): RedirectResponse
    {
        $payout = $payouts->process($developer, $request->user());

        if (! $payout) {
            return back()->with('error', 'No payable balance for this developer.');
        }

        return back()->with('success', 'Payout processed: '.Money::format($payout->net).'.');
    }
}
