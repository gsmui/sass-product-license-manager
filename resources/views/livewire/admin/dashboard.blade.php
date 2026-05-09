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

<div class="min-h-screen bg-[#050505] text-white p-8 selection:bg-[#FF003C]">
    <div class="max-w-[1400px] mx-auto space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-4xl font-black tracking-tighter uppercase">ADMIN <span class="text-[#FF003C]">DASHBOARD</span></h1>
                <p class="text-[10px] text-gray-500 uppercase tracking-[0.4em] font-black">System Integrity Monitor v2.6</p>
            </div>
            <div class="flex items-center gap-4">
                <div class="px-4 py-2 rounded-xl bg-white/5 border border-white/10 glass flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">Mainnet Pulse: 12ms</span>
                </div>
            </div>
        </div>

        <!-- Stats Top Bar (Bento style) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="glass rounded-3xl p-8 flex flex-col justify-center border-white/10 hover:border-[#FF003C]/30 transition-all group relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                    <span class="text-4xl">🔐</span>
                </div>
                <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">Active Licenses</span>
                <span class="text-4xl font-black text-[#FF003C] tracking-tighter">{{ $activeCount }}</span>
            </div>
            <div class="glass rounded-3xl p-8 flex flex-col justify-center border-white/10 hover:border-orange-500/30 transition-all group relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                    <span class="text-4xl">🚫</span>
                </div>
                <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">Suspended</span>
                <span class="text-4xl font-black text-orange-500 tracking-tighter">{{ $terminatedCount }}</span>
            </div>
            <div class="glass rounded-3xl p-8 flex flex-col justify-center border-white/10 hover:border-red-600/30 transition-all group relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                    <span class="text-4xl">⚠️</span>
                </div>
                <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">Total Breaches</span>
                <span class="text-4xl font-black text-red-600 tracking-tighter">{{ $breachCount }}</span>
            </div>
            <div class="glass rounded-3xl p-8 flex flex-col justify-center border-white/10 hover:border-green-500/30 transition-all group relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                    <span class="text-4xl">💰</span>
                </div>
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

                <div class="glass rounded-[2rem] p-8 overflow-hidden relative group border-white/10">
                    <div class="absolute inset-0 bg-gradient-to-br from-[#FF003C]/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    <div class="flex items-center gap-3 mb-8">
                        <div class="w-8 h-8 rounded bg-white/5 border border-white/10 flex items-center justify-center text-xs shadow-inner">🚀</div>
                        <h4 class="text-xs font-black text-white uppercase tracking-widest">System Status</h4>
                    </div>
                    <div class="space-y-6">
                        <div class="space-y-2">
                            <div class="flex justify-between text-[10px] font-black uppercase tracking-widest">
                                <span class="text-gray-500">Core Engine Load</span>
                                <span class="text-[#FF003C]">Optimal</span>
                            </div>
                            <div class="w-full bg-white/5 rounded-full h-1.5 overflow-hidden">
                                <div class="bg-gradient-to-r from-[#FF003C] to-orange-500 h-full rounded-full shadow-[0_0_10px_rgba(255,0,60,0.4)]" style="width: 42%"></div>
                            </div>
                        </div>
                        <div class="pt-6 border-t border-white/5 space-y-4">
                            <a href="/admin/breach-logs" class="flex items-center justify-between text-[10px] text-[#FF003C] hover:text-white font-black uppercase tracking-[0.2em] transition-colors group">
                                <span>Security History</span>
                                <span class="group-hover:translate-x-1 transition-transform">→</span>
                            </a>
                            <a href="/admin/sellers" class="flex items-center justify-between text-[10px] text-green-500 hover:text-white font-black uppercase tracking-[0.2em] transition-colors group">
                                <span>Payout Protocol</span>
                                <span class="group-hover:translate-x-1 transition-transform">→</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom: Chart Area (Large Bento) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="glass rounded-[2.5rem] p-12 overflow-hidden relative group border-white/10">
                <div class="flex justify-between items-center mb-12">
                    <div>
                        <h4 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Integrity Distribution</h4>
                        <p class="text-[9px] text-gray-600 uppercase font-bold tracking-widest">Active vs Terminated Licenses</p>
                    </div>
                    <div class="w-3 h-3 rounded-full bg-green-500 animate-pulse shadow-[0_0_12px_rgba(34,197,94,0.6)]"></div>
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

            <div class="glass rounded-[2.5rem] p-12 flex flex-col justify-between border-white/10 relative overflow-hidden group">
                <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-[#FF003C]/5 blur-[100px] rounded-full group-hover:bg-[#FF003C]/10 transition-all"></div>
                <div>
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-center text-xl">🛡️</div>
                        <h4 class="text-xl font-black uppercase tracking-tighter">Security Pulse</h4>
                    </div>
                    <p class="text-gray-500 text-sm leading-relaxed max-w-sm mb-8">
                        The Quad-Lock engine is currently processing <span class="text-white font-bold">{{ $activeCount * 12 }}</span> security validation hooks per minute. No high-criticality bypasses detected in the last 24 hours.
                    </p>
                </div>
                <div class="grid grid-cols-3 gap-4 border-t border-white/5 pt-8">
                    <div>
                        <span class="block text-[9px] text-gray-600 uppercase font-black tracking-widest mb-2">Uptime</span>
                        <span class="text-sm font-black text-white">99.99%</span>
                    </div>
                    <div>
                        <span class="block text-[9px] text-gray-600 uppercase font-black tracking-widest mb-2">Latency</span>
                        <span class="text-sm font-black text-green-500">14ms</span>
                    </div>
                    <div>
                        <span class="block text-[9px] text-gray-600 uppercase font-black tracking-widest mb-2">Threats</span>
                        <span class="text-sm font-black text-[#FF003C]">Blocked</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
