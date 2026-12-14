<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Enums\UserStatus;
use App\Models\Game;
use App\Models\Iap;
use App\Models\Komisi;
use App\Models\Library;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\CommissionService;
use App\Support\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class TestCaseAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_access_matrix_and_no_store_cache_headers(): void // TC-MG-018
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $pendingDev = User::factory()->developer()->create();
        $rejectedDev = User::factory()->developer()->create(['status' => UserStatus::Rejected, 'rejection_reason' => 'Incomplete']);
        $verifiedDev = User::factory()->verifiedDeveloper()->create();

        $devRoutes = ['/dev', '/dev/games', '/dev/games/create', '/dev/sales', '/dev/payouts'];
        $adminRoutes = ['/admin', '/admin/commission', '/admin/payouts', '/admin/reports'];

        foreach ($devRoutes as $uri) {
            auth()->logout();
            $this->get($uri)->assertRedirect(route('login'));
            $this->actingAs($user)->get($uri)->assertForbidden();
            $this->actingAs($admin)->get($uri)->assertForbidden();
            $this->actingAs($pendingDev)->get($uri)->assertForbidden();
            $this->actingAs($rejectedDev)->get($uri)->assertForbidden();

            $res = $this->actingAs($verifiedDev)->get($uri)->assertOk();
            $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
            $this->assertSame('no-cache', $res->headers->get('Pragma'));
        }

        auth()->logout();
        $this->post('/dev/games', [])->assertRedirect(route('login'));
        $this->actingAs($user)->post('/dev/games', [])->assertForbidden();
        $this->actingAs($admin)->post('/dev/games', [])->assertForbidden();
        $this->actingAs($pendingDev)->post('/dev/games', [])->assertForbidden();
        $this->actingAs($rejectedDev)->post('/dev/games', [])->assertForbidden();

        foreach ($adminRoutes as $uri) {
            auth()->logout();
            $this->get($uri)->assertRedirect(route('login'));
            $this->actingAs($user)->get($uri)->assertForbidden();
            $this->actingAs($verifiedDev)->get($uri)->assertForbidden();

            $res = $this->actingAs($admin)->get($uri)->assertOk();
            $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        }
    }

    public function test_login_ignores_unauthorized_intended_url_but_keeps_authorized_intended_url(): void // TC-MG-018
    {
        $user = User::factory()->create();
        $dev = User::factory()->verifiedDeveloper()->create();

        // Guest hits /dev/games/create -> redirected to /login with url.intended=/dev/games/create
        $this->get('/dev/games/create')->assertRedirect(route('login'));
        // User logging in must NOT be sent to /dev/games/create (403); lands on home instead
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'));
        auth()->logout();

        // Guest hits /admin/commission -> dev logs in -> lands on /dev instead of 403
        $this->get('/admin/commission')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $dev->email, 'password' => 'password'])
            ->assertRedirect('/dev');
        auth()->logout();

        // Guest hits /dev/games/create -> verified developer logs in -> goes to /dev/games/create
        $this->get('/dev/games/create')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $dev->email, 'password' => 'password'])
            ->assertRedirect('http://localhost/dev/games/create');
    }

    public function test_seeded_pocong_runner_has_active_iap_and_screenshots(): void // TC-MG-005
    {
        Storage::fake('public');
        Artisan::call('db:seed');

        $game = Game::where('slug', 'pocong-runner')->firstOrFail();
        $this->assertGreaterThanOrEqual(1, $game->iaps()->active()->count());
        $this->assertGreaterThanOrEqual(1, $game->screenshots()->count());

        $this->get('/store/pocong-runner')
            ->assertOk()
            ->assertSee('In-app purchases')
            ->assertSee('Buy');
    }

    public function test_price_only_update_with_crlf_description_keeps_published_and_sales_count_settled_only(): void // TC-MG-024
    {
        $dev = User::factory()->verifiedDeveloper()->create();
        $game = Game::factory()->for($dev->developer)->published()->create([
            'description' => "Line one\nLine two",
            'price' => '45000.00',
        ]);

        // Pending and failed transactions must not inflate developer sales count
        Transaksi::factory()->create(['game_id' => $game->id]);
        Transaksi::factory()->failed()->create(['game_id' => $game->id]);
        Transaksi::factory()->success()->create(['game_id' => $game->id]);

        $this->actingAs($dev)->put("/dev/games/{$game->id}", [
            'name' => $game->name,
            'description' => "Line one\r\nLine two",
            'genre' => $game->genre,
            'price' => '55000',
        ])->assertRedirect(route('dev.games.index'))->assertSessionHas('success', 'Game updated.');

        $fresh = $game->fresh();
        $this->assertSame(GameStatus::Published, $fresh->status);
        $this->assertSame('55000.00', $fresh->price);
        $this->assertSame("Line one\nLine two", $fresh->description);

        $this->actingAs($dev)->get('/dev/games')
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['units'] === 1);
    }

    public function test_invalid_iap_update_does_not_leak_errors_or_old_values_to_game_form(): void // TC-MG-032
    {
        $dev = User::factory()->verifiedDeveloper()->create();
        $game = Game::factory()->for($dev->developer)->published()->create([
            'name' => 'Original Game Title',
            'price' => '45000.00',
        ]);
        $iap = Iap::factory()->for($game)->create([
            'name' => '1000 Coins',
            'price' => '15000.00',
        ]);

        $response = $this->actingAs($dev)
            ->from("/dev/games/{$game->id}/edit")
            ->followingRedirects()
            ->put("/dev/iaps/{$iap->id}", [
                '_iap_form' => 'edit-'.$iap->id,
                'name' => '',
                'price' => '-1000',
                'type' => 'currency',
                'is_active' => '1',
            ]);

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('value="Original Game Title"', $html);
        $this->assertStringContainsString('value="45000.00"', $html);
        $this->assertSame('15000.00', $iap->fresh()->price);
    }

    public function test_iap_settlement_result_shows_lihat_game_and_final_gateway_redirects(): void // TC-TP-004
    {
        $user = User::factory()->create();
        $game = Game::factory()->published()->create(['name' => 'Keris of Majapahit', 'slug' => 'keris-of-majapahit']);
        $iap = Iap::factory()->for($game)->create(['name' => 'Paket Keris #1', 'price' => '15000.00']);
        Library::factory()->create(['user_id' => $user->id, 'game_id' => $game->id]);

        $this->actingAs($user)->post("/checkout/iap/{$iap->id}")->assertRedirect();
        $trx = Transaksi::sole();

        $this->actingAs($user)->post("/gateway/{$trx->order_id}/complete", [
            'method' => 'e_wallet',
            'outcome' => 'settlement',
        ])->assertRedirect(route('checkout.result', $trx->order_id));

        $this->actingAs($user)->get(route('checkout.result', $trx->order_id))
            ->assertOk()
            ->assertSee('PEMBAYARAN BERHASIL')
            ->assertSee('Lihat Game')
            ->assertSee(route('store.show', $game->slug), false)
            ->assertDontSee('Coba Lagi');

        // Re-opening gateway or pay on a settled transaction redirects straight to result
        $this->actingAs($user)->get(route('gateway.show', $trx->order_id))
            ->assertRedirect(route('checkout.result', $trx->order_id));
        $this->actingAs($user)->post(route('checkout.pay', $trx->order_id), ['agreement' => 'on'])
            ->assertRedirect(route('checkout.result', $trx->order_id));

        // Unpublished game IAP cannot be checked out by non-owner
        $hiddenGame = Game::factory()->create(['status' => GameStatus::PendingReview]);
        $hiddenIap = Iap::factory()->for($hiddenGame)->create();
        $this->actingAs($user)->post("/checkout/iap/{$hiddenIap->id}")->assertNotFound();
    }

    public function test_transaction_history_preserves_status_filter_on_pagination(): void // TC-TP-009
    {
        $user = User::factory()->create();
        Transaksi::factory()->count(18)->failed()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get('/transactions?status=failed')
            ->assertOk()
            ->assertSee('status=failed&amp;page=2', false);
    }

    public function test_game_upload_validation_boundaries(): void // TC-MG-013..017
    {
        Storage::fake('public');
        $dev = User::factory()->verifiedDeveloper()->create();

        // Missing required fields (TC-MG-013) + client-side size guard markup (TC-MG-015/016)
        $this->actingAs($dev)->get('/dev/games/create')
            ->assertOk()
            ->assertSee('cover-client-error')
            ->assertSee('screenshots-client-error')
            ->assertSee('file-client-error');

        $this->actingAs($dev)->from('/dev/games/create')->post('/dev/games', [])
            ->assertSessionHasErrors(['name', 'description', 'genre', 'price', 'cover', 'file']);

        $valid = [
            'name' => 'Test Game',
            'description' => 'Valid description',
            'genre' => 'Horror',
            'price' => '75000',
            'cover' => UploadedFile::fake()->image('cover.jpg', 1280, 720),
            'file' => UploadedFile::fake()->create('game.zip', 512, 'application/zip'),
        ];

        // Bad installer extension .exe (TC-MG-014)
        $this->actingAs($dev)->from('/dev/games/create')
            ->post('/dev/games', array_merge($valid, [
                'file' => UploadedFile::fake()->create('setup.exe', 100),
            ]))
            ->assertSessionHasErrors('file');

        // Bad cover extension .gif & >2MB (TC-MG-016)
        $this->actingAs($dev)->from('/dev/games/create')
            ->post('/dev/games', array_merge($valid, [
                'cover' => UploadedFile::fake()->image('cover.gif'),
            ]))
            ->assertSessionHasErrors('cover');

        $this->actingAs($dev)->from('/dev/games/create')
            ->post('/dev/games', array_merge($valid, [
                'cover' => UploadedFile::fake()->create('big-cover.jpg', 3000, 'image/jpeg'),
            ]))
            ->assertSessionHasErrors('cover');

        // Price out of bounds (TC-MG-017)
        $this->actingAs($dev)->from('/dev/games/create')
            ->post('/dev/games', array_merge($valid, ['price' => '-5000']))
            ->assertSessionHasErrors('price');

        $this->actingAs($dev)->from('/dev/games/create')
            ->post('/dev/games', array_merge($valid, ['price' => '1000000000']))
            ->assertSessionHasErrors('price');
    }

    public function test_commission_validation_boundaries_and_future_scheduling(): void // TC-AK-009..012
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->from('/admin/commission')->post('/admin/commission', [
            'percentage' => '',
            'effective_from' => '',
        ])->assertSessionHasErrors(['percentage', 'effective_from']);

        $this->actingAs($admin)->from('/admin/commission')->post('/admin/commission', [
            'percentage' => '-1',
            'effective_from' => today()->toDateString(),
        ])->assertSessionHasErrors('percentage');

        $this->actingAs($admin)->from('/admin/commission')->post('/admin/commission', [
            'percentage' => '50.01',
            'effective_from' => today()->toDateString(),
        ])->assertSessionHasErrors('percentage');

        $this->actingAs($admin)->post('/admin/commission', [
            'percentage' => '15.50',
            'effective_from' => today()->addWeek()->toDateString(),
        ])->assertRedirect();

        $this->assertSame(1, Komisi::count());
        $this->assertSame('20.00', app(CommissionService::class)->percentageFor(now()));
        $this->assertSame('15.50', app(CommissionService::class)->percentageFor(now()->addWeek()));
    }

    public function test_supabase_download_handles_400_not_found_and_self_heals_seeded_installers(): void
    {
        config([
            'gpn.media_disk' => 'supabase',
            'filesystems.disks.supabase.url' => 'https://project.supabase.co',
            'filesystems.disks.supabase.key' => 'sb_secret_testing_key',
            'filesystems.disks.supabase.bucket' => 'gplaynation',
            'filesystems.disks.supabase.installers_bucket' => 'gplaynation-installers',
        ]);

        Http::fake([
            'https://project.supabase.co/storage/v1/object/sign/gplaynation-installers/installers/hantu-laut.zip' => Http::sequence()
                ->push(['statusCode' => '404', 'error' => 'not_found', 'message' => 'Object not found', 'code' => 'NoSuchKey'], 400)
                ->push(['signedURL' => '/object/sign/gplaynation-installers/installers/hantu-laut.zip?token=signed-ok'], 200),
            'https://project.supabase.co/storage/v1/object/gplaynation-installers/installers/hantu-laut.zip' => Http::response(['Key' => 'installers/hantu-laut.zip'], 200),
            'https://project.supabase.co/storage/v1/object/sign/gplaynation-installers/installers/custom-uploaded-missing-hash.zip' => Http::response(
                ['statusCode' => '404', 'error' => 'not_found', 'message' => 'Object not found', 'code' => 'NoSuchKey'],
                400,
            ),
        ]);

        $user = User::factory()->create();
        $seededFree = Game::factory()->published()->free()->create([
            'name' => 'Hantu Laut',
            'slug' => 'hantu-laut',
            'file_path' => 'installers/hantu-laut.zip',
        ]);

        $response = $this->actingAs($user)->get("/games/{$seededFree->slug}/download");
        $response->assertRedirect();
        $this->assertStringContainsString(
            'https://project.supabase.co/storage/v1/object/sign/gplaynation-installers/installers/hantu-laut.zip?token=signed-ok',
            (string) $response->headers->get('Location')
        );
        $this->assertStringContainsString('download=hantu-laut-installer.zip', (string) $response->headers->get('Location'));

        Http::assertSent(fn ($request) => $request->url() === 'https://project.supabase.co/storage/v1/object/gplaynation-installers/installers/hantu-laut.zip');

        $customMissing = Game::factory()->published()->free()->create([
            'name' => 'Custom Missing',
            'slug' => 'custom-missing',
            'file_path' => 'installers/custom-uploaded-missing-hash.zip',
        ]);

        $this->actingAs($user)->get("/games/{$customMissing->slug}/download")->assertNotFound();

        config(['filesystems.disks.supabase.key' => 'sb_publishable_wrong_key']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sb_secret_*');
        Media::put('avatars/test.jpg', 'img');
    }
}
