<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Report {{ $report->periodLabel() }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; color: #000; max-width: 800px; margin: 20px auto; padding: 0 16px; }
        h1 { font-size: 20px; margin: 0; }
        h2 { font-size: 15px; margin: 22px 0 6px; border-bottom: 2px solid #000; padding-bottom: 3px; }
        .muted { color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 6px; border-bottom: 1px solid #ccc; text-align: left; }
        th { background: #f2f2f2; }
        .r { text-align: right; }
        .total td { font-weight: bold; border-top: 2px solid #000; }
        .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 14px; }
        .card { border: 1px solid #000; padding: 8px; }
        .card b { display: block; font-size: 16px; margin-top: 4px; }
        button { margin-top: 20px; padding: 8px 16px; cursor: pointer; }
        @media print { button { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <h1>{{ config('app.name') }} — Cash &amp; Sales Report</h1>
    <div class="muted">{{ $shop?->name ?? 'All shops' }} · {{ $report->periodLabel() }} · Printed {{ now()->format('d M Y, h:i A') }} by {{ auth()->user()->name }}</div>

    <div class="cards">
        <div class="card">Sales<b>৳{{ number_format($sales['total'], 2) }}</b>{{ $sales['count'] }} completed</div>
        <div class="card">Discounts given<b>৳{{ number_format($sales['discount'], 2) }}</b>incl. coupons</div>
        <div class="card">Cash collected<b>৳{{ number_format($collected, 2) }}</b>net of refunds</div>
        <div class="card">Outstanding due<b>৳{{ number_format($due, 2) }}</b>all time</div>
    </div>

    <h2>Cash collection by type</h2>
    <table>
        <tr><th>Type</th><th class="r">Amount (BDT)</th></tr>
        @forelse ($byType as $type => $amount)
            <tr><td>{{ $types[$type] ?? $type }}</td><td class="r">{{ number_format($amount, 2) }}</td></tr>
        @empty
            <tr><td colspan="2" class="muted">No payments in this period.</td></tr>
        @endforelse
        <tr class="total"><td>Total</td><td class="r">{{ number_format($collected, 2) }}</td></tr>
    </table>

    <h2>Cash collection by method</h2>
    <table>
        <tr><th>Method</th><th class="r">Amount (BDT)</th></tr>
        @foreach ($byMethod as $method => $amount)
            <tr><td>{{ $methods[$method] ?? $method }}</td><td class="r">{{ number_format($amount, 2) }}</td></tr>
        @endforeach
    </table>

    <h2>Seller report</h2>
    <table>
        <tr><th>Seller</th><th>Shop</th><th class="r">Sales</th><th class="r">Sales amount</th><th class="r">Cash collected</th></tr>
        @forelse ($sellers as $seller)
            <tr>
                <td>{{ $seller->name }}</td>
                <td>{{ $seller->shop?->name ?? 'Owner' }}</td>
                <td class="r">{{ $seller->sales_count }}</td>
                <td class="r">{{ number_format($seller->sales_total ?? 0, 2) }}</td>
                <td class="r">{{ number_format($seller->collected ?? 0, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No sales in this period.</td></tr>
        @endforelse
    </table>

    @if (count($days) > 1)
        <h2>Daily cash collection</h2>
        <table>
            <tr><th>Date</th><th class="r">Amount (BDT)</th></tr>
            @foreach ($days as $day => $amount)
                <tr><td>{{ \Carbon\Carbon::parse($day)->format('D, d M Y') }}</td><td class="r">{{ number_format($amount, 2) }}</td></tr>
            @endforeach
            <tr class="total"><td>Total</td><td class="r">{{ number_format(array_sum($days), 2) }}</td></tr>
        </table>
    @endif

    <button onclick="window.print()">Print</button>
</body>
</html>
