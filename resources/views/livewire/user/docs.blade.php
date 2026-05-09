<?php

use function Livewire\Volt\{state, mount};

state(['licenseKey' => 'LIC-XXXX-XXXX-XXXX', 'apiSecret' => 'SEC-XXXX-XXXX-XXXX']);

mount(function() {
    $license = auth()->user()?->licenses()->first();
    if ($license) {
        $this->licenseKey = $license->license_key;
        $this->apiSecret = $license->api_secret;
    }
});

?>

<div class="bg-[#050505] min-h-screen p-12 text-white relative selection:bg-[#FF003C]">
    <div class="max-w-7xl mx-auto">
        <div class="mb-16 flex items-center gap-6">
            <h1 class="text-5xl font-black text-white tracking-tighter uppercase">DEVELOPER <span class="text-[#FF003C]">DOCS</span></h1>
            <div class="h-[1px] flex-grow bg-gradient-to-r from-[#FF003C] to-transparent"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
            <!-- PHP Code -->
            <div class="space-y-4 glass p-8 rounded-3xl border-white/10 hover:border-[#FF003C]/30 transition-all scroll-reveal group">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded bg-indigo-500/20 border border-indigo-500/30 flex items-center justify-center text-indigo-500 text-[10px] font-black uppercase">PHP</div>
                        <span class="text-gray-400 font-black uppercase text-[10px] tracking-widest">Laravel Integration</span>
                    </div>
                    <span class="text-[9px] text-gray-600 font-mono group-hover:text-indigo-400 transition-colors">v13.x</span>
                </div>
                <div class="relative">
                    <pre class="bg-black/50 p-6 rounded-2xl border border-white/5 text-[11px] text-gray-300 font-mono leading-relaxed overflow-x-auto selection:bg-indigo-500/30">
use Illuminate\Support\Facades\Http;

$response = Http::withHeaders([
    'X-License-Key' => '{{ $licenseKey }}',
    'Authorization' => 'Bearer {{ $apiSecret }}',
    'X-Hardware-ID' => 'YOUR_SERVER_HWID',
])->get('https://api.gsmserver.com/v1/validate');

return $response->json();
                    </pre>
                </div>
            </div>

            <!-- Python Code -->
            <div class="space-y-4 glass p-8 rounded-3xl border-white/10 hover:border-yellow-500/30 transition-all scroll-reveal group">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded bg-yellow-500/20 border border-yellow-500/30 flex items-center justify-center text-yellow-500 text-[10px] font-black uppercase">PY</div>
                        <span class="text-gray-400 font-black uppercase text-[10px] tracking-widest">Python Requests</span>
                    </div>
                    <span class="text-[9px] text-gray-600 font-mono group-hover:text-yellow-400 transition-colors">v3.12+</span>
                </div>
                <pre class="bg-black/50 p-6 rounded-2xl border border-white/5 text-[11px] text-gray-300 font-mono leading-relaxed overflow-x-auto selection:bg-yellow-500/30">
import requests

headers = {
    'X-License-Key': '{{ $licenseKey }}',
    'Authorization': 'Bearer {{ $apiSecret }}',
    'X-Hardware-ID': 'YOUR_SERVER_HWID'
}

response = requests.get(
    'https://api.gsmserver.com/v1/validate',
    headers=headers
)
print(response.json())
                </pre>
            </div>

            <!-- Node Code -->
            <div class="space-y-4 glass p-8 rounded-3xl border-white/10 hover:border-green-500/30 transition-all scroll-reveal group">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded bg-green-500/20 border border-green-500/30 flex items-center justify-center text-green-500 text-[10px] font-black uppercase">JS</div>
                        <span class="text-gray-400 font-black uppercase text-[10px] tracking-widest">Node Fetch</span>
                    </div>
                    <span class="text-[9px] text-gray-600 font-mono group-hover:text-green-400 transition-colors">Node 20+</span>
                </div>
                <pre class="bg-black/50 p-6 rounded-2xl border border-white/5 text-[11px] text-gray-300 font-mono leading-relaxed overflow-x-auto selection:bg-green-500/30">
const response = await fetch('https://api.gsmserver.com/v1/validate', {
  headers: {
    'X-License-Key': '{{ $licenseKey }}',
    'Authorization': 'Bearer {{ $apiSecret }}',
    'X-Hardware-ID': 'YOUR_SERVER_HWID'
  }
});

const data = await response.json();
console.log(data);
                </pre>
            </div>

            <!-- Go Code -->
            <div class="space-y-4 glass p-8 rounded-3xl border-white/10 hover:border-cyan-500/30 transition-all scroll-reveal group">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded bg-cyan-500/20 border border-cyan-500/30 flex items-center justify-center text-cyan-500 text-[10px] font-black uppercase">GO</div>
                        <span class="text-gray-400 font-black uppercase text-[10px] tracking-widest">Golang Native</span>
                    </div>
                    <span class="text-[9px] text-gray-600 font-mono group-hover:text-cyan-400 transition-colors">v1.22</span>
                </div>
                <pre class="bg-black/50 p-6 rounded-2xl border border-white/5 text-[11px] text-gray-300 font-mono leading-relaxed overflow-x-auto selection:bg-cyan-500/30">
req, _ := http.NewRequest("GET", "https://api.gsmserver.com/v1/validate", nil)

req.Header.Set("X-License-Key", "{{ $licenseKey }}")
req.Header.Set("Authorization", "Bearer {{ $apiSecret }}")
req.Header.Set("X-Hardware-ID", "YOUR_SERVER_HWID")

client := &http.Client{}
resp, _ := client.Do(req)
                </pre>
            </div>
        </div>
    </div>
</div>
