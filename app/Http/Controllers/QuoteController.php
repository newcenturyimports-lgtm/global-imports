<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Inquiry;
use App\Models\Product;
use App\Services\InquiryMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class QuoteController extends Controller
{
    public function show()
    {
        return view('forms.quote');
    }

    public function submit(Request $request, InquiryMailer $mailer)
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

        $mailer->send($inquiry);

        return redirect()->route('inquire.thanks')->with(['inquiry.name' => $data['name'], 'inquiry.id' => $inquiry->id]);
    }

    /**
     * Order on WhatsApp: no form to fill in. The list is saved under a
     * reference so staff can match the chat to it in the admin, then the
     * customer is sent to WhatsApp with the order typed out.
     */
    public function whatsapp(Request $request, InquiryMailer $mailer)
    {
        $data = $request->validate([
            'items'   => 'required|string|max:40000',
            'website' => 'nullable|max:0',  // honeypot
        ]);

        $lines = $this->resolve($data['items'], withPrices: true);

        if ($lines->isEmpty()) {
            return back()->withErrors(['items' => 'Your list is empty. Add a product before ordering.']);
        }

        $inquiry = Inquiry::create([
            'type'     => 'whatsapp',
            'name'     => 'WhatsApp customer',
            'product'  => $lines->count().' products (WhatsApp order)',
            'quantity' => $lines->sum('qty').' units',
            'items'    => $lines->all(),
            'message'  => 'Order sent on WhatsApp. The customer\'s name and number are in the chat.',
        ]);

        $mailer->notifyStore($inquiry);

        $url = $inquiry->whatsappUrl();
        abort_unless($url, 503, 'WhatsApp ordering is not set up.');

        return redirect()->away($url);
    }

    /**
     * Turn the posted slug/qty pairs back into real products.
     *
     * Names and pack sizes are read from the database rather than trusted from
     * the browser, so the email we send ourselves always describes a product we
     * actually carry.
     */
    protected function resolve(string $json, bool $withPrices = false): Collection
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
            ] + ($withPrices ? ['cents' => $p->priceCents()] : []))
            ->values();
    }
}
