<?php

use function Livewire\Volt\{state};
use App\Models\License;
use App\Models\BreachLog;
use App\Models\User;

state([
    'activeCount' => fn () => License::where('is_active', true)->count(),
    'terminatedCount' => fn () => License::where('is_active', false)->count(),
    'breachCount' => fn () => BreachLog::count(),
    'revenue' => fn () => User::sum('balance'),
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
        <div class="col-span-8 row-span-10">
            @livewire('admin.breach-terminal')
        </div>

        <!-- Controls -->
        <div class="col-span-4 row-span-10 flex flex-col gap-6">
            @livewire('admin.kill-switch')

            <div class="flex-grow bg-gray-900/40 backdrop-blur-md rounded-2xl border border-white/5 p-6 overflow-hidden relative group">
                <div class="absolute inset-0 bg-gradient-to-br from-[#FF003C]/10 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <h4 class="text-sm font-bold text-gray-400 mb-4 uppercase">System Integrity</h4>
                <div class="space-y-4">
                    <div class="w-full bg-gray-800 rounded-full h-1">
                        <div class="bg-[#FF003C] h-1 rounded-full shadow-[0_0_8px_#FF003C]" style="width: 85%"></div>
                    </div>
                    <p class="text-[10px] text-gray-500 uppercase">Load: 0.24 | Up: 99.9%</p>
                </div>
            </div>
        </div>
    </div>
</div>
