<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One shop photo on its way to becoming a product's picture.
 *
 * uploaded → (enhance) → ready | failed → (approve) → approved
 *                                      → (reject)  → rejected
 *
 * Nothing reaches the storefront until someone approves it. The original and
 * each enhanced draft live in private storage, outside the web root.
 */
class PhotoEnhancement extends Model
{
    public const UPLOADED = 'uploaded';
    public const READY = 'ready';
    public const FAILED = 'failed';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    public const BACKGROUNDS = [
        'white' => 'Plain white',
        'brand' => 'Soft colour matching the pack',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'cost' => 'decimal:4',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Still waiting on a decision, so it can be enhanced again or approved. */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::UPLOADED, self::READY, self::FAILED], true);
    }

    /** Folder under storage/app holding this photo's original and drafts. */
    public function directory(): string
    {
        return 'photo-studio/'.$this->id;
    }
}
