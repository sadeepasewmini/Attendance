<x-app-layout>
    <x-slot name="header">System & Organization Settings</x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="mb-6">
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Global Attendance & System Parameters</h2>
            <p class="text-xs text-slate-500">Configure company metadata, attendance grace thresholds, and portal clock permissions</p>
        </div>

        <form action="{{ route('admin.settings.update') }}" method="POST" class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
            @csrf

            <!-- Company Profile -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-brand-600 mb-4 border-b border-slate-100 pb-2">1. Organization Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Company Name *</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? 'Apex Technologies Corp') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Official Email *</label>
                        <input type="email" name="company_email" value="{{ old('company_email', $settings['company_email'] ?? 'admin@attendance.com') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number</label>
                        <input type="text" name="company_phone" value="{{ old('company_phone', $settings['company_phone'] ?? '+1 (555) 234-8900') }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Company Office Address</label>
                        <textarea name="company_address" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">{{ old('company_address', $settings['company_address'] ?? '450 Innovation Parkway, Suite 800, Silicon District') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Attendance Rules -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-brand-600 mb-4 border-b border-slate-100 pb-2">2. Attendance Policy & Overtime Rules</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Default Grace Period (Minutes) *</label>
                        <input type="number" name="default_grace_period" value="{{ old('default_grace_period', $settings['default_grace_period'] ?? 15) }}" min="0" max="120" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                        <span class="text-[10px] text-slate-400 mt-1 block">Check-ins beyond start time + grace period trigger a late status.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Overtime Rate Multiplier *</label>
                        <input type="number" step="0.1" name="overtime_rate" value="{{ old('overtime_rate', $settings['overtime_rate'] ?? 1.5) }}" min="1.0" max="3.0" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                        <span class="text-[10px] text-slate-400 mt-1 block">Standard 1.5x multiplier for overtime compensations.</span>
                    </div>

                    <div class="sm:col-span-2 pt-2">
                        <label class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                            <input type="checkbox" name="allow_employee_web_clock" value="1" {{ ($settings['allow_employee_web_clock'] ?? '1') == '1' ? 'checked' : '' }} class="w-4 h-4 rounded text-brand-600">
                            <div>
                                <span class="text-xs font-bold text-slate-900 block">Allow Employee Self Clock In / Out</span>
                                <span class="text-[11px] text-slate-500">When enabled, employees can punch in and out from their personal dashboard.</span>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20 transition-all">Save System Settings</button>
            </div>
        </form>
    </div>
</x-app-layout>
