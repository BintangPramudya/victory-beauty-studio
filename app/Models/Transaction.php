<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_id',
        'cashier_session_id',
        'invoice_number',
        'total',
        'payment_method',
        'paid_amount',
        'change_amount',
        'discount',
        'tax',
        'points_earned',
        'status',
        'promo_id',
        'promo_name_snapshot',
        'promo_code_snapshot',
        'discount_type_snapshot',
        'discount_value_snapshot',
        'dp_amount',
        'dp_method',
        'remaining_balance',
        'payment_status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function cashierSession(): BelongsTo
    {
        return $this->belongsTo(CashierSession::class);
    }

    public function transactionPackages(): HasMany
    {
        return $this->hasMany(TransactionPackage::class);
    }

    public function transactionPromotions(): HasMany
    {
        return $this->hasMany(TransactionPromotion::class);
    }
}
