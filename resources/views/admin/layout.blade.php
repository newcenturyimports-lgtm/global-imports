@php($owner = auth()->user()?->isOwner())
@php($toHandle = \App\Models\Order::toHandle()->count())
@php($openInquiries = $owner ? \App\Models\Inquiry::whereNull('handled_at')->count() : 0)
@php($recentErrors = $owner ? \App\Models\SiteEvent::where('level', 'error')->where('created_at', '>=', now()->subDay())->count() : 0)
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — Global Market</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-cream text-ink font-sans antialiased" x-data="{ navOpen: false }">

    {{-- Mobile top bar --}}
    <div class="lg:hidden sticky top-0 z-40 flex items-center justify-between bg-brand-green-deep text-white px-4 py-3">
        <span class="font-display text-lg">Admin</span>
        <button @click="navOpen = true" class="p-2 -mr-2" aria-label="Open menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>

    <div class="flex min-h-screen">
        {{-- Desktop sidebar --}}
        <aside class="hidden lg:flex lg:w-56 shrink-0 bg-brand-green-deep text-cream/90 flex-col">
            <div class="px-5 py-5 font-display text-xl text-white">Admin</div>
            <nav class="flex-1 px-3 space-y-1 text-sm">
                <a href="{{ route('admin.orders.index') }}" class="rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.orders.*') ? 'bg-white/10 text-white' : '' }} flex items-center justify-between">Orders @if($toHandle)<span class="rounded-full bg-brand-red text-white text-xs font-semibold px-2 py-0.5" title="Paid orders waiting to be packed or sent">{{ $toHandle }}</span>@endif</a>
                @if($owner)
                <a href="{{ route('admin.inquiries.index') }}" class="rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.inquiries.*') ? 'bg-white/10 text-white' : '' }} flex items-center justify-between">Quote requests @if($openInquiries)<span class="rounded-full bg-brand-red text-white text-xs font-semibold px-2 py-0.5">{{ $openInquiries }}</span>@endif</a>
                <a href="{{ route('admin.activity.index') }}" class="rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.activity.*') ? 'bg-white/10 text-white' : '' }} flex items-center justify-between">Activity @if($recentErrors)<span class="rounded-full bg-brand-red text-white text-xs font-semibold px-2 py-0.5" title="Errors in the last 24 hours">{{ $recentErrors }}</span>@endif</a>
                <a href="{{ route('admin.products.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.products.*') ? 'bg-white/10 text-white' : '' }}">Products</a>
                <a href="{{ route('admin.photos.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.photos.*') ? 'bg-white/10 text-white' : '' }}">Photo studio</a>
                <a href="{{ route('admin.brands.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.brands.*') ? 'bg-white/10 text-white' : '' }}">Brands</a>
                <a href="{{ route('admin.categories.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.categories.*') ? 'bg-white/10 text-white' : '' }}">Categories</a>
                <a href="{{ route('admin.staff.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.staff.*') ? 'bg-white/10 text-white' : '' }}">Staff</a>
                @endif
            </nav>
            <div class="px-3 pb-5">
                <a href="{{ route('home') }}" class="block rounded-lg px-3 py-2 text-xs text-cream/60 hover:text-cream" target="_blank">View site →</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="w-full text-left rounded-lg px-3 py-2 text-sm hover:bg-white/10">Log out</button>
                </form>
            </div>
        </aside>

        {{-- Mobile drawer --}}
        <div x-show="navOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-ink/50" x-transition.opacity @click="navOpen = false"></div>
            <div class="absolute inset-y-0 left-0 w-64 max-w-[80%] bg-brand-green-deep text-cream/90 flex flex-col shadow-xl"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="-translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="-translate-x-full">
                <div class="flex items-center justify-between px-5 py-5">
                    <span class="font-display text-xl text-white">Admin</span>
                    <button @click="navOpen = false" class="text-cream/70" aria-label="Close menu">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="6" y1="18" x2="18" y2="6"/></svg>
                    </button>
                </div>
                <nav class="flex-1 px-3 space-y-1 text-sm">
                    <a href="{{ route('admin.orders.index') }}" class="rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.orders.*') ? 'bg-white/10 text-white' : '' }} flex items-center justify-between">Orders @if($toHandle)<span class="rounded-full bg-brand-red text-white text-xs font-semibold px-2 py-0.5" title="Paid orders waiting to be packed or sent">{{ $toHandle }}</span>@endif</a>
                    @if($owner)
                    <a href="{{ route('admin.inquiries.index') }}" class="rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.inquiries.*') ? 'bg-white/10 text-white' : '' }} flex items-center justify-between">Quote requests @if($openInquiries)<span class="rounded-full bg-brand-red text-white text-xs font-semibold px-2 py-0.5">{{ $openInquiries }}</span>@endif</a>
                <a href="{{ route('admin.activity.index') }}" class="rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.activity.*') ? 'bg-white/10 text-white' : '' }} flex items-center justify-between">Activity @if($recentErrors)<span class="rounded-full bg-brand-red text-white text-xs font-semibold px-2 py-0.5" title="Errors in the last 24 hours">{{ $recentErrors }}</span>@endif</a>
                    <a href="{{ route('admin.products.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.products.*') ? 'bg-white/10 text-white' : '' }}">Products</a>
                    <a href="{{ route('admin.photos.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.photos.*') ? 'bg-white/10 text-white' : '' }}">Photo studio</a>
                    <a href="{{ route('admin.brands.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.brands.*') ? 'bg-white/10 text-white' : '' }}">Brands</a>
                    <a href="{{ route('admin.categories.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.categories.*') ? 'bg-white/10 text-white' : '' }}">Categories</a>
                    <a href="{{ route('admin.staff.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.staff.*') ? 'bg-white/10 text-white' : '' }}">Staff</a>
                    @endif
                </nav>
                <div class="px-3 pb-5">
                    <a href="{{ route('home') }}" class="block rounded-lg px-3 py-2 text-xs text-cream/60 hover:text-cream" target="_blank">View site →</a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="w-full text-left rounded-lg px-3 py-2 text-sm hover:bg-white/10">Log out</button>
                    </form>
                </div>
            </div>
        </div>

        <main class="flex-1 min-w-0">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
                @if(session('status'))
                    <div class="mb-6 rounded-xl bg-brand-green/10 ring-1 ring-brand-green/30 text-brand-green-dark px-4 py-3 text-sm">
                        {{ session('status') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="mb-6 rounded-xl bg-brand-red/10 ring-1 ring-brand-red/30 text-brand-red px-4 py-3 text-sm">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

</body>
</html>
