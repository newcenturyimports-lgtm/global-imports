<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Turns a phone photo of a product into a clean catalogue shot by sending it
 * to an image model through OpenRouter's chat completions API.
 *
 * The prompt is deliberately strict about the packaging: the model may fix
 * lighting, angle and background, but must not touch the label. Whatever it
 * returns is only a draft until a person approves it.
 */
class ImageEnhancer
{
    /**
     * @return array{image: string, cost: ?float} the returned image bytes and,
     *                                            when OpenRouter reports it, what the call cost in USD
     *
     * @throws RuntimeException with a message fit to show staff
     */
    public function enhance(string $photo, string $mime, Product $product, string $model, string $background, ?string $notes = null): array
    {
        $key = config('services.openrouter.key');

        if (! $key) {
            throw new RuntimeException('No OpenRouter key is set. Add OPENROUTER_API_KEY to the server .env and redeploy.');
        }

        try {
            $response = Http::withToken($key)
                ->withHeaders(['HTTP-Referer' => config('app.url'), 'X-Title' => config('app.name').' photo studio'])
                ->timeout(config('services.openrouter.timeout'))
                ->acceptJson()
                ->post(rtrim(config('services.openrouter.url'), '/').'/chat/completions', [
                    'model' => $model,
                    'modalities' => ['image', 'text'],
                    'image_config' => ['aspect_ratio' => '3:4'],
                    'usage' => ['include' => true],
                    'messages' => [[
                        'role' => 'user',
                        'content' => [
                            ['type' => 'text', 'text' => $this->prompt($product, $background, $notes)],
                            ['type' => 'image_url', 'image_url' => ['url' => 'data:'.$mime.';base64,'.base64_encode($photo)]],
                        ],
                    ]],
                ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not reach OpenRouter, or it took too long to answer. Try again in a minute.');
        }

        if ($response->failed()) {
            $reason = $response->json('error.message') ?: $response->reason();

            throw new RuntimeException("OpenRouter refused the request ({$response->status()}): {$reason}");
        }

        $url = $response->json('choices.0.message.images.0.image_url.url');

        if (! is_string($url) || ! preg_match('#^data:image/[a-z+]+;base64,(.+)$#s', $url, $m)) {
            $said = trim((string) $response->json('choices.0.message.content'));

            throw new RuntimeException('The model did not return an image.'.($said !== '' ? ' It said: '.mb_strimwidth($said, 0, 300, '…') : ''));
        }

        $image = base64_decode($m[1], true);

        if ($image === false || @getimagesizefromstring($image) === false) {
            throw new RuntimeException('The model returned an image that could not be read.');
        }

        $cost = $response->json('usage.cost');

        return ['image' => $image, 'cost' => is_numeric($cost) ? (float) $cost : null];
    }

    public function prompt(Product $product, string $background, ?string $notes = null): string
    {
        $what = trim(implode(' ', array_filter([$product->name, $product->weight ? "({$product->weight})" : null])));

        $backdrop = $background === 'brand'
            ? 'a soft, smooth studio backdrop in a colour taken from the packaging itself, slightly darker at the edges'
            : 'a plain, pure white studio background';

        return implode("\n", array_filter([
            "This is a phone photo of a grocery product sold in our shop: {$what}.",
            'Turn it into a professional e-commerce catalogue photo of the same product.',
            '',
            'Keep the product exactly as it is. Do not change, add, remove, translate or retype any text, logo, label, weight, '
                .'barcode, illustration or colour on the packaging. If part of the label is unreadable in the photo, leave it '
                .'as it looks rather than guessing.',
            '',
            "Show the whole package upright, straight-on and centred on {$backdrop}, filling most of a 3:4 portrait frame "
                .'with a small even margin. Use soft, even studio lighting, a gentle natural shadow beneath it, sharp focus '
                .'and true-to-life colours. Remove hands, shelves, price stickers, glare and reflections.',
            '',
            'No props, no extra text, no watermark, no border.',
            filled($notes) ? "\nAdditional instructions from our staff: ".trim($notes) : null,
        ], fn ($line) => $line !== null));
    }

    /** The models staff can pick from, the configured default first. */
    public static function models(): array
    {
        return config('services.openrouter.image_models') ?: [config('services.openrouter.image_model')];
    }

    public static function isConfigured(): bool
    {
        return filled(config('services.openrouter.key'));
    }
}
