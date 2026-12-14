<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Vendor extends Model
{
    public const STATUSES = ['pending', 'approved', 'rejected', 'suspended'];

    public const PAYOUT_METHODS = ['bkash', 'nagad', 'rocket', 'bank'];

    protected $fillable = [
        'user_id',
        'shop_name',
        'slug',
        'phone',
        'address',
        'description',
        'payout_method',
        'payout_account_name',
        'payout_account_number',
        'payout_details',
    ];

    protected function casts(): array
    {
        return [
            'commission_rate' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(VendorWithdrawal::class);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved' && $this->commission_rate !== null;
    }

    public static function uniqueSlug(string $shopName, ?int $ignoreId = null): string
    {
        $base = Str::slug($shopName) ?: 'shop';
        $slug = $base;
        $counter = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
