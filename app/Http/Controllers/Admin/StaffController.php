<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The owner adds, changes and removes admin logins. */
class StaffController extends Controller
{
    public function index()
    {
        return view('admin.staff.index', ['users' => User::orderByRaw("role = 'owner' desc")->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.staff.form', ['user' => new User(['role' => User::ORDERS, 'notify_orders' => true])]);
    }

    public function store(Request $request)
    {
        $user = User::create($this->validated($request, new User));

        return redirect()->route('admin.staff.index')->with('status', "Login created for {$user->name}. Their username is {$user->username}.");
    }

    public function edit(User $staff)
    {
        return view('admin.staff.form', ['user' => $staff]);
    }

    public function update(Request $request, User $staff)
    {
        $data = $this->validated($request, $staff);

        // There must always be someone who can reach this page.
        if ($staff->isOwner() && $data['role'] !== User::OWNER && User::where('role', User::OWNER)->count() === 1) {
            return back()->withInput()->withErrors(['role' => 'This is the only owner login, so it has to stay an owner.']);
        }

        $staff->update(array_filter($data, fn ($v) => $v !== null));

        return redirect()->route('admin.staff.index')->with('status', "Saved {$staff->name}.");
    }

    public function destroy(Request $request, User $staff)
    {
        if ($staff->is($request->user())) {
            return back()->with('error', 'You can\'t remove your own login.');
        }

        if ($staff->isOwner() && User::where('role', User::OWNER)->count() === 1) {
            return back()->with('error', 'That is the only owner login.');
        }

        $staff->delete();

        return redirect()->route('admin.staff.index')->with('status', "{$staff->name} can no longer log in.");
    }

    protected function validated(Request $request, User $user): array
    {
        $data = $request->validate([
            'name'     => 'required|string|max:80',
            'username' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users')->ignore($user->id)],
            'email'    => ['required', 'email', 'max:160', Rule::unique('users')->ignore($user->id)],
            'role'     => ['required', Rule::in([User::OWNER, User::ORDERS])],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:12', 'max:100'],
        ], [
            'username.regex' => 'Use letters, numbers, dots, dashes or underscores only.',
            'password.min'   => 'Use at least 12 characters.',
        ]);

        return $data + ['notify_orders' => $request->boolean('notify_orders')];
    }
}
