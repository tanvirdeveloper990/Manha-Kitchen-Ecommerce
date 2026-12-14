@php
    // One invoice for every place an order invoice is shown: order success download,
    // customer account download, admin Print and admin PDF download.
    $invoiceNumber = 'INV-'.str_pad((string) (10000 + $order->id), 6, '0', STR_PAD_LEFT);
    $amount = fn ($value) => number_format((float) $value, 2);
    $label = fn ($value) => ucwords(str_replace('_', ' ', (string) $value));
    $isPaid = $order->payment_status === 'paid';
    $orderDate = $order->created_at->copy()->timezone('Asia/Dhaka');
    // Company details come from Admin → Settings: one line each, a single phone number.
    $companyAddress = trim(preg_replace('/\s*(\r\n|\r|\n)+\s*/', ', ', (string) ($settings['address'] ?? '')), ', ');
    $companyPhone = ($settings['phone_one'] ?? null) ?: ($settings['phone_two'] ?? null);
    $companyEmail = ($settings['email_one'] ?? null) ?: ($settings['email_two'] ?? null);
    $customerAddress = collect(preg_split('/\r\n|\r|\n/', (string) $order->address))->map(fn ($line) => trim($line))->filter();
    $area = $order->area === 'inside_dhaka' ? 'Inside Dhaka' : ($order->area === 'outside_dhaka' ? 'Outside Dhaka' : $label($order->area));
    $discounts = collect();
    if ($order->coupon_code) $discounts->push(['Coupon ('.$order->coupon_code.')', $order->coupon_discount]);
    if ($order->gift_card_code) $discounts->push(['Gift card ('.$order->gift_card_code.')', $order->gift_card_discount]);
    if ((float) $order->discount_amount > 0 && ! $order->coupon_code && ! $order->gift_card_code) $discounts->push(['Discount', $order->discount_amount]);
    $balanceDue = $isPaid ? 0 : (float) $order->total;

