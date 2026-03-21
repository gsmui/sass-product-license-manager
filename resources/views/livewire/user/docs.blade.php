<?php

use function Livewire\Volt\{state};

state(['licenseKey' => 'LIC-XXXX', 'apiSecret' => 'SEC-XXXX']);

?>

<div class="bg-[#050505] min-h-screen p-12">
    <h1 class="text-5xl font-black text-white mb-12 tracking-tighter">DEVELOPER <span class="text-[#FF003C]">DOCS</span></h1>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
        <!-- PHP Code -->
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded bg-indigo-500 flex items-center justify-center text-xs font-bold">PHP</div>
                <span class="text-gray-400 font-bold uppercase text-xs tracking-widest">Laravel Integration</span>
            </div>
            <pre class="bg-gray-900/40 p-6 rounded-2xl border border-white/5 text-xs text-gray-300 font-mono leading-relaxed">
Http::withHeaders([
    'X-License-Key' => '{{ $licenseKey }}',
    'X-API-Secret' => '{{ $apiSecret }}',
])->get('https://api.gsmserver.com/v1/validate');
            </pre>
        </div>

        <!-- Python Code -->
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded bg-yellow-500 flex items-center justify-center text-xs font-bold text-black">PY</div>
                <span class="text-gray-400 font-bold uppercase text-xs tracking-widest">Python Requests</span>
            </div>
            <pre class="bg-gray-900/40 p-6 rounded-2xl border border-white/5 text-xs text-gray-300 font-mono leading-relaxed">
import requests

headers = {
    'X-License-Key': '{{ $licenseKey }}',
    'X-API-Secret': '{{ $apiSecret }}'
}

response = requests.get('https://api.gsmserver.com/v1/validate', headers=headers)
print(response.json())
            </pre>
        </div>

        <!-- Node Code -->
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded bg-green-500 flex items-center justify-center text-xs font-bold text-black">JS</div>
                <span class="text-gray-400 font-bold uppercase text-xs tracking-widest">Node Fetch</span>
            </div>
            <pre class="bg-gray-900/40 p-6 rounded-2xl border border-white/5 text-xs text-gray-300 font-mono leading-relaxed">
fetch('https://api.gsmserver.com/v1/validate', {
  headers: {
    'X-License-Key': '{{ $licenseKey }}',
    'X-API-Secret': '{{ $apiSecret }}'
  }
})
.then(res => res.json())
.then(console.log);
            </pre>
        </div>
    </div>
</div>
