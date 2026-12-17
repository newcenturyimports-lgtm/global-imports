<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The admin's Activity log: what happened on the site and what went wrong,
 * readable from anywhere without cPanel or the shopper's browser console.
 *
 * Writing to it must never break the request being logged, so a failure
 * here only goes to laravel.log.
 */
class SiteEvent extends Model
{
    public const UPDATED_AT = null;

    public const CATEGORIES = [
        'checkout' => 'Checkout',
        'payment'  => 'Payment',
        'delivery' => 'Delivery',
        'email'    => 'Email',
        'browser'  => 'Shopper\'s browser',
        'server'   => 'Server error',
    ];

    /** Older entries are deleted as new ones arrive. */
    public const KEEP_DAYS = 90;

    protected $fillable = ['level', 'category', 'message', 'context', 'order_id', 'url', 'ip'];

    protected $casts = ['context' => 'array'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public static function info(string $category, string $message, array $context = [], ?Order $order = null): void
    {
        static::record('info', $category, $message, $context, $order);
    }

    public static function warning(string $category, string $message, array $context = [], ?Order $order = null): void
    {
        static::record('warning', $category, $message, $context, $order);
    }

    public static function error(string $category, string $message, array $context = [], ?Order $order = null): void
    {
        static::record('error', $category, $message, $context, $order);
    }

    /**
     * Log something that can repeat in a burst (a crawler hitting a broken
     * page, a script error on every page view) at most once per $seconds.
     */
    public static function once(string $level, string $category, string $message, array $context = [], int $seconds = 600): void
    {
        try {
            if (! Cache::add('site-event-'.md5($category.$message), true, $seconds)) {
                return;
            }
        } catch (\Throwable) {
            // No cache to check against: log it anyway.
        }

        static::record($level, $category, $message, $context);
    }

    /** An exception nobody caught, so the visitor got an error page. */
    public static function exception(\Throwable $e): void
    {
        $relative = fn ($file) => Str::after($file, base_path().DIRECTORY_SEPARATOR);

        static::once('error', 'server', class_basename($e).': '.$e->getMessage(), [
            'at'    => $relative($e->getFile()).':'.$e->getLine(),
            'trace' => collect($e->getTrace())
                ->filter(fn ($f) => isset($f['file']) && ! str_contains($f['file'], DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR))
                ->take(5)
                ->map(fn ($f) => $relative($f['file']).':'.($f['line'] ?? '?'))
                ->values()
                ->all(),
        ], 300);
    }

    public static function record(string $level, string $category, string $message, array $context = [], ?Order $order = null): void
    {
        if ($level !== 'info') {
            Log::log($level, "[{$category}] {$message}", $context);
        }

        try {
            $request = request();

            static::create([
                'level'    => $level,
                'category' => $category,
                'message'  => Str::limit($message, 490),
                'context'  => array_filter($context, fn ($v) => $v !== null && $v !== '' && $v !== []) ?: null,
                'order_id' => $order?->id,
                'url'      => Str::limit($request->method().' '.$request->getPathInfo(), 250),
                'ip'       => $request->ip(),
            ]);

            if (random_int(1, 200) === 1) {
                static::where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('Could not write to the activity log: '.$e->getMessage());
        }
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}
