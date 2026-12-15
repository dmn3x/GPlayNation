<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Komisi;
use App\Models\KomisiTransaksi;
use App\Models\Payout;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\CommissionService;
use App\Services\PayoutService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommissionPayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_commission_schedule_is_append_only_and_effective_dated(): void // SRS 3.1.4.2
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/commission', ['percentage' => '15.5', 'effective_from' => today()->addWeek()->toDateString()])
            ->assertRedirect();
        $this->assertSame(1, Komisi::count());
        // Settlement today still falls back to default 20% since 15.5% isn't effective yet
        $this->assertSame('20.00', app(CommissionService::class)->percentageFor(now()));
        $this->assertSame('15.50', app(CommissionService::class)->percentageFor(now()->addMonth()));
    }

    public function test_payout_sums_unpaid_and_stamps_rows(): void // SRS 3.1.4.3
    {
        $admin = User::factory()->admin()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $game = Game::factory()->for($dev->developer)->published()->create();
        foreach (['100000.00', '50000.00'] as $total) {
            $trx = Transaksi::factory()->success()->create(['game_id' => $game->id, 'total' => $total]);
            KomisiTransaksi::factory()->create([
                'transaksi_id' => $trx->id,
                'amount' => Money::percent($total, '20'),
                'developer_amount' => Money::percent($total, '80'),
            ]);
        }

        $this->actingAs($admin)->post("/admin/payouts/{$dev->developer->id}")->assertRedirect();

        $payout = Payout::sole();
        $this->assertSame('150000.00', $payout->gross);
        $this->assertSame('30000.00', $payout->commission);
        $this->assertSame('120000.00', $payout->net);
        $this->assertSame(0, KomisiTransaksi::whereNull('payout_id')->count());
        $this->assertSame('0', app(PayoutService::class)->unpaidBalance($dev->developer));
    }

    public function test_empty_payout_shows_message(): void // SRS 3.1.4.3 alternate
    {
        $admin = User::factory()->admin()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $this->actingAs($admin)->post("/admin/payouts/{$dev->developer->id}")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(0, Payout::count());
    }

    public function test_payouts_page_lists_balances_per_developer(): void
    {
        $admin = User::factory()->admin()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $game = Game::factory()->for($dev->developer)->published()->create();
        $trx = Transaksi::factory()->success()->create(['game_id' => $game->id]);
        KomisiTransaksi::factory()->create(['transaksi_id' => $trx->id, 'developer_amount' => '64000.00']);

        $this->actingAs($admin)->get('/admin/payouts')
            ->assertSee($dev->developer->studio_name)
            ->assertSee('Rp 64.000');
    }

    public function test_commission_page_renders(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/commission')
            ->assertOk()
            ->assertSee('Current rate');
    }

    public function test_commission_page_shows_status_split_snapshots_and_allows_cancelling_future_schedule(): void
    {
        $admin = User::factory()->admin()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $game = Game::factory()->for($dev->developer)->published()->create(['name' => 'Garuda Strike']);

        $superseded = Komisi::factory()->create([
            'admin_id' => $admin->id,
            'percentage' => '25.00',
            'effective_from' => today()->subMonths(2),
        ]);
        $active = Komisi::factory()->create([
            'admin_id' => $admin->id,
            'percentage' => '15.00',
            'effective_from' => today()->subDay(),
        ]);
        $future = Komisi::factory()->create([
            'admin_id' => $admin->id,
            'percentage' => '10.00',
            'effective_from' => today()->addWeeks(2),
        ]);

        $trx = Transaksi::factory()->success()->create(['game_id' => $game->id, 'total' => '100000.00']);
        KomisiTransaksi::factory()->create([
            'transaksi_id' => $trx->id,
            'komisi_id' => $active->id,
            'percentage' => '15.00',
            'amount' => '15000.00',
            'developer_amount' => '85000.00',
        ]);

        $this->actingAs($admin)->get('/admin/commission')
            ->assertOk()
            ->assertSee('Current rate')
            ->assertSee('15.00%')
            ->assertSee('Developer 85.00%')
            ->assertSee('Active')
            ->assertSee('Scheduled')
            ->assertSee('Superseded')
            ->assertSee($trx->order_id)
            ->assertSee('Garuda Strike')
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 85.000')
            ->assertSee('Unpaid');

        // Active or already-used schedules cannot be deleted
        $this->actingAs($admin)->delete("/admin/commission/{$active->id}")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/commission/{$superseded->id}")->assertForbidden();

        // Future unused schedule can be cancelled
        $this->actingAs($admin)->delete("/admin/commission/{$future->id}")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('komisis', ['id' => $future->id]);
    }

    public function test_admin_and_developer_payout_pages_show_gross_commission_net_and_split(): void
    {
        $admin = User::factory()->admin()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $dev->developer->update(['payout_bank' => 'BCA', 'payout_account' => '1234567890']);
        Komisi::factory()->create(['admin_id' => $admin->id, 'percentage' => '20.00', 'effective_from' => today()->subWeek()]);

        $game = Game::factory()->for($dev->developer)->published()->create(['name' => 'Batik Heroes']);
        $trx = Transaksi::factory()->success()->create(['game_id' => $game->id, 'total' => '100000.00']);
        KomisiTransaksi::factory()->create([
            'transaksi_id' => $trx->id,
            'percentage' => '20.00',
            'amount' => Money::percent('100000.00', '20.00'),
            'developer_amount' => '80000.00',
        ]);

        $this->actingAs($admin)->get('/admin/payouts')
            ->assertOk()
            ->assertSee('Platform Fee')
            ->assertSee('Unpaid Net')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 20.000')
            ->assertSee('Rp 80.000');

        $this->actingAs($dev)->get('/dev/payouts')
            ->assertOk()
            ->assertSee('Developer 80.00%')
            ->assertSee('Platform fee 20.00%')
            ->assertSee('BCA')
            ->assertSee('1234567890')
            ->assertSee($trx->order_id)
            ->assertSee('Batik Heroes')
            ->assertSee('Rp 80.000');
    }

    public function test_duplicate_same_rate_and_date_is_deduplicated_while_revert_is_allowed(): void
    {
        $admin = User::factory()->admin()->create();
        $today = today()->toDateString();

        // First save 20% for today
        $this->actingAs($admin)->post('/admin/commission', [
            'percentage' => '20.00',
            'effective_from' => $today,
        ])->assertRedirect();
        $this->assertSame(1, Komisi::count());

        // Immediate duplicate 20% for today does NOT create a second row
        $this->actingAs($admin)->post('/admin/commission', [
            'percentage' => '20',
            'effective_from' => $today,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, Komisi::count());

        // Changing to 25% for today creates a new row and activates 25.00%
        $this->actingAs($admin)->post('/admin/commission', [
            'percentage' => '25.00',
            'effective_from' => $today,
        ])->assertRedirect();
        $this->assertSame(2, Komisi::count());
        $this->assertSame('25.00', app(CommissionService::class)->percentageFor(now()));

        // Reverting back to 20% after 25% IS allowed and makes 20.00% active again
        $this->actingAs($admin)->post('/admin/commission', [
            'percentage' => '20.00',
            'effective_from' => $today,
        ])->assertRedirect();
        $this->assertSame(3, Komisi::count());
        $this->assertSame('20.00', app(CommissionService::class)->percentageFor(now()));
    }
}
