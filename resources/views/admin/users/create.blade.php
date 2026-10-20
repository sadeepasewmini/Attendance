<x-app-layout>
    <x-slot name="header">Create User Account</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        
        <!-- Top Back Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.users.index') }}" class="p-2 bg-white rounded-xl border border-slate-200 text-slate-500 hover:text-slate-900 shadow-2xs hover:bg-slate-50 transition-colors">
                    <x-icon name="arrow-left" class="w-4 h-4" />
                </a>
                <div>
                    <h2 class="text-xl font-black text-slate-900 tracking-tight font-display">Provision New User Account</h2>
                    <p class="text-xs text-slate-500">Create an authenticated corporate user account with immediate access credentials.</p>
                </div>
            </div>
            <a href="{{ route('admin.users.index') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                Cancel
            </a>
        </div>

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

        <!-- Creation Form Card -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <form action="{{ route('admin.users.store') }}" method="POST" x-data="{ showPass: false, showPassConfirm: false }">
                @csrf

                <div class="p-6 sm:p-8 space-y-6">
                    
                    <!-- Section 1: Account Identity -->
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 mb-4 flex items-center gap-2">
                            <span>1. Account Identity & Credentials</span>
                            <span class="h-px bg-slate-100 flex-1"></span>
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Full Name *</label>
                                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Ruwan Jayasinghe" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Corporate Email Address *</label>
                                <input type="email" name="email" value="{{ old('email') }}" required placeholder="e.g. ruwan@inscript.lk" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Phone Number (Optional)</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" placeholder="e.g. +94 77 123 4567" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Link to Existing Employee</label>
                                <select name="employee_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                                    <option value="">-- No employee link (Stand-alone User) --</option>
                                    @foreach($employees as $emp)
                                        <option value="{{ $emp->id }}" {{ old('employee_id') == $emp->id ? 'selected' : '' }}>
                                            {{ $emp->employee_id }} - {{ $emp->full_name }} ({{ $emp->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Roles and Access Permissions -->
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 mb-4 flex items-center gap-2">
                            <span>2. Role Assignment & Account Status</span>
                            <span class="h-px bg-slate-100 flex-1"></span>
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">System Role *</label>
                                <select name="role" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                                    <option value="employee" {{ old('role', 'employee') === 'employee' ? 'selected' : '' }}>Employee (Standard Staff & Team Members)</option>
                                    <option value="staff" {{ old('role') === 'staff' ? 'selected' : '' }}>Staff Supervisor (Read-only Attendance Audits)</option>
                                    <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Administrator (Full System & User Control)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Initial Account Status *</label>
                                <select name="status" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs">
                                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>🟢 Active (Login Enabled)</option>
                                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>⚪ Inactive (Login Disabled)</option>
                                    <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>🔴 Suspended (Barred from Access)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Password Configuration -->
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 mb-4 flex items-center gap-2">
                            <span>3. Initial Security Password (Minimum 12 Characters)</span>
                            <span class="h-px bg-slate-100 flex-1"></span>
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Initial Password *</label>
                                <div class="relative">
                                    <input :type="showPass ? 'text' : 'password'" name="password" required placeholder="Minimum 12 characters..." class="w-full px-3.5 py-2.5 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs font-mono">
                                    <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                                        <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Confirm Initial Password *</label>
                                <div class="relative">
                                    <input :type="showPassConfirm ? 'text' : 'password'" name="password_confirmation" required placeholder="Retype password..." class="w-full px-3.5 py-2.5 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] shadow-2xs font-mono">
                                    <button type="button" @click="showPassConfirm = !showPassConfirm" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                                        <svg x-show="!showPassConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <svg x-show="showPassConfirm" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600 flex items-start gap-2.5">
                            <x-icon name="shield-alert" class="w-4 h-4 text-slate-500 shrink-0 mt-0.5" />
                            <span>Password must be at least 12 characters with letters and numbers. Admin-created user accounts are automatically marked verified in the system directory.</span>
                        </div>
                    </div>

                </div>

                <div class="p-6 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('admin.users.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-md shadow-red-500/20 transition-all">
                        Create User Account
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
