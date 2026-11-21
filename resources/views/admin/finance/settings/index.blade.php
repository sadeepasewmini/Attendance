<x-app-layout>
    <x-slot name="header">Finance Settings</x-slot>
    <x-slot name="title">Finance & Accounting Settings</x-slot>

    <div class="space-y-6 max-w-4xl mx-auto">
    <!-- Page Banner -->
    <x-page-banner 
        title="Finance & Accounting Settings" 
        subtitle="Manage global financial parameters, standard payroll rates, 50% office shortfall reduction rule, and statutory EPF &amp; ETF contribution rules."
        icon="settings"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check" />

    <form method="POST" action="{{ route('admin.finance.settings.update') }}" class="space-y-6">
        @csrf

        <!-- SECTION 1: GENERAL & FINANCIAL YEAR -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                <x-icon name="globe" class="w-4 h-4 text-slate-700" />
                <span>General Accounting & Currency</span>
            </h3>

            @php
                $currentCurrency = old('currency', $settings['currency'] ?? 'LKR');
                $currentSymbol = old('currency_symbol', $settings['currency_symbol'] ?? 'Rs.');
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

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Currency Code *</label>
                    <div class="space-y-2">
                        <select id="currency_select" 
                                onchange="handleCurrencySelection(this)"
                                class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5 font-mono focus:bg-white focus:outline-hidden">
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
                               value="{{ $currentCurrency }}" 
                               required 
                               maxlength="10" 
                               placeholder="e.g. LKR"
                               class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-white p-2.5 font-mono uppercase {{ $isPredefinedCurrency ? 'hidden' : '' }}">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Currency Symbol *</label>
                    <div class="space-y-2">
                        <div class="flex gap-2">
                            <select id="currency_symbol_select" 
                                    onchange="handleSymbolSelection(this)"
                                    class="w-1/2 text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5 font-mono focus:bg-white focus:outline-hidden">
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
                                   value="{{ $currentSymbol }}" 
                                   required 
                                   maxlength="10" 
                                   placeholder="e.g. Rs."
                                   class="w-1/2 text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5 font-mono focus:bg-white focus:outline-hidden">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Financial Year Start Month *</label>
                    <select name="fy_start_month" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                        <option value="4" {{ ($settings['fy_start_month'] ?? 4) == 4 ? 'selected' : '' }}>April (Sri Lankan Financial Year)</option>
                        <option value="1" {{ ($settings['fy_start_month'] ?? 4) == 1 ? 'selected' : '' }}>January (Calendar Year)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Auto-Lock Period Window (Days after month-end) *</label>
                    <input type="number" name="auto_lock_days" value="{{ old('auto_lock_days', $settings['auto_lock_days'] ?? 10) }}" required min="1" max="90" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
            </div>
        </div>

        <!-- SECTION 2: PAYROLL & 50% OFFICE REDUCTION RULE -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                <x-icon name="dollar-sign" class="w-4 h-4 text-[#E4262A]" />
                <span>Payroll & Office Shortfall Reduction Rule</span>
            </h3>
            <p class="text-xs text-slate-500">
                When actual office attendance hours are less than required office hours for the month, the specified penalty percentage is deducted from additional earnings (OT + Weekend + Remote + Night). Basic salary is never affected.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Office Shortfall Penalty (%) *</label>
                    <div class="relative">
                        <input type="number" step="0.01" name="office_reduction_penalty_percent" value="{{ old('office_reduction_penalty_percent', $settings['office_reduction_penalty_percent'] ?? 50.00) }}" required class="w-full text-xs font-black rounded-xl border-slate-200 bg-slate-50 p-2.5 pr-8">
                        <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">%</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Default Overtime Hourly Rate (LKR) *</label>
                    <input type="number" step="0.01" name="default_ot_hourly_rate" value="{{ old('default_ot_hourly_rate', $settings['default_ot_hourly_rate'] ?? 650.00) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Default Weekend Daily Rate (LKR) *</label>
                    <input type="number" step="0.01" name="default_weekend_daily_rate" value="{{ old('default_weekend_daily_rate', $settings['default_weekend_daily_rate'] ?? 5000.00) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Default Remote Work Daily Allowance (LKR) *</label>
                    <input type="number" step="0.01" name="default_wfh_daily_allowance" value="{{ old('default_wfh_daily_allowance', $settings['default_wfh_daily_allowance'] ?? 2000.00) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Default Night Work Daily Rate (LKR) *</label>
                    <input type="number" step="0.01" name="default_overnight_hourly_rate" value="{{ old('default_overnight_hourly_rate', $settings['default_overnight_hourly_rate'] ?? 750.00) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
            </div>

            <!-- Auto-sync Options -->
            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 select-none">
                    <input type="checkbox" name="update_employee_profiles" value="1" class="rounded text-[#E4262A] focus:ring-[#E4262A]">
                    <span>Also update individual employee profiles that use default rates to the new rates above</span>
                </label>
                <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                    Auto-recalculates active salary table on save
                </span>
            </div>
        </div>

        <!-- SECTION 3: STATUTORY EPF & ETF CONTRIBUTIONS -->
        @php
            $currentEmpEpf = (float) old('employee_epf_rate', $settings['employee_epf_rate'] ?? 8.00);
            $currentEmprEpf = (float) old('employer_epf_rate', $settings['employer_epf_rate'] ?? 12.00);
            $currentEmpEtf = (float) old('employee_etf_rate', $settings['employee_etf_rate'] ?? 0.00);
            $currentEmprEtf = (float) old('employer_etf_rate', $settings['employer_etf_rate'] ?? 3.00);
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-5"
             x-data="{
                empEpf: '{{ $currentEmpEpf }}',
                emprEpf: '{{ $currentEmprEpf }}',
                empEtf: '{{ $currentEmpEtf }}',
                emprEtf: '{{ $currentEmprEtf }}',
                formatPct(val) {
                    let n = parseFloat(val);
                    if (isNaN(n)) return '0%';
                    return (Number.isInteger(n) ? n : n.toFixed(2)) + '%';
                }
             }">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                    <x-icon name="shield-check" class="w-4 h-4 text-teal-600" />
                    <span>Statutory EPF &amp; ETF Contribution Rules</span>
                </h3>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-teal-50 text-teal-700 border border-teal-200">
                    Statutory Rules &bull; Total Monthly Earnings Base
                </span>
            </div>
            
            <p class="text-xs text-slate-500 leading-relaxed">
                Statutory contributions calculated on total monthly earnings. Employee contributions are withheld directly from employee gross salary, while employer contributions are funded entirely by the employer and included in total employment costs.
            </p>

            <!-- Visual Reference Card: EPF and ETF at a glance -->
            <div class="rounded-2xl border border-slate-200/90 overflow-hidden bg-white shadow-2xs">
                <div class="bg-[#F8FAFC] px-5 py-3 border-b border-slate-200/80 flex items-center justify-between">
                    <h4 class="text-sm font-black text-slate-900 tracking-tight">EPF and ETF at a glance</h4>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Statutory Benchmark &bull; Active Rates</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/60 text-slate-700 font-bold border-b border-slate-200">
                                <th class="py-3 px-5 w-1/4">Fund</th>
                                <th class="py-3 px-5 w-3/8 text-slate-900 font-extrabold">Employee contribution</th>
                                <th class="py-3 px-5 w-3/8 text-slate-900 font-extrabold">Employer contribution</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3.5 px-5 font-black text-slate-900">EPF</td>
                                <td class="py-3.5 px-5 text-slate-700 leading-snug">
                                    <span class="font-extrabold text-slate-900" x-text="formatPct(empEpf)">8%</span> of total monthly earnings <span class="text-slate-500 font-normal" x-show="parseFloat(empEpf) <= 8">(minimum)</span>
                                </td>
                                <td class="py-3.5 px-5 text-slate-700 leading-snug">
                                    <span class="font-extrabold text-slate-900" x-text="formatPct(emprEpf)">12%</span> of total monthly earnings <span class="text-slate-500 font-normal" x-show="parseFloat(emprEpf) <= 12">(minimum)</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3.5 px-5 font-black text-slate-900">ETF</td>
                                <td class="py-3.5 px-5 text-slate-700 leading-snug">
                                    <span x-show="parseFloat(empEtf) > 0">
                                        <span class="font-extrabold text-slate-900" x-text="formatPct(empEtf)"></span> of total monthly earnings <span class="text-slate-400 font-normal">(voluntary)</span>
                                    </span>
                                    <span x-show="!parseFloat(empEtf) || parseFloat(empEtf) <= 0">
                                        <span class="font-bold text-slate-600">None</span> <span class="text-slate-400 font-normal">(0%)</span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-slate-700 leading-snug">
                                    <span class="font-extrabold text-slate-900" x-text="formatPct(emprEtf)">3%</span> of total monthly earnings
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Configuration Inputs Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-1">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        EPF Employee Rate (%) *
                    </label>
                    <div class="relative">
                        <input type="number" step="0.01" name="employee_epf_rate" 
                               x-model="empEpf"
                               value="{{ $currentEmpEpf }}" required class="w-full text-xs font-black rounded-xl border-slate-200 bg-slate-50 p-2.5 pr-8">
                        <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">%</span>
                    </div>
                    <span class="text-[10px] text-slate-500 mt-1 block">
                        Deducted from gross: <strong class="text-slate-900" x-text="formatPct(empEpf)">{{ (float)$currentEmpEpf }}%</strong> <span class="text-slate-400 font-normal">(Min: 8%)</span>
                    </span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        EPF Employer Rate (%) *
                    </label>
                    <div class="relative">
                        <input type="number" step="0.01" name="employer_epf_rate" 
                               x-model="emprEpf"
                               value="{{ $currentEmprEpf }}" required class="w-full text-xs font-black rounded-xl border-slate-200 bg-slate-50 p-2.5 pr-8">
                        <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">%</span>
                    </div>
                    <span class="text-[10px] text-slate-500 mt-1 block">
                        Company cost: <strong class="text-slate-900" x-text="formatPct(emprEpf)">{{ (float)$currentEmprEpf }}%</strong> <span class="text-slate-400 font-normal">(Min: 12%)</span>
                    </span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        ETF Employee Rate (%) *
                    </label>
                    <div class="relative">
                        <input type="number" step="0.01" name="employee_etf_rate" 
                               x-model="empEtf"
                               value="{{ $currentEmpEtf }}" required class="w-full text-xs font-black rounded-xl border-slate-200 bg-slate-50 p-2.5 pr-8">
                        <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">%</span>
                    </div>
                    <span class="text-[10px] text-slate-500 mt-1 block">
                        <span x-show="parseFloat(empEtf) > 0">
                            Employee rate: <strong class="text-slate-900" x-text="formatPct(empEtf)"></strong> <span class="text-slate-400 font-normal">(Statutory: None (0%))</span>
                        </span>
                        <span x-show="!parseFloat(empEtf) || parseFloat(empEtf) <= 0">
                            Statutory: None <strong class="text-slate-900">(0%)</strong>
                        </span>
                    </span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        ETF Employer Rate (%) *
                    </label>
                    <div class="relative">
                        <input type="number" step="0.01" name="employer_etf_rate" 
                               x-model="emprEtf"
                               value="{{ $currentEmprEtf }}" required class="w-full text-xs font-black rounded-xl border-slate-200 bg-slate-50 p-2.5 pr-8">
                        <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">%</span>
                    </div>
                    <span class="text-[10px] text-slate-500 mt-1 block">
                        Company cost: <strong class="text-slate-900" x-text="formatPct(emprEtf)">{{ (float)$currentEmprEtf }}%</strong> <span class="text-slate-400 font-normal">(Statutory: 3%)</span>
                    </span>
                </div>
            </div>
        </div>

        <!-- SECTION 4: CORPORATE TAX (30%) -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                <x-icon name="scale" class="w-4 h-4 text-indigo-600" />
                <span>Corporate Income Tax Rate</span>
            </h3>

            <div class="max-w-xs pt-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Corporate Tax Rate (%) *</label>
                <div class="relative">
                    <input type="number" step="0.01" name="corporate_tax_rate" value="{{ old('corporate_tax_rate', $settings['corporate_tax_rate'] ?? 30.00) }}" required class="w-full text-xs font-black rounded-xl border-slate-200 bg-slate-50 p-2.5 pr-8">
                    <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">%</span>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-all shadow-md cursor-pointer">
                Save Finance Settings
            </button>
        </div>
    </form>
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

                // Auto-sync matching symbol
                const selectedOption = select.options[select.selectedIndex];
                const symbol = selectedOption.getAttribute('data-symbol');
                if (symbol) {
                    symbolInput.value = symbol;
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
