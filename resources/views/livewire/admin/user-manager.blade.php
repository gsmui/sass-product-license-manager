<?php

use function Livewire\Volt\{state, with, computed};
use App\Models\User;
use App\Services\AdminActionService;
use Livewire\WithPagination;

new class extends \Livewire\Component {
    use WithPagination;

    public $search = '';
    public $filter = 'all';

    public function with()
    {
        return [
            'users' => User::where('name', 'like', '%' . $this->search . '%')
                ->when($this->filter !== 'all', fn($q) => $q->where('status', $this->filter))
                ->latest()
                ->paginate(20)
        ];
    }

    public function toggleStatus($userId, AdminActionService $service)
    {
        $user = User::findOrFail($userId);
        $service->toggleAccess($user);
    }
}; ?>

<div class="space-y-12">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-4xl font-black uppercase tracking-tighter text-white">Entity <span class="text-[#FF003C]">Control</span></h1>
            <p class="text-gray-500 text-sm mt-2">Manage operative permissions and access states.</p>
        </div>

        <div class="flex gap-4">
             <div class="relative group">
                <input type="text" wire:model.live="search" placeholder="Search operatives..."
                       class="bg-black/50 border border-white/10 text-white px-6 py-4 rounded-xl focus:border-[#FF003C] outline-none text-xs uppercase font-black tracking-widest min-w-[300px] transition-all group-hover:border-white/20">
             </div>

             <select wire:model.live="filter" class="bg-black/50 border border-white/10 text-white px-6 py-4 rounded-xl focus:border-[#FF003C] outline-none text-xs uppercase font-black tracking-widest transition-all hover:border-white/20">
                 <option value="all">All Status</option>
                 <option value="active">Active</option>
                 <option value="suspended">Suspended</option>
                 <option value="banned">Banned</option>
                 <option value="admin">Admin</option>
             </select>
        </div>
    </div>

    <div class="glass overflow-hidden rounded-[2.5rem] border-white/5">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-white/5 bg-white/[0.02]">
                        <th class="p-8 text-[10px] uppercase font-black text-gray-500 tracking-[0.2em]">Subject_Profile</th>
                        <th class="p-8 text-[10px] uppercase font-black text-gray-500 tracking-[0.2em]">Asset_Count</th>
                        <th class="p-8 text-[10px] uppercase font-black text-gray-500 tracking-[0.2em]">Wallet_Balance</th>
                        <th class="p-8 text-[10px] uppercase font-black text-gray-500 tracking-[0.2em]">Access_State</th>
                        <th class="p-8 text-[10px] uppercase font-black text-gray-500 tracking-[0.2em]">Security_Protocol</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @foreach($users as $user)
                        <tr class="hover:bg-white/[0.02] transition-colors group">
                            <td class="p-8">
                                <div class="flex items-center gap-6">
                                    <div class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center font-black text-[#FF003C] border border-white/10 shadow-sm group-hover:scale-110 transition-transform">
                                        {{ substr($user->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="text-base font-black text-white uppercase tracking-tighter group-hover:text-[#FF003C] transition-colors">{{ $user->name }}</div>
                                        <div class="text-[10px] text-gray-600 font-mono mt-0.5 tracking-tight uppercase">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="p-8">
                                <span class="px-3 py-1 rounded bg-white/5 border border-white/10 text-[10px] font-black text-gray-400 uppercase tracking-widest">{{ $user->licenses_count ?? $user->licenses()->count() }} ACTIVE_LIC</span>
                            </td>
                            <td class="p-8">
                                <div class="space-y-1">
                                    <div class="text-sm font-black text-green-500 tracking-tighter">${{ number_format($user->available_balance, 2) }}</div>
                                    <div class="text-[9px] text-gray-600 uppercase font-bold tracking-widest flex items-center gap-1.5">
                                        <span class="w-1 h-1 rounded-full bg-orange-500"></span>
                                        ${{ number_format($user->pending_balance, 2) }} PND
                                    </div>
                                </div>
                            </td>
                            <td class="p-8">
                                <span class="px-4 py-1.5 rounded-full text-[9px] font-black uppercase tracking-[0.2em]
                                    {{ $user->status === 'active' ? 'bg-green-500/10 text-green-500 border border-green-500/20' : 'bg-red-500/10 text-red-500 border border-red-500/20' }}">
                                    {{ $user->status }}
                                </span>
                            </td>
                            <td class="p-8">
                                <button wire:click="toggleStatus({{ $user->id }})"
                                        class="px-6 py-3 rounded-xl bg-white/5 border border-white/10 hover:bg-[#FF003C] hover:border-[#FF003C] transition-all text-[9px] font-black uppercase tracking-widest text-white group-hover:shadow-[0_0_15px_rgba(255,0,60,0.2)]">
                                    Toggle Access
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-12">
        {{ $users->links() }}
    </div>
</div>
