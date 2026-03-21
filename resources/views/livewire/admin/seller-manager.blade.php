<?php

use function Livewire\Volt\{state};
use App\Models\User;
use App\Models\PayoutLog;

state(['sellers' => fn () => User::where('status', 'active')->where(function($q) {
    $q->where('available_balance', '>', 0)->orWhere('pending_balance', '>', 0);
})->get()]);

$processPayout = function ($userId) {
    $user = User::findOrFail($userId);
    if ($user->available_balance > 0) {
        $amount = $user->available_balance;
        PayoutLog::create(['user_id' => $userId, 'amount' => $amount, 'status' => 'processed']);
        $user->update(['available_balance' => 0]);
        $this->sellers = User::where('status', 'active')->get(); // refresh
    }
};

?>

<div class="bg-[#050505] min-h-screen p-8 text-white">
    <div class="flex items-center gap-4 mb-12">
        <h1 class="text-4xl font-black uppercase tracking-tighter">SELLER <span class="text-green-500">WALLET</span></h1>
        <div class="h-[2px] flex-grow bg-gradient-to-r from-green-500 to-transparent"></div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @foreach($sellers as $seller)
            <div class="glass p-8 rounded-3xl relative overflow-hidden group">
                <div class="absolute top-0 right-0 w-32 h-32 bg-green-500/5 blur-[60px]"></div>

                <h3 class="text-xl font-black mb-6">{{ $seller->name }}</h3>

                <div class="grid grid-cols-2 gap-4 mb-8">
                    <div class="bg-black/40 p-4 rounded-2xl border border-white/5">
                        <div class="text-[10px] uppercase text-gray-500 font-bold mb-1">Available</div>
                        <div class="text-lg font-black text-green-500">${{ number_format($seller->available_balance, 2) }}</div>
                    </div>
                    <div class="bg-black/40 p-4 rounded-2xl border border-white/5">
                        <div class="text-[10px] uppercase text-gray-500 font-bold mb-1">Pending</div>
                        <div class="text-lg font-black text-orange-500">${{ number_format($seller->pending_balance, 2) }}</div>
                    </div>
                </div>

                <button wire:click="processPayout({{ $seller->id }})"
                        class="w-full bg-white/5 hover:bg-green-600 text-white font-black py-4 rounded-xl uppercase tracking-widest transition-all active:scale-95 disabled:opacity-20 border border-white/10 hover:border-green-500/50">
                    Process Payout
                </button>
            </div>
        @endforeach
    </div>
</div>
