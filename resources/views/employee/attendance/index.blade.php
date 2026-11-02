<x-app-layout>
    <x-slot name="header">My Attendance History</x-slot>

    <div x-data="{
        lateModalOpen: false,
        selectedAttId: null,
        selectedDate: '',
        selectedCheckIn: '',
        selectedLateMinutes: 0,
        modalReason: '',
        modalOtherExplanation: '',
        modalNotes: '',
        isEditMode: false,
        openLateModal(id, date, checkIn, mins, reason = '', notes = '') {
            this.selectedAttId = id;
            this.selectedDate = date;
            this.selectedCheckIn = checkIn;
            this.selectedLateMinutes = mins;
            this.modalReason = reason || '';
            this.modalOtherExplanation = (reason === 'Other') ? (notes || '') : '';
            this.modalNotes = (reason === 'Other') ? '' : (notes || '');
            this.isEditMode = !!reason;
            this.lateModalOpen = true;
        }
    }">

    <!-- Top Action Header -->
    <x-page-banner
        title="Personal Attendance Log"
        subtitle="Review your past check-in, check-out, working hours, and status records"
        icon="history"
        badge="Attendance History"
    >
        <x-slot:actions>
            <div class="px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-mono">
                <span class="text-white/80">Total Work:</span> <strong class="text-white font-bold">{{ number_format($stats['total_hours'], 1) }} hrs</strong>
            </div>
            <a href="{{ route('employee.attendance.monthlySummary') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                <x-icon name="clipboard-list" class="w-3.5 h-3.5 text-[#E4262A]" />
                <span>Monthly Summary</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Stats Summary -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-emerald-200">
            <span class="text-[11px] font-bold uppercase text-emerald-800">Days Present</span>
            <p class="text-2xl font-black text-emerald-700 mt-1">{{ $stats['present'] }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-amber-200">
            <span class="text-[11px] font-bold uppercase text-amber-800">Days Late</span>
            <p class="text-2xl font-black text-amber-700 mt-1">{{ $stats['late'] }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-rose-200">
            <span class="text-[11px] font-bold uppercase text-rose-800">Absences</span>
            <p class="text-2xl font-black text-rose-700 mt-1">{{ $stats['absent'] }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Total Work Hours</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['total_hours'], 1) }}h</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('employee.attendance.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Filter by Month</label>
                <input type="month" name="month" value="{{ request('month') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    <option value="">All Statuses</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>🟢 Present</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>🟠 Late</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold transition-colors">Apply Filter</button>
                @if(request()->hasAny(['month', 'status']))
                    <a href="{{ route('employee.attendance.index') }}" class="py-2 px-3 bg-slate-100 text-slate-600 rounded-xl text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Shift Date</th>
                        <th class="px-6 py-4 text-left align-middle">Shift Name</th>
                        <th class="px-6 py-4 text-left align-middle">Check-In</th>
                        <th class="px-6 py-4 text-left align-middle">Check-Out</th>
                        <th class="px-6 py-4 text-center align-middle">Hours Logged</th>
                        <th class="px-6 py-4 text-center align-middle">Overtime</th>
                        <th class="px-6 py-4 text-center align-middle">Status &amp; Late Reason</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $att->attendance_date->format('M d, Y') }} ({{ $att->attendance_date->format('D') }})</td>
                            <td class="px-6 py-4 align-middle">
                                <span class="font-medium text-slate-800">{{ $att->shift->name ?? 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                {{ $att->formatted_check_in ?? '—' }}
                                @if($att->late_minutes > 0)
                                    <span class="text-[10px] text-amber-600 block font-bold">+{{ $att->late_minutes }}m late</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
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
                            <td class="px-6 py-4 font-mono font-bold text-slate-800 text-center align-middle">{{ $att->formatted_duration }}</td>
                            <td class="px-6 py-4 font-mono font-bold text-purple-700 text-center align-middle">{{ $att->overtime_hours > 0 ? '+' . $att->overtime_hours . 'h' : '—' }}</td>
                            <td class="px-6 py-4 text-center align-middle">
                                <div class="flex flex-col items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                        <span class="shrink-0">{{ $badge['icon'] }}</span>
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                    </span>
                                    @if($att->status === 'late' || (int)$att->late_minutes > 0 || $att->late_reason)
                                        <div class="mt-0.5 flex flex-col items-center gap-1">
                                            @if($att->late_reason)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200" title="{{ $att->late_reason_notes }}">
                                                    <span>⚠️</span>
                                                    <span>{{ $att->late_reason }}</span>
                                                </span>
                                                <button type="button"
                                                        @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '{{ addslashes($att->late_reason) }}', '{{ addslashes($att->late_reason_notes ?? '') }}')"
                                                        class="text-[10px] font-bold text-slate-600 hover:text-slate-900 underline">
                                                    View / Edit
                                                </button>
                                            @else
                                                <button type="button"
                                                        @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '', '')"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-2xs transition-colors">
                                                    <span>✏️</span>
                                                    <span>Enter Reason</span>
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">No attendance records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attendances->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>

    <!-- EMPLOYEE LATE ARRIVAL REASON SUBMISSION MODAL -->
    <div x-show="lateModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @keydown.escape.window="lateModalOpen = false">
        
        <div class="bg-white w-full max-w-lg rounded-3xl shadow-2xl border border-slate-200 overflow-hidden"
             @click.outside="lateModalOpen = false">
            
            <div class="px-6 py-5 bg-gradient-to-r from-amber-50 via-white to-amber-50/50 border-b border-amber-200/80 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg font-black shadow-2xs border border-amber-200">
                        ⏱️
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-900 tracking-tight" x-text="isEditMode ? 'Edit Late Arrival Reason' : 'Late Arrival Reason'"></h3>
                        <p class="text-xs text-slate-500">Provide an official explanation for your late clock-in</p>
                    </div>
                </div>
                <button type="button" @click="lateModalOpen = false" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition-colors">
                    ✕
                </button>
            </div>

            <div class="px-6 pt-5 pb-3">
                <div class="mb-3 px-3.5 py-2.5 bg-slate-50 rounded-2xl border border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Employee</span>
                    <span class="font-extrabold text-slate-900">{{ auth()->user()->employee?->full_name ?? auth()->user()->name }}</span>
                </div>
                <div class="grid grid-cols-3 gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-200 text-center font-mono text-xs">
                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Date</span>
                        <span class="font-black text-slate-800" x-text="selectedDate"></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Arrival Time</span>
                        <span class="font-black text-slate-800" x-text="selectedCheckIn || '—'"></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Late By</span>
                        <span class="font-black text-amber-700" x-text="'+' + selectedLateMinutes + 'm'"></span>
                    </div>
                </div>
            </div>

            <form :action="'{{ url('employee/attendance') }}/' + selectedAttId + '/late-reason'" method="POST" class="p-6 pt-3 space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">
                        Late Reason <span class="text-rose-500">*</span>
                    </label>
                    <select name="late_reason" x-model="modalReason" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all">
                        <option value="">Select late arrival reason...</option>
                        @foreach(\App\Models\Attendance::PREDEFINED_LATE_REASONS as $reason)
                            <option value="{{ $reason }}">{{ $reason }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Required Explanation Field for Other -->
                <div x-show="modalReason === 'Other'" class="space-y-1.5" x-cloak>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                        Explanation <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           name="late_reason_other_explanation" 
                           x-model="modalOtherExplanation" 
                           :required="modalReason === 'Other'"
                           placeholder="Specify your reason (e.g. vehicle breakdown, road maintenance)..."
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">
                        Additional Notes <span class="text-slate-400 font-normal lowercase">(optional)</span>
                    </label>
                    <textarea name="late_reason_notes" 
                              x-model="modalNotes" 
                              rows="3" 
                              placeholder="Provide optional context or details if needed..."
                              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all"></textarea>
                </div>

                <div class="flex items-start gap-2 p-3 bg-slate-50 rounded-2xl border border-slate-200/80 text-[11px] text-slate-500">
                    <span class="text-xs">🔒</span>
                    <p>
                        <strong>Privacy Notice:</strong> You are not required to disclose sensitive medical or confidential personal details. A general description is sufficient for internal attendance verification.
                    </p>
                </div>

                <div class="pt-2 flex items-center justify-end gap-3">
                    <button type="button" @click="lateModalOpen = false" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 text-xs font-black text-white bg-amber-600 hover:bg-amber-700 active:scale-95 rounded-xl shadow-md shadow-amber-600/20 transition-all flex items-center gap-1.5">
                        <span>💾</span>
                        <span x-text="isEditMode ? 'Update Reason' : 'Submit Reason'"></span>
                    </button>
                </div>
            </form>

        </div>
    </div>

    </div>
</x-app-layout>
