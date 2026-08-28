<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TransactionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'product_id',
        'therapist_id',
        'item_type',
        'manual_item_name',
        'original_price',
        'discount_amount',
        'final_price',
        'price_note',
        'quantity',
        'purchase_price',
        'price',
        'subtotal',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function therapist(): BelongsTo
    {
        return $this->belongsTo(Therapist::class)->withTrashed();
    }

    public function therapists(): BelongsToMany
    {
        return $this->belongsToMany(Therapist::class, 'transaction_item_therapist')->withTrashed();
    }
}
