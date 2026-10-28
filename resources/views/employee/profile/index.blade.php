<x-app-layout>
    <x-slot name="header">My Profile & Security Settings</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner 
            title="My Profile & Security Settings"
            subtitle="{{ $employee->full_name }} &bull; {{ $employee->job_position }} &bull; ID: {{ $employee->employee_id }}"
            icon="user"
            badge="Personal Portal"
            badge-icon="shield-check"
        >
            <x-slot:actions>
                <a href="{{ route('employee.dashboard') }}" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg> </svg>
                    <span>Dashboard</span>
                </a>
            </x-slot:actions>
        </x-page-banner>

        <!-- Profile Overview Card -->
        <div class="bg-white rounded-3xl border border-slate-200 p-8 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-6 border-b border-slate-100">
                <div class="flex items-center gap-5">
                    <img src="{{ $employee->avatar_url }}" alt="" class="w-20 h-20 rounded-2xl object-cover ring-4 ring-slate-100 shadow-md shrink-0">
                    <div>
                        <h2 class="text-2xl font-black text-slate-900 tracking-tight">{{ $employee->full_name }}</h2>
                        <p class="text-sm font-semibold text-emerald-600 mt-0.5">{{ $employee->job_position }}</p>
                        <div class="flex items-center gap-3 text-xs text-slate-400 mt-1 font-mono">
                            <span>ID: {{ $employee->employee_id }}</span>
                            <span>&bull;</span>
                            <span>Joined: {{ $employee->joining_date->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>
                @if($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo)))
                    <form action="{{ route('employee.profile.removePhoto') }}" method="POST" onsubmit="return confirm('Remove your profile photo and revert to initials avatar?');">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold transition-all cursor-pointer">
                            <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            Remove Photo
                        </button>
                    </form>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-4 text-xs mb-6">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <span class="text-slate-400 block font-semibold mb-1">Email (Account Username)</span>
                    <span class="font-bold text-slate-900 text-sm font-mono">{{ $employee->email }}</span>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <span class="text-slate-400 block font-semibold mb-1">Assigned Working Shift</span>
                    <span class="font-bold text-slate-900 text-sm">
                        {{ $employee->shift?->type === 'night' ? '🌙' : '🌞' }} {{ $employee->shift->name ?? 'Unassigned' }}
                    </span>
                </div>
            </div>

            <!-- Update Contact & Security Form -->
            <form action="{{ route('employee.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 pt-2 border-t border-slate-100">Profile Photo</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Change Photo</label>
                    <input type="file" name="profile_photo" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    <p class="text-[11px] text-slate-400 mt-1">Upload a JPG, PNG or WEBP image up to 2MB to replace your current photo</p>
                </div>

                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 pt-3 border-t border-slate-100">Contact Details</h3>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Residential Address</label>
                        <input type="text" name="address" value="{{ old('address', $employee->address) }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
                    </div>
                </div>

                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 pt-4 border-t border-slate-100">Change Password</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Current Password</label>
                        <input type="password" name="current_password" placeholder="••••••••" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">New Password</label>
                        <input type="password" name="new_password" placeholder="••••••••" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Confirm New Password</label>
                        <input type="password" name="new_password_confirmation" placeholder="••••••••" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-900">
                    </div>
                </div>

                <div class="pt-4 flex items-center justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c91f23] text-white text-xs font-bold shadow-md shadow-[#E4262A]/20 transition-all">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
