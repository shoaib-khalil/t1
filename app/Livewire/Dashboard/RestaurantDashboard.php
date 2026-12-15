<?php

namespace App\Livewire\Dashboard;

use App\Models\Expenses;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Scopes\AvailableMenuItemScope;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class RestaurantDashboard extends Component
{
    protected $listeners = ['refreshOrders' => '$refresh'];

    public function render()
    {
        return view('livewire.dashboard.restaurant-dashboard', $this->gatherViewData());
    }

    /**
     * @return array<string, mixed>
     */
    protected function gatherViewData(): array
    {
        $boundaries = getBusinessDayBoundaries(branch(), now());
        $startUTC = $boundaries['start']->setTimezone('UTC')->toDateTimeString();
        $endUTC = $boundaries['end']->setTimezone('UTC')->toDateTimeString();

        $yesterdayBoundaries = getBusinessDayBoundaries(branch(), now()->subDay());
        $yesterdayStartUTC = $yesterdayBoundaries['start']->setTimezone('UTC')->toDateTimeString();
        $yesterdayEndUTC = $yesterdayBoundaries['end']->setTimezone('UTC')->toDateTimeString();

        $isWaiter = user()->hasRole('Waiter_' . user()->restaurant_id);

        // --- Today order count stat ---
        $todayOrderQuery = Order::where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC)
            ->where('status', '<>', 'canceled')
            ->where('status', '<>', 'draft');
        if ($isWaiter) {
            $todayOrderQuery->where('waiter_id', user()->id);
        }
        $todayOrderCount = $todayOrderQuery->count();

        $yesterdayOrderQuery = Order::where('orders.date_time', '>=', $yesterdayStartUTC)
            ->where('orders.date_time', '<=', $yesterdayEndUTC)
            ->where('status', '<>', 'canceled')
            ->where('status', '<>', 'draft');
        if ($isWaiter) {
            $yesterdayOrderQuery->where('waiter_id', user()->id);
        }
        $yesterdayOrderCountForStat = $yesterdayOrderQuery->count();
        $todayOrderPercentChange = calculatePercentChange($todayOrderCount, $yesterdayOrderCountForStat);

        // --- Today earnings stat ---
        $todayEarningsTotal = Order::where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC)
            ->where('status', 'paid')
            ->sum('total');
        $yesterdayEarningsTotal = Order::where('orders.date_time', '>=', $yesterdayStartUTC)
            ->where('orders.date_time', '<=', $yesterdayEndUTC)
            ->where('status', 'paid')
            ->sum('total');
        $todayEarningsPercentChange = calculatePercentChange($todayEarningsTotal, $yesterdayEarningsTotal);

        // --- Today customer count stat ---
        $todayCustCount = Order::where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC)
            ->where('status', '<>', 'canceled')
            ->where('status', '<>', 'draft')
            ->distinct()->count('customer_id');
        $yesterdayCustCount = Order::where('orders.date_time', '>=', $yesterdayStartUTC)
            ->where('orders.date_time', '<=', $yesterdayEndUTC)
            ->where('status', '<>', 'canceled')
            ->where('status', '<>', 'draft')
            ->distinct()->count('customer_id');
        $todayCustomerPercentChange = calculatePercentChange($todayCustCount, $yesterdayCustCount);

        // --- Average daily earning stat (same logic as AverageDailyEarning::mount) ---
        // Months/days in restaurant timezone, converted to UTC for orders.date_time
        $localNow = now(timezone());
        $utcOffset = $localNow->format('P');
        $monthStartUTC = $localNow->copy()->startOfMonth()->setTimezone('UTC')->toDateTimeString();
        $monthEndUTC = $localNow->copy()->endOfMonth()->setTimezone('UTC')->toDateTimeString();
        $prevMonthStartUTC = $localNow->copy()->subMonthNoOverflow()->startOfMonth()->setTimezone('UTC')->toDateTimeString();
        $prevMonthEndUTC = $localNow->copy()->subMonthNoOverflow()->endOfMonth()->setTimezone('UTC')->toDateTimeString();

        $daysInMonth = (int) $localNow->format('d');
        $daysInPreviousMonth = $localNow->copy()->subMonthNoOverflow()->daysInMonth;
        $totalEarningsMonth = Order::where('status', 'paid')
            ->whereBetween('orders.date_time', [$monthStartUTC, $monthEndUTC])
            ->sum('total');
        $totalPreviousMonth = Order::where('status', 'paid')
            ->whereBetween('orders.date_time', [$prevMonthStartUTC, $prevMonthEndUTC])
            ->sum('total');
        $averageDailyEarning = ($totalEarningsMonth / $daysInMonth);
        $averageDailyPrevious = $totalPreviousMonth / $daysInPreviousMonth;
        $averageDailyPercentChange = calculatePercentChange($averageDailyEarning, $averageDailyPrevious);

        // --- Today bank transfer / cash sale / expense / cash in hand ---
        // Same rule as Closing and Sales report: orders created today (orders.date_time)
        $todayPaymentTotals = Payment::join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC)
            ->whereIn('orders.status', ['paid', 'payment_due']) // same statuses as Sales report
            ->whereIn('payments.payment_method', ['cash', 'bank_transfer'])
            ->select('payments.payment_method', DB::raw('SUM(payments.amount) as total_amount'))
            ->groupBy('payments.payment_method')
            ->pluck('total_amount', 'payment_method');
        $todayBankTransfer = (float) ($todayPaymentTotals['bank_transfer'] ?? 0);
        // Tip is paid to staff from the cash drawer (same as Closing)
        $todayTip = (float) Order::where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC)
            ->whereIn('orders.status', ['paid', 'payment_due'])
            ->sum('tip_amount');
        $todayCashSale = (float) ($todayPaymentTotals['cash'] ?? 0) - $todayTip;
        // Expenses by the date chosen on the expense form (expense_date)
        $todayExpense = (float) Expenses::whereDate('expenses.expense_date', $boundaries['calendar_date'])
            ->sum('amount');
        $todayCashInHand = $todayCashSale - $todayExpense;

        // --- Weekly / monthly chart ---
        $tillTodayUTC = $localNow->copy()->endOfDay()->setTimezone('UTC')->toDateTimeString();

        $salesData = Order::select(
            DB::raw("DATE(CONVERT_TZ(date_time, '+00:00', '{$utcOffset}')) as date"),
            DB::raw('SUM(total) as total_sales')
        )
            ->whereBetween('orders.date_time', [$monthStartUTC, $tillTodayUTC])
            ->where('status', 'paid')
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        $monthlyEarnings = Order::whereBetween('orders.date_time', [$monthStartUTC, $tillTodayUTC])
            ->where('status', 'paid')
            ->sum('total');
        $previousEarnings = Order::whereBetween('orders.date_time', [$prevMonthStartUTC, $prevMonthEndUTC])
            ->where('status', 'paid')
            ->sum('total');
        $chartPercentChange = calculatePercentChange($monthlyEarnings, $previousEarnings);

        // --- Today order list ---
        $ordersQuery = Order::withCount('items')->with(['table.area', 'waiter', 'orderType', 'customer', 'kot'])
            ->where('status', '<>', 'canceled')
            ->where('status', '<>', 'draft')
            ->orderBy('id', 'desc')
            ->where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC);
        if ($isWaiter) {
            $ordersQuery->where('waiter_id', user()->id);
        }
        $todayOrdersList = $ordersQuery->get();

        // --- Payment methods ---
        $paymentMethods = Payment::join('orders', 'payments.order_id', '=', 'orders.id')
            ->where('payments.payment_method', '<>', 'due')
            ->where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC)
            ->select('payments.payment_method', DB::raw('SUM(payments.amount) as total_amount'))
            ->groupBy('payments.payment_method')
            ->get()->sortBy('total_amount', SORT_REGULAR, true);

        // --- Top menu items (preserve legacy component logic) ---
        $menuQuery = MenuItem::withoutGlobalScope(AvailableMenuItemScope::class)->with(['orders' => function ($q) use ($startUTC, $endUTC) {
            return $q->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', 'paid')
                ->where('orders.date_time', '>=', $startUTC)
                ->where('orders.date_time', '<=', $endUTC);
        }])->get();

        $menuQuery->map(function ($order) {
            $order['total'] = $order->orders->sum('amount');

            return $order;
        });

        $topMenuItems = $menuQuery->filter(function ($order) {
            return ($order->total > 0);
        })->sortBy('total', SORT_REGULAR, true)->splice(0, 5);

        // --- Top tables ---
        $topTableOrders = Order::select('table_id', DB::raw('SUM(total) as total_price'))
            ->with('table.area')
            ->whereNotNull('table_id')
            ->where('orders.date_time', '>=', $startUTC)
            ->where('orders.date_time', '<=', $endUTC)
            ->groupBy('table_id')
            ->where('status', 'paid')
            ->get()->sortBy('total_price', SORT_REGULAR, true)->splice(0, 5);

        return [
            'todayOrderCount' => $todayOrderCount,
            'todayOrderPercentChange' => $todayOrderPercentChange,
            'todayEarningsTotal' => $todayEarningsTotal,
            'todayEarningsPercentChange' => $todayEarningsPercentChange,
            'todayCustomerCount' => $todayCustCount,
            'todayCustomerPercentChange' => $todayCustomerPercentChange,
            'averageDailyEarning' => $averageDailyEarning,
            'averageDailyPercentChange' => $averageDailyPercentChange,
            'todayBankTransfer' => $todayBankTransfer,
            'todayCashSale' => $todayCashSale,
            'todayExpense' => $todayExpense,
            'todayCashInHand' => $todayCashInHand,
            'salesData' => $salesData,
            'monthlyEarnings' => $monthlyEarnings,
            'chartPercentChange' => $chartPercentChange,
            'waiterOrders' => $todayOrdersList,
            'orders' => $todayOrdersList,
            'paymentMethods' => $paymentMethods,
            'menuItems' => $topMenuItems,
            'tableEarningsOrders' => $topTableOrders,
        ];
    }
}
