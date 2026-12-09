<x-app-layout>
    <x-slot name="header">System & Organization Settings</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="Global Attendance & System Parameters"
            subtitle="Configure company metadata, attendance grace thresholds, and portal clock permissions"
            icon="settings"
            badge="System Configuration"
        />

        <!-- Settings Navigation Tabs -->
        <div class="flex flex-wrap items-center gap-2 border-b border-[#DDE4E9] pb-3">
            <a href="{{ route('admin.settings.index') }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all bg-[#032E42] text-white shadow-xs flex items-center gap-2">
                <x-icon name="sliders" class="w-3.5 h-3.5 text-[#E4262A]" />
                <span>General &amp; Organization</span>
            </a>
            <a href="{{ route('admin.settings.email-recipients') }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
                <x-icon name="mail" class="w-3.5 h-3.5 text-slate-400" />
                <span>Email Recipients Settings</span>
            </a>
            @if(auth()->user()?->role === 'admin')
                <a href="{{ route('admin.settings.monthly-report-email') }}" 
                   class="px-4 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
                    <x-icon name="calendar" class="w-3.5 h-3.5 text-slate-400" />
                    <span>Monthly Report Email</span>
                </a>
            @endif
        </div>
<form action="{{ route('admin.settings.update') }}" method="POST" class="bg-white p-4 sm:p-6 lg:p-8 rounded-2xl border border-[#DDE4E9] shadow-sm space-y-6">
            @csrf

            <!-- Company Profile -->
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-[#C71D21] mb-4 border-b border-[#DDE4E9] pb-2">1. Organization Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Company Name *</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? 'INSCRIPT (PRIVATE) LIMITED') }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Official Email *</label>
                        <input type="email" name="company_email" value="{{ old('company_email', $settings['company_email'] ?? 'info@inscript.lk') }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number</label>
                        <input type="text" name="company_phone" value="{{ old('company_phone', $settings['company_phone'] ?? '+94 70 7000 101') }}" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Official Website</label>
                        <input type="text" name="company_website" value="{{ old('company_website', $settings['company_website'] ?? 'https://inscript.lk') }}" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Company Office Address</label>
                        <textarea name="company_address" rows="2" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">{{ old('company_address', $settings['company_address'] ?? 'Hudson Road, Waratanna, Halloluwa, Kandy, Sri Lanka') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Attendance Rules -->
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-[#C71D21] mb-4 border-b border-[#DDE4E9] pb-2">2. Attendance Policy & Overtime Rules</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Default Grace Period (Minutes) *</label>
                        <input type="number" name="default_grace_period" value="{{ old('default_grace_period', $settings['default_grace_period'] ?? 15) }}" min="0" max="120" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                        <span class="text-[10px] text-slate-500 mt-1 block">Check-ins beyond start time + grace period trigger a late status.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Overtime Rate Multiplier *</label>
                        <input type="number" step="0.1" name="overtime_rate" value="{{ old('overtime_rate', $settings['overtime_rate'] ?? 1.5) }}" min="1.0" max="3.0" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                        <span class="text-[10px] text-slate-500 mt-1 block">Standard 1.5x multiplier for overtime compensations.</span>
                    </div>

                    <div class="sm:col-span-2 pt-2">
                        <label class="flex items-center gap-3 p-3 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl cursor-pointer hover:bg-[#F4F6F8] transition-colors">
                            <input type="checkbox" name="allow_employee_web_clock" value="1" {{ ($settings['allow_employee_web_clock'] ?? '1') == '1' ? 'checked' : '' }} class="w-4 h-4 rounded text-[#C71D21] focus:ring-[#C71D21]">
                            <div>
                                <span class="text-xs font-bold text-slate-900 block">Allow Employee Self Clock In / Out</span>
                                <span class="text-[11px] text-slate-500">When enabled, employees can punch in and out from their personal dashboard.</span>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-[#DDE4E9] flex items-center justify-end gap-3">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#C71D21] hover:bg-[#9F1619] text-white text-xs font-bold shadow-xs transition-all cursor-pointer">Save System Settings</button>
            </div>
        </form>
    </div>
</x-app-layout>
