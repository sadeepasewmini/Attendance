<x-app-layout>
    <x-slot name="header">Holiday Details</x-slot>

    @php
        $canManage = auth()->user()?->role === 'admin';
        $backRoute = match (true) {
            request()->routeIs('super_admin.*') => route('super_admin.holidays.index'),
            request()->routeIs('staff.*') => route('staff.holidays.index'),
            request()->routeIs('employee.*') => route('employee.holidays.index'),
            default => route('admin.holidays.index'),
        };
    @endphp

    <div class="max-w-3xl mx-auto space-y-6">
        <x-page-banner
            title="{{ $holiday->name }}"
            subtitle="{{ $holiday->formatted_period }} &bull; {{ $holiday->duration }} {{ Str::plural('Calendar Day', $holiday->duration) }}"
            icon="calendar-range"
            badge="{{ $holiday->type_label }}"
        >
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    <a href="{{ $backRoute }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                        <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                        <span>Back to Holidays</span>
                    </a>
                    @if($canManage)
                        <a href="{{ route('admin.holidays.edit', $holiday) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white text-[#C71D21] text-xs font-black shadow-md transition-all">
                            <x-icon name="pencil" class="w-3.5 h-3.5" />
                            <span>Edit Holiday</span>
                        </a>
                    @endif
                </div>
            </x-slot:actions>
        </x-page-banner>

        <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs p-5 sm:p-7 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#DDE4E9]">
                <div>
                    <h2 class="text-lg font-black text-slate-900">{{ $holiday->name }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $holiday->formatted_period }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $holiday->type_badge_color }}">
                        {{ $holiday->type_label }}
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $holiday->isActive() ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-300' }}">
                        {{ ucfirst($holiday->status) }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-3.5 rounded-xl bg-[#F4F6F8] border border-[#DDE4E9]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Start Date</span>
                    <p class="text-sm font-black font-mono text-slate-900 mt-1">{{ $holiday->start_date?->format('d F Y (D)') }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-[#F4F6F8] border border-[#DDE4E9]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">End Date</span>
                    <p class="text-sm font-black font-mono text-slate-900 mt-1">{{ $holiday->end_date?->format('d F Y (D)') }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-[#F4F6F8] border border-[#DDE4E9]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Duration</span>
                    <p class="text-sm font-black text-slate-900 mt-1">{{ $holiday->duration }} {{ Str::plural('Calendar Day', $holiday->duration) }}</p>
                </div>
            </div>

            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block mb-1.5">Description</span>
                <div class="p-4 rounded-xl bg-[#F4F6F8] border border-[#DDE4E9] text-xs text-slate-700 leading-relaxed">
                    {{ $holiday->description ?: 'No description provided for this holiday.' }}
                </div>
            </div>

            <div class="pt-4 border-t border-[#DDE4E9] flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <span>Recorded by: <strong class="text-slate-700">{{ $holiday->creator?->name ?? 'System' }}</strong></span>
                <span>Last updated: <strong class="font-mono text-slate-700">{{ $holiday->updated_at?->format('d M Y H:i') }}</strong></span>
            </div>
        </div>
    </div>
</x-app-layout>
