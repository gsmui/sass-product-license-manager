<?php

use function Livewire\Volt\{state};
use App\Models\User;
use App\Models\License;

state(['userId' => '', 'status' => '']);

$killAll = function () {
    $user = User::find($this->userId);
    if ($user) {
        $user->licenses()->update(['is_active' => false]);
        $user->update(['status' => 'suspended']);
        $this->status = "GLOBAL KILL SWITCH TRIGGERED: All licenses for User #{$this->userId} terminated and user suspended.";
    } else {
        $this->status = "Error: User not found.";
    }
};

?>

<div class="bg-gray-900/50 backdrop-blur-xl p-6 rounded-2xl border border-red-600/30 glass">
    <h3 class="text-xl font-bold text-red-500 mb-4 flex items-center">
        <span class="mr-2">⚠️</span> MASTER KILL SWITCH
    </h3>
    <div class="flex flex-col gap-4">
        <input type="text" wire:model="userId" placeholder="Enter User ID to Nuke"
               class="bg-black/50 border border-red-900 text-red-500 p-2 rounded focus:outline-none focus:ring-1 focus:ring-red-500">

        <button wire:click="killAll"
                class="bg-red-600 hover:bg-red-700 text-white font-black py-3 rounded uppercase tracking-tighter transition-all active:scale-95 shadow-[0_0_20px_rgba(220,38,38,0.4)]">
            EXECUTE TERMINATION
        </button>

        @if($status)
            <div class="text-xs text-red-400 font-mono animate-pulse">
                {{ $status }}
            </div>
        @endif
    </div>
</div>
