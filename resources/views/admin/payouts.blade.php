<x-portal-layout title="Payouts" section="admin">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-8">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">Payout Komisi</h1>
            <p class="mt-1 text-sm text-white/50">Cairkan pendapatan bersih developer (Gross dikurangi komisi platform).</p>
        </div>
        <a href="{{ route('admin.commission.index') }}" class="btn-ghost px-4 py-2 text-sm">Kelola Skema Komisi</a>
    </div>

    <h2 class="section-heading mt-6">Unpaid balances</h2>
    <div class="card mt-3 overflow-x-auto" tabindex="0" role="region" aria-label="Unpaid developer balances">
        @if ($balances->isEmpty())
            <p class="p-5 text-subtle">No unpaid balances.</p>
        @else
            <table class="w-full min-w-[720px] text-left text-[15px]">
                <thead>
                    <tr class="border-b border-border text-sm text-faint">
                        <th class="px-4 py-3 font-medium">Studio</th>
                        <th class="px-4 py-3 font-medium">Bank</th>
                        <th class="px-4 py-3 font-medium">Txns</th>
                        <th class="px-4 py-3 font-medium">Gross</th>
                        <th class="px-4 py-3 font-medium">Platform Fee</th>
                        <th class="px-4 py-3 font-medium">Unpaid Net</th>
                        <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($balances as $entry)
                        <tr class="border-b border-border last:border-0">
                            <td class="px-4 py-3 font-medium">{{ $entry['developer']->studio_name }}</td>
                            <td class="px-4 py-3 text-subtle">{{ $entry['developer']->payout_bank ?? '—' }} {{ $entry['developer']->payout_account ?? '' }}</td>
                            <td class="px-4 py-3 text-subtle">{{ number_format($entry['count']) }}</td>
                            <td class="px-4 py-3 text-subtle">{{ \App\Support\Money::format($entry['gross']) }}</td>
                            <td class="px-4 py-3 text-subtle">{{ \App\Support\Money::format($entry['commission']) }}</td>
                            <td class="px-4 py-3 font-semibold text-white">{{ \App\Support\Money::format($entry['balance']) }}</td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('admin.payouts.store', $entry['developer']) }}" onsubmit="return confirm('Process payout of {{ \App\Support\Money::format($entry['balance']) }} to {{ $entry['developer']->studio_name }}?')">
                                    @csrf
                                    <button type="submit" class="btn-primary px-3 py-1.5 text-sm">Process</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <h2 class="section-heading mt-6">Payout history</h2>
    <div class="card mt-3 overflow-x-auto" tabindex="0" role="region" aria-label="Payout history">
        @if ($payouts->isEmpty())
            <p class="p-5 text-subtle">No payouts processed yet.</p>
        @else
            <table class="w-full min-w-[700px] text-left text-[15px]">
                <thead>
                    <tr class="border-b border-border text-sm text-faint">
                        <th class="px-4 py-3 font-medium">Studio</th>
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
                            <td class="px-4 py-3">{{ $payout->developer?->studio_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-subtle">{{ $payout->period }}</td>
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
    <div class="mt-4">{{ $payouts->links() }}</div>
</x-portal-layout>
