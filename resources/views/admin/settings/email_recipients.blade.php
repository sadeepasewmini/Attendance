<x-app-layout>
    <x-slot name="header">Email Recipients Settings</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="Email Notification Recipients"
            subtitle="Configure primary and copy email destinations for automated workforce leave request notices"
            icon="mail"
            badge="System Administration"
        />

        <!-- Settings Navigation Tabs -->
        <div class="flex flex-wrap items-center gap-2 border-b border-[#DDE4E9] pb-3">
            <a href="{{ route('admin.settings.index') }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
                <x-icon name="sliders" class="w-3.5 h-3.5 text-slate-400" />
                <span>General &amp; Organization</span>
            </a>
            <a href="{{ route('admin.settings.email-recipients') }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all bg-[#032E42] text-white shadow-xs flex items-center gap-2">
                <x-icon name="mail" class="w-3.5 h-3.5 text-[#E4262A]" />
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

        @if(session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3 text-emerald-800 text-xs font-semibold">
                <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 bg-red-50 border border-red-200 rounded-2xl text-red-800 text-xs space-y-1">
                <div class="font-bold flex items-center gap-2">
                    <x-icon name="alert-circle" class="w-4 h-4 text-red-600 shrink-0" />
                    <span>Please correct the errors below:</span>
                </div>
                <ul class="list-disc pl-6 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.settings.email-recipients.update') }}" method="POST" class="bg-white p-8 rounded-2xl border border-[#DDE4E9] shadow-sm space-y-6">
            @csrf

            <!-- Section 1: Leave Notification Recipients -->
            <div>
                <div class="flex items-center justify-between border-b border-[#DDE4E9] pb-3 mb-5">
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-[#032E42]">Leave Request Email Recipients</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Define who receives automated notifications when an employee or administrator logs a leave request.</p>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-[#032E42]/10 text-[#032E42] border border-[#032E42]/20">
                        SYSTEM ADMIN MANAGED
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Primary Recipient (TO) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                            <span>Primary Recipient (TO) <span class="text-[#E4262A]">*</span></span>
                            <span class="text-[10px] text-emerald-700 font-semibold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">Required</span>
                        </label>
                        <input type="email" 
                               name="leave_notification_to_email" 
                               value="{{ old('leave_notification_to_email', $toEmail) }}" 
                               required 
                               placeholder="e.g. superadmin@inscript.lk"
                               class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                        <span class="text-[10px] text-slate-500 mt-1.5 block">
                            Main recipient address for leave notifications. Defaults to the Super Admin's official email address.
                        </span>
                    </div>

                    <!-- Copy Recipient (CC) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                            <span>Copy Recipient (CC)</span>
                            <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">Optional</span>
                        </label>
                        <input type="email" 
                               name="leave_notification_cc_email" 
                               value="{{ old('leave_notification_cc_email', $ccEmail) }}" 
                               placeholder="e.g. admin@inscript.lk"
                               class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                        <span class="text-[10px] text-slate-500 mt-1.5 block">
                            Optional email address to send a carbon copy (CC) of all leave request submissions.
                        </span>
                    </div>
                </div>
            </div>

            <!-- Notification Rules & Behavior Card -->
            <div class="bg-[#F8FAFC] border border-[#DDE4E9] rounded-xl p-5 space-y-3">
                <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 flex items-center gap-2">
                    <x-icon name="info" class="w-4 h-4 text-[#032E42]" />
                    <span>Automated Notification Logic &amp; Policies</span>
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-600">
                    <div class="space-y-1.5">
                        <p class="font-bold text-slate-800 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A]"></span>
                            <span>When Emails Are Triggered</span>
                        </p>
                        <p class="text-[11px] leading-relaxed">
                            Automatically sent whenever an <strong>Employee submits</strong> a new leave request or an <strong>Administrator creates</strong> a leave request for an employee.
                        </p>
                    </div>
                    <div class="space-y-1.5">
                        <p class="font-bold text-slate-800 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#032E42]"></span>
                            <span>Transaction Safety</span>
                        </p>
                        <p class="text-[11px] leading-relaxed">
                            Emails are processed safely after the request is committed. Mail service issues will never cancel or roll back legitimate employee leave records.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="pt-4 border-t border-[#DDE4E9] flex items-center justify-between">
                <span class="text-[11px] text-slate-500">Only authorized administrators can modify these recipient addresses.</span>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#032E42] hover:bg-[#021F2D] text-white text-xs font-bold shadow-xs transition-all cursor-pointer flex items-center gap-2">
                    <x-icon name="save" class="w-4 h-4 text-[#E4262A]" />
                    <span>Save Email Recipients</span>
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
