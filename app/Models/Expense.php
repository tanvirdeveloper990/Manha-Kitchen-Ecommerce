<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    public const CATEGORIES = ['Shop rent', 'Utility bill', 'Staff', 'Transport', 'Supplies', 'Food & tea', 'Maintenance', 'Other'];

    protected $fillable = ['cash_register_id', 'user_id', 'category', 'amount', 'note', 'expense_date'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'expense_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
