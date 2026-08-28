<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionPromotion extends Model
{
    protected $fillable = [
        'transaction_id',
        'promo_id',
        'promotion_type',
        'discount_amount',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class);
    }
}
