<x-portal-layout title="Commission" section="admin">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-8">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">Kelola Skema Komisi</h1>
            <p class="mt-1 text-sm text-white/50">Atur pembagian komisi platform dan developer.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.payouts.index') }}" class="btn-ghost px-4 py-2 text-sm">Payout Komisi</a>
            <a href="#schedule-rate" class="flex h-10 items-center rounded-2xl bg-[#1D4ED8] px-4 text-sm font-medium text-white shadow-lg shadow-blue-800/40 transition hover:brightness-110">Tambah Skema</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-3 rounded-2xl border border-[#222224] bg-[#161618] p-4 md:grid-cols-3">
        <div class="rounded-xl border border-[#222224] bg-[#0F0F10] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#60A5FA]">1. Atur Tarif</p>
            <p class="mt-1 text-sm font-medium text-white">Tentukan potongan platform (0–50%)</p>
            <p class="mt-1 text-xs text-white/50">Sisanya (100% dikurangi komisi) otomatis menjadi hak developer.</p>
        </div>
        <div class="rounded-xl border border-[#222224] bg-[#0F0F10] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#30D158]">2. Potongan Otomatis (Snapshot)</p>
            <p class="mt-1 text-sm font-medium text-white">Terkunci saat transaksi Success</p>
            <p class="mt-1 text-xs text-white/50">Setiap pembayaran Game/IAP menyimpan snapshot tarif aktif secara permanen; transaksi lama tidak berubah jika tarif diubah.</p>
        </div>
        <div class="rounded-xl border border-[#222224] bg-[#0F0F10] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-400">3. Payout ke Developer</p>
            <p class="mt-1 text-sm font-medium text-white">Cairkan saldo bersih (Developer Net)</p>
            <p class="mt-1 text-xs text-white/50">Saldo yang belum dicairkan diproses lewat <a href="{{ route('admin.payouts.index') }}" class="text-[#60A5FA] hover:underline">Payouts</a> dan direkap di <a href="{{ route('admin.reports.index', ['tab' => 'commission']) }}" class="text-[#60A5FA] hover:underline">Reports</a>.</p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <p class="text-sm text-faint">Current rate</p>
            <p class="mt-1 text-4xl font-semibold text-white">{{ number_format((float) $currentRate, 2) }}%</p>
            <p class="mt-2 text-xs text-white/70">
                Platform {{ number_format((float) $currentRate, 2) }}% · Developer {{ number_format((float) $developerShare, 2) }}%
            </p>
            <p class="mt-1 text-xs text-white/50">
                @if ($activeSchedule)
                    Effective since {{ $activeSchedule->effective_from->format('d M Y') }}
                @else
                    Using default config rate (no active schedule yet)
                @endif
            </p>
            @if ($nextScheduled)
                <p class="mt-2 inline-flex items-center rounded-full border border-[#1D4ED8]/40 bg-[#1D4ED8]/15 px-2.5 py-0.5 text-xs font-medium text-[#60A5FA]">
                    Next: {{ number_format((float) $nextScheduled->percentage, 2) }}% on {{ $nextScheduled->effective_from->format('d M Y') }}
                </p>
            @endif
        </div>

        <div class="card p-5">
            <p class="text-sm text-faint">Commission this month</p>
            <p class="mt-1 text-3xl font-semibold text-white">{{ \App\Support\Money::format($stats['commissionThisMonth']) }}</p>
            <p class="mt-2 text-xs text-white/50">
                Lifetime platform fee: {{ \App\Support\Money::format($stats['totalPlatformCommission']) }}
            </p>
        </div>

        <div class="card p-5">
            <p class="text-sm text-faint">Unpaid developer balance</p>
            <p class="mt-1 text-3xl font-semibold text-white">{{ \App\Support\Money::format($stats['unpaidDeveloperNet']) }}</p>
            <p class="mt-2 text-xs text-white/50">
                {{ number_format($stats['unpaidCount']) }} unpaid txn(s) ·
                <a href="{{ route('admin.payouts.index') }}" class="font-medium text-[#60A5FA] hover:underline">Process payouts →</a>
            </p>
        </div>
    </div>

    <h2 id="schedule-rate" class="section-heading mt-6 scroll-mt-6">Schedule new rate</h2>
    <form id="commission-schedule-form" method="POST" action="{{ route('admin.commission.store') }}" class="card mt-3 max-w-3xl space-y-4 p-5">
        @csrf
        <div class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-auto">
                <label for="commission-percentage" class="mb-1 block text-sm text-subtle">Percentage (%)</label>
                <input id="commission-percentage" type="number" name="percentage" value="{{ old('percentage') }}" required min="0" max="50" step="0.01" class="input w-full sm:w-40">
            </div>
            <div class="w-full sm:w-auto">
                <label for="commission-effective" class="mb-1 block text-sm text-subtle">Effective from</label>
                <input id="commission-effective" type="date" name="effective_from" value="{{ old('effective_from', today()->toDateString()) }}" required class="input w-full sm:w-auto">
            </div>
            <button type="submit" id="commission-schedule-submit" class="btn-primary disabled:pointer-events-none disabled:opacity-50">Schedule</button>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-border pt-3 text-xs text-white/60">
            <p id="commission-split-preview">Example on Rp 100.000 sale: Platform {{ number_format((float) $currentRate, 2) }}% · Developer {{ number_format((float) $developerShare, 2) }}%</p>
            <p class="text-white/40">Server date: {{ today()->format('d M Y') }} · Dates ≤ today activate immediately for new settled sales; future dates wait until their effective date.</p>
        </div>
    </form>
    @error('percentage')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
    @error('effective_from')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror

    <h2 class="section-heading mt-6">Rate history</h2>
    <div class="card mt-3 overflow-x-auto" tabindex="0" role="region" aria-label="Commission rate history">
        @if ($schedule->isEmpty())
            <p class="p-5 text-subtle">No scheduled rates yet.</p>
        @else
            <table class="w-full min-w-[680px] text-left text-[15px]">
                <thead>
                    <tr class="border-b border-border text-sm text-faint">
                        <th class="px-4 py-3 font-medium">Platform Fee</th>
                        <th class="px-4 py-3 font-medium">Developer Share</th>
                        <th class="px-4 py-3 font-medium">Effective from</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Set by</th>
                        <th class="px-4 py-3 font-medium">Scheduled</th>
                        <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($schedule as $row)
                        @php
                            $status = $statuses[$row->id] ?? 'superseded';
                            $devPct = \App\Support\Money::sub('100.00', (string) $row->percentage);
                        @endphp
                        <tr class="border-b border-border last:border-0">
                            <td class="px-4 py-3 font-medium text-white">{{ number_format((float) $row->percentage, 2) }}%</td>
                            <td class="px-4 py-3 text-subtle">{{ number_format((float) $devPct, 2) }}%</td>
                            <td class="px-4 py-3 text-subtle">{{ $row->effective_from->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                @if ($status === 'active')
                                    <span class="inline-flex items-center rounded-full bg-[#30D158]/15 px-2.5 py-0.5 text-xs font-medium text-[#30D158]">Active</span>
                                @elseif ($status === 'scheduled')
                                    <span class="inline-flex items-center rounded-full bg-[#1D4ED8]/15 px-2.5 py-0.5 text-xs font-medium text-[#60A5FA]">Scheduled</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-white/5 px-2.5 py-0.5 text-xs font-medium text-white/50">Superseded</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-subtle">{{ $row->admin?->name ?? 'System' }}</td>
                            <td class="px-4 py-3 text-subtle">{{ $row->created_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                @if ($status === 'scheduled' && ($row->komisi_transaksis_count ?? 0) === 0)
                                    <form method="POST" action="{{ route('admin.commission.destroy', $row) }}" onsubmit="return confirm('Cancel this scheduled commission rate?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost px-3 py-1 text-xs text-danger">Cancel</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="mt-4">{{ $schedule->links() }}</div>

    <div class="mt-8 flex flex-wrap items-center justify-between gap-2">
        <h2 class="section-heading">Recent commission transactions</h2>
        <a href="{{ route('admin.reports.index', ['tab' => 'commission']) }}" class="text-sm font-medium text-[#60A5FA] hover:underline">View monthly studio report →</a>
    </div>
    <div class="card mt-3 overflow-x-auto" tabindex="0" role="region" aria-label="Recent commission transactions">
        @if ($recentSnapshots->isEmpty())
            <p class="p-5 text-subtle">No commission transactions recorded yet. Commission snapshots are created automatically when a checkout settles.</p>
        @else
            <table class="w-full min-w-[760px] text-left text-[15px]">
                <thead>
                    <tr class="border-b border-border text-sm text-faint">
                        <th class="px-4 py-3 font-medium">Order</th>
                        <th class="px-4 py-3 font-medium">Game / Studio</th>
                        <th class="px-4 py-3 font-medium">Gross</th>
                        <th class="px-4 py-3 font-medium">Rate</th>
                        <th class="px-4 py-3 font-medium">Platform Fee</th>
                        <th class="px-4 py-3 font-medium">Developer Net</th>
                        <th class="px-4 py-3 font-medium">Payout Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentSnapshots as $snap)
                        <tr class="border-b border-border last:border-0">
                            <td class="px-4 py-3 text-sm font-medium text-white">{{ $snap->transaksi?->order_id ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="block text-sm font-medium text-white">{{ $snap->transaksi?->iap?->name ?? $snap->transaksi?->game?->name ?? '—' }}</span>
                                <span class="block text-xs text-white/50">{{ $snap->transaksi?->game?->developer?->studio_name ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3">{{ \App\Support\Money::format($snap->transaksi?->total ?? 0) }}</td>
                            <td class="px-4 py-3 text-subtle">{{ number_format((float) $snap->percentage, 2) }}%</td>
                            <td class="px-4 py-3">{{ \App\Support\Money::format($snap->amount) }}</td>
                            <td class="px-4 py-3 font-medium text-white">{{ \App\Support\Money::format($snap->developer_amount) }}</td>
                            <td class="px-4 py-3">
                                @if ($snap->payout_id)
                                    <span class="inline-flex items-center rounded-full bg-[#30D158]/15 px-2.5 py-0.5 text-xs font-medium text-[#30D158]">Paid #{{ $snap->payout_id }}</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-400/15 px-2.5 py-0.5 text-xs font-medium text-amber-400">Unpaid</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <script>
        (function () {
            var scheduleForm = document.getElementById('commission-schedule-form');
            var scheduleSubmit = document.getElementById('commission-schedule-submit');
            if (scheduleForm && scheduleSubmit) {
                scheduleForm.addEventListener('submit', function () {
                    scheduleSubmit.disabled = true;
                });
            }

            var input = document.getElementById('commission-percentage');
            var preview = document.getElementById('commission-split-preview');
            if (!input || !preview) return;

            function formatIdr(amount) {
                return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
            }

            function updatePreview() {
                var val = parseFloat(input.value);
                if (isNaN(val)) {
                    val = {{ (float) $currentRate }};
                }
                val = Math.max(0, Math.min(50, val));
                var devPct = 100 - val;
                var platformRp = 100000 * (val / 100);
                var devRp = 100000 - platformRp;
                preview.textContent = 'Example on Rp 100.000 sale: Platform ' + formatIdr(platformRp) + ' (' + val.toFixed(2) + '%) · Developer ' + formatIdr(devRp) + ' (' + devPct.toFixed(2) + '%)';
            }

            input.addEventListener('input', updatePreview);
            updatePreview();
        })();
    </script>
</x-portal-layout>
