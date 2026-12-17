<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** Everything, including the Staff page. */
    public const OWNER = 'owner';

    /** Orders only: prepare, hand to the courier, mark collected. */
    public const ORDERS = 'orders';

    /** Matches the column defaults, so a user is an owner before it is ever reloaded. */
    protected $attributes = [
        'role' => self::OWNER,
        'notify_orders' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'role',
        'notify_orders',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notify_orders' => 'boolean',
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === self::OWNER;
    }

    public function roleLabel(): string
    {
        return $this->isOwner() ? 'Owner (everything)' : 'Orders only';
    }
}
