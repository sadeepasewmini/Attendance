<x-app-layout>
    <x-slot name="header">Staff &bull; Attendance Inspection</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner 
            title="Attendance Record Details"
            subtitle="Record ID: #{{ $attendance->id }} &bull; Shift Date: {{ $attendance->attendance_date->format('M d, Y') }}"
            icon="clock"
            badge="Attendance Inspection"
            badge-icon="calendar"
        >
            <x-slot:actions>
                <a href="{{ route('staff.attendance.index') }}" 
                   class="inline-flex items-center justify-center gap-1.5 w-full sm:w-auto px-3.5 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Back to Attendance</span>
                </a>
            </x-slot:actions>
        </x-page-banner>

        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 p-5 sm:p-8 shadow-sm space-y-6">
            @php $badge = $attendance->status_badge; @endphp

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-6 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <img src="{{ $attendance->employee->avatar_url }}" alt="" class="w-12 h-12 rounded-xl object-cover ring-2 ring-slate-100 shrink-0">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-900 truncate">{{ $attendance->employee->full_name }}</h3>
                        <p class="text-xs text-slate-500 font-mono truncate">{{ $attendance->employee->employee_id }} &bull; {{ $attendance->employee->job_position }}</p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border self-start sm:self-auto whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                    <span class="shrink-0">{{ $badge['icon'] }}</span>
                    <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 text-xs">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <span class="text-slate-400 block font-semibold mb-1">Shift Schedule</span>
                    <span class="font-bold text-slate-900 text-sm">
                        {{ $attendance->shift->type === 'night' ? '🌙' : '🌞' }} {{ $attendance->shift->name }}
                    </span>
                    <span class="block text-[11px] font-mono text-slate-500 mt-1">
                        {{ $attendance->shift->formatted_start_time }} to {{ $attendance->shift->formatted_end_time }}
                    </span>
                    @if($attendance->shift->crossesMidnight())
                        <span class="inline-block mt-2 px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[10px] font-bold">Crosses Midnight</span>
                    @endif
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <span class="text-slate-400 block font-semibold mb-1">Duration & Overtime</span>
                    <span class="font-mono font-bold text-slate-900 text-sm">{{ $attendance->formatted_duration }}</span>
                    @if($attendance->overtime_hours > 0)
                        <span class="block text-[11px] font-bold text-purple-600 mt-1">+{{ $attendance->overtime_hours }} hours Overtime</span>
                    @else
                        <span class="block text-[11px] text-slate-400 mt-1">No overtime</span>
                    @endif
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <span class="text-slate-400 block font-semibold mb-1">Check-In Timestamp</span>
                    <span class="font-mono font-bold text-slate-900 text-sm">{{ $attendance->formatted_check_in ?? 'Not recorded' }}</span>
                    @if($attendance->late_minutes > 0)
                        <span class="block text-[11px] text-amber-600 font-bold mt-1">+{{ $attendance->late_minutes }} minutes late</span>
                    @endif
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <span class="text-slate-400 block font-semibold mb-1">Check-Out Timestamp</span>
                    <span class="font-mono font-bold text-slate-900 text-sm">{{ $attendance->formatted_check_out ?? ($attendance->check_in ? 'In progress' : 'Not recorded') }}</span>
                    @if($attendance->early_departure_minutes > 0)
                        <span class="block text-[11px] text-rose-600 font-bold mt-1">-{{ $attendance->early_departure_minutes }} mins early departure</span>
                    @endif
                </div>
            </div>

            @if($attendance->notes)
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                    <span class="text-slate-400 block font-semibold mb-1">Supervisor Notes</span>
                    <p class="text-slate-700 italic">{{ $attendance->notes }}</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
