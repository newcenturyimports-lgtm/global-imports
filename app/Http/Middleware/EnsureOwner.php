<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Admin pages only the owner may open; order staff get their orders instead. */
class EnsureOwner
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->isOwner()) {
            return $request->isMethod('GET')
                ? redirect()->route('admin.orders.index')->with('error', 'That page is for the owner\'s login only.')
                : abort(403);
        }

        return $next($request);
    }
}
