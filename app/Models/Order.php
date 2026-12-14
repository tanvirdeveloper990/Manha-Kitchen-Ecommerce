<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'source',
        'cash_register_id',
        'created_by',
        'table_name',
        'service_staff_id',
        'kitchen_order',
        'cash_tendered',
        'change_due',
        'ip_address',
        'customer_id',
        'customer_name',
        'phone',
        'email',
        'address',
        'area',
        'payment_method',
        'payment_status',
        'status',
        'courier_provider',
        'customer_note',
        'discount_amount', 'coupon_discount', 'gift_card_discount', 'coupon_code', 'gift_card_code',
        'subtotal',
        'delivery_fee',
        'total',
        'stock_reserved',
    ];

    protected function casts(): array
    {
        return [
            'discount_amount' => 'decimal:2', 'coupon_discount' => 'decimal:2', 'gift_card_discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'stock_reserved' => 'boolean',
            'kitchen_order' => 'boolean',
            'cash_tendered' => 'decimal:2',
            'change_due' => 'decimal:2',
        ];
    }

    /** Receipt / invoice number shown to customers and used as the tracking transaction_id. */
    public function receiptNumber(): int { return 10000 + (int) $this->id; }

    /** Database id from a receipt number. Numbers below 10000 are old success links that used the id. */
    public static function idFromReceipt(int $number): int { return $number >= 10000 ? $number - 10000 : $number; }

    public function shipment() { return $this->hasOne(CourierShipment::class); }
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function serviceStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'service_staff_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
