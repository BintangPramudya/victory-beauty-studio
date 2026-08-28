<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransactionPackage extends Model
{
    protected $fillable = [
        'transaction_id',
        'package_id',
        'package_code_snapshot',
        'package_name_snapshot',
        'package_price_snapshot',
        'quantity',
        'subtotal',
        'discount_amount',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function transactionPackageProducts(): HasMany
    {
        return $this->hasMany(TransactionPackageProduct::class);
    }
}
