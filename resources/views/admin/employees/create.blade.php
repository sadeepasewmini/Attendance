<x-app-layout>
    <x-slot name="header">Register New Employee</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="Add New Employee Profile"
            subtitle="Provide employee information, job details, and shift schedule"
            icon="user-plus"
            badge="Employee Onboarding"
        >
            <x-slot:actions>
                <a href="{{ route('admin.employees.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                    <span>&larr; Back to Roster</span>
                </a>
            </x-slot:actions>
        </x-page-banner>
<form action="{{ route('admin.employees.store') }}" method="POST" enctype="multipart/form-data" class="bg-white p-8 rounded-2xl border border-[#DDE4E9] shadow-sm space-y-6">
            @csrf

            <!-- Section 1: Basic Credentials & Identity -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#C71D21] mb-4 border-b border-[#DDE4E9] pb-2">1. Personal & System Credentials</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Employee ID *</label>
                        <input type="text" name="employee_id" value="{{ old('employee_id', 'EMP-' . (rand(1050, 9999))) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Full Name *</label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="e.g. Jordan Lee" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Email Address (Login) *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="jordan@company.com" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Initial Password *</label>
                        <input type="password" name="password" value="password" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+1 (555) 000-0000" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Profile Photo</label>
                        <input type="file" name="profile_photo" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    </div>
                </div>
            </div>

            <!-- Section 2: Employment & Shift Assignment -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#C71D21] mb-4 border-b border-[#DDE4E9] pb-2">2. Employment Details & Shift Assignment</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Job Position *</label>
                        <input type="text" name="job_position" value="{{ old('job_position') }}" required placeholder="e.g. Senior Network Specialist" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Joining Date *</label>
                        <input type="date" name="joining_date" value="{{ old('joining_date', date('Y-m-d')) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Assigned Working Shift *</label>
                        <select name="assigned_shift_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                            @foreach($shifts as $s)
                                <option value="{{ $s->id }}" {{ old('assigned_shift_id') == $s->id ? 'selected' : '' }}>
                                    {{ $s->type === 'night' ? '🌙 Night Shift' : '🌞 Day Shift' }} - {{ $s->name }} ({{ $s->formatted_start_time }} to {{ $s->formatted_end_time }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Account Status *</label>
                        <select name="status" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                            <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Residential Address</label>
                        <textarea name="address" rows="2" placeholder="Full residential street address..." class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">{{ old('address') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Section 3: Leave Quotas -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#C71D21] mb-4 border-b border-[#DDE4E9] pb-2">3. Annual Leave Quota Allocation</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Annual Leave Days</label>
                        <input type="number" name="annual_leave_quota" value="{{ old('annual_leave_quota', 15) }}" min="0" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Sick Leave Days</label>
                        <input type="number" name="sick_leave_quota" value="{{ old('sick_leave_quota', 10) }}" min="0" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Casual Leave Days</label>
                        <input type="number" name="casual_leave_quota" value="{{ old('casual_leave_quota', 10) }}" min="0" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] font-mono">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-[#DDE4E9] flex items-center justify-end gap-3">
                <a href="{{ route('admin.employees.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#C71D21] hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20 transition-all">Save & Register Employee</button>
            </div>
        </form>
    </div>
</x-app-layout>
