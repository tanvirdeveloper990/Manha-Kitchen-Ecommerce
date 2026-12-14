<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Vendor;

class VendorCommission
{
    /** Order-line fields for a sale, using the vendor's commission rate at the time of sale. */
    public static function lineFields(Product $product, float $lineTotal): array
    {
        $vendor = $product->vendor_id ? Vendor::find($product->vendor_id) : null;
        $rate = $vendor?->isApproved() ? (float) $vendor->commission_rate : null;
        $commission = $rate !== null ? round($lineTotal * $rate / 100, 2) : 0;

        return [
            'vendor_id' => $rate !== null ? $vendor->id : null,
            'commission_rate' => $rate,
            'commission_amount' => $commission,
            'vendor_earning' => $rate !== null ? round($lineTotal - $commission, 2) : 0,
        ];
    }
}
