<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\ReportService;
use App\Support\Csv;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        $developer = auth()->user()->developer;

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'game_id' => ['nullable', 'integer', Rule::exists('games', 'id')->where('developer_id', $developer->id)],
        ]);

        $month = Carbon::parse(($validated['month'] ?? now()->format('Y-m')).'-01');
        $gameId = isset($validated['game_id']) ? (int) $validated['game_id'] : null;

        return view('developer.sales', [
            'month' => $month->format('Y-m'),
            'gameId' => $gameId,
            'games' => $developer->games()->orderBy('name')->get(),
            'kpis' => $reports->developerKpis($developer, $month, $gameId),
            'series' => $reports->developerSeries($developer, $month, $gameId),
            'rows' => $reports->developerRows($developer, $month, $gameId),
        ]);
    }

    public function export(Request $request, ReportService $reports): StreamedResponse
    {
        $developer = auth()->user()->developer;

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'game_id' => ['nullable', 'integer', Rule::exists('games', 'id')->where('developer_id', $developer->id)],
            'type' => ['nullable', Rule::in(['sales', 'revenue'])],
        ]);

        $month = Carbon::parse(($validated['month'] ?? now()->format('Y-m')).'-01');
        $gameId = isset($validated['game_id']) ? (int) $validated['game_id'] : null;
        $type = $validated['type'] ?? 'sales';

        if ($type === 'revenue') {
            $kpis = $reports->developerKpis($developer, $month, $gameId);
            $byGame = $reports->developerRevenueByGame($developer, $month, $gameId);

            $rows = [
                ['Summary', 'Period', $month->format('Y-m'), '', '', ''],
                ['Summary', 'Gross Revenue', $kpis['units'], number_format((float) $kpis['gross'], 2, '.', ''), '', ''],
                ['Summary', 'Platform Fee / Commission', '', '', number_format((float) $kpis['commission'], 2, '.', ''), ''],
                ['Summary', 'Net Revenue', '', '', '', number_format((float) $kpis['net'], 2, '.', '')],
                ['Summary', 'Downloads', $kpis['downloads'], '', '', ''],
            ];

            foreach ($byGame as $entry) {
                $rows[] = [
                    'Game Breakdown',
                    $entry['game'],
                    $entry['units'],
                    $entry['gross'],
                    $entry['commission'],
                    $entry['net'],
                ];
            }

            return Csv::stream(
                "revenue-report-{$month->format('Y-m')}.csv",
                ['Section', 'Game / Metric', 'Units / Count', 'Gross Revenue (IDR)', 'Platform Fee (IDR)', 'Net Revenue (IDR)'],
                $rows,
            );
        }

        $sales = $reports->developerExportRows($developer, $month, $gameId);
        $kpis = $reports->developerKpis($developer, $month, $gameId);

        $rows = $sales->map(fn (Transaksi $row) => [
            $row->pembayaran?->paid_at?->format('Y-m-d H:i:s') ?? $row->created_at?->format('Y-m-d H:i:s') ?? '',
            $row->order_id,
            $row->user?->name ?? '—',
            $row->game?->name ?? '—',
            strtoupper($row->type),
            $row->iap?->name ?? $row->game?->name ?? '—',
            $row->total,
            $row->komisiTransaksi?->amount ?? '0.00',
            $row->komisiTransaksi?->developer_amount ?? '0.00',
        ])->all();

        $rows[] = [
            'TOTAL',
            '',
            '',
            '',
            '',
            $kpis['units'].' unit(s)',
            number_format((float) $kpis['gross'], 2, '.', ''),
            number_format((float) $kpis['commission'], 2, '.', ''),
            number_format((float) $kpis['net'], 2, '.', ''),
        ];

        return Csv::stream(
            "sales-report-{$month->format('Y-m')}.csv",
            ['Date', 'Order ID', 'Buyer', 'Game', 'Type', 'Item', 'Gross (IDR)', 'Commission (IDR)', 'Net (IDR)'],
            $rows,
        );
    }
}
