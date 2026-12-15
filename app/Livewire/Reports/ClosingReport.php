<?php

namespace App\Livewire\Reports;

use App\Services\ClosingReportService;
use Carbon\Carbon;
use Livewire\Attributes\On;
use Livewire\Component;

class ClosingReport extends Component
{
    public $dateRangeType = 'today';
    public $startDate;
    public $endDate;

    public function mount()
    {
        abort_unless(in_array('Report', restaurant_modules()), 403);
        abort_unless(user_can('Show Reports'), 403);

        $this->setDateRange();
    }

    public function setDateRange()
    {
        $tz = timezone();
        $now = Carbon::now($tz);

        $ranges = [
            'today' => [$now->copy(), $now->copy()],
            'yesterday' => [$now->copy()->subDay(), $now->copy()->subDay()],
            'currentWeek' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'lastWeek' => [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()],
            'last7Days' => [$now->copy()->subDays(7), $now->copy()],
            'currentMonth' => [$now->copy()->startOfMonth(), $now->copy()],
            'lastMonth' => [$now->copy()->subMonth()->startOfMonth(), $now->copy()->subMonth()->endOfMonth()],
            'currentYear' => [$now->copy()->startOfYear(), $now->copy()],
        ];

        [$start, $end] = $ranges[$this->dateRangeType] ?? $ranges['today'];
        $dateFormat = restaurant()->date_format ?? 'd-m-Y';

        $this->startDate = $start->format($dateFormat);
        $this->endDate = $end->format($dateFormat);
    }

    #[On('setStartDate')]
    public function setStartDate($start)
    {
        $this->startDate = $start;
    }

    #[On('setEndDate')]
    public function setEndDate($end)
    {
        $this->endDate = $end;
    }

    public function render()
    {
        return view('livewire.reports.closing-report', [
            'report' => ClosingReportService::calculate($this->startDate, $this->endDate),
            'currencyId' => restaurant()->currency_id,
        ]);
    }
}
