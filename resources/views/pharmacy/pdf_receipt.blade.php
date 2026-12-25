<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt {{ $order->referenceNumber() }}</title>
    <style>
        @page { margin: 28px 32px 46px 32px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; }
        .footer { position: fixed; bottom: -28px; left: 0; right: 0; height: 20px; border-top: 1px solid #cbd5e1; padding-top: 5px; font-size: 8.5px; color: #64748b; }
        .footer-right::after { content: "Page " counter(page); }
        .brand { background-color: #0f766e; color: #ffffff; padding: 14px 18px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; }
        .sub { font-size: 9.5px; color: #ccfbf1; }
        .badge { display: inline-block; padding: 3px 9px; font-size: 9.5px; font-weight: bold; border: 1px solid #cbd5e1; }
        .info td { border: 1px solid #e2e8f0; padding: 8px 10px; width: 50%; vertical-align: top; }
        .label { font-size: 8.5px; font-weight: bold; text-transform: uppercase; color: #64748b; margin-bottom: 2px; }
        .items th { background-color: #0f172a; color: #ffffff; padding: 7px 9px; font-size: 9px; text-transform: uppercase; text-align: left; }
        .items td { border: 1px solid #e2e8f0; padding: 7px 9px; font-size: 10px; }
        .totals td { padding: 4px 9px; font-size: 10.5px; }
        .grand td { border-top: 1.5px solid #0f172a; padding-top: 7px; font-size: 13px; font-weight: bold; color: #0f172a; }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td>Uniqare E-Pharmacy &bull; Official Digital Receipt &bull; {{ $order->referenceNumber() }} &bull; Generated {{ $generatedAt }}</td>
                <td style="text-align: right;" class="footer-right"></td>
            </tr>
        </table>
    </div>

    <div class="brand">
        <table>
            <tr>
                <td>
                    <div class="title">Uniqare E-Pharmacy</div>
                    <div class="sub">Official Tax / Order Receipt &bull; Seksyen 7, 40000 Shah Alam, Selangor</div>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <div style="font-size: 13px; font-weight: bold;">{{ $order->referenceNumber() }}</div>
                    <div style="font-size: 9px; color: #ccfbf1;">{{ $order->created_at?->format('d M Y, h:i A') }}</div>
                    <span class="badge" style="margin-top: 4px; background-color: {{ $statusMeta['pdf_bg'] }}; color: {{ $statusMeta['pdf_color'] }}; border-color: {{ $statusMeta['pdf_border'] }};">
                        {{ strtoupper($statusMeta['label']) }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <table class="info" style="margin-bottom: 16px;">
        <tr>
            <td>
                <div class="label">Customer</div>
                <strong>{{ $order->user->full_name }}</strong><br>
                <span style="color: #475569; font-size: 9.5px;">{{ $order->user->email }}</span>
                @if (! empty($meta['phone']))
                    <br><span style="color: #475569; font-size: 9.5px;">Tel: {{ $meta['phone'] }}</span>
                @endif
            </td>
            <td>
                <div class="label">{{ $order->deliveryLabel() }}</div>
                <span style="font-size: 9.5px;">{{ $order->delivery_address }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <div class="label">Payment Method</div>
                <strong>{{ $order->paymentLabel() }}</strong><br>
                <span style="color: #475569; font-size: 9.5px;">{{ $meta['payment_detail'] ?? '' }}</span>
            </td>
            <td>
                <div class="label">Payment Reference</div>
                <strong>{{ $meta['payment_ref'] ?? 'REF-' . $order->id }}</strong>
                @if (! empty($meta['has_rx']))
                    <br><span style="color: #4338ca; font-size: 9px;">Includes Rx items (pharmacist review logged)</span>
                @endif
            </td>
        </tr>
    </table>

    <table class="items" style="margin-bottom: 14px;">
        <thead>
            <tr>
                <th style="width: 48%;">Item Description</th>
                <th style="width: 14%; text-align: center;">Type</th>
                <th style="width: 10%; text-align: center;">Qty</th>
                <th style="width: 14%; text-align: right;">Unit (RM)</th>
                <th style="width: 14%; text-align: right;">Amount (RM)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->medication?->name ?? 'Medication #' . $item->medication_id }}</td>
                    <td style="text-align: center;">{{ $item->medication?->requires_prescription ? 'Rx' : 'OTC' }}</td>
                    <td style="text-align: center;">{{ $item->quantity }}</td>
                    <td style="text-align: right;">{{ number_format($item->unit_price, 2) }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($item->lineTotal(), 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="width: 55%; margin-left: auto;">
        <tr>
            <td style="color: #475569;">Subtotal</td>
            <td style="text-align: right;">RM {{ number_format($meta['subtotal'] ?? $order->total_amount, 2) }}</td>
        </tr>
        @if (isset($meta['delivery_fee']))
            <tr>
                <td style="color: #475569;">Delivery Fee</td>
                <td style="text-align: right;">{{ $meta['delivery_fee'] == 0 ? 'FREE' : 'RM ' . number_format($meta['delivery_fee'], 2) }}</td>
            </tr>
        @endif
        @if (! empty($meta['discount_amount']) && $meta['discount_amount'] > 0)
            <tr>
                <td style="color: #047857;">Wellness Points ({{ $meta['points_redeemed'] ?? 0 }} pts)</td>
                <td style="text-align: right; color: #047857;">− RM {{ number_format($meta['discount_amount'], 2) }}</td>
            </tr>
        @endif
        <tr class="grand">
            <td>Total Payable</td>
            <td style="text-align: right;">RM {{ number_format($order->total_amount, 2) }}</td>
        </tr>
    </table>

    @if (! empty($meta['cashback_awarded']) && ! empty($meta['cashback_points']))
        <p style="text-align: right; font-size: 9px; color: #047857; margin-top: 6px;">
            Cashback awarded: +{{ $meta['cashback_points'] }} wellness pts
        </p>
    @endif

    <div style="margin-top: 22px; border-top: 1px dashed #94a3b8; padding-top: 8px; font-size: 8.5px; color: #64748b;">
        Note: Itemized prices are shown in MYR (RM) in line with Malaysian medicine price transparency standards. This is an electronically generated receipt for IMS566 demonstration purposes; no physical signature is required.
    </div>
</body>
</html>