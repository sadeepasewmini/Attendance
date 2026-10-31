<x-app-layout>
    <x-slot name="header">Edit Shift Schedule</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="Edit: {{ $shift->name }}"
            subtitle="{{ $shift->type === 'night' ? '🌙 Night Shift' : '🌞 Day Shift' }} Schedule Configuration"
            icon="clock"
            badge="Shift Configuration"
        >
            <x-slot:actions>
                <a href="{{ route('admin.shifts.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                    <span>&larr; Back to Shifts</span>
                </a>
            </x-slot:actions>
        </x-page-banner>
<form action="{{ route('admin.shifts.update', $shift) }}" method="POST" class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Shift Name *</label>
                <input type="text" name="name" value="{{ old('name', $shift->name) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Shift Type *</label>
                    <select name="type" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                        <option value="day" {{ old('type', $shift->type) === 'day' ? 'selected' : '' }}>🌞 Day Shift</option>
                        <option value="night" {{ old('type', $shift->type) === 'night' ? 'selected' : '' }}>🌙 Night Shift (Crosses Midnight)</option>
                        <option value="custom" {{ old('type', $shift->type) === 'custom' ? 'selected' : '' }}>⚙️ Custom Flexible Shift</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Status *</label>
                    <select name="status" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                        <option value="active" {{ old('status', $shift->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $shift->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Start Time * (24h HH:MM)</label>
                    <input type="time" name="start_time" value="{{ old('start_time', substr($shift->start_time, 0, 5)) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">End Time * (24h HH:MM)</label>
                    <input type="time" name="end_time" value="{{ old('end_time', substr($shift->end_time, 0, 5)) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Grace Period (Minutes)</label>
                    <input type="number" name="grace_period" value="{{ old('grace_period', $shift->grace_period) }}" min="0" max="120" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Break Duration (Minutes)</label>
                    <input type="number" name="break_duration" value="{{ old('break_duration', $shift->break_duration) }}" min="0" max="180" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Description</label>
                <textarea name="description" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">{{ old('description', $shift->description) }}</textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.shifts.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20">Update Shift</button>
            </div>
        </form>
    </div>
</x-app-layout>
