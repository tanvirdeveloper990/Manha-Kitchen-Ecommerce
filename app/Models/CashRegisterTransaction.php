<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegisterTransaction extends Model
{
    protected $fillable = ['type', 'amount', 'order_id', 'expense_id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
