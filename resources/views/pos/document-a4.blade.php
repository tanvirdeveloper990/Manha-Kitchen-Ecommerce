@php
    // Full-page (A4) black-and-white layout for quotations and other held carts; receipts keep the 80 mm layout.
    $title = ['quotation' => 'Quotation', 'draft' => 'Draft', 'suspended' => 'Suspended sale'][$hold->type] ?? 'Quotation';
    $taka = fn ($value) => '৳'.number_format((float) $value, 2);
    $customer = $hold->customer ?? [];
    $issued = ($hold->updated_at ?? now())->copy()->timezone('Asia/Dhaka');
    $subtotal = (float) $items->sum('total');
    $discount = round($hold->discount_type === 'percent' ? $subtotal * (float) $hold->discount_value / 100 : (float) $hold->discount_value, 2);
    $total = (float) $hold->total;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} {{ $hold->reference }}</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e5e5e5; color: #000; font: 13px/1.5 "Segoe UI", Arial, sans-serif; }
        .sheet { display: flex; width: 210mm; min-height: 297mm; margin: 20px auto; flex-direction: column; background: #fff; padding: 16mm 16mm 14mm; }
        .center { text-align: center; }
        .logo { max-width: 60mm; max-height: 20mm; object-fit: contain; filter: grayscale(1); }
        h1 { margin: 6px 0 2px; font-size: 20px; }
        .contact { color: #333; }
        .title { margin: 16px 0 14px; padding: 6px 0; border-block: 1px dashed #000; font-size: 16px; font-weight: 700; letter-spacing: .14em; text-align: center; text-transform: uppercase; }
        .meta { display: flex; justify-content: space-between; gap: 30px; }
        .meta table { border-collapse: collapse; }
        .meta td { padding: 1px 12px 1px 0; vertical-align: top; }
        .meta td:first-child { font-weight: 600; white-space: nowrap; }
        table.items { width: 100%; margin-top: 18px; border-collapse: collapse; }
        .items th { padding: 7px 6px; border-top: 1px solid #000; border-bottom: 1px solid #000; font-size: 11px; text-align: left; text-transform: uppercase; }
        .items td { padding: 8px 6px; border-bottom: 1px dotted #999; vertical-align: top; }
        .items small { display: block; color: #444; font-size: 11px; }
        .num { text-align: right !important; white-space: nowrap; }
        .qty { width: 60px; text-align: center !important; }
        .sl { width: 36px; }
        .totals { width: 80mm; margin: 12px 0 0 auto; }
        .totals div { display: flex; justify-content: space-between; padding: 3px 6px; }
        .totals .grand { margin-top: 4px; padding-top: 7px; border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding-bottom: 7px; font-size: 16px; font-weight: 800; }
        .note { margin-top: 18px; }
        .terms { margin-top: 18px; font-size: 12px; }
        .terms ol { margin: 4px 0 0; padding-left: 18px; }
        .signatures { display: flex; justify-content: space-between; gap: 80px; margin-top: auto; padding-top: 60px; }
        .signatures div { flex: 1; padding-top: 6px; border-top: 1px solid #000; text-align: center; }
        .footer { margin-top: 16px; font-size: 11px; text-align: center; }
        .actions { display: flex; gap: 8px; justify-content: center; margin: 0 auto 24px; }
        .actions button { border: 1px solid #000; border-radius: 6px; background: #000; padding: 9px 20px; color: #fff; font-weight: 600; cursor: pointer; }
        .actions button.secondary { background: #fff; color: #000; }
        @media print {
            body { background: #fff; }
            .sheet { width: auto; min-height: calc(297mm - 28mm); margin: 0; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
<div class="sheet">
    <div class="center">
        @if (! empty($store['header_logo']))
            <img class="logo" src="{{ $store['header_logo'] }}" alt="">
        @endif
        <h1>{{ $store['company_name'] ?? 'Store' }}</h1>
        <div class="contact">
            {{ $store['address'] ?? '' }}@if (! empty($store['phone_one'])) · {{ $store['phone_one'] }}@endif @if (! empty($store['email_one'])) · {{ $store['email_one'] }}@endif
        </div>
    </div>

    <div class="title">{{ $title }}</div>

    <div class="meta">
        <table>
            <tr><td>Customer</td><td>{{ $customer['name'] ?? 'Walk-In Customer' }}</td></tr>
            @if (! empty($customer['phone']))<tr><td>Phone</td><td>{{ $customer['phone'] }}</td></tr>@endif
            @if (! empty($customer['email']))<tr><td>Email</td><td>{{ $customer['email'] }}</td></tr>@endif
            @if (! empty($customer['address']))<tr><td>Address</td><td>{{ $customer['address'] }}</td></tr>@endif
        </table>
        <table>
            <tr><td>No.</td><td>{{ $hold->reference }}</td></tr>
            <tr><td>Date</td><td>{{ $issued->format('d M Y, h:i A') }}</td></tr>
            @if ($hold->type === 'quotation')<tr><td>Valid until</td><td>{{ $issued->copy()->addDays(7)->format('d M Y') }}</td></tr>@endif
            @if ($hold->table_name)<tr><td>Table</td><td>{{ $hold->table_name }}</td></tr>@endif
            @if ($hold->serviceStaff)<tr><td>Staff</td><td>{{ $hold->serviceStaff->name }}</td></tr>@endif
            @if ($hold->user)<tr><td>Prepared by</td><td>{{ $hold->user->name }}</td></tr>@endif
        </table>
    </div>

    <table class="items">
        <thead>
            <tr><th class="sl">#</th><th>Item</th><th class="qty">Qty</th><th class="num">Unit price</th><th class="num">Total</th></tr>
        </thead>
        <tbody>
        @foreach ($items as $index => $item)
            <tr>
                <td class="sl">{{ $index + 1 }}</td>
                <td>{{ $item->product_name }}@if ($item->variant_name)<small>{{ $item->variant_name }}</small>@endif</td>
                <td class="qty">{{ $item->quantity }}</td>
                <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                <td class="num">{{ number_format((float) $item->total, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>Subtotal ({{ $items->sum('quantity') }} items)</span><span>{{ $taka($subtotal) }}</span></div>
        @if ($discount > 0)<div><span>Discount{{ $hold->discount_type === 'percent' ? ' ('.(float) $hold->discount_value.'%)' : '' }}</span><span>−{{ $taka($discount) }}</span></div>@endif
        <div class="grand"><span>Total</span><span>{{ $taka($total) }}</span></div>
    </div>

    @if ($hold->note)<p class="note"><b>Note:</b> {{ $hold->note }}</p>@endif

    @if ($hold->type === 'quotation')
        <div class="terms">
            <b>Terms & conditions</b>
            <ol>
                <li>This quotation is valid for 7 days from the date above.</li>
                <li>Prices and stock may change after the validity date.</li>
                <li>Products are reserved only after the sale is completed and paid.</li>
            </ol>
        </div>
    @endif

    <div class="signatures">
        <div>Customer signature</div>
        <div>Authorised signature</div>
    </div>
    <div class="footer">Thank you for choosing {{ $store['company_name'] ?? 'us' }}.</div>
</div>
<div class="actions">
    <button onclick="window.print()">Print</button>
    <button class="secondary" onclick="window.close()">Close</button>
</div>
<script>
    if (new URLSearchParams(location.search).has('print')) window.addEventListener('load', () => setTimeout(() => window.print(), 250));
</script>
</body>
</html>
