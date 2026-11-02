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
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white text-[#E4262A] hover:bg-white/90 text-xs font-black shadow-lg shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back to Roster</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Main Profile Card -->
    <div class="bg-white rounded-3xl border border-slate-200 p-4 sm:p-6 md:p-8 mb-8 shadow-sm">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-5 sm:gap-6">
            <div class="flex items-start sm:items-center gap-4 sm:gap-5 min-w-0">
                <img src="{{ $employee->avatar_url }}" alt="" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-slate-100 shadow-md shrink-0">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">{{ $employee->full_name }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $employee->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                            {{ ucfirst($employee->status) }}
                        </span>
                    </div>
                    <p class="text-sm font-semibold text-[#E4262A] mt-0.5">{{ $employee->job_position }}</p>
                    <div class="flex flex-wrap items-center gap-2 sm:gap-4 text-xs text-slate-500 mt-2 font-mono">
                        <span>ID: <strong class="text-slate-700">{{ $employee->employee_id }}</strong></span>
                        <span>&bull;</span>
                        <span>Joined: <strong class="text-slate-700">{{ $employee->joining_date->format('M d, Y') }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- Assigned Shift Card -->
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 w-full md:w-auto md:min-w-[240px]">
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
        <div class="p-4 sm:p-6 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Attendance Logs (Read-Only)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-4 sm:px-6 py-3.5 align-middle whitespace-nowrap">Date</th>
                        <th class="px-4 sm:px-6 py-3.5 align-middle whitespace-nowrap">Shift</th>
                        <th class="px-4 sm:px-6 py-3.5 align-middle whitespace-nowrap">Check-In</th>
                        <th class="px-4 sm:px-6 py-3.5 align-middle whitespace-nowrap">Check-Out</th>
                        <th class="px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">Work Hours</th>
                        <th class="px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 sm:px-6 py-3.5 align-middle font-mono font-medium text-slate-900 whitespace-nowrap">{{ $att->attendance_date->format('M d, Y') }}</td>
                            <td class="px-4 sm:px-6 py-3.5 align-middle whitespace-nowrap">{{ $att->shift->name ?? 'N/A' }}</td>
                            <td class="px-4 sm:px-6 py-3.5 align-middle font-mono whitespace-nowrap">{{ $att->formatted_check_in ?? '—' }}</td>
                            <td class="px-4 sm:px-6 py-3.5 align-middle font-mono whitespace-nowrap">{{ $att->formatted_check_out ?? ($att->check_in ? 'In progress' : '—') }}</td>
                            <td class="px-4 sm:px-6 py-3.5 text-center align-middle font-mono whitespace-nowrap">{{ $att->formatted_duration }}</td>
                            <td class="px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border self-start sm:self-auto whitespace-nowrap shrink-0 {{ $badge['color'] }}">
                                    <span>{{ $badge['icon'] }}</span>
                                    <span>{{ $badge['label'] }}</span>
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
