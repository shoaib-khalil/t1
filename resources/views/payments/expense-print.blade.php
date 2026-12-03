<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ isRtl() ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ restaurant()->name }} - @lang('modules.expenses.expenseDetails')</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'DejaVu Sans', 'Arial', sans-serif;
        }

        body {
            background: #fff;
            color: #000;
        }

        .receipt {
            width: 70mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 1mm;
        }

        .header {
            text-align: center;
            margin-bottom: 3mm;
        }

        .restaurant-name {
            font-size: 14pt;
            font-weight: bold;
            margin-bottom: 1mm;
        }

        .restaurant-info {
            font-size: 9pt;
            margin-bottom: 1mm;
        }

        .title {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 2mm 0;
            margin-bottom: 2mm;
        }

        .meta {
            display: flex;
            justify-content: space-between;
            font-size: 9pt;
            margin-bottom: 2mm;
            padding-bottom: 2mm;
            border-bottom: 1px dashed #000;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        td {
            padding: 1mm 0;
            vertical-align: top;
        }

        td.value {
            text-align: end;
            font-weight: 600;
        }

        .total {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            margin-top: 2mm;
            padding: 2mm 0;
            display: flex;
            justify-content: space-between;
            font-size: 11pt;
            font-weight: bold;
        }

        .description {
            font-size: 9pt;
            margin-top: 2mm;
        }

        .footer {
            text-align: center;
            font-size: 8pt;
            margin-top: 4mm;
        }

        @media print {
            @page {
                margin: 0;
                size: 80mm auto;
            }

            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>
    @php
        $printedAt = now()->timezone(timezone());
        $phone = ($branch->phone ?? null) ?: restaurant()->phone_number;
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

        <div class="title">@lang('modules.expenses.expenseDetails')</div>

        <div class="meta">
            <span>{{ $printedAt->format(dateFormat()) }}</span>
            <span>{{ $printedAt->format(timeFormat()) }}</span>
        </div>

        <table>
            <tr>
                <td>@lang('modules.expenses.expenseTitle')</td>
                <td class="value">{{ Str::title($expense->expense_title) }}</td>
            </tr>
            <tr>
                <td>@lang('modules.expenses.expenseCategory')</td>
                <td class="value">{{ $expense->category->name ?? '--' }}</td>
            </tr>
            <tr>
                <td>@lang('modules.expenses.expenseDate')</td>
                <td class="value">{{ $expense->expense_date ? $expense->expense_date->format(dateFormat()) : '--' }}</td>
            </tr>
            <tr>
                <td>@lang('modules.expenses.paymentStatus')</td>
                <td class="value">{{ ucfirst($expense->payment_status) }}</td>
            </tr>
            @if ($expense->payment_date)
                <tr>
                    <td>@lang('modules.expenses.paymentDate')</td>
                    <td class="value">{{ $expense->payment_date->format(dateFormat()) }}</td>
                </tr>
            @endif
            @if ($expense->payment_due_date)
                <tr>
                    <td>@lang('modules.expenses.paymentDueDate')</td>
                    <td class="value">{{ $expense->payment_due_date->format(dateFormat()) }}</td>
                </tr>
            @endif
            @if ($expense->payment_method)
                <tr>
                    <td>@lang('modules.expenses.paymentMethod')</td>
                    <td class="value">@lang('modules.expenses.methods.' . $expense->payment_method)</td>
                </tr>
            @endif
        </table>

        <div class="total">
            <span>@lang('modules.expenses.amount')</span>
            <span>{{ currency_format($expense->amount, restaurant()->currency_id) }}</span>
        </div>

        @if ($expense->description)
            <div class="description">
                <strong>@lang('modules.expenses.description'):</strong><br>
                {{ $expense->description }}
            </div>
        @endif

        <div class="footer">
            @lang('modules.expenses.expenseDetails') #{{ $expense->id }}
        </div>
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
