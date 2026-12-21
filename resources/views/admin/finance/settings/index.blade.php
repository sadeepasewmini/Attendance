<x-app-layout>
    <x-slot name="header">Finance Settings</x-slot>
    <x-slot name="title">Finance & Accounting Settings</x-slot>

    @php
        $currentCurrency = old('currency', $settings['currency'] ?? finance_currency_code());
        $currentSymbol = old('currency_symbol', $settings['currency_symbol'] ?? finance_currency_symbol());
        $currentEmpEpf = (float) old('employee_epf_rate', $settings['employee_epf_rate'] ?? 8.00);
        $currentEmprEpf = (float) old('employer_epf_rate', $settings['employer_epf_rate'] ?? 12.00);
        $currentEmpEtf = (float) old('employee_etf_rate', $settings['employee_etf_rate'] ?? 0.00);
        $currentEmprEtf = (float) old('employer_etf_rate', $settings['employer_etf_rate'] ?? 3.00);
        $currentPenalty = (float) old('office_reduction_penalty_percent', $settings['office_reduction_penalty_percent'] ?? 50.00);
        $currentTaxRate = (float) old('corporate_tax_rate', $settings['corporate_tax_rate'] ?? 30.00);

        $currencyOptions = [
            ['code' => 'LKR', 'name' => 'LKR - Sri Lankan Rupee', 'symbol' => 'Rs.'],
            ['code' => 'USD', 'name' => 'USD - United States Dollar', 'symbol' => '$'],
            ['code' => 'EUR', 'name' => 'EUR - Euro', 'symbol' => '€'],
            ['code' => 'GBP', 'name' => 'GBP - British Pound', 'symbol' => '£'],
            ['code' => 'AUD', 'name' => 'AUD - Australian Dollar', 'symbol' => 'A$'],
            ['code' => 'CAD', 'name' => 'CAD - Canadian Dollar', 'symbol' => 'C$'],
            ['code' => 'SGD', 'name' => 'SGD - Singapore Dollar', 'symbol' => 'S$'],
            ['code' => 'AED', 'name' => 'AED - UAE Dirham', 'symbol' => 'AED'],
            ['code' => 'INR', 'name' => 'INR - Indian Rupee', 'symbol' => '₹'],
            ['code' => 'JPY', 'name' => 'JPY - Japanese Yen', 'symbol' => '¥'],
            ['code' => 'QAR', 'name' => 'QAR - Qatari Riyal', 'symbol' => 'QR'],
            ['code' => 'SAR', 'name' => 'SAR - Saudi Riyal', 'symbol' => 'SR'],
            ['code' => 'MYR', 'name' => 'MYR - Malaysian Ringgit', 'symbol' => 'RM'],
            ['code' => 'NZD', 'name' => 'NZD - New Zealand Dollar', 'symbol' => 'NZ$'],
            ['code' => 'CHF', 'name' => 'CHF - Swiss Franc', 'symbol' => 'CHF'],
        ];
        $isPredefinedCurrency = collect($currencyOptions)->contains('code', $currentCurrency);
    @endphp

    <div class="space-y-6 max-w-5xl mx-auto"
         x-data="{
            showConfirmModal: false,
            activeTab: 'settings',
            currCode: '{{ $currentCurrency }}',
            currSymbol: '{{ $currentSymbol }}',
            empEpf: '{{ $currentEmpEpf }}',
            emprEpf: '{{ $currentEmprEpf }}',
            empEtf: '{{ $currentEmpEtf }}',
            emprEtf: '{{ $currentEmprEtf }}',
            penalty: '{{ $currentPenalty }}',
            taxRate: '{{ $currentTaxRate }}',
            formatPct(val) {
                let n = parseFloat(val);
                if (isNaN(n)) return '0%';
                return (Number.isInteger(n) ? n : n.toFixed(2)) + '%';
            }
         }">

        <!-- Page Banner -->
        <x-page-banner 
            title="Finance & Accounting Settings" 
            subtitle="Manage global financial parameters, standard payroll rates, 50% office shortfall reduction rule, and statutory EPF &amp; ETF contribution rules."
            icon="settings"
            badge="SUPER ADMIN EXCLUSIVE"
            badgeIcon="shield-check">
            <x-slot:actions>
                <div class="inline-flex rounded-xl bg-white/15 backdrop-blur-md p-1 border border-white/25 shadow-xs" data-theme-ignore>
                    <button type="button" @click="activeTab = 'settings'"
                            data-theme-ignore
                            :class="activeTab === 'settings' ? 'bg-white dark:bg-white text-[#C71D21] shadow-sm' : 'text-white/90 hover:text-white hover:bg-white/10'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-black transition-all cursor-pointer">
                        Settings &amp; Rules
                    </button>
                    <button type="button" @click="activeTab = 'history'"
                            data-theme-ignore
                            :class="activeTab === 'history' ? 'bg-white dark:bg-white text-[#C71D21] shadow-sm' : 'text-white/90 hover:text-white hover:bg-white/10'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-black transition-all cursor-pointer flex items-center gap-1.5">
                        <span>Recalculation History</span>
                        @if(isset($recalculationHistory) && $recalculationHistory->isNotEmpty())
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        @endif
                    </button>
                </div>
            </x-slot:actions>
        </x-page-banner>

        @if(session('currency_warning'))
            <div role="alert" class="rounded-2xl border border-amber-500/40 bg-amber-950/30 p-4 text-xs text-amber-200 flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <div class="space-y-1">
                    <span class="font-bold text-amber-300 uppercase tracking-wide">Currency Label Notice</span>
                    <p class="leading-relaxed">{{ session('currency_warning') }}</p>
                </div>
            </div>
        @endif

        <!-- Recalculation Notice Banner -->
        <div class="rounded-2xl border border-teal-500/30 bg-teal-950/20 p-4 text-xs text-teal-200 flex items-start gap-3">
            <x-icon name="info" class="w-5 h-5 text-teal-400 shrink-0 mt-0.5" />
            <div class="space-y-1">
                <span class="font-bold text-white uppercase tracking-wide">Single Source of Truth Active</span>
                <p class="text-[#A9C4D5] leading-relaxed">
                    Finance Settings controls the entire Finance Portal. Saving will immediately recalculate all historical and current periods across 
                    <strong>Monthly Payroll</strong>, <strong>Profit &amp; Loss</strong>, and <strong>Corporate Tax Assessments</strong>. No old snapshot drift is retained.
                </p>
            </div>
        </div>

        <!-- TAB 1: SETTINGS FORM -->
        <div x-show="activeTab === 'settings'" class="space-y-6">
            <form id="financeSettingsForm" method="POST" action="{{ route('admin.finance.settings.update') }}" class="space-y-6" @submit.prevent="showConfirmModal = true">
                @csrf

                <!-- SECTION 1: GENERAL & FINANCIAL YEAR -->
                <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm p-6 space-y-4 text-white">
                    <h3 class="text-sm font-black text-white uppercase tracking-tight flex items-center gap-2">
                        <x-icon name="globe" class="w-4 h-4 text-teal-400" />
                        <span>General Accounting &amp; Currency</span>
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Currency Code *</label>
                            <div class="space-y-2">
                                <select id="currency_select" 
                                        onchange="handleCurrencySelection(this)"
                                        class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 font-mono focus:border-teal-400 focus:outline-hidden">
                                    @foreach($currencyOptions as $opt)
                                        <option value="{{ $opt['code'] }}" data-symbol="{{ $opt['symbol'] }}" {{ $currentCurrency === $opt['code'] ? 'selected' : '' }}>
                                            {{ $opt['name'] }} ({{ $opt['symbol'] }})
                                        </option>
                                    @endforeach
                                    <option value="__custom__" {{ ! $isPredefinedCurrency ? 'selected' : '' }}>
                                        Custom Currency Code...
                                    </option>
                                </select>
                                <input type="text" 
                                       name="currency" 
                                       id="currency_input" 
                                       x-model="currCode"
                                       required 
                                       maxlength="10" 
                                       placeholder="e.g. USD"
                                       class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 font-mono uppercase {{ $isPredefinedCurrency ? 'hidden' : '' }}">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Currency Symbol *</label>
                            <div class="space-y-2">
                                <div class="flex gap-2">
                                    <select id="currency_symbol_select" 
                                            onchange="handleSymbolSelection(this)"
                                            class="w-1/2 text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 font-mono focus:border-teal-400 focus:outline-hidden">
                                        <option value="Rs." {{ $currentSymbol === 'Rs.' ? 'selected' : '' }}>Rs. (Rupee)</option>
                                        <option value="$" {{ $currentSymbol === '$' ? 'selected' : '' }}>$ (Dollar)</option>
                                        <option value="€" {{ $currentSymbol === '€' ? 'selected' : '' }}>€ (Euro)</option>
                                        <option value="£" {{ $currentSymbol === '£' ? 'selected' : '' }}>£ (Pound)</option>
                                        <option value="A$" {{ $currentSymbol === 'A$' ? 'selected' : '' }}>A$ (AUD)</option>
                                        <option value="C$" {{ $currentSymbol === 'C$' ? 'selected' : '' }}>C$ (CAD)</option>
                                        <option value="S$" {{ $currentSymbol === 'S$' ? 'selected' : '' }}>S$ (SGD)</option>
                                        <option value="AED" {{ $currentSymbol === 'AED' ? 'selected' : '' }}>AED (Dirham)</option>
                                        <option value="₹" {{ $currentSymbol === '₹' ? 'selected' : '' }}>₹ (INR)</option>
                                        <option value="¥" {{ $currentSymbol === '¥' ? 'selected' : '' }}>¥ (Yen)</option>
                                        <option value="QR" {{ $currentSymbol === 'QR' ? 'selected' : '' }}>QR (QAR)</option>
                                        <option value="SR" {{ $currentSymbol === 'SR' ? 'selected' : '' }}>SR (SAR)</option>
                                        <option value="RM" {{ $currentSymbol === 'RM' ? 'selected' : '' }}>RM (MYR)</option>
                                        <option value="__custom__" {{ ! in_array($currentSymbol, ['Rs.', '$', '€', '£', 'A$', 'C$', 'S$', 'AED', '₹', '¥', 'QR', 'SR', 'RM'], true) ? 'selected' : '' }}>Custom Symbol...</option>
                                    </select>
                                    <input type="text" 
                                           name="currency_symbol" 
                                           id="currency_symbol_input" 
                                           x-model="currSymbol"
                                           required 
                                           maxlength="10" 
                                           placeholder="e.g. $"
                                           class="w-1/2 text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 font-mono focus:border-teal-400 focus:outline-hidden">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Financial Year Start Month *</label>
                            <select name="fy_start_month" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 focus:border-teal-400">
                                <option value="4" {{ ($settings['fy_start_month'] ?? 4) == 4 ? 'selected' : '' }}>April (Sri Lankan Financial Year)</option>
                                <option value="1" {{ ($settings['fy_start_month'] ?? 4) == 1 ? 'selected' : '' }}>January (Calendar Year)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Auto-Lock Period Window (Days after month-end) *</label>
                            <input type="number" name="auto_lock_days" value="{{ old('auto_lock_days', $settings['auto_lock_days'] ?? 10) }}" required min="1" max="90" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 focus:border-teal-400">
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: PAYROLL & 50% OFFICE REDUCTION RULE -->
                <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm p-6 space-y-4 text-white">
                    <h3 class="text-sm font-black text-white uppercase tracking-tight flex items-center gap-2">
                        <x-icon name="dollar-sign" class="w-4 h-4 text-[#E4262A]" />
                        <span>Payroll &amp; Office Shortfall Reduction Rule</span>
                    </h3>
                    <p class="text-xs text-[#9DB1BB]">
                        When actual office attendance hours are less than required office hours for the month, the specified penalty percentage is deducted from additional earnings (OT + Weekend + Remote + Night + Holiday). Basic salary is never affected.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Office Shortfall Penalty (%) *</label>
                            <div class="relative">
                                <input type="number" step="0.01" name="office_reduction_penalty_percent" x-model="penalty" required class="w-full text-xs font-black rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 pr-8 focus:border-teal-400">
                                <span class="absolute right-3 top-2.5 text-xs font-bold text-[#718794]">%</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">
                                Default Overtime Hourly Rate (<span x-text="currCode"></span>) *
                            </label>
                            <input type="number" step="0.01" name="default_ot_hourly_rate" value="{{ old('default_ot_hourly_rate', $settings['default_ot_hourly_rate'] ?? 650.00) }}" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 focus:border-teal-400">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">
                                Default Weekend Daily Rate (<span x-text="currCode"></span>) *
                            </label>
                            <input type="number" step="0.01" name="default_weekend_daily_rate" value="{{ old('default_weekend_daily_rate', $settings['default_weekend_daily_rate'] ?? 5000.00) }}" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 focus:border-teal-400">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">
                                Default Remote Work Daily Allowance (<span x-text="currCode"></span>) *
                            </label>
                            <input type="number" step="0.01" name="default_wfh_daily_allowance" value="{{ old('default_wfh_daily_allowance', $settings['default_wfh_daily_allowance'] ?? 2000.00) }}" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 focus:border-teal-400">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">
                                Default Night Work Daily Rate (<span x-text="currCode"></span>) *
                            </label>
                            <input type="number" step="0.01" name="default_overnight_hourly_rate" value="{{ old('default_overnight_hourly_rate', $settings['default_overnight_hourly_rate'] ?? 750.00) }}" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 focus:border-teal-400">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">
                                Default Holiday Work Daily Rate (<span x-text="currCode"></span>) *
                            </label>
                            <input type="number" step="0.01" name="default_holiday_daily_rate" value="{{ old('default_holiday_daily_rate', $settings['default_holiday_daily_rate'] ?? 5000.00) }}" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 focus:border-teal-400">
                        </div>
                    </div>

                    <!-- Auto-sync Options -->
                    <div class="pt-4 border-t border-[rgba(255,255,255,0.08)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-[#A9C4D5] select-none hover:text-white">
                            <input type="checkbox" name="update_employee_profiles" value="1" class="rounded text-[#E4262A] focus:ring-[#E4262A] bg-[#0f1b24] border-[rgba(255,255,255,0.2)]">
                            <span>Also update individual employee profiles that use default rates to the new rates above</span>
                        </label>
                        <span class="text-[11px] font-bold text-emerald-300 bg-emerald-500/15 px-2.5 py-1 rounded-lg border border-emerald-400/30">
                            Auto-recalculates all payroll periods on save
                        </span>
                    </div>
                </div>

                <!-- SECTION 3: STATUTORY EPF & ETF CONTRIBUTIONS -->
                <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm p-6 space-y-5 text-white">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <h3 class="text-sm font-black text-white uppercase tracking-tight flex items-center gap-2">
                            <x-icon name="shield-check" class="w-4 h-4 text-teal-400" />
                            <span>Statutory EPF &amp; ETF Contribution Rules</span>
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-teal-500/15 text-teal-300 border border-teal-400/30">
                            Statutory Rules &bull; Total Monthly Earnings Base
                        </span>
                    </div>
                    
                    <p class="text-xs text-[#9DB1BB] leading-relaxed">
                        Statutory contributions calculated on total monthly earnings. Employee contributions are withheld directly from employee gross salary, while employer contributions are funded entirely by the employer and included in total employment costs.
                    </p>

                    <!-- Visual Reference Card: EPF and ETF at a glance -->
                    <div class="rounded-2xl border border-[rgba(255,255,255,0.08)] overflow-hidden bg-[#0f1b24] shadow-sm">
                        <div class="bg-[#0f1b24] px-5 py-3 border-b border-[rgba(255,255,255,0.08)] flex items-center justify-between">
                            <h4 class="text-sm font-black text-white tracking-tight">EPF and ETF at a glance</h4>
                            <span class="text-[10px] font-bold text-[#A9C4D5] uppercase tracking-wider">Statutory Benchmark &bull; Active Rates</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="bg-[#0b141b] text-[#A9C4D5] font-bold border-b border-[rgba(255,255,255,0.08)]">
                                        <th class="py-3 px-5 w-1/4 text-[#A9C4D5]">Fund</th>
                                        <th class="py-3 px-5 w-3/8 text-white font-extrabold">Employee contribution</th>
                                        <th class="py-3 px-5 w-3/8 text-white font-extrabold">Employer contribution</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[rgba(255,255,255,0.06)] bg-[#12202b]">
                                    <tr class="hover:bg-[#203E4D] transition-colors border-b border-[rgba(255,255,255,0.06)]">
                                        <td class="py-3.5 px-5 font-black text-white">EPF</td>
                                        <td class="py-3.5 px-5 text-[#A9C4D5] leading-snug">
                                            <span class="font-extrabold text-white" x-text="formatPct(empEpf)">8%</span> of total monthly earnings <span class="text-[#718794] font-normal" x-show="parseFloat(empEpf) <= 8">(minimum)</span>
                                        </td>
                                        <td class="py-3.5 px-5 text-[#A9C4D5] leading-snug">
                                            <span class="font-extrabold text-white" x-text="formatPct(emprEpf)">12%</span> of total monthly earnings <span class="text-[#718794] font-normal" x-show="parseFloat(emprEpf) <= 12">(minimum)</span>
                                        </td>
                                    </tr>
                                    <tr class="hover:bg-[#203E4D] transition-colors border-b border-[rgba(255,255,255,0.06)]">
                                        <td class="py-3.5 px-5 font-black text-white">ETF</td>
                                        <td class="py-3.5 px-5 text-[#A9C4D5] leading-snug">
                                            <span x-show="parseFloat(empEtf) > 0">
                                                <span class="font-extrabold text-white" x-text="formatPct(empEtf)"></span> of total monthly earnings <span class="text-[#718794] font-normal">(voluntary)</span>
                                            </span>
                                            <span x-show="!parseFloat(empEtf) || parseFloat(empEtf) <= 0">
                                                <span class="font-bold text-[#A9C4D5]">None</span> <span class="text-[#718794] font-normal">(0%)</span>
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-5 text-[#A9C4D5] leading-snug">
                                            <span class="font-extrabold text-white" x-text="formatPct(emprEtf)">3%</span> of total monthly earnings
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Configuration Inputs Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-1">
                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">
                                EPF Employee Rate (%) *
                            </label>
                            <div class="relative">
                                <input type="number" step="0.01" name="employee_epf_rate" 
                                       x-model="empEpf"
                                       value="{{ (float) $currentEmpEpf }}"
                                       required class="w-full text-xs font-black rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 pr-8 focus:border-teal-400">
                                <span class="absolute right-3 top-2.5 text-xs font-bold text-[#718794]">%</span>
                            </div>
                            <span class="text-[10px] text-[#9DB1BB] mt-1 block">
                                Deducted from gross: <strong class="text-white" x-text="formatPct(empEpf)">{{ (float)$currentEmpEpf }}%</strong> <span class="text-[#718794] font-normal">(Min: 8%)</span>
                            </span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">
                                EPF Employer Rate (%) *
                            </label>
                            <div class="relative">
                                <input type="number" step="0.01" name="employer_epf_rate" 
                                       x-model="emprEpf"
                                       value="{{ (float) $currentEmprEpf }}"
                                       required class="w-full text-xs font-black rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 pr-8 focus:border-teal-400">
                                <span class="absolute right-3 top-2.5 text-xs font-bold text-[#718794]">%</span>
                            </div>
                            <span class="text-[10px] text-[#9DB1BB] mt-1 block">
                                Company cost: <strong class="text-white" x-text="formatPct(emprEpf)">{{ (float)$currentEmprEpf }}%</strong> <span class="text-[#718794] font-normal">(Min: 12%)</span>
                            </span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">
                                ETF Employee Rate (%) *
                            </label>
                            <div class="relative">
                                <input type="number" step="0.01" name="employee_etf_rate" 
                                       x-model="empEtf"
                                       value="{{ (float) $currentEmpEtf }}"
                                       required class="w-full text-xs font-black rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 pr-8 focus:border-teal-400">
                                <span class="absolute right-3 top-2.5 text-xs font-bold text-[#718794]">%</span>
                            </div>
                            <span class="text-[10px] text-[#9DB1BB] mt-1 block">
                                <span x-show="parseFloat(empEtf) > 0">
                                    Employee rate: <strong class="text-white" x-text="formatPct(empEtf)"></strong> <span class="text-[#718794] font-normal">(Statutory: None)</span>
                                </span>
                                <span x-show="!parseFloat(empEtf) || parseFloat(empEtf) <= 0">
                                    Statutory: None <strong class="text-white">(0%)</strong>
                                </span>
                            </span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">
                                ETF Employer Rate (%) *
                            </label>
                            <div class="relative">
                                <input type="number" step="0.01" name="employer_etf_rate" 
                                       x-model="emprEtf"
                                       value="{{ (float) $currentEmprEtf }}"
                                       required class="w-full text-xs font-black rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 pr-8 focus:border-teal-400">
                                <span class="absolute right-3 top-2.5 text-xs font-bold text-[#718794]">%</span>
                            </div>
                            <span class="text-[10px] text-[#9DB1BB] mt-1 block">
                                Company cost: <strong class="text-white" x-text="formatPct(emprEtf)">{{ (float)$currentEmprEtf }}%</strong> <span class="text-[#718794] font-normal">(Statutory: 3%)</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- SECTION 4: CORPORATE TAX -->
                <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm p-6 space-y-4 text-white">
                    <h3 class="text-sm font-black text-white uppercase tracking-tight flex items-center gap-2">
                        <x-icon name="scale" class="w-4 h-4 text-indigo-400" />
                        <span>Corporate Income Tax Rate</span>
                    </h3>
                    <p class="text-xs text-[#9DB1BB]">
                        This single rate drives the corporate tax provision across all monthly Profit &amp; Loss statements and the Tax Assessments Schedule.
                    </p>

                    <div class="max-w-xs pt-1">
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Corporate Tax Rate (%) *</label>
                        <div class="relative">
                            <input type="number" step="0.01" name="corporate_tax_rate" x-model="taxRate" required class="w-full text-xs font-black rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5 pr-8 focus:border-teal-400">
                            <span class="absolute right-3 top-2.5 text-xs font-bold text-[#718794]">%</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showConfirmModal = true" class="px-6 py-2.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-all shadow-md cursor-pointer flex items-center gap-2">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Save Finance Settings</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- TAB 2: RECALCULATION HISTORY -->
        <div x-show="activeTab === 'history'" class="space-y-6">
            <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm p-6 space-y-4 text-white">
                <div class="flex items-center justify-between pb-3 border-b border-[rgba(255,255,255,0.08)]">
                    <div>
                        <h3 class="text-base font-black text-white">Global Period Recalculation Audit Log</h3>
                        <p class="text-xs text-[#9DB1BB] mt-0.5">Chronological record of periods recalculated when Finance Settings were modified.</p>
                    </div>
                    <span class="text-xs font-bold text-[#A9C4D5] bg-[#0f1b24] px-3 py-1 rounded-xl border border-[rgba(255,255,255,0.08)]">
                        {{ isset($recalculationHistory) ? $recalculationHistory->count() : 0 }} Records Logged
                    </span>
                </div>

                <div class="overflow-x-auto rounded-xl border border-[rgba(255,255,255,0.08)]">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[#0f1b24] text-[#A9C4D5] text-[11px] font-black uppercase tracking-wider border-b border-[rgba(255,255,255,0.08)]">
                                <th class="py-3 px-4">Recalculated At</th>
                                <th class="py-3 px-4">Module</th>
                                <th class="py-3 px-4">Period</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Summary Impact</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[rgba(255,255,255,0.06)] bg-[#12202b] text-white">
                            @if(isset($recalculationHistory) && $recalculationHistory->isNotEmpty())
                                @foreach($recalculationHistory as $item)
                                    <tr class="hover:bg-[#203E4D] transition-colors">
                                        <td class="py-3 px-4 text-[#9DB1BB] font-mono text-[11px]">
                                            {{ $item->recalculated_at ? $item->recalculated_at->format('M d, Y · H:i:s') : $item->created_at->format('M d, Y · H:i:s') }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $item->module === 'payroll' ? 'bg-indigo-500/20 text-indigo-300' : ($item->module === 'pnl' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-teal-500/20 text-teal-300') }}">
                                                {{ strtoupper($item->module) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 font-bold text-white font-mono">
                                            {{ $item->period_key }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $item->status === 'completed' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' }}">
                                                {{ $item->status }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-[11px] text-[#A9C4D5]">
                                            @if($item->module === 'payroll' && is_array($item->new_totals))
                                                Gross: @money($item->new_totals['total_gross'] ?? 0) &bull; Net: @money($item->new_totals['total_net'] ?? 0)
                                            @elseif($item->module === 'pnl' && is_array($item->new_totals))
                                                Net Profit: @money($item->new_totals['net_profit'] ?? 0) &bull; Tax: @money($item->new_totals['tax_expense'] ?? 0) ({{ $item->new_totals['tax_rate_percent'] ?? 0 }}%)
                                            @elseif($item->module === 'tax' && is_array($item->new_totals))
                                                Rate: {{ $item->new_totals['applicable_tax_rate'] ?? 0 }}% &bull; Payable: @money($item->new_totals['estimated_tax_payable'] ?? 0)
                                            @else
                                                Period recalculated successfully
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-[#9DB1BB]">
                                        No period recalculation events recorded yet. Updates will be logged here.
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL: PRE-SAVE CONFIRMATION & IMPACT SUMMARY -->
        <div x-show="showConfirmModal" @keydown.escape.window="showConfirmModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; showConfirmModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-end md:items-center justify-center p-0 md:p-4" x-cloak>
            <div class="bg-[#12202b] rounded-t-2xl md:rounded-2xl md:max-w-lg w-full p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] md:p-6 max-h-[90dvh] overflow-y-auto shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-5 text-white">
                <div class="flex items-center gap-3 pb-3 border-b border-[rgba(255,255,255,0.08)]">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                        <x-icon name="alert-triangle" class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-black text-white">Confirm Global Recalculation</h3>
                        <p class="text-xs text-[#9DB1BB]">Finance Settings is the single source of truth.</p>
                    </div>
                </div>

                <div class="space-y-3 text-xs text-[#A9C4D5] leading-relaxed">
                    <p class="text-white font-medium">
                        Saving will recalculate all periods across the portal—including <strong>closed, locked, and historical periods</strong>.
                    </p>

                    <div class="rounded-xl border border-[rgba(255,255,255,0.08)] bg-[#0f1b24] p-3.5 space-y-2">
                        <span class="text-[11px] font-black uppercase text-teal-400 tracking-wider">Active Changes Summary</span>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>Currency: <strong class="text-white" x-text="currCode + ' (' + currSymbol + ')'"></strong></div>
                            <div>Corporate Tax: <strong class="text-white" x-text="taxRate + '%'"></strong></div>
                            <div>EPF Employee: <strong class="text-white" x-text="empEpf + '%'"></strong></div>
                            <div>EPF Employer: <strong class="text-white" x-text="emprEpf + '%'"></strong></div>
                            <div>ETF Employee: <strong class="text-white" x-text="empEtf + '%'"></strong></div>
                            <div>ETF Employer: <strong class="text-white" x-text="emprEtf + '%'"></strong></div>
                            <div>Shortfall Penalty: <strong class="text-white" x-text="penalty + '%'"></strong></div>
                        </div>
                    </div>

                    <ul class="list-disc pl-4 space-y-1 text-[#9DB1BB]">
                        <li>All historical and active Monthly Payrolls will update EPF, shortfall deductions, and net pay.</li>
                        <li>All Monthly Profit &amp; Loss Statements will recalculate tax expense and net earnings.</li>
                        <li>Corporate Tax Assessments will synchronize the applicable tax rate and estimated liabilities without altering recorded payments.</li>
                        <li>Changes will be recorded in the Recalculation History audit log.</li>
                    </ul>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-[rgba(255,255,255,0.08)]">
                    <button type="button" @click="showConfirmModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-[#A9C4D5] hover:bg-[#14262F] transition-colors cursor-pointer">
                        Cancel &amp; Review
                    </button>
                    <button type="button" @click="document.getElementById('financeSettingsForm').submit()" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-all shadow-md cursor-pointer flex items-center gap-1.5">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Confirm &amp; Recalculate Now</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function handleCurrencySelection(select) {
            const customInput = document.getElementById('currency_input');
            const symbolSelect = document.getElementById('currency_symbol_select');
            const symbolInput = document.getElementById('currency_symbol_input');

            if (select.value === '__custom__') {
                customInput.classList.remove('hidden');
                customInput.value = '';
                customInput.focus();
            } else {
                customInput.classList.add('hidden');
                customInput.value = select.value;
                if (window.Alpine) {
                    const data = Alpine.$data(document.querySelector('[x-data]'));
                    if (data) { data.currCode = select.value; }
                }

                // Auto-sync matching symbol
                const selectedOption = select.options[select.selectedIndex];
                const symbol = selectedOption.getAttribute('data-symbol');
                if (symbol) {
                    symbolInput.value = symbol;
                    if (window.Alpine) {
                        const data = Alpine.$data(document.querySelector('[x-data]'));
                        if (data) { data.currSymbol = symbol; }
                    }
                    let matched = false;
                    for (let i = 0; i < symbolSelect.options.length; i++) {
                        if (symbolSelect.options[i].value === symbol) {
                            symbolSelect.selectedIndex = i;
                            matched = true;
                            break;
                        }
                    }
                    if (!matched) {
                        symbolSelect.value = '__custom__';
                    }
                }
            }
        }

        function handleSymbolSelection(select) {
            const symbolInput = document.getElementById('currency_symbol_input');
            if (select.value !== '__custom__') {
                symbolInput.value = select.value;
                if (window.Alpine) {
                    const data = Alpine.$data(document.querySelector('[x-data]'));
                    if (data) { data.currSymbol = select.value; }
                }
            } else {
                symbolInput.focus();
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const currencySelect = document.getElementById('currency_select');
            const currencyInput = document.getElementById('currency_input');
            if (currencySelect && currencyInput && currencySelect.value !== '__custom__') {
                currencyInput.value = currencySelect.value;
            }
        });
    </script>
    @endpush
</x-app-layout>
