<x-app-layout>
    <x-slot name="header">Edit Attendance Record</x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Edit Attendance: {{ $attendance->employee->full_name }}</h2>
                <p class="text-xs text-slate-500">Shift Date: <span class="font-bold text-slate-800">{{ $attendance->attendance_date->format('M d, Y') }}</span> ({{ $attendance->employee->employee_id }})</p>
            </div>
            <a href="{{ route('admin.attendance.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">&larr; Back to attendance</a>
        </div>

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
              class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Shift *</label>
                    <select name="shift_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" {{ old('shift_id', $attendance->shift_id) == $s->id ? 'selected' : '' }}>
                                {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }} ({{ $s->formatted_start_time }}-{{ $s->formatted_end_time }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Status *</label>
                    <select name="status" x-model="status" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
                        <option value="present">🟢 Present</option>
                        <option value="late">🟠 Late</option>
                        <option value="absent">🔴 Absent</option>
                        <option value="half_day">🟡 Half Day</option>
                        <option value="leave">🔵 Leave</option>
                        <option value="holiday">🎉 Holiday</option>
                        <option value="off_day">⚪ Off Day</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Check-In Timestamp</label>
                    <input type="datetime-local" name="check_in" x-model="checkIn" value="{{ old('check_in', $attendance->check_in ? $attendance->check_in->format('Y-m-d\TH:i') : '') }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-slate-700">Check-Out Timestamp</label>
                        <button type="button" onclick="document.querySelector('input[name=check_out]').value=''; document.querySelector('select[name=status]').value='present';" class="text-[11px] text-amber-600 hover:text-amber-800 font-semibold underline" title="Clear to mark shift as currently active / in progress">
                            Clear (Undo Checkout)
                        </button>
                    </div>
                    <input type="datetime-local" name="check_out" value="{{ old('check_out', $attendance->check_out ? $attendance->check_out->format('Y-m-d\TH:i') : '') }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                    <p class="text-[10px] text-slate-400 mt-1">Leave empty or click "Clear" if punched out by mistake to resume shift.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Break Duration (Minutes)</label>
                    <input type="number" name="break_duration" value="{{ old('break_duration', $attendance->break_duration) }}" min="0" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="recalculate" value="1" checked class="w-4 h-4 rounded text-brand-600">
                        <span class="text-xs font-bold text-slate-700">Auto-recalculate metrics (Late, Hours, Overtime)</span>
                    </label>
                </div>
            </div>

            <!-- Late Arrival Reason & Review Section -->
            <div x-show="showLateSection()" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="p-5 rounded-2xl bg-amber-50/70 border border-amber-200/90 space-y-4">
                
                <div class="flex items-center justify-between pb-3 border-b border-amber-200/60">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                        <span class="text-xs font-black uppercase tracking-wider text-amber-900">Late Arrival Reason &amp; Review</span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] font-bold text-amber-800">
                        @if($attendance->late_minutes > 0)
                            <span class="px-2 py-0.5 rounded-md bg-amber-200/80 text-amber-950 font-mono">{{ $attendance->late_minutes }}m late</span>
                        @endif
                        @if($attendance->late_review_status)
                            {!! $attendance->late_review_badge !!}
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-amber-950 mb-1.5">Late Reason *</label>
                        <select name="late_reason" 
                                x-model="selectedReason"
                                :required="isLate()"
                                class="w-full px-3.5 py-2.5 bg-white border border-amber-300 rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-amber-500">
                            <option value="">Select Late Reason...</option>
                            @foreach(\App\Models\Attendance::PREDEFINED_LATE_REASONS as $reason)
                                <option value="{{ $reason }}" {{ old('late_reason', $attendance->late_reason) === $reason ? 'selected' : '' }}>
                                    {{ $reason }}
                                </option>
                            @endforeach
                        </select>
                        @error('late_reason')
                            <span class="text-[11px] text-rose-600 font-bold block mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-amber-950 mb-1.5">
                            <span>Additional Notes</span>
                            <span class="font-normal text-amber-700" x-show="selectedReason !== 'Other'">(Optional)</span>
                            <span class="font-bold text-rose-600" x-show="selectedReason === 'Other'">* (Required for 'Other')</span>
                        </label>
                        <textarea name="late_reason_notes" 
                                  rows="2" 
                                  :required="selectedReason === 'Other'"
                                  placeholder="Provide short explanation or additional context..." 
                                  class="w-full px-3.5 py-2 bg-white border border-amber-300 rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-amber-500">{{ old('late_reason_notes', $attendance->late_reason_notes) }}</textarea>
                        @error('late_reason_notes')
                            <span class="text-[11px] text-rose-600 font-bold block mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-amber-950 mb-1.5">Review / Approval Status</label>
                        <select name="late_review_status" 
                                class="w-full px-3.5 py-2.5 bg-white border border-amber-300 rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-amber-500">
                            <option value="pending_review" {{ old('late_review_status', $attendance->late_review_status) === 'pending_review' ? 'selected' : '' }}>⏳ Pending Review</option>
                            <option value="reviewed" {{ old('late_review_status', $attendance->late_review_status) === 'reviewed' ? 'selected' : '' }}>✅ Reviewed</option>
                            <option value="follow_up_required" {{ old('late_review_status', $attendance->late_review_status) === 'follow_up_required' ? 'selected' : '' }}>⚠️ Follow-up Required</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-amber-950 mb-1.5">Reviewer Notes</label>
                        <textarea name="late_review_notes" 
                                  rows="2" 
                                  placeholder="Supervisor comments or follow-up instructions..." 
                                  class="w-full px-3.5 py-2 bg-white border border-amber-300 rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-amber-500">{{ old('late_review_notes', $attendance->late_review_notes) }}</textarea>
                    </div>
                </div>

                @if($attendance->late_reason_recorded_by || $attendance->late_reviewed_by)
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-amber-200/50 text-[10px] text-amber-800">
                        @if($attendance->late_reason_recorded_by)
                            <span>Recorded by: <strong>{{ $attendance->lateReasonRecordedByUser?->name ?? 'User #'.$attendance->late_reason_recorded_by }}</strong> on {{ $attendance->late_reason_recorded_at?->format('M d, Y h:i A') }}</span>
                        @endif
                        @if($attendance->late_reviewed_by)
                            <span>Reviewed by: <strong>{{ $attendance->lateReviewedByUser?->name ?? 'User #'.$attendance->late_reviewed_by }}</strong> on {{ $attendance->late_reviewed_at?->format('M d, Y h:i A') }}</span>
                        @endif
                    </div>
                @endif
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Supervisor Notes</label>
                <textarea name="notes" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">{{ old('notes', $attendance->notes) }}</textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.attendance.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20">Update Record</button>
            </div>
        </form>

        <!-- Audit Trail History Table -->
        <div class="mt-8 bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="text-base">📜</span>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Late Arrival Reason Audit History</h3>
                </div>
                <span class="text-[11px] font-bold text-slate-500">{{ $attendance->lateArrivalHistories->count() }} Change {{ Str::plural('Record', $attendance->lateArrivalHistories->count()) }}</span>
            </div>

            @if($attendance->lateArrivalHistories->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-y border-slate-200">
                            <tr>
                                <th class="px-3 py-2.5">Date &amp; Time</th>
                                <th class="px-3 py-2.5">Action</th>
                                <th class="px-3 py-2.5">Changed By</th>
                                <th class="px-3 py-2.5">Reason &amp; Notes</th>
                                <th class="px-3 py-2.5">Review Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($attendance->lateArrivalHistories->sortByDesc('created_at') as $history)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-3 py-2.5 font-mono text-[11px] text-slate-700 whitespace-nowrap">
                                        {{ $history->created_at->format('M d, Y h:i A') }}
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                            {{ ucwords(str_replace('_', ' ', $history->action)) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 font-bold text-slate-900 whitespace-nowrap">
                                        {{ $history->changedByUser?->name ?? 'System' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 max-w-xs">
                                        @if($history->late_reason)
                                            <span class="font-bold text-slate-800">{{ $history->late_reason }}</span>
                                        @endif
                                        @if($history->late_reason_notes)
                                            <span class="block text-[11px] text-slate-500 italic mt-0.5">{{ $history->late_reason_notes }}</span>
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
                <div class="p-6 text-center text-slate-400 text-xs bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                    No reason changes or audit entries recorded yet for this attendance record.
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
