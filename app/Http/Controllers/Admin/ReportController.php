<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\ReportService;
use App\Support\Csv;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View // SRS 3.1.5.3/4/5
    {
        $validated = $request->validate([
            'tab' => ['nullable', Rule::in(['transactions', 'commission'])],
            'month' => ['nullable', 'date_format:Y-m'],
            'status' => ['nullable', Rule::in(['pending', 'success', 'failed', 'expired'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $tab = $validated['tab'] ?? 'transactions';
        $monthParam = $validated['month'] ?? null;
        $status = $validated['status'] ?? null;
        $q = $validated['q'] ?? null;

        if ($tab === 'commission') {
            $month = Carbon::parse(($monthParam ?? now()->format('Y-m')).'-01');

            return view('admin.reports', [
                'tab' => $tab,
                'month' => $month->format('Y-m'),
                'status' => $status,
                'q' => $q,
                'transactions' => null,
                'total' => '0',
                'commission' => $reports->adminCommission($month),
            ]);
        }

        $filters = ['status' => $status, 'month' => $monthParam, 'q' => $q];

        return view('admin.reports', [
            'tab' => $tab,
            'month' => $monthParam,
            'status' => $status,
            'q' => $q,
            'transactions' => $reports->adminTransactions($filters),
            'total' => $reports->adminTransactionsTotal($filters),
            'commission' => collect(),
        ]);
    }

    public function export(Request $request, ReportService $reports): StreamedResponse
    {
        $validated = $request->validate([
            'tab' => ['nullable', Rule::in(['transactions', 'commission'])],
            'month' => ['nullable', 'date_format:Y-m'],
            'status' => ['nullable', Rule::in(['pending', 'success', 'failed', 'expired'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $tab = $validated['tab'] ?? 'transactions';
        $monthParam = $validated['month'] ?? null;
        $status = $validated['status'] ?? null;
        $q = $validated['q'] ?? null;

        if ($tab === 'commission') {
            $month = Carbon::parse(($monthParam ?? now()->format('Y-m')).'-01');
            $commission = $reports->adminCommission($month);

            $rows = $commission->map(fn (array $row, string $studio) => [
                $studio,
                $row['count'],
                number_format((float) $row['gross'], 2, '.', ''),
                number_format((float) $row['commission'], 2, '.', ''),
                number_format((float) $row['net'], 2, '.', ''),
            ])->values()->all();

            return Csv::stream(
                "admin-commission-{$month->format('Y-m')}.csv",
                ['Studio', 'Transactions', 'Gross (IDR)', 'Commission (IDR)', 'Net (IDR)'],
                $rows,
            );
        }

        $filters = ['status' => $status, 'month' => $monthParam, 'q' => $q];
        $transactions = $reports->adminTransactionsForExport($filters);
        $suffix = $monthParam ?? 'all';

        $rows = $transactions->map(fn (Transaksi $trx) => [
            $trx->order_id,
            $trx->created_at?->format('Y-m-d H:i:s') ?? '',
            $trx->pembayaran?->paid_at?->format('Y-m-d H:i:s') ?? '',
            $trx->user?->name ?? '—',
            $trx->user?->email ?? '',
            $trx->game?->name ?? '—',
            $trx->game?->developer?->studio_name ?? '—',
            strtoupper($trx->type),
            $trx->iap?->name ?? $trx->game?->name ?? '—',
            $trx->status->value,
            $trx->total,
            $trx->komisiTransaksi?->amount ?? '0.00',
            $trx->komisiTransaksi?->developer_amount ?? '0.00',
        ])->all();

        return Csv::stream(
            "admin-transactions-{$suffix}.csv",
            ['Order ID', 'Created At', 'Settled At', 'Buyer', 'Buyer Email', 'Game', 'Developer', 'Type', 'Item', 'Status', 'Gross (IDR)', 'Platform Fee (IDR)', 'Developer Net (IDR)'],
            $rows,
        );
    }
}
