<?php

namespace App\Services;

use App\Models\Komisi;
use App\Models\KomisiTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;

class CommissionService
{
    public function activeScheduleFor(CarbonInterface $date): ?Komisi
    {
        // Only rows ALREADY in effect count — a future-dated schedule must never apply early.
        return Komisi::whereDate('effective_from', '<=', $date->toDateString())
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }

    public function nextScheduledFor(CarbonInterface $date): ?Komisi
    {
        return Komisi::whereDate('effective_from', '>', $date->toDateString())
            ->orderBy('effective_from')
            ->orderByDesc('id')
            ->first();
    }

    public function percentageFor(CarbonInterface $date): string
    {
        return $this->activeScheduleFor($date)?->percentage ?? config('gpn.default_commission');
    }

    public function developerShareFor(string $platformPercentage): string
    {
        return Money::sub('100.00', $platformPercentage);
    }

    public function statusFor(Komisi $row, ?Komisi $active, CarbonInterface $date): string
    {
        if ($active && $row->id === $active->id) {
            return 'active';
        }

        if ($row->effective_from->toDateString() > $date->toDateString()) {
            return 'scheduled';
        }

        return 'superseded';
    }

    public function snapshot(Transaksi $trx): KomisiTransaksi
    {
        $now = now();
        $komisi = $this->activeScheduleFor($now)
            ?? Komisi::create([
                'admin_id' => User::where('role', 'admin')->value('id') ?? $trx->user_id,
                'percentage' => config('gpn.default_commission'),
                'effective_from' => today(),
            ]);

        $percentage = (string) $komisi->percentage;
        $amount = Money::percent($trx->total, $percentage);

        return KomisiTransaksi::create([
            'transaksi_id' => $trx->id,
            'komisi_id' => $komisi->id,
            'percentage' => $percentage,
            'amount' => $amount,
            'developer_amount' => Money::sub($trx->total, $amount),
        ]);
    }
}
