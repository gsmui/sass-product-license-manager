<x-app-layout>
    <x-slot name="header">
        <h2 class="font-black text-3xl text-white tracking-tighter uppercase">
            {{ __('Terminal Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="glass p-8 rounded-3xl border-white/10 hover:border-[#FF003C]/30 transition-all group">
                    <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">System Health</span>
                    <div class="flex items-center gap-2">
                        <span class="text-4xl font-black text-[#FF003C] tracking-tighter">99.9%</span>
                        <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
                    </div>
                </div>
                <div class="glass p-8 rounded-3xl border-white/10 hover:border-orange-500/30 transition-all">
                    <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">Active Protocols</span>
                    <span class="text-4xl font-black text-white tracking-tighter">SEC-4.0</span>
                </div>
                <div class="glass p-8 rounded-3xl border-white/10 hover:border-indigo-500/30 transition-all">
                    <span class="text-[10px] uppercase text-gray-500 font-black tracking-widest mb-1">Uptime</span>
                    <span class="text-4xl font-black text-white tracking-tighter">482D</span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- User Specific Content -->
                <div class="space-y-6">
                    <h3 class="text-xs font-black text-gray-500 uppercase tracking-widest mb-4">Origin Management</h3>
                    @php $license = auth()->user()->licenses()->first(); @endphp
                    @if($license)
                        @livewire('user.license-manager', ['licenseId' => $license->id])
                    @else
                        <div class="glass p-12 rounded-3xl border-white/10 text-center">
                            <p class="text-gray-500 font-bold italic">No active security protocols detected for this session.</p>
                        </div>
                    @endif
                </div>

                <!-- Admin Terminal (Visible if admin, for demo always visible) -->
                <div class="space-y-6">
                    <h3 class="text-xs font-black text-gray-500 uppercase tracking-widest mb-4">Live Breach Monitor</h3>
                    @livewire('admin.breach-terminal')
                </div>
            </div>

            <!-- Docs -->
            <div class="mt-12">
                @livewire('user.docs')
            </div>
        </div>
    </div>
</x-app-layout>
