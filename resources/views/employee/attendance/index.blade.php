<x-app-layout>
    <x-slot name="header">My Attendance History</x-slot>

    <div x-data="{
        lateModalOpen: false,
        selectedAttId: null,
        selectedDate: '',
        selectedCheckIn: '',
        selectedLateMinutes: 0,
        modalReason: '',
        modalNotes: '',
        modalReviewStatus: '',
        modalReviewNotes: '',
        openLateModal(id, date, checkIn, mins, reason = '', notes = '', reviewStatus = '', reviewNotes = '') {
            this.selectedAttId = id;
            this.selectedDate = date;
            this.selectedCheckIn = checkIn;
            this.selectedLateMinutes = mins;
            this.modalReason = reason || '';
            this.modalNotes = notes || '';
            this.modalReviewStatus = reviewStatus || 'pending_review';
            this.modalReviewNotes = reviewNotes || '';
            this.lateModalOpen = true;
        }
    }">

    <!-- Top Action Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Personal Attendance Log</h2>
            <p class="text-xs text-slate-500">Review your past check-in, check-out, working hours, and status records</p>
        </div>
        <div class="flex items-center gap-4 text-xs font-mono">
            <span class="text-slate-600 font-bold">Total Work: <strong class="text-slate-900 font-sans">{{ number_format($stats['total_hours'], 1) }} hrs</strong></span>
        </div>
    </div>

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
                                {{ $att->formatted_check_out ?? ($att->check_in ? 'In progress' : '—') }}
                            </td>
                            <td class="px-6 py-4 font-mono font-bold text-slate-800 text-center align-middle">{{ $att->formatted_duration }}</td>
                            <td class="px-6 py-4 font-mono font-bold text-purple-700 text-center align-middle">{{ $att->overtime_hours > 0 ? '+' . $att->overtime_hours . 'h' : '—' }}</td>
                            <td class="px-6 py-4 text-center align-middle">
                                <div class="flex flex-col items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badge['color'] }}">
                                        <span>{{ $badge['icon'] }}</span>
                                        <span>{{ $badge['label'] }}</span>
                                    </span>
                                    @if($att->status === 'late' || (int)$att->late_minutes > 0 || $att->late_reason)
                                        <div class="mt-0.5 flex flex-col items-center gap-1">
                                            @if($att->late_reason)
                                                <div class="flex items-center gap-1">
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200" title="{{ $att->late_reason_notes }}">
                                                        <span>⚠️</span>
                                                        <span>{{ $att->late_reason }}</span>
                                                    </span>
                                                    @php $revBadge = $att->late_review_badge; @endphp
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $revBadge['color'] }}">
                                                        <span>{{ $revBadge['icon'] }}</span>
                                                        <span>{{ $revBadge['label'] }}</span>
                                                    </span>
                                                </div>
                                                <button type="button"
                                                        @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '{{ addslashes($att->late_reason) }}', '{{ addslashes($att->late_reason_notes ?? '') }}', '{{ $att->late_review_status ?? 'pending_review' }}', '{{ addslashes($att->late_review_notes ?? '') }}')"
                                                        class="text-[10px] font-bold text-slate-600 hover:text-slate-900 underline">
                                                    View / Edit
                                                </button>
                                            @else
                                                <button type="button"
                                                        @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '', '', 'pending_review', '')"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-2xs transition-colors">
                                                    <span>✏️</span>
                                                    <span>Submit Reason</span>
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
                        <h3 class="text-base font-black text-slate-900 tracking-tight">Late Arrival Reason</h3>
                        <p class="text-xs text-slate-500">Provide an official explanation for your late clock-in</p>
                    </div>
                </div>
                <button type="button" @click="lateModalOpen = false" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition-colors">
                    ✕
                </button>
            </div>

            <div class="px-6 pt-5 pb-3">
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

            <template x-if="modalReviewNotes || modalReviewStatus === 'reviewed' || modalReviewStatus === 'follow_up_required'">
                <div class="px-6 py-2">
                    <div :class="modalReviewStatus === 'reviewed' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-purple-50 border-purple-200 text-purple-800'" class="p-3 rounded-2xl border text-xs">
                        <div class="flex items-center gap-1.5 font-bold">
                            <span x-text="modalReviewStatus === 'reviewed' ? '✅ Manager Review:' : '🔄 Manager Status:'"></span>
                            <span class="capitalize" x-text="modalReviewStatus.replace('_', ' ')"></span>
                        </div>
                        <template x-if="modalReviewNotes">
                            <p class="mt-1 text-[11px] italic" x-text="'Feedback: ' + modalReviewNotes"></p>
                        </template>
                    </div>
                </div>
            </template>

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

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                            Additional Notes / Explanation
                            <span x-show="modalReason === 'Other'" class="text-rose-500 font-bold">* (Required for 'Other')</span>
                            <span x-show="modalReason !== 'Other'" class="text-slate-400 font-normal lowercase">(optional)</span>
                        </label>
                    </div>
                    <textarea name="late_reason_notes" 
                              x-model="modalNotes" 
                              rows="3" 
                              :required="modalReason === 'Other'"
                              placeholder="Provide short context if necessary..."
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
                        <span>Submit Reason</span>
                    </button>
                </div>
            </form>

        </div>
    </div>

    </div>
</x-app-layout>