@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoiceNumber }}</title>
    <style>
        @font-face {
            font-family: "Noto Sans Bengali";
            font-style: normal;
            font-weight: normal;
            src: url("{{ resource_path('fonts/NotoSansBengali-Regular.ttf') }}") format("truetype");
        }
        /* Use the bundled Bengali face for Bengali names; its regular face
           must not fall back to a Latin-only bold font in Dompdf. */
        .bengali-text { font-weight: normal !important; }
        @page { margin: 32px 40px 32px; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; font-family: "Noto Sans Bengali", DejaVu Sans, sans-serif; font-size: 10px; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        p { margin: 0; }
        .muted { color: #000; }
        .right { text-align: right; }
        .center { text-align: center; }

        /* Header */
        .header { text-align: center; }
        .logo { max-width: 150px; max-height: 70px; }
        .logo-fallback { display: inline-block; color: #000; font-size: 30px; font-weight: bold; }
        .company-name { margin-top: 8px; margin-bottom: 4px; color: #000; font-size: 12px; font-weight: bold; }
        .company-line { color: #000; font-size: 10px; line-height: 1.6; }

        .invoice-title { margin: 18px 0 17px; color: #000; font-size: 20px; font-weight: normal; letter-spacing: 1px; text-align: center; }

        /* Bill to / ship to */
        .party-label { margin-bottom: 2px; color: #000; font-size: 10px; }
        .party-name { color: #000; font-size: 10.5px; font-weight: bold; }
        .party-line { color: #000; font-size: 10px; line-height: 1.55; }
        .party-gap { height: 12px; }
        .invoice-label { font-size: 10px; line-height: 1.55; }
        .invoice-number { margin-top: 2px; font-size: 13px; font-weight: bold; line-height: 1.55; }
        .invoice-date { margin-top: 6px; font-size: 10px; line-height: 1.55; }

        /* Item table */
        .items th { background: #eeeeee; color: #000; font-size: 10.5px; font-weight: bold; padding: 7px 9px; text-align: left; border-bottom: 1px solid #aaa; }
        .items { margin-top: 20px; }
        .items td { padding: 12px 9px; border-bottom: 0.5px solid #aaa; background: #fff; font-size: 10px; }
        .items .desc { margin-top: 2px; color: #000; font-size: 9px; }

        .items .sl { width: 34px; text-align: center; }
        .items .qty { width: 70px; text-align: center; white-space: nowrap; }
        .items .rate { width: 80px; text-align: right; }
        .items .amount { width: 90px; text-align: right; }
        .items th.rate, .items th.amount { text-align: right; }
        .items th.sl, .items th.qty { text-align: center; }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; }
        .summary { page-break-inside: avoid; }

        /* Plain summary and copyright footer */
        .summary { margin-top: 12px; }
        .totals td { padding: 5px 9px; background: #fff; color: #000; font-size: 10px; }
        .totals .k { text-align: right; }
        .totals .v { width: 115px; text-align: right; white-space: nowrap; }
        .totals .total td, .totals .due td { font-weight: bold; }
        .totals .gap td { height: 5px; padding: 0; }
        .copyright { position: fixed; left: 0; right: 0; bottom: 0; text-align: center; color: #000; font-size: 9px; }
        .footer-spacer { height: 35px; }

        @if(!empty($print))
        body { max-width: 760px; margin: 24px auto; padding: 0 16px; font-family: "Noto Sans Bengali", Arial, sans-serif; }
        @page { margin: 12mm; }
        @media print { body { margin: 0 auto; padding: 0; } }
        @media screen {
            body { min-height: 100vh; position: relative; padding-bottom: 35px; }
            .copyright { position: absolute; }
        }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        @endif
    </style>
</head>
<body>
    <div class="header">
        @if($logo)
            <img class="logo" src="{{ $logo }}" alt="{{ $settings['company_name'] ?? 'Store' }} logo">
        @else
            <span class="logo-fallback">{{ mb_strtoupper(mb_substr($settings['company_name'] ?? 'S', 0, 1)) }}</span>
        @endif
        <p class="company-name {{ preg_match('/[\x{0980}-\x{09FF}]/u', $settings['company_name'] ?? '') ? 'bengali-text' : '' }}">{{ $settings['company_name'] ?? 'Store' }}</p>
        @if($companyPhone || $companyEmail)
            <p class="company-line">
                @if($companyPhone)<span>{{ $companyPhone }}</span>@endif
                @if($companyPhone && $companyEmail)<span style="padding: 0 3px">|</span>@endif
                @if($companyEmail)<span>{{ $companyEmail }}</span>@endif
            </p>
        @endif
        @if($companyAddress)<p class="company-line">{{ $companyAddress }}</p>@endif
    </div>

    <h1 class="invoice-title">INVOICE</h1>

    <table class="invoice-parties">
        <tr>
            <td style="width: 60%">
                <p class="party-label">Bill To</p>
                <p class="party-name {{ preg_match('/[\x{0980}-\x{09FF}]/u', $order->customer_name) ? 'bengali-text' : '' }}">{{ $order->customer_name }}</p>
                <p class="party-line">{{ $order->phone }}</p>
                @if($order->email)<p class="party-line">{{ $order->email }}</p>@endif

                <div class="party-gap"></div>

                <p class="party-label">Ship To</p>
                @foreach($customerAddress as $line)
                    <p class="party-line">{{ $line }}</p>
                @endforeach
                <p class="party-line">{{ $area }}</p>
                <p class="party-line">Bangladesh</p>
            </td>
            <td style="width: 40%" class="right">
                <p class="invoice-label">Invoice No.</p>
                <p class="invoice-number">{{ $invoiceNumber }}</p>
                <p class="invoice-date">Invoice Date: {{ $orderDate->format('d M Y') }}</p>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th class="sl">#</th>
                <th>Item &amp; Description</th>
                <th class="qty">Qty</th>
                <th class="rate">Rate</th>
                <th class="amount">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $index => $item)
                <tr>
                    <td class="sl">{{ $index + 1 }}</td>
                    <td>
                        <p>{{ $item->product_name }}</p>
                        @if($item->variant_name)<p class="desc">{{ $item->variant_name }}</p>@endif
                    </td>
                    <td class="qty">
                        {{ (int) $item->quantity }}
                    </td>
                    <td class="rate">{{ $amount($item->unit_price) }}</td>
                    <td class="amount">{{ $amount($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td style="width: 52%"></td>
            <td style="width: 48%">
                <table class="totals">
                    <tr><td class="k">Sub Total</td><td class="v">{{ $amount($order->subtotal) }}</td></tr>
                    @foreach($discounts as $discount)
                        <tr><td class="k">{{ $discount[0] }}</td><td class="v">-{{ $amount($discount[1]) }}</td></tr>
                    @endforeach
                    <tr><td class="k">Delivery Charge</td><td class="v">{{ (float) $order->delivery_fee > 0 ? $amount($order->delivery_fee) : 'Free' }}</td></tr>
                    <tr class="total"><td class="k">Total</td><td class="v">BDT {{ $amount($order->total) }}</td></tr>
                    @if($isPaid)
                        <tr class="paid"><td class="k">Paid</td><td class="v">(-) BDT {{ $amount($order->total) }}</td></tr>
                    @endif
                    <tr class="gap"><td></td><td></td></tr>
                    <tr class="due"><td class="k">Balance Due</td><td class="v">BDT {{ $amount($balanceDue) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer-spacer"></div>
    <div class="copyright">{{ ($settings['copyright'] ?? '') ?: ('Copyright © '.date('Y').' '.($settings['company_name'] ?? 'Store').'. All rights reserved.') }}</div>

    @if(!empty($print))
        <script>window.addEventListener('load', function () { window.print(); });</script>
    @endif
</body>
</html>
