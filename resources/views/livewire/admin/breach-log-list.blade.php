<?php

use function Livewire\Volt\{state};
use App\Models\BreachLog;

state(['logs' => fn () => BreachLog::with(['user', 'license'])->latest()->paginate(25)]);

?>

<div class="bg-[#050505] min-h-screen p-8 text-white">
    <div class="flex items-center gap-4 mb-12">
        <h1 class="text-4xl font-black uppercase tracking-tighter">BREACH <span class="text-[#FF003C]">HISTORY</span></h1>
        <div class="h-[2px] flex-grow bg-gradient-to-r from-[#FF003C] to-transparent"></div>
    </div>

    <div class="grid gap-4">
        @foreach($logs as $log)
            <div class="glass p-6 rounded-2xl flex items-center justify-between group hover:border-[#FF003C]/40 transition-all">
                <div class="flex items-center gap-6">
                    <div class="w-12 h-12 rounded-full bg-red-950/50 flex items-center justify-center border border-red-500/30 text-red-500 font-bold">
                        !
                    </div>
                    <div>
                        <div class="text-sm font-black text-gray-200 uppercase tracking-widest group-hover:text-[#FF003C] transition-colors">
                            {{ $log->attempted_domain }}
                        </div>
                        <div class="text-[10px] text-gray-500 font-mono mt-1">
                            IP: {{ $log->attempted_ip }} | USER #{{ $log->user_id }} | {{ $log->created_at->diffForHumans() }}
                        </div>
                    </div>
                </div>

                <div class="text-right">
                    <div class="text-xs font-bold text-gray-400 uppercase tracking-tighter">License</div>
                    <div class="text-sm font-mono text-purple-400">{{ $log->license->license_key ?? 'N/A' }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-8">
        {{ $logs->links() }}
    </div>
</div>
