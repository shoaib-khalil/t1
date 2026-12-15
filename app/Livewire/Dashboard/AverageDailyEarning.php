<?php

namespace App\Livewire\Dashboard;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AverageDailyEarning extends Component
{

    public $orderCount;
    public $percentChange;
    
    public function mount()
    {
        // Calendar months in restaurant timezone (orders.date_time is UTC)
        $localNow = now(timezone());
        $daysInMonth = (int) $localNow->format('d');
        $previousMonth = $localNow->copy()->subMonthNoOverflow();
        $daysInPreviousMonth = $previousMonth->daysInMonth;

        $totalEarnings = Order::where('status', 'paid')
            ->whereBetween('orders.date_time', restaurantDayUtcRange($localNow->copy()->startOfMonth(), $localNow->copy()->endOfMonth()))
            ->sum('total');

        $totalPreviousEarnings = Order::where('status', 'paid')
            ->whereBetween('orders.date_time', restaurantDayUtcRange($previousMonth->copy()->startOfMonth(), $previousMonth->copy()->endOfMonth()))
            ->sum('total');

        $this->orderCount = ($totalEarnings / $daysInMonth);

        $averageDailyPreviousEarnings = $totalPreviousEarnings / $daysInPreviousMonth;

        $this->percentChange = calculatePercentChange($this->orderCount, $averageDailyPreviousEarnings);
    }

    public function render()
    {
        return view('livewire.dashboard.average-daily-earning');
    }

}
