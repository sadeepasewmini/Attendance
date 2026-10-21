<x-app-layout>
    <x-slot name="header">Record Manual Attendance</x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Manual Attendance Entry</h2>
                <p class="text-xs text-slate-500">Working hours, late arrival, early departure, and overtime are calculated automatically</p>
            </div>
            <a href="{{ route('admin.attendance.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">&larr; Back to attendance</a>
        </div>

        <form action="{{ route('admin.attendance.store') }}" method="POST" 
              x-data="{
                  checkIn: '{{ old('check_in', '') }}',
                  selectedReason: '{{ old('late_reason', '') }}',
                  isLate() {
                      if (!this.checkIn) return false;
                      const parts = this.checkIn.split('T');
                      if (parts.length < 2) return false;
                      const timeParts = parts[1].split(':');
                      const h = parseInt(timeParts[0], 10);
                      const m = parseInt(timeParts[1], 10);
                      return (h > 9) || (h === 9 && m > 0);
                  },
                  getLateMinutes() {
                      if (!this.isLate()) return 0;
                      const parts = this.checkIn.split('T');
                      const timeParts = parts[1].split(':');
                      const h = parseInt(timeParts[0], 10);
                      const m = parseInt(timeParts[1], 10);
                      return Math.max(0, ((h - 9) * 60) + m);
                  }
              }"
              class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Employee *</label>
                <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-brand-500">
                    <option value="">Select Employee...</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ old('employee_id') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }} ({{ $emp->employee_id }} - {{ $emp->shift->name ?? 'No Shift' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Shift *</label>
                    <select name="shift_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-brand-500">
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" {{ old('shift_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }} ({{ $s->formatted_start_time }}-{{ $s->formatted_end_time }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Shift Date *</label>
                    <input type="date" name="attendance_date" value="{{ old('attendance_date', date('Y-m-d')) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                    <span class="text-[10px] text-slate-400 mt-1 block">For night shifts crossing midnight, select the starting shift date.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Check-In Timestamp</label>
                    <input type="datetime-local" name="check_in" x-model="checkIn" value="{{ old('check_in') }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Check-Out Timestamp</label>
                    <input type="datetime-local" name="check_out" value="{{ old('check_out') }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Break Duration (Minutes)</label>
                    <input type="number" name="break_duration" value="{{ old('break_duration', 60) }}" min="0" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>
            </div>

            <!-- Late Arrival Reason Section (Dynamic when check-in > 9:00 AM) -->
            <div x-show="isLate()" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="p-5 rounded-2xl bg-amber-50/70 border border-amber-200/90 space-y-4">
                
                <div class="flex items-center justify-between pb-3 border-b border-amber-200/60">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                        <span class="text-xs font-black uppercase tracking-wider text-amber-900">Late Arrival Reason Required</span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] font-bold text-amber-800">
                        <span>Office Start: 09:00 AM</span>
                        <span>&bull;</span>
                        <span class="px-2 py-0.5 rounded-md bg-amber-200/80 text-amber-950 font-mono" x-text="getLateMinutes() + 'm late'"></span>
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
                                <option value="{{ $reason }}" {{ old('late_reason') === $reason ? 'selected' : '' }}>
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
                                  class="w-full px-3.5 py-2 bg-white border border-amber-300 rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-amber-500">{{ old('late_reason_notes') }}</textarea>
                        @error('late_reason_notes')
                            <span class="text-[11px] text-rose-600 font-bold block mt-1">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <p class="text-[10px] text-amber-700/80 italic">
                    ℹ️ Note: Do not disclose unnecessary sensitive medical or personal information. Submission recorded with user timestamp.
                </p>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Supervisor Notes</label>
                <textarea name="notes" rows="2" placeholder="Optional notes regarding tardiness, early leave, or manual adjustment..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.attendance.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20">Save & Calculate Record</button>
            </div>
        </form>
    </div>
</x-app-layout>
