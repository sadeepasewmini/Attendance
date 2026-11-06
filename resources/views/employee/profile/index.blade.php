<x-app-layout>
    <x-slot name="header">My Profile & Security Settings</x-slot>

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
            title="My Profile & Security Settings"
            subtitle="{{ $employee->full_name }} &bull; {{ $employee->job_position }} &bull; ID: {{ $employee->employee_id }}"
            icon="user"
            badge="Personal Portal"
            badge-icon="shield-check"
        >
            <x-slot:actions>
                <div class="flex flex-col xs:flex-row items-stretch xs:items-center gap-2 w-full sm:w-auto">
                    <a href="{{ route('profile.edit') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all min-h-[42px] sm:min-h-0 text-center shrink-0">
                        <x-icon name="user-cog" class="w-3.5 h-3.5 text-white shrink-0" />
                        <span>Account Center</span>
                    </a>
                    <a href="{{ route('employee.dashboard') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all border border-white/80 cursor-pointer min-h-[42px] sm:min-h-0 text-center shrink-0">
                        <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#E4262A] shrink-0" />
                        <span>Dashboard</span>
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

        @if(session('info'))
            <div class="p-3.5 sm:p-4 rounded-2xl bg-blue-50 border border-blue-200 flex items-center gap-3 text-blue-800 text-xs font-bold shadow-xs">
                <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                    <x-icon name="info" class="w-4 h-4" />
                </div>
                <div class="flex-1 min-w-0">
                    <p class="break-words">{{ session('info') }}</p>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="p-3.5 sm:p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold shadow-xs flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <x-icon name="alert-triangle" class="w-4 h-4" />
                </div>
                <div class="flex-1 min-w-0">
                    <p class="break-words">{{ session('error') }}</p>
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

        <!-- Profile Overview Card -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 lg:p-8 shadow-xs">
            <!-- Top Identity & Avatar Section -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-6 border-b border-slate-100 min-w-0">
                <div class="flex flex-col xs:flex-row items-center xs:items-start text-center xs:text-left gap-3.5 sm:gap-5 min-w-0">
                    <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-slate-100 shadow-md shrink-0">
                    <div class="min-w-0">
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight break-words">{{ $employee->full_name }}</h2>
                        <p class="text-xs sm:text-sm font-semibold text-emerald-600 mt-0.5 truncate">{{ $employee->job_position }}</p>
                        <div class="flex flex-wrap items-center justify-center xs:justify-start gap-2 sm:gap-3 text-xs text-slate-400 mt-1 font-mono">
                            <span>ID: {{ $employee->employee_id }}</span>
                            <span>&bull;</span>
                            <span>Joined: {{ $employee->joining_date->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>

                @if($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo)))
                    <form action="{{ route('employee.profile.removePhoto') }}" method="POST" onsubmit="return confirm('Remove your profile photo and revert to initials avatar?');" class="w-full sm:w-auto self-center sm:self-auto">
                        @csrf
                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold transition-all cursor-pointer min-h-[42px] sm:min-h-0">
                            <x-icon name="trash-2" class="w-4 h-4 text-rose-500 shrink-0" />
                            <span>Remove Photo</span>
                        </button>
                    </form>
                @endif
            </div>

            <!-- Summary Meta Cards (Single Column on Mobile, 2 Columns on Tablet/Desktop) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 text-xs">
                <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-100 min-w-0 flex flex-col justify-between">
                    <div>
                        <span class="text-slate-400 block font-semibold mb-1 text-[11px] uppercase tracking-wider">Email (Account Username)</span>
                        <span class="font-bold text-slate-900 text-xs sm:text-sm font-mono break-all">{{ $employee->email }}</span>
                    </div>
                    <div class="mt-2.5 pt-2 border-t border-slate-200/60 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">Login email address</span>
                        <a href="#change-email" class="text-[11px] font-bold text-[#E4262A] hover:underline flex items-center gap-1">
                            <x-icon name="edit-3" class="w-3 h-3" />
                            <span>Change Email</span>
                        </a>
                    </div>
                </div>

                <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-100 min-w-0 flex flex-col justify-between">
                    <div>
                        <span class="text-slate-400 block font-semibold mb-1 text-[11px] uppercase tracking-wider">Assigned Working Shift</span>
                        <span class="font-bold text-slate-900 text-xs sm:text-sm break-words">
                            {{ $employee->shift?->type === 'night' ? '🌙' : '🌞' }} {{ $employee->shift->name ?? 'Unassigned' }}
                        </span>
                    </div>
                    <div class="mt-2.5 pt-2 border-t border-slate-200/60 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">Shift schedule</span>
                        <a href="#change-password" class="text-[11px] font-bold text-[#E4262A] hover:underline flex items-center gap-1">
                            <x-icon name="key-round" class="w-3 h-3" />
                            <span>Change Password</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 1: Contact Details & Profile Photo -->
        <div id="contact-details" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 lg:p-8 shadow-xs space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="flex items-center gap-2 text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-900">
                    <x-icon name="user" class="w-4 h-4 text-[#E4262A]" />
                    <span>Personal Details & Profile Photo</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Update your profile avatar and primary contact information.
                </p>
            </div>

            <form action="{{ route('employee.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <!-- Profile Photo Upload -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Profile Photo</label>
                    <div class="relative rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 sm:p-4 hover:border-slate-300 transition-colors">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-600 flex items-center justify-center shrink-0 shadow-xs">
                                    <x-icon name="image" class="w-5 h-5 text-slate-500" />
                                </div>
                                <div class="min-w-0">
                                    <label class="block text-xs font-extrabold text-slate-700">Change Photo</label>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Upload a JPG, PNG, or WEBP image up to 2MB</p>
                                </div>
                            </div>
                            <input type="file" name="profile_photo" accept="image/*" 
                                   class="w-full sm:w-auto text-xs text-slate-500 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-white file:text-slate-700 file:shadow-xs hover:file:bg-slate-100 cursor-pointer min-h-[42px] sm:min-h-0">
                        </div>
                    </div>
                    @error('profile_photo')
                        <p class="text-[11px] text-red-600 font-medium mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Contact Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" placeholder="+94 77 000 0000"
                               class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border {{ $errors->has('phone') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} rounded-xl text-sm sm:text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] sm:min-h-0 transition-all">
                        @error('phone')
                            <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Residential Address</label>
                        <input type="text" name="address" value="{{ old('address', $employee->address) }}" placeholder="Street, City, Postal Code"
                               class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border {{ $errors->has('address') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} rounded-xl text-sm sm:text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] sm:min-h-0 transition-all">
                        @error('address')
                            <p class="text-[11px] text-red-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Form Action Buttons -->
                <div class="pt-3 flex flex-col sm:flex-row items-center justify-end gap-2.5 sm:gap-3 border-t border-slate-100">
                    <button type="submit" class="w-full sm:w-auto px-6 py-3 sm:py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c91f23] text-white text-xs font-black shadow-md shadow-[#E4262A]/20 transition-all cursor-pointer min-h-[44px] sm:min-h-0 text-center flex items-center justify-center gap-1.5">
                        <x-icon name="save" class="w-4 h-4 text-white" />
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Section 2: Change Email Address -->
        <div id="change-email" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 lg:p-8 shadow-xs space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="flex items-center gap-2 text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-900">
                    <x-icon name="mail" class="w-4 h-4 text-[#E4262A]" />
                    <span>Change Email Address</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Update your account login email address. For security, your current password is required to authorize this change.
                </p>
            </div>

            <form action="{{ route('profile.email.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Current Password Authorization -->
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                        Current Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showCurrentEmailPass ? 'text' : 'password'" name="current_password" required
                               placeholder="Enter your current password to authorize this email update"
                               class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border {{ $errors->updateEmail->has('current_password') || $errors->has('current_password') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} rounded-xl text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] pr-10 min-h-[44px] sm:min-h-0 transition-all">
                        <button type="button" @click="showCurrentEmailPass = !showCurrentEmailPass" 
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 cursor-pointer">
                            <span x-show="!showCurrentEmailPass"><x-icon name="eye" class="w-4 h-4" /></span>
                            <span x-show="showCurrentEmailPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                        </button>
                    </div>
                    @if($errors->updateEmail->has('current_password'))
                        <p class="text-[11px] text-red-600 font-medium mt-1">{{ $errors->updateEmail->first('current_password') }}</p>
                    @elseif($errors->has('current_password'))
                        <p class="text-[11px] text-red-600 font-medium mt-1">{{ $errors->first('current_password') }}</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                    <!-- New Email -->
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                            New Email Address <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="new_email" value="{{ old('new_email') }}" required placeholder="new.email@example.com"
                               class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border {{ $errors->updateEmail->has('email') || $errors->has('email') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} rounded-xl text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] sm:min-h-0 transition-all">
                        @if($errors->updateEmail->has('email'))
                            <p class="text-[11px] text-red-600 font-medium mt-1">{{ $errors->updateEmail->first('email') }}</p>
                        @elseif($errors->has('email'))
                            <p class="text-[11px] text-red-600 font-medium mt-1">{{ $errors->first('email') }}</p>
                        @endif
                    </div>

                    <!-- Confirm New Email -->
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                            Confirm New Email Address <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="new_email_confirmation" value="{{ old('new_email_confirmation') }}" required placeholder="Re-enter new email address"
                               class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] sm:min-h-0 transition-all">
                    </div>
                </div>

                <div class="pt-3 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 border-t border-slate-100">
                    <p class="text-[11px] text-slate-500 flex items-center gap-1.5">
                        <x-icon name="shield-check" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                        <span>Security notifications will be sent to both old and new addresses.</span>
                    </p>
                    <button type="submit" 
                            class="w-full sm:w-auto px-6 py-3 sm:py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c91f23] text-white text-xs font-black shadow-md shadow-[#E4262A]/20 transition-all cursor-pointer min-h-[44px] sm:min-h-0 text-center flex items-center justify-center gap-1.5">
                        <x-icon name="mail-check" class="w-4 h-4 text-white" />
                        <span>Update Email Address</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Section 3: Change Password & Security Session Invalidation (Email OTP Protected) -->
        <div id="change-password" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 lg:p-8 shadow-xs space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="flex items-center gap-2 text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-900">
                    <x-icon name="key-round" class="w-4 h-4 text-[#E4262A]" />
                    <span>Change Password & Session Security</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    For your account security, password updates require a 6-digit verification code sent to your registered email.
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
                                       class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border {{ $errors->updatePassword->has('current_password') || $errors->has('current_password') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} rounded-xl text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] pr-10 min-h-[44px] sm:min-h-0 transition-all">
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
                                           class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border {{ $errors->updatePassword->has('password') || $errors->has('password') ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }} rounded-xl text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] pr-10 min-h-[44px] sm:min-h-0 transition-all">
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
                                           class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] pr-10 min-h-[44px] sm:min-h-0 transition-all">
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

                    <div class="pt-3 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 border-t border-slate-100">
                        <div class="text-[11px] text-slate-500 flex items-center gap-1.5">
                            <x-icon name="mail" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            <span>A 6-digit OTP will be dispatched to <strong>{{ $employee->email }}</strong></span>
                        </div>
                        <button type="submit" 
                                class="w-full sm:w-auto px-6 py-3 sm:py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c91f23] text-white text-xs font-black shadow-md shadow-[#E4262A]/20 transition-all cursor-pointer min-h-[44px] sm:min-h-0 text-center flex items-center justify-center gap-2">
                            <x-icon name="mail" class="w-4 h-4 text-white" />
                            <span>Send OTP to Email &bull; Change Password</span>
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
                                <strong class="text-slate-900 font-mono">{{ session('masked_email', session('password_otp_masked_email', $employee->email)) }}</strong>.
                                Please enter the 6-digit code below to finalize your password update.
                            </p>
                        </div>
                    </div>
                </div>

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
                        <label for="employee-otp-input" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2 text-center">
                            6-Digit Verification Code <span class="text-red-500">*</span>
                        </label>
                        <div class="max-w-xs mx-auto">
                            <input id="employee-otp-input" type="text" name="otp" x-model="otpValue" maxlength="6" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" autofocus placeholder="••••••"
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
                                class="w-full sm:w-auto px-8 py-3.5 sm:py-3 rounded-xl bg-[#E4262A] hover:bg-[#c91f23] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-black shadow-md shadow-[#E4262A]/20 transition-all cursor-pointer min-h-[46px] sm:min-h-0 text-center flex items-center justify-center gap-2">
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
</x-app-layout>
