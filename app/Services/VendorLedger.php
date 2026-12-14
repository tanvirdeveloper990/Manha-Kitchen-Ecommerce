<?php

namespace App\Services;

use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

/**
 * Works out what a vendor has earned and can withdraw.
 * Earnings become withdrawable only when the order is completed; cancelled orders never count.
 */
class VendorLedger
{
    public const AVAILABLE_STATUS = 'completed';

    public const EXCLUDED_STATUS = 'cancelled';

    public function summary(Vendor $vendor): array
    {
        $lines = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.vendor_id', $vendor->id)
            ->where('orders.status', '!=', self::EXCLUDED_STATUS)
            ->selectRaw('
                COALESCE(SUM(CASE WHEN orders.status = ? THEN order_items.total ELSE 0 END), 0) AS completed_sales,
                COALESCE(SUM(CASE WHEN orders.status = ? THEN order_items.commission_amount ELSE 0 END), 0) AS commission,
                COALESCE(SUM(CASE WHEN orders.status = ? THEN order_items.vendor_earning ELSE 0 END), 0) AS earned,
                COALESCE(SUM(CASE WHEN orders.status <> ? THEN order_items.vendor_earning ELSE 0 END), 0) AS pending_earning,
                COALESCE(SUM(order_items.total), 0) AS gross_sales,
                COUNT(DISTINCT orders.id) AS orders
            ', [self::AVAILABLE_STATUS, self::AVAILABLE_STATUS, self::AVAILABLE_STATUS, self::AVAILABLE_STATUS])
            ->first();

        $withdrawals = DB::table('vendor_withdrawals')
            ->where('vendor_id', $vendor->id)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END), 0) AS withdrawn,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) AS requested
            ")
            ->first();

        $earned = round((float) $lines->earned, 2);
        $withdrawn = round((float) $withdrawals->withdrawn, 2);
        $requested = round((float) $withdrawals->requested, 2);

        return [
            'orders' => (int) $lines->orders,
            'gross_sales' => round((float) $lines->gross_sales, 2),
            'completed_sales' => round((float) $lines->completed_sales, 2),
            'commission' => round((float) $lines->commission, 2),
            'earned' => $earned,
            'pending_earning' => round((float) $lines->pending_earning, 2),
            'withdrawn' => $withdrawn,
            'requested' => $requested,
            'available' => max(0.0, round($earned - $withdrawn - $requested, 2)),
        ];
    }
}
