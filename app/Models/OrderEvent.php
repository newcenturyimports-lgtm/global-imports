<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['from_status', 'to_status', 'actor', 'note'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
