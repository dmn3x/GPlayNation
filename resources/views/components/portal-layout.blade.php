@props(['title' => null, 'section' => 'developer'])
@php
    $nav = $section === 'admin'
        ? [['admin.dashboard', 'Dashboard', 'chart'], ['admin.verification.index', 'Verification', 'check'], ['admin.moderation.index', 'Moderation', 'shield'], ['admin.commission.index', 'Commission', 'wallet'], ['admin.payouts.index', 'Payouts', 'banknote'], ['admin.reports.index', 'Reports', 'document']]
        : [['dev.dashboard', 'Dashboard', 'chart'], ['dev.games.index', 'Games', 'gamepad'], ['dev.sales.index', 'Sales', 'banknote'], ['dev.promotion.index', 'Promotion', 'tag'], ['dev.tags.index', 'Tags', 'tags'], ['dev.payouts.index', 'Payouts', 'wallet'], ['dev.settings.edit', 'Settings', 'cog']];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "$title · GPlayNation" : 'GPlayNation' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div class="border-b border-border bg-raised px-4 py-3 md:hidden">
        <div class="mb-2.5 flex items-center justify-between gap-2">
            <a href="{{ route('home') }}" class="flex items-center gap-2"><x-logo class="h-7 w-auto" /><span class="font-semibold">GPlayNation</span></a>
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1 rounded-lg border border-border px-2.5 py-1.5 text-xs font-medium text-subtle transition hover:text-fg"><x-icon name="chevron-left" class="h-3.5 w-3.5" /> Back</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button aria-label="Log out" class="rounded-lg p-2 text-subtle transition hover:bg-accent/10 hover:text-fg"><x-icon name="logout" class="h-5 w-5" /></button>
                </form>
            </div>
        </div>
        <nav aria-label="{{ $section === 'admin' ? 'Admin navigation' : 'Developer navigation' }}" class="flex flex-wrap gap-1.5">
            @foreach ($nav as [$route, $label, $icon])
                @if (Route::has($route))
                <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif @class(['whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-medium transition text-subtle hover:bg-accent/10 hover:text-fg', 'bg-accent/15 !text-fg' => request()->routeIs($route)])>{{ $label }}</a>
                @endif
            @endforeach
        </nav>
    </div>
    <div class="flex min-h-screen">
        <aside class="hidden w-[208px] shrink-0 flex-col border-r border-border bg-raised p-4 md:sticky md:top-0 md:flex md:h-dvh md:overflow-y-auto">
            <a href="{{ route('home') }}" class="mb-6 flex items-center gap-2 px-2"><x-logo class="h-8 w-auto" /><span class="font-semibold">GPlayNation</span></a>
            <p class="mb-2 px-2 text-xs font-bold text-white/50">{{ $section === 'admin' ? 'ADMIN TOOLS' : 'DEVELOPER TOOLS' }}</p>
            <nav aria-label="{{ $section === 'admin' ? 'Admin navigation' : 'Developer navigation' }}" class="flex flex-col gap-1">
                @foreach ($nav as [$route, $label, $icon])
                    @if (Route::has($route))
                    <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif @class(['flex h-[38px] items-center gap-3 rounded-lg px-3 py-2 text-[16.2px] font-medium transition text-subtle hover:bg-white/5 hover:text-fg', 'bg-accent/10 !text-fg' => request()->routeIs($route)])>
                        <x-icon :name="$icon" class="h-5 w-5" /> {{ $label }}
                    </a>
                    @endif
                @endforeach
            </nav>
            <div class="mt-auto space-y-1 border-t border-border pt-4">
                <a href="{{ route('home') }}" class="flex h-[38px] items-center gap-3 rounded-xl px-3 py-2 text-[16.2px] font-medium text-subtle transition hover:bg-white/5 hover:text-fg"><x-icon name="chevron-left" class="h-5 w-5" /> Back</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-[16.2px] font-medium text-subtle transition hover:bg-accent/10 hover:text-fg"><x-icon name="logout" class="h-5 w-5" /> Log out</button>
                </form>
            </div>
        </aside>
        <main class="min-w-0 flex-1 p-4 md:p-10">
            {{ $slot }}
        </main>
    </div>
    <x-toasts />
</body>
</html>
