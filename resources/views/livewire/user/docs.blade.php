<?php

use function Livewire\Volt\{state, mount};
use App\Models\License;
use Illuminate\Support\Facades\Auth;

state(['licenseKey' => 'LIC-XXXX', 'apiSecret' => 'SEC-XXXX']);

mount(function() {
    $license = Auth::user()?->licenses()->first();
    if ($license) {
        $this->licenseKey = $license->license_key;
        $this->apiSecret = $license->api_secret;
    }
});

?>

<div class="bg-[#050505] min-h-screen p-12 text-white relative">
    <div class="max-w-7xl mx-auto">
        <div class="mb-16 flex items-center gap-6">
            <h1 class="text-5xl font-black text-white tracking-tighter uppercase">DEVELOPER <span class="text-[#FF003C]">DOCS</span></h1>
            <div class="h-[1px] flex-grow bg-gradient-to-r from-[#FF003C] to-transparent"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
            <!-- PHP Code -->
            <div class="space-y-4 glass p-8 rounded-3xl border-white/10 hover:border-[#FF003C]/30 transition-all scroll-reveal">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-8 h-8 rounded bg-indigo-500/20 border border-indigo-500/30 flex items-center justify-center text-indigo-500 text-[10px] font-black uppercase">PHP</div>
                    <span class="text-gray-400 font-black uppercase text-[10px] tracking-widest">Laravel Integration</span>
                </div>
                <pre class="bg-black/50 p-6 rounded-2xl border border-white/5 text-[11px] text-gray-300 font-mono leading-relaxed overflow-x-auto selection:bg-indigo-500/30">
Http::withHeaders([
    'X-License-Key' => '{{ $licenseKey }}',
    'X-API-Secret' => '{{ $apiSecret }}',
    'X-Hardware-ID' => 'YOUR-SERVER-ID'
])->get('https://api.gsmserver.com/v1/validate');
                </pre>
            </div>

            <!-- Python Code -->
            <div class="space-y-4 glass p-8 rounded-3xl border-white/10 hover:border-yellow-500/30 transition-all scroll-reveal">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-8 h-8 rounded bg-yellow-500/20 border border-yellow-500/30 flex items-center justify-center text-yellow-500 text-[10px] font-black uppercase">PY</div>
                    <span class="text-gray-400 font-black uppercase text-[10px] tracking-widest">Python Requests</span>
                </div>
                <pre class="bg-black/50 p-6 rounded-2xl border border-white/5 text-[11px] text-gray-300 font-mono leading-relaxed overflow-x-auto selection:bg-yellow-500/30">
import requests

headers = {
    'X-License-Key': '{{ $licenseKey }}',
    'X-API-Secret': '{{ $apiSecret }}',
    'X-Hardware-ID': 'YOUR-SERVER-ID'
}

response = requests.get('https://api.gsmserver.com/v1/validate', headers=headers)
print(response.json())
                </pre>
            </div>

            <!-- Node Code -->
            <div class="space-y-4 glass p-8 rounded-3xl border-white/10 hover:border-green-500/30 transition-all scroll-reveal">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-8 h-8 rounded bg-green-500/20 border border-green-500/30 flex items-center justify-center text-green-500 text-[10px] font-black uppercase">JS</div>
                    <span class="text-gray-400 font-black uppercase text-[10px] tracking-widest">Node Fetch</span>
                </div>
                <pre class="bg-black/50 p-6 rounded-2xl border border-white/5 text-[11px] text-gray-300 font-mono leading-relaxed overflow-x-auto selection:bg-green-500/30">
fetch('https://api.gsmserver.com/v1/validate', {
  headers: {
    'X-License-Key': '{{ $licenseKey }}',
    'X-API-Secret': '{{ $apiSecret }}',
    'X-Hardware-ID': 'YOUR-SERVER-ID'
  }
})
.then(res => res.json())
.then(console.log);
                </pre>
            </div>
        </div>
    </div>
</div>
