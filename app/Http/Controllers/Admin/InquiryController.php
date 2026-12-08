<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $show = $request->get('show', 'open');

        $inquiries = $this->filtered($request)
            ->paginate(25)
            ->withQueryString();

        return view('admin.inquiries.index', [
            'inquiries' => $inquiries,
            'show' => $show,
            'types' => Inquiry::distinct()->orderBy('type')->pluck('type'),
            'openCount' => Inquiry::whereNull('handled_at')->count(),
        ]);
    }

    /**
     * Download the list as it is currently filtered, one row per request.
     *
     * CSV with a UTF-8 byte-order mark, so Excel opens it with names like
     * "Traditional Taste · White Gari" intact.
     */
    public function export(Request $request)
    {
        $inquiries = $this->filtered($request)->get();

        return response()->streamDownload(function () use ($inquiries) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Reference', 'Received', 'Status', 'Handled on', 'Form', 'Name', 'Email', 'Phone', 'Company',
                'Delivery to', 'Product asked about', 'Quantity', 'Products on the list', 'Total units', 'Message']);

            foreach ($inquiries as $inquiry) {
                $items = collect($inquiry->items ?? []);

                fputcsv($out, [
                    $inquiry->reference(),
                    $inquiry->created_at?->format('Y-m-d H:i'),
                    $inquiry->handled_at ? 'Handled' : 'Open',
                    $inquiry->handled_at?->format('Y-m-d H:i'),
                    ucfirst($inquiry->type),
                    $inquiry->name,
                    $inquiry->email,
                    $inquiry->phone,
                    $inquiry->company,
                    $inquiry->destination,
                    $inquiry->product,
                    $inquiry->quantity,
                    $items->map(fn ($i) => $i['qty'].' × '.$i['name'].(! empty($i['weight']) ? ' ('.$i['weight'].')' : ''))->implode("\n"),
                    $items->isNotEmpty() ? $items->sum('qty') : null,
                    $inquiry->message,
                ]);
            }

            fclose($out);
        }, 'quote-requests-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Inquiry $inquiry)
    {
        return view('admin.inquiries.show', compact('inquiry'));
    }

    /**
     * Send one email to the store inbox and report exactly what happened.
     *
     * The host has no shell, so this is the only way to check the live mail
     * settings without filling in a customer form.
     */
    public function testEmail()
    {
        $inbox = config('mail.inquiry_notify');

        if (! $inbox) {
            return back()->with('error', 'No store inbox is set. Add INQUIRY_NOTIFY_EMAIL to the server .env.');
        }

        if (config('mail.default') === 'log') {
            return back()->with('error', 'Email is switched off on this server (MAIL_MAILER='.config('mail.default').'). Nothing is being sent.');
        }

        try {
            Mail::raw("This is a test from the Global Market admin, sent ".now()->format('M j, Y g:ia').".\n\n"
                ."If you're reading this, quote requests and inquiries will reach this inbox.\n",
                fn ($m) => $m->to($inbox)->subject('Test email — Global Market admin'));
        } catch (\Throwable $e) {
            // What the server actually loaded from .env, so a wrong or stale
            // setting can be spotted. The password is described, never shown.
            $smtp = config('mail.mailers.smtp');
            $password = (string) $smtp['password'];

            return back()->with('error', 'Sending failed: '.$e->getMessage()
                ." — Settings in use: host {$smtp['host']}, port {$smtp['port']}, encryption ".($smtp['encryption'] ?: 'none')
                .", username {$smtp['username']}, password ".($password === '' ? 'EMPTY' : strlen($password).' characters')
                .($password !== trim($password) ? ' (has spaces at the start or end)' : '').'.'
                .' — Debug: '.$this->describePasswordLine());
        }

        return back()->with('status', "Test email sent to {$inbox}. Check that inbox, and the spam folder.");
    }

    /**
     * Trace MAIL_PASSWORD from the .env file to the config the mailer uses,
     * so a value that goes missing on the way can be pinned to one step.
     * Only lengths and yes/no facts are reported, never the value itself.
     */
    protected function describePasswordLine(): string
    {
        $file = app()->environmentFilePath();
        $raw = is_readable($file) ? file_get_contents($file) : null;

        if ($raw === null) {
            return "cannot read {$file}.";
        }

        $lines = array_values(array_filter(preg_split('/\n/', $raw), fn ($l) => preg_match('/^\s*MAIL_PASSWORD\s*=/', $l)));
        $line = $lines[0] ?? null;
        $value = $line === null ? null : rtrim(substr($line, strpos($line, '=') + 1), "\r");

        try {
            $parsed = \Dotenv\Dotenv::parse($raw)['MAIL_PASSWORD'] ?? null;
            $parsedNote = $parsed === null ? 'missing' : strlen($parsed).' chars';
        } catch (\Throwable $e) {
            $parsedNote = 'PARSE ERROR ('.class_basename($e).')';
        }

        // Only meaningful with a cached config: otherwise Laravel itself has
        // just copied .env into the environment.
        $external = app()->configurationIsCached() ? getenv('MAIL_PASSWORD', true) : false;

        return implode('; ', array_filter([
            "file {$file}",
            count($lines).' MAIL_PASSWORD line(s)',
            $value === null ? null : 'value '.strlen($value).' chars'
                .(preg_match('/^([\'"]).*\1$/', $value) ? ', quoted with '.$value[0] : ', not quoted')
                .($value !== trim($value) ? ', has outer spaces' : '')
                .(preg_match('/[^\x20-\x7E]/', $value) ? ', has non-plain characters' : '')
                .(str_contains($value, '#') ? ', contains #' : '')
                .(str_contains($value, '\\') ? ', contains backslash' : ''),
            "file reader gets {$parsedNote}",
            'server environment '.($external === false ? 'does not define it' : 'ALSO defines it ('.strlen($external).' chars) and overrides .env'),
            'settings cache '.(app()->configurationIsCached() ? 'on, built '.date('Y-m-d H:i', filemtime(app()->getCachedConfigPath())).' UTC' : 'off'),
            '.env saved '.date('Y-m-d H:i', filemtime($file)).' UTC',
        ])).'.';
    }

    public function toggleHandled(Inquiry $inquiry)
    {
        $inquiry->update(['handled_at' => $inquiry->handled_at ? null : now()]);

        return back()->with('status', $inquiry->handled_at
            ? "{$inquiry->reference()} marked as handled."
            : "{$inquiry->reference()} moved back to open.");
    }

    /** The open/handled/all tab and the search box, shared by the page and the download. */
    protected function filtered(Request $request)
    {
        $show = $request->get('show', 'open');

        return Inquiry::query()
            ->when($show === 'open', fn ($q) => $q->whereNull('handled_at'))
            ->when($show === 'handled', fn ($q) => $q->whereNotNull('handled_at'))
            ->when($request->get('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($this->date($request, 'from'), fn ($q, $from) => $q->where('created_at', '>=', $from->startOfDay()))
            ->when($this->date($request, 'to'), fn ($q, $to) => $q->where('created_at', '<=', $to->endOfDay()))
            ->when($request->get('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('company', 'like', "%{$term}%")
                ->orWhere('product', 'like', "%{$term}%")
                ->orWhere('message', 'like', "%{$term}%")
                ->orWhere('items', 'like', "%{$term}%")))
            ->orderByDesc('id');
    }

    /** A YYYY-MM-DD date from the query string, or null if missing or malformed. */
    protected function date(Request $request, string $key): ?Carbon
    {
        $value = (string) $request->get($key);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::parse($value) : null;
    }
}
