<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Slip {{ $sale->invoice_no }}</title>
    <style>
        body { font-family: monospace; font-size: 13px; width: 80mm; margin: 0 auto; padding: 8px; color: #000; }
        h1 { font-size: 16px; margin: 0; text-align: center; }
        .center { text-align: center; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; vertical-align: top; }
        .r { text-align: right; }
        .b { font-weight: bold; }
        .stamp { border: 2px solid #000; text-align: center; font-weight: bold; padding: 4px; margin: 6px 0; }
        button { width: 100%; padding: 8px; margin-top: 10px; cursor: pointer; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <h1>{{ config('app.name') }}</h1>
    <div class="center">{{ $sale->shop->name }}@if ($sale->shop->address), {{ $sale->shop->address }}@endif</div>
    @if ($sale->shop->phone)<div class="center">Phone: {{ $sale->shop->phone }}</div>@endif
    <div class="line"></div>
    <table>
        <tr><td>Invoice</td><td class="r">{{ $sale->invoice_no }}</td></tr>
        <tr><td>Date</td><td class="r">{{ $sale->created_at->format('d M Y, h:i A') }}</td></tr>
        <tr><td>Sold by</td><td class="r">{{ $sale->seller->name }}</td></tr>
        <tr><td>Customer</td><td class="r">{{ $sale->customer ? $sale->customer->name.' ('.$sale->customer->phone.')' : 'Walk-in' }}</td></tr>
        <tr><td>Payment</td><td class="r">{{ strtoupper($sale->payment_type) }}</td></tr>
    </table>
    @if ($sale->status !== 'completed')
        <div class="stamp">{{ strtoupper(\App\Models\Sale::STATUSES[$sale->status]) }} — NOT A VALID RECEIPT</div>
    @endif
    <div class="line"></div>
    <table>
        @foreach ($sale->items as $item)
            <tr><td colspan="2">{{ $item->product->name }}</td></tr>
            <tr><td>{{ $item->quantity }} x {{ number_format($item->unit_price, 2) }}</td><td class="r">{{ number_format($item->line_total, 2) }}</td></tr>
        @endforeach
    </table>
    <div class="line"></div>
    <table>
        <tr><td>Subtotal</td><td class="r">{{ number_format($sale->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="r">-{{ number_format($sale->discount, 2) }}</td></tr>
        @if ($sale->coupon_discount > 0)<tr><td>Coupon {{ $sale->coupon?->code }}</td><td class="r">-{{ number_format($sale->coupon_discount, 2) }}</td></tr>@endif
        @if ($sale->interest > 0)<tr><td>EMI interest</td><td class="r">{{ number_format($sale->interest, 2) }}</td></tr>@endif
        <tr class="b"><td>TOTAL (BDT)</td><td class="r">{{ number_format($sale->total, 2) }}</td></tr>
        <tr><td>Paid</td><td class="r">{{ number_format($sale->paid, 2) }}</td></tr>
        <tr><td>Due</td><td class="r">{{ number_format($sale->due, 2) }}</td></tr>
    </table>
    @if ($sale->payment_type === 'emi' && $sale->installments->isNotEmpty())
        <div class="line"></div>
        <div class="b">EMI: {{ $sale->emiPlan->name }}</div>
        <table>
            @foreach ($sale->installments as $i)
                <tr><td>#{{ $i->number }} {{ $i->due_date->format('d M Y') }}</td><td class="r">{{ number_format($i->amount, 2) }} {{ $i->status === 'paid' ? '✓' : '' }}</td></tr>
            @endforeach
        </table>
    @endif
    <div class="line"></div>
    <div class="center">Thank you for shopping with us!</div>
    <button onclick="window.print()">Print</button>
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
