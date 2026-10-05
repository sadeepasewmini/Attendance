<x-app-layout>
    <x-slot name="header">Day & Night Working Shifts</x-slot>

    <!-- Top Action Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-slate-900 tracking-tight font-display">Shift Schedules & Midnight Crossing Rules</h2>
            <p class="text-xs text-slate-500">Day Shifts (e.g. 08:00 AM - 05:00 PM) & Night Shifts (e.g. 08:00 PM - 05:00 AM crossing midnight)</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="document.getElementById('assignShiftModal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 text-xs font-bold border border-slate-200 shadow-2xs transition-all cursor-pointer">
                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                <span>Assign / Rotate Shift</span>
            </button>
            <a href="{{ route('admin.shifts.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-md shadow-red-500/20 transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Create New Shift</span>
            </a>
        </div>
    </div>

    <!-- Night Shift Logic Callout Banner -->
    <div class="mb-6 p-4 rounded-3xl bg-red-50 border border-red-100 text-slate-800 text-xs flex items-start gap-3 shadow-2xs">
        <span class="text-2xl flex-shrink-0">🌙</span>
        <div>
            <strong class="font-extrabold text-[#E4262A]">Overnight Night-Shift Rule Activated:</strong>
            <p class="mt-0.5 text-slate-600 leading-relaxed">
                When an employee starts a night shift (e.g., Sep 29 at 08:00 PM) and finishes next morning (Sep 30 at 05:00 AM), the 05:00 AM checkout automatically attaches to the <strong class="text-slate-900">September 29 night shift</strong>. A separate attendance record is never incorrectly spawned.
            </p>
        </div>
    </div>

    <!-- Shifts Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        @forelse($shifts as $shift)
            @php $isNight = $shift->crossesMidnight(); @endphp
            <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-sm hover:shadow-md hover:border-red-200 flex flex-col justify-between transition-all group">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black {{ $isNight ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                            <span>{{ $isNight ? '🌙 Night Shift' : '🌞 Day Shift' }}</span>
                        </span>
                        <span class="text-xs font-black px-2.5 py-0.5 rounded-full {{ $shift->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                            {{ ucfirst($shift->status) }}
                        </span>
                    </div>

                    <h3 class="text-base font-black text-slate-900 group-hover:text-[#E4262A] transition-colors">{{ $shift->name }}</h3>
                    <p class="text-xs text-slate-500 mt-1">{{ $shift->description ?? 'Standard office shift schedule' }}</p>

                    <!-- Timings Block -->
                    <div class="mt-5 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500 font-semibold">Shift Timing:</span>
                            <span class="font-mono font-bold text-slate-900">{{ $shift->formatted_start_time }} &rarr; {{ $shift->formatted_end_time }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs mt-2">
                            <span class="text-slate-500 font-semibold">Grace Period:</span>
                            <span class="font-mono font-semibold text-slate-700">{{ $shift->grace_period }} minutes</span>
                        </div>
                        <div class="flex items-center justify-between text-xs mt-2">
                            <span class="text-slate-500 font-semibold">Break Duration:</span>
                            <span class="font-mono font-semibold text-slate-700">{{ $shift->break_duration }} minutes</span>
                        </div>
                        <div class="flex items-center justify-between text-xs mt-2 pt-2 border-t border-slate-200">
                            <span class="text-slate-500 font-bold">Expected Work:</span>
                            <span class="font-mono font-black text-emerald-700">{{ $shift->expected_work_hours }} hrs/day</span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">
                        <strong class="text-slate-900">{{ $shift->employees_count }}</strong> Employees Assigned
                    </span>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.shifts.edit', $shift) }}" class="p-2 text-slate-400 hover:text-[#E4262A] hover:bg-red-50 rounded-xl transition-colors" title="Edit Shift">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        </a>
                        <form action="{{ route('admin.shifts.destroy', $shift) }}" method="POST" onsubmit="return confirm('Delete this shift?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer" title="Delete Shift">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-3 p-12 text-center text-slate-500 bg-white rounded-3xl border border-slate-200">
                No shifts found. Create your first shift schedule.
            </div>
        @endforelse
    </div>

    <!-- SHIFT ASSIGNMENT / ROTATION MODAL -->
    <div id="assignShiftModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 text-slate-800">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-black text-slate-900 font-display">Assign or Rotate Employee Shift</h3>
                <button type="button" onclick="document.getElementById('assignShiftModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer">&times;</button>
            </div>
            <p class="text-xs text-slate-500 mb-6">Assign an employee to a new Day or Night shift. Shift rotation history will automatically record the transition.</p>

            <form action="{{ route('admin.shifts.assign') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Select Employee *</label>
                    <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A] focus:bg-white">
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}">
                                {{ $e->full_name }} ({{ $e->employee_id }} - Current: {{ $e->shift->name ?? 'None' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Select New Target Shift *</label>
                    <select name="shift_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A] focus:bg-white">
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}">
                                {{ $s->type === 'night' ? '🌙 Night Shift' : '🌞 Day Shift' }} - {{ $s->name }} ({{ $s->formatted_start_time }} to {{ $s->formatted_end_time }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Effective Date *</label>
                    <input type="date" name="effective_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-mono focus:outline-none focus:ring-2 focus:ring-[#E4262A] focus:bg-white">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Rotation Notes</label>
                    <textarea name="notes" rows="2" placeholder="e.g. Scheduled quarterly shift rotation to night NOC" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#E4262A] focus:bg-white"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('assignShiftModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 cursor-pointer transition-colors">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#E4262A] hover:bg-[#C91F23] text-white rounded-xl text-xs font-bold shadow-md shadow-red-500/20 cursor-pointer transition-all">Confirm Shift Change</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
