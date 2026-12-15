<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Library;
use App\Support\Media;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    public function show(): View // SRS 4.1
    {
        $user = auth()->user()->load(['libraries.game', 'wishlists.game', 'iapOwnerships.iap.game']);

        return view('storefront.profile', [
            'user' => $user,
            'showcased' => $user->libraries->where('is_showcased', true),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse // SRS 3.1.1.3
    {
        $user = $request->user();
        $isPasswordSection = $request->input('_profile_section') === 'password';
        $data = [];

        if (! $isPasswordSection) {
            $data = $request->safe()->only(['name']);

            if ($request->hasFile('avatar')) {
                $oldAvatar = $user->avatar_path;
                try {
                    $data['avatar_path'] = Media::store($request->file('avatar'), 'avatars');
                } catch (RequestException|ConnectionException|RuntimeException $e) {
                    Log::error('Avatar upload storage failed', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);

                    return redirect(route('profile.show').'#settings')
                        ->withInput($request->except('password', 'password_confirmation', 'current_password'))
                        ->withErrors(['avatar' => 'Gagal mengunggah foto profil ke penyimpanan. Silakan coba lagi.'])
                        ->with('error', 'Gagal mengunggah avatar.');
                }
            }
        }

        $newPassword = $request->input('password');
        $passwordChanged = is_string($newPassword) && $newPassword !== '';

        if ($passwordChanged) {
            $data['password'] = $newPassword;
        }

        $user->update($data);

        if ($passwordChanged) {
            $driver = auth()->getDefaultDriver();
            $request->session()->put('password_hash_'.$driver, $user->getAuthPassword());
        }

        if (isset($oldAvatar) && $oldAvatar !== ($data['avatar_path'] ?? null)) {
            Media::delete($oldAvatar);
        }

        $message = match (true) {
            $isPasswordSection => 'Password updated.',
            $passwordChanged => 'Profile updated. Password changed.',
            default => 'Profile updated.',
        };

        return redirect()->route('profile.show')->with('success', $message);
    }

    public function showcase(Library $library): RedirectResponse // SRS 4.1
    {
        abort_unless($library->user_id === auth()->id(), 403);
        $library->update(['is_showcased' => ! $library->is_showcased]);

        return back()->with('success', 'Showcase updated.');
    }
}
