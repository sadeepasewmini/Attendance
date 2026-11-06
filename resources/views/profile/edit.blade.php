@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
    showCurrentEmailPass: false,
    showCurrentPass: false,
    showNewPass: false,
    showConfirmPass: false,
    newPasswordInput: '',
    confirmPasswordInput: '',
    otpStep: {{ (session('otp_step') || session('password_otp_pending')) && !session('status') ? 'true' : 'false' }},
    expiresIn: {{ max(0, (session('password_otp_expires_at', 0) - time())) }},
    resendCooldown: 60,
    timer: null,
    resendTimer: null,
    otpValue: '',
    init() {
        if (this.otpStep && this.expiresIn > 0) {
            this.startTimers();
        }
    },
    startTimers() {
        if (this.timer) clearInterval(this.timer);
        this.timer = setInterval(() => {
            if (this.expiresIn > 0) {
                this.expiresIn--;
            } else {
                clearInterval(this.timer);
            }
        }, 1000);

        if (this.resendTimer) clearInterval(this.resendTimer);
        this.resendTimer = setInterval(() => {
            if (this.resendCooldown > 0) {
                this.resendCooldown--;
            } else {
                clearInterval(this.resendTimer);
            }
        }, 1000);
    },
    formatTime(seconds) {
        const m = Math.floor(seconds / 60);
        const s = seconds % 60;
        return `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
    }
}">
    <x-page-banner
        title="My Profile & Account Settings"
        subtitle="Manage your personal contact details, login credentials, and session security."
        icon="user-cog"
        badge="Account Center • {{ strtoupper(auth()->user()->role) }} PROFILE"
    >
        <x-slot:actions>
            <div class="flex flex-col xs:flex-row items-stretch xs:items-center gap-2 w-full sm:w-auto">
                <a href="#personal-info" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all text-center min-h-[42px] sm:min-h-0 shrink-0">
                    <x-icon name="user" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span>Personal Info</span>
                </a>
                <a href="#change-email" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all text-center min-h-[42px] sm:min-h-0 shrink-0">
                    <x-icon name="mail" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span>Change Email</span>
                </a>
                <a href="#change-password" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all border border-white/80 cursor-pointer text-center min-h-[42px] sm:min-h-0 shrink-0">
                    <x-icon name="key-round" class="w-3.5 h-3.5 text-[#E4262A] shrink-0" />
                    <span>Change Password</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- Flash Status Messages -->
    @if(session('success'))
        <div class="p-3.5 sm:p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center gap-3 text-emerald-800 text-xs font-bold shadow-xs">
            <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <x-icon name="check-circle-2" class="w-4 h-4" />
            </div>
            <div class="flex-1 min-w-0">
                <p class="break-words">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 sm:p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs shadow-xs space-y-1">
            <div class="flex items-center gap-2 font-bold text-red-900">
                <x-icon name="alert-triangle" class="w-4 h-4 text-red-600 shrink-0" />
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
    <div id="personal-info" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 p-4 sm:p-6 lg:p-8 shadow-xs space-y-5 sm:space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-5 min-w-0">
            <div class="min-w-0">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <x-icon name="user" class="w-4 h-4 text-[#E4262A] shrink-0" />
                    <span>Section A: Personal Information</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Your personal identity and contact details across the organization.</p>
            </div>

            <!-- Read-Only Badges: Role and Account Status -->
            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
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
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-50/70 border border-slate-100 min-w-0">
            <div class="flex flex-col xs:flex-row items-center xs:items-start text-center xs:text-left gap-3.5 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-2xl object-cover ring-2 ring-slate-200 shadow-sm">
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-black text-slate-900 break-words">{{ $user->name }}</h3>
                    <p class="text-xs text-slate-500 font-mono mt-0.5 break-all">{{ $user->email }}</p>
                    @if($employee)
                        <div class="flex flex-wrap items-center justify-center xs:justify-start gap-2 mt-1 text-[11px] text-slate-600">
                            <span class="font-bold text-[#E4262A]">{{ $employee->job_position }}</span>
                            <span>&bull;</span>
                            <span class="font-mono text-slate-400">ID: {{ $employee->employee_id }}</span>
                        </div>
                    @endif
                </div>
            </div>

            @if($user->avatar && file_exists(public_path('uploads/' . $user->avatar)))
                <form action="{{ route('profile.removePhoto') }}" method="POST" onsubmit="return confirm('Remove custom photo and restore initials avatar?');" class="w-full sm:w-auto self-center sm:self-auto">
                    @csrf
                    <button type="submit" class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-xl border border-red-200 hover:bg-red-50 text-red-600 text-xs font-bold transition-all flex items-center justify-center gap-1.5 cursor-pointer min-h-[42px] sm:min-h-0">
                        <x-icon name="trash-2" class="w-3.5 h-3.5 text-red-500 shrink-0" />
                        <span>Remove Photo</span>
                    </button>
                </form>
            @endif
        </div>

        <!-- Personal Info Form -->
        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                <!-- Full Name -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Full Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl border {{ $errors->has('name') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-sm sm:text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] sm:min-h-0 transition-all">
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
                           class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl border {{ $errors->has('phone') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-sm sm:text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] sm:min-h-0 transition-all">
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
                           class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-sm sm:text-xs font-mono text-slate-600 cursor-not-allowed min-h-[44px] sm:min-h-0">
                    <p class="text-[11px] text-slate-400 mt-1">To update your login email, verify your current password in Section B.</p>
                </div>

                <!-- Read-Only Role & Authorization Tier -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">
                        Role & Access Permissions
                    </label>
                    <input type="text" value="{{ ucfirst($user->role) }} Tier (System Enforced)" readonly disabled
                           class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-sm sm:text-xs font-bold text-slate-600 cursor-not-allowed min-h-[44px] sm:min-h-0">
                    <p class="text-[11px] text-slate-400 mt-1">Account role and permissions can only be modified by system administrators.</p>
                </div>

                @if($employee)
                    <!-- Residential Address (for Employees) -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                            Residential Address
                        </label>
                        <input type="text" name="address" value="{{ old('address', $employee->address) }}" placeholder="Street, City, Postal Code"
                               class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl border border-slate-200 text-sm sm:text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] sm:min-h-0 transition-all">
                    </div>
                @endif

                <!-- Upload New Profile Photo -->
                <div class="sm:col-span-2 pt-3 border-t border-slate-100">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Update Profile Photo
                    </label>
                    <div class="relative rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 sm:p-4 hover:border-slate-300 transition-colors">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-600 flex items-center justify-center shrink-0 shadow-xs">
                                    <x-icon name="camera" class="w-5 h-5 text-slate-500" />
                                </div>
                                <div class="min-w-0">
                                    <span class="block text-xs font-bold text-slate-800">Select Image File</span>
                                    <p class="text-[11px] text-slate-400">JPEG, PNG, JPG, or WEBP up to 2MB</p>
                                </div>
                            </div>
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/jpg,image/webp"
                                   class="w-full sm:w-auto text-xs text-slate-500 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-white file:text-slate-700 file:shadow-xs hover:file:bg-slate-100 cursor-pointer min-h-[42px] sm:min-h-0">
                        </div>
                    </div>
                    @error('avatar')
                        <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="submit" class="w-full sm:w-auto px-6 py-3 sm:py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-black shadow-md shadow-red-500/20 transition-all cursor-pointer min-h-[44px] sm:min-h-0 text-center flex items-center justify-center gap-1.5">
                    <x-icon name="save" class="w-4 h-4 text-white" />
                    <span>Save Personal Information</span>
                </button>
            </div>
        </form>
    </div>

    <!-- SECTION B: Change Email Address -->
    <div id="change-email" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 p-4 sm:p-6 lg:p-8 shadow-xs space-y-5 sm:space-y-6">
        <div class="border-b border-slate-100 pb-5 min-w-0">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <x-icon name="mail" class="w-4 h-4 text-[#E4262A] shrink-0" />
                <span>Section B: Change Email Address</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Update your account email address. For your security, this requires current password confirmation and dispatches alert notifications.
            </p>
        </div>

        <!-- Security Warning Box -->
        <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-amber-50/70 border border-amber-200 text-amber-900 text-xs flex items-start gap-3">
            <x-icon name="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
            <div class="space-y-1 min-w-0 flex-1">
                <p class="font-bold">Important Account Notice</p>
                <p class="text-amber-800 leading-relaxed text-[11px] break-words">
                    Changing your email address will update your login credentials. A security confirmation will be sent to your registered email address (<span class="font-mono font-bold">{{ $user->email }}</span>).
                </p>
            </div>
        </div>

        <form action="{{ route('profile.email.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                <!-- Current Password Confirmation -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Current Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showCurrentEmailPass ? 'text' : 'password'" name="current_password" required
                               placeholder="Enter your current password to authorize this change"
                               class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl border {{ $errors->updateEmail->has('current_password') || $errors->has('current_password') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] pr-10 min-h-[44px] sm:min-h-0 transition-all">
                        <button type="button" @click="showCurrentEmailPass = !showCurrentEmailPass" 
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 cursor-pointer">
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
                           class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] sm:min-h-0 transition-all">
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
                           class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl border border-slate-200 text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] sm:min-h-0 transition-all">
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="submit" 
                        onclick="return confirm('Are you sure you want to change your account email address? You will need to use the new email address for future logins.');"
                        class="w-full sm:w-auto px-6 py-3 sm:py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold shadow-xs transition-all cursor-pointer text-center min-h-[44px] sm:min-h-0 flex items-center justify-center gap-1.5">
                    <x-icon name="mail-check" class="w-4 h-4 text-white" />
                    <span>Update Email Address</span>
                </button>
            </div>
        </form>
    </div>

    <!-- SECTION C: Change Password & Session Security -->
    <div id="change-password" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 p-4 sm:p-6 lg:p-8 shadow-xs space-y-5 sm:space-y-6">
        <div class="border-b border-slate-100 pb-5 min-w-0">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <x-icon name="key-round" class="w-4 h-4 text-[#E4262A] shrink-0" />
                <span>Section C: Change Password & Session Security</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Set a strong password to safeguard your account. Changing your password automatically invalidates all other active login sessions.
            </p>
        </div>

        <!-- Security Session Feature Banner -->
        <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-slate-200 text-slate-700 flex items-center justify-center shrink-0">
                <x-icon name="shield-check" class="w-4 h-4" />
            </div>
            <div class="text-xs space-y-1 min-w-0 flex-1">
                <p class="font-bold text-slate-900">Session Revocation Protocol</p>
                <p class="text-slate-600 leading-relaxed text-[11px] break-words">
                    When you update your password, all other existing login sessions on any devices or browsers will be immediately invalidated and signed out. Your current session will remain active.
                </p>
            </div>
        </div>

        <!-- Step 1: Change Password Form (Visible when OTP not yet issued or cancelled) -->
        <div x-show="!otpStep" class="space-y-4">
            <form action="{{ route('profile.password.sendOtp') }}" method="POST" class="space-y-4">
                @csrf

                <div class="space-y-4">
                    <!-- Current Password -->
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                            Current Password <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input :type="showCurrentPass ? 'text' : 'password'" name="current_password" required placeholder="••••••••••••"
                                   class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl border {{ $errors->updatePassword->has('current_password') || $errors->has('current_password') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] pr-10 min-h-[44px] sm:min-h-0 transition-all">
                            <button type="button" @click="showCurrentPass = !showCurrentPass" 
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 cursor-pointer">
                                <span x-show="!showCurrentPass"><x-icon name="eye" class="w-4 h-4" /></span>
                                <span x-show="showCurrentPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <!-- New Password -->
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                                New Password <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input :type="showNewPass ? 'text' : 'password'" name="password" x-model="newPasswordInput" required placeholder="Minimum 12 characters"
                                       class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl border {{ $errors->updatePassword->has('password') || $errors->has('password') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] pr-10 min-h-[44px] sm:min-h-0 transition-all">
                                <button type="button" @click="showNewPass = !showNewPass" 
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 cursor-pointer">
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
                                <input :type="showConfirmPass ? 'text' : 'password'" name="password_confirmation" x-model="confirmPasswordInput" required placeholder="Re-enter new password"
                                       class="w-full px-3.5 py-3 sm:py-2.5 rounded-xl border border-slate-200 text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] pr-10 min-h-[44px] sm:min-h-0 transition-all">
                                <button type="button" @click="showConfirmPass = !showConfirmPass" 
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <span x-show="!showConfirmPass"><x-icon name="eye" class="w-4 h-4" /></span>
                                    <span x-show="showConfirmPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Password Requirements Checklist -->
                    <div class="p-3 sm:p-3.5 rounded-xl bg-slate-50 border border-slate-100 text-[11px] space-y-1.5">
                        <span class="font-bold text-slate-700 block">Password Security Standards:</span>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <div class="flex items-center gap-1.5" :class="newPasswordInput.length >= 12 ? 'text-emerald-600 font-bold' : 'text-slate-500'">
                                <x-icon name="check" class="w-3.5 h-3.5 shrink-0" />
                                <span>At least 12 characters</span>
                            </div>
                            <div class="flex items-center gap-1.5" :class="/[a-zA-Z]/.test(newPasswordInput) && /[0-9]/.test(newPasswordInput) ? 'text-emerald-600 font-bold' : 'text-slate-500'">
                                <x-icon name="check" class="w-3.5 h-3.5 shrink-0" />
                                <span>Letters and numbers</span>
                            </div>
                            <div class="flex items-center gap-1.5" :class="newPasswordInput.length > 0 && newPasswordInput === confirmPasswordInput ? 'text-emerald-600 font-bold' : 'text-slate-500'">
                                <x-icon name="check" class="w-3.5 h-3.5 shrink-0" />
                                <span>Passwords match</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="text-[11px] text-slate-500 flex items-center gap-1.5">
                        <x-icon name="mail" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                        <span>A 6-digit OTP will be sent to your registered email for verification.</span>
                    </div>
                    <button type="submit" 
                            class="w-full sm:w-auto px-6 py-3 sm:py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-black shadow-md shadow-red-500/20 transition-all cursor-pointer min-h-[44px] sm:min-h-0 text-center flex items-center justify-center gap-2">
                        <x-icon name="mail" class="w-4 h-4 text-white" />
                        <span>Send OTP to Email &bull; Change Password & Sign Out Other Sessions</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Step 2 & 3: Dedicated OTP Verification Section (Visible when OTP pending) -->
        <div x-show="otpStep" x-cloak class="space-y-4">
            <div class="p-4 sm:p-5 rounded-2xl bg-amber-50/70 border border-amber-200/90 space-y-3">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                        <x-icon name="mail" class="w-5 h-5 text-amber-700" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
                            <h3 class="text-xs sm:text-sm font-black text-slate-900 tracking-tight flex items-center gap-1.5">
                                <span>Two-Factor Email OTP Verification</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-200/70 text-amber-900">Pending</span>
                            </h3>
                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-amber-200 text-slate-700 text-[11px] font-bold shadow-2xs self-start sm:self-auto">
                                <x-icon name="clock" class="w-3.5 h-3.5 text-amber-600" />
                                <span>Expires in:</span>
                                <span class="font-mono font-black text-red-600" x-text="formatTime(expiresIn)">05:00</span>
                            </div>
                        </div>
                        <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                            A verification code has been sent to your registered email address 
                            <strong class="text-slate-900 font-mono">{{ session('masked_email', session('password_otp_masked_email', auth()->user()->email)) }}</strong>.
                            Please enter the 6-digit code below to finalize your password update.
                        </p>
                    </div>
                </div>
            </div>

            @if(session('error'))
                <div class="p-3.5 sm:p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold flex items-center gap-2">
                    <x-icon name="alert-triangle" class="w-4 h-4 text-red-500 shrink-0" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(app()->isLocal() && session('dev_otp_code'))
                <div class="p-3 sm:p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs flex flex-col xs:flex-row xs:items-center justify-between gap-2.5 shadow-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <x-icon name="code" class="w-4 h-4 text-blue-600 shrink-0" />
                        <span class="break-words"><strong>Local Testing Code:</strong> Your 6-digit OTP is <strong class="font-mono text-sm text-[#E4262A] tracking-wider">{{ session('dev_otp_code') }}</strong></span>
                    </div>
                    <button type="button" @click="otpValue = '{{ session('dev_otp_code') }}'" class="self-start xs:self-auto px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors shrink-0 cursor-pointer">
                        Click to Auto-fill
                    </button>
                </div>
            @endif

            <form action="{{ route('profile.password.verifyOtp') }}" method="POST" class="space-y-4">
                @csrf
                <div class="py-2">
                    <label for="profile-otp-input" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2 text-center">
                        6-Digit Verification Code <span class="text-red-500">*</span>
                    </label>
                    <div class="max-w-xs mx-auto">
                        <input id="profile-otp-input" type="text" name="otp" x-model="otpValue" maxlength="6" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" autofocus placeholder="••••••"
                               class="w-full text-center px-4 py-3 sm:py-2.5 rounded-xl border {{ $errors->has('otp') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-300' }} text-2xl font-mono font-black tracking-[0.5em] text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[50px] transition-all">
                    </div>
                    @error('otp')
                        <p class="text-[11px] text-red-600 font-bold text-center mt-2">{{ $message }}</p>
                    @enderror
                    <p class="text-[11px] text-slate-400 text-center mt-2">
                        Code expires in 5 minutes &bull; Maximum 5 incorrect attempts allowed.
                    </p>
                </div>

                <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <button type="submit" :disabled="otpValue.length < 6 || expiresIn <= 0"
                            class="w-full sm:w-auto px-8 py-3.5 sm:py-3 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-black shadow-md shadow-red-500/20 transition-all cursor-pointer min-h-[46px] sm:min-h-0 text-center flex items-center justify-center gap-2">
                        <x-icon name="shield-check" class="w-4 h-4 text-white" />
                        <span>Verify OTP & Update Password</span>
                    </button>
                </div>
            </form>

            <!-- OTP Resend & Cancel Controls -->
            <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <form action="{{ route('profile.password.resendOtp') }}" method="POST">
                    @csrf
                    <button type="submit" :disabled="resendCooldown > 0"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-[#E4262A] disabled:text-slate-400 disabled:cursor-not-allowed transition-colors">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        <span>Resend Verification Code</span>
                        <span x-show="resendCooldown > 0" x-text="'(' + resendCooldown + 's cooldown)'" class="font-mono text-slate-400"></span>
                    </button>
                </form>

                <form action="{{ route('profile.password.cancelOtp') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-red-600 transition-colors">
                        <x-icon name="x" class="w-3.5 h-3.5" />
                        <span>Cancel & Re-enter Password</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
