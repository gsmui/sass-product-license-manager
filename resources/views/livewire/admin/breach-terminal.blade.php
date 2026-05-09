<?php

use function Livewire\Volt\{state, on};
use App\Models\BreachLog;

state(['logs' => fn () => BreachLog::with(['user', 'license'])->latest()->limit(50)->get()]);

on(['breach-detected' => function () {
    $this->logs = BreachLog::with(['user', 'license'])->latest()->limit(50)->get();
}]);

?>

<div wire:poll.5s class="bg-black text-green-500 font-mono p-4 rounded-3xl border border-red-500/30 shadow-[0_0_40px_rgba(255,0,0,0.1)] h-[450px] overflow-y-auto bento-card relative">
    <div class="sticky top-0 bg-black/90 backdrop-blur-sm mb-4 border-b border-red-900/50 pb-2 text-red-500 uppercase tracking-[0.3em] text-[10px] font-black flex justify-between items-center z-10">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
            <span>Live Breach Terminal v2.6</span>
        </div>
        <span class="text-gray-600">SECURE_CHANNEL_ALPHA</span>
    </div>

    <div class="space-y-2">
        @forelse($logs as $log)
            <div class="text-[11px] leading-relaxed group hover:bg-white/5 p-1 rounded transition-colors">
                <span class="text-gray-600">[{{ $log->created_at->format('H:i:s') }}]</span>
                <span class="text-[#FF003C] font-bold">ALRT_</span>
                <span class="text-white">ORGN:</span> <span class="text-blue-400">{{ $log->attempted_domain }}</span>
                <span class="text-white">IP:</span> <span class="text-yellow-400">{{ $log->attempted_ip }}</span>
                @if($log->attempted_hwid)
                    <span class="text-white">HWID:</span> <span class="text-green-400">{{ substr($log->attempted_hwid, 0, 8) }}...</span>
                @endif
                <span class="text-gray-500">- USR#{{ $log->user_id ?? '??' }}</span>
                <span class="text-purple-400">[{{ $log->license->license_key ?? 'INVALID_KEY' }}]</span>
            </div>
        @empty
            <div class="h-full flex items-center justify-center text-gray-800 uppercase font-black tracking-widest text-[10px]">
                No security incidents detected
            </div>
        @endforelse
    </div>
</div>
