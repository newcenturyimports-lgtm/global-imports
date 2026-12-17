<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteEvent;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $show = $request->get('show');

        $events = SiteEvent::query()
            ->with('order:id,number')
            ->when($show === 'problems', fn ($q) => $q->whereIn('level', ['warning', 'error']))
            ->when($show === 'errors', fn ($q) => $q->where('level', 'error'))
            ->when($request->get('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->get('q'), fn ($q, $term) => $q->where('message', 'like', "%{$term}%"))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.activity.index', [
            'events' => $events,
            'filters' => $request->only(['show', 'category', 'q']),
        ]);
    }
}
