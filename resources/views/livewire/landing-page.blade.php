<?php

use function Livewire\Volt\{state};

?>

<div class="min-h-screen bg-[#050505] text-white selection:bg-[#FF003C] selection:text-white relative z-0">
    <!-- Navbar -->
    <nav class="fixed top-0 w-full z-50 glass border-b border-white/5 px-8 py-4 flex justify-between items-center backdrop-blur-md">
        <div class="flex items-center gap-2 group cursor-pointer">
            <div class="w-8 h-8 rounded-lg bg-[#FF003C] flex items-center justify-center font-black text-xs shadow-[0_0_15px_rgba(255,0,60,0.4)]">GS</div>
            <span class="font-black text-xl tracking-tighter uppercase group-hover:text-[#FF003C] transition-colors">GSM<span class="text-[#FF003C]">SERVER</span></span>
        </div>
        <div class="hidden md:flex items-center gap-8 text-[10px] uppercase font-black tracking-widest text-gray-400">
            <a href="#features" class="hover:text-white transition-colors">Features</a>
            <a href="#security" class="hover:text-white transition-colors">Security</a>
            <a href="#pricing" class="hover:text-white transition-colors">Pricing</a>
            <a href="/admin/dashboard" class="px-6 py-2 rounded-full border border-[#FF003C]/30 hover:border-[#FF003C] text-[#FF003C] transition-all">Command Center</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="pt-48 pb-32 px-8 flex flex-col items-center text-center relative">
        <div class="absolute top-1/4 left-1/2 -translate-x-1/2 w-[600px] h-[300px] bg-[#FF003C]/10 blur-[100px] rounded-full -z-10 animate-pulse"></div>

        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/5 border border-white/10 mb-8 glass">
            <span class="w-2 h-2 rounded-full bg-[#FF003C] animate-ping"></span>
            <span class="text-[10px] uppercase font-black tracking-[0.2em] text-[#FF003C]">v2.6 Enterprise Live</span>
        </div>

        <h1 class="text-6xl md:text-8xl font-black tracking-tighter mb-6 uppercase leading-none scroll-reveal">
            The World's Most <br> <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#FF003C] to-orange-500">Secure</span> License Engine
        </h1>

        <p class="max-w-2xl text-lg text-gray-500 font-medium mb-12 scroll-reveal">
            Quad-Lock protection for your software enterprise. Anti-breach logic, automated seller payouts, and real-time global monitoring in a hyper-performance bento architecture.
        </p>

        <div class="flex flex-col md:flex-row gap-6 scroll-reveal">
            <a href="/admin/dashboard" class="px-12 py-5 bg-[#FF003C] text-white font-black rounded-2xl uppercase tracking-widest shadow-[0_20px_40px_-10px_rgba(255,0,60,0.3)] hover:scale-105 active:scale-95 transition-all">Get Enterprise Access</a>
            <a href="/user/docs" class="px-12 py-5 bg-white/5 border border-white/10 text-white font-black rounded-2xl uppercase tracking-widest glass hover:bg-white/10 transition-all">Developer Docs</a>
        </div>
    </section>

    <!-- Bento Features -->
    <section id="features" class="px-8 pb-32 max-w-7xl mx-auto">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Feature 1 -->
            <div class="md:col-span-2 glass rounded-[2.5rem] p-12 relative overflow-hidden group neon-border scroll-reveal">
                <div class="absolute top-0 right-0 w-64 h-64 bg-[#FF003C]/5 blur-[80px] -z-10 group-hover:bg-[#FF003C]/10 transition-all"></div>
                <h3 class="text-3xl font-black uppercase tracking-tighter mb-4">Quad-Lock <br><span class="text-[#FF003C]">Security</span></h3>
                <p class="text-gray-500 max-w-sm mb-8">4-Tier validation checks every request for Domain origin, License AES keys, API Secrets, and Remote Server IPs.</p>
                <div class="flex flex-wrap gap-2">
                    <span class="px-3 py-1 rounded-full bg-white/5 border border-white/5 text-[10px] uppercase font-black text-gray-500">AES-256</span>
                    <span class="px-3 py-1 rounded-full bg-white/5 border border-white/5 text-[10px] uppercase font-black text-gray-500">IP Lock</span>
                    <span class="px-3 py-1 rounded-full bg-white/5 border border-white/5 text-[10px] uppercase font-black text-gray-500">Origin Verification</span>
                </div>
            </div>

            <!-- Feature 2 -->
            <div class="glass rounded-[2.5rem] p-12 flex flex-col justify-end neon-border scroll-reveal">
                <div class="w-16 h-16 rounded-2xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-orange-500 font-bold text-2xl mb-6">⚙️</div>
                <h3 class="text-2xl font-black uppercase tracking-tighter mb-2">Automated <br>Payouts</h3>
                <p class="text-sm text-gray-500">Sellers receive 70% of every sale instantly into their secure wallet. One-click global payouts.</p>
            </div>

            <!-- Feature 3 -->
            <div class="glass rounded-[2.5rem] p-12 flex flex-col justify-end neon-border scroll-reveal">
                 <div class="w-16 h-16 rounded-2xl bg-green-500/10 border border-green-500/20 flex items-center justify-center text-green-500 font-bold text-2xl mb-6">⚡</div>
                <h3 class="text-2xl font-black uppercase tracking-tighter mb-2">Volt-Core <br>Dashboard</h3>
                <p class="text-sm text-gray-500">Ultra-low latency real-time monitoring built on Livewire 4.2 and PHP 8.4 property hooks.</p>
            </div>

            <!-- Feature 4 -->
            <div class="md:col-span-2 glass rounded-[2.5rem] p-12 relative overflow-hidden group neon-border scroll-reveal">
                <div class="absolute inset-0 bg-gradient-to-r from-purple-500/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <div class="flex flex-col md:flex-row justify-between items-start mb-12 gap-6">
                    <div>
                        <h3 class="text-3xl font-black uppercase tracking-tighter mb-2">Global Kill <span class="text-purple-500">Switch</span></h3>
                        <p class="text-gray-500 max-w-sm">Terminate unauthorized access globally in less than 50ms with our master override command center.</p>
                    </div>
                    <div class="px-6 py-2 rounded-full bg-red-600/10 border border-red-600/30 text-red-500 font-black text-[10px] uppercase tracking-widest whitespace-nowrap">Active System</div>
                </div>
                <div class="bg-black/50 border border-white/5 p-4 rounded-xl font-mono text-xs text-green-500 overflow-hidden">
                    <div class="mb-1 opacity-50">> systemctl global-terminate --user-id=402</div>
                    <div class="mb-1 text-red-500">INITIATING GLOBAL LOCKDOWN...</div>
                    <div>STATUS: SUCCESS [9 licenses terminated]</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="px-8 py-12 border-t border-white/5 text-center bg-black/50 backdrop-blur-xl">
        <div class="text-[10px] text-gray-600 uppercase font-black tracking-[0.3em]">
            © 2026 GSMSERVER ENTERPRISE • BUILT FOR HYPER-SECURITY • ALL RIGHTS RESERVED
        </div>
    </footer>
</div>
