<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Enums\TransaksiStatus;
use App\Models\Game;
use App\Models\Post;
use App\Models\PostVote;
use App\Models\Tag;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Media;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GracefulFailureTest extends TestCase
{
    use RefreshDatabase;

    private function tinyPng(string $name = 'cover.png'): UploadedFile
    {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $bytes ?: '');
    }

    public function test_cancelled_status_renders_in_result_history_and_admin_reports(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $game = Game::factory()->published()->create(['name' => 'Desa Terlarang', 'price' => '50000.00']);

        $this->actingAs($user)->post("/checkout/game/{$game->id}")->assertRedirect();
        $trxCancel = Transaksi::sole();
        $this->actingAs($user)->post("/checkout/{$trxCancel->order_id}/cancel")
            ->assertRedirect(route('store.show', $game->slug));
        $this->assertSame(TransaksiStatus::Cancelled, $trxCancel->fresh()->status);

        $this->actingAs($user)->post("/checkout/game/{$game->id}")->assertRedirect();
        $trxGateway = Transaksi::whereKeyNot($trxCancel->id)->sole();
        $this->actingAs($user)->post("/gateway/{$trxGateway->order_id}/complete", [
            'method' => 'e_wallet',
            'outcome' => 'cancel',
        ])->assertRedirect(route('checkout.result', $trxGateway->order_id));
        $this->assertSame(TransaksiStatus::Cancelled, $trxGateway->fresh()->status);

        $this->actingAs($user)->get(route('checkout.result', $trxGateway->order_id))
            ->assertOk()
            ->assertSee('PESANAN DIBATALKAN');

        $this->actingAs($user)->get('/transactions?status=cancelled')
            ->assertOk()
            ->assertSee($trxGateway->order_id)
            ->assertSee('Dibatalkan');

        $this->actingAs($admin)->get('/admin/reports?tab=transactions&status=cancelled')
            ->assertOk()
            ->assertSee($trxGateway->order_id)
            ->assertSee('Dibatalkan');
    }

    public function test_invalid_get_query_parameters_fail_gracefully_without_500_or_redirect_loops(): void
    {
        $user = User::factory()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $admin = User::factory()->admin()->create();

        $this->get('/?q[]=evil')->assertOk();
        $this->get('/store?genre=bogus&price=bogus&sort=bogus&q[]=evil&tag[]=evil')->assertOk();

        $this->actingAs($user)->get('/transactions?status=bogus')
            ->assertOk()
            ->assertSee('Belum ada transaksi');
        $this->actingAs($user)->get('/transactions?status[]=evil')
            ->assertOk()
            ->assertSee('Belum ada transaksi');

        $this->actingAs($dev)->get('/dev/sales?month=invalid&game_id=abc')->assertOk();
        $this->actingAs($dev)->get('/dev/sales/export?month=invalid&game_id=abc&type=invalid')->assertOk();
        $this->actingAs($dev)->get('/dev/games?q[]=evil')->assertOk();

        $this->actingAs($admin)->get('/admin/reports?tab=bogus&month=2026-99&status=bogus&q[]=evil')->assertOk();
        $this->actingAs($admin)->get('/admin/reports/export?tab=bogus&month=bad&status=bad')->assertOk();
        $this->actingAs($admin)->get('/admin/moderation?tab=bogus&q[]=evil')->assertOk();
        $this->actingAs($admin)->get('/admin/verification?tab=bogus')->assertOk();
    }

    public function test_non_numeric_and_overflow_ids_do_not_500(): void
    {
        $user = User::factory()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->post('/checkout/game/abc')->assertNotFound();
        $this->actingAs($user)->post('/checkout/game/999999999999999999999')->assertNotFound();
        $this->actingAs($dev)->get('/dev/games/abc/edit')->assertNotFound();
        $this->actingAs($admin)->get('/admin/moderation/abc')->assertNotFound();
    }

    public function test_promotion_non_numeric_game_id_and_iap_overflow_price_fail_validation_gracefully(): void
    {
        $dev = User::factory()->verifiedDeveloper()->create();
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->for($dev->developer)->published()->create();

        $this->actingAs($dev)->from('/dev/promotion')->post('/dev/promotion', [
            'game_id' => 'abc',
            'discount_percent' => 10,
            'starts_at' => now()->toDateTimeString(),
            'ends_at' => now()->addDay()->toDateTimeString(),
        ])->assertSessionHasErrors('game_id');

        $this->actingAs($dev)->from("/dev/games/{$game->id}/edit")->post("/dev/games/{$game->id}/iaps", [
            'name' => 'Mega Bundle',
            'price' => '999999999999',
            'type' => 'currency',
        ])->assertSessionHasErrors('price');

        $this->actingAs($admin)->from('/admin/commission')->post('/admin/commission', [
            'percentage' => '15.00',
            'effective_from' => '999999-01-01',
        ])->assertSessionHasErrors('effective_from');
    }

    public function test_post_too_large_throttle_and_method_not_allowed_fail_gracefully(): void
    {
        $handler = $this->app->make(ExceptionHandler::class);

        $postReq = Request::create('/dev/games', 'POST');
        $postReq->headers->set('referer', url('/dev/games/create'));
        $tooLargeRes = $handler->render($postReq, new PostTooLargeException('Payload too large.'));
        $this->assertSame(302, $tooLargeRes->getStatusCode());

        $loginReq = Request::create('/login', 'POST', ['email' => 'user@gplaynation.test']);
        $loginReq->headers->set('referer', url('/login'));
        $throttleRes = $handler->render($loginReq, new ThrottleRequestsException('Too Many Attempts.', null, ['Retry-After' => '30']));
        $this->assertSame(302, $throttleRes->getStatusCode());

        $this->get('/logout')->assertRedirect(route('home'))->assertSessionHas('error');
        $this->get('/webhooks/payment')->assertStatus(405)->assertJson(['message' => 'Method not allowed.']);
    }

    public function test_supabase_storage_errors_fail_gracefully_instead_of_500(): void
    {
        config([
            'gpn.media_disk' => 'supabase',
            'filesystems.disks.supabase.url' => 'https://project.supabase.co',
            'filesystems.disks.supabase.key' => 'sb_secret_testing_key',
            'filesystems.disks.supabase.bucket' => 'gplaynation',
            'filesystems.disks.supabase.installers_bucket' => 'gplaynation-installers',
        ]);

        Http::fake([
            'https://project.supabase.co/*' => Http::response(['message' => 'Storage upstream down'], 500),
        ]);

        $admin = User::factory()->admin()->create();
        $dev = User::factory()->verifiedDeveloper()->create();
        $user = User::factory()->create();
        $game = Game::factory()->for($dev->developer)->published()->free()->create([
            'status' => GameStatus::Published,
            'file_path' => 'installers/test-game.zip',
        ]);

        $this->assertNull(Media::size('installers/test-game.zip'));
        $this->assertFalse(Media::exists('installers/test-game.zip'));
        $this->assertFalse(Media::delete('installers/test-game.zip'));

        $this->actingAs($admin)->get("/admin/moderation/{$game->id}")->assertOk();

        $this->actingAs($user)->get("/games/{$game->slug}/download")
            ->assertRedirect(route('store.show', $game->slug))
            ->assertSessionHas('error');

        $this->actingAs($dev)->from('/dev/games/create')->post('/dev/games', [
            'name' => 'Supabase Failure Game',
            'description' => 'Testing outage resilience.',
            'genre' => 'Action',
            'price' => '0',
            'cover' => $this->tinyPng(),
            'file' => UploadedFile::fake()->create('game.zip', 10, 'application/zip'),
        ])->assertRedirect('/dev/games/create')->assertSessionHasErrors('file')->assertSessionHas('error');

        $this->assertSame(1, Game::count());

        $this->actingAs($user)->from('/profile')->put('/profile', [
            'name' => $user->name,
            'avatar' => $this->tinyPng('avatar.png'),
        ])->assertRedirect(route('profile.show').'#settings')->assertSessionHasErrors('avatar')->assertSessionHas('error');
    }

    public function test_game_form_has_client_side_extension_and_vercel_payload_guards(): void
    {
        $dev = User::factory()->verifiedDeveloper()->create();

        $this->actingAs($dev)->get('/dev/games/create')
            ->assertOk()
            ->assertSee('data-max-request-bytes', false)
            ->assertSee('.zip', false)
            ->assertSee('.jpg', false)
            ->assertSee('The file field must be a file of type: zip, 7z, rar, gz.', false);
    }

    public function test_store_accordions_back_links_community_sort_and_admin_polish(): void
    {
        Tag::create(['name' => 'pixel-art']);
        $game = Game::factory()->published()->create(['name' => 'Nusantara Hero']);

        $this->get('/store')
            ->assertOk()
            ->assertSee('gpn-accordion', false)
            ->assertSee('<summary', false)
            ->assertSee('Categories', false)
            ->assertSee('Price', false)
            ->assertSee('Tags', false)
            ->assertSee('Back', false);

        $this->get('/store/'.$game->slug)
            ->assertOk()
            ->assertSee('Back to Store', false);

        $user = User::factory()->create();
        $lowPost = Post::factory()->create(['user_id' => $user->id, 'body' => 'Fresh #gamelokal post', 'hashtags' => ['gamelokal'], 'created_at' => now()]);
        $topPost = Post::factory()->create(['user_id' => $user->id, 'body' => 'Popular #gamelokal post', 'hashtags' => ['gamelokal'], 'created_at' => now()->subHour()]);
        PostVote::factory()->create(['post_id' => $topPost->id, 'value' => 1]);
        PostVote::factory()->create(['post_id' => $topPost->id, 'user_id' => User::factory()->create()->id, 'value' => 1]);
        PostVote::factory()->create(['post_id' => $lowPost->id, 'user_id' => $user->id, 'value' => -1]);

        $this->get('/community?tag=gamelokal')
            ->assertOk()
            ->assertSee('Clear filter', false)
            ->assertSeeInOrder(['Fresh #gamelokal post', 'Popular #gamelokal post']);

        $this->get('/community?sort=top')
            ->assertOk()
            ->assertSeeInOrder(['Popular #gamelokal post', 'Fresh #gamelokal post']);

        $admin = User::factory()->admin()->create();
        $activeDev = User::factory()->verifiedDeveloper()->create(['name' => 'Active Studio Owner']);

        $this->actingAs($admin)->get('/admin/verification?tab=active')
            ->assertOk()
            ->assertSee('Active Studio Owner', false);

        $this->actingAs($admin)->get('/admin/commission')
            ->assertOk()
            ->assertDontSee('komisi_transaksi', false);
    }
}
