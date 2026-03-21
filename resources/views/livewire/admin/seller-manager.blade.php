<?php

use function Livewire\Volt\{state, computed};
use App\Models\User;
use App\Models\PayoutLog;
use App\Services\AdminActionService;

state(['search' => '']);

$sellers = computed(function () {
    return User::where('name', 'like', '%' . $this->search . '%')
        ->where(function($q) {
            $q->where('available_balance', '>', 0)->orWhere('pending_balance', '>', 0);
        })->get();
});

$processPayout = function ($userId, AdminActionService $service) {
    $user = User::findOrFail($userId);
    $result = $service->releaseSettlement($user);

    if ($result['success']) {
        session()->flash('payout_success', "SETTLEMENT_RELEASED: $" . number_format($result['amount'], 2));
    } else {
        session()->flash('payout_error', $result['error']);
    }
};

?>

<div class="space-y-12">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-4xl font-black uppercase tracking-tighter">Settlement <span class="text-green-500">Protocol</span></h1>
            <p class="text-gray-500 text-sm mt-2">Manage entity balances and execute payout distributions.</p>
        </div>

        <div class="flex gap-4">
             <div class="relative group">
                <input type="text" wire:model.live="search" placeholder="Search sellers..."
                       class="bg-black/50 border border-white/10 text-white px-6 py-4 rounded-xl focus:border-green-500 outline-none text-xs uppercase font-black tracking-widest min-w-[300px] transition-all group-hover:border-white/20">
             </div>
             <div class="glass px-6 py-4 rounded-2xl border-white/5 whitespace-nowrap">
                <div class="text-[10px] uppercase font-black text-gray-500 tracking-widest mb-1">Total Liquidity</div>
                <div class="text-xl font-black text-green-500 tracking-tighter">${{ number_format(App\Models\User::sum('available_balance'), 2) }}</div>
            </div>
        </div>
    </div>

    @if (session()->has('payout_success'))
        <div class="p-4 rounded-xl bg-green-500/10 border border-green-500/20 text-green-500 text-[10px] font-black uppercase tracking-[0.2em] animate-pulse">
            {{ session('payout_success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @forelse($this->sellers as $seller)
            <div class="glass p-8 rounded-3xl relative overflow-hidden group hover:border-green-500/30 transition-all">
                <div class="absolute top-0 right-0 w-32 h-32 bg-green-600/5 blur-[60px] -z-10 group-hover:bg-green-600/10 transition-colors"></div>

                <div class="flex items-center gap-4 mb-8">
                    <div class="w-10 h-10 rounded-xl bg-white/5 border border-white/10 flex items-center justify-center text-xl shadow-sm">👤</div>
                    <div>
                        <h3 class="text-xl font-black tracking-tighter text-white">{{ $seller->name }}</h3>
                        <p class="text-[9px] font-black text-gray-600 uppercase tracking-[0.2em]">Entity_ID: #{{ $seller->id }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-8">
                    <div class="glass p-5 rounded-2xl border-white/5 group-hover:bg-black/40 transition-colors">
                        <div class="text-[9px] uppercase text-gray-500 font-black mb-1 tracking-widest">Liquid</div>
                        <div class="text-lg font-black text-green-500 tracking-tighter">${{ number_format($seller->available_balance, 2) }}</div>
                    </div>
                    <div class="glass p-5 rounded-2xl border-white/5 group-hover:bg-black/40 transition-colors">
                        <div class="text-[9px] uppercase text-gray-500 font-black mb-1 tracking-widest">Escrow</div>
                        <div class="text-lg font-black text-orange-500 tracking-tighter">${{ number_format($seller->pending_balance, 2) }}</div>
                    </div>
                </div>

                <button wire:click="processPayout({{ $seller->id }})"
                        @disabled($seller->available_balance <= 0)
                        class="w-full inline-flex items-center justify-center py-4 rounded-xl bg-white/5 border border-white/10 hover:bg-green-600 hover:border-green-600 text-white font-black text-[10px] uppercase tracking-widest transition-all active:scale-95 disabled:opacity-10 disabled:grayscale disabled:cursor-not-allowed shadow-sm">
                    Release Settlements
                </button>
            </div>
        @empty
            <div class="lg:col-span-3 glass p-20 rounded-3xl border-white/5 text-center flex flex-col items-center justify-center opacity-30">
                <div class="text-6xl mb-6">💰</div>
                <h3 class="text-xl font-black uppercase tracking-tighter text-white">No Pending Settlements</h3>
                <p class="text-[10px] uppercase font-bold tracking-widest text-gray-500 mt-2">All entity balances are currently zero or non-distributed.</p>
            </div>
        @endforelse
    </div>
</div>
