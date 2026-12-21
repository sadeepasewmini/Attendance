<x-app-layout>
    <x-slot name="header">Edit Attendance Record</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="Edit Attendance: {{ $attendance->employee->full_name }}"
            subtitle="Shift Date: {{ $attendance->attendance_date->format('M d, Y') }} ({{ $attendance->employee->employee_id }})"
            icon="calendar-check"
            badge="Record Modification"
        >
            <x-slot:actions>
                <a href="{{ route('admin.attendance.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                    <span>&larr; Back to Records</span>
                </a>
            </x-slot:actions>
        </x-page-banner>
<form action="{{ route('admin.attendance.update', $attendance) }}" method="POST" 
              x-data="{
                  checkIn: '{{ old('check_in', $attendance->check_in ? $attendance->check_in->format('Y-m-d\TH:i') : '') }}',
                  status: '{{ old('status', $attendance->status) }}',
                  selectedReason: '{{ old('late_reason', $attendance->late_reason ?? '') }}',
                  isLate() {
                      if (this.status === 'late') return true;
                      if (!this.checkIn) return false;
                      const parts = this.checkIn.split('T');
                      if (parts.length < 2) return false;
                      const timeParts = parts[1].split(':');
                      const h = parseInt(timeParts[0], 10);
                      const m = parseInt(timeParts[1], 10);
                      return (h > 9) || (h === 9 && m > 0);
                  },
                  hasExistingReason: {{ !empty($attendance->late_reason) ? 'true' : 'false' }},
                  showLateSection() {
                      return this.isLate() || this.hasExistingReason;
                  }
              }"
              class="bg-white p-8 rounded-2xl border border-[#DDE4E9] shadow-sm space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Shift *</label>
                    <select name="shift_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-[#16232B]">
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" {{ old('shift_id', $attendance->shift_id) == $s->id ? 'selected' : '' }}>
                                {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }} ({{ $s->formatted_start_time }}-{{ $s->formatted_end_time }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Status *</label>
                    <select name="status" x-model="status" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-[#16232B]">
                        <option value="present">🟢 Present</option>
                        <option value="late">🟠 Late</option>
                        <option value="absent">🔴 Absent</option>
                        <option value="half_day">🟡 Half Day</option>
                        <option value="leave">🔵 Leave</option>
                        <option value="holiday">🎉 Holiday</option>
                        <option value="holiday_worked">⭐ Holiday Worked</option>
                        <option value="off_day">⚪ Off Day</option>
                        <option value="wfh">🏠 Work From Home (WFH)</option>
                        <option value="hybrid">🔀 Hybrid Work (HYB)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Check-In Timestamp</label>
                    <input type="datetime-local" name="check_in" x-model="checkIn" value="{{ old('check_in', $attendance->check_in ? $attendance->check_in->format('Y-m-d\TH:i') : '') }}" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-[#16232B]">Check-Out Timestamp</label>
                        <button type="button" onclick="document.querySelector('input[name=check_out]').value=''; document.querySelector('select[name=status]').value='present';" class="text-[11px] text-amber-600 hover:text-amber-800 font-semibold underline" title="Clear to mark shift as currently active / in progress">
                            Clear (Undo Checkout)
                        </button>
                    </div>
                    <input type="datetime-local" name="check_out" value="{{ old('check_out', $attendance->check_out ? $attendance->check_out->format('Y-m-d\TH:i') : '') }}" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono">
                    <p class="text-[10px] text-slate-400 mt-1">Leave empty or click "Clear" if punched out by mistake to resume shift.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Break Duration (Minutes)</label>
                    <input type="number" name="break_duration" value="{{ old('break_duration', $attendance->break_duration) }}" min="0" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono">
                </div>

                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="recalculate" value="1" checked class="w-4 h-4 rounded text-[#C71D21]">
                        <span class="text-xs font-bold text-[#16232B]">Auto-recalculate metrics (Late, Hours, Overtime)</span>
                    </label>
                </div>
            </div>

            <!-- Late Arrival Reason (Employee Self-Service Monitoring) -->
            <div x-show="showLateSection()" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="p-5 rounded-2xl bg-amber-50/70 border border-amber-200/90 space-y-3.5">
                
                <div class="flex items-center justify-between pb-3 border-b border-amber-200/60">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        <span class="text-xs font-black uppercase tracking-wider text-amber-900">Late Arrival Reason</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">Employee Self-Service</span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] font-bold text-amber-800">
                        @if($attendance->late_minutes > 0)
                            <span class="px-2 py-0.5 rounded-md bg-amber-200/80 text-amber-950 font-mono">{{ format_minutes_hm($attendance->late_minutes) }} late</span>
                        @endif
                    </div>
                </div>

                @if(!empty($attendance->late_reason))
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3 bg-white rounded-xl border border-amber-200/80 shadow-2xs">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Selected Reason</span>
                            <span class="font-extrabold text-[#16232B] text-sm mt-0.5 block flex items-center gap-1.5">
                                <span>⚠️</span>
                                <span>{{ $attendance->late_reason }}</span>
                            </span>
                        </div>
                        <div class="p-3 bg-white rounded-xl border border-amber-200/80 shadow-2xs">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Explanation / Notes</span>
                            <span class="text-[#16232B] italic mt-0.5 block">{{ $attendance->late_reason_notes ?: 'No additional notes provided' }}</span>
                        </div>
                    </div>
                    @if($attendance->late_reason_recorded_by)
                        <div class="pt-2 border-t border-amber-200/50 text-[10px] text-amber-800 flex items-center justify-between">
                            <span>Entered by: <strong>{{ $attendance->lateReasonRecordedByUser?->name ?? 'Employee' }}</strong></span>
                            @if($attendance->late_reason_recorded_at)
                                <span>{{ $attendance->late_reason_recorded_at->format('M d, Y h:i A') }}</span>
                            @endif
                        </div>
                    @endif
                @else
                    <div class="p-4 bg-white/90 rounded-xl border border-amber-200 text-xs text-amber-900 space-y-1">
                        <div class="flex items-center gap-1.5 font-bold">
                            <span>⏱️</span>
                            <span>Pending Employee Submission</span>
                        </div>
                        <p class="text-[11px] text-slate-600 leading-relaxed">
                            The employee has not entered a late arrival reason yet. Employees enter and manage their own late-arrival reasons directly through Employee Self-Service.
                        </p>
                    </div>
                @endif
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Supervisor Notes</label>
                <textarea name="notes" rows="2" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">{{ old('notes', $attendance->notes) }}</textarea>
            </div>

            <div class="pt-4 border-t border-[#DDE4E9] flex items-center justify-end gap-3">
                <a href="{{ route('admin.attendance.index') }}" class="px-5 py-2.5 rounded-xl bg-[#F4F6F8] hover:bg-slate-200 text-[#16232B] text-xs font-bold">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#C71D21] hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20">Update Record</button>
            </div>
        </form>

        <!-- Audit Trail History Table -->
        <div class="mt-8 bg-white p-6 sm:p-8 rounded-2xl border border-[#DDE4E9] shadow-sm space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#DDE4E9]">
                <div class="flex items-center gap-2">
                    <span class="text-base">📜</span>
                    <h3 class="text-sm font-extrabold text-[#16232B] uppercase tracking-wider">Late Arrival Reason Audit History</h3>
                </div>
                <span class="text-[11px] font-bold text-[#4B5C66]">{{ $attendance->lateArrivalHistories->count() }} Change {{ Str::plural('Record', $attendance->lateArrivalHistories->count()) }}</span>
            </div>

            @if($attendance->lateArrivalHistories->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm font-medium text-[#16232B]">
                        <thead class="bg-[#F4F6F8] text-slate-600 font-bold uppercase text-[10px] tracking-wider border-y border-[#DDE4E9]">
                            <tr>
                                <th class="px-3 py-2.5">Date &amp; Time</th>
                                <th class="px-3 py-2.5">Action</th>
                                <th class="px-3 py-2.5">Changed By</th>
                                <th class="px-3 py-2.5">Reason &amp; Notes</th>
                                <th class="px-3 py-2.5">Review Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DDE4E9]">
                            @foreach($attendance->lateArrivalHistories->sortByDesc('created_at') as $history)
                                <tr class="hover:bg-[#F4F6F8]">
                                    <td class="px-3 py-2.5 font-mono text-[11px] text-[#16232B] whitespace-nowrap">
                                        {{ $history->created_at->format('M d, Y h:i A') }}
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#F4F6F8] text-[#16232B] border border-[#DDE4E9]">
                                            {{ ucwords(str_replace('_', ' ', $history->action)) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 font-bold text-[#16232B] whitespace-nowrap">
                                        {{ $history->changedByUser?->name ?? 'System' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 max-w-xs">
                                        @if($history->late_reason)
                                            <span class="font-bold text-[#16232B]">{{ $history->late_reason }}</span>
                                        @endif
                                        @if($history->late_reason_notes)
                                            <span class="block text-[11px] text-[#4B5C66] italic mt-0.5">{{ $history->late_reason_notes }}</span>
                                        @endif
                                        @if($history->review_notes && !str_contains($history->review_notes, 'Reason:'))
                                            <span class="block text-[10px] text-amber-700 font-mono mt-0.5">{{ $history->review_notes }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        @if($history->review_status)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold 
                                                {{ $history->review_status === 'reviewed' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : ($history->review_status === 'follow_up_required' ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-amber-100 text-amber-800 border border-amber-200') }}">
                                                {{ ucwords(str_replace('_', ' ', $history->review_status)) }}
                                            </span>
                                        @else
                                            <span class="text-slate-300">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-6 text-center text-slate-400 text-xs bg-[#F4F6F8] rounded-2xl border border-dashed border-[#DDE4E9]">
                    No reason changes or audit entries recorded yet for this attendance record.
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
