<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #222; font-size: 12px; }
        h1, h2, p { margin: 0 0 8px; }
        h1 { font-size: 24px; }
        h2 { font-size: 15px; margin-top: 24px; }
        .muted { color: #666; }
        .header, .details, .totals { width: 100%; }
        .header td, .details td { vertical-align: top; padding: 4px 0; }
        .header .right, .number { text-align: right; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .items th, .items td { border-bottom: 1px solid #ddd; padding: 8px 6px; }
        .items th { background: #f3f3f3; text-align: left; }
        .items .number { text-align: right; }
        .totals { margin-top: 14px; }
        .totals td { padding: 4px 0; }
        .totals .label { text-align: right; padding-right: 20px; }
        .grand-total { font-weight: bold; border-top: 1px solid #777; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <img src="{{ public_path('images/logo-icon.png') }}" style="height:48px"><br>
                <h1>{{ $company['company_name'] ?? 'TechKnow ERP' }}</h1>
                <p class="muted">Invoice</p>
            </td>
            <td class="right">
                <h1>{{ $invoice->invoice_number }}</h1>
                <p>Issued: {{ $invoice->issue_date?->format('d M Y') ?? '-' }}</p>
                <p>Due: {{ $invoice->due_date?->format('d M Y') ?? '-' }}</p>
            </td>
        </tr>
    </table>

    <table class="details">
        <tr>
            <td>
                <strong>Bill to</strong><br>
                {{ $invoice->customer?->name ?? '-' }}
            </td>
            <td class="right">
                <strong>Order</strong><br>
                {{ $invoice->order->order_number }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr><th>Description</th><th class="number">Qty</th><th class="number">Unit price</th><th class="number">Line total</th></tr>
        </thead>
        <tbody>
        @foreach ($invoice->order->items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td class="number">{{ $item->quantity }}</td>
                <td class="number">{{ number_format($item->unit_price, 2) }}</td>
                <td class="number">{{ number_format($item->line_total, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="label">Subtotal</td><td class="number">{{ number_format($invoice->subtotal, 2) }}</td></tr>
        <tr><td class="label">Discount</td><td class="number">- {{ number_format($invoice->discount, 2) }}</td></tr>
        <tr><td class="label">Tax</td><td class="number">{{ number_format($invoice->tax, 2) }}</td></tr>
        <tr class="grand-total"><td class="label">Total</td><td class="number">{{ number_format($invoice->total, 2) }}</td></tr>
        <tr><td class="label">Paid</td><td class="number">{{ number_format($invoice->paid_amount, 2) }}</td></tr>
        <tr><td class="label"><strong>Balance due</strong></td><td class="number"><strong>{{ number_format($invoice->balance(), 2) }}</strong></td></tr>
    </table>
</body>
</html>
