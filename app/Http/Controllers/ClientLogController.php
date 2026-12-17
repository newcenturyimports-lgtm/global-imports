<?php

namespace App\Http\Controllers;

use App\Models\SiteEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Script errors reported by shoppers' browsers (resources/js/app.js), so a
 * checkout that breaks on someone's phone shows up in the admin. Anyone can
 * post here, so it is rate limited and capped, and repeats are dropped.
 */
class ClientLogController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'message' => 'required|string|max:500',
            'source'  => 'nullable|string|max:300',
            'page'    => 'nullable|string|max:300',
        ]);

        SiteEvent::once('warning', 'browser', $data['message'], [
            'page'    => $data['page'] ?? null,
            'source'  => $data['source'] ?? null,
            'browser' => Str::limit((string) $request->userAgent(), 200),
        ]);

        return response()->noContent();
    }
}
