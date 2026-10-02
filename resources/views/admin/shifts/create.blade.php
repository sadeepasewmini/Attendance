<x-app-layout>
    <x-slot name="header">Create Shift Schedule</x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Create Working Shift</h2>
                <p class="text-xs text-slate-500">Define working hours, shift type (Day/Night/Custom), grace period, and break duration</p>
            </div>
            <a href="{{ route('admin.shifts.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">&larr; Back to shifts</a>
        </div>

        <form action="{{ route('admin.shifts.store') }}" method="POST" class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Shift Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Afternoon Support Shift" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Shift Type *</label>
                    <select name="type" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                        <option value="day" {{ old('type') === 'day' ? 'selected' : '' }}>🌞 Day Shift</option>
                        <option value="night" {{ old('type') === 'night' ? 'selected' : '' }}>🌙 Night Shift (Crosses Midnight)</option>
                        <option value="custom" {{ old('type') === 'custom' ? 'selected' : '' }}>⚙️ Custom Flexible Shift</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Status *</label>
                    <select name="status" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                        <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Start Time * (24h HH:MM)</label>
                    <input type="time" name="start_time" value="{{ old('start_time', '08:00') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">End Time * (24h HH:MM)</label>
                    <input type="time" name="end_time" value="{{ old('end_time', '17:00') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                    <span class="text-[10px] text-slate-400 mt-1 block">For night shifts, end time is on next morning.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Grace Period (Minutes)</label>
                    <input type="number" name="grace_period" value="{{ old('grace_period', 15) }}" min="0" max="120" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Break Duration (Minutes)</label>
                    <input type="number" name="break_duration" value="{{ old('break_duration', 60) }}" min="0" max="180" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Description</label>
                <textarea name="description" rows="2" placeholder="Brief description of departments or teams using this shift..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">{{ old('description') }}</textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.shifts.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20">Save Shift</button>
            </div>
        </form>
    </div>
</x-app-layout>
