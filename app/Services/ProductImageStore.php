<?php

namespace App\Services;

use App\Models\Product;
use RuntimeException;

/**
 * Saves a product photo where both the app and the webserver can see it, in
 * the shape every catalogue photo has: a 1200×1600 JPEG.
 *
 * Two quirks of this host shape it:
 *
 *  - public_html is a separate copy of public/, refreshed only on deploy
 *    (see .cpanel.yml). Views check public_path(), the git checkout, while
 *    browsers load from public_html, so a photo has to be written to both.
 *  - A deploy wipes public_html/images and copies public/images back in, so
 *    the copy in the checkout is the one that lasts. Uploads go in their own
 *    git-ignored uploads/ folder under a new name each time: overwriting a
 *    committed photo would leave the checkout dirty and break the next pull.
 */
class ProductImageStore
{
    public const WIDTH = 1200;
    public const HEIGHT = 1600;

    /** Save $bytes (any GD-readable image) as the product's photo and point the product at it. */
    public function publish(Product $product, string $bytes): string
    {
        $jpeg = $this->normalise($bytes);
        $filename = 'uploads/'.$product->slug.'-'.now()->format('YmdHis').'.jpg';

        foreach ($this->directories() as $dir) {
            if (! is_dir($dir.'/uploads') && ! @mkdir($dir.'/uploads', 0775, true) && ! is_dir($dir.'/uploads')) {
                throw new RuntimeException("Cannot create {$dir}/uploads to save the photo.");
            }

            if (file_put_contents($dir.'/'.$filename, $jpeg) === false) {
                throw new RuntimeException("Cannot write the photo into {$dir}.");
            }
        }

        $product->update(['image' => $filename]);

        return $filename;
    }

    /**
     * Fit the image inside 1200×1600 without cropping any of the packaging,
     * filling the leftover space with the colour of the image's own corner so
     * a white (or coloured) backdrop simply extends to the new edges.
     */
    public function normalise(string $bytes): string
    {
        $source = @imagecreatefromstring($bytes);

        if ($source === false) {
            throw new RuntimeException('That file is not an image we can read. Use a JPEG, PNG or WebP photo.');
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(self::WIDTH / $w, self::HEIGHT / $h);
        $dw = (int) round($w * $scale);
        $dh = (int) round($h * $scale);

        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $corner = imagecolorsforindex($source, imagecolorat($source, 1, 1));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, $corner['red'], $corner['green'], $corner['blue']));
        imagecopyresampled($canvas, $source, intdiv(self::WIDTH - $dw, 2), intdiv(self::HEIGHT - $dh, 2), 0, 0, $dw, $dh, $w, $h);

        ob_start();
        imagejpeg($canvas, null, 88);

        return ob_get_clean();
    }

    /** Every folder a product photo must be written to, the lasting one first. */
    protected function directories(): array
    {
        return array_values(array_unique(array_filter([
            public_path('images/products'),
            config('filesystems.product_images'),
        ])));
    }
}
