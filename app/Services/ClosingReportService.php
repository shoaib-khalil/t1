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
 * Uses exactly the same date/time logic as the Restaurant Dashboard:
 * - window = business-day boundaries (getBusinessDayBoundaries)
 * - orders filtered by orders.date_time
 * - payments filtered by payments.created_at
 * - expenses filtered by expenses.created_at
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

        // Same as dashboard: today => getBusinessDayBoundaries(branch(), now()),
        // yesterday => getBusinessDayBoundaries(branch(), now()->subDay()), etc.
        // i.e. each selected date is shifted by whole days from now().
        $today = Carbon::now($tz)->startOfDay();
        $startDaysAgo = (int) $start->copy()->startOfDay()->diffInDays($today, false);
        $endDaysAgo = (int) $end->copy()->startOfDay()->diffInDays($today, false);

        $startBoundaries = getBusinessDayBoundaries(branch(), now()->subDays($startDaysAgo));
        $endBoundaries = getBusinessDayBoundaries(branch(), now()->subDays($endDaysAgo));

        $startAt = $startBoundaries['start']->copy()->setTimezone($tz);
        $endAt = $endBoundaries['end']->copy()->setTimezone($tz);
        $displayEndAt = ($endBoundaries['business_day_end'] ?? $endBoundaries['end'])->copy()->setTimezone($tz);

        $startUTC = $startBoundaries['start']->copy()->setTimezone('UTC')->toDateTimeString();
        $endUTC = $endBoundaries['end']->copy()->setTimezone('UTC')->toDateTimeString();

        // --- Orders (orders.date_time, same as dashboard) ---
        $ordersInRange = fn () => Order::where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC)
            ->where('orders.status', '<>', 'canceled')
            ->where('orders.status', '<>', 'draft');

        $orderTotals = $ordersInRange()
            ->selectRaw('COUNT(*) as total_orders, COALESCE(SUM(tip_amount), 0) as tip_amount, COALESCE(SUM(discount_amount), 0) as discount_amount')
            ->first();

        $totalItems = (float) DB::table('order_items')
            ->whereIn('order_id', $ordersInRange()->select('orders.id'))
            ->sum('quantity');

        // --- Payments (payments.created_at, same as dashboard) ---
        $paymentsByMethod = Payment::where('payments.created_at', '>=', $startUTC)
            ->where('payments.created_at', '<=', $endUTC)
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

        // --- Expenses (expenses.created_at, same as dashboard) ---
        $expenses = Expenses::query()
            ->leftJoin('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->where('expenses.created_at', '>=', $startUTC)
            ->where('expenses.created_at', '<=', $endUTC)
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
            'cash' => $cash,
            'card' => $card,
            'bankTransfer' => $bankTransfer,
            'upi' => $upi,
            'other' => $other,
            'expenses' => $expenses,
            'totalExpense' => $totalExpense,
            'netTotal' => $totalSale - $totalExpense,
            'cashInHand' => $cash - $totalExpense,
        ];
    }
}
