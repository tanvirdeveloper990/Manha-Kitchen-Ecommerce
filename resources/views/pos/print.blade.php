@php
    $title = ['receipt' => 'Sales receipt', 'kitchen' => 'Kitchen order', 'quotation' => 'Quotation', 'draft' => 'Draft', 'suspended' => 'Suspended sale'][$mode] ?? 'Receipt';
    $taka = fn ($value) => '৳'.number_format((float) $value, 2);
    $record = $order ?? $hold;
    $reference = isset($order) ? '#'.(10000 + $order->id) : $hold->reference;
    $customer = isset($order) ? $order->customer_name : ($hold->customer['name'] ?? 'Walk-In Customer');
    $phone = isset($order) ? $order->phone : ($hold->customer['phone'] ?? null);
    $staff = $record->serviceStaff?->name;
    $cashier = isset($order) ? $order->cashier?->name : $hold->user?->name;
    $subtotal = isset($order) ? (float) $order->subtotal : (float) $items->sum('total');
    $discount = isset($order) ? (float) $order->discount_amount : round($hold->discount_type === 'percent' ? $subtotal * (float) $hold->discount_value / 100 : (float) $hold->discount_value, 2);
    $total = isset($order) ? (float) $order->total : (float) $hold->total;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} {{ $reference }}</title>
    <style>
        /* Full-width page: the receipt uses the whole width of the window and the paper. */
        @page { size: auto; margin: 8mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #000; font: 14px/1.5 "Segoe UI", Arial, sans-serif; }
        .paper { width: 100%; max-width: none; margin: 0; padding: 24px 28px; background: #fff; }
        .center { text-align: center; }
        .logo { max-width: 70mm; max-height: 22mm; object-fit: contain; }
        h1 { margin: 6px 0 2px; font-size: 20px; }
        .muted { color: #555; font-size: 13px; }
        .title { margin: 10px 0 8px; padding: 5px 0; border-block: 1px dashed #9a9a9a; font-weight: 700; letter-spacing: .08em; text-align: center; text-transform: uppercase; }
        .meta { display: grid; grid-template-columns: auto 1fr; gap: 2px 12px; font-size: 13px; }
        .meta b { font-weight: 600; }
        table { width: 100%; margin-top: 10px; border-collapse: collapse; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        /* Black & white receipt: light grey table, only the logo keeps its colours. */
        th { padding: 10px 12px; background: #f1f1f1; color: #000; font-size: 12px; text-align: left; text-transform: uppercase; border-top: 1px solid #d4d4d4; border-bottom: 1px solid #d4d4d4; }
        td { padding: 10px 12px; vertical-align: top; color: #000; border-bottom: 1px solid #e5e5e5; }
        tbody tr { background: #fff; }
        tbody tr:nth-child(even) { background: #fafafa; }
        th.num, td.num { padding-left: 12px; }
        .num { padding-left: 8px; text-align: right; white-space: nowrap; }
        small { display: block; color: #666; font-size: 12px; }
        .totals { margin-top: 12px; margin-left: auto; width: min(100%, 360px); }
        .totals div { display: flex; justify-content: space-between; padding: 2px 0; }
        .grand { margin-top: 4px; padding-top: 6px !important; border-top: 1px dashed #000; font-size: 18px; font-weight: 800; }
        .kitchen td { font-size: 15px; font-weight: 700; }
        /* Copyright sits at the bottom of the printed page (on screen it follows the receipt). */
        .copyright { margin-top: 28px; border-top: 1px solid #d4d4d4; padding-top: 10px; color: #555; font-size: 12px; text-align: center; }
        @media print {
            .copyright { position: fixed; left: 0; right: 0; bottom: 0; margin: 0; background: #fff; }
            .copyright-spacer { height: 50px; }
        }
        .kitchen .qty { width: 14mm; font-size: 18px; }
        .footer { margin-top: 20px; text-align: center; font-size: 13px; color: #333; }
        .actions { display: flex; gap: 8px; justify-content: center; margin: 8px auto 24px; }
        .actions button { border: 0; border-radius: 8px; background: #059669; padding: 9px 18px; color: #fff; font-weight: 600; cursor: pointer; }
        .actions button.secondary { background: #e2e8f0; color: #0f172a; }
        @media print { .paper { padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
<div class="paper">
    <div class="center">
        @if ($mode !== 'kitchen' && ! empty($store['header_logo']))
            <img class="logo" src="{{ $store['header_logo'] }}" alt="">
        @endif
        <h1>{{ $store['company_name'] ?? 'Store' }}</h1>
    </div>
    <div class="title">{{ $title }}</div>
    <div class="meta">
        <b>No.</b><span>{{ $reference }}</span>
        <b>Date</b><span>{{ ($record->created_at ?? now())->copy()->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}</span>
        @if ($mode !== 'kitchen')<b>Customer</b><span>{{ $customer }}@if ($phone) · {{ $phone }}@endif</span>@endif
        @if ($record->table_name)<b>Table</b><span>{{ $record->table_name }}</span>@endif
        @if ($staff)<b>Staff</b><span>{{ $staff }}</span>@endif
        @if ($cashier && $mode !== 'kitchen')<b>Served by</b><span>{{ $cashier }}</span>@endif
    </div>

    @if ($mode === 'kitchen')
        <table class="kitchen">
            <thead><tr><th class="qty">Qty</th><th>Item</th></tr></thead>
            <tbody>
            @foreach ($items as $item)
                <tr><td class="qty">{{ $item->quantity }}×</td><td>{{ $item->product_name }}@if ($item->variant_name)<small>{{ $item->variant_name }}</small>@endif</td></tr>
            @endforeach
            </tbody>
        </table>
        @if ($order->customer_note)<p><b>Note:</b> {{ $order->customer_note }}</p>@endif
    @else
        <table>
            <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead>
            <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item->product_name }}@if ($item->variant_name)<small>{{ $item->variant_name }}</small>@endif</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="num">{{ number_format((float) $item->total, 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="totals">
            <div><span>Subtotal ({{ $items->sum('quantity') }} items)</span><span>{{ $taka($subtotal) }}</span></div>
            @if ($discount > 0)<div><span>Discount</span><span>−{{ $taka($discount) }}</span></div>@endif
            <div class="grand"><span>Total</span><span>{{ $taka($total) }}</span></div>
            @isset($order)
                <div><span>Cash received</span><span>{{ $taka($order->cash_tendered) }}</span></div>
                <div><span>Change</span><span>{{ $taka($order->change_due) }}</span></div>
                @if ($order->status === 'cancelled')<div><b>RETURNED / REFUNDED</b></div>@endif
            @endisset
        </div>
        @if (! isset($order) && $hold->note)<p class="muted">Note: {{ $hold->note }}</p>@endif
        @if ($mode === 'quotation')<div class="footer">This quotation is valid for 7 days. Prices may change after that.</div>@endif
    @endif
    <div class="copyright-spacer"></div>
    <div class="copyright">{{ ! empty($store['copyright']) ? $store['copyright'] : '© '.now()->year.' '.($store['company_name'] ?? 'Store').'. All rights reserved.' }}</div>
</div>
<div class="actions">
    <button onclick="window.print()">Print</button>
    <button class="secondary" onclick="window.close()">Close</button>
</div>
<script>
    // Opened from the POS with ?print=1: print straight away.
    if (new URLSearchParams(location.search).has('print')) window.addEventListener('load', () => setTimeout(() => window.print(), 250));
</script>
</body>
</html>
