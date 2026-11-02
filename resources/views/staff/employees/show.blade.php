<x-app-layout>
    <x-slot name="header">Staff &bull; Employee Details</x-slot>

    <x-page-banner
        title="{{ $employee->full_name }}"
        subtitle="{{ $employee->job_position }} &bull; ID: {{ $employee->employee_id }} &bull; Shift: {{ $employee->shift->name ?? 'Unassigned' }}"
        icon="user"
        badge="Display Only &bull; Staff View"
        badge-icon="eye"
    >
        <x-slot:actions>
            <a href="{{ route('staff.employees.index') }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white text-[#E4262A] hover:bg-white/90 text-xs font-black shadow-lg shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                <svg class="w-4 h-4 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back to Roster</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Main Profile Card -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 mb-8 shadow-sm">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="flex items-center gap-5">
                <img src="{{ $employee->avatar_url }}" alt="" class="w-20 h-20 rounded-2xl object-cover ring-4 ring-slate-100 shadow-md">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-2xl font-black text-slate-900 tracking-tight">{{ $employee->full_name }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $employee->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                            {{ ucfirst($employee->status) }}
                        </span>
                    </div>
                    <p class="text-sm font-semibold text-[#E4262A] mt-0.5">{{ $employee->job_position }}</p>
                    <div class="flex items-center gap-4 text-xs text-slate-500 mt-2 font-mono">
                        <span>ID: <strong class="text-slate-700">{{ $employee->employee_id }}</strong></span>
                        <span>&bull;</span>
                        <span>Joined: <strong class="text-slate-700">{{ $employee->joining_date->format('M d, Y') }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- Assigned Shift Card -->
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 min-w-[240px]">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Assigned Shift Schedule</p>
                @if($employee->shift)
                    <div class="flex items-center gap-2">
                        <span class="text-lg">{{ $employee->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                        <span class="text-sm font-bold text-slate-900">{{ $employee->shift->name }}</span>
                    </div>
                    <p class="text-xs font-mono text-slate-600 mt-1">
                        {{ $employee->shift->formatted_start_time }} &rarr; {{ $employee->shift->formatted_end_time }}
                    </p>
                @else
                    <p class="text-xs text-slate-400 italic">No shift assigned</p>
                @endif
            </div>
        </div>
    </div>

    <!-- RECENT ATTENDANCE TABLE (READ-ONLY) -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="p-6 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Attendance Logs (Read-Only)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3.5 align-middle">Date</th>
                        <th class="px-6 py-3.5 align-middle">Shift</th>
                        <th class="px-6 py-3.5 align-middle">Check-In</th>
                        <th class="px-6 py-3.5 align-middle">Check-Out</th>
                        <th class="px-6 py-3.5 text-center align-middle">Work Hours</th>
                        <th class="px-6 py-3.5 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-3.5 align-middle font-mono font-medium text-slate-900">{{ $att->attendance_date->format('M d, Y') }}</td>
                            <td class="px-6 py-3.5 align-middle">{{ $att->shift->name ?? 'N/A' }}</td>
                            <td class="px-6 py-3.5 align-middle font-mono">{{ $att->formatted_check_in ?? '—' }}</td>
                            <td class="px-6 py-3.5 align-middle font-mono">
                                @if($att->check_out)
                                    {{ $att->formatted_check_out }}
                                @elseif($att->check_in)
                                    <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">In&nbsp;progress</span>
                                    </span>
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-center align-middle font-mono">{{ $att->formatted_duration }}</td>
                            <td class="px-6 py-3.5 text-center align-middle">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                    <span class="shrink-0">{{ $badge['icon'] }}</span>
                                    <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center align-middle text-slate-400">No recent attendance records.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
