<x-app-layout>
    <x-slot name="header">System Notifications</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="System Alerts & Notifications"
            subtitle="Notifications regarding late arrivals, absences, leave requests, and schedule rotations"
            icon="bell"
            badge="Notifications Center"
        >
            <x-slot:actions>
                <form action="{{ route('notifications.readAll') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all border border-white/80 cursor-pointer mb-6">
                        <span>Mark All as Read</span>
                    </button>
                </form>
            </x-slot:actions>
        </x-page-banner>
<div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="divide-y divide-slate-100">
                @forelse($notifications as $notif)
                    <div class="p-6 hover:bg-slate-50/60 transition-colors flex items-start justify-between gap-4 {{ $notif->is_read ? 'opacity-70' : 'bg-brand-50/20' }}">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-2xl {{ $notif->is_read ? 'bg-slate-100 text-slate-500' : 'bg-brand-100 text-brand-600' }} flex items-center justify-center text-lg flex-shrink-0">
                                @if($notif->type === 'late') 🟠
                                @elseif($notif->type === 'leave') 📅
                                @elseif($notif->type === 'overtime') 🟣
                                @elseif($notif->type === 'shift_change') 🔄
                                @else 🔔 @endif
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $notif->title }}</h3>
                                <p class="text-xs text-slate-600 mt-1">{{ $notif->message }}</p>
                                <span class="text-[11px] text-slate-400 mt-2 block font-mono">{{ $notif->created_at->diffForHumans() }}</span>
                            </div>
                        </div>

                        @if(!$notif->is_read)
                            <form action="{{ route('notifications.read', $notif) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1 rounded-lg bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-bold transition-colors">
                                    Mark Read
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="p-12 text-center text-slate-400 text-xs">
                        No notifications found.
                    </div>
                @endforelse
            </div>

            @if($notifications->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $notifications->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
