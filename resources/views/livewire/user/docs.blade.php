<?php

use function Livewire\Volt\{state, computed};

state(['activeTab' => 'php']);

$tabs = [
    'php' => 'Laravel / PHP',
    'python' => 'Python',
    'nodejs' => 'Node.js',
];

$snippets = [
    'php' => <<<PHP
Http::withHeaders([
    'X-License-Key' => 'YOUR_LICENSE_KEY',
    'X-API-Secret' => 'YOUR_API_SECRET',
    'X-Hardware-ID' => 'SERVER_HWID' // Optional
])->post('https://api.gsmserver.enterprise/v1/validate');
PHP,
    'python' => <<<PYTHON
import requests

headers = {
    'X-License-Key': 'YOUR_LICENSE_KEY',
    'X-API-Secret': 'YOUR_API_SECRET',
    'X-Hardware-ID': 'SERVER_HWID' # Optional
}

response = requests.post('https://api.gsmserver.enterprise/v1/validate', headers=headers)
print(response.json())
PYTHON,
    'nodejs' => <<<JS
const axios = require('axios');

const headers = {
    'X-License-Key': 'YOUR_LICENSE_KEY',
    'X-API-Secret': 'YOUR_API_SECRET',
    'X-Hardware-ID': 'SERVER_HWID' // Optional
};

axios.post('https://api.gsmserver.enterprise/v1/validate', {}, { headers })
    .then(response => console.log(response.data))
    .catch(error => console.error(error));
JS,
];

?>

<div class="bg-gray-900/60 p-8 rounded-3xl border border-white/10 backdrop-blur-3xl glass shadow-[0_30px_60px_-15px_rgba(0,0,0,0.5)]">
    <div class="flex items-center gap-4 mb-8">
        <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-[#FF003C] to-orange-500 p-[1px]">
            <div class="w-full h-full bg-[#050505] rounded-xl flex items-center justify-center font-bold text-xs">DOC</div>
        </div>
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">Developer Documentation</h2>
            <p class="text-xs text-gray-400 uppercase tracking-widest">Integration Snippets & API Reference</p>
        </div>
    </div>

    <div class="flex gap-2 mb-6 bg-black/40 p-1 rounded-xl border border-white/5">
        @foreach($tabs as $key => $label)
            <button wire:click="\$set('activeTab', '{{ $key }}')"
                    class="flex-1 py-2 px-4 rounded-lg text-[10px] font-black uppercase tracking-widest transition-all {{ \$activeTab === $key ? 'bg-[#FF003C] text-white shadow-[0_0_15px_rgba(255,0,60,0.3)]' : 'text-gray-500 hover:text-white' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="relative group">
        <div class="absolute -inset-1 bg-gradient-to-r from-[#FF003C]/20 to-orange-500/20 rounded-2xl blur opacity-25 group-hover:opacity-50 transition duration-1000"></div>
        <pre class="relative bg-black/60 p-6 rounded-2xl border border-white/5 overflow-x-auto text-xs font-mono text-gray-300 leading-relaxed">
            <code>{{ $snippets[$activeTab] }}</code>
        </pre>
    </div>

    <div class="mt-8 grid grid-cols-2 gap-4">
        <div class="bg-white/5 p-4 rounded-2xl border border-white/5">
            <span class="block text-[8px] uppercase text-[#FF003C] font-black mb-1 tracking-widest">Base URL</span>
            <code class="text-[10px] text-white">https://api.gsmserver.enterprise/v1</code>
        </div>
        <div class="bg-white/5 p-4 rounded-2xl border border-white/5">
            <span class="block text-[8px] uppercase text-orange-500 font-black mb-1 tracking-widest">Format</span>
            <code class="text-[10px] text-white">application/json</code>
        </div>
    </div>
</div>
