<?php

use function Livewire\Volt\{state, on};
use App\Models\BreachLog;

state(['logs' => fn () => BreachLog::with(['user', 'license'])->latest()->limit(50)->get()]);

on(['breach-detected' => function () {
    $this->logs = BreachLog::with(['user', 'license'])->latest()->limit(50)->get();
}]);

?>

<div wire:poll.5s class="bg-black text-green-500 font-mono p-4 rounded-lg border border-red-500 shadow-[0_0_15px_rgba(255,0,0,0.5)] h-96 overflow-y-auto">
    <div class="mb-2 border-b border-red-900 pb-1 text-red-500 uppercase tracking-widest text-xs font-bold">
        Live Breach Monitor v2.6
    </div>
    @foreach($logs as $log)
        <div class="mb-1 text-sm border-b border-white/5 pb-1">
            <span class="text-gray-500">[{{ $log->created_at->format('H:i:s') }}]</span>
            <span class="text-red-400">ALERT:</span>
            Origin <span class="text-blue-400">{{ $log->attempted_domain }}</span>
            from IP <span class="text-yellow-400">{{ $log->attempted_ip }}</span>
            @if($log->geo_data)
                <span class="text-xs text-gray-400">({{ $log->geo_data['city'] ?? '?' }}, {{ $log->geo_data['country'] ?? '?' }})</span>
            @endif
            - User #{{ $log->user_id ?? 'N/A' }}
            - License <span class="text-purple-400">{{ $log->license->public_license_key ?? 'UNKNOWN' }}</span>
        </div>
    @endforeach
    @if($logs->isEmpty())
        <div class="text-gray-700 italic py-4 text-center">Waiting for incoming breach data...</div>
    @endif
</div>
