<x-portal-layout title="Reports" section="admin">
    <div class="pb-8">
        <h1 class="text-2xl font-bold tracking-tight text-white">Laporan Transaksi Admin</h1>
        <p class="mt-1 text-sm text-white/50">Pantau dan kelola seluruh transaksi platform.</p>
    </div>

    <div class="mt-6 flex gap-2">
        <a href="{{ route('admin.reports.index', array_filter(['tab' => 'transactions', 'month' => $month, 'status' => $status])) }}" @class(['btn-ghost px-4 py-2 text-sm', 'btn-primary' => $tab !== 'commission'])>Transactions</a>
        <a href="{{ route('admin.reports.index', array_filter(['tab' => 'commission', 'month' => $month])) }}" @class(['btn-ghost px-4 py-2 text-sm', 'btn-primary' => $tab === 'commission'])>Commission</a>
    </div>

    @if ($tab === 'commission')
        <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="tab" value="commission">
                <label class="flex flex-col gap-1 text-sm text-subtle">Month
                    <input type="month" name="month" value="{{ $month }}" class="input w-auto">
                </label>
                <button type="submit" class="btn-primary">Apply</button>
            </form>
            <a href="{{ route('admin.reports.export', array_filter(['tab' => 'commission', 'month' => $month])) }}" class="btn-ghost px-3.5 py-2 text-sm">
                <x-icon name="download" class="h-4 w-4" /> Export Commission
            </a>
        </div>
        @error('month')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror

        <div class="card mt-4 overflow-x-auto" tabindex="0" role="region" aria-label="Platform commission report">
            @if ($commission->isEmpty())
                <p class="p-5 text-subtle">No commission data</p>
            @else
                <table class="w-full min-w-[640px] text-left text-[15px]">
                    <thead>
                        <tr class="h-[33px] border-b border-[#222224] text-[11px] font-medium uppercase text-white/50">
                            <th class="px-4 font-medium">Studio</th>
                            <th class="px-4 font-medium">Transactions</th>
                            <th class="px-4 font-medium">Gross</th>
                            <th class="px-4 font-medium">Platform Commission</th>
                            <th class="px-4 font-medium">Developer Net</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($commission as $studio => $row)
                            <tr class="h-[59px] border-b border-[#222224] last:border-0">
                                <td class="px-4 font-medium">{{ $studio }}</td>
                                <td class="px-4">{{ number_format($row['count']) }}</td>
                                <td class="px-4">{{ \App\Support\Money::format($row['gross']) }}</td>
                                <td class="px-4">{{ \App\Support\Money::format($row['commission']) }}</td>
                                <td class="px-4">{{ \App\Support\Money::format($row['net']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-border font-medium">
                            <td class="px-4 py-3 text-subtle">Total</td>
                            <td class="px-4 py-3">{{ number_format($commission->sum('count')) }}</td>
                            <td class="px-4 py-3">{{ \App\Support\Money::format(\App\Support\Money::sum($commission->pluck('gross'))) }}</td>
                            <td class="px-4 py-3">{{ \App\Support\Money::format(\App\Support\Money::sum($commission->pluck('commission'))) }}</td>
                            <td class="px-4 py-3">{{ \App\Support\Money::format(\App\Support\Money::sum($commission->pluck('net'))) }}</td>
                        </tr>
                    </tfoot>
                </table>
            @endif
        </div>
    @else
        <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
            <search>
                <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="transactions">
                    <label class="flex flex-col gap-1 text-sm text-subtle">Search
                        <input type="search" name="q" value="{{ $q }}" placeholder="Order ID, buyer, or game…" enterkeyhint="search" autocorrect="off" autocapitalize="none" spellcheck="false" class="input w-64">
                    </label>
                    <label class="flex flex-col gap-1 text-sm text-subtle">Month
                        <input type="month" name="month" value="{{ $month }}" class="input w-auto">
                    </label>
                    <label class="flex flex-col gap-1 text-sm text-subtle">Status
                        <select name="status" class="input w-auto">
                            <option value="">All statuses</option>
                            @foreach (['pending', 'success', 'failed', 'expired', 'cancelled'] as $s)
                                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="btn-primary">Apply</button>
                    @if ($month || $status || $q)
                        <a href="{{ route('admin.reports.index', ['tab' => 'transactions']) }}" class="btn-ghost px-3.5 py-2 text-sm">Reset</a>
                    @endif
                </form>
            </search>
            <a href="{{ route('admin.reports.export', array_filter(['tab' => 'transactions', 'month' => $month, 'status' => $status, 'q' => $q])) }}" class="btn-ghost px-3.5 py-2 text-sm">
                <x-icon name="download" class="h-4 w-4" /> Export Transactions
            </a>
        </div>
        @error('q')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
        @error('month')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
        @error('status')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror

        <div class="card mt-4 overflow-x-auto" tabindex="0" role="region" aria-label="Platform transactions report">
            @if ($transactions->isEmpty())
                <p class="p-5 text-subtle">No transactions found</p>
            @else
                <table class="w-full min-w-[720px] text-left text-[15px]">
                    <thead>
                        <tr class="h-[33px] border-b border-[#222224] text-[11px] font-medium uppercase text-white/50">
                            <th class="px-4 font-medium">Order</th>
                            <th class="px-4 font-medium">Buyer</th>
                            <th class="px-4 font-medium">Game</th>
                            <th class="px-4 font-medium">Status</th>
                            <th class="px-4 font-medium">Settled</th>
                            <th class="px-4 font-medium">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $trx)
                            <tr class="h-[59px] border-b border-[#222224] last:border-0">
                                <td class="px-4">{{ $trx->order_id }}</td>
                                <td class="px-4">{{ $trx->user?->name ?? '—' }}</td>
                                <td class="px-4">{{ $trx->game?->name ?? '—' }}</td>
                                <td class="px-4"><x-status-pill :status="$trx->status" /></td>
                                <td class="px-4 text-subtle">{{ $trx->pembayaran?->paid_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="px-4">{{ \App\Support\Money::format($trx->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-border font-medium">
                            <td colspan="5" class="px-4 py-3 text-right text-subtle">Total</td>
                            <td class="px-4">{{ \App\Support\Money::format($total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            @endif
        </div>
        @if ($transactions)
            <div class="mt-4">{{ $transactions->links() }}</div>
        @endif
    @endif
</x-portal-layout>
