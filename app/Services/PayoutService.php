<?php

namespace App\Services;

use App\Models\Developer;
use App\Models\KomisiTransaksi;
use App\Models\Payout;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PayoutService
{
    public function unpaidRows(Developer $developer, bool $lock = false): Collection
    {
        $query = KomisiTransaksi::whereNull('payout_id')
            ->whereHas('transaksi.game', fn ($q) => $q->where('developer_id', $developer->id))
            ->with(['transaksi.game', 'transaksi.iap', 'transaksi.pembayaran']);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    /**
     * @return array{count: int, gross: string, commission: string, net: string}
     */
    public function unpaidSummary(Developer $developer): array
    {
        $rows = $this->unpaidRows($developer);

        if ($rows->isEmpty()) {
            return [
                'count' => 0,
                'gross' => '0.00',
                'commission' => '0.00',
                'net' => '0.00',
            ];
        }

        return [
            'count' => $rows->count(),
            'gross' => Money::sum($rows->map(fn ($r) => (string) ($r->transaksi?->total ?? '0'))),
            'commission' => Money::sum($rows->map(fn ($r) => (string) $r->amount)),
            'net' => Money::sum($rows->map(fn ($r) => (string) $r->developer_amount)),
        ];
    }

    public function unpaidBalance(Developer $developer): string
    {
        $rows = $this->unpaidRows($developer);

        if ($rows->isEmpty()) {
            return '0';
        }

        return Money::sum($rows->map(fn ($row) => (string) $row->developer_amount));
    }

    public function process(Developer $developer, User $admin): ?Payout // SRS 3.1.4.3
    {
        return DB::transaction(function () use ($developer, $admin) {
            $rows = $this->unpaidRows($developer, lock: true);
            if ($rows->isEmpty()) {
                return null;
            }

            $payout = Payout::create([
                'developer_id' => $developer->id,
                'admin_id' => $admin->id,
                'period' => now()->format('Y-m'),
                'gross' => Money::sum($rows->map(fn ($r) => (string) $r->transaksi->total)),
                'commission' => Money::sum($rows->map(fn ($r) => (string) $r->amount)),
                'net' => Money::sum($rows->map(fn ($r) => (string) $r->developer_amount)),
                'status' => 'processed',
            ]);

            KomisiTransaksi::whereIn('id', $rows->pluck('id'))->update(['payout_id' => $payout->id]);

            return $payout;
        });
    }
}
