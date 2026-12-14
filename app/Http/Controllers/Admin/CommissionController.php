<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CommissionRequest;
use App\Models\Komisi;
use App\Models\KomisiTransaksi;
use App\Services\CommissionService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CommissionController extends Controller
{
    public function index(CommissionService $commissions): View // SRS 3.1.4.2
    {
        $now = now();
        $activeSchedule = $commissions->activeScheduleFor($now);
        $currentRate = $activeSchedule?->percentage ?? config('gpn.default_commission');
        $nextScheduled = $commissions->nextScheduledFor($now);

        $schedule = Komisi::with('admin')
            ->withCount('komisiTransaksis')
            ->latest('effective_from')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $statuses = $schedule->getCollection()
            ->mapWithKeys(fn (Komisi $row) => [$row->id => $commissions->statusFor($row, $activeSchedule, $now)])
            ->all();

        $commissionThisMonth = Money::normalize((string) KomisiTransaksi::whereHas(
            'transaksi.pembayaran',
            fn ($q) => $q->whereBetween('paid_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
        )->sum('amount'));

        $unpaidDeveloperNet = Money::normalize((string) KomisiTransaksi::whereNull('payout_id')->sum('developer_amount'));
        $unpaidCount = KomisiTransaksi::whereNull('payout_id')->count();
        $totalPlatformCommission = Money::normalize((string) KomisiTransaksi::sum('amount'));

        return view('admin.commission', [
            'currentRate' => $currentRate,
            'developerShare' => $commissions->developerShareFor((string) $currentRate),
            'activeSchedule' => $activeSchedule,
            'nextScheduled' => $nextScheduled,
            'schedule' => $schedule,
            'statuses' => $statuses,
            'stats' => [
                'commissionThisMonth' => $commissionThisMonth,
                'unpaidDeveloperNet' => $unpaidDeveloperNet,
                'unpaidCount' => $unpaidCount,
                'totalPlatformCommission' => $totalPlatformCommission,
            ],
            'recentSnapshots' => KomisiTransaksi::with(['transaksi.game.developer', 'transaksi.user', 'transaksi.iap', 'payout'])
                ->latest('id')
                ->take(15)
                ->get(),
        ]);
    }

    public function store(CommissionRequest $request, CommissionService $commissions): RedirectResponse
    {
        $percentage = (string) $request->validated('percentage');
        $effectiveFrom = (string) $request->validated('effective_from');

        $latestForDate = Komisi::whereDate('effective_from', $effectiveFrom)
            ->orderByDesc('id')
            ->first();

        if ($latestForDate && Money::compare((string) $latestForDate->percentage, $percentage) === 0) {
            $pct = number_format((float) $latestForDate->percentage, 2);

            return back()->with('success', "Commission rate for {$latestForDate->effective_from->format('d M Y')} is already set to {$pct}%.");
        }

        $komisi = Komisi::create([
            'admin_id' => $request->user()->id,
            'percentage' => $percentage,
            'effective_from' => $effectiveFrom,
        ]);

        if ($komisi->effective_from->toDateString() <= today()->toDateString()) {
            $platform = number_format((float) $komisi->percentage, 2);
            $developer = number_format((float) $commissions->developerShareFor((string) $komisi->percentage), 2);

            return back()->with('success', "Commission rate saved and is now active ({$platform}% platform / {$developer}% developer).");
        }

        $active = number_format((float) $commissions->percentageFor(now()), 2);

        return back()->with(
            'success',
            "Commission rate scheduled for {$komisi->effective_from->format('d M Y')}. Current active rate remains {$active}% until then.",
        );
    }

    public function destroy(Komisi $komisi): RedirectResponse
    {
        abort_unless(
            $komisi->effective_from->toDateString() > today()->toDateString() && ! $komisi->komisiTransaksis()->exists(),
            403,
        );

        $komisi->delete();

        return back()->with('success', 'Scheduled commission rate cancelled.');
    }
}
