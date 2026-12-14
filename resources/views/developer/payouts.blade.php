<x-portal-layout title="Payouts" section="developer">
    <h1 class="text-2xl font-bold tracking-tight text-white">Payouts</h1>
    <p class="mt-1 text-sm text-white/50">Track your revenue split, unpaid sales awaiting payout, and past disbursements.</p>

    <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <p class="text-sm text-faint">Unpaid net balance</p>
            <p class="mt-1 text-2xl font-semibold text-white">{{ \App\Support\Money::format($balance) }}</p>
            <p class="mt-1 text-sm text-faint">{{ $rows->count() }} unpaid transaction(s) waiting for processing.</p>
        </div>

        <div class="card p-5">
            <p class="text-sm text-faint">Active revenue split</p>
            <p class="mt-1 text-2xl font-semibold text-white">Developer {{ number_format((float) $developerShare, 2) }}%</p>
            <p class="mt-1 text-sm text-faint">Platform fee {{ number_format((float) $currentRate, 2) }}% · locked per transaction upon payment.</p>
        </div>

        <div class="card p-5">
            <p class="text-sm text-faint">Payout destination</p>
            @if ($developer->payout_bank || $developer->payout_account)
                <p class="mt-1 text-lg font-semibold text-white">{{ $developer->payout_bank ?? 'Bank' }} {{ $developer->payout_account ?? '' }}</p>
                <p class="mt-1 text-sm text-faint">
                    <a href="{{ route('dev.settings.edit') }}" class="text-[#60A5FA] hover:underline">Update payout settings</a>
                </p>
            @else
                <p class="mt-1 text-sm text-amber-400">No bank account configured yet.</p>
                <p class="mt-1 text-sm text-faint">
                    <a href="{{ route('dev.settings.edit') }}" class="text-[#60A5FA] hover:underline">Add payout bank & account →</a>
                </p>
            @endif
        </div>
    </div>

    <h2 class="section-heading mt-6">Unpaid transactions</h2>
    <div class="card mt-3 overflow-x-auto" tabindex="0" role="region" aria-label="Unpaid transactions">
        @if ($rows->isEmpty())
            <p class="p-5 text-subtle">No unpaid transactions waiting for payout.</p>
        @else
            <table class="w-full min-w-[740px] text-left text-[15px]">
                <thead>
                    <tr class="border-b border-border text-sm text-faint">
                        <th class="px-4 py-3 font-medium">Date</th>
                        <th class="px-4 py-3 font-medium">Order</th>
                        <th class="px-4 py-3 font-medium">Game / Item</th>
                        <th class="px-4 py-3 font-medium">Gross</th>
                        <th class="px-4 py-3 font-medium">Rate</th>
                        <th class="px-4 py-3 font-medium">Platform Fee</th>
                        <th class="px-4 py-3 font-medium">Your Net</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-b border-border last:border-0">
                            <td class="px-4 py-3 text-subtle">{{ $row->transaksi?->pembayaran?->paid_at?->format('d M Y') ?? $row->created_at->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-medium text-white">{{ $row->transaksi?->order_id ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $row->transaksi?->iap?->name ?? $row->transaksi?->game?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-subtle">{{ \App\Support\Money::format($row->transaksi?->total ?? 0) }}</td>
                            <td class="px-4 py-3 text-subtle">{{ number_format((float) $row->percentage, 2) }}%</td>
                            <td class="px-4 py-3 text-subtle">{{ \App\Support\Money::format($row->amount) }}</td>
                            <td class="px-4 py-3 font-semibold text-white">{{ \App\Support\Money::format($row->developer_amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t border-border font-medium">
                        <td colspan="3" class="px-4 py-3 text-right text-subtle">Total unpaid</td>
                        <td class="px-4 py-3">{{ \App\Support\Money::format($summary['gross']) }}</td>
                        <td class="px-4 py-3 text-subtle">—</td>
                        <td class="px-4 py-3">{{ \App\Support\Money::format($summary['commission']) }}</td>
                        <td class="px-4 py-3 font-semibold text-white">{{ \App\Support\Money::format($summary['net']) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </div>

    <h2 class="section-heading mt-6">Payout history</h2>
    <div class="card mt-3 overflow-x-auto" tabindex="0" role="region" aria-label="Payout history">
        @if ($payouts->isEmpty())
            <p class="p-5 text-subtle">No payouts yet.</p>
        @else
            <table class="w-full min-w-[600px] text-left text-[15px]">
                <thead>
                    <tr class="border-b border-border text-sm text-faint">
                        <th class="px-4 py-3 font-medium">Period</th>
                        <th class="px-4 py-3 font-medium">Gross</th>
                        <th class="px-4 py-3 font-medium">Commission</th>
                        <th class="px-4 py-3 font-medium">Net</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Processed</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payouts as $payout)
                        <tr class="border-b border-border last:border-0">
                            <td class="px-4 py-3">{{ $payout->period }}</td>
                            <td class="px-4 py-3">{{ \App\Support\Money::format($payout->gross) }}</td>
                            <td class="px-4 py-3">{{ \App\Support\Money::format($payout->commission) }}</td>
                            <td class="px-4 py-3 font-medium text-white">{{ \App\Support\Money::format($payout->net) }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-[#30D158]/15 px-2.5 py-0.5 text-xs font-medium text-[#30D158]">{{ ucfirst($payout->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-subtle">{{ $payout->created_at->format('d M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-portal-layout>
