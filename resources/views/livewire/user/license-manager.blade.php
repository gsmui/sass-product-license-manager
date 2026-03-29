<?php

use function Livewire\Volt\{state, mount, computed};
use App\Models\License;
use App\Services\LicenseService;

state(['licenseId' => '', 'domain' => '', 'ip' => '', 'hwid' => '', 'message' => '', 'error' => '']);

mount(function ($licenseId) {
    $license = License::findOrFail($licenseId);
    $this->licenseId = $licenseId;
    $this->domain = $license->domain_lock;
    $this->ip = $license->ip_lock;
    $this->hwid = $license->hwid_lock;
});

$license = computed(fn () => License::find($this->licenseId));

$updateLock = function (LicenseService $licenseService) {
    $this->message = '';
    $this->error = '';

    // Check cooldown before processing
    $cooldownDays = 30;
    if ($this->license()->last_cooldown_at && $this->license()->last_cooldown_at->diffInDays(now()) < $cooldownDays) {
        $this->error = "Cooldown active. You can update your locks again in " . ($cooldownDays - $this->license()->last_cooldown_at->diffInDays(now())) . " days.";
        return;
    }

    $result = $licenseService->updateLock($this->license(), $this->domain, $this->ip);

    if ($result['success']) {
        // Update HWID separately as it's not in the default service method
        $this->license()->update(['hwid_lock' => $this->hwid]);
        $this->message = "Origin updated successfully. Cooldown started.";
    } else {
        $this->error = $result['error'];
    }
};

$cooldownActive = computed(function () {
    $cooldownDays = 30;
    return $this->license()->last_cooldown_at && $this->license()->last_cooldown_at->diffInDays(now()) < $cooldownDays;
});

?>

<div class="bg-gray-900/60 p-8 rounded-3xl border border-white/10 backdrop-blur-3xl glass shadow-[0_30px_60px_-15px_rgba(0,0,0,0.5)]">
    <div class="flex items-center gap-4 mb-8">
        <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-[#FF003C] to-orange-500 p-[1px]">
            <div class="w-full h-full bg-[#050505] rounded-xl flex items-center justify-center font-bold text-xs">LIC</div>
        </div>
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">{{ $this->license->license_key }}</h2>
            <p class="text-xs text-gray-400 uppercase tracking-widest">{{ $this->license->product->name }}</p>
        </div>
    </div>

    <div class="space-y-6">
        <div class="group">
            <label class="block text-[10px] uppercase text-gray-500 font-black mb-1 tracking-widest group-focus-within:text-[#FF003C] transition-colors">Target Domain</label>
            <input type="text" wire:model="domain" placeholder="example.com"
                   class="w-full bg-black/40 border border-white/5 p-4 rounded-xl text-white focus:outline-none focus:border-[#FF003C]/50 transition-all placeholder:text-gray-800">
        </div>

        <div class="group">
            <label class="block text-[10px] uppercase text-gray-500 font-black mb-1 tracking-widest group-focus-within:text-[#FF003C] transition-colors">Hosting IP</label>
            <input type="text" wire:model="ip" placeholder="192.168.1.1"
                   class="w-full bg-black/40 border border-white/5 p-4 rounded-xl text-white focus:outline-none focus:border-[#FF003C]/50 transition-all placeholder:text-gray-800">
        </div>

        <div class="group">
            <label class="block text-[10px] uppercase text-gray-500 font-black mb-1 tracking-widest group-focus-within:text-[#FF003C] transition-colors">Hardware ID (HWID)</label>
            <input type="text" wire:model="hwid" placeholder="MAC-ADDR-OR-SERIAL"
                   class="w-full bg-black/40 border border-white/5 p-4 rounded-xl text-white focus:outline-none focus:border-[#FF003C]/50 transition-all placeholder:text-gray-800">
        </div>

        <button wire:click="updateLock"
                @if($this->cooldownActive) disabled @endif
                class="w-full bg-[#FF003C] hover:bg-[#D00030] text-white font-black py-4 rounded-xl uppercase tracking-widest transition-all active:scale-95 disabled:opacity-50 disabled:grayscale disabled:cursor-not-allowed shadow-[0_0_30px_rgba(255,0,0,0.2)]">
            Update Origin Security
        </button>

        @if($message) <div class="text-green-500 text-center text-xs font-bold uppercase tracking-wider animate-bounce">{{ $message }}</div> @endif
        @if($error) <div class="text-red-500 text-center text-xs font-bold uppercase tracking-wider">{{ $error }}</div> @endif
    </div>

    <div class="mt-8 pt-8 border-t border-white/5 flex justify-between text-[10px] text-gray-600 uppercase font-bold tracking-widest">
        <span>Cooldown: 30 Days</span>
        <span>Last Change: {{ $this->license->last_cooldown_at?->diffForHumans() ?? 'Never' }}</span>
    </div>
</div>
