<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Inquiry;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class QuoteController extends Controller
{
    public function show()
    {
        return view('forms.quote');
    }

    public function submit(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:120',
            'email'       => 'required|email|max:160',
            'phone'       => 'nullable|string|max:40',
            'company'     => 'nullable|string|max:160',
            'destination' => 'nullable|string|max:200',
            'message'     => 'nullable|string|max:4000',
            'items'       => 'required|string|max:40000',
            'website'     => 'nullable|max:0',  // honeypot
        ]);

        // Optional fields a client left out entirely, rather than sent blank.
        $data += array_fill_keys(['phone', 'company', 'destination', 'message'], null);

        $lines = $this->resolve($data['items']);

        if ($lines->isEmpty()) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Your quote list is empty. Add a product before sending.']);
        }

        $inquiry = Inquiry::create([
            'type'        => 'wholesale',
            'name'        => $data['name'],
            'email'       => $data['email'],
            'phone'       => $data['phone'] ?? null,
            'company'     => $data['company'] ?? null,
            'product'     => $lines->count().' products (quote list)',
            'quantity'    => $lines->sum('qty').' units',
            'items'       => $lines->all(),
            'destination' => $data['destination'] ?? null,
            'message'     => $data['message'] ?: 'Quote request submitted from the catalogue.',
        ]);

        $this->notify($data, $lines);

        return redirect()->route('inquire.thanks')->with(['inquiry.name' => $data['name'], 'inquiry.id' => $inquiry->id]);
    }

    /**
     * Turn the posted slug/qty pairs back into real products.
     *
     * Names and pack sizes are read from the database rather than trusted from
     * the browser, so the email we send ourselves always describes a product we
     * actually carry.
     */
    protected function resolve(string $json): Collection
    {
        $posted = json_decode($json, true);

        if (! is_array($posted)) {
            return collect();
        }

        $wanted = collect($posted)
            ->filter(fn ($row) => is_array($row) && ! empty($row['slug']) && is_string($row['slug']))
            ->mapWithKeys(fn ($row) => [
                $row['slug'] => max(1, min(9999, (int) ($row['qty'] ?? 1))),
            ])
            ->take(200);

        if ($wanted->isEmpty()) {
            return collect();
        }

        return Product::whereIn('slug', $wanted->keys())->get()
            ->map(fn (Product $p) => [
                'slug'   => $p->slug,
                'name'   => $p->name,
                'brand'  => Brand::remembered($p->brand)?->name ?? $p->brand,
                'weight' => $p->weight,
                'qty'    => $wanted[$p->slug],
            ])
            ->values();
    }

    protected function notify(array $data, Collection $lines): void
    {
        $notify = config('mail.inquiry_notify', env('INQUIRY_NOTIFY_EMAIL'));

        if (! $notify) {
            return;
        }

        $body = "Quote request from {$data['name']} <{$data['email']}>\n\n"
            .($data['company']     ? "Company:     {$data['company']}\n" : '')
            .($data['phone']       ? "Phone:       {$data['phone']}\n" : '')
            .($data['destination'] ? "Destination: {$data['destination']}\n" : '')
            ."\n".$lines->count()." product(s):\n"
            .$lines->map(fn ($l) => sprintf('  %4d x  %s%s', $l['qty'], $l['name'], $l['weight'] ? " ({$l['weight']})" : ''))->implode("\n")
            .($data['message'] ? "\n\nNotes:\n{$data['message']}\n" : "\n");

        try {
            Mail::raw($body, function ($m) use ($notify, $data, $lines) {
                $m->to($notify)
                  ->subject('Quote request — '.$lines->count().' products — Global Market')
                  ->replyTo($data['email'], $data['name']);
            });
        } catch (\Throwable $e) {
            Log::warning('Quote email failed: '.$e->getMessage());
        }
    }
}
