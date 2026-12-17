<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.home');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'That username and password don\'t match.'])->onlyInput('username');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.home'));
    }

    /** The owner starts on quote requests; order staff on their orders. */
    public function home(Request $request)
    {
        return redirect()->route($request->user()->isOwner() ? 'admin.inquiries.index' : 'admin.orders.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
