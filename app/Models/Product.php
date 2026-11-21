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

    public function brandModel()
    {
        return $this->belongsTo(Brand::class, 'brand', 'slug');
    }

    public function categoryModel()
    {
        return $this->belongsTo(Category::class, 'category', 'slug');
    }
}
