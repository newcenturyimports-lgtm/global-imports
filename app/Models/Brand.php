<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $fillable = ['slug', 'name', 'house', 'country', 'blurb', 'sort'];

    protected $casts = [
        'house' => 'boolean',
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'brand', 'slug');
    }

    /**
     * Look a brand up by slug from a single request-scoped fetch, so rendering
     * a grid of cards costs one query rather than one query per card.
     */
    public static function remembered(?string $slug): ?self
    {
        static $bySlug = null;

        $bySlug ??= static::all()->keyBy('slug');

        return $slug ? $bySlug->get($slug) : null;
    }
}
