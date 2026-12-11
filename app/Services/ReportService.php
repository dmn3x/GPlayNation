<?php

namespace App\Services;

use App\Models\Developer;
use App\Models\Download;
use App\Models\KomisiTransaksi;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use App\Support\Sql;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    private function settledQuery(Developer $dev, CarbonInterface $month, ?int $gameId)
    {
        return Transaksi::where('status', 'success')
            ->whereHas('game', fn ($q) => $q->where('developer_id', $dev->id))
            ->when($gameId, fn ($q) => $q->where('game_id', $gameId))
            ->whereHas('pembayaran', fn ($q) => $q->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]));
    }

    public function developerRows(Developer $dev, CarbonInterface $month, ?int $gameId): LengthAwarePaginator
    {
        return $this->settledQuery($dev, $month, $gameId)
            ->with('game', 'user', 'pembayaran', 'komisiTransaksi')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function developerKpis(Developer $dev, CarbonInterface $month, ?int $gameId): array
    {
        $rows = $this->settledQuery($dev, $month, $gameId)->with('komisiTransaksi', 'game')->get();
        $gameIds = $dev->games()->when($gameId, fn ($q) => $q->where('id', $gameId))->pluck('id');

        return [
            'gross' => (string) $rows->sum(fn ($t) => (float) $t->total),
            'commission' => (string) $rows->sum(fn ($t) => (float) ($t->komisiTransaksi->amount ?? 0)),
            'net' => (string) $rows->sum(fn ($t) => (float) ($t->komisiTransaksi->developer_amount ?? 0)),
            'units' => $rows->count(),
            'downloads' => Download::whereIn('game_id', $gameIds)
                ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->count(),
        ];
    }

    public function developerSeries(Developer $dev, CarbonInterface $month, ?int $gameId): array
    {
        $dateExpr = Sql::dateExpression('pembayarans.paid_at', Pembayaran::query()->getConnection());

        $daily = Pembayaran::whereHas('transaksi', fn ($q) => $q->whereHas('game', fn ($g) => $g->where('developer_id', $dev->id))->when($gameId, fn ($q) => $q->where('game_id', $gameId)))
            ->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->selectRaw("{$dateExpr} as d, sum(amount) as s")
            ->groupByRaw($dateExpr)
            ->pluck('s', 'd');

        return collect(range(1, $month->daysInMonth))->map(fn ($day) => [
            'label' => (string) $day,
            'value' => (float) ($daily[$month->format('Y-m-').str_pad((string) $day, 2, '0', STR_PAD_LEFT)] ?? 0),
        ])->all();
    }

    public function developerExportRows(Developer $dev, CarbonInterface $month, ?int $gameId): Collection
    {
        return $this->settledQuery($dev, $month, $gameId)
            ->with('game', 'iap', 'user', 'pembayaran', 'komisiTransaksi')
            ->latest('id')
            ->get();
    }

    public function developerRevenueByGame(Developer $dev, CarbonInterface $month, ?int $gameId): Collection
    {
        return $this->developerExportRows($dev, $month, $gameId)
            ->groupBy(fn (Transaksi $trx) => $trx->game?->name ?? 'Unknown game')
            ->map(fn (Collection $rows, string $gameName) => [
                'game' => $gameName,
                'units' => $rows->count(),
                'gross' => $this->sumDecimal($rows->map(fn (Transaksi $r) => (string) $r->total)),
                'commission' => $this->sumDecimal($rows->map(fn (Transaksi $r) => (string) ($r->komisiTransaksi->amount ?? '0'))),
                'net' => $this->sumDecimal($rows->map(fn (Transaksi $r) => (string) ($r->komisiTransaksi->developer_amount ?? '0'))),
            ])
            ->values();
    }

    /**
     * @param  array{status?: ?string, month?: ?string, q?: ?string}  $filters
     */
    public function adminTransactionsQuery(array $filters): Builder
    {
        $month = $filters['month'] ?? null; // 'Y-m' or null
        $q = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';

        return Transaksi::query()
            ->when($filters['status'] ?? null, fn (Builder $query, string $s) => $query->where('status', $s))
            ->when($month, function (Builder $query) use ($month): void {
                $m = Carbon::parse($month.'-01'); // never createFromFormat('Y-m') — fills with current day/time
                $query->where(function (Builder $qq) use ($m): void {
                    $qq->whereHas('pembayaran', fn (Builder $p) => $p->whereBetween('paid_at', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()]))
                        ->orWhere(fn (Builder $n) => $n->where('status', '!=', 'success')->whereBetween('transaksis.created_at', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()]));
                });
            })
            ->when($q !== '', function (Builder $query) use ($q): void {
                $query->where(function (Builder $sub) use ($q): void {
                    Sql::whereContains($sub, 'transaksis.order_id', $q)
                        ->orWhereHas('user', function (Builder $u) use ($q): void {
                            Sql::whereContains($u, 'name', $q);
                            Sql::orWhereContains($u, 'email', $q);
                        })
                        ->orWhereHas('game', fn (Builder $g) => Sql::whereContains($g, 'name', $q));
                });
            });
    }

    public function adminTransactions(array $filters): LengthAwarePaginator // SRS 3.1.5.3
    {
        return $this->adminTransactionsQuery($filters)
            ->with('user', 'game', 'iap', 'pembayaran')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
    }

    public function adminTransactionsTotal(array $filters): string
    {
        return (string) $this->adminTransactionsQuery($filters)->sum('total');
    }

    public function adminTransactionsForExport(array $filters): Collection
    {
        return $this->adminTransactionsQuery($filters)
            ->with('user', 'game.developer', 'iap', 'pembayaran', 'komisiTransaksi')
            ->latest('id')
            ->get();
    }

    public function adminCommission(CarbonInterface $month): Collection // SRS 3.1.5.4 — per developer
    {
        return KomisiTransaksi::whereHas('transaksi.pembayaran', fn ($q) => $q->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]))
            ->with('transaksi.game.developer')
            ->get()
            ->groupBy(fn ($row) => $row->transaksi->game->developer->studio_name)
            ->map(fn ($rows) => [
                'gross' => (string) $rows->sum(fn ($r) => (float) $r->transaksi->total),
                'commission' => (string) $rows->sum(fn ($r) => (float) $r->amount),
                'net' => (string) $rows->sum(fn ($r) => (float) $r->developer_amount),
                'count' => $rows->count(),
            ]);
    }

    /**
     * @param  iterable<int, string>  $values
     */
    private function sumDecimal(iterable $values): string
    {
        $total = '0.00';
        foreach ($values as $value) {
            $total = bcadd($total, $value, 2);
        }

        return $total;
    }
}
