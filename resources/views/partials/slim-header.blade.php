@php $active = $active ?? 'profile'; @endphp
<header class="bg-[#161822]">
    <div class="mx-auto flex h-14 max-w-[1510px] items-center justify-between gap-3 px-4 md:h-20 md:px-12">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="GPlayNation home">
            <x-logo class="h-7 w-auto md:h-8" />
        </a>

        <nav class="flex items-center gap-2 overflow-x-auto md:gap-12">
            <a href="{{ route('store.index') }}" class="whitespace-nowrap rounded-full px-3 py-2 text-[15px] font-medium backdrop-blur-md transition md:px-4 md:text-[21px] {{ $active === 'store' ? 'text-white hover:bg-white/10' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">Store</a>
            <a href="{{ route('community.index') }}" class="whitespace-nowrap rounded-full px-3 py-2 text-[15px] font-medium backdrop-blur-md transition md:px-4 md:text-[21px] {{ $active === 'community' ? 'text-white hover:bg-white/10' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">Community</a>
            <a href="{{ route('profile.show') }}" class="whitespace-nowrap rounded-full px-3 py-2 text-[15px] font-medium backdrop-blur-md transition md:px-4 md:text-[21px] {{ $active === 'profile' ? 'text-white hover:bg-white/10' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">Profile</a>
        </nav>

        <div class="shrink-0">
            @auth
                <details class="relative">
                    <summary class="flex h-10 cursor-pointer list-none items-center gap-2 rounded-full border border-white/10 bg-white/10 px-2.5 md:px-4 [&::-webkit-details-marker]:hidden">
                        @if (auth()->user()->avatar_path)
                            <img src="{{ \App\Support\Media::url(auth()->user()->avatar_path) }}" alt="{{ auth()->user()->name }}" class="h-7 w-7 rounded-full object-cover">
                        @else
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-accent text-xs font-semibold">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        @endif
                        <span class="hidden max-w-[120px] truncate text-[14px] font-medium md:inline">{{ auth()->user()->name }}</span>
                    </summary>
                    <div class="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-xl border border-border bg-bg shadow-lg">
                        <a href="{{ route('transactions.index') }}" class="flex items-center gap-3 px-4 py-2.5 text-[15px] hover:bg-elevated">Transactions</a>
                        @if (auth()->user()->isVerifiedDeveloper())
                            <a href="{{ route('dev.dashboard') }}" class="flex items-center gap-3 px-4 py-2.5 text-[15px] hover:bg-elevated">Developer portal</a>
                        @endif
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-2.5 text-[15px] hover:bg-elevated">Admin panel</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-[15px] text-danger hover:bg-elevated">Log out</button>
                        </form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}" class="flex h-10 items-center rounded-full border border-white/10 bg-white/10 px-4 text-[14px] font-medium transition hover:bg-white/20">Sign In</a>
            @endauth
        </div>
    </div>
</header>
