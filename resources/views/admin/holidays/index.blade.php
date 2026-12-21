<x-app-layout>
    <x-slot name="header">Holiday Management</x-slot>

    @php
        $holidaySyncSvc = app(\App\Services\HolidaySyncService::class);
        $calendarJson = $calendarHolidays->map(function ($h) use ($holidaySyncSvc, $supportedCountries, $showRouteName) {
            $meta = $holidaySyncSvc->getHolidayMetadata($h);
            $cCode = $meta['country_code'] ?? $holidaySyncSvc->getDefaultCountry();

            return [
                'id' => $h->id,
                'title' => $h->name,
                'start' => $h->start_date?->toDateString(),
                'end' => $h->end_date ? $h->end_date->copy()->addDay()->toDateString() : $h->start_date?->toDateString(),
                'display_end' => $h->end_date?->toDateString(),
                'formatted_period' => $h->formatted_period,
                'duration' => $h->duration,
                'type' => $h->type,
                'type_label' => $h->type_label,
                'description' => $h->description,
                'status' => $h->status,
                'country_code' => $meta['country_code'],
                'country_name' => $supportedCountries[$cCode] ?? $cCode,
                'region_code' => $meta['region_code'],
                'category' => $meta['category'],
                'import_source' => $meta['import_source'],
                'import_source_label' => \App\Services\HolidaySyncService::formatSourceLabel($meta['import_source']),
                'verification_status' => $meta['verification_status'],
                'show_url' => route($showRouteName, $h),
            ];
        })->values();

        $oldFormMode = old('_holiday_form_mode');
        $oldEditId = old('_holiday_edit_id');
    @endphp

    <div class="space-y-6 w-full max-w-full overflow-hidden min-w-0"
         x-data="holidayManagerApp({
             initialEvents: @js($calendarJson),
             eventsUrl: @js($eventsRoute),
             initialYear: {{ $statsYear }},
             initialMonth: {{ \Carbon\Carbon::now()->month }},
             initialCountry: @js($selectedCountry),
             initialRegion: @js($selectedRegion ?? ''),
             countryRegions: @js($countryRegions),
             canManage: {{ $canManage ? 'true' : 'false' }},
             reopenModal: @js($errors->any() ? ($oldFormMode ?: 'create') : null),
             reopenEditId: @js($oldEditId),
         })"
         @close-holiday-modal.window="closeFormModal()">

        <!-- 1. PAGE BANNER -->
        <x-page-banner
            title="Holiday Management"
            subtitle="{{ $canManage ? 'Manage public holidays and company holiday periods across attendance and payroll schedules.' : 'View company holidays, public holiday dates, and upcoming holiday periods.' }}"
            icon="calendar-range"
            badge="Attendance &amp; Work &bull; Holiday Registry"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @if($canManage)
                        <button type="button"
                                @click="openCreateModal()"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer shrink-0">
                            <x-icon name="plus" class="w-3.5 h-3.5 text-[#C71D21] shrink-0" stroke-width="2.5" />
                            <span class="whitespace-nowrap">Add Holiday</span>
                        </button>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 text-white text-xs font-bold border border-white/25 backdrop-blur-md">
                            <x-icon name="eye" class="w-3.5 h-3.5" />
                            <span>Read-Only Calendar</span>
                        </span>
                    @endif
                </div>
            </x-slot:actions>
        </x-page-banner>

        <!-- FLASH MESSAGES & VALIDATION ERRORS -->
        @if($errors->has('holiday'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold flex items-start gap-3 shadow-xs">
                <x-icon name="shield-alert" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
                <div>
                    <p class="font-black text-sm">Action Blocked for Data Safety</p>
                    <p class="mt-0.5 font-medium">{{ $errors->first('holiday') }}</p>
                </div>
            </div>
        @endif

        <!-- 2. SUMMARY CARDS (5 CARDS) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4 w-full max-w-full">
            <!-- Card 1: Total Holidays -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-[#DDE4E9] dark:border-slate-700 shadow-xs relative overflow-hidden">
                <div class="absolute top-0 inset-x-0 h-1 bg-[#032E42]"></div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 truncate">Total Holidays</span>
                    <span class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-700 text-[#032E42] dark:text-slate-200 flex items-center justify-center shrink-0">
                        <x-icon name="calendar" class="w-4 h-4" />
                    </span>
                </div>
                <p class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tabular-nums">{{ $stats['total_holidays'] }}</p>
                <p class="text-[11px] font-semibold text-slate-500 mt-0.5">Year {{ $statsYear }}</p>
            </div>

            <!-- Card 2: Upcoming Holidays -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-[#DDE4E9] dark:border-slate-700 shadow-xs relative overflow-hidden">
                <div class="absolute top-0 inset-x-0 h-1 bg-[#C71D21]"></div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 truncate">Upcoming</span>
                    <span class="w-7 h-7 rounded-lg bg-red-50 dark:bg-red-950/50 text-[#C71D21] flex items-center justify-center shrink-0">
                        <x-icon name="calendar-clock" class="w-4 h-4" />
                    </span>
                </div>
                <p class="text-2xl sm:text-3xl font-black text-[#C71D21] tabular-nums">{{ $stats['upcoming_holidays'] }}</p>
                <p class="text-[11px] font-semibold text-slate-500 mt-0.5">Active upcoming</p>
            </div>

            <!-- Card 3: Public Holidays (Blue) -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-blue-200/80 dark:border-blue-800/60 shadow-xs relative overflow-hidden">
                <div class="absolute top-0 inset-x-0 h-1 bg-blue-600"></div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-blue-800 dark:text-blue-300 truncate">Public Holidays</span>
                    <span class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-blue-600 flex items-center justify-center shrink-0">
                        <x-icon name="landmark" class="w-4 h-4" />
                    </span>
                </div>
                <p class="text-2xl sm:text-3xl font-black text-blue-700 dark:text-blue-400 tabular-nums">{{ $stats['public_holidays'] }}</p>
                <p class="text-[11px] font-semibold text-blue-600/80 dark:text-blue-300/80 mt-0.5">Active in {{ $statsYear }}</p>
            </div>

            <!-- Card 4: Company Holidays (Green) -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-emerald-200/80 dark:border-emerald-800/60 shadow-xs relative overflow-hidden">
                <div class="absolute top-0 inset-x-0 h-1 bg-emerald-600"></div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300 truncate">Company Holidays</span>
                    <span class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 flex items-center justify-center shrink-0">
                        <x-icon name="building-2" class="w-4 h-4" />
                    </span>
                </div>
                <p class="text-2xl sm:text-3xl font-black text-emerald-700 dark:text-emerald-400 tabular-nums">{{ $stats['company_holidays'] }}</p>
                <p class="text-[11px] font-semibold text-emerald-600/80 dark:text-emerald-300/80 mt-0.5">Active in {{ $statsYear }}</p>
            </div>

            <!-- Card 5: Special Holidays (Purple) -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-purple-200/80 dark:border-purple-800/60 shadow-xs relative overflow-hidden col-span-2 sm:col-span-1">
                <div class="absolute top-0 inset-x-0 h-1 bg-purple-600"></div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-purple-800 dark:text-purple-300 truncate">Special Holidays</span>
                    <span class="w-7 h-7 rounded-lg bg-purple-50 dark:bg-purple-950/50 text-purple-600 flex items-center justify-center shrink-0">
                        <x-icon name="calendar-plus" class="w-4 h-4" />
                    </span>
                </div>
                <p class="text-2xl sm:text-3xl font-black text-purple-700 dark:text-purple-400 tabular-nums">{{ $stats['special_holidays'] }}</p>
                <p class="text-[11px] font-semibold text-purple-600/80 dark:text-purple-300/80 mt-0.5">Active in {{ $statsYear }}</p>
            </div>
        </div>

        <!-- Country & Official Calendar Sync Bar -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-[#DDE4E9] dark:border-slate-700 shadow-xs p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5">
                    <label for="calCountrySelect" class="text-xs font-bold text-slate-600 dark:text-slate-300">Country:</label>
                    <select id="calCountrySelect" x-model="calCountry" @change="calRegion = ''; fetchMonthEvents()" class="text-xs font-bold rounded-xl border border-[#DDE4E9] dark:border-slate-700 bg-[#F4F6F8] dark:bg-slate-900 px-3 py-1.5 text-slate-800 dark:text-slate-100">
                        @foreach($supportedCountries as $code => $label)
                            <option value="{{ $code }}">{{ $label }} ({{ $code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-1.5" x-show="(countryRegions[calCountry] || null) !== null" x-cloak>
                    <label for="calRegionSelect" class="text-xs font-bold text-slate-600 dark:text-slate-300">State/Region:</label>
                    <select id="calRegionSelect" x-model="calRegion" @change="fetchMonthEvents()" class="text-xs font-bold rounded-xl border border-[#DDE4E9] dark:border-slate-700 bg-[#F4F6F8] dark:bg-slate-900 px-3 py-1.5 text-slate-800 dark:text-slate-100">
                        <option value="">All National / Regions</option>
                        <template x-for="[rCode, rName] in Object.entries(countryRegions[calCountry] || {})" :key="rCode">
                            <option :value="rCode" x-text="rName + ' (' + rCode + ')'"></option>
                        </template>
                    </select>
                </div>

                <div class="flex items-center gap-1.5">
                    <label for="calCategorySelect" class="text-xs font-bold text-slate-600 dark:text-slate-300">Category:</label>
                    <select id="calCategorySelect" x-model="calCategory" @change="fetchMonthEvents()" class="text-xs font-bold rounded-xl border border-[#DDE4E9] dark:border-slate-700 bg-[#F4F6F8] dark:bg-slate-900 px-3 py-1.5 text-slate-800 dark:text-slate-100">
                        <option value="">All Categories</option>
                        <option value="public">Public Holiday</option>
                        <option value="company">Company Holiday</option>
                        <option value="special">Special Holiday</option>
                        <option value="bank">Bank Holiday</option>
                    </select>
                </div>

                @if($lastSyncLog)
                    <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                        Source: <strong class="text-slate-800 dark:text-slate-200">{{ \App\Services\HolidaySyncService::formatSourceLabel($lastSyncLog['source'] ?? 'sl_moha_official') }}</strong>
                        @if(!empty($lastSyncLog['synced_at']))
                            &middot; Synced {{ \Carbon\Carbon::parse($lastSyncLog['synced_at'])->format('d M Y H:i') }}
                        @endif
                    </span>
                @endif
            </div>

            @if($canManage)
                <form method="POST" action="{{ route('admin.holidays.sync') }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="hidden" name="country" :value="calCountry">
                    <input type="hidden" name="year" :value="calYear">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#C71D21] hover:bg-[#9F1619] text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                        <x-icon name="refresh-cw" class="w-3.5 h-3.5" />
                        <span x-text="'Sync ' + calCountry + ' ' + calYear + ' Holidays'"></span>
                    </button>
                </form>
            @endif
        </div>

        <div x-show="syncError" x-cloak class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-700 text-rose-800 dark:text-rose-200 text-xs font-semibold flex items-center justify-between gap-2">
            <span x-text="syncError"></span>
            <button type="button" @click="syncError = ''" class="text-xs font-bold underline cursor-pointer">Dismiss</button>
        </div>

        <!-- 3. INTERACTIVE CALENDAR + SELECTED DATE INSPECTOR & UPCOMING HOLIDAYS -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

            <!-- Left 8 cols: Interactive Monthly Calendar -->
            <div class="xl:col-span-8 bg-white dark:bg-slate-800 rounded-2xl border border-[#DDE4E9] dark:border-slate-700 shadow-xs p-4 sm:p-6 min-w-0">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-[#DDE4E9] dark:border-slate-700">
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white flex items-center gap-2">
                            <x-icon name="calendar-days" class="w-5 h-5 text-[#C71D21]" />
                            <span x-text="monthTitle"></span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Click any highlighted date to inspect holiday details and schedules.</p>
                    </div>

                    <!-- Month & Year Navigation Controls -->
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl p-1 gap-1">
                            <button type="button" @click="prevMonth()" class="p-1.5 rounded-lg hover:bg-white dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer" title="Previous Month" aria-label="Previous Month">
                                <x-icon name="chevron-left" class="w-4 h-4" />
                            </button>
                            <select x-model.number="calMonth" @change="fetchMonthEvents()" aria-label="Select Month" class="bg-transparent text-xs font-black text-slate-800 dark:text-slate-100 px-1.5 py-1 focus:outline-none cursor-pointer">
                                @foreach(range(1, 12) as $mNum)
                                    <option value="{{ $mNum }}">{{ \Carbon\Carbon::create(null, $mNum, 1)->format('F') }}</option>
                                @endforeach
                            </select>
                            <select x-model.number="calYear" @change="fetchMonthEvents()" class="bg-transparent text-xs font-black font-mono text-slate-800 dark:text-slate-100 px-1.5 py-1 focus:outline-none cursor-pointer">
                                @foreach(range(\Carbon\Carbon::now()->year - 2, \Carbon\Carbon::now()->year + 4) as $yr)
                                    <option value="{{ $yr }}">{{ $yr }}</option>
                                @endforeach
                            </select>
                            <button type="button" @click="nextMonth()" class="p-1.5 rounded-lg hover:bg-white dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer" title="Next Month" aria-label="Next Month">
                                <x-icon name="chevron-right" class="w-4 h-4" />
                            </button>
                        </div>

                        <button type="button" @click="goToday()" class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold border border-[#DDE4E9] dark:border-slate-600 transition-colors cursor-pointer">
                            Today
                        </button>
                    </div>
                </div>

                <!-- Calendar Color Legend -->
                <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-3">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> Public Holiday
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Company Holiday
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-purple-600"></span> Special Holiday
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-600"></span> Weekend (Sat/Sun)
                    </span>
                </div>

                <!-- Monthly Calendar Grid (Scrollable gently only if <360px, fits mobile/tablet/desktop) -->
                <div class="w-full overflow-x-auto">
                    <div class="min-w-[300px] p-1">
                        <!-- Weekday Headers -->
                        <div class="grid grid-cols-7 gap-1 sm:gap-1.5 mb-1.5 text-center text-[10px] sm:text-xs font-black uppercase tracking-wider text-slate-500">
                            <div class="py-1.5 rounded-lg bg-[#F4F6F8] dark:bg-slate-900">Mon</div>
                            <div class="py-1.5 rounded-lg bg-[#F4F6F8] dark:bg-slate-900">Tue</div>
                            <div class="py-1.5 rounded-lg bg-[#F4F6F8] dark:bg-slate-900">Wed</div>
                            <div class="py-1.5 rounded-lg bg-[#F4F6F8] dark:bg-slate-900">Thu</div>
                            <div class="py-1.5 rounded-lg bg-[#F4F6F8] dark:bg-slate-900">Fri</div>
                            <div class="py-1.5 rounded-lg bg-slate-200/70 dark:bg-slate-700/60">Sat</div>
                            <div class="py-1.5 rounded-lg bg-slate-200/70 dark:bg-slate-700/60">Sun</div>
                        </div>

                        <!-- Calendar Cells -->
                        <div class="grid grid-cols-7 gap-1 sm:gap-1.5">
                            <template x-for="(cell, idx) in calendarCells" :key="idx">
                                <button type="button"
                                        :disabled="!cell.inMonth"
                                        @click="cell.inMonth && selectDate(cell)"
                                        :class="cellClasses(cell)"
                                        class="min-h-[62px] sm:min-h-[82px] p-1 sm:p-2 rounded-xl border text-left flex flex-col justify-between transition-all relative focus:outline-none cursor-pointer disabled:cursor-default">
                                    <div class="flex items-center justify-between gap-1 w-full">
                                        <span class="text-[11px] sm:text-xs font-black font-mono tabular-nums"
                                              :class="cell.isToday ? 'px-1.5 py-0.5 rounded-md bg-[#C71D21] text-white' : ''"
                                              x-text="cell.day || ''"></span>
                                        <template x-if="cell.holidays.length > 0">
                                            <span class="w-2 h-2 rounded-full shrink-0"
                                                  :class="dotClass(cell.holidays[0].type)"></span>
                                        </template>
                                    </div>

                                    <!-- Holiday Name Label(s) -->
                                    <div class="w-full space-y-0.5 mt-1 overflow-hidden">
                                        <template x-for="h in cell.holidays.slice(0, 2)" :key="h.id">
                                            <span class="block px-1 py-0.5 rounded text-[9px] sm:text-[10px] font-bold truncate leading-tight"
                                                  :class="pillClass(h.type)"
                                                  x-text="h.title"
                                                  :title="h.title + ' (' + h.formatted_period + ')'">
                                            </span>
                                        </template>
                                        <template x-if="cell.holidays.length > 2">
                                            <span class="block text-[9px] font-bold text-slate-500 pl-0.5"
                                                  x-text="'+' + (cell.holidays.length - 2) + ' more'"></span>
                                        </template>
                                        <template x-if="cell.inMonth && cell.isWeekend">
                                            <span class="inline-block px-1 py-0.2 rounded text-[8px] sm:text-[9px] font-bold bg-slate-200/80 dark:bg-slate-700/80 text-slate-600 dark:text-slate-300">Weekend</span>
                                        </template>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right 4 cols: Selected Date Inspector + Upcoming Holidays -->
            <div class="xl:col-span-4 space-y-5 min-w-0">

                <!-- Selected Date Details Box -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-[#DDE4E9] dark:border-slate-700 shadow-xs p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-[#DDE4E9] dark:border-slate-700 pb-3">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">Selected Date Inspector</span>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white mt-0.5" x-text="selectedDateFormatted"></h3>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <template x-if="selectedDateIsWeekend">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase border bg-slate-100 text-slate-600 border-slate-300">
                                    Weekend
                                </span>
                            </template>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase border"
                                  :class="selectedHolidays.length > 0 ? 'bg-blue-50 text-blue-700 border-blue-200' : (selectedDateIsWeekend ? 'hidden' : 'bg-emerald-50 text-emerald-700 border-emerald-200')"
                                  x-text="selectedHolidays.length > 0 ? 'Public / Holiday' : 'Working Day'">
                            </span>
                        </div>
                    </div>

                    <template x-if="selectedHolidays.length > 0">
                        <div class="space-y-3">
                            <template x-for="h in selectedHolidays" :key="h.id">
                                <div class="p-3.5 rounded-xl border space-y-2.5" :class="inspectorCardClass(h.type)">
                                    <div class="flex items-start justify-between gap-2">
                                        <h4 class="text-sm font-black" x-text="h.title"></h4>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black border border-current/25 shrink-0" x-text="h.type_label"></span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 text-xs">
                                        <div>
                                            <span class="text-[10px] font-bold uppercase opacity-70 block">Start Date</span>
                                            <span class="font-mono font-bold" x-text="h.start"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] font-bold uppercase opacity-70 block">End Date</span>
                                            <span class="font-mono font-bold" x-text="h.display_end || h.start"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] font-bold uppercase opacity-70 block">Country / Region</span>
                                            <span class="font-bold" x-text="(h.country_name || 'Global') + (h.region_code ? ' · ' + h.region_code : '')"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] font-bold uppercase opacity-70 block">Source / Status</span>
                                            <span class="font-bold capitalize" x-text="(h.import_source_label || h.import_source || 'Manual Entry') + ' · ' + (h.verification_status || 'verified')"></span>
                                        </div>
                                    </div>

                                    <p class="text-xs opacity-90 leading-relaxed" x-text="h.description || 'No description provided.'"></p>

                                    <div class="pt-2 border-t border-current/15 flex items-center justify-between gap-2">
                                        <a :href="h.show_url" class="text-[11px] font-black underline">View Full Details &rarr;</a>
                                        @if($canManage)
                                            <template x-if="canManage">
                                                <button type="button" @click="openEditFromCalendar(h)" class="px-2.5 py-1 rounded-lg bg-white/80 hover:bg-white text-slate-900 text-[11px] font-black shadow-2xs cursor-pointer">
                                                    Edit
                                                </button>
                                            </template>
                                        @endif
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="selectedHolidays.length === 0">
                        <div class="py-5 text-center space-y-2 bg-[#F4F6F8] dark:bg-slate-900/50 rounded-xl border border-dashed border-[#DDE4E9] dark:border-slate-700 px-4">
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-300"
                               x-text="selectedDateIsWeekend ? 'Standard Non-Working Weekend (Saturday/Sunday).' : 'Normal Standard Working Day (9:00 AM – 5:00 PM).'"></p>
                            @if($canManage)
                                <template x-if="canManage">
                                    <button type="button" @click="openCreateWithDate(selectedDateStr)" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#C71D21] text-white text-[11px] font-bold cursor-pointer hover:bg-[#9F1619] transition-colors">
                                        <x-icon name="plus" class="w-3 h-3" />
                                        <span>Add Holiday on This Date</span>
                                    </button>
                                </template>
                            @endif
                        </div>
                    </template>
                </div>

                <!-- Upcoming Holidays Section -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-[#DDE4E9] dark:border-slate-700 shadow-xs p-5 space-y-3.5">
                    <div class="flex items-center justify-between pb-2.5 border-b border-[#DDE4E9] dark:border-slate-700">
                        <h3 class="text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">
                            <x-icon name="calendar" class="w-4 h-4 text-[#C71D21]" />
                            <span>Upcoming Holidays</span>
                        </h3>
                        <span class="text-[11px] font-bold text-slate-500">{{ $upcomingHolidays->count() }} scheduled</span>
                    </div>

                    @if($upcomingHolidays->isNotEmpty())
                        <div class="space-y-2.5">
                            @foreach($upcomingHolidays as $up)
                                <div class="p-3 rounded-xl bg-[#F4F6F8] dark:bg-slate-900/60 border border-[#DDE4E9] dark:border-slate-700 hover:border-slate-300 transition-all cursor-pointer"
                                     @click="jumpToHoliday(@js($up->start_date?->toDateString()))">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-xs font-black text-slate-900 dark:text-white truncate">{{ $up->name }}</p>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-black border shrink-0 {{ $up->type_badge_color }}">
                                            {{ ucfirst($up->type) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 mt-1.5 text-[11px] text-slate-500">
                                        <span class="font-mono font-semibold">{{ $up->formatted_period }}</span>
                                        <span class="font-bold text-slate-700 dark:text-slate-300">{{ $up->duration }} {{ Str::plural('Day', $up->duration) }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="py-6 text-center text-xs text-slate-500 bg-[#F4F6F8] dark:bg-slate-900/40 rounded-xl border border-dashed border-[#DDE4E9] dark:border-slate-700">
                            No upcoming active holidays scheduled yet.
                        </div>
                    @endif
                </div>

            </div>
        </div>

        <!-- 4. SEARCH & FILTER TOOLBAR FOR TABLE -->
        <div class="bg-white dark:bg-slate-800 p-4 sm:p-5 rounded-2xl border border-[#DDE4E9] dark:border-slate-700 shadow-xs">
            <form action="{{ $indexRoute }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Search Holiday</label>
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or description..."
                               class="w-full pl-9 pr-3 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                        <x-icon name="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Year</label>
                    <select name="year" class="w-full px-3 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-bold text-slate-900 dark:text-slate-100">
                        <option value="all" {{ request('year') === 'all' ? 'selected' : '' }}>All Years</option>
                        @foreach($availableYears as $y)
                            <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Holiday Type</label>
                    <select name="type" class="w-full px-3 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-bold text-slate-900 dark:text-slate-100">
                        <option value="">All Types</option>
                        <option value="public" {{ request('type') === 'public' ? 'selected' : '' }}>Public Holiday</option>
                        <option value="company" {{ request('type') === 'company' ? 'selected' : '' }}>Company Holiday</option>
                        <option value="special" {{ request('type') === 'special' ? 'selected' : '' }}>Special Holiday</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Status</label>
                    <select name="status" class="w-full px-3 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-bold text-slate-900 dark:text-slate-100">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                <div class="lg:col-span-1">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Sort</label>
                    <select name="sort" class="w-full px-2.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-bold text-slate-900 dark:text-slate-100">
                        <option value="asc" {{ request('sort', 'asc') === 'asc' ? 'selected' : '' }}>Oldest</option>
                        <option value="desc" {{ request('sort') === 'desc' ? 'selected' : '' }}>Newest</option>
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-4 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'year', 'type', 'status', 'date_from', 'date_to', 'sort']))
                        <a href="{{ $indexRoute }}" class="py-2.5 px-3 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold border border-[#DDE4E9] dark:border-slate-600">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 5. HOLIDAY LIST / MANAGEMENT TABLE (WITH RESPONSIVE MOBILE CARDS) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-[#DDE4E9] dark:border-slate-700 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-[#F4F6F8]/70 dark:bg-slate-900/50 border-b border-[#DDE4E9] dark:border-slate-700 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#C71D21]"></span>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200">
                        Holiday Schedule List ({{ $holidays->total() }})
                    </h3>
                </div>
            </div>

            <!-- Mobile Cards View (< 768px) -->
            <div class="md:hidden p-3.5 space-y-3">
                @forelse($holidays as $h)
                    <div class="p-4 rounded-2xl border border-[#DDE4E9] dark:border-slate-700 bg-white dark:bg-slate-800 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-black text-slate-900 dark:text-white">{{ $h->name }}</h4>
                                <p class="text-xs font-mono font-bold text-slate-500 mt-0.5">{{ $h->formatted_period }}</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border {{ $h->type_badge_color }}">
                                {{ $h->type_label }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-[#F4F6F8] dark:bg-slate-900/60 border border-[#DDE4E9] dark:border-slate-700 text-xs">
                            <div>
                                <span class="text-[9px] font-bold uppercase text-slate-400 block">Duration</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200">{{ $h->duration }} {{ Str::plural('Day', $h->duration) }}</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold uppercase text-slate-400 block">Status</span>
                                <span class="font-bold {{ $h->isActive() ? 'text-emerald-600' : 'text-slate-500' }}">{{ ucfirst($h->status) }}</span>
                            </div>
                        </div>

                        @if($h->description)
                            <p class="text-xs text-slate-600 dark:text-slate-300">{{ $h->description }}</p>
                        @endif

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#DDE4E9] dark:border-slate-700">
                            <a href="{{ route($showRouteName, $h) }}" class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold">
                                View
                            </a>
                            @if($canManage)
                                <button type="button" @click="openEditModal(@js([
                                    'id' => $h->id,
                                    'name' => $h->name,
                                    'type' => $h->type,
                                    'start_date' => $h->start_date?->toDateString(),
                                    'end_date' => $h->end_date?->toDateString(),
                                    'status' => $h->status,
                                    'description' => $h->description,
                                    'update_url' => route('admin.holidays.update', $h),
                                ]))" class="px-3 py-1.5 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 text-xs font-bold cursor-pointer">
                                    Edit
                                </button>
                                <form action="{{ route('admin.holidays.destroy', $h) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                            data-confirm-modal
                                            data-variant="danger"
                                            data-icon="trash-2"
                                            data-title="Delete {{ addslashes($h->name) }}?"
                                            data-message="Are you sure you want to delete {{ addslashes($h->name) }} ({{ $h->formatted_period }})? Existing attendance records will remain untouched."
                                            data-confirm-text="Delete Holiday"
                                            data-cancel-text="Cancel"
                                            class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold cursor-pointer">
                                        Delete
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-slate-500">
                        No holiday records match your current filters.
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table View (>= 768px) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm font-medium text-[#16232B] dark:text-slate-100">
                    <thead class="bg-[#F4F6F8]/90 dark:bg-slate-900 text-slate-600 dark:text-slate-300 font-extrabold uppercase tracking-wider border-b border-[#DDE4E9] dark:border-slate-700 text-[11px]">
                        <tr>
                            <th class="px-5 py-3.5">Holiday Name</th>
                            <th class="px-4 py-3.5">Start Date</th>
                            <th class="px-4 py-3.5">End Date</th>
                            <th class="px-4 py-3.5 text-center">Duration</th>
                            <th class="px-4 py-3.5 text-center">Holiday Type</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5">Description</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DDE4E9] dark:divide-slate-700">
                        @forelse($holidays as $h)
                            <tr class="hover:bg-[#F4F6F8]/70 dark:hover:bg-slate-700/40 transition-colors">
                                <td class="px-5 py-3.5 font-black text-slate-900 dark:text-white text-xs">
                                    {{ $h->name }}
                                </td>
                                <td class="px-4 py-3.5 font-mono text-xs text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                    {{ $h->start_date?->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3.5 font-mono text-xs text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                    {{ $h->end_date?->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold tabular-nums">
                                        {{ $h->duration }} {{ Str::plural('Day', $h->duration) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $h->type_badge_color }}">
                                        {{ $h->type_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $h->isActive() ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800' : 'bg-slate-100 text-slate-600 border-slate-300 dark:bg-slate-700 dark:text-slate-300' }}">
                                        {{ ucfirst($h->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300 max-w-xs truncate" title="{{ $h->description }}">
                                    {{ $h->description ?: '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route($showRouteName, $h) }}"
                                           class="p-2 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors"
                                           title="View Holiday Details">
                                            <x-icon name="eye" class="w-4 h-4" />
                                        </a>
                                        @if($canManage)
                                            <button type="button"
                                                    @click="openEditModal(@js([
                                                        'id' => $h->id,
                                                        'name' => $h->name,
                                                        'type' => $h->type,
                                                        'start_date' => $h->start_date?->toDateString(),
                                                        'end_date' => $h->end_date?->toDateString(),
                                                        'status' => $h->status,
                                                        'description' => $h->description,
                                                        'update_url' => route('admin.holidays.update', $h),
                                                    ]))"
                                                    class="p-2 rounded-xl text-slate-500 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 transition-colors cursor-pointer"
                                                    title="Edit Holiday">
                                                <x-icon name="pencil" class="w-4 h-4" />
                                            </button>
                                            <form action="{{ route('admin.holidays.destroy', $h) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                        data-confirm-modal
                                                        data-variant="danger"
                                                        data-icon="trash-2"
                                                        data-title="Delete {{ addslashes($h->name) }}?"
                                                        data-message="Are you sure you want to delete {{ addslashes($h->name) }} ({{ $h->formatted_period }})? Existing genuine attendance records are not affected."
                                                        data-confirm-text="Delete Holiday"
                                                        data-cancel-text="Cancel"
                                                        class="p-2 rounded-xl text-slate-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer"
                                                        title="Delete Holiday">
                                                    <x-icon name="trash-2" class="w-4 h-4" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-500">
                                    <div class="max-w-sm mx-auto space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-[#F4F6F8] dark:bg-slate-700 border border-[#DDE4E9] dark:border-slate-600 flex items-center justify-center mx-auto text-slate-400">
                                            <x-icon name="calendar-off" class="w-6 h-6" />
                                        </div>
                                        <p class="font-bold text-slate-700 dark:text-slate-200">No holidays found</p>
                                        <p class="text-xs text-slate-500">Adjust your filters or add a public/company holiday period above.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($holidays->hasPages())
                <div class="px-5 py-3.5 border-t border-[#DDE4E9] dark:border-slate-700 bg-[#F4F6F8] dark:bg-slate-900">
                    {{ $holidays->links() }}
                </div>
            @endif
        </div>

        <!-- 6. CREATE / EDIT HOLIDAY MODAL (ADMIN ONLY) -->
        @if($canManage)
            <div x-show="formModalOpen" x-cloak
                 @keydown.escape.window="closeFormModal()"
                 @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;"
                 @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; closeFormModal(); }"
                 class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
                <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 sm:p-7 max-w-xl w-full max-h-[92vh] overflow-y-auto shadow-2xl border border-[#DDE4E9] dark:border-slate-700 space-y-4 my-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-[#DDE4E9] dark:border-slate-700">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-red-50 dark:bg-red-950/50 text-[#C71D21] flex items-center justify-center">
                                <x-icon name="calendar-plus" class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-base font-black text-slate-900 dark:text-white" x-text="formMode === 'edit' ? 'Edit Holiday Period' : 'Add Holiday Period'"></h3>
                                <p class="text-xs text-slate-500">Supports both single-day and multi-day calendar spans.</p>
                            </div>
                        </div>
                        <button type="button" @click="closeFormModal()" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer">
                            <x-icon name="x" class="w-4 h-4" />
                        </button>
                    </div>

                    <form :action="formAction" method="POST" class="space-y-4">
                        @csrf
                        <template x-if="formMode === 'edit'">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <input type="hidden" name="_holiday_form_mode" :value="formMode">
                        <input type="hidden" name="_holiday_edit_id" :value="editId">

                        @if($errors->has('overlap_detected'))
                            <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-xs space-y-2">
                                <p class="font-black flex items-center gap-1.5">
                                    <x-icon name="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0" />
                                    <span>Overlapping Holiday Period Detected</span>
                                </p>
                                <p>{{ $errors->first('start_date') }}</p>
                                <label class="flex items-center gap-2 font-bold cursor-pointer">
                                    <input type="checkbox" name="confirm_overlap" value="1" class="rounded border-amber-400 text-[#C71D21] focus:ring-[#C71D21]">
                                    <span>Confirm overlap &mdash; proceed with saving</span>
                                </label>
                            </div>
                        @elseif($errors->any() && !$errors->has('holiday'))
                            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-xs font-bold">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Holiday Name <span class="text-[#C71D21]">*</span></label>
                            <input type="text" name="name" x-model="form.name" required maxlength="191" placeholder="e.g. Sinhala & Hindu New Year"
                                   class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Holiday Type <span class="text-[#C71D21]">*</span></label>
                                <select name="type" x-model="form.type" required
                                        class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-900 dark:text-slate-100">
                                    <option value="public">Public Holiday</option>
                                    <option value="company">Company Holiday</option>
                                    <option value="special">Special Holiday</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Status <span class="text-[#C71D21]">*</span></label>
                                <select name="status" x-model="form.status" required
                                        class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-900 dark:text-slate-100">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Start Date <span class="text-[#C71D21]">*</span></label>
                                <input type="date" name="start_date" x-model="form.start_date" @change="if(!form.end_date || form.end_date < form.start_date) form.end_date = form.start_date" required
                                       class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-mono font-bold text-slate-900 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">End Date <span class="text-[#C71D21]">*</span></label>
                                <input type="date" name="end_date" x-model="form.end_date" :min="form.start_date" required
                                       class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-mono font-bold text-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <!-- Live Holiday-Period Preview -->
                        <div x-show="form.start_date && form.end_date && form.end_date >= form.start_date" x-cloak
                             class="p-3.5 rounded-xl border transition-all"
                             :class="inspectorCardClass(form.type)">
                            <span class="text-[10px] font-black uppercase tracking-wider opacity-75 block">Live Holiday-Period Preview</span>
                            <p class="text-xs sm:text-sm font-black mt-0.5" x-text="'Holiday Period: ' + modalPeriodText"></p>
                            <p class="text-xs font-bold mt-0.5" x-text="'Total Duration: ' + modalDaysCount + (modalDaysCount === 1 ? ' Calendar Day' : ' Calendar Days')"></p>
                        </div>

                        <div x-show="form.start_date && form.end_date && form.end_date < form.start_date" x-cloak
                             class="p-3 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold">
                            End Date cannot be earlier than Start Date.
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Description <span class="text-slate-400 font-normal">(Optional)</span></label>
                            <textarea name="description" x-model="form.description" rows="3" maxlength="1000" placeholder="Optional holiday details..."
                                      class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-slate-100"></textarea>
                        </div>

                        <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-[#DDE4E9] dark:border-slate-700">
                            <button type="button" @click="closeFormModal()" class="px-4 py-2 bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" :disabled="form.start_date && form.end_date && form.end_date < form.start_date"
                                    class="px-5 py-2 bg-[#C71D21] hover:bg-[#9F1619] disabled:opacity-50 text-white rounded-xl text-xs font-black cursor-pointer">
                                <span x-text="formMode === 'edit' ? 'Save Changes' : 'Create Holiday'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    </div>

    <script>
        function holidayManagerApp(config) {
            return {
                events: config.initialEvents || [],
                eventsUrl: config.eventsUrl,
                canManage: !!config.canManage,
                calYear: config.initialYear || {{ \Carbon\Carbon::today()->year }},
                calMonth: config.initialMonth || {{ \Carbon\Carbon::today()->month }},
                calCountry: config.initialCountry || 'LK',
                calRegion: config.initialRegion || '',
                calCategory: '',
                countryRegions: config.countryRegions || {},
                syncError: '',
                selectedDateStr: '{{ \Carbon\Carbon::today()->toDateString() }}',
                appTodayStr: '{{ \Carbon\Carbon::today()->toDateString() }}',
                monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],

                // Modal state
                formModalOpen: false,
                formMode: 'create',
                editId: null,
                formAction: '{{ route("admin.holidays.store") }}',
                form: {
                    name: @js(old('name', '')),
                    type: @js(old('type', 'public')),
                    start_date: @js(old('start_date', '')),
                    end_date: @js(old('end_date', '')),
                    status: @js(old('status', 'active')),
                    description: @js(old('description', '')),
                },

                init() {
                    this.fetchMonthEvents();
                    if (config.reopenModal) {
                        this.formMode = config.reopenModal;
                        this.editId = config.reopenEditId;
                        if (this.formMode === 'edit' && this.editId) {
                            this.formAction = '{{ url("/admin/holidays") }}/' + this.editId;
                        }
                        this.formModalOpen = true;
                    }
                },

                get monthTitle() {
                    return `${this.monthNames[this.calMonth - 1]} ${this.calYear}`;
                },

                get calendarCells() {
                    const firstDay = new Date(this.calYear, this.calMonth - 1, 1);
                    const daysInMonth = new Date(this.calYear, this.calMonth, 0).getDate();
                    const jsDow = firstDay.getDay(); // 0=Sun..6=Sat
                    const leadingBlanks = (jsDow === 0) ? 6 : (jsDow - 1); // Mon=0..Sun=6
                    const todayStr = this.appTodayStr;

                    const cells = [];
                    for (let i = 0; i < leadingBlanks; i++) {
                        cells.push({ inMonth: false, day: null, dateStr: null, isWeekend: false, isToday: false, holidays: [] });
                    }

                    for (let d = 1; d <= daysInMonth; d++) {
                        const dateObj = new Date(this.calYear, this.calMonth - 1, d);
                        const dow = dateObj.getDay();
                        const isWeekend = (dow === 0 || dow === 6);
                        const mStr = String(this.calMonth).padStart(2, '0');
                        const dStr = String(d).padStart(2, '0');
                        const dateStr = `${this.calYear}-${mStr}-${dStr}`;

                        const dayHolidays = this.events.filter(ev => {
                            const start = ev.start;
                            const endInc = ev.display_end || ev.start;
                            return start && dateStr >= start && dateStr <= endInc;
                        });

                        cells.push({
                            inMonth: true,
                            day: d,
                            dateStr,
                            isWeekend,
                            isToday: dateStr === todayStr,
                            holidays: dayHolidays,
                        });
                    }
                    return cells;
                },

                get selectedDateFormatted() {
                    if (!this.selectedDateStr) return '';
                    const dt = new Date(this.selectedDateStr + 'T00:00:00');
                    return dt.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                },

                get selectedDateIsWeekend() {
                    if (!this.selectedDateStr) return false;
                    const dt = new Date(this.selectedDateStr + 'T00:00:00');
                    return dt.getDay() === 0 || dt.getDay() === 6;
                },

                get selectedHolidays() {
                    if (!this.selectedDateStr) return [];
                    return this.events.filter(ev => {
                        const start = ev.start;
                        const endInc = ev.display_end || ev.start;
                        return start && this.selectedDateStr >= start && this.selectedDateStr <= endInc;
                    });
                },

                get modalDaysCount() {
                    if (!this.form.start_date || !this.form.end_date || this.form.end_date < this.form.start_date) return 0;
                    const s = new Date(this.form.start_date + 'T00:00:00');
                    const e = new Date(this.form.end_date + 'T00:00:00');
                    return Math.floor((e - s) / 86400000) + 1;
                },

                get modalPeriodText() {
                    if (!this.form.start_date || !this.form.end_date || this.form.end_date < this.form.start_date) return '';
                    const s = new Date(this.form.start_date + 'T00:00:00');
                    const e = new Date(this.form.end_date + 'T00:00:00');
                    const opts = { day: 'numeric', month: 'long', year: 'numeric' };
                    if (this.form.start_date === this.form.end_date) return s.toLocaleDateString('en-GB', opts);
                    if (s.getFullYear() === e.getFullYear() && s.getMonth() === e.getMonth()) {
                        return `${s.getDate()} – ${e.toLocaleDateString('en-GB', opts)}`;
                    }
                    return `${s.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })} – ${e.toLocaleDateString('en-GB', opts)}`;
                },

                async fetchMonthEvents() {
                    this.syncError = '';
                    try {
                        const params = new URLSearchParams({
                            year: String(this.calYear),
                            month: String(this.calMonth),
                            country: this.calCountry || 'LK'
                        });
                        if (this.calRegion) params.set('region', this.calRegion);
                        if (this.calCategory) params.set('category', this.calCategory);

                        const res = await fetch(`${this.eventsUrl}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (res.ok) {
                            this.events = await res.json();
                        } else {
                            this.syncError = `Unable to load holidays for ${this.calCountry} (${this.calYear}-${String(this.calMonth).padStart(2, '0')}) — HTTP ${res.status}.`;
                        }
                    } catch (e) {
                        this.syncError = 'Network error while loading calendar holidays. Previously saved records remain preserved.';
                    }
                },

                prevMonth() {
                    if (this.calMonth === 1) {
                        this.calMonth = 12;
                        this.calYear--;
                    } else {
                        this.calMonth--;
                    }
                    this.fetchMonthEvents();
                },

                nextMonth() {
                    if (this.calMonth === 12) {
                        this.calMonth = 1;
                        this.calYear++;
                    } else {
                        this.calMonth++;
                    }
                    this.fetchMonthEvents();
                },

                goToday() {
                    const parts = this.appTodayStr.split('-');
                    this.calYear = parseInt(parts[0], 10);
                    this.calMonth = parseInt(parts[1], 10);
                    this.selectedDateStr = this.appTodayStr;
                    this.fetchMonthEvents();
                },

                jumpToHoliday(dateStr) {
                    if (!dateStr) return;
                    const parts = dateStr.split('-');
                    this.calYear = parseInt(parts[0], 10);
                    this.calMonth = parseInt(parts[1], 10);
                    this.selectedDateStr = dateStr;
                    this.fetchMonthEvents();
                },

                selectDate(cell) {
                    this.selectedDateStr = cell.dateStr;
                },

                cellClasses(cell) {
                    if (!cell.inMonth) return 'border-transparent bg-transparent opacity-0 pointer-events-none';
                    const isSelected = cell.dateStr === this.selectedDateStr;
                    const ring = isSelected ? 'ring-2 ring-[#C71D21] shadow-sm ' : '';

                    if (cell.holidays.length > 0) {
                        const t = cell.holidays[0].type;
                        if (t === 'company') return ring + 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-300 dark:border-emerald-700 text-emerald-950 dark:text-emerald-100';
                        if (t === 'special') return ring + 'bg-purple-50 dark:bg-purple-950/50 border-purple-300 dark:border-purple-700 text-purple-950 dark:text-purple-100';
                        return ring + 'bg-blue-50 dark:bg-blue-950/50 border-blue-300 dark:border-blue-700 text-blue-950 dark:text-blue-100';
                    }

                    if (cell.isWeekend) {
                        return ring + 'bg-slate-100/80 dark:bg-slate-900/60 border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400';
                    }

                    return ring + 'bg-white dark:bg-slate-800 border-[#DDE4E9] dark:border-slate-700 hover:border-slate-400 text-slate-800 dark:text-slate-100';
                },

                dotClass(type) {
                    if (type === 'company') return 'bg-emerald-600';
                    if (type === 'special') return 'bg-purple-600';
                    return 'bg-blue-600';
                },

                pillClass(type) {
                    if (type === 'company') return 'bg-emerald-100 dark:bg-emerald-900/80 text-emerald-900 dark:text-emerald-100';
                    if (type === 'special') return 'bg-purple-100 dark:bg-purple-900/80 text-purple-900 dark:text-purple-100';
                    return 'bg-blue-100 dark:bg-blue-900/80 text-blue-900 dark:text-blue-100';
                },

                inspectorCardClass(type) {
                    if (type === 'company') return 'bg-emerald-50/70 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800 text-emerald-950 dark:text-emerald-100';
                    if (type === 'special') return 'bg-purple-50/70 dark:bg-purple-950/50 border-purple-200 dark:border-purple-800 text-purple-950 dark:text-purple-100';
                    return 'bg-blue-50/70 dark:bg-blue-950/50 border-blue-200 dark:border-blue-800 text-blue-950 dark:text-blue-100';
                },

                openCreateModal() {
                    this.formMode = 'create';
                    this.editId = null;
                    this.formAction = '{{ route("admin.holidays.store") }}';
                    this.form = { name: '', type: 'public', start_date: '', end_date: '', status: 'active', description: '' };
                    this.formModalOpen = true;
                },

                openCreateWithDate(dateStr) {
                    this.openCreateModal();
                    this.form.start_date = dateStr;
                    this.form.end_date = dateStr;
                },

                openEditModal(data) {
                    this.formMode = 'edit';
                    this.editId = data.id;
                    this.formAction = data.update_url;
                    this.form = {
                        name: data.name || '',
                        type: data.type || 'public',
                        start_date: data.start_date || '',
                        end_date: data.end_date || data.start_date || '',
                        status: data.status || 'active',
                        description: data.description || '',
                    };
                    this.formModalOpen = true;
                },

                openEditFromCalendar(ev) {
                    this.openEditModal({
                        id: ev.id,
                        name: ev.title,
                        type: ev.type,
                        start_date: ev.start,
                        end_date: ev.display_end || ev.start,
                        status: ev.status,
                        description: ev.description,
                        update_url: '{{ url("/admin/holidays") }}/' + ev.id,
                    });
                },

                closeFormModal() {
                    this.formModalOpen = false;
                }
            };
        }
    </script>
</x-app-layout>
