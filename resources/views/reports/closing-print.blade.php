<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ isRtl() ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ restaurant()->name }} - @lang('modules.closingReport.closingSummary')</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'DejaVu Sans', 'Arial', sans-serif; }
        body { background: #fff; color: #000; }
        .receipt { width: 70mm; max-width: 100%; margin: 0 auto; padding: 1mm; }
        .header { text-align: center; margin-bottom: 3mm; }
        .restaurant-name { font-size: 14pt; font-weight: bold; margin-bottom: 1mm; }
        .restaurant-info { font-size: 9pt; margin-bottom: 1mm; }
        .title { text-align: center; font-size: 11pt; font-weight: bold; border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 2mm 0; margin-bottom: 2mm; }
        .meta { font-size: 9pt; margin-bottom: 2mm; padding-bottom: 2mm; border-bottom: 1px dashed #000; }
        .meta div { display: flex; justify-content: space-between; }
        .section { font-size: 9pt; font-weight: bold; margin-top: 2mm; padding-bottom: 1mm; border-bottom: 1px dashed #000; }
        table { width: 100%; border-collapse: collapse; font-size: 9pt; }
        td { padding: 0.8mm 0; vertical-align: top; }
        td.value { text-align: end; font-weight: 600; white-space: nowrap; }
        tr.subtotal td { border-top: 1px dashed #000; font-weight: bold; }
        .grand { border-top: 1px dashed #000; border-bottom: 1px dashed #000; margin-top: 2mm; padding: 2mm 0; display: flex; justify-content: space-between; font-size: 11pt; font-weight: bold; }
        .footer { text-align: center; font-size: 8pt; margin-top: 4mm; }
        @media print {
            @page { margin: 0; size: 80mm auto; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>

<body>
    @php
        $printedAt = now()->timezone(timezone());
        $branch = branch();
        $phone = ($branch->phone ?? null) ?: restaurant()->phone_number;
        $cid = restaurant()->currency_id;
        $money = fn ($v) => currency_format($v, $cid);
    @endphp

    <div class="receipt">
        <div class="header">
            <div class="restaurant-name">{{ restaurant()->name }}</div>
            @if ($branch?->name)
                <div class="restaurant-info">{{ $branch->name }}</div>
            @endif
            @if ($phone)
                <div class="restaurant-info">
                    @lang('modules.customer.phone'): <span dir="ltr" style="unicode-bidi: embed;">{{ $phone }}</span>
                </div>
            @endif
        </div>

        <div class="title">@lang('modules.closingReport.closingSummary')</div>

        <div class="meta">
            <div>
                <span>@lang('modules.closingReport.period')</span>
                <span>{{ $report['start']->format(dateFormat()) }}@if (!$report['start']->isSameDay($report['end'])) - {{ $report['end']->format(dateFormat()) }}@endif</span>
            </div>
            <div>
                <span>{{ $report['startAt']->format(dateFormat() . ' ' . timeFormat()) }}</span>
                <span>{{ $report['endAt']->format(dateFormat() . ' ' . timeFormat()) }}</span>
            </div>
            <div>
                <span>@lang('modules.closingReport.printedAt')</span>
                <span>{{ $printedAt->format(dateFormat()) }} {{ $printedAt->format(timeFormat()) }}</span>
            </div>
        </div>

        <table>
            <tr><td>@lang('modules.closingReport.totalOrders')</td><td class="value">{{ $report['totalOrders'] }}</td></tr>
            <tr><td>@lang('modules.closingReport.totalSale')</td><td class="value">{{ $money($report['totalSale']) }}</td></tr>
            <tr><td>@lang('modules.closingReport.tip')</td><td class="value">{{ $money($report['tip']) }}</td></tr>
            <tr class="subtotal"><td>@lang('modules.closingReport.saleExcludingTip')</td><td class="value">{{ $money($report['saleExcludingTip']) }}</td></tr>
        </table>

        <div class="section">@lang('modules.closingReport.paymentBreakdown')</div>
        <table>
            @if ($report['tip'] > 0)
                <tr><td>@lang('modules.closingReport.cashReceived')</td><td class="value">{{ $money($report['cashReceived']) }}</td></tr>
                <tr><td>@lang('modules.closingReport.lessTip')</td><td class="value">- {{ $money($report['tip']) }}</td></tr>
            @endif
            <tr><td>@lang('modules.closingReport.cash')</td><td class="value">{{ $money($report['cash']) }}</td></tr>
            <tr><td>@lang('modules.closingReport.card')</td><td class="value">{{ $money($report['card']) }}</td></tr>
            <tr><td>@lang('modules.closingReport.bankTransfer')</td><td class="value">{{ $money($report['bankTransfer']) }}</td></tr>
            @if ($report['upi'] > 0)
                <tr><td>@lang('modules.closingReport.upi')</td><td class="value">{{ $money($report['upi']) }}</td></tr>
            @endif
            @if ($report['other'] > 0)
                <tr><td>@lang('modules.closingReport.other')</td><td class="value">{{ $money($report['other']) }}</td></tr>
            @endif
            <tr class="subtotal"><td>@lang('modules.closingReport.saleExcludingTip')</td><td class="value">{{ $money($report['saleExcludingTip']) }}</td></tr>
        </table>

        <div class="section">@lang('modules.closingReport.expenses')</div>
        <table>
            @forelse ($report['expenses'] as $expense)
                <tr><td>{{ $expense['name'] }}</td><td class="value">{{ $money($expense['amount']) }}</td></tr>
            @empty
                <tr><td colspan="2">@lang('modules.closingReport.noExpenses')</td></tr>
            @endforelse
            <tr class="subtotal"><td>@lang('modules.closingReport.totalExpense')</td><td class="value">{{ $money($report['totalExpense']) }}</td></tr>
        </table>

        <div class="section">@lang('modules.closingReport.closingSummary')</div>
        <table>
            <tr><td>@lang('modules.closingReport.saleExcludingTip')</td><td class="value">{{ $money($report['saleExcludingTip']) }}</td></tr>
            <tr><td>@lang('modules.closingReport.lessExpense')</td><td class="value">- {{ $money($report['totalExpense']) }}</td></tr>
            <tr class="subtotal"><td>@lang('modules.closingReport.netTotal')</td><td class="value">{{ $money($report['netTotal']) }}</td></tr>
            <tr><td>@lang('modules.closingReport.cashSale')</td><td class="value">{{ $money($report['cash']) }}</td></tr>
            <tr><td>@lang('modules.closingReport.lessExpense')</td><td class="value">- {{ $money($report['totalExpense']) }}</td></tr>
        </table>

        <div class="grand">
            <span>@lang('modules.closingReport.cashInHand')</span>
            <span>{{ $money($report['cashInHand']) }}</span>
        </div>

        <div class="footer">{{ user()->name ?? '' }}</div>
    </div>

    <script>
        window.onload = function () {
            setTimeout(function () {
                window.onafterprint = function () { window.close(); };
                window.print();
            }, 200);
        };
    </script>
</body>

</html>
