<x-app-layout>
    <x-slot name="header">My Profile & Security Settings</x-slot>

    <div class="max-w-4xl mx-auto space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
        showCurrentPass: false,
        showNewPass: false,
        showConfirmPass: false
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
        <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 lg:p-8 shadow-xs">
            <!-- Top Identity & Avatar Section -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-6 border-b border-[#EADFD8] min-w-0">
                <div class="flex flex-col xs:flex-row items-center xs:items-start text-center xs:text-left gap-3.5 sm:gap-5 min-w-0">
                    <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-[#EADFD8] shadow-xs shrink-0">
                    <div class="min-w-0">
                        <h2 class="text-xl sm:text-2xl font-black text-[#1F2A33] tracking-tight break-words">{{ $employee->full_name }}</h2>
                        <p class="text-xs sm:text-sm font-semibold text-[#14683A] mt-0.5 truncate">{{ $employee->job_position }}</p>
                        <div class="flex flex-wrap items-center justify-center xs:justify-start gap-2 sm:gap-3 text-xs text-[#55626B] mt-1 font-mono">
                            <span>ID: {{ $employee->employee_id }}</span>
                            <span>&bull;</span>
                            <span>Joined: {{ $employee->joining_date->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>

                @if($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo)))
                    <form action="{{ route('employee.profile.removePhoto') }}" method="POST" class="w-full sm:w-auto self-center sm:self-auto">
                        @csrf
                        <button type="button" 
                                data-confirm-modal
                                data-variant="danger"
                                data-icon="trash-2"
                                data-title="Remove profile photo?"
                                data-message="Remove your profile photo and revert to initials avatar?"
                                data-confirm-text="Remove Photo"
                                data-cancel-text="Cancel"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-[#FDE3E3] hover:bg-[#FAC7C7] text-[#9F1619] border border-[#FAC7C7] text-xs font-bold transition-all cursor-pointer min-h-[42px] sm:min-h-0">
                            <x-icon name="trash-2" class="w-4 h-4 text-[#9F1619] shrink-0" />
                            <span>Remove Photo</span>
                        </button>
                    </form>
                @endif
            </div>

            <!-- Summary Meta Cards (Single Column on Mobile, 2 Columns on Tablet/Desktop) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 text-xs mb-6">
                <div class="p-3.5 sm:p-4 rounded-xl bg-[#FBF8F5] border border-[#EADFD8] min-w-0">
                    <span class="text-[#55626B] block font-semibold mb-1 text-[11px] uppercase tracking-wider">Email (Account Username)</span>
                    <span class="font-bold text-[#1F2A33] text-xs sm:text-sm font-mono break-all">{{ $employee->email }}</span>
                    <p class="text-[11px] text-[#55626B] mt-2 pt-2 border-t border-[#EADFD8]/60 flex items-start gap-1.5 leading-relaxed">
                        <x-icon name="info" class="w-3.5 h-3.5 text-[#C71D21] shrink-0 mt-0.5" />
                        <span>Your registered email address can only be changed by the System Admin. Please contact the System Admin if you need to update it.</span>
                    </p>
                </div>

                <div class="p-3.5 sm:p-4 rounded-xl bg-[#FBF8F5] border border-[#EADFD8] min-w-0">
                    <span class="text-[#55626B] block font-semibold mb-1 text-[11px] uppercase tracking-wider">Assigned Working Shift</span>
                    <span class="font-bold text-[#1F2A33] text-xs sm:text-sm break-words flex items-center gap-1.5">
                        <x-icon name="{{ $employee->shift?->type === 'night' ? 'moon' : 'sun' }}" class="w-4 h-4 text-[#C71D21]" />
                        <span>{{ $employee->shift->name ?? 'Unassigned' }}</span>
                    </span>
                </div>
            </div>

            <!-- Update Contact & Security Form -->
            <form action="{{ route('employee.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <!-- Section: Profile Photo Upload -->
                <div>
                    <h3 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#55626B] pb-2 border-b border-[#EADFD8]">
                        <x-icon name="camera" class="w-4 h-4 text-[#C71D21]" />
                        <span>Profile Photo</span>
                    </h3>

                    <div class="mt-3">
                        <div class="relative rounded-xl border border-[#EADFD8] bg-[#FBF8F5] p-3.5 sm:p-4 hover:border-slate-300 transition-colors">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-white border border-[#EADFD8] text-[#55626B] flex items-center justify-center shrink-0 shadow-xs">
                                        <x-icon name="image" class="w-5 h-5 text-[#55626B]" />
                                    </div>
                                    <div class="min-w-0">
                                        <label class="block text-xs font-extrabold text-[#1F2A33]">Change Photo</label>
                                        <p class="text-[11px] text-[#55626B] mt-0.5">Upload a JPG, PNG, or WEBP image up to 2MB</p>
                                    </div>
                                </div>
                                <input type="file" name="profile_photo" accept="image/*" 
                                       class="w-full sm:w-auto text-xs text-[#55626B] file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border file:border-[#EADFD8] file:text-xs file:font-bold file:bg-white file:text-[#1F2A33] file:shadow-xs hover:file:bg-[#FBF8F5] cursor-pointer min-h-[42px] sm:min-h-0">
                            </div>
                        </div>
                        @error('profile_photo')
                            <p class="text-[11px] text-[#9F1619] font-medium mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Section: Contact Details -->
                <div>
                    <h3 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#55626B] pb-2 border-b border-[#EADFD8]">
                        <x-icon name="phone" class="w-4 h-4 text-[#C71D21]" />
                        <span>Contact Details</span>
                    </h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 mt-3">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#1F2A33] mb-1.5">Phone Number</label>
                            <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" placeholder="+94 77 000 0000"
                                   class="w-full px-3.5 py-3 sm:py-2.5 bg-[#FBF8F5] border {{ $errors->has('phone') ? 'border-red-300 ring-2 ring-red-100' : 'border-[#EADFD8]' }} rounded-xl text-sm sm:text-xs font-semibold text-[#1F2A33] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] min-h-[44px] sm:min-h-0 transition-all">
                            @error('phone')
                                <p class="text-[11px] text-[#9F1619] font-medium mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#1F2A33] mb-1.5">Residential Address</label>
                            <input type="text" name="address" value="{{ old('address', $employee->address) }}" placeholder="Street, City, Postal Code"
                                   class="w-full px-3.5 py-3 sm:py-2.5 bg-[#FBF8F5] border {{ $errors->has('address') ? 'border-red-300 ring-2 ring-red-100' : 'border-[#EADFD8]' }} rounded-xl text-sm sm:text-xs font-semibold text-[#1F2A33] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] min-h-[44px] sm:min-h-0 transition-all">
                            @error('address')
                                <p class="text-[11px] text-[#9F1619] font-medium mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Section: Change Password -->
                <div>
                    <h3 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#55626B] pb-2 border-b border-[#EADFD8]">
                        <x-icon name="key-round" class="w-4 h-4 text-[#C71D21]" />
                        <span>Change Password</span>
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 mt-3">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#1F2A33] mb-1.5">Current Password</label>
                            <div class="relative">
                                <input :type="showCurrentPass ? 'text' : 'password'" name="current_password" placeholder="••••••••"
                                       class="w-full px-3.5 py-3 sm:py-2.5 bg-[#FBF8F5] border {{ $errors->has('current_password') ? 'border-red-300 ring-2 ring-red-100' : 'border-[#EADFD8]' }} rounded-xl text-sm sm:text-xs font-mono text-[#1F2A33] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] pr-10 min-h-[44px] sm:min-h-0 transition-all">
                                <button type="button" @click="showCurrentPass = !showCurrentPass" 
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-[#55626B] hover:text-[#1F2A33] cursor-pointer">
                                    <span x-show="!showCurrentPass"><x-icon name="eye" class="w-4 h-4" /></span>
                                    <span x-show="showCurrentPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="text-[11px] text-[#9F1619] font-medium mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#1F2A33] mb-1.5">New Password</label>
                            <div class="relative">
                                <input :type="showNewPass ? 'text' : 'password'" name="new_password" placeholder="••••••••"
                                       class="w-full px-3.5 py-3 sm:py-2.5 bg-[#FBF8F5] border {{ $errors->has('new_password') ? 'border-red-300 ring-2 ring-red-100' : 'border-[#EADFD8]' }} rounded-xl text-sm sm:text-xs font-mono text-[#1F2A33] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] pr-10 min-h-[44px] sm:min-h-0 transition-all">
                                <button type="button" @click="showNewPass = !showNewPass" 
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-[#55626B] hover:text-[#1F2A33] cursor-pointer">
                                    <span x-show="!showNewPass"><x-icon name="eye" class="w-4 h-4" /></span>
                                    <span x-show="showNewPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                                </button>
                            </div>
                            @error('new_password')
                                <p class="text-[11px] text-[#9F1619] font-medium mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#1F2A33] mb-1.5">Confirm New Password</label>
                            <div class="relative">
                                <input :type="showConfirmPass ? 'text' : 'password'" name="new_password_confirmation" placeholder="••••••••••••"
                                       class="w-full px-3.5 py-3 sm:py-2.5 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-sm sm:text-xs font-mono text-[#1F2A33] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]/20 focus:border-[#C71D21] pr-10 min-h-[44px] sm:min-h-0 transition-all">
                                <button type="button" @click="showConfirmPass = !showConfirmPass" 
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-[#55626B] hover:text-[#1F2A33] cursor-pointer">
                                    <span x-show="!showConfirmPass"><x-icon name="eye" class="w-4 h-4" /></span>
                                    <span x-show="showConfirmPass" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                                </button>
                            </div>
                            <p class="text-[11px] text-[#55626B] mt-1.5 flex items-center gap-1.5">
                                <x-icon name="shield-check" class="w-3.5 h-3.5 text-[#C71D21] shrink-0" />
                                <span>Password must be at least 12 characters and contain both letters and numbers.</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Form Action Buttons -->
                <div class="pt-4 flex flex-col sm:flex-row items-center justify-end gap-2.5 sm:gap-3 border-t border-[#EADFD8]">
                    <button type="submit" class="w-full sm:w-auto px-6 py-3 sm:py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-xs font-black shadow-md shadow-red-950/20 transition-all cursor-pointer min-h-[44px] sm:min-h-0 text-center flex items-center justify-center gap-1.5">
                        <x-icon name="save" class="w-4 h-4 text-white" />
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
