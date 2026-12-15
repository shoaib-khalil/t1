<?php

namespace App\Services;

use App\Models\Expenses;
use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Builds the closing (day-end) summary for a date range:
 * sales, item quantity, tip, payment-method breakdown, expenses and cash in hand.
 *
 * Uses normal calendar days (midnight to midnight, restaurant timezone):
 * - sales = payments received in the day (payments.created_at)
 * - expenses filtered by expenses.expense_date
 */
class ClosingReportService
{
    /**
     * @param string $startDate Date in restaurant date format
     * @param string $endDate   Date in restaurant date format
     */
    public static function calculate(string $startDate, string $endDate): array
    {
        $tz = timezone();
        $dateFormat = restaurant()->date_format ?? 'd-m-Y';

        $start = Carbon::createFromFormat($dateFormat, $startDate, $tz)->startOfDay();
        $end = Carbon::createFromFormat($dateFormat, $endDate, $tz)->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        // Normal calendar days in restaurant timezone: 12:00 AM of the first
        // selected date up to 11:59:59 PM of the last selected date.
        $startAt = $start->copy();
        $displayEndAt = $end->copy();

        $startUTC = $start->copy()->setTimezone('UTC')->toDateTimeString();
        $endUTC = $end->copy()->setTimezone('UTC')->toDateTimeString();

        // --- Closing = same rule as the Sales report ---
        // A sale belongs to the day the ORDER was created (orders.date_time),
        // 12:00:00 AM to 11:59:59 PM restaurant time. All payments of that order
        // count on that day, e.g. order made 10:38 PM on the 14th and paid
        // 12:01 AM on the 15th => 14th.
        $paymentsInRange = fn () => Payment::join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC)
            ->whereIn('orders.status', ['paid', 'payment_due']); // same statuses as Sales report

        $paidOrderIds = fn () => $paymentsInRange()->select('payments.order_id')->distinct();

        $orderTotals = Order::whereIn('orders.id', $paidOrderIds())
            ->selectRaw('COUNT(*) as total_orders, COALESCE(SUM(tip_amount), 0) as tip_amount, COALESCE(SUM(discount_amount), 0) as discount_amount')
            ->first();

        $totalItems = (float) DB::table('order_items')
            ->whereIn('order_id', $paidOrderIds())
            ->sum('quantity');

        $paymentsByMethod = $paymentsInRange()
            ->select('payments.payment_method', DB::raw('SUM(payments.amount) as total_amount'))
            ->groupBy('payments.payment_method')
            ->pluck('total_amount', 'payment_method')
            ->map(fn ($v) => (float) $v);

        $cash = (float) ($paymentsByMethod['cash'] ?? 0);
        $card = (float) ($paymentsByMethod['card'] ?? 0);
        $bankTransfer = (float) ($paymentsByMethod['bank_transfer'] ?? 0);
        $upi = (float) ($paymentsByMethod['upi'] ?? 0);
        $totalSale = (float) $paymentsByMethod->sum();
        $other = max($totalSale - $cash - $card - $bankTransfer - $upi, 0);

        $tip = (float) ($orderTotals->tip_amount ?? 0);
        $saleExcludingTip = $totalSale - $tip;

        // Tip is handed to staff from the cash drawer, so it is taken out of cash.
        // Cash (net) + card + bank + ... = Total Sale (Excluding Tip).
        $cashReceived = $cash;
        $cash = $cashReceived - $tip;

        // --- Expenses (expenses.expense_date) ---
        $expenses = Expenses::query()
            ->leftJoin('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            // expense_date = the date chosen on the expense form (defaults to today)
            ->whereDate('expenses.expense_date', '>=', $start->toDateString())
            ->whereDate('expenses.expense_date', '<=', $end->toDateString())
            ->selectRaw('expenses.expense_category_id, expense_categories.name as category_name, SUM(expenses.amount) as total_amount')
            ->groupBy('expenses.expense_category_id', 'expense_categories.name')
            ->get()
            ->map(fn ($e) => [
                'name' => $e->category_name ?? __('modules.closingReport.uncategorized'),
                'amount' => (float) $e->total_amount,
            ])
            ->values();

        $totalExpense = (float) $expenses->sum('amount');

        return [
            'start' => $start,
            'end' => $end,
            'startUTC' => $startUTC,
            'endUTC' => $endUTC,
            'startAt' => $startAt,
            'endAt' => $displayEndAt,
            'totalOrders' => (int) ($orderTotals->total_orders ?? 0),
            'totalItems' => $totalItems,
            'totalSale' => $totalSale,
            'tip' => $tip,
            'discount' => (float) ($orderTotals->discount_amount ?? 0),
            'saleExcludingTip' => $saleExcludingTip,
            'cashReceived' => $cashReceived,
            'cash' => $cash,
            'card' => $card,
            'bankTransfer' => $bankTransfer,
            'upi' => $upi,
            'other' => $other,
            'expenses' => $expenses,
            'totalExpense' => $totalExpense,
            'netTotal' => $saleExcludingTip - $totalExpense,
            'cashInHand' => $cash - $totalExpense,
        ];
    }
}
