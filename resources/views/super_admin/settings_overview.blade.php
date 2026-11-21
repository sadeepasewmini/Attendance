<x-app-layout>
    <x-slot name="header">System Settings Overview &bull; INSCRIPT</x-slot>

<div class="space-y-6 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. HEADER -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#032E42] text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    <span>System Settings Overview &bull; Read-Only</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                    <x-icon name="lock" class="w-3 h-3 text-slate-500" />
                    <span>Configuration Guard Active</span>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-[#16232B] tracking-tight font-display">
                System Settings &amp; Configuration Overview
            </h1>
            <p class="text-xs text-[#4B5C66] mt-0.5">
                Safe read-only diagnostics for environment configuration, timekeeping parameters, and shift rule policies.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold">
            <x-icon name="shield-check" class="w-4 h-4 text-emerald-600" />
            <span>Read-Only Visibility</span>
        </div>
    </div>

    <!-- 2. ENVIRONMENT & SYSTEM DIAGNOSTICS -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 shadow-xs">
        <div class="flex items-center gap-2 mb-4 pb-3 border-b border-slate-100">
            <span class="p-1.5 rounded-lg bg-[#032E42]/10 text-[#032E42]">
                <x-icon name="server" class="w-4 h-4" />
            </span>
            <h2 class="text-sm font-black text-[#16232B]">Environment &amp; Infrastructure Parameters</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Application Name</span>
                <div class="text-xs font-black text-[#16232B] mt-1">{{ $appInfo['name'] }}</div>
            </div>

            <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Environment / Debug</span>
                <div class="text-xs font-black text-[#16232B] mt-1">
                    <span class="capitalize">{{ $appInfo['env'] }}</span> &bull; Debug: {{ $appInfo['debug'] }}
                </div>
            </div>

            <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">System Timezone</span>
                <div class="text-xs font-black text-[#16232B] mt-1">{{ $appInfo['timezone'] }}</div>
            </div>

            <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Framework / Runtime</span>
                <div class="text-xs font-black text-[#16232B] mt-1">
                    PHP {{ $appInfo['php_version'] }} &bull; Laravel v{{ $appInfo['laravel_version'] }}
                </div>
            </div>

            <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Database Connection</span>
                <div class="text-xs font-black text-[#16232B] mt-1 font-mono uppercase">{{ $appInfo['db_connection'] }}</div>
            </div>

            <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Cache Driver</span>
                <div class="text-xs font-black text-[#16232B] mt-1 font-mono uppercase">{{ $appInfo['cache_driver'] }}</div>
            </div>

            <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50 col-span-1 sm:col-span-2">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Base System URL</span>
                <div class="text-xs font-mono font-bold text-[#16232B] mt-1 truncate">{{ $appInfo['url'] }}</div>
            </div>

        </div>
    </div>

    <!-- 3. ACTIVE SHIFT RULES OVERVIEW -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 bg-[#F4F6F8]/70 border-b border-[#DDE4E9] flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="p-1 rounded bg-indigo-100 text-indigo-700">
                    <x-icon name="clock" class="w-4 h-4" />
                </span>
                <h2 class="text-xs font-black uppercase tracking-wider text-[#16232B]">Active Shift Policies &amp; Thresholds</h2>
            </div>
            <span class="text-[10px] text-slate-400 uppercase font-bold">{{ $shiftRules->count() }} active shifts</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8FAFC] border-b border-[#DDE4E9] text-[10px] font-black uppercase text-[#4B5C66] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Shift Name</th>
                        <th class="py-3 px-3">Working Hours</th>
                        <th class="py-3 px-3">Grace Period</th>
                        <th class="py-3 px-3">Half-Day Threshold</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shiftRules as $shift)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-bold text-[#16232B]">
                                {{ $shift->name }}
                            </td>
                            <td class="py-3 px-3 font-mono text-[11px] text-slate-700">
                                {{ \Carbon\Carbon::parse($shift->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($shift->end_time)->format('h:i A') }}
                            </td>
                            <td class="py-3 px-3 text-slate-600">
                                {{ $shift->grace_minutes ?? 15 }} minutes
                            </td>
                            <td class="py-3 px-3 text-slate-600">
                                {{ $shift->half_day_hours ?? 4.0 }} hours
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ ucfirst($shift->status ?? 'active') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-8 text-xs text-slate-400">
                                No active shift rules registered in the system.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. READ-ONLY GOVERNANCE NOTICE -->
    <div class="bg-[#032E42] text-white rounded-2xl p-5 shadow-xs flex items-center justify-between gap-4">
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-amber-400">Read-Only Configuration Mode</h3>
            <p class="text-xs text-[#D3E1E8]/90 mt-1 max-w-2xl">
                Changes to environment variables, shift parameters, and application configurations are restricted from this summary dashboard to prevent unintentional disruption of operational workflows.
            </p>
        </div>
        <div class="p-3 rounded-xl bg-white/10 text-white shrink-0">
            <x-icon name="shield" class="w-6 h-6 text-amber-400" />
        </div>
    </div>

</div>
</x-app-layout>
