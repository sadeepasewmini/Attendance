<x-app-layout>
    <x-slot name="header">My Profile & Security Settings</x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        
        <!-- Profile Overview Card -->
        <div class="bg-white rounded-3xl border border-slate-200 p-8 shadow-sm">
            <div class="flex items-center gap-5 mb-6 pb-6 border-b border-slate-100">
                <img src="{{ $employee->avatar_url }}" alt="" class="w-20 h-20 rounded-2xl object-cover ring-4 ring-slate-100 shadow-md">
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
            <form action="{{ route('employee.profile.update') }}" method="POST" class="space-y-4">
                @csrf

                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 pt-2 border-t border-slate-100">Contact Details</h3>
                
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
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-md shadow-emerald-500/20 transition-all">Save Changes</button>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
