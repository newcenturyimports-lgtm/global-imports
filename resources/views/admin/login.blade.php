<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin login — Global Market</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream text-ink font-sans antialiased flex items-center justify-center p-6">

    <div class="w-full max-w-sm">
        <h1 class="font-display text-2xl text-ink mb-6 text-center">Global Market Admin</h1>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-brand-red/10 ring-1 ring-brand-red/30 text-brand-red-dark px-4 py-3 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="bg-white ring-1 ring-sand rounded-2xl p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required autofocus
                       autocomplete="username" autocapitalize="none" spellcheck="false"
                       class="w-full rounded-lg border-sand focus:border-brand-green focus:ring-brand-green/30 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Password</label>
                <div class="relative" x-data="{ visible: false }">
                    <input :type="visible ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password"
                           class="w-full rounded-lg border-sand focus:border-brand-green focus:ring-brand-green/30 text-sm pr-11">
                    <button type="button" @click="visible = ! visible"
                            :aria-label="visible ? 'Hide password' : 'Show password'" aria-label="Show password"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-soft hover:text-ink">
                        <svg x-show="! visible" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.04 12.32a1 1 0 0 1 0-.64C3.42 7.51 7.36 4.5 12 4.5c4.64 0 8.57 3 9.96 7.18a1 1 0 0 1 0 .64C20.58 16.49 16.64 19.5 12 19.5c-4.64 0-8.57-3-9.96-7.18Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                        <svg x-show="visible" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.22A10.48 10.48 0 0 0 1.93 12C3.23 16.34 7.24 19.5 12 19.5c.99 0 1.95-.14 2.86-.4M6.23 6.23A10.45 10.45 0 0 1 12 4.5c4.76 0 8.77 3.16 10.07 7.5a10.52 10.52 0 0 1-4.29 5.77M6.23 6.23 3 3m3.23 3.23 3.65 3.65m7.89 7.89L21 21m-3.23-3.23-3.65-3.65m0 0a3 3 0 1 0-4.24-4.24m4.24 4.24L9.88 9.88"/>
                        </svg>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn-primary w-full !px-4">Log in</button>
        </form>
    </div>

</body>
</html>
