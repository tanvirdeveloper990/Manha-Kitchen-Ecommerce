<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosHold extends Model
{
    public const TYPES = ['draft', 'quotation', 'suspended'];

    protected $fillable = ['user_id', 'type', 'reference', 'customer', 'table_name', 'service_staff_id', 'kitchen_order', 'items', 'discount_type', 'discount_value', 'total', 'note'];

    protected function casts(): array
    {
        return [
            'customer' => 'array',
            'items' => 'array',
            'kitchen_order' => 'boolean',
            'discount_value' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function serviceStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'service_staff_id');
    }
}
