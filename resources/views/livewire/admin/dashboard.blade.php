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
    <div class="max-w-[1400px] mx-auto space-y-6">
        <!-- Stats Top Bar -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="glass rounded-3xl p-8 flex flex-col justify-center border-white/10 hover:border-[#FF003C]/30 transition-all">
                <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">Active Licenses</span>
                <span class="text-4xl font-black text-[#FF003C] tracking-tighter">{{ $activeCount }}</span>
            </div>
            <div class="glass rounded-3xl p-8 flex flex-col justify-center border-white/10 hover:border-orange-500/30 transition-all">
                <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">Suspended</span>
                <span class="text-4xl font-black text-orange-500 tracking-tighter">{{ $terminatedCount }}</span>
            </div>
            <div class="glass rounded-3xl p-8 flex flex-col justify-center border-white/10 hover:border-red-600/30 transition-all">
                <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">Total Breaches</span>
                <span class="text-4xl font-black text-red-600 tracking-tighter">{{ $breachCount }}</span>
            </div>
            <div class="glass rounded-3xl p-8 flex flex-col justify-center border-white/10 hover:border-green-500/30 transition-all">
                <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">Platform Rev</span>
                <span class="text-4xl font-black text-green-500 tracking-tighter">${{ number_format($revenue, 2) }}</span>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left Side: Terminal -->
            <div class="lg:col-span-8">
                @livewire('admin.breach-terminal')
            </div>

            <!-- Right Side: Controls & Status -->
            <div class="lg:col-span-4 space-y-6">
                @livewire('admin.kill-switch')

                <div class="glass rounded-3xl p-8 overflow-hidden relative group">
                    <div class="absolute inset-0 bg-gradient-to-br from-[#FF003C]/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    <div class="flex items-center gap-3 mb-8">
                        <div class="w-8 h-8 rounded bg-white/5 border border-white/10 flex items-center justify-center text-xs">🚀</div>
                        <h4 class="text-xs font-black text-white uppercase tracking-widest">System Status</h4>
                    </div>
                    <div class="space-y-6">
                        <div class="space-y-2">
                            <div class="flex justify-between text-[10px] font-black uppercase tracking-widest">
                                <span class="text-gray-500">Core Load</span>
                                <span class="text-[#FF003C]">Optimized</span>
                            </div>
                            <div class="w-full bg-white/5 rounded-full h-1 overflow-hidden">
                                <div class="bg-gradient-to-r from-[#FF003C] to-orange-500 h-1 rounded-full shadow-[0_0_10px_rgba(255,0,60,0.4)]" style="width: 45%"></div>
                            </div>
                        </div>
                        <div class="pt-6 border-t border-white/5 space-y-4">
                            <a href="/admin/breach-logs" class="flex items-center justify-between text-[10px] text-[#FF003C] hover:text-white font-black uppercase tracking-widest transition-colors">
                                <span>Security History</span>
                                <span>→</span>
                            </a>
                            <a href="/admin/sellers" class="flex items-center justify-between text-[10px] text-green-500 hover:text-white font-black uppercase tracking-widest transition-colors">
                                <span>Payout Protocol</span>
                                <span>→</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom: Chart -->
        <div class="glass rounded-3xl p-12 overflow-hidden relative group">
            <div class="flex justify-between items-center mb-8">
                <h4 class="text-xs font-black text-gray-500 uppercase tracking-widest">Integrity Distribution</h4>
                <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse shadow-[0_0_8px_rgba(34,197,94,0.6)]"></div>
            </div>
            <div class="h-[300px] flex items-center justify-center">
                <div id="integrityChart"
                     class="w-full max-w-[400px]"
                     data-active="{{ $activeCount }}"
                     data-suspended="{{ $terminatedCount }}"
                     wire:ignore>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        document.addEventListener('livewire:navigated', () => {
            const chartEl = document.querySelector('#integrityChart');
            if (!chartEl) return;

            const active = parseInt(chartEl.dataset.active);
            const suspended = parseInt(chartEl.dataset.suspended);

            const options = {
                series: [active, suspended],
                chart: {
                    type: 'donut',
                    height: 300,
                    foreColor: '#555'
                },
                labels: ['Active', 'Suspended'],
                colors: ['#FF003C', '#f97316'],
                stroke: {
                    show: false
                },
                legend: {
                    position: 'bottom',
                    fontSize: '10px',
                    fontWeight: 900,
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '85%',
                            background: 'transparent',
                        }
                    }
                },
                dataLabels: {
                    enabled: false
                }
            };

            const chart = new ApexCharts(chartEl, options);
            chart.render();
        });
    </script>
</div>
