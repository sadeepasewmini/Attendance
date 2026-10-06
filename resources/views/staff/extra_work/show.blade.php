<x-app-layout>
    <x-slot name="header">Staff &bull; Extra Work Details</x-slot>

    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('staff.extra-work.index') }}" class="text-xs font-bold text-slate-500 hover:text-[#E4262A] inline-flex items-center gap-1 mb-2">
                &larr; Back to Extra Work Logs
            </a>
            <h2 class="text-xl font-black text-slate-900 tracking-tight">Extra Work Record Details</h2>
        </div>
    </div>

    @php
        $typeBadge = $extraWork->type_badge;
        $statusBadge = $extraWork->status_badge;
    @endphp

    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 max-w-2xl shadow-sm">
        <div class="flex items-center gap-4 pb-6 border-b border-slate-100">
            <img src="{{ $extraWork->employee->avatar_url }}" alt="" class="w-14 h-14 rounded-2xl object-cover ring-2 ring-slate-100">
            <div>
                <h3 class="text-lg font-black text-slate-900">{{ $extraWork->employee->full_name }}</h3>
                <p class="text-xs text-slate-400 font-mono">{{ $extraWork->employee->employee_id }} &bull; {{ $extraWork->employee->designation }}</p>
            </div>
            <div class="ml-auto">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                    <span>{{ $statusBadge['icon'] }}</span>
                    <span>{{ $statusBadge['label'] }}</span>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6 py-6 border-b border-slate-100 text-xs">
            <div>
                <p class="text-[11px] font-bold uppercase text-slate-400">Date of Work</p>
                <p class="font-bold text-slate-900 text-sm mt-1">{{ $extraWork->work_date->format('M d, Y') }} ({{ $extraWork->work_date->format('l') }})</p>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase text-slate-400">Work Category</p>
                <p class="font-bold text-slate-900 text-sm mt-1">{{ $typeBadge['icon'] }} {{ $typeBadge['label'] }}</p>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase text-slate-400">Time Window</p>
                <p class="font-bold font-mono text-slate-900 text-sm mt-1">
                    {{ \Carbon\Carbon::parse($extraWork->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($extraWork->end_time)->format('h:i A') }}
                </p>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase text-slate-400">Duration</p>
                <p class="font-black font-mono text-slate-900 text-sm mt-1">{{ $extraWork->formatted_duration }} ({{ number_format($extraWork->duration_hours, 2) }} hrs)</p>
            </div>
        </div>

        <div class="py-6 border-b border-slate-100">
            <p class="text-[11px] font-bold uppercase text-slate-400">Work Description / Reason</p>
            <p class="text-xs text-slate-700 leading-relaxed mt-1 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                {{ $extraWork->reason }}
            </p>
        </div>

        @if($extraWork->attendance)
            <div class="py-6 border-b border-slate-100">
                <p class="text-[11px] font-bold uppercase text-slate-400 mb-2">Linked Office Attendance on This Day</p>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                    <div>
                        <span class="font-bold text-slate-900">Office Attendance:</span>
                        <span class="font-mono text-slate-600 ml-1">
                            {{ $extraWork->attendance->check_in ? \Carbon\Carbon::parse($extraWork->attendance->check_in)->format('h:i A') : '--' }}
                            &rarr;
                            {{ $extraWork->attendance->check_out ? \Carbon\Carbon::parse($extraWork->attendance->check_out)->format('h:i A') : '--' }}
                        </span>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                        {{ ucfirst($extraWork->attendance->status) }} ({{ number_format($extraWork->attendance->working_hours, 1) }}h)
                    </span>
                </div>
            </div>
        @endif

        @if($extraWork->actionedByUser || $extraWork->admin_notes)
            <div class="pt-6 text-xs">
                <p class="text-[11px] font-bold uppercase text-slate-400">Admin Review</p>
                @if($extraWork->actionedByUser)
                    <p class="text-slate-600 mt-1">Reviewed by <span class="font-bold text-slate-900">{{ $extraWork->actionedByUser->name }}</span> on {{ $extraWork->actioned_at?->format('M d, Y h:i A') }}</p>
                @endif
                @if($extraWork->admin_notes)
                    <p class="text-slate-600 mt-1 italic">Note: {{ $extraWork->admin_notes }}</p>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
