@extends('admin.layout')

@section('title', 'Staff')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
        <h1 class="font-display text-2xl text-ink">Staff logins</h1>
        <a href="{{ route('admin.staff.create') }}" class="btn-primary !px-4 !py-2 text-xs">Add a login</a>
    </div>
    <p class="text-sm text-ink-soft mb-6">
        <strong class="text-ink">Owner</strong> logins see everything. <strong class="text-ink">Orders only</strong> logins see just the orders:
        they mark pickups ready, book and cancel Uber couriers, and mark orders collected.
    </p>

    <div class="bg-white ring-1 ring-sand rounded-xl overflow-x-auto">
        <table class="w-full text-sm min-w-[560px]">
            <thead class="bg-cream text-left text-xs uppercase tracking-wider text-ink-soft">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Username</th>
                    <th class="px-4 py-3">Access</th>
                    <th class="px-4 py-3">Order emails</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @foreach($users as $user)
                    <tr>
                        <td class="px-4 py-2">{{ $user->name }}<div class="text-xs text-ink-soft">{{ $user->email }}</div></td>
                        <td class="px-4 py-2">{{ $user->username ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $user->roleLabel() }}</td>
                        <td class="px-4 py-2">{{ $user->notify_orders ? 'Every paid order' : 'Off' }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('admin.staff.edit', $user) }}" class="text-brand-green hover:underline">Edit</a>
                            @unless($user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.staff.destroy', $user) }}" class="inline ml-3" onsubmit="return confirm('Remove {{ $user->name }}\'s login? They will not be able to sign in again.')">
                                    @csrf @method('DELETE')
                                    <button class="text-brand-red hover:underline">Remove</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="mt-4 text-xs text-ink-soft">
        Paid-order emails always go to {{ config('mail.inquiry_notify') ?: 'the store inbox' }} too.
        Staff log in at <span class="text-ink">{{ route('login') }}</span>.
    </p>
@endsection
