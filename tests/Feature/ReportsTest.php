<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\KomisiTransaksi;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function settledAt(Game $game, string $total, string $paidAt, string $status = 'success'): Transaksi
    {
        $trx = Transaksi::factory()->create(['game_id' => $game->id, 'total' => $total, 'status' => $status]);
        if ($status === 'success') {
            Pembayaran::factory()->create(['transaksi_id' => $trx->id, 'paid_at' => $paidAt]);
            KomisiTransaksi::factory()->create([
                'transaksi_id' => $trx->id,
                'amount' => Money::percent($total, '20'),
                'developer_amount' => Money::percent($total, '80'),
            ]);
        }

        return $trx;
    }

    public function test_month_filter_includes_boundaries(): void // Review Focus 4 — SRS 3.1.5.3
    {
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->published()->create();
        $this->settledAt($game, '10000.00', '2026-03-01 00:00:00');
        $this->settledAt($game, '20000.00', '2026-03-31 23:59:59');
        $this->settledAt($game, '40000.00', '2026-04-01 00:00:00');

        $this->actingAs($admin)->get('/admin/reports?tab=transactions&month=2026-03')
            ->assertSee('Rp 30.000')
            ->assertDontSee('Rp 40.000');
    }

    public function test_transaction_report_filters_by_status(): void // SRS 3.1.5.3
    {
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->published()->create();
        $this->settledAt($game, '10000.00', now()->toDateTimeString());
        Transaksi::factory()->failed()->create(['game_id' => $game->id, 'total' => '99000.00']);

        $this->actingAs($admin)->get('/admin/reports?tab=transactions&status=failed')
            ->assertSee('Rp 99.000')
            ->assertDontSee('Rp 10.000');
    }

    public function test_commission_report_groups_by_developer(): void // SRS 3.1.5.4
    {
        $admin = User::factory()->admin()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $game = Game::factory()->for($dev->developer)->published()->create();
        $this->settledAt($game, '100000.00', now()->toDateTimeString());

        $this->actingAs($admin)->get('/admin/reports?tab=commission&month='.now()->format('Y-m'))
            ->assertSee($dev->developer->studio_name)
            ->assertSee('Rp 20.000')
            ->assertSee('Rp 80.000');
    }

    public function test_empty_report_state(): void // SRS 3.1.5.3 alternate
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/reports?tab=transactions&month=2020-01')
            ->assertSee('No transactions found');
    }

    public function test_admin_transaction_report_supports_search_and_updates_total(): void // TC-PL-010
    {
        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->create(['name' => 'Andi Buyer', 'email' => 'andi.buyer@example.com']);
        $other = User::factory()->create(['name' => 'Other User']);
        $game = Game::factory()->published()->create(['name' => 'Nusantara Quest']);

        $match = Transaksi::factory()->create([
            'order_id' => 'GPN-20260301-MATCH1',
            'user_id' => $buyer->id,
            'game_id' => $game->id,
            'total' => '55000.00',
            'status' => 'success',
        ]);
        Pembayaran::factory()->create(['transaksi_id' => $match->id, 'paid_at' => '2026-03-10 10:00:00']);

        $miss = Transaksi::factory()->create([
            'order_id' => 'GPN-20260301-OTHER2',
            'user_id' => $other->id,
            'game_id' => $game->id,
            'total' => '88000.00',
            'status' => 'success',
        ]);
        Pembayaran::factory()->create(['transaksi_id' => $miss->id, 'paid_at' => '2026-03-10 10:00:00']);

        $this->actingAs($admin)->get('/admin/reports?tab=transactions&q=MATCH1')
            ->assertOk()
            ->assertSee('GPN-20260301-MATCH1')
            ->assertSee('Rp 55.000')
            ->assertDontSee('GPN-20260301-OTHER2')
            ->assertDontSee('Rp 88.000');

        $this->actingAs($admin)->get('/admin/reports?tab=transactions&q=Andi%20Buyer')
            ->assertOk()
            ->assertSee('GPN-20260301-MATCH1')
            ->assertDontSee('GPN-20260301-OTHER2');
    }

    public function test_admin_can_export_transactions_and_commission_csv(): void // TC-PL-008
    {
        $admin = User::factory()->admin()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $game = Game::factory()->for($dev->developer)->published()->create();
        $trx = $this->settledAt($game, '100000.00', '2026-03-15 12:00:00');

        $txExport = $this->actingAs($admin)->get('/admin/reports/export?tab=transactions&month=2026-03')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString($trx->order_id, $txExport->streamedContent());

        $commExport = $this->actingAs($admin)->get('/admin/reports/export?tab=commission&month=2026-03')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $commCsv = $commExport->streamedContent();
        $this->assertStringContainsString($dev->developer->studio_name, $commCsv);
        $this->assertStringContainsString('20000.00', $commCsv);
    }
}
