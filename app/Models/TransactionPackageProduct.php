<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionPackageProduct extends Model
{
    protected $fillable = [
        'transaction_package_id',
        'product_id',
        'product_code_snapshot',
        'product_name_snapshot',
        'quantity',
    ];

    public function transactionPackage(): BelongsTo
    {
        return $this->belongsTo(TransactionPackage::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
