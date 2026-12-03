<x-app-layout>
    <x-slot name="header">Staff &bull; Employee Details</x-slot>

    <div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0">
        <x-page-banner
            title="{{ $employee->full_name }}"
            subtitle="{{ $employee->job_position }} &bull; ID: {{ $employee->employee_id }} &bull; Shift: {{ $employee->shift->name ?? 'Unassigned' }}"
            icon="user"
            badge="Display Only &bull; Staff View"
            badge-icon="eye"
        >
            <x-slot:actions>
                <a href="{{ route('staff.employees.index') }}" 
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white text-[#0F766E] hover:bg-[#D9EFEC] text-xs font-bold shadow-xs border border-white/80 cursor-pointer min-h-[42px] sm:min-h-0 text-center transition-colors">
                    <x-icon name="arrow-left" class="w-4 h-4 text-[#0F766E] shrink-0" />
                    <span>Back to Roster</span>
                </a>
            </x-slot:actions>
        </x-page-banner>

        <!-- Main Profile Card -->
        <div class="bg-white rounded-2xl border border-[#D5E0E3] p-4 sm:p-6 lg:p-8 shadow-xs">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 sm:gap-6">
                <div class="flex flex-col xs:flex-row items-center xs:items-start text-center xs:text-left gap-3.5 sm:gap-5 min-w-0">
                    <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-2 ring-[#D5E0E3] shadow-xs shrink-0">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center justify-center xs:justify-start gap-2">
                            <h2 class="text-xl sm:text-2xl font-bold text-[#12303A] tracking-tight break-words">{{ $employee->full_name }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border shrink-0 {{ $employee->status === 'active' ? 'bg-[#DDF3E6] text-[#14683A] border-[#C3EAD2]' : 'bg-[#F1F5F6] text-[#50626B] border-[#D5E0E3]' }}">
                                {{ ucfirst($employee->status) }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm font-semibold text-[#0F766E] mt-0.5 truncate">{{ $employee->job_position }}</p>
                        <div class="flex flex-wrap items-center justify-center xs:justify-start gap-2 sm:gap-4 text-xs text-[#50626B] mt-2 font-mono">
                            <span>ID: <strong class="text-[#12303A]">{{ $employee->employee_id }}</strong></span>
                            <span>&bull;</span>
                            <span>Joined: <strong class="text-[#12303A]">{{ $employee->joining_date->format('M d, Y') }}</strong></span>
                        </div>
                    </div>
                </div>

                <!-- Assigned Shift Card -->
                <div class="bg-[#F1F5F6] p-3.5 sm:p-4 rounded-xl border border-[#D5E0E3] w-full md:w-auto min-w-0 md:min-w-[240px]">
                    <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#50626B] mb-1">Assigned Shift Schedule</p>
                    @if($employee->shift)
                        <div class="flex items-center gap-2">
                            <span class="text-base sm:text-lg">{{ $employee->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                            <span class="text-sm font-bold text-[#12303A]">{{ $employee->shift->name }}</span>
                        </div>
                        <p class="text-xs font-mono text-[#50626B] mt-1">
                            {{ $employee->shift->formatted_start_time }} &rarr; {{ $employee->shift->formatted_end_time }}
                        </p>
                    @else
                        <p class="text-xs text-[#50626B] italic">No shift assigned</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- RECENT ATTENDANCE TABLE (READ-ONLY) -->
        <div class="bg-white rounded-2xl border border-[#D5E0E3] shadow-xs overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-6 border-b border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs sm:text-sm font-bold text-[#12303A] uppercase tracking-wider">Attendance Logs (Read-Only)</h3>
                    <p class="text-xs text-[#50626B] mt-0.5">Recent recorded punches and shift hours for {{ $employee->full_name }}</p>
                </div>
            </div>

            <!-- Mobile Swipe Hint -->
            <div class="sm:hidden px-4 py-2 bg-[#F1F5F6] border-b border-[#D5E0E3] flex items-center justify-between text-[11px] text-[#50626B] font-medium">
                <span>&larr; Swipe table horizontally &rarr;</span>
                <span class="font-mono text-[10px]">6 Columns</span>
            </div>

            <div class="overflow-x-auto overscroll-x-contain pb-2">
                <table class="w-full text-left text-xs min-w-[650px] whitespace-nowrap">
                    <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                        <tr>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider align-middle">Date</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider align-middle">Shift</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider align-middle">Check-In</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider align-middle">Check-Out</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Work Hours</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D5E0E3] bg-white">
                        @forelse($recentAttendances as $att)
                            <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 align-middle font-mono font-medium text-[#12303A]">{{ $att->attendance_date->format('M d, Y') }}</td>
                                <td class="py-3.5 px-4 sm:px-6 align-middle font-medium text-[#12303A]">{{ $att->shift->name ?? 'N/A' }}</td>
                                <td class="py-3.5 px-4 sm:px-6 align-middle font-mono">{{ $att->formatted_check_in ?? '—' }}</td>
                                <td class="py-3.5 px-4 sm:px-6 align-middle font-mono">
                                    @if($att->check_out)
                                        {{ $att->formatted_check_out }}
                                    @elseif($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-[#DDF3E6] px-2.5 py-1 rounded-full border border-[#C3EAD2] whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                            <span>In&nbsp;progress</span>
                                        </span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 sm:px-6 text-center align-middle font-mono font-bold text-[#12303A]">{{ $att->formatted_duration }}</td>
                                <td class="py-3.5 px-4 sm:px-6 text-center align-middle">
                                    <x-status-chip :status="$att->status" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center align-middle text-[#50626B]">No recent attendance records.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
