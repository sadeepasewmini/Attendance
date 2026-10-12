<x-app-layout>
    <x-slot name="header">My Remote & Extra Work</x-slot>

    <!-- Top Action Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Remote Work & Overtime Records</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-100 text-[#E4262A] border border-red-200">
                    Dual Attendance
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                Work performed outside scheduled office hours (remote work from home or overtime) is logged separately and does not automatically alter normal office attendance until approved by management.
            </p>
        </div>
        <button onclick="document.getElementById('submitExtraWorkModal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-md shadow-red-500/20 transition-all cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            + Add Extra Work
        </button>
    </div>

    <!-- MY WORK: TODAY'S COMPARISON CARD -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-7 shadow-sm mb-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A]"></span>
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 font-display">My Work &bull; Today's Dual Status</h3>
            </div>
            <span class="font-mono text-xs text-slate-400 font-semibold">{{ \Carbon\Carbon::today()->format('l, M d, Y') }}</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- Normal Office Attendance Card -->
            <div class="p-5 rounded-2xl bg-slate-50/80 border border-slate-200 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="flex items-center gap-1.5 text-xs font-black uppercase text-slate-700 tracking-wide">
                            <span class="text-base">🏢</span> Office Attendance
                        </span>
                        @if($todayAttendance)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $todayAttendance->status === 'present' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ ucfirst($todayAttendance->status) }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 text-slate-600">
                                Not Clocked In
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center my-4">
                        <div class="bg-white p-3 rounded-xl border border-slate-200/80">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Office In</p>
                            <p class="font-mono font-black text-slate-900 text-xs sm:text-sm mt-0.5">
                                {{ $todayAttendance && $todayAttendance->check_in ? \Carbon\Carbon::parse($todayAttendance->check_in)->format('h:i A') : '--:--' }}
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-xl border border-slate-200/80">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Office Out</p>
                            <p class="font-mono font-black text-slate-900 text-xs sm:text-sm mt-0.5">
                                {{ $todayAttendance && $todayAttendance->check_out ? \Carbon\Carbon::parse($todayAttendance->check_out)->format('h:i A') : '--:--' }}
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-xl border border-slate-200/80">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Office Hours</p>
                            <p class="font-mono font-black text-[#E4262A] text-xs sm:text-sm mt-0.5">
                                {{ $todayAttendance ? number_format($todayAttendance->working_hours, 1).'h' : '0.0h' }}
                            </p>
                        </div>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 italic">
                    Normal scheduled physical office presence logged via biometric / admin ledger.
                </p>
            </div>

            <!-- Remote Work / Extra Work Card -->
            <div class="p-5 rounded-2xl bg-red-50/30 border border-red-200/60 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="flex items-center gap-1.5 text-xs font-black uppercase text-slate-900 tracking-wide">
                            <span class="text-base">🏠</span> Extra / Remote Work
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            {{ $stats['pending_count'] }} Pending Review
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center my-4">
                        <div class="bg-white p-3 rounded-xl border border-red-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Remote Hours</p>
                            <p class="font-mono font-black text-sky-700 text-xs sm:text-sm mt-0.5">
                                {{ number_format($stats['approved_remote_hours'], 1) }}h
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-xl border border-red-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Overtime</p>
                            <p class="font-mono font-black text-purple-700 text-xs sm:text-sm mt-0.5">
                                {{ number_format($stats['approved_overtime_hours'], 1) }}h
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-xl border border-red-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Total Approved</p>
                            <p class="font-mono font-black text-emerald-700 text-xs sm:text-sm mt-0.5">
                                {{ number_format($stats['total_approved_hours'], 1) }}h
                            </p>
                        </div>
                    </div>
                </div>
                <p class="text-[11px] text-slate-500">
                    Separate work-from-home or night shift hours submitted for administrator verification.
                </p>
            </div>
        </div>
    </div>

    <!-- SUBMITTED EXTRA WORK TABLE -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="p-6 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">Submitted Extra Work History</h3>
                <p class="text-xs text-slate-500 mt-0.5">Track your past remote work and overtime submissions and review statuses</p>
            </div>
            <span class="text-xs font-mono font-bold text-slate-400">Showing {{ $extraWorks->total() }} entries</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Date</th>
                        <th class="px-6 py-4 text-left align-middle">Work Type</th>
                        <th class="px-6 py-4 text-left align-middle">Time Window</th>
                        <th class="px-6 py-4 text-center align-middle">Duration</th>
                        <th class="px-6 py-4 text-left align-middle">Reason / Description</th>
                        <th class="px-6 py-4 text-center align-middle">Approval Status</th>
                        <th class="px-6 py-4 text-left align-middle">Admin Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($extraWorks as $work)
                        @php
                            $typeBadge = $work->type_badge;
                            $statusBadge = $work->status_badge;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle whitespace-nowrap">
                                {{ $work->work_date->format('M d, Y') }}
                                <p class="text-[10px] text-slate-400 font-sans font-normal">{{ $work->work_date->format('l') }}</p>
                            </td>

                            <td class="px-6 py-4 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $typeBadge['bg'] }} {{ $typeBadge['text'] }} border {{ $typeBadge['border'] }}">
                                    <span>{{ $typeBadge['icon'] }}</span>
                                    <span>{{ $typeBadge['label'] }}</span>
                                </span>
                            </td>

                            <td class="px-6 py-4 align-middle whitespace-nowrap font-mono text-slate-700">
                                {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                            </td>

                            <td class="px-6 py-4 text-center align-middle whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-xl bg-slate-100 font-mono font-black text-slate-900 text-xs">
                                    {{ $work->formatted_duration }}
                                </span>
                            </td>

                            <td class="px-6 py-4 align-middle max-w-xs text-slate-700 leading-relaxed truncate" title="{{ $work->reason }}">
                                {{ $work->reason }}
                            </td>

                            <td class="px-6 py-4 text-center align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                    <span>{{ $statusBadge['icon'] }}</span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                            </td>

                            <td class="px-6 py-4 align-middle text-slate-500 italic">
                                {{ $work->admin_notes ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    </div>
                                    <p class="font-bold text-slate-700">No extra work records submitted yet</p>
                                    <p class="text-xs text-slate-400 mt-1">Click "+ Add Extra Work" above to submit remote work or overtime for review.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($extraWorks->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $extraWorks->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: SUBMIT EXTRA WORK -->
    <div id="submitExtraWorkModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-lg font-black text-slate-900 tracking-tight">Submit Extra Work</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Submit hours completed from home or outside normal shift hours</p>
                </div>
                <button type="button" onclick="document.getElementById('submitExtraWorkModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-xl hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Workflow Visualizer -->
            <div class="my-4 p-3 rounded-2xl bg-amber-50/70 border border-amber-200/80 flex items-center justify-between text-[11px] text-amber-900 font-bold">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    Pending Submission
                </span>
                <span class="text-amber-400">&rarr;</span>
                <span>Admin Review</span>
                <span class="text-amber-400">&rarr;</span>
                <span class="text-emerald-700">Approved</span>
            </div>

            <form action="{{ route('employee.extra-work.store') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Work Location -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Work Location *</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 p-3.5 rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all">
                            <input type="radio" name="work_location" value="remote" checked class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div>
                                <p class="text-xs font-bold text-slate-900">🏠 Remote / Home</p>
                                <p class="text-[10px] text-slate-400">Work performed from home</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3.5 rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all">
                            <input type="radio" name="work_location" value="office" class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div>
                                <p class="text-xs font-bold text-slate-900">🏢 Physical Office</p>
                                <p class="text-[10px] text-slate-400">Work performed at office premises</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Work Type (Radio selection) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Work Classification *</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <label class="flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all">
                            <input type="radio" name="work_type" value="remote_work" checked class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div>
                                <p class="text-xs font-bold text-slate-900">🏠 Remote Work</p>
                                <p class="text-[10px] text-slate-400">Home (after 5 PM)</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all">
                            <input type="radio" name="work_type" value="overtime" class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div>
                                <p class="text-xs font-bold text-slate-900">⚡ Overtime</p>
                                <p class="text-[10px] text-slate-400">Office (5PM - 7PM)</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all">
                            <input type="radio" name="work_type" value="night_work" class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div>
                                <p class="text-xs font-bold text-slate-900">🌙 Night Work</p>
                                <p class="text-[10px] text-slate-400">Office (7PM+)</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Work Date *</label>
                    <input type="date" name="work_date" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-red-500/20">
                </div>

                <!-- Start & End Time -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Start Time *</label>
                        <input type="time" name="start_time" value="20:00" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">End Time *</label>
                        <input type="time" name="end_time" value="22:00" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>
                </div>

                <!-- Reason -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Reason / Description of Work *</label>
                    <textarea name="reason" rows="3" required placeholder="e.g. Completed project documentation and night deployment support" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-red-500/20"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('submitExtraWorkModal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-md shadow-red-500/20 cursor-pointer">
                        Submit for Review
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
