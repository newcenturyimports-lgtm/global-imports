<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'slug', 'name', 'brand', 'category', 'image', 'weight', 'origin',
        'short', 'long', 'badges', 'featured', 'is_new', 'price',
    ];

    protected $casts = [
        'badges' => 'array',
        'featured' => 'boolean',
        'is_new' => 'boolean',
        'price' => 'decimal:2',
    ];

    /**
     * The price in cents, or null when the product has no price and can only
     * be quoted. Parsed from the decimal string rather than via float maths,
     * so 0.29 can never come out as 28 cents.
     */
    public function priceCents(): ?int
    {
        $price = (string) $this->price;

        if ($price === '' || ! preg_match('/^(\d+)(?:\.(\d{1,2}))?/', $price, $m)) {
            return null;
        }

        $cents = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');

        return $cents > 0 ? $cents : null;
    }

    public function imageUrl(): ?string
    {
        $path = 'images/products/'.$this->image;

        return $this->image && file_exists(public_path($path)) ? asset($path) : null;
    }

    /**
     * What the cart store expects for this product (see quote-store.js).
     * The price is display only; checkout re-reads it from the database.
     */
    public function cartLine(): array
    {
        return [
            'slug'   => $this->slug,
            'name'   => $this->name,
            'brand'  => Brand::remembered($this->brand)?->name ?? '',
            'weight' => $this->weight ?? '',
            'image'  => $this->imageUrl(),
            'cents'  => $this->priceCents(),
        ];
    }

    public function brandModel()
    {
        return $this->belongsTo(Brand::class, 'brand', 'slug');
    }

    public function categoryModel()
    {
        return $this->belongsTo(Category::class, 'category', 'slug');
    }
}
