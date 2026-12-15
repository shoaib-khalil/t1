<?php

namespace App\Livewire\Dashboard;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class WeeklySalesChart extends Component
{

    public function render()
    {
        // Calendar months/days in restaurant timezone (orders.date_time is UTC)
        $localNow = now(timezone());
        $offset = $localNow->format('P');

        [$startOfMonth, $tillToday] = restaurantDayUtcRange($localNow->copy()->startOfMonth(), $localNow);
        [$startOfLastMonth, $endOfLastMonth] = restaurantDayUtcRange(
            $localNow->copy()->subMonthNoOverflow()->startOfMonth(),
            $localNow->copy()->subMonthNoOverflow()->endOfMonth()
        );

        $salesData = Order::select(
            DB::raw("DATE(CONVERT_TZ(date_time, '+00:00', '{$offset}')) as date"),
            DB::raw('SUM(total) as total_sales')
        )
            ->whereBetween('orders.date_time', [$startOfMonth, $tillToday])
            ->where('status', 'paid')
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        $monthlyEarnings = Order::whereBetween('orders.date_time', [$startOfMonth, $tillToday])
            ->where('status', 'paid')
            ->sum('total');

        $previousEarnings = Order::whereBetween('orders.date_time', [$startOfLastMonth, $endOfLastMonth])
            ->where('status', 'paid')
            ->sum('total');

        $percentChange = calculatePercentChange($monthlyEarnings, $previousEarnings);

        return view('livewire.dashboard.weekly-sales-chart', [
            'salesData' => $salesData,
            'monthlyEarnings' => $monthlyEarnings,
            'percentChange' => $percentChange,
        ]);
    }

}
