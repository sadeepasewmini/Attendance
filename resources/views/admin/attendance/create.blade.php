@php
    $isContextualEdit = isset($selectedEmployee, $selectedDate) && $selectedEmployee && $selectedDate;
@endphp
<x-app-layout>
    <x-slot name="header">{{ $isContextualEdit ? 'Edit Attendance Record' : 'Record Manual Attendance' }}</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        @if($isContextualEdit)
            <x-page-banner
                title="Edit Attendance: {{ $selectedEmployee->full_name }}"
                subtitle="Shift Date: {{ $selectedDate->format('M d, Y') }} ({{ $selectedEmployee->employee_id }})"
                icon="pencil"
                badge="Record Modification"
            >
                <x-slot:actions>
                    <a href="{{ route('admin.attendance.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                        <span>&larr; Back to Records</span>
                    </a>
                </x-slot:actions>
            </x-page-banner>
        @else
            <x-page-banner
                title="Manual Attendance Entry"
                subtitle="Working hours, late arrival, early departure, and overtime are calculated automatically"
                icon="calendar-check"
                badge="Attendance Entry"
            >
                <x-slot:actions>
                    <a href="{{ route('admin.attendance.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                        <span>&larr; Back to Records</span>
                    </a>
                </x-slot:actions>
            </x-page-banner>
        @endif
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
              class="bg-white p-8 rounded-2xl border border-[#DDE4E9] shadow-sm space-y-5">
            @csrf

            @if($isContextualEdit)
                <input type="hidden" name="employee_id" value="{{ $selectedEmployee->id }}">
                <input type="hidden" name="attendance_date" value="{{ $selectedDate->toDateString() }}">
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @if(!$isContextualEdit)
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Employee *</label>
                        <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-[#16232B] focus:bg-white focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                            <option value="">Select Employee...</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" {{ old('employee_id', request('employee_id')) == $emp->id ? 'selected' : '' }}>
                                    {{ $emp->full_name }} ({{ $emp->employee_id }} - {{ $emp->shift->name ?? 'No Shift' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Shift *</label>
                    <select name="shift_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" {{ old('shift_id', $selectedEmployee?->assigned_shift_id) == $s->id ? 'selected' : '' }}>
                                {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }} ({{ $s->formatted_start_time }}-{{ $s->formatted_end_time }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(!$isContextualEdit)
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Shift Date *</label>
                        <input type="date" name="attendance_date" value="{{ old('attendance_date', request('date', date('Y-m-d'))) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono">
                        <span class="text-[10px] text-slate-400 mt-1 block">For night shifts crossing midnight, select the starting shift date.</span>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Status *</label>
                    <select name="status" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-[#16232B] focus:bg-white focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                        <option value="">Auto-Detect from Timestamps</option>
                        <option value="present" {{ old('status', request('status')) === 'present' ? 'selected' : '' }}>🟢 Present</option>
                        <option value="late" {{ old('status', request('status')) === 'late' ? 'selected' : '' }}>🟠 Late</option>
                        <option value="absent" {{ old('status', request('status')) === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                        <option value="half_day" {{ old('status', request('status')) === 'half_day' ? 'selected' : '' }}>🟡 Half Day</option>
                        <option value="leave" {{ old('status', request('status')) === 'leave' ? 'selected' : '' }}>🔵 Leave</option>
                        <option value="holiday" {{ old('status', request('status')) === 'holiday' ? 'selected' : '' }}>🎉 Holiday</option>
                        <option value="holiday_worked" {{ old('status', request('status')) === 'holiday_worked' ? 'selected' : '' }}>⭐ Holiday Worked</option>
                        <option value="off_day" {{ old('status', request('status')) === 'off_day' ? 'selected' : '' }}>⚪ Off Day</option>
                        <option value="wfh" {{ old('status', request('status')) === 'wfh' ? 'selected' : '' }}>🏠 Work From Home (WFH)</option>
                        <option value="hybrid" {{ old('status', request('status')) === 'hybrid' ? 'selected' : '' }}>🔀 Hybrid Work (HYB)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Check-In Timestamp</label>
                    <input type="datetime-local" name="check_in" x-model="checkIn" value="{{ old('check_in') }}" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B]">Check-Out Timestamp</label>
                        <button type="button" onclick="document.querySelector('input[name=check_out]').value='';" class="text-[11px] text-amber-600 hover:text-amber-800 font-semibold underline cursor-pointer" title="Clear Check-Out Timestamp">
                            Clear (Undo Checkout)
                        </button>
                    </div>
                    <input type="datetime-local" name="check_out" value="{{ old('check_out') }}" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono">
                    <p class="text-[10px] text-slate-400 mt-1">Leave empty or click "Clear" if punched out by mistake to resume shift.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Break Duration (Minutes)</label>
                    <input type="number" name="break_duration" value="{{ old('break_duration', 0) }}" min="0" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono">
                </div>

                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="recalculate" value="1" checked class="w-4 h-4 rounded text-[#C71D21]">
                        <span class="text-xs font-bold text-[#16232B]">Auto-recalculate metrics (Late, Hours, Overtime)</span>
                    </label>
                </div>
            </div>

            <!-- Late Arrival Notice (Dynamic when check-in > 9:00 AM) -->
            <div x-show="isLate()" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-3">
                <span class="text-base">⏱️</span>
                <div class="space-y-0.5">
                    <span class="font-bold block">Late Arrival Notice (<span x-text="window.formatMinutesHm(getLateMinutes()) + ' late'"></span>)</span>
                    <p class="text-[11px] text-amber-800 leading-relaxed">
                        This attendance check-in is past the scheduled start time. Late arrival reasons are entered and managed directly by the employee through Employee Self-Service.
                    </p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Supervisor Notes</label>
                <textarea name="notes" rows="2" placeholder="Optional notes regarding tardiness, early leave, or manual adjustment..." class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 border-t border-[#DDE4E9] flex items-center justify-end gap-3">
                <a href="{{ route('admin.attendance.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#C71D21] hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20">{{ $isContextualEdit ? 'Update Record' : 'Save & Calculate Record' }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
