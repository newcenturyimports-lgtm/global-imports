@extends('admin.layout')

@section('title', $user->exists ? 'Edit login' : 'Add a login')

@section('content')
    <a href="{{ route('admin.staff.index') }}" class="text-sm text-brand-green hover:underline">← Staff logins</a>
    <h1 class="mt-3 font-display text-2xl text-ink mb-6">{{ $user->exists ? 'Edit — '.$user->name : 'Add a login' }}</h1>

    <form method="POST" action="{{ $user->exists ? route('admin.staff.update', $user) : route('admin.staff.store') }}" autocomplete="off">
        @csrf
        @if($user->exists) @method('PUT') @endif

        <div class="bg-white ring-1 ring-sand rounded-xl p-6 space-y-5">
            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border-sand text-sm">
                    @error('name') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-lg border-sand text-sm">
                    <p class="text-xs text-ink-soft mt-1">Where their order emails go.</p>
                    @error('email') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Username (to log in)</label>
                    <input type="text" name="username" value="{{ old('username', $user->username) }}" required autocapitalize="none" spellcheck="false" class="w-full rounded-lg border-sand text-sm">
                    @error('username') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">{{ $user->exists ? 'New password (leave blank to keep)' : 'Password' }}</label>
                    <input type="password" name="password" {{ $user->exists ? '' : 'required' }} minlength="12" autocomplete="new-password" class="w-full rounded-lg border-sand text-sm">
                    <p class="text-xs text-ink-soft mt-1">At least 12 characters. Give it to them in person or by phone, not by email.</p>
                    @error('password') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <fieldset>
                <legend class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-2">Access</legend>
                @foreach([\App\Models\User::ORDERS => ['Orders only', 'Sees orders and handles them. Cannot change products, prices or logins.'], \App\Models\User::OWNER => ['Owner', 'Everything, including products, prices, quote requests, Activity and this Staff page.']] as $value => [$label, $hint])
                    <label class="flex gap-3 rounded-lg p-3 ring-1 ring-sand mb-2 cursor-pointer">
                        <input type="radio" name="role" value="{{ $value }}" @checked(old('role', $user->role) === $value) class="mt-1 text-brand-green focus:ring-brand-green">
                        <span class="text-sm"><strong class="text-ink">{{ $label }}</strong><br><span class="text-ink-soft">{{ $hint }}</span></span>
                    </label>
                @endforeach
                @error('role') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
            </fieldset>

            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="notify_orders" value="1" @checked(old('notify_orders', $user->notify_orders)) class="mt-1 rounded text-brand-green focus:ring-brand-green">
                <span><strong class="text-ink">Email them every paid order</strong><br><span class="text-ink-soft">The email says what to pack and links straight to the order.</span></span>
            </label>
        </div>

        <div class="mt-6 flex gap-3">
            <button type="submit" class="btn-primary !px-5">{{ $user->exists ? 'Save changes' : 'Create login' }}</button>
            <a href="{{ route('admin.staff.index') }}" class="btn-ghost !px-5">Cancel</a>
        </div>
    </form>
@endsection
