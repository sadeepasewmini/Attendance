@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-8" x-data="{
    showCurrentEmailPass: false,
    showCurrentPass: false,
    showNewPass: false,
    showConfirmPass: false,
    newPasswordInput: '',
    confirmPasswordInput: ''
}">

    <!-- Page Header Bar -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <span>Account Center</span>
                <span>&bull;</span>
                <span class="text-[#E4262A] font-extrabold">{{ strtoupper(auth()->user()->role) }} PROFILE</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <x-icon name="user-cog" class="w-6 h-6 text-[#E4262A]" />
                <span>My Profile & Account Settings</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Manage your personal contact details, login credentials, and session security.
            </p>
        </div>

        <!-- Quick Section Links -->
        <div class="flex items-center gap-2">
            <a href="#personal-info" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                Personal Info
            </a>
            <a href="#change-email" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                Change Email
            </a>
            <a href="#change-password" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition-all shadow-xs">
                Change Password
            </a>
        </div>
    </div>

    <!-- Flash Status Messages -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center gap-3 text-emerald-800 text-xs font-bold shadow-xs">
            <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <x-icon name="check-circle-2" class="w-4 h-4" />
            </div>
            <div class="flex-1">
                <p>{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs shadow-xs space-y-1">
            <div class="flex items-center gap-2 font-bold text-red-900">
                <x-icon name="alert-triangle" class="w-4 h-4 text-red-600" />
                <span>Please correct the errors below before continuing:</span>
            </div>
            <ul class="list-disc list-inside pl-6 space-y-0.5 text-red-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- SECTION A: Personal Information & Profile Details -->
    <div id="personal-info" class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <x-icon name="user" class="w-4 h-4 text-[#E4262A]" />
                    <span>Section A: Personal Information</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Your personal identity and contact details across the organization.</p>
            </div>

            <!-- Read-Only Badges: Role and Account Status -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold border {{ $user->isAdmin() ? 'bg-red-50 text-[#E4262A] border-red-200' : ($user->isStaff() ? 'bg-slate-100 text-slate-700 border-slate-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200') }}">
                    <span class="w-2 h-2 rounded-full {{ $user->isAdmin() ? 'bg-[#E4262A]' : ($user->isStaff() ? 'bg-slate-700' : 'bg-emerald-500') }} animate-pulse"></span>
                    <span>Role: {{ strtoupper($user->role) }}</span>
                </span>

                @if($user->isProjectLeader() && !$user->isAdmin())
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-extrabold bg-purple-50 text-purple-700 border border-purple-200">
                        <x-icon name="shield" class="w-3.5 h-3.5" />
                        <span>Project Leader</span>
                    </span>
                @endif

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-50 text-slate-600 border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Status: {{ ucfirst($user->status ?? 'Active') }}</span>
                </span>
            </div>
        </div>

        <!-- Avatar & Identity Overview -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5 p-4 rounded-xl bg-slate-50/70 border border-slate-100">
            <div class="flex items-center gap-4">
                <div class="relative shrink-0">
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-2xl object-cover ring-2 ring-slate-200 shadow-sm">
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900">{{ $user->name }}</h3>
                    <p class="text-xs text-slate-500 font-mono mt-0.5">{{ $user->email }}</p>
                    @if($employee)
                        <div class="flex items-center gap-2 mt-1 text-[11px] text-slate-600">
                            <span class="font-bold text-[#E4262A]">{{ $employee->job_position }}</span>
                            <span>&bull;</span>
                            <span class="font-mono text-slate-400">ID: {{ $employee->employee_id }}</span>
                        </div>
                    @endif
                </div>
            </div>

            @if($user->avatar && file_exists(public_path('uploads/' . $user->avatar)))
                <form action="{{ route('profile.removePhoto') }}" method="POST" onsubmit="return confirm('Remove custom photo and restore initials avatar?');">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl border border-red-200 hover:bg-red-50 text-red-600 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer">
                        <x-icon name="trash-2" class="w-3.5 h-3.5" />
                        <span>Remove Photo</span>
                    </button>
                </form>
            @endif
        </div>

        <!-- Personal Info Form -->
        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Full Name -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Full Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('name') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-xs font-semibold text-slate-900 focus:ring-2 focus:ring-[#E4262A] outline-none transition-all">
                    @error('name')
                        <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Phone Number -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Phone Number
                    </label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone ?? $employee?->phone) }}" placeholder="+94 77 000 0000"
                           class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('phone') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-xs font-semibold text-slate-900 focus:ring-2 focus:ring-[#E4262A] outline-none transition-all">
                    @error('phone')
                        <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Read-Only Email Display -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5 flex items-center justify-between">
                        <span>Account Email (Username)</span>
                        <a href="#change-email" class="text-[#E4262A] font-bold lowercase text-[11px] hover:underline">change below &darr;</a>
                    </label>
                    <input type="text" value="{{ $user->email }}" readonly disabled
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-xs font-mono text-slate-600 cursor-not-allowed">
                    <p class="text-[11px] text-slate-400 mt-1">To update your login email, verify your current password in Section B.</p>
                </div>

                <!-- Read-Only Role & Authorization Tier -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">
                        Role & Access Permissions
                    </label>
                    <input type="text" value="{{ ucfirst($user->role) }} Tier (System Enforced)" readonly disabled
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-xs font-bold text-slate-600 cursor-not-allowed">
                    <p class="text-[11px] text-slate-400 mt-1">Account role and permissions can only be modified by system administrators.</p>
                </div>

                @if($employee)
                    <!-- Residential Address (for Employees) -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                            Residential Address
                        </label>
                        <input type="text" name="address" value="{{ old('address', $employee->address) }}" placeholder="Street, City, Postal Code"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-900 focus:ring-2 focus:ring-[#E4262A] outline-none transition-all">
                    </div>
                @endif

                <!-- Upload New Profile Photo -->
                <div class="sm:col-span-2 pt-2 border-t border-slate-100">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Update Profile Photo
                    </label>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/jpg,image/webp"
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                    <p class="text-[11px] text-slate-400 mt-1">Supported formats: JPEG, PNG, JPG, WEBP. Max size: 2MB.</p>
                    @error('avatar')
                        <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold shadow-md shadow-red-500/20 transition-all cursor-pointer">
                    Save Personal Information
                </button>
            </div>
        </form>
    </div>

    <!-- SECTION B: Change Email Address -->
    <div id="change-email" class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs space-y-6">
        <div class="border-b border-slate-100 pb-5">
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <x-icon name="mail" class="w-4 h-4 text-[#E4262A]" />
                <span>Section B: Change Email Address</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Update your account email address. For your security, this requires current password confirmation and dispatches alert notifications.
            </p>
        </div>

        <!-- Security Warning Box -->
        <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200 text-amber-900 text-xs flex items-start gap-3">
            <x-icon name="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
            <div class="space-y-1">
                <p class="font-bold">Important Account Notice</p>
                <p class="text-amber-800 leading-relaxed text-[11px]">
                    Changing your email address will update your login credentials. A security confirmation will be sent to your registered email address (<span class="font-mono font-bold">{{ $user->email }}</span>).
                </p>
            </div>
        </div>

        <form action="{{ route('profile.email.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Current Password Confirmation -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Current Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showCurrentEmailPass ? 'text' : 'password'" name="current_password" required
                               placeholder="Enter your current password to authorize this change"
                               class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->updateEmail->has('current_password') || $errors->has('current_password') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-xs font-mono text-slate-900 focus:ring-2 focus:ring-[#E4262A] outline-none pr-10 transition-all">
                        <button type="button" @click="showCurrentEmailPass = !showCurrentEmailPass" 
                                class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <span x-show="!showCurrentEmailPass"><x-icon name="eye" class="w-4 h-4" /></span>
                            <span x-show="showCurrentEmailPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- New Email Address -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        New Email Address <span class="text-red-500">*</span>
                    </label>
                    <input type="email" name="new_email" value="{{ old('new_email', old('email')) }}" required placeholder="new.email@attendance.com"
                           class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-xs font-mono text-slate-900 focus:ring-2 focus:ring-[#E4262A] outline-none transition-all">
                    @error('email')
                        <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Confirm New Email Address -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Confirm New Email Address <span class="text-red-500">*</span>
                    </label>
                    <input type="email" name="new_email_confirmation" value="{{ old('new_email_confirmation', old('email_confirmation')) }}" required placeholder="Re-enter new email address"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono text-slate-900 focus:ring-2 focus:ring-[#E4262A] outline-none transition-all">
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="submit" 
                        onclick="return confirm('Are you sure you want to change your account email address? You will need to use the new email address for future logins.');"
                        class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                    Update Email Address
                </button>
            </div>
        </form>
    </div>

    <!-- SECTION C: Change Password & Session Security -->
    <div id="change-password" class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs space-y-6">
        <div class="border-b border-slate-100 pb-5">
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <x-icon name="key-round" class="w-4 h-4 text-[#E4262A]" />
                <span>Section C: Change Password & Session Security</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Set a strong password to safeguard your account. Changing your password automatically invalidates all other active login sessions.
            </p>
        </div>

        <!-- Security Session Feature Banner -->
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-slate-200 text-slate-700 flex items-center justify-center shrink-0">
                <x-icon name="shield-check" class="w-4 h-4" />
            </div>
            <div class="text-xs space-y-1">
                <p class="font-bold text-slate-900">Session Revocation Protocol</p>
                <p class="text-slate-600 leading-relaxed text-[11px]">
                    When you update your password, all other existing login sessions on any devices or browsers will be immediately invalidated and signed out. Your current session will remain active.
                </p>
            </div>
        </div>

        <form action="{{ route('profile.password.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <!-- Current Password -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Current Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showCurrentPass ? 'text' : 'password'" name="current_password" required placeholder="••••••••••••"
                               class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->updatePassword->has('current_password') || $errors->has('current_password') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-xs font-mono text-slate-900 focus:ring-2 focus:ring-[#E4262A] outline-none pr-10 transition-all">
                        <button type="button" @click="showCurrentPass = !showCurrentPass" 
                                class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <span x-show="!showCurrentPass"><x-icon name="eye" class="w-4 h-4" /></span>
                            <span x-show="showCurrentPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- New Password -->
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                            New Password <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input :type="showNewPass ? 'text' : 'password'" name="new_password" x-model="newPasswordInput" required placeholder="Minimum 12 characters"
                                   class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->updatePassword->has('password') || $errors->has('password') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-xs font-mono text-slate-900 focus:ring-2 focus:ring-[#E4262A] outline-none pr-10 transition-all">
                            <button type="button" @click="showNewPass = !showNewPass" 
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <span x-show="!showNewPass"><x-icon name="eye" class="w-4 h-4" /></span>
                                <span x-show="showNewPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm New Password -->
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                            Confirm New Password <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input :type="showConfirmPass ? 'text' : 'password'" name="new_password_confirmation" x-model="confirmPasswordInput" required placeholder="Re-enter new password"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono text-slate-900 focus:ring-2 focus:ring-[#E4262A] outline-none pr-10 transition-all">
                            <button type="button" @click="showConfirmPass = !showConfirmPass" 
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <span x-show="!showConfirmPass"><x-icon name="eye" class="w-4 h-4" /></span>
                                <span x-show="showConfirmPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Password Requirements Checklist -->
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 text-[11px] space-y-1.5">
                    <span class="font-bold text-slate-700 block">Password Security Standards:</span>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div class="flex items-center gap-1.5" :class="newPasswordInput.length >= 12 ? 'text-emerald-600 font-bold' : 'text-slate-500'">
                            <x-icon name="check" class="w-3.5 h-3.5" />
                            <span>At least 12 characters</span>
                        </div>
                        <div class="flex items-center gap-1.5" :class="/[a-zA-Z]/.test(newPasswordInput) && /[0-9]/.test(newPasswordInput) ? 'text-emerald-600 font-bold' : 'text-slate-500'">
                            <x-icon name="check" class="w-3.5 h-3.5" />
                            <span>Letters and numbers</span>
                        </div>
                        <div class="flex items-center gap-1.5" :class="newPasswordInput.length > 0 && newPasswordInput === confirmPasswordInput ? 'text-emerald-600 font-bold' : 'text-slate-500'">
                            <x-icon name="check" class="w-3.5 h-3.5" />
                            <span>Passwords match</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="submit" 
                        onclick="return confirm('Update your password now? All other device sessions will be signed out.');"
                        class="px-5 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold shadow-md shadow-red-500/20 transition-all cursor-pointer">
                    Change Password & Sign Out Other Sessions
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
