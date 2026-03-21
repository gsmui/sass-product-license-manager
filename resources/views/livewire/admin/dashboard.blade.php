<?php

use function Livewire\Volt\{state};
use App\Models\License;
use App\Models\BreachLog;
use App\Models\User;

state([
    'activeCount' => fn () => License::where('is_active', true)->count(),
    'terminatedCount' => fn () => License::where('is_active', false)->count(),
    'breachCount' => fn () => BreachLog::count(),
    'revenue' => fn () => User::sum('available_balance') + User::sum('pending_balance'),
]);

?>

<div class="min-h-screen bg-[#050505] text-white p-8">
    <div class="grid grid-cols-12 grid-rows-12 gap-6 h-[calc(100vh-4rem)]">
        <!-- Stats Bento -->
        <div class="col-span-3 row-span-2 bg-gray-900/40 backdrop-blur-md rounded-2xl border border-white/5 p-6 flex flex-col justify-center">
            <span class="text-xs uppercase text-gray-500 font-bold tracking-widest">Active Licenses</span>
            <span class="text-4xl font-black text-[#FF003C]">{{ $activeCount }}</span>
        </div>
        <div class="col-span-3 row-span-2 bg-gray-900/40 backdrop-blur-md rounded-2xl border border-white/5 p-6 flex flex-col justify-center">
            <span class="text-xs uppercase text-gray-500 font-bold tracking-widest">Terminated</span>
            <span class="text-4xl font-black text-orange-500">{{ $terminatedCount }}</span>
        </div>
        <div class="col-span-3 row-span-2 bg-gray-900/40 backdrop-blur-md rounded-2xl border border-white/5 p-6 flex flex-col justify-center">
            <span class="text-xs uppercase text-gray-500 font-bold tracking-widest">Total Breaches</span>
            <span class="text-4xl font-black text-red-600">{{ $breachCount }}</span>
        </div>
        <div class="col-span-3 row-span-2 bg-gray-900/40 backdrop-blur-md rounded-2xl border border-white/5 p-6 flex flex-col justify-center">
            <span class="text-xs uppercase text-gray-500 font-bold tracking-widest">Platform Rev</span>
            <span class="text-4xl font-black text-green-500">${{ number_format($revenue, 2) }}</span>
        </div>

        <!-- Live Terminal -->
        <div class="col-span-8 row-span-6">
            @livewire('admin.breach-terminal')
        </div>

        <!-- Chart Bento -->
        <div class="col-span-8 row-span-4 bg-gray-900/40 backdrop-blur-md rounded-2xl border border-white/5 p-6 overflow-hidden">
            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-4">Integrity Distribution</h4>
            <div id="integrityChart"></div>
        </div>

        <!-- Controls -->
        <div class="col-span-4 row-span-10 flex flex-col gap-6">
            @livewire('admin.kill-switch')

            <div class="flex-grow bg-gray-900/40 backdrop-blur-md rounded-2xl border border-white/5 p-6 overflow-hidden relative group">
                <div class="absolute inset-0 bg-gradient-to-br from-[#FF003C]/10 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <h4 class="text-sm font-bold text-gray-400 mb-4 uppercase">System Status</h4>
                <div class="space-y-4">
                    <div class="w-full bg-gray-800 rounded-full h-1">
                        <div class="bg-[#FF003C] h-1 rounded-full shadow-[0_0_8px_#FF003C]" style="width: 85%"></div>
                    </div>
                    <p class="text-[10px] text-gray-500 uppercase">Load: 0.24 | Up: 99.9%</p>
                    <div class="mt-4 pt-4 border-t border-white/5">
                        <a href="/admin/breach-logs" class="text-xs text-[#FF003C] hover:underline font-bold uppercase tracking-widest">View History →</a>
                    </div>
                    <div>
                        <a href="/admin/sellers" class="text-xs text-green-500 hover:underline font-bold uppercase tracking-widest">Manage Payouts →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        document.addEventListener('livewire:navigated', () => {
            var options = {
                series: [{{ $activeCount }}, {{ $terminatedCount }}],
                chart: {
                    type: 'donut',
                    height: 250,
                    foreColor: '#555'
                },
                labels: ['Active', 'Suspended'],
                colors: ['#FF003C', '#f97316'],
                stroke: { show: false },
                dataLabels: { enabled: false },
                legend: { position: 'bottom' }
            };
            var chart = new ApexCharts(document.querySelector("#integrityChart"), options);
            chart.render();
        });
    </script>
</div>
