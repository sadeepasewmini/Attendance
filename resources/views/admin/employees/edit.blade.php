<x-app-layout>
    <x-slot name="header">Edit Employee Profile</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="Edit: {{ $employee->full_name }}"
            subtitle="{{ $employee->employee_id }} &bull; {{ $employee->job_position }}"
            icon="user"
            badge="Profile Modification"
        >
            <x-slot:actions>
                <a href="{{ route('admin.employees.show', $employee) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                    <span>&larr; Back to Profile</span>
                </a>
            </x-slot:actions>
        </x-page-banner>
<form action="{{ route('admin.employees.update', $employee) }}" method="POST" enctype="multipart/form-data" class="bg-white p-8 rounded-2xl border border-[#DDE4E9] shadow-sm space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: Basic Credentials & Identity -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#C71D21] mb-4 border-b border-[#DDE4E9] pb-2">1. Personal & System Credentials</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Employee ID *</label>
                        <input type="text" name="employee_id" value="{{ old('employee_id', $employee->employee_id) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Full Name *</label>
                        <input type="text" name="full_name" value="{{ old('full_name', $employee->full_name) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Email Address (Login) *</label>
                        <input type="email" name="email" value="{{ old('email', $employee->email) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Change Password (leave blank to keep)</label>
                        <input type="password" name="password" placeholder="••••••••" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Profile Photo</label>
                        @if($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo)))
                            <div class="mb-3 p-3 bg-[#F4F6F8] rounded-2xl border border-[#DDE4E9] flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ asset('uploads/'.$employee->profile_photo) }}" alt="{{ $employee->full_name }}" class="w-12 h-12 rounded-xl object-cover ring-2 ring-slate-200 shadow-2xs shrink-0">
                                    <div>
                                        <p class="text-xs font-bold text-slate-800">Current Photo</p>
                                        <label class="inline-flex items-center gap-1.5 mt-1 cursor-pointer text-xs font-bold text-rose-600 hover:text-rose-700">
                                            <input type="checkbox" name="remove_profile_photo" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                            <span>Remove this photo on save</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <input type="file" name="profile_photo" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                        <p class="text-[11px] text-slate-400 mt-1">Upload a JPG, PNG or WEBP image up to 2MB to replace</p>
                    </div>
                </div>
            </div>

            <!-- Section 2: Employment & Shift Assignment -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#C71D21] mb-4 border-b border-[#DDE4E9] pb-2">2. Employment Details & Shift Assignment</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Job Position *</label>
                        <input type="text" name="job_position" value="{{ old('job_position', $employee->job_position) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Joining Date *</label>
                        <input type="date" name="joining_date" value="{{ old('joining_date', $employee->joining_date->format('Y-m-d')) }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Assigned Shift *</label>
                        <select name="assigned_shift_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                            @foreach($shifts as $s)
                                <option value="{{ $s->id }}" {{ old('assigned_shift_id', $employee->assigned_shift_id) == $s->id ? 'selected' : '' }}>
                                    {{ $s->type === 'night' ? '🌙 Night Shift' : '🌞 Day Shift' }} - {{ $s->name }} ({{ $s->formatted_start_time }} to {{ $s->formatted_end_time }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Status *</label>
                        <select name="status" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">
                            <option value="active" {{ old('status', $employee->status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status', $employee->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="suspended" {{ old('status', $employee->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Residential Address</label>
                        <textarea name="address" rows="2" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21]">{{ old('address', $employee->address) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Section 3: Leave Quotas -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#C71D21] mb-4 border-b border-[#DDE4E9] pb-2">3. Leave Quota Allocation</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Annual Leave Days</label>
                        <input type="number" name="annual_leave_quota" value="{{ old('annual_leave_quota', $employee->annual_leave_quota) }}" min="0" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Sick Leave Days</label>
                        <input type="number" name="sick_leave_quota" value="{{ old('sick_leave_quota', $employee->sick_leave_quota) }}" min="0" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Casual Leave Days</label>
                        <input type="number" name="casual_leave_quota" value="{{ old('casual_leave_quota', $employee->casual_leave_quota) }}" min="0" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs text-slate-900 font-mono">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-[#DDE4E9] flex items-center justify-end gap-3">
                <a href="{{ route('admin.employees.show', $employee) }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#C71D21] hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20 transition-all">Update Employee</button>
            </div>
        </form>
    </div>
</x-app-layout>
