<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'product_slug', 'name', 'brand', 'weight', 'unit_cents', 'qty', 'line_cents',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
