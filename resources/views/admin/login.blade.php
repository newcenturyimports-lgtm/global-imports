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
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full rounded-lg border-sand focus:border-brand-green focus:ring-brand-green/30 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Password</label>
                <input type="password" name="password" required
                       class="w-full rounded-lg border-sand focus:border-brand-green focus:ring-brand-green/30 text-sm">
            </div>
            <button type="submit" class="btn-primary w-full !px-4">Log in</button>
        </form>
    </div>

</body>
</html>
