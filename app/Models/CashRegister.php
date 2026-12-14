<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegister extends Model
{
    protected $fillable = ['user_id', 'opening_cash', 'opened_at'];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashRegisterTransaction::class);
    }

    public static function openFor(User $user): ?self
    {
        return static::where('user_id', $user->id)->where('status', 'open')->latest('id')->first();
    }

    /** Cash that should be in the drawer: float + sales − refunds − expenses. */
    public function summary(): array
    {
        $totals = $this->transactions()->selectRaw('type, COUNT(*) as count, SUM(amount) as amount')->groupBy('type')->get()->keyBy('type');
        $amount = fn (string $type) => round((float) ($totals[$type]->amount ?? 0), 2);
        $sales = $amount('sale');
        $refunds = $amount('refund');
        $expenses = $amount('expense');

        return [
            'id' => $this->id,
            'status' => $this->status,
            'opened_at' => $this->opened_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'opened_by' => $this->user?->name,
            'opening_cash' => (float) $this->opening_cash,
            'sales' => $sales,
            'sales_count' => (int) ($totals['sale']->count ?? 0),
            'refunds' => $refunds,
            'refunds_count' => (int) ($totals['refund']->count ?? 0),
            'expenses' => $expenses,
            'expenses_count' => (int) ($totals['expense']->count ?? 0),
            'expected_cash' => round((float) $this->opening_cash + $sales - $refunds - $expenses, 2),
            'counted_cash' => $this->counted_cash !== null ? (float) $this->counted_cash : null,
        ];
    }
}
