<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Iap;
use App\Models\IapOwnership;
use App\Models\Library;
use App\Models\Post;
use App\Models\User;
use App\Models\Wishlist;
use App\Support\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_requires_auth(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_profile_shows_stats_and_library(): void // SRS 4.1
    {
        $user = User::factory()->create();
        $game = Game::factory()->published()->create(['name' => 'Kuntilanak Mansion']);
        Library::factory()->create(['user_id' => $user->id, 'game_id' => $game->id]);
        Wishlist::factory()->create(['user_id' => $user->id]);
        IapOwnership::factory()->create(['user_id' => $user->id, 'iap_id' => Iap::factory()->for($game)]);

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('Kuntilanak Mansion')
            ->assertSeeInOrder(['Assets', 'Slots', 'Stats']);
    }

    public function test_showcase_toggle_controls_profile_main_section(): void // SRS 4.1
    {
        $user = User::factory()->create();
        $library = Library::factory()->create(['user_id' => $user->id, 'is_showcased' => true]);
        $this->actingAs($user)->post("/profile/showcase/{$library->id}");
        $this->assertFalse($library->fresh()->is_showcased);
    }

    public function test_user_cannot_toggle_anothers_library(): void
    {
        $library = Library::factory()->create();
        $this->actingAs(User::factory()->create())->post("/profile/showcase/{$library->id}")->assertForbidden();
    }

    public function test_profile_update_name_and_password(): void // SRS 3.1.1.3
    {
        $user = User::factory()->create(['name' => 'Old Name']);
        $this->actingAs($user)->put('/profile', ['name' => 'New Name'])
            ->assertRedirect(route('profile.show'));
        $this->assertSame('New Name', $user->fresh()->name);

        $this->actingAs($user)->put('/profile', [
            'name' => 'New Name',
            'current_password' => 'password',
            'password' => 'new-secret-1',
            'password_confirmation' => 'new-secret-1',
        ]);
        $this->assertTrue(auth()->attempt(['email' => $user->email, 'password' => 'new-secret-1']));
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from('/profile')->put('/profile', [
            'name' => $user->name,
            'password' => 'new-secret-1',
            'password_confirmation' => 'new-secret-1',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_avatar_upload_stores_on_public_disk(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user)->put('/profile', [
            'name' => $user->name,
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ])->assertRedirect(route('profile.show'));

        $path = $user->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_profile_displays_email_showcase_toggle_and_owned_iaps(): void
    {
        $user = User::factory()->create(['email' => 'player@example.com']);
        $game = Game::factory()->published()->create(['name' => 'Nusantara Hero']);
        $library = Library::factory()->create(['user_id' => $user->id, 'game_id' => $game->id, 'is_showcased' => true]);
        $iap = Iap::factory()->for($game)->create(['name' => 'Golden Keris']);
        IapOwnership::factory()->create(['user_id' => $user->id, 'iap_id' => $iap->id]);

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('player@example.com')
            ->assertSee('Featured Showcase')
            ->assertSee('Showcased')
            ->assertSee("/profile/showcase/{$library->id}", false)
            ->assertSee('Owned In-App Purchases')
            ->assertSee('Golden Keris');

        $library->update(['is_showcased' => false]);

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertDontSee('Featured Showcase')
            ->assertSee('Pin to Showcase');
    }

    public function test_browser_name_only_update_succeeds_with_empty_password_inputs(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);

        $this->actingAs($user)
            ->from('/profile')
            ->put('/profile', [
                'name' => 'Updated Browser Name',
                'password' => '',
                'password_confirmation' => '',
                'current_password' => '',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Profile updated.');

        $this->assertSame('Updated Browser Name', $user->fresh()->name);
    }

    public function test_browser_avatar_update_ignores_autofilled_current_password_and_renders_avatar_everywhere(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['name' => 'Avatar Gamer']);
        Post::factory()->for($user)->create(['body' => 'Testing avatar post']);

        $this->actingAs($user)
            ->from('/profile')
            ->put('/profile', [
                'name' => 'Avatar Gamer',
                'avatar' => UploadedFile::fake()->image('avatar.png', 200, 200),
                'password' => '',
                'password_confirmation' => '',
                'current_password' => 'stale-autofill-password',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasNoErrors();

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->avatar_path);
        Storage::disk('public')->assertExists($fresh->avatar_path);
        $avatarUrl = Media::url($fresh->avatar_path);

        $this->actingAs($fresh)->get('/profile')->assertOk()->assertSee($avatarUrl, false);
        $this->actingAs($fresh)->get('/')->assertOk()->assertSee($avatarUrl, false);
        $this->actingAs($fresh)->get('/community')->assertOk()->assertSee($avatarUrl, false);
        $this->assertStringContainsString($avatarUrl, view('components.app-layout', ['slot' => ''])->render());
    }

    public function test_browser_password_change_updates_hash_and_rejects_old_password(): void
    {
        $user = User::factory()->create(['name' => 'Pw Gamer']);

        $this->actingAs($user)
            ->from('/profile')
            ->put('/profile', [
                'name' => 'Pw Gamer',
                'current_password' => 'password',
                'password' => 'new-secret-99',
                'password_confirmation' => 'new-secret-99',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('new-secret-99', $fresh->password));
        $this->assertFalse(Hash::check('password', $fresh->password));
        $this->assertSame(
            $fresh->getAuthPassword(),
            session('password_hash_web'),
        );
    }

    public function test_invalid_password_change_redirects_to_settings_fragment_and_keeps_old_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->put('/profile', [
                'name' => $user->name,
                'current_password' => 'wrong-pass',
                'password' => 'new-secret-99',
                'password_confirmation' => 'new-secret-99',
            ])
            ->assertRedirect(route('profile.show').'#settings')
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/profile', [
                'name' => $user->name,
                'current_password' => '',
                'password' => 'new-secret-99',
                'password_confirmation' => 'new-secret-99',
            ])
            ->assertRedirect(route('profile.show').'#settings')
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/profile', [
                'name' => $user->name,
                'current_password' => 'password',
                'password' => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertRedirect(route('profile.show').'#settings')
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_separated_profile_and_password_forms_work_independently(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['name' => 'Kevin']);

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('id="profile-settings-form"', false)
            ->assertSee('id="profile-password-form"', false)
            ->assertSee('name="_profile_section" value="profile"', false)
            ->assertSee('name="_profile_section" value="password"', false);

        // Section 1: Edit profile updates name + avatar without touching password
        $this->actingAs($user)
            ->from('/profile')
            ->put('/profile', [
                '_profile_section' => 'profile',
                'name' => 'Kevin Updated',
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Profile updated.');

        $fresh = $user->fresh();
        $this->assertSame('Kevin Updated', $fresh->name);
        $this->assertNotNull($fresh->avatar_path);
        $this->assertTrue(Hash::check('password', $fresh->password));

        // Section 2: Change password updates password without requiring name
        $this->actingAs($fresh)
            ->from('/profile')
            ->put('/profile', [
                '_profile_section' => 'password',
                'current_password' => 'password',
                'password' => 'new-secret-88',
                'password_confirmation' => 'new-secret-88',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Password updated.');

        $afterPw = $fresh->fresh();
        $this->assertSame('Kevin Updated', $afterPw->name);
        $this->assertTrue(Hash::check('new-secret-88', $afterPw->password));

        // Validation error on password section redirects to #change-password
        $this->actingAs($afterPw)
            ->from('/profile')
            ->put('/profile', [
                '_profile_section' => 'password',
                'current_password' => 'wrong-password',
                'password' => 'another-secret-99',
                'password_confirmation' => 'another-secret-99',
            ])
            ->assertRedirect(route('profile.show').'#change-password')
            ->assertSessionHasErrors('current_password');
    }
}
