<div>
    <div class="p-4 bg-white block sm:flex items-center justify-between dark:bg-gray-800 dark:border-gray-700">
        <div class="w-full mb-1">
            <div class="mb-4">
                <h1 class="text-base font-semibold text-gray-900 dark:text-white">@lang('modules.closingReport.title')</h1>
            </div>
            <div class="items-center justify-between block sm:flex gap-3">
                <div class="lg:flex gap-2 items-center mb-4 sm:mb-0">
                    <x-select id="dateRangeType" class="block w-fit" wire:model="dateRangeType" wire:change="setDateRange">
                        <option value="today">@lang('app.today')</option>
                        <option value="yesterday">@lang('app.yesterday')</option>
                        <option value="currentWeek">@lang('app.currentWeek')</option>
                        <option value="lastWeek">@lang('app.lastWeek')</option>
                        <option value="last7Days">@lang('app.last7Days')</option>
                        <option value="currentMonth">@lang('app.currentMonth')</option>
                        <option value="lastMonth">@lang('app.lastMonth')</option>
                        <option value="currentYear">@lang('app.currentYear')</option>
                    </x-select>

                    <div id="date-range-picker" class="flex flex-col w-full gap-2 sm:flex-row">
                        <div class="relative flex-1">
                            <x-datepicker wire:model.live='startDate' placeholder="@lang('app.selectStartDate')" />
                        </div>
                        <span class="self-center hidden text-gray-500 sm:block">@lang('app.to')</span>
                        <div class="relative flex-1">
                            <x-datepicker wire:model.live='endDate' placeholder="@lang('app.selectEndDate')" />
                        </div>
                    </div>
                </div>

                <a href="javascript:;"
                    onclick="window.open('{{ route('reports.closing.print', ['start' => $startDate, 'end' => $endDate]) }}', 'closingPrint', 'width=400,height=700')"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-white bg-skin-base rounded-lg hover:bg-skin-base/80">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/>
                    </svg>
                    @lang('modules.closingReport.printClosing')
                </a>
            </div>
        </div>
    </div>

    <div class="p-4 space-y-4" wire:loading.class.delay="opacity-50">
        {{-- Top summary cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="p-4 bg-white border border-gray-200 rounded-lg shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <p class="text-sm text-gray-500 dark:text-gray-400">@lang('modules.closingReport.totalSale')</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-white">{{ currency_format($report['totalSale'], $currencyId) }}</p>
            </div>
            <div class="p-4 bg-white border border-gray-200 rounded-lg shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <p class="text-sm text-gray-500 dark:text-gray-400">@lang('modules.closingReport.totalOrders')</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-white">{{ $report['totalOrders'] }}</p>
            </div>
            <div class="p-4 bg-white border border-gray-200 rounded-lg shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <p class="text-sm text-gray-500 dark:text-gray-400">@lang('modules.closingReport.saleExcludingTip')</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-white">{{ currency_format($report['saleExcludingTip'], $currencyId) }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">@lang('modules.closingReport.tip'): {{ currency_format($report['tip'], $currencyId) }}</p>
            </div>
            <div class="p-4 border rounded-lg shadow-sm bg-green-50 border-green-200 dark:bg-green-900/30 dark:border-green-800">
                <p class="text-sm text-green-700 dark:text-green-300">@lang('modules.closingReport.cashInHand')</p>
                <p class="mt-1 text-2xl font-bold {{ $report['cashInHand'] < 0 ? 'text-red-600' : 'text-green-700 dark:text-green-300' }}">{{ currency_format($report['cashInHand'], $currencyId) }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            {{-- Sale by payment method --}}
            <div class="bg-white border border-gray-200 rounded-lg shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <h3 class="px-4 py-3 text-sm font-semibold text-gray-900 border-b dark:text-white dark:border-gray-700">@lang('modules.closingReport.paymentBreakdown')</h3>
                <table class="min-w-full text-sm">
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-gray-700 dark:text-gray-300">
                        @if ($report['tip'] > 0)
                            <tr class="text-gray-500 dark:text-gray-400"><td class="px-4 py-2">@lang('modules.closingReport.cashReceived')</td><td class="px-4 py-2 text-end">{{ currency_format($report['cashReceived'], $currencyId) }}</td></tr>
                            <tr class="text-gray-500 dark:text-gray-400"><td class="px-4 py-2">@lang('modules.closingReport.lessTip')</td><td class="px-4 py-2 text-end text-red-600">- {{ currency_format($report['tip'], $currencyId) }}</td></tr>
                        @endif
                        <tr><td class="px-4 py-2">@lang('modules.closingReport.cash')</td><td class="px-4 py-2 text-end">{{ currency_format($report['cash'], $currencyId) }}</td></tr>
                        <tr><td class="px-4 py-2">@lang('modules.closingReport.card')</td><td class="px-4 py-2 text-end">{{ currency_format($report['card'], $currencyId) }}</td></tr>
                        <tr><td class="px-4 py-2">@lang('modules.closingReport.bankTransfer')</td><td class="px-4 py-2 text-end">{{ currency_format($report['bankTransfer'], $currencyId) }}</td></tr>
                        @if ($report['upi'] > 0)
                            <tr><td class="px-4 py-2">@lang('modules.closingReport.upi')</td><td class="px-4 py-2 text-end">{{ currency_format($report['upi'], $currencyId) }}</td></tr>
                        @endif
                        @if ($report['other'] > 0)
                            <tr><td class="px-4 py-2">@lang('modules.closingReport.other')</td><td class="px-4 py-2 text-end">{{ currency_format($report['other'], $currencyId) }}</td></tr>
                        @endif
                        <tr class="font-semibold bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white"><td class="px-4 py-2">@lang('modules.closingReport.saleExcludingTip')</td><td class="px-4 py-2 text-end">{{ currency_format($report['saleExcludingTip'], $currencyId) }}</td></tr>
                    </tbody>
                </table>
            </div>

            {{-- Expenses --}}
            <div class="bg-white border border-gray-200 rounded-lg shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <h3 class="px-4 py-3 text-sm font-semibold text-gray-900 border-b dark:text-white dark:border-gray-700">@lang('modules.closingReport.expenses')</h3>
                <table class="min-w-full text-sm">
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-gray-700 dark:text-gray-300">
                        @forelse ($report['expenses'] as $expense)
                            <tr><td class="px-4 py-2">{{ $expense['name'] }}</td><td class="px-4 py-2 text-end">{{ currency_format($expense['amount'], $currencyId) }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-3 text-center text-gray-500">@lang('modules.closingReport.noExpenses')</td></tr>
                        @endforelse
                        <tr class="font-semibold bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white"><td class="px-4 py-2">@lang('modules.closingReport.totalExpense')</td><td class="px-4 py-2 text-end">{{ currency_format($report['totalExpense'], $currencyId) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Closing calculation --}}
        <div class="bg-white border border-gray-200 rounded-lg shadow-sm dark:bg-gray-800 dark:border-gray-700">
            <h3 class="px-4 py-3 text-sm font-semibold text-gray-900 border-b dark:text-white dark:border-gray-700">@lang('modules.closingReport.closingSummary')</h3>
            <table class="min-w-full text-sm">
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-gray-700 dark:text-gray-300">
                    <tr><td class="px-4 py-2">@lang('modules.closingReport.saleExcludingTip')</td><td class="px-4 py-2 text-end">{{ currency_format($report['saleExcludingTip'], $currencyId) }}</td></tr>
                    <tr><td class="px-4 py-2">@lang('modules.closingReport.lessExpense')</td><td class="px-4 py-2 text-end text-red-600">- {{ currency_format($report['totalExpense'], $currencyId) }}</td></tr>
                    <tr class="font-semibold text-gray-900 dark:text-white"><td class="px-4 py-2">@lang('modules.closingReport.netTotal')</td><td class="px-4 py-2 text-end">{{ currency_format($report['netTotal'], $currencyId) }}</td></tr>
                    <tr><td class="px-4 py-2">@lang('modules.closingReport.cashSale')</td><td class="px-4 py-2 text-end">{{ currency_format($report['cash'], $currencyId) }}</td></tr>
                    <tr><td class="px-4 py-2">@lang('modules.closingReport.lessExpense')</td><td class="px-4 py-2 text-end text-red-600">- {{ currency_format($report['totalExpense'], $currencyId) }}</td></tr>
                    <tr class="text-base font-bold bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-300"><td class="px-4 py-3">@lang('modules.closingReport.cashInHand')</td><td class="px-4 py-3 text-end">{{ currency_format($report['cashInHand'], $currencyId) }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
