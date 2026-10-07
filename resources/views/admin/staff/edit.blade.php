<x-app-layout>
    <x-slot name="header">Edit Staff Account</x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Edit Staff: {{ $staff->user->name }}</h2>
                <p class="text-xs text-slate-500">{{ $staff->staff_code }} &bull; {{ $staff->designation }}</p>
            </div>
            <a href="{{ route('admin.staff.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                &larr; Back to staff list
            </a>
        </div>

        <form action="{{ route('admin.staff.update', $staff) }}" method="POST" enctype="multipart/form-data" class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Staff Code *</label>
                    <input type="text" name="staff_code" value="{{ old('staff_code', $staff->staff_code) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Designation *</label>
                    <input type="text" name="designation" value="{{ old('designation', $staff->designation) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name', $staff->user->name) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Email Address *</label>
                    <input type="email" name="email" value="{{ old('email', $staff->user->email) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Reset Password (leave empty to keep)</label>
                    <input type="password" name="password" placeholder="••••••••" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number</label>
                    <input type="text" name="phone" value="{{ old('phone', $staff->phone ?? $staff->user->phone) }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Account Status *</label>
                    <select name="status" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                        <option value="active" {{ old('status', $staff->user->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $staff->user->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="suspended" {{ old('status', $staff->user->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Avatar Image</label>
                    @if($staff->user->avatar && file_exists(public_path('uploads/'.$staff->user->avatar)))
                        <div class="mb-3 p-3 bg-slate-50 rounded-2xl border border-slate-200 flex items-center gap-3">
                            <img src="{{ asset('uploads/'.$staff->user->avatar) }}" alt="{{ $staff->user->name }}" class="w-12 h-12 rounded-xl object-cover ring-2 ring-slate-200 shadow-2xs shrink-0">
                            <div>
                                <p class="text-xs font-bold text-slate-800">Current Avatar</p>
                                <label class="inline-flex items-center gap-1.5 mt-1 cursor-pointer text-xs font-bold text-rose-600 hover:text-rose-700">
                                    <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                    <span>Remove avatar on save</span>
                                </label>
                            </div>
                        </div>
                    @endif
                    <input type="file" name="avatar" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    <p class="text-[11px] text-slate-400 mt-1">Upload a JPG, PNG or WEBP image up to 2MB to replace</p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.staff.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c91f23] text-white text-xs font-bold shadow-md shadow-[#E4262A]/20 transition-all">Save Changes</button>
            </div>
        </form>
    </div>
</x-app-layout>
