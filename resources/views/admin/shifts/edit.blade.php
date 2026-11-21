<x-app-layout>
    <x-slot name="header">Edit Shift Schedule</x-slot>

    <div class="max-w-4xl mx-auto space-y-5 sm:space-y-6">
        <x-page-banner
            title="Edit: {{ $shift->name }}"
            subtitle="{{ $shift->type === 'night' ? '🌙 Night Shift' : '🌞 Day Shift' }} Schedule Configuration"
            icon="clock"
            badge="Shift Configuration"
        >
            <x-slot:actions>
                <a href="{{ route('admin.shifts.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all text-center w-full sm:w-auto">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5 text-white" />
                    <span>Back to Shifts</span>
                </a>
            </x-slot:actions>
        </x-page-banner>

        <form action="{{ route('admin.shifts.update', $shift) }}" method="POST" class="bg-white p-4 sm:p-6 lg:p-8 rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-xs space-y-4 sm:space-y-5">
            @csrf
            @method('PUT')

            <!-- Shift Name -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Shift Name *</label>
                <input type="text" name="name" value="{{ old('name', $shift->name) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-[#16232B] focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all">
                @error('name')
                    <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <!-- Responsive 2-Column Grid (Stacks on Mobile, Side-by-Side on Tablet/Desktop) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                
                <!-- Shift Type -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Shift Type *</label>
                    <select name="type" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-[#16232B] focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all cursor-pointer">
                        <option value="day" {{ old('type', $shift->type) === 'day' ? 'selected' : '' }}>🌞 Day Shift (Standard Workday)</option>
                        <option value="night" {{ old('type', $shift->type) === 'night' ? 'selected' : '' }}>🌙 Night Shift (Crosses Midnight)</option>
                        <option value="custom" {{ old('type', $shift->type) === 'custom' ? 'selected' : '' }}>⚙️ Custom Flexible Shift</option>
                    </select>
                    @error('type')
                        <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Status *</label>
                    <select name="status" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-[#16232B] focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all cursor-pointer">
                        <option value="active" {{ old('status', $shift->status) === 'active' ? 'selected' : '' }}>🟢 Active</option>
                        <option value="inactive" {{ old('status', $shift->status) === 'inactive' ? 'selected' : '' }}>⚪ Inactive</option>
                    </select>
                    @error('status')
                        <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Start Time -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Start Time * (24h HH:MM)</label>
                    <input type="time" name="start_time" value="{{ old('start_time', substr($shift->start_time, 0, 5)) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono text-[#16232B] focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all">
                    @error('start_time')
                        <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- End Time -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">End Time * (24h HH:MM)</label>
                    <input type="time" name="end_time" value="{{ old('end_time', substr($shift->end_time, 0, 5)) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono text-[#16232B] focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all">
                    <span class="text-[10px] text-slate-400 mt-1 block">For overnight night shifts, end time arrives next morning.</span>
                    @error('end_time')
                        <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Grace Period -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Grace Period (Minutes)</label>
                    <input type="number" name="grace_period" value="{{ old('grace_period', $shift->grace_period) }}" min="0" max="120" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono text-[#16232B] focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all">
                    <span class="text-[10px] text-slate-400 mt-1 block">Allowed delay before marked as late (0 to 120 mins).</span>
                    @error('grace_period')
                        <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Break Duration -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Break Duration (Minutes)</label>
                    <input type="number" name="break_duration" value="{{ old('break_duration', $shift->break_duration) }}" min="0" max="180" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono text-[#16232B] focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all">
                    <span class="text-[10px] text-slate-400 mt-1 block">Deducted from gross duration for expected net work hours.</span>
                    @error('break_duration')
                        <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

            </div>

            <!-- Description -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Description (Optional)</label>
                <textarea name="description" rows="2" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-[#16232B] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all">{{ old('description', $shift->description) }}</textarea>
                @error('description')
                    <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <!-- Action Buttons Footer -->
            <div class="pt-4 border-t border-[#DDE4E9] flex flex-col-reverse xs:flex-row items-stretch xs:items-center justify-end gap-2.5 sm:gap-3">
                <a href="{{ route('admin.shifts.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#16232B] text-xs font-bold text-center transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#C71D21] hover:bg-[#9F1619] active:scale-95 text-white text-xs font-bold shadow-xs transition-all cursor-pointer text-center">
                    Update Shift
                </button>
            </div>
        </form>
    </div>
</x-app-layout>