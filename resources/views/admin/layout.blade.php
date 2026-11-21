<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — Global Market</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream text-ink font-sans antialiased">

    <div class="flex min-h-screen">
        <aside class="w-56 shrink-0 bg-brand-green-deep text-cream/90 flex flex-col">
            <div class="px-5 py-5 font-display text-xl text-white">Admin</div>
            <nav class="flex-1 px-3 space-y-1 text-sm">
                <a href="{{ route('admin.products.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.products.*') ? 'bg-white/10 text-white' : '' }}">Products</a>
                <a href="{{ route('admin.brands.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.brands.*') ? 'bg-white/10 text-white' : '' }}">Brands</a>
                <a href="{{ route('admin.categories.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10 {{ request()->routeIs('admin.categories.*') ? 'bg-white/10 text-white' : '' }}">Categories</a>
            </nav>
            <div class="px-3 pb-5">
                <a href="{{ route('home') }}" class="block rounded-lg px-3 py-2 text-xs text-cream/60 hover:text-cream" target="_blank">View site →</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="w-full text-left rounded-lg px-3 py-2 text-sm hover:bg-white/10">Log out</button>
                </form>
            </div>
        </aside>

        <main class="flex-1 min-w-0">
            <div class="max-w-5xl mx-auto px-6 py-8">
                @if(session('status'))
                    <div class="mb-6 rounded-xl bg-brand-green/10 ring-1 ring-brand-green/30 text-brand-green-dark px-4 py-3 text-sm">
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

</body>
</html>
