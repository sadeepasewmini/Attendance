<x-app-layout>
    <x-slot name="header">Day & Night Working Shifts</x-slot>

    <!-- Top Action Header -->
    <x-page-banner
        title="Shift Schedules & Midnight Crossing Rules"
        subtitle="Day Shifts (e.g. 08:00 AM - 05:00 PM) & Night Shifts (e.g. 08:00 PM - 05:00 AM crossing midnight)"
        icon="clock"
        badge="Shift Scheduling"
    >
        <x-slot:actions>
            <div class="flex flex-col xs:flex-row items-stretch xs:items-center gap-2 w-full sm:w-auto">
                <button onclick="document.getElementById('assignShiftModal').classList.remove('hidden')" type="button" class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer shadow-xs active:scale-95 text-center shrink-0">
                    <x-icon name="repeat" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">Assign / Rotate Shift</span>
                </button>
                <a href="{{ route('admin.shifts.create') }}" class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer text-center shrink-0">
                    <x-icon name="plus" class="w-3.5 h-3.5 text-[#C71D21] shrink-0" stroke-width="2.5" />
                    <span class="whitespace-nowrap">Create New Shift</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- Night Shift Logic Callout Banner -->
    <div class="mb-5 sm:mb-6 p-3.5 sm:p-5 rounded-2xl sm:rounded-2xl bg-red-50/80 border border-red-100 text-slate-800 text-xs flex items-start gap-3 shadow-2xs">
        <span class="text-2xl flex-shrink-0 select-none">🌙</span>
        <div class="min-w-0">
            <strong class="font-black text-[#C71D21] block sm:inline">Overnight Night-Shift Rule Activated:</strong>
            <p class="mt-0.5 sm:mt-1 text-slate-600 leading-relaxed text-[11px] sm:text-xs">
                When an employee starts a night shift (e.g. 08:00 PM) and finishes the next morning (05:00 AM), the checkout automatically attaches to the originating night shift record. A separate attendance record is never incorrectly spawned.
            </p>
        </div>
    </div>

    <!-- Shifts Dashboard with Interactive Search, Filter & Dual View Modes -->
    <div x-data="{ 
            viewMode: (window.innerWidth < 1024 ? 'cards' : 'table'), 
            searchQuery: '',
            filterType: 'all'
         }"
         @resize.window="if(window.innerWidth >= 1024 && viewMode === 'cards') { viewMode = 'table'; }"
         class="space-y-5 sm:space-y-6">

        <!-- Controls Toolbar (Search, Filter Tabs & View Switcher) -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
            
            <!-- Left: Search & Filter Tabs -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 flex-1 min-w-0">
                <!-- Search Filter Input -->
                <div class="relative w-full sm:w-64">
                    <input type="text" 
                           x-model="searchQuery" 
                           placeholder="Search shifts by name..." 
                           class="w-full pl-8 pr-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 placeholder-slate-400 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all">
                    <x-icon name="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                </div>

                <!-- Shift Type Filter Tabs -->
                <div class="flex items-center gap-1 p-0.5 bg-slate-100 rounded-xl text-xs font-bold overflow-x-auto overscroll-x-contain w-full sm:w-auto">
                    <button type="button" 
                            @click="filterType = 'all'" 
                            :class="filterType === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-900'"
                            class="flex-1 sm:flex-initial text-center px-2.5 py-1.5 rounded-lg transition-all cursor-pointer whitespace-nowrap">
                        All Shifts ({{ $shifts->count() }})
                    </button>
                    <button type="button" 
                            @click="filterType = 'day'" 
                            :class="filterType === 'day' ? 'bg-white text-amber-700 shadow-2xs' : 'text-slate-500 hover:text-amber-700'"
                            class="flex-1 sm:flex-initial text-center px-2.5 py-1.5 rounded-lg transition-all cursor-pointer whitespace-nowrap">
                        🌞 Day
                    </button>
                    <button type="button" 
                            @click="filterType = 'night'" 
                            :class="filterType === 'night' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500 hover:text-indigo-700'"
                            class="flex-1 sm:flex-initial text-center px-2.5 py-1.5 rounded-lg transition-all cursor-pointer whitespace-nowrap">
                        🌙 Night
                    </button>
                </div>
            </div>

            <!-- Right: View Mode Toggle -->
            <div class="inline-flex items-center self-end md:self-auto p-0.5 bg-slate-200/70 rounded-xl text-xs font-bold shrink-0">
                <button type="button" 
                        @click="viewMode = 'cards'" 
                        :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                        class="px-2.5 py-1.5 rounded-lg transition-all inline-flex items-center gap-1.5 cursor-pointer">
                    <x-icon name="layout-grid" class="w-3.5 h-3.5" />
                    <span>Cards</span>
                </button>
                <button type="button" 
                        @click="viewMode = 'table'" 
                        :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                        class="px-2.5 py-1.5 rounded-lg transition-all inline-flex items-center gap-1.5 cursor-pointer">
                    <x-icon name="table" class="w-3.5 h-3.5" />
                    <span>Table</span>
                </button>
            </div>

        </div>

        <!-- 1. SHIFTS CARDS GRID VIEW -->
        <div x-show="viewMode === 'cards'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 mb-8">
            @forelse($shifts as $shift)
                @php $isNight = $shift->crossesMidnight(); @endphp
                <div x-show="(filterType === 'all' || (filterType === 'night' && {{ $isNight ? 'true' : 'false' }}) || (filterType === 'day' && !{{ $isNight ? 'true' : 'false' }})) && ('{{ strtolower(addslashes($shift->name)) }}'.includes(searchQuery.toLowerCase()))"
                     class="bg-white rounded-2xl sm:rounded-2xl border border-[#DDE4E9] p-4 sm:p-6 shadow-xs hover:shadow-md hover:border-red-200 flex flex-col justify-between transition-all group space-y-4">
                    <div>
                        <!-- Shift Type & Status Badges -->
                        <div class="flex items-center justify-between gap-2 mb-2.5">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black {{ $isNight ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                <span>{{ $isNight ? '🌙 Night Shift' : '🌞 Day Shift' }}</span>
                            </span>
                            <span class="text-xs font-black px-2.5 py-0.5 rounded-full {{ $shift->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-[#DDE4E9]' }}">
                                {{ ucfirst($shift->status) }}
                            </span>
                        </div>

                        <!-- Shift Name & Description -->
                        <h3 class="text-sm sm:text-base font-black text-slate-900 group-hover:text-[#C71D21] transition-colors leading-snug">{{ $shift->name }}</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ $shift->description ?? 'Standard office shift schedule' }}</p>

                        <!-- Timings Block -->
                        <div class="mt-4 p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-[#F4F6F8]/90 border border-[#DDE4E9]/80 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-500 font-semibold">Shift Timing:</span>
                                <div class="flex items-center gap-1 font-mono font-bold text-slate-900">
                                    <span>{{ $shift->formatted_start_time }}</span>
                                    <span class="text-slate-400">&rarr;</span>
                                    <span>{{ $shift->formatted_end_time }}</span>
                                    @if($isNight)
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-md bg-indigo-100 text-indigo-700 ml-1">+1d</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-500 font-semibold">Grace Period:</span>
                                <span class="font-mono font-semibold text-slate-700">{{ $shift->grace_period }} minutes</span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-500 font-semibold">Break Duration:</span>
                                <span class="font-mono font-semibold text-slate-700">{{ $shift->break_duration }} minutes</span>
                            </div>
                            <div class="flex items-center justify-between text-xs pt-2 border-t border-[#DDE4E9]">
                                <span class="text-slate-500 font-bold">Expected Work:</span>
                                <span class="font-mono font-black text-emerald-700">{{ $shift->expected_work_hours }} hrs/day</span>
                            </div>
                        </div>
                    </div>

                    <!-- Card Action Footer -->
                    <div class="pt-3 border-t border-[#DDE4E9] flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-500">
                            <strong class="text-slate-900 font-bold">{{ $shift->employees_count }}</strong> Assigned
                        </span>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.shifts.edit', $shift) }}" class="p-2 text-slate-400 hover:text-[#C71D21] hover:bg-red-50 rounded-xl transition-colors" title="Edit Shift">
                                <x-icon name="pencil" class="w-4 h-4" />
                            </a>
                            <form action="{{ route('admin.shifts.destroy', $shift) }}" method="POST" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="button" 
                                        data-confirm-modal
                                        data-variant="danger"
                                        data-icon="trash-2"
                                        data-title="Delete shift schedule &quot;{{ addslashes($shift->name) }}&quot;?"
                                        data-message="Delete shift schedule &quot;{{ addslashes($shift->name) }}&quot;? Any employees currently assigned to this shift will need to be reassigned."
                                        data-confirm-text="Delete Shift"
                                        data-cancel-text="Cancel"
                                        class="p-2 text-[#C71D21] hover:text-[#9F1619] hover:bg-red-50 rounded-xl transition-colors cursor-pointer" 
                                        title="Delete Shift">
                                    <x-icon name="trash-2" class="w-4 h-4" />
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full p-8 sm:p-12 text-center text-slate-500 bg-white rounded-2xl sm:rounded-2xl border border-[#DDE4E9]">
                    <div class="w-12 h-12 rounded-2xl bg-[#F4F6F8] text-slate-400 flex items-center justify-center mx-auto text-xl mb-2">
                        ⏰
                    </div>
                    <p class="font-bold text-slate-800">No shifts yet</p>
                    <p class="text-xs text-slate-500 mt-1">Create your first working shift schedule above to configure work hours and grace periods.</p>
                </div>
            @endforelse
        </div>

        <!-- 2. SHIFTS COMPARISON TABLE VIEW (Horizontally Scrollable Container) -->
        <div x-show="viewMode === 'table'" class="bg-white rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-sm overflow-hidden mb-8">
            <!-- Table Horizontal Scroll Hint on Mobile / Tablet -->
            <div class="lg:hidden px-4 py-2 bg-[#F4F6F8] border-b border-[#DDE4E9]/80 flex items-center justify-between text-[11px] text-slate-500">
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <x-icon name="arrow-left-right" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                    <span>Swipe table horizontally to view full shift details</span>
                </span>
                <span class="font-mono text-[10px] text-slate-400 uppercase tracking-wider font-bold">10 Columns</span>
            </div>
            <div class="overflow-x-auto w-full overscroll-x-contain">
                <table class="w-full text-left text-sm font-medium text-[#16232B] min-w-[840px]">
                    <thead class="bg-[#F4F6F8] text-slate-600 font-extrabold uppercase tracking-wider border-b border-[#DDE4E9] select-none">
                        <tr>
                            <th class="px-5 py-3.5 text-left align-middle whitespace-nowrap">Shift Name</th>
                            <th class="px-5 py-3.5 text-left align-middle whitespace-nowrap">Type</th>
                            <th class="px-5 py-3.5 text-left align-middle whitespace-nowrap">Timings</th>
                            <th class="px-4 py-3.5 text-center align-middle whitespace-nowrap">Overnight</th>
                            <th class="px-4 py-3.5 text-center align-middle whitespace-nowrap">Grace</th>
                            <th class="px-4 py-3.5 text-center align-middle whitespace-nowrap">Break</th>
                            <th class="px-5 py-3.5 text-center align-middle whitespace-nowrap">Expected Work</th>
                            <th class="px-4 py-3.5 text-center align-middle whitespace-nowrap">Assigned</th>
                            <th class="px-4 py-3.5 text-center align-middle whitespace-nowrap">Status</th>
                            <th class="px-5 py-3.5 text-right align-middle whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DDE4E9]">
                        @forelse($shifts as $shift)
                            @php $isNight = $shift->crossesMidnight(); @endphp
                            <tr x-show="(filterType === 'all' || (filterType === 'night' && {{ $isNight ? 'true' : 'false' }}) || (filterType === 'day' && !{{ $isNight ? 'true' : 'false' }})) && ('{{ strtolower(addslashes($shift->name)) }}'.includes(searchQuery.toLowerCase()))"
                                class="hover:bg-red-50/20 transition-colors group">
                                
                                <!-- Shift Name & Description -->
                                <td class="px-5 py-3.5 align-middle">
                                    <div class="min-w-[160px]">
                                        <p class="font-black text-slate-900 group-hover:text-[#C71D21] transition-colors">{{ $shift->name }}</p>
                                        <p class="text-[11px] text-slate-500 truncate max-w-xs">{{ $shift->description ?? 'Standard office shift schedule' }}</p>
                                    </div>
                                </td>

                                <!-- Shift Type -->
                                <td class="px-5 py-3.5 align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-black {{ $isNight ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        <span>{{ $isNight ? '🌙 Night' : '🌞 Day' }}</span>
                                    </span>
                                </td>

                                <!-- Timings -->
                                <td class="px-5 py-3.5 font-mono align-middle whitespace-nowrap">
                                    <span class="font-bold text-slate-900">{{ $shift->formatted_start_time }} &rarr; {{ $shift->formatted_end_time }}</span>
                                    <span class="block text-[10px] text-slate-400 font-sans">({{ substr($shift->start_time, 0, 5) }} - {{ substr($shift->end_time, 0, 5) }})</span>
                                </td>

                                <!-- Overnight Crossing -->
                                <td class="px-4 py-3.5 text-center align-middle whitespace-nowrap">
                                    @if($isNight)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-indigo-50 text-indigo-700 border border-indigo-200" title="Crosses midnight to next morning">
                                            🌙 Yes (+1d)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-[#F4F6F8] text-slate-500 border border-[#DDE4E9]">
                                            🌞 Same Day
                                        </span>
                                    @endif
                                </td>

                                <!-- Grace Period -->
                                <td class="px-4 py-3.5 font-mono text-center align-middle whitespace-nowrap">
                                    <span class="font-bold text-slate-700">{{ $shift->grace_period }}m</span>
                                </td>

                                <!-- Break Duration -->
                                <td class="px-4 py-3.5 font-mono text-center align-middle whitespace-nowrap">
                                    <span class="font-bold text-slate-700">{{ $shift->break_duration }}m</span>
                                </td>

                                <!-- Expected Work -->
                                <td class="px-5 py-3.5 font-mono text-center align-middle whitespace-nowrap">
                                    <span class="font-black text-emerald-700">{{ $shift->expected_work_hours }} hrs</span>
                                </td>

                                <!-- Staff Assigned -->
                                <td class="px-4 py-3.5 text-center align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-800">
                                        {{ $shift->employees_count }}
                                    </span>
                                </td>

                                <!-- Status -->
                                <td class="px-4 py-3.5 text-center align-middle whitespace-nowrap">
                                    <span class="text-xs font-black px-2.5 py-0.5 rounded-full {{ $shift->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-[#DDE4E9]' }}">
                                        {{ ucfirst($shift->status) }}
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-3.5 text-right align-middle whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.shifts.edit', $shift) }}" class="p-2 text-slate-400 hover:text-[#C71D21] hover:bg-red-50 rounded-xl transition-colors" title="Edit Shift">
                                            <x-icon name="pencil" class="w-4 h-4" />
                                        </a>
                                        <form action="{{ route('admin.shifts.destroy', $shift) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="danger"
                                                    data-icon="trash-2"
                                                    data-title="Delete shift schedule &quot;{{ addslashes($shift->name) }}&quot;?"
                                                    data-message="Delete shift schedule &quot;{{ addslashes($shift->name) }}&quot;? Any employees currently assigned to this shift will need to be reassigned."
                                                    data-confirm-text="Delete Shift"
                                                    data-cancel-text="Cancel"
                                                    class="p-2 text-[#C71D21] hover:text-[#9F1619] hover:bg-red-50 rounded-xl transition-colors cursor-pointer" 
                                                    title="Delete Shift">
                                                <x-icon name="trash-2" class="w-4 h-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center text-slate-500">
                                    No shifts yet. Create your first shift schedule above to configure work hours.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @empty
            <div class="col-span-3 p-12 text-center text-slate-500 bg-white rounded-3xl border border-slate-200">
                No shifts found. Create your first shift schedule.
            </div>
        @endforelse
    </div>

    <!-- SHIFT ASSIGNMENT / ROTATION MODAL -->
    <div id="assignShiftModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3.5 sm:p-4">
        <div class="bg-white rounded-2xl sm:rounded-2xl p-4 sm:p-6 lg:p-8 max-w-lg w-full shadow-2xl border border-[#DDE4E9] text-slate-800 max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-3 sm:mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-red-50 text-[#C71D21] flex items-center justify-center">
                        <x-icon name="repeat" class="w-4 h-4 text-[#C71D21]" />
                    </div>
                    <h3 class="text-sm sm:text-base font-black text-slate-900 font-display">Assign or Rotate Employee Shift</h3>
                </div>
                <button type="button" onclick="document.getElementById('assignShiftModal').classList.add('hidden')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-[#F4F6F8] flex items-center justify-center cursor-pointer transition-colors" aria-label="Close modal">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <p class="text-xs text-slate-500 mb-6">Assign an employee to a new Day or Night shift. Shift rotation history will automatically record the transition.</p>

            <form action="{{ route('admin.shifts.assign') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Select Employee *</label>
                    <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all cursor-pointer">
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}">
                                {{ $e->full_name }} ({{ $e->employee_id }} - Current: {{ $e->shift->name ?? 'None' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Select New Target Shift *</label>
                    <select name="shift_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all cursor-pointer">
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}">
                                {{ $s->type === 'night' ? '🌙 Night Shift' : '🌞 Day Shift' }} - {{ $s->name }} ({{ $s->formatted_start_time }} to {{ $s->formatted_end_time }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Effective Date *</label>
                    <input type="date" name="effective_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 font-mono focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Rotation Notes</label>
                    <textarea name="notes" rows="2" placeholder="e.g. Scheduled quarterly shift rotation to night NOC" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all"></textarea>
                </div>

                <div class="pt-4 flex flex-col-reverse xs:flex-row items-stretch xs:items-center justify-end gap-2.5 sm:gap-3 border-t border-[#DDE4E9]">
                    <button type="button" onclick="document.getElementById('assignShiftModal').classList.add('hidden')" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-[#DDE4E9] cursor-pointer transition-colors text-center">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-[#C71D21] hover:bg-[#9F1619] active:scale-95 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer transition-all text-center">
                        Confirm Shift Change
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
