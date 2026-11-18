<x-app-layout>
    <x-slot name="header">Edit User Account</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="Edit User: {{ $user->name }}"
            subtitle="Modify user profile, role permissions, linked employee identity, and account status."
            icon="user"
            badge="User Configuration • {{ strtoupper($user->role) }}"
        >
            <x-slot:actions>
                <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                    <span>&larr; Back to Users</span>
                </a>
            </x-slot:actions>
        </x-page-banner>
@if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2 shadow-2xs">
                <span>✓</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-[#E4262A] text-xs font-semibold shadow-2xs">
                <div class="font-bold mb-1">Please correct the errors below:</div>
                <ul class="list-disc list-inside space-y-0.5 pl-2 text-[11px] text-red-700">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Account Info Summary Header -->
        <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-2xs flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-slate-100">
                <div>
                    <h3 class="text-sm font-black text-slate-900">{{ $user->name }}</h3>
                    <p class="text-xs text-slate-500 font-mono">{{ $user->email }}</p>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="text-[10px] uppercase font-mono font-bold px-2 py-0.5 rounded-full {{ $user->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-600 border border-red-200' }}">
                            {{ $user->status }}
                        </span>
                        <span class="text-[10px] text-slate-400">Created: {{ $user->created_at->format('M d, Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Quick Recovery Dispatch -->
            <div>
                <form action="{{ route('admin.users.sendReset', $user) }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                        <x-icon name="key-round" class="w-3.5 h-3.5 text-slate-500" />
                        <span>Send Password Reset Link</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Edit Form Card -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <form action="{{ route('admin.users.update', $user) }}" method="POST" x-data="{ showPass: false, showPassConfirm: false }">
                @csrf
                @method('PUT')

                <div class="p-6 sm:p-8 space-y-6">
                    
                    <!-- Section 1: Profile & Identity -->
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 mb-4 flex items-center gap-2">
                            <span>1. Account Profile Details</span>
                            <span class="h-px bg-slate-100 flex-1"></span>
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Full Name *</label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Corporate Email Address *</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Phone Number</label>
                                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+94 77 123 4567" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Linked Employee Profile</label>
                                <select name="employee_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                                    <option value="">-- No employee link --</option>
                                    @foreach($employees as $emp)
                                        <option value="{{ $emp->id }}" {{ (old('employee_id', $user->employee?->id) == $emp->id) ? 'selected' : '' }}>
                                            {{ $emp->employee_id }} - {{ $emp->full_name }} ({{ $emp->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Roles and Permissions -->
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 mb-4 flex items-center gap-2">
                            <span>2. Role Assignment & Account Status</span>
                            <span class="h-px bg-slate-100 flex-1"></span>
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">System Role *</label>
                                <select name="role" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                                    <option value="employee" {{ old('role', $user->role) === 'employee' ? 'selected' : '' }}>Employee (Standard Staff & Team Members)</option>
                                    <option value="staff" {{ old('role', $user->role) === 'staff' ? 'selected' : '' }}>Staff Supervisor (Read-only Attendance Audits)</option>
                                    <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Administrator (Full System & User Control)</option>
                                    @if(auth()->user()?->isSuperAdmin())
                                        <option value="super_admin" {{ old('role', $user->role) === 'super_admin' ? 'selected' : '' }}>Super Admin (Executive System & Finance Access)</option>
                                    @endif
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Account Status *</label>
                                <select name="status" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                                    <option value="active" {{ old('status', $user->status) === 'active' ? 'selected' : '' }}>🟢 Active (Login Permitted)</option>
                                    <option value="inactive" {{ old('status', $user->status) === 'inactive' ? 'selected' : '' }}>⚪ Inactive (Login Blocked)</option>
                                    <option value="suspended" {{ old('status', $user->status) === 'suspended' ? 'selected' : '' }}>🔴 Suspended (Barred from Access)</option>
                                </select>
                            </div>
                        </div>

                        @if($user->isSuperAdmin())
                            <div class="mt-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-[11px] text-rose-800 flex items-center gap-2">
                                <x-icon name="shield-alert" class="w-4 h-4 text-rose-600 shrink-0" />
                                <span><strong>Super Admin Protection:</strong> The system enforces that the last active Super Admin cannot be demoted or deactivated.</span>
                            </div>
                        @elseif($user->role === 'admin')
                            <div class="mt-3 p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 flex items-center gap-2">
                                <x-icon name="shield-alert" class="w-4 h-4 text-amber-600 shrink-0" />
                                <span><strong>Admin Lockout Safeguard:</strong> The system automatically enforces that at least one active administrator must remain active at all times.</span>
                            </div>
                        @endif
                    </div>

                    <!-- Section 3: Optional Password Reset -->
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-2">
                            <span>3. Override Password (Optional)</span>
                            <span class="h-px bg-slate-100 flex-1"></span>
                        </h3>
                        <p class="text-[11px] text-slate-500 mb-4">Leave both fields blank to keep the user's current password unchanged.</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">New Password</label>
                                <div class="relative">
                                    <input :type="showPass ? 'text' : 'password'" name="password" placeholder="Leave blank to keep unchanged..." class="w-full px-3.5 py-2.5 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs font-mono">
                                    <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                                        <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Confirm New Password</label>
                                <div class="relative">
                                    <input :type="showPassConfirm ? 'text' : 'password'" name="password_confirmation" placeholder="Retype new password..." class="w-full px-3.5 py-2.5 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs font-mono">
                                    <button type="button" @click="showPassConfirm = !showPassConfirm" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                                        <svg x-show="!showPassConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <svg x-show="showPassConfirm" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="p-6 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('admin.users.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-md shadow-red-500/20 transition-all">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
