@extends('finance.layouts.app', ['title' => 'Finance Global Settings', 'headerTitle' => 'Finance Global Rules & Settings'])

@section('content')
<div class="space-y-6">

    <!-- HEADER -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Global Finance Calculation Parameters</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Core enterprise parameters for salary divisor, overtime rates, night shift compensation, and 50% shortage penalty rules.
            </p>
        </div>
    </div>

    <!-- FORM CONTAINER -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 max-w-3xl space-y-6">
        <form method="POST" action="{{ route('finance.admin.settings.update') }}" class="space-y-6 text-xs">
            @csrf

            <!-- COMPANY ENTITY -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i data-lucide="building" class="w-4 h-4 text-[#E4262A]"></i> Entity Information
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Company Legal Entity *</label>
                        <input type="text" name="company_name" value="{{ $settings['company_name'] }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-bold focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Reporting Currency *</label>
                        <input type="text" name="currency_symbol" value="{{ $settings['currency_symbol'] }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-bold focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                </div>
            </div>

            <!-- ATTENDANCE & COMPENSATION RULES -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i data-lucide="sliders" class="w-4 h-4 text-[#E4262A]"></i> Attendance & Overtime Formulas
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Monthly Hours Divisor *</label>
                        <input type="number" name="standard_hours_divisor" value="{{ $settings['standard_hours_divisor'] }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        <span class="text-[10px] text-slate-500 mt-1 block">Default 200 hours. Used for hourly base rate: (Basic / Divisor).</span>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Overtime Multiplier *</label>
                        <input type="number" step="0.1" name="ot_multiplier" value="{{ $settings['ot_multiplier'] }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        <span class="text-[10px] text-slate-500 mt-1 block">Default 1.5x of hourly rate for hours past 5:00 PM.</span>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Night Work Rate Per Day (LKR) *</label>
                        <input type="number" step="0.01" name="night_rate" value="{{ $settings['night_rate'] }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        <span class="text-[10px] text-slate-500 mt-1 block">Counted by distinct calendar days worked past 7:00 PM.</span>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Attendance Shortage Reduction Rule (%) *</label>
                        <input type="number" step="1" name="shortage_reduction_percent" value="{{ $settings['shortage_reduction_percent'] }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-amber-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        <span class="text-[10px] text-amber-700 mt-1 block">Default 50%. Applied to OT and Night work when actual hours < required hours.</span>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl text-blue-900 text-xs flex items-center gap-3">
                <i data-lucide="shield-check" class="w-5 h-5 text-blue-600 shrink-0"></i>
                <div>
                    <strong class="font-bold">Contractual Base Salary Protection Enforced:</strong>
                    Under no circumstance will modifications to calculation rules reduce an employee's protected basic salary.
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] shadow-xs">
                    Save Global Finance Settings
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

