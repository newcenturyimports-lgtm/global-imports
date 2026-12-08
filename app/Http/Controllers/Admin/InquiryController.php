<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $show = $request->get('show', 'open');

        $inquiries = Inquiry::query()
            ->when($show === 'open', fn ($q) => $q->whereNull('handled_at'))
            ->when($show === 'handled', fn ($q) => $q->whereNotNull('handled_at'))
            ->when($request->get('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('company', 'like', "%{$term}%")))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.inquiries.index', [
            'inquiries' => $inquiries,
            'show' => $show,
            'openCount' => Inquiry::whereNull('handled_at')->count(),
        ]);
    }

    public function show(Inquiry $inquiry)
    {
        return view('admin.inquiries.show', compact('inquiry'));
    }

    public function toggleHandled(Inquiry $inquiry)
    {
        $inquiry->update(['handled_at' => $inquiry->handled_at ? null : now()]);

        return back()->with('status', $inquiry->handled_at
            ? "{$inquiry->reference()} marked as handled."
            : "{$inquiry->reference()} moved back to open.");
    }
}
