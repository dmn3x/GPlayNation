<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $user->name }} · GPlayNation</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-bg text-fg font-sans antialiased">
    @include('partials.slim-header', ['active' => 'profile'])

    <section class="relative overflow-hidden bg-gradient-to-b from-[#1D4ED8]/10 via-[#0F0F10] to-[#0F0F10] px-4 pb-8 pt-10 md:px-12">
        <div class="absolute left-1/2 top-0 h-[145px] w-[1200px] -translate-x-1/2 rounded-full bg-[#1D4ED8]/10 blur-[150px]"></div>
        <div class="relative mx-auto flex max-w-[1510px] flex-col items-center text-center">
            @if ($user->avatar_path)
                <img src="{{ \App\Support\Media::url($user->avatar_path) }}" alt="{{ $user->name }}" class="h-20 w-20 rounded-full border-2 border-[#161618] bg-[#222224] object-cover shadow-lg">
            @else
                <span class="flex h-20 w-20 items-center justify-center rounded-full border-2 border-[#161618] bg-[#222224] text-2xl font-semibold shadow-lg">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            @endif
            <h1 class="mt-4 text-[20px] font-semibold leading-[28px] text-white">{{ $user->name }}</h1>
            <p class="mt-1 text-[13px] text-white/50">{{ $user->email }}</p>

            <div class="mt-4 flex items-center justify-center gap-4">
                <div>
                    <p class="text-[14px] font-semibold text-white">{{ $user->libraries->count() }}</p>
                    <p class="text-[12px] text-white/60">Assets</p>
                </div>
                <div>
                    <p class="text-[14px] font-semibold text-white">{{ $user->iapOwnerships->count() }}</p>
                    <p class="text-[12px] text-white/60">Slots</p>
                </div>
                <div>
                    <p class="text-[14px] font-semibold text-white">{{ $user->wishlists->count() }}</p>
                    <p class="text-[12px] text-white/60">Stats</p>
                </div>
            </div>
        </div>
    </section>

    <nav class="border-b border-[#222224] overflow-x-auto">
        <div class="mx-auto flex max-w-[1510px] justify-start gap-2 px-4 md:justify-center md:gap-6 md:px-12">
            <a href="#library" class="whitespace-nowrap border-b-2 border-white px-2 py-4 text-[14px] font-medium text-white md:px-1">My Library</a>
            <a href="#purchased" class="whitespace-nowrap px-2 py-4 text-[14px] font-medium text-white/50 transition hover:text-white md:px-1">Purchased</a>
            <a href="#wishlist" class="whitespace-nowrap px-2 py-4 text-[14px] font-medium text-white/50 transition hover:text-white md:px-1">Wishlist</a>
            @if (auth()->user()->isVerifiedDeveloper())
                <a href="{{ route('dev.dashboard') }}" class="whitespace-nowrap px-2 py-4 text-[14px] font-medium text-white/50 transition hover:text-white md:px-1">Developer Dashboard</a>
            @endif
            <a href="#settings" class="whitespace-nowrap px-2 py-4 text-[14px] font-medium text-white/50 transition hover:text-white md:px-1">Settings</a>
        </div>
    </nav>

    <main class="mx-auto max-w-[1510px] px-4 py-6 md:px-12 md:py-8">
        @if ($showcased->isNotEmpty())
            <section id="showcase" class="mb-10 scroll-mt-24">
                <div class="mb-5 flex items-center justify-between gap-2">
                    <h2 class="text-[14px] font-medium text-white">Featured Showcase</h2>
                    <span class="text-[12px] text-white/50">{{ $showcased->count() }} pinned</span>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($showcased as $featured)
                        @if ($featured->game)
                            <div class="card flex items-center gap-4 p-4">
                                <a href="{{ route('store.show', $featured->game->slug) }}" class="h-16 w-24 shrink-0 overflow-hidden rounded-xl bg-elevated">
                                    <img src="{{ \App\Support\Media::url($featured->game->cover_path) }}" alt="{{ $featured->game->name }} cover" class="h-full w-full object-cover">
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('store.show', $featured->game->slug) }}" class="block truncate text-[14px] font-semibold text-white hover:underline">{{ $featured->game->name }}</a>
                                    <p class="mt-0.5 text-[12px] text-white/50">{{ $featured->game->genre }}</p>
                                    <div class="mt-2 flex items-center gap-3 text-[12px]">
                                        <a href="{{ route('store.show', $featured->game->slug) }}" class="font-medium text-[#60A5FA] hover:underline">View</a>
                                        <a href="{{ route('games.download', $featured->game->slug) }}" class="font-medium text-white/70 hover:text-white">Download</a>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        <section id="library" class="scroll-mt-24">
            <h2 class="mb-5 text-[14px] font-medium text-white">My Library</h2>
            @if ($user->libraries->isEmpty())
                <div class="flex flex-col items-center gap-3 rounded-2xl border border-[#27282A] bg-[#161618] px-8 py-16 text-center">
                    <x-icon name="gamepad" class="h-10 w-10 text-white/30" />
                    <p class="text-[15px] text-white/60">You don't own any games yet.</p>
                    <a href="{{ route('store.index') }}" class="rounded-xl bg-[#1D4ED8] px-5 py-2.5 text-[15px] font-medium">Browse the store</a>
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                    @foreach ($user->libraries as $library)
                        @if ($library->game)
                            <div class="group relative h-[280px] overflow-hidden rounded-2xl border border-[#222224] bg-[#161618] transition hover:border-[#303034] sm:h-[410px]">
                                <a href="{{ route('store.show', $library->game->slug) }}" class="absolute inset-0 block">
                                    <img src="{{ \App\Support\Media::url($library->game->cover_path) }}" alt="{{ $library->game->name }} cover" class="absolute inset-0 h-full w-full object-cover opacity-70 transition duration-300 group-hover:scale-[1.02]">
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#0F0F10] via-transparent to-transparent"></div>
                                    <div class="pointer-events-none absolute inset-x-4 bottom-4 pr-24">
                                        <h3 class="truncate text-[14px] font-semibold text-white">{{ $library->game->name }}</h3>
                                        <p class="mt-0.5 text-[10px] text-white/60">{{ (($library->id * 37) % 60) + 2 }} hours</p>
                                    </div>
                                </a>
                                <form method="POST" action="{{ route('profile.showcase', $library) }}" class="absolute right-3 top-3 z-10">
                                    @csrf
                                    <button type="submit" aria-pressed="{{ $library->is_showcased ? 'true' : 'false' }}" @class([
                                        'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-medium backdrop-blur-md transition',
                                        'border-[#1D4ED8] bg-[#1D4ED8]/80 text-white hover:bg-[#1D4ED8]' => $library->is_showcased,
                                        'border-white/15 bg-black/60 text-white/80 hover:bg-black/80 hover:text-white' => ! $library->is_showcased,
                                    ])>
                                        <x-icon name="star" class="h-3.5 w-3.5" />
                                        {{ $library->is_showcased ? 'Showcased' : 'Pin to Showcase' }}
                                    </button>
                                </form>
                                <a href="{{ route('games.download', $library->game->slug) }}" class="absolute bottom-4 right-4 z-10 rounded-xl border border-white/15 bg-black/70 px-3 py-1.5 text-[11px] font-medium text-white backdrop-blur-md transition hover:border-[#1D4ED8] hover:bg-[#1D4ED8]">
                                    Download
                                </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>

        <section id="purchased" class="mt-10 scroll-mt-24">
            <h2 class="mb-5 text-[14px] font-medium text-white">Purchased</h2>
            <div class="rounded-2xl border border-[#27282A] bg-[#161618] px-6 py-8">
                <p class="text-center text-[15px] text-white/60">View your receipts and downloads in <a href="{{ route('transactions.index') }}" class="text-[#60A5FA] hover:underline">Transactions</a>.</p>
                @if ($user->iapOwnerships->isNotEmpty())
                    <div class="mt-6 border-t border-[#222224] pt-5">
                        <h3 class="mb-3 text-[13px] font-semibold uppercase tracking-wide text-white/50">Owned In-App Purchases</h3>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($user->iapOwnerships as $own)
                                @if ($own->iap)
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-[#222224] bg-[#0F0F10] px-4 py-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-[14px] font-medium text-white">{{ $own->iap->name }}</p>
                                            <p class="truncate text-[12px] text-white/50">{{ $own->iap->game?->name ?? 'Game' }}</p>
                                        </div>
                                        <span class="shrink-0 rounded-full bg-[#1D4ED8]/15 px-2.5 py-0.5 text-[11px] font-medium text-[#60A5FA]">{{ ucfirst($own->iap->type->value) }}</span>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <section id="wishlist" class="mt-10 scroll-mt-24">
            <h2 class="mb-5 text-[14px] font-medium text-white">Wishlist</h2>
            @if ($user->wishlists->isEmpty())
                <p class="text-[15px] text-white/60">No wishlisted games yet.</p>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5">
                    @foreach ($user->wishlists as $wishlist)
                        <x-game-card :game="$wishlist->game" />
                    @endforeach
                </div>
            @endif
        </section>

        @php
            $isPasswordError = old('_profile_section') === 'password'
                || ($errors->hasAny(['current_password', 'password']) && ! $errors->hasAny(['name', 'avatar']));
            $isProfileError = ! $isPasswordError && $errors->any();
        @endphp

        <section id="settings" class="mt-10 scroll-mt-24">
            <h2 class="mb-5 text-[14px] font-medium text-white">Settings</h2>
            <div class="space-y-4">
                <details id="profile-settings-details" @if ($isProfileError) open @endif class="group rounded-2xl border border-[#27282A] bg-[#161618] p-5">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 text-[15px] font-medium [&::-webkit-details-marker]:hidden">
                        <span>
                            <span class="group-open:hidden">Edit profile</span>
                            <span class="hidden group-open:inline">Close</span>
                        </span>
                        <span class="text-xs font-normal text-white/50">Update your display name and avatar</span>
                    </summary>
                    <form id="profile-settings-form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" aria-label="Edit profile" class="mt-4 grid gap-4 sm:grid-cols-2">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_profile_section" value="profile">
                        @if ($isProfileError)
                            <div id="profile-settings-errors" role="alert" tabindex="-1" class="rounded-xl border border-[#E7000B]/50 bg-[#E7000B]/10 p-4 text-sm text-white sm:col-span-2">
                                <p class="font-semibold text-[#FF6467]">Please fix the following before saving:</p>
                                <ul class="mt-1.5 list-disc space-y-1 pl-5 text-white/80">
                                    @foreach ($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="sm:col-span-2">
                            <label for="name" class="mb-2 block text-sm font-medium text-white/60">Display name</label>
                            <input id="name" name="name" value="{{ old('_profile_section') === 'password' ? $user->name : old('name', $user->name) }}" autocomplete="name" maxlength="100" aria-invalid="@error('name') true @else false @enderror" @error('name') aria-describedby="name-error" @enderror class="w-full rounded-[10px] border border-[#222224] bg-[#222224] px-4 py-2.5 text-[16px] focus:border-[#1D4ED8] focus:outline-none" required>
                            @error('name')<p id="name-error" class="mt-1 text-sm text-[#E7000B]">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="avatar" class="mb-2 block text-sm font-medium text-white/60">Avatar <span class="text-white/40">(JPG/PNG, max 2 MB)</span></label>
                            <div class="flex flex-wrap items-center gap-4">
                                <img id="avatar-preview"
                                     src="{{ $user->avatar_path ? \App\Support\Media::url($user->avatar_path) : '' }}"
                                     data-initial-src="{{ $user->avatar_path ? \App\Support\Media::url($user->avatar_path) : '' }}"
                                     alt="{{ $user->name }} avatar preview"
                                     class="{{ $user->avatar_path ? '' : 'hidden ' }}h-14 w-14 shrink-0 rounded-full border border-[#27282A] bg-[#222224] object-cover">
                                <span id="avatar-preview-fallback" class="{{ $user->avatar_path ? 'hidden ' : 'flex ' }}h-14 w-14 shrink-0 items-center justify-center rounded-full border border-[#27282A] bg-[#222224] text-lg font-semibold text-white">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <input id="avatar" name="avatar" type="file" accept="image/*" aria-invalid="@error('avatar') true @else false @enderror" aria-describedby="avatar-help @error('avatar') avatar-error @enderror" class="min-w-0 flex-1 rounded-[10px] border border-[#222224] bg-[#222224] px-4 py-2.5 text-sm">
                            </div>
                            <p id="avatar-help" class="mt-1 text-xs text-white/40">Photos are automatically resized to 512×512 so uploads stay well under the 2 MB / Vercel 4.5 MB limit.</p>
                            <p id="avatar-client-error" role="alert" class="mt-1 hidden text-sm text-[#E7000B]"></p>
                            @error('avatar')<p id="avatar-error" class="mt-1 text-sm text-[#E7000B]">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex flex-wrap items-center gap-3 sm:col-span-2">
                            <button type="submit" id="profile-settings-submit" class="rounded-xl bg-[#1D4ED8] px-5 py-2.5 text-[16px] font-medium transition hover:brightness-110 disabled:pointer-events-none disabled:opacity-50">Save changes</button>
                            <button type="button" id="profile-settings-cancel" class="rounded-xl border border-[#27282A] bg-[#222224] px-5 py-2.5 text-[16px] font-medium text-white/80 transition hover:text-white">Cancel</button>
                        </div>
                    </form>
                </details>

                <div id="change-password" class="scroll-mt-24">
                    <details id="profile-password-details" @if ($isPasswordError) open @endif class="group rounded-2xl border border-[#27282A] bg-[#161618] p-5">
                        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 text-[15px] font-medium [&::-webkit-details-marker]:hidden">
                            <span>
                                <span class="group-open:hidden">Change password</span>
                                <span class="hidden group-open:inline">Close</span>
                            </span>
                            <span class="text-xs font-normal text-white/50">Requires your current password</span>
                        </summary>
                        <form id="profile-password-form" method="POST" action="{{ route('profile.update') }}" aria-label="Change password" class="mt-4 grid gap-4 sm:grid-cols-2">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_profile_section" value="password">
                            @if ($isPasswordError)
                                <div id="profile-password-errors" role="alert" tabindex="-1" class="rounded-xl border border-[#E7000B]/50 bg-[#E7000B]/10 p-4 text-sm text-white sm:col-span-2">
                                    <p class="font-semibold text-[#FF6467]">Could not update password:</p>
                                    <ul class="mt-1.5 list-disc space-y-1 pl-5 text-white/80">
                                        @foreach ($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <div class="sm:col-span-2">
                                <label for="current_password" class="mb-2 block text-sm font-medium text-white/60">Current password</label>
                                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" aria-invalid="@error('current_password') true @else false @enderror" @error('current_password') aria-describedby="current-password-error" @enderror class="w-full rounded-[10px] border border-[#222224] bg-[#222224] px-4 py-2.5 text-[16px] focus:border-[#1D4ED8] focus:outline-none">
                                @error('current_password')<p id="current-password-error" class="mt-1 text-sm text-[#E7000B]">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="password" class="mb-2 block text-sm font-medium text-white/60">New password <span class="text-white/40">(min. 8 characters)</span></label>
                                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-invalid="@error('password') true @else false @enderror" @error('password') aria-describedby="password-error" @enderror class="w-full rounded-[10px] border border-[#222224] bg-[#222224] px-4 py-2.5 text-[16px] focus:border-[#1D4ED8] focus:outline-none">
                                @error('password')<p id="password-error" class="mt-1 text-sm text-[#E7000B]">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="password_confirmation" class="mb-2 block text-sm font-medium text-white/60">Confirm new password</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-[10px] border border-[#222224] bg-[#222224] px-4 py-2.5 text-[16px] focus:border-[#1D4ED8] focus:outline-none">
                            </div>
                            <div class="flex flex-wrap items-center gap-3 sm:col-span-2">
                                <button type="submit" id="profile-password-submit" class="rounded-xl bg-[#1D4ED8] px-5 py-2.5 text-[16px] font-medium transition hover:brightness-110 disabled:pointer-events-none disabled:opacity-50">Update password</button>
                                <button type="button" id="profile-password-cancel" class="rounded-xl border border-[#27282A] bg-[#222224] px-5 py-2.5 text-[16px] font-medium text-white/80 transition hover:text-white">Cancel</button>
                            </div>
                        </form>
                    </details>
                </div>
            </div>
        </section>
    </main>
    @if ($errors->any())
        <div class="fixed bottom-6 right-6 z-50 flex flex-col gap-2" role="status">
            <div data-toast class="card flex items-center gap-3 !rounded-xl border-danger/60 px-4 py-3">
                <x-icon name="alert" class="h-5 w-5 text-danger" />
                <span>{{ $errors->first() }}</span>
                <button type="button" onclick="this.closest('[data-toast]').remove()" aria-label="Dismiss"><x-icon name="x" class="h-4 w-4 text-subtle" /></button>
            </div>
        </div>
    @endif
    <script>
        (function () {
            var details = document.getElementById('profile-settings-details');
            var form = document.getElementById('profile-settings-form');
            var submitBtn = document.getElementById('profile-settings-submit');
            var cancelBtn = document.getElementById('profile-settings-cancel');
            var avatarInput = document.getElementById('avatar');
            var avatarPreview = document.getElementById('avatar-preview');
            var avatarFallback = document.getElementById('avatar-preview-fallback');
            var avatarHelp = document.getElementById('avatar-help');
            var avatarClientError = document.getElementById('avatar-client-error');
            var errorBox = document.getElementById('profile-settings-errors');

            var pwDetails = document.getElementById('profile-password-details');
            var pwForm = document.getElementById('profile-password-form');
            var pwSubmitBtn = document.getElementById('profile-password-submit');
            var pwCancelBtn = document.getElementById('profile-password-cancel');
            var pwErrorBox = document.getElementById('profile-password-errors');

            var objectUrl = null;
            var maxBytes = 2 * 1024 * 1024;
            var defaultHelp = avatarHelp ? avatarHelp.textContent : '';
            var avatarHasError = false;
            var optimizing = false;

            function openSettings() {
                if (details) details.open = true;
            }

            function openPassword() {
                if (pwDetails) pwDetails.open = true;
            }

            if (window.location.hash === '#settings') {
                openSettings();
            } else if (window.location.hash === '#change-password') {
                openPassword();
            }

            document.querySelectorAll('a[href="#settings"]').forEach(function (link) {
                link.addEventListener('click', openSettings);
            });

            if (errorBox) {
                openSettings();
                errorBox.focus({ preventScroll: false });
            } else if (pwErrorBox) {
                openPassword();
                pwErrorBox.focus({ preventScroll: false });
            }

            function showClientError(msg) {
                avatarHasError = Boolean(msg);
                if (avatarClientError) {
                    avatarClientError.textContent = msg || '';
                    avatarClientError.classList.toggle('hidden', !msg);
                }
            }

            function resetPreview() {
                showClientError('');
                if (avatarHelp) avatarHelp.textContent = defaultHelp;
                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }
                if (!avatarPreview) return;
                var initial = avatarPreview.getAttribute('data-initial-src') || '';
                if (initial) {
                    avatarPreview.src = initial;
                    avatarPreview.classList.remove('hidden');
                    if (avatarFallback) {
                        avatarFallback.classList.add('hidden');
                        avatarFallback.classList.remove('flex');
                    }
                } else {
                    avatarPreview.removeAttribute('src');
                    avatarPreview.classList.add('hidden');
                    if (avatarFallback) {
                        avatarFallback.classList.remove('hidden');
                        avatarFallback.classList.add('flex');
                    }
                }
            }

            function setPreviewUrl(url) {
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = url;
                avatarPreview.src = url;
                avatarPreview.classList.remove('hidden');
                if (avatarFallback) {
                    avatarFallback.classList.add('hidden');
                    avatarFallback.classList.remove('flex');
                }
            }

            function compressImage(file) {
                return new Promise(function (resolve, reject) {
                    var img = new Image();
                    var tempUrl = URL.createObjectURL(file);
                    img.onload = function () {
                        URL.revokeObjectURL(tempUrl);
                        var w = img.naturalWidth || img.width;
                        var h = img.naturalHeight || img.height;
                        var maxDim = 512;
                        if (w <= maxDim && h <= maxDim && file.size <= 300 * 1024) {
                            resolve(file);
                            return;
                        }
                        var scale = Math.min(1, maxDim / Math.max(w, h));
                        var targetW = Math.max(1, Math.round(w * scale));
                        var targetH = Math.max(1, Math.round(h * scale));
                        var canvas = document.createElement('canvas');
                        canvas.width = targetW;
                        canvas.height = targetH;
                        var ctx = canvas.getContext('2d');
                        if (!ctx) {
                            resolve(file);
                            return;
                        }
                        ctx.drawImage(img, 0, 0, targetW, targetH);
                        canvas.toBlob(function (blob) {
                            if (!blob) {
                                resolve(file);
                                return;
                            }
                            if (blob.size > 1500 * 1024) {
                                canvas.toBlob(function (smaller) {
                                    var chosen = smaller || blob;
                                    resolve(new File([chosen], 'avatar.jpg', { type: 'image/jpeg' }));
                                }, 'image/jpeg', 0.7);
                                return;
                            }
                            resolve(new File([blob], 'avatar.jpg', { type: 'image/jpeg' }));
                        }, 'image/jpeg', 0.85);
                    };
                    img.onerror = function () {
                        URL.revokeObjectURL(tempUrl);
                        reject(new Error('invalid-image'));
                    };
                    img.src = tempUrl;
                });
            }

            if (avatarInput && avatarPreview) {
                avatarInput.addEventListener('change', function () {
                    var file = avatarInput.files && avatarInput.files[0];
                    if (!file) {
                        resetPreview();
                        return;
                    }
                    showClientError('');
                    setPreviewUrl(URL.createObjectURL(file));

                    if (!file.type || !file.type.startsWith('image/')) {
                        showClientError('Please select a valid image file (JPG, PNG, or WebP).');
                        return;
                    }

                    optimizing = true;
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Optimizing image…';
                    }

                    compressImage(file).then(function (result) {
                        if (result !== file && typeof DataTransfer !== 'undefined') {
                            var dt = new DataTransfer();
                            dt.items.add(result);
                            avatarInput.files = dt.files;
                            setPreviewUrl(URL.createObjectURL(result));
                        }
                        if (result.size > maxBytes) {
                            showClientError('Image exceeds the 2 MB limit. Please choose a smaller JPG or PNG image.');
                        } else if (avatarHelp) {
                            var kb = Math.max(1, Math.round(result.size / 1024));
                            avatarHelp.textContent = 'Ready to upload (' + kb + ' KB).';
                        }
                    }).catch(function () {
                        if (file.size > maxBytes) {
                            showClientError('Image exceeds the 2 MB limit. Please choose a smaller JPG or PNG image.');
                        }
                    }).finally(function () {
                        optimizing = false;
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Save changes';
                        }
                    });
                });
            }

            if (form) {
                form.addEventListener('submit', function (event) {
                    if (optimizing || avatarHasError) {
                        event.preventDefault();
                        return;
                    }
                    var file = avatarInput && avatarInput.files && avatarInput.files[0];
                    if (file && file.size > maxBytes) {
                        event.preventDefault();
                        showClientError('Image exceeds the 2 MB limit. Please choose a smaller JPG or PNG image.');
                        return;
                    }
                    if (submitBtn) {
                        submitBtn.disabled = true;
                    }
                });
            }

            if (details && form && cancelBtn) {
                cancelBtn.addEventListener('click', function () {
                    form.reset();
                    resetPreview();
                    details.open = false;
                });
            }

            if (pwForm) {
                pwForm.addEventListener('submit', function () {
                    if (pwSubmitBtn) {
                        pwSubmitBtn.disabled = true;
                    }
                });
            }

            if (pwDetails && pwForm && pwCancelBtn) {
                pwCancelBtn.addEventListener('click', function () {
                    pwForm.reset();
                    pwDetails.open = false;
                });
            }
        })();
    </script>
    <x-toasts />
</body>
</html>
