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

        <form action="{{ route('admin.attendance.update', $attendance) }}" method="POST" class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-5">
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
                    <select name="status" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
                        <option value="present" {{ old('status', $attendance->status) === 'present' ? 'selected' : '' }}>🟢 Present</option>
                        <option value="late" {{ old('status', $attendance->status) === 'late' ? 'selected' : '' }}>🟠 Late</option>
                        <option value="absent" {{ old('status', $attendance->status) === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                        <option value="half_day" {{ old('status', $attendance->status) === 'half_day' ? 'selected' : '' }}>🟡 Half Day</option>
                        <option value="leave" {{ old('status', $attendance->status) === 'leave' ? 'selected' : '' }}>🔵 Leave</option>
                        <option value="holiday" {{ old('status', $attendance->status) === 'holiday' ? 'selected' : '' }}>🎉 Holiday</option>
                        <option value="off_day" {{ old('status', $attendance->status) === 'off_day' ? 'selected' : '' }}>⚪ Off Day</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Check-In Timestamp</label>
                    <input type="datetime-local" name="check_in" value="{{ old('check_in', $attendance->check_in ? $attendance->check_in->format('Y-m-d\TH:i') : '') }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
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

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Supervisor Notes</label>
                <textarea name="notes" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">{{ old('notes', $attendance->notes) }}</textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.attendance.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20">Update Record</button>
            </div>
        </form>
    </div>
</x-app-layout>
