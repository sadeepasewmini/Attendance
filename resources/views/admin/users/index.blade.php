<x-app-layout>
    <x-slot name="header">User Management</x-slot>

    <div x-data="{ 
        currentTab: '{{ request('tab', 'users') }}',
        inviteModalOpen: false,
        statusModalOpen: false,
        selectedUser: null,
        targetStatus: 'active'
    }" class="space-y-6">

        <!-- Top Action Header -->
        <x-page-banner
            title="User Accounts & Access Control"
            subtitle="Administer accounts, role privileges, login permissions, and secure single-use employee invitations."
            icon="shield-check"
            badge="Access & Security"
        >
            <x-slot:actions>
                <button @click="inviteModalOpen = true" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer">
                    <x-icon name="mail-plus" class="w-3.5 h-3.5 text-white" />
                    <span>Invite User</span>
                </button>
                <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                    <x-icon name="user-plus" class="w-3.5 h-3.5 text-[#C71D21]" stroke-width="2.5" />
                    <span>Create User</span>
                </a>
            </x-slot:actions>
        </x-page-banner>

        <!-- Success & Status Messages -->
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">✕</button>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-[#C71D21] text-xs font-semibold shadow-2xs">
                <div class="font-bold mb-1 flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-red-100 text-[#C71D21] flex items-center justify-center">!</span>
                    <span>Action could not be completed:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 pl-7 text-[11px] text-red-700">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Quick Metrics KPI Grid -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-[#DDE4E9] shadow-2xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Directory</span>
                    <span class="p-1.5 rounded-lg bg-slate-100 text-slate-600"><x-icon name="users" class="w-4 h-4" /></span>
                </div>
                <div class="text-2xl font-black text-slate-900 font-mono">{{ $stats['total_users'] }}</div>
                <span class="text-[10px] text-slate-500">Registered platform users</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-[#DDE4E9] shadow-2xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Active Accounts</span>
                    <span class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600"><x-icon name="user-check" class="w-4 h-4" /></span>
                </div>
                <div class="text-2xl font-black text-emerald-600 font-mono">{{ $stats['active_users'] }}</div>
                <span class="text-[10px] text-slate-500">Eligible to authenticate</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-[#DDE4E9] shadow-2xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Administrators</span>
                    <span class="p-1.5 rounded-lg bg-red-50 text-[#C71D21]"><x-icon name="shield-check" class="w-4 h-4" /></span>
                </div>
                <div class="text-2xl font-black text-[#C71D21] font-mono">{{ $stats['admins'] }}</div>
                <span class="text-[10px] text-slate-500">With full system control</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-[#DDE4E9] shadow-2xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Pending Invites</span>
                    <span class="p-1.5 rounded-lg bg-amber-50 text-amber-600"><x-icon name="mail" class="w-4 h-4" /></span>
                </div>
                <div class="text-2xl font-black text-amber-600 font-mono">{{ $stats['pending_invitations'] }}</div>
                <span class="text-[10px] text-slate-500">Awaiting password setup</span>
            </div>
        </div>

        <!-- Navigation Tabs: Users Directory vs Invitations Ledger -->
        <div class="border-b border-[#DDE4E9] flex items-center gap-6">
            <button @click="currentTab = 'users'" type="button" :class="currentTab === 'users' ? 'border-[#C71D21] text-[#C71D21] font-bold' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'" class="pb-3 text-sm border-b-2 flex items-center gap-2 transition-all">
                <x-icon name="users" class="w-4 h-4" />
                <span>User Accounts Directory</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono font-bold">{{ $users->total() }}</span>
            </button>
            <button @click="currentTab = 'invitations'" type="button" :class="currentTab === 'invitations' ? 'border-[#C71D21] text-[#C71D21] font-bold' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'" class="pb-3 text-sm border-b-2 flex items-center gap-2 transition-all">
                <x-icon name="send" class="w-4 h-4" />
                <span>Invitations & Tokens</span>
                @if($stats['pending_invitations'] > 0)
                    <span class="px-2 py-0.5 rounded-full text-[10px] bg-amber-100 text-amber-800 font-mono font-bold animate-pulse">{{ $stats['pending_invitations'] }} pending</span>
                @else
                    <span class="px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono font-bold">{{ $invitations->total() }}</span>
                @endif
            </button>
        </div>

        <!-- TAB 1: USERS DIRECTORY -->
        <div x-show="currentTab === 'users'" class="space-y-6">

            <!-- Filter Bar -->
            <div class="bg-white p-5 rounded-2xl border border-[#DDE4E9] shadow-2xs">
                <form action="{{ route('admin.users.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
                    <input type="hidden" name="tab" value="users">
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1 tracking-wider">Search Users</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, email, phone, or employee ID..." class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1 tracking-wider">Role</label>
                        <select name="role" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                            <option value="">All Roles</option>
                            <option value="super_admin" {{ request('role') === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                            <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="staff" {{ request('role') === 'staff' ? 'selected' : '' }}>Staff</option>
                            <option value="employee" {{ request('role') === 'employee' ? 'selected' : '' }}>Employee</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1 tracking-wider">Status</label>
                        <select name="status" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                            <option value="">All Statuses</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="flex-1 py-2 px-3 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs transition-all cursor-pointer">
                            Filter
                        </button>
                        @if(request()->hasAny(['search', 'role', 'status', 'verification']))
                            <a href="{{ route('admin.users.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-[#DDE4E9] transition-colors">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Users Table -->
            <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-2xs overflow-visible">
                <div class="overflow-x-auto md:overflow-visible">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#F4F6F8]/75 border-b border-[#DDE4E9]/80 text-[10px] uppercase font-black tracking-wider text-slate-500">
                                <th class="py-3.5 px-4 sm:px-6">User Account</th>
                                <th class="py-3.5 px-4">Role</th>
                                <th class="py-3.5 px-4">Linked Employee</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-4">Verification</th>
                                <th class="py-3.5 px-4">Last Login</th>
                                <th class="py-3.5 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DDE4E9] text-xs">
                            @forelse($users as $user)
                                <tr class="hover:bg-[#F4F6F8] transition-colors">
                                    <!-- User Account -->
                                    <td class="py-3.5 px-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" loading="lazy" decoding="async" class="w-9 h-9 rounded-xl object-cover ring-2 ring-slate-100 shrink-0">
                                            <div>
                                                <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                                    <span>{{ $user->name }}</span>
                                                    @if($user->id === auth()->id())
                                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-black bg-blue-50 text-blue-600 border border-blue-200">YOU</span>
                                                    @endif
                                                </div>
                                                <div class="text-[11px] text-slate-500 font-mono">{{ $user->email }}</div>
                                                @if($user->phone)
                                                    <div class="text-[10px] text-slate-400 font-mono">{{ $user->phone }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Role -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($user->isSuperAdmin())
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                                                Super Admin
                                            </span>
                                        @elseif($user->role === 'admin')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-50 text-[#C71D21] border border-red-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#C71D21]"></span>
                                                Admin
                                            </span>
                                        @elseif($user->role === 'staff')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-[#DDE4E9]">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-700"></span>
                                                Staff
                                            </span>
                                        @else
                                            <div class="flex flex-col gap-1 items-start">
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Employee
                                                </span>
                                                @if($user->isProjectLeader())
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                        ★ Project Leader
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Linked Employee -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($user->employee)
                                            <div class="font-bold text-slate-800 text-[11px]">
                                                {{ $user->employee->employee_id }}
                                            </div>
                                            <div class="text-[10px] text-slate-500 truncate max-w-[140px]">
                                                {{ $user->employee->job_position ?? 'Employee' }}
                                            </div>
                                        @elseif($user->staff)
                                            <div class="font-bold text-slate-800 text-[11px]">
                                                {{ $user->staff->staff_code }}
                                            </div>
                                            <div class="text-[10px] text-slate-500">
                                                {{ $user->staff->designation ?? 'Staff Member' }}
                                            </div>
                                        @else
                                            <span class="text-[11px] text-slate-400 font-medium italic">Unlinked</span>
                                        @endif
                                    </td>

                                    <!-- Status -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($user->status === 'active')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                Active
                                            </span>
                                        @elseif($user->status === 'inactive')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-[#DDE4E9]">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                Inactive
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-50 text-[#C71D21] border border-red-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#C71D21]"></span>
                                                Suspended
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Email Verification -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($user->email_verified_at)
                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600">
                                                <span>✓</span> Verified
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[11px] font-medium text-amber-600">
                                                <span>•</span> Unverified
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Last Login -->
                                    <td class="py-3.5 px-4 whitespace-nowrap text-slate-600 font-mono text-[11px]">
                                        @if($user->last_login_at)
                                            <div>{{ $user->last_login_at->format('M d, Y') }}</div>
                                            <div class="text-[10px] text-slate-400">{{ $user->last_login_at->format('h:i A') }}</div>
                                        @else
                                            <span class="text-slate-400 italic">Never</span>
                                        @endif
                                    </td>

                                    <!-- Actions -->
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        @if($user->isSuperAdmin() && !auth()->user()?->isSuperAdmin())
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[10px] font-bold bg-slate-100 text-slate-500 border border-[#DDE4E9]" title="Super Admin accounts can only be managed by Super Admins">
                                                <x-icon name="shield" class="w-3 h-3 text-slate-400" />
                                                Protected
                                            </span>
                                        @else
                                            <div class="inline-flex items-center gap-1.5" x-data="{ openMenu: false }">
                                            <a href="{{ route('admin.users.edit', $user) }}" class="p-2 min-h-[34px] min-w-[34px] inline-flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-[#F4F6F8] rounded-lg transition-colors" title="Edit User">
                                                <x-icon name="pencil" class="w-4 h-4" />
                                            </a>

                                            <!-- Context Dropdown -->
                                            <div class="relative">
                                                <button @click="openMenu = !openMenu" type="button" class="p-2 min-h-[34px] min-w-[34px] inline-flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-[#F4F6F8] rounded-lg transition-colors cursor-pointer" title="More Actions">
                                                    <x-icon name="ellipsis-vertical" class="w-4 h-4" />
                                                </button>

                                                <div x-show="openMenu" 
                                                     x-cloak
                                                     @click.away="openMenu = false"
                                                     x-transition:enter="transition ease-out duration-100"
                                                     x-transition:enter-start="transform opacity-0 scale-95"
                                                     x-transition:enter-end="transform opacity-100 scale-100"
                                                     x-transition:leave="transition ease-in duration-75"
                                                     x-transition:leave-start="transform opacity-100 scale-100"
                                                     x-transition:leave-end="transform opacity-0 scale-95"
                                                     class="absolute right-0 mt-1 w-48 bg-white rounded-2xl shadow-xl border border-[#DDE4E9] py-1.5 z-30 text-left text-xs divide-y divide-[#DDE4E9]">

                                                    <!-- Edit link -->
                                                    <div class="py-1">
                                                        <a href="{{ route('admin.users.edit', $user) }}" class="flex items-center gap-2 px-3 py-1.5 text-slate-700 hover:bg-[#F4F6F8] font-semibold">
                                                            <x-icon name="pencil" class="w-3.5 h-3.5 text-slate-400" />
                                                            <span>Edit Account</span>
                                                        </a>
                                                    </div>

                                                    <!-- Password Reset Trigger -->
                                                    <div class="py-1">
                                                        <form action="{{ route('admin.users.sendReset', $user) }}" method="POST">
                                                            @csrf
                                                            <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 text-slate-700 hover:bg-[#F4F6F8] font-semibold">
                                                                <x-icon name="key-round" class="w-3.5 h-3.5 text-slate-400" />
                                                                <span>Send Reset Link</span>
                                                            </button>
                                                        </form>
                                                    </div>

                                                    <!-- Status Toggles -->
                                                    <div class="py-1">
                                                        @if($user->status !== 'active')
                                                            <form action="{{ route('admin.users.toggleStatus', $user) }}" method="POST">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="status" value="active">
                                                                <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 text-emerald-600 hover:bg-emerald-50 font-semibold">
                                                                    <x-icon name="check-circle" class="w-3.5 h-3.5 text-emerald-500" />
                                                                    <span>Activate Account</span>
                                                                </button>
                                                            </form>
                                                        @endif

                                                        @if($user->status !== 'inactive')
                                                            <form action="{{ route('admin.users.toggleStatus', $user) }}" method="POST">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="status" value="inactive">
                                                                <button type="button" 
                                                                        data-confirm-modal
                                                                        data-variant="warning"
                                                                        data-icon="alert-triangle"
                                                                        data-title="Deactivate account for {{ addslashes($user->name) }}?"
                                                                        data-message="Deactivate this user account? The user will be immediately logged out and unable to access the portal."
                                                                        data-confirm-text="Deactivate Account"
                                                                        data-cancel-text="Cancel"
                                                                        class="w-full flex items-center gap-2 px-3 py-1.5 text-amber-600 hover:bg-amber-50 font-semibold cursor-pointer">
                                                                    <x-icon name="pause-circle" class="w-3.5 h-3.5 text-amber-500" />
                                                                    <span>Deactivate Account</span>
                                                                </button>
                                                            </form>
                                                        @endif

                                                        @if($user->status !== 'suspended')
                                                            <form action="{{ route('admin.users.toggleStatus', $user) }}" method="POST">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="status" value="suspended">
                                                                <button type="button" 
                                                                        data-confirm-modal
                                                                        data-variant="danger"
                                                                        data-icon="trash-2"
                                                                        data-title="Suspend account for {{ addslashes($user->name) }}?"
                                                                        data-message="Suspend this user account? The user will be immediately barred from accessing the system."
                                                                        data-confirm-text="Suspend Account"
                                                                        data-cancel-text="Cancel"
                                                                        class="w-full flex items-center gap-2 px-3 py-1.5 text-red-600 hover:bg-red-50 font-semibold cursor-pointer">
                                                                    <x-icon name="ban" class="w-3.5 h-3.5 text-red-500" />
                                                                    <span>Suspend Account</span>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-2 text-slate-400">
                                            <x-icon name="users" class="w-6 h-6" />
                                        </div>
                                        <p class="font-bold text-slate-700">No user accounts found</p>
                                        <p class="text-slate-400 text-[11px] mt-0.5">Try adjusting your search criteria or create a new user account.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($users->hasPages())
                    <div class="p-4 border-t border-[#DDE4E9] bg-[#F4F6F8]">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- TAB 2: INVITATIONS & TOKENS -->
        <div x-show="currentTab === 'invitations'" class="space-y-6">

            <!-- Invitations Filter -->
            <div class="bg-white p-5 rounded-2xl border border-[#DDE4E9] shadow-2xs">
                <form action="{{ route('admin.users.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <input type="hidden" name="tab" value="invitations">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1 tracking-wider">Search Invitations</label>
                        <input type="text" name="invitation_search" value="{{ request('invitation_search') }}" placeholder="Search by recipient name or email..." class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1 tracking-wider">Invitation Status</label>
                        <select name="invitation_status" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                            <option value="">All Statuses</option>
                            <option value="pending" {{ request('invitation_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="accepted" {{ request('invitation_status') === 'accepted' ? 'selected' : '' }}>Accepted</option>
                            <option value="expired" {{ request('invitation_status') === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="revoked" {{ request('invitation_status') === 'revoked' ? 'selected' : '' }}>Revoked</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="flex-1 py-2 px-3 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs transition-all cursor-pointer">
                            Filter
                        </button>
                        @if(request()->hasAny(['invitation_search', 'invitation_status']))
                            <a href="{{ route('admin.users.index', ['tab' => 'invitations']) }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-[#DDE4E9] transition-colors">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Invitations Table -->
            <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-2xs overflow-visible">
                <div class="overflow-x-auto md:overflow-visible">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#F4F6F8]/75 border-b border-[#DDE4E9]/80 text-[10px] uppercase font-black tracking-wider text-slate-500">
                                <th class="py-3.5 px-4 sm:px-6">Invitee</th>
                                <th class="py-3.5 px-4">Role Granted</th>
                                <th class="py-3.5 px-4">Linked Employee</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-4">Invited By</th>
                                <th class="py-3.5 px-4">Expiration</th>
                                <th class="py-3.5 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DDE4E9] text-xs">
                            @forelse($invitations as $invitation)
                                <tr class="hover:bg-[#F4F6F8] transition-colors">
                                    <td class="py-3.5 px-4 sm:px-6">
                                        <div class="font-bold text-slate-900">{{ $invitation->name }}</div>
                                        <div class="text-[11px] text-slate-500 font-mono">{{ $invitation->email }}</div>
                                    </td>

                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-[#DDE4E9]">
                                            {{ ucfirst($invitation->role) }}
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($invitation->employee)
                                            <span class="font-bold text-slate-800 text-[11px]">{{ $invitation->employee->employee_id }}</span>
                                            <span class="text-slate-500 text-[10px] block">{{ $invitation->employee->full_name }}</span>
                                        @else
                                            <span class="text-[11px] text-slate-400 italic">None</span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($invitation->status === 'accepted')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                ✓ Accepted
                                            </span>
                                        @elseif($invitation->status === 'revoked')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-[#DDE4E9]">
                                                Revoked
                                            </span>
                                        @elseif($invitation->isExpired() || $invitation->status === 'expired')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-50 text-red-600 border border-red-200">
                                                Expired
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                Pending
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 whitespace-nowrap text-slate-600 text-[11px]">
                                        {{ $invitation->invitedBy->name ?? 'System Admin' }}
                                    </td>

                                    <td class="py-3.5 px-4 whitespace-nowrap text-slate-600 font-mono text-[11px]">
                                        @if($invitation->status === 'accepted' && $invitation->accepted_at)
                                            <div class="text-emerald-700 font-sans font-semibold">Accepted on {{ $invitation->accepted_at->format('M d, Y') }}</div>
                                        @else
                                            <div class="{{ $invitation->isExpired() ? 'text-red-500 font-bold' : 'text-slate-700' }}">
                                                {{ $invitation->expires_at->format('M d, Y') }}
                                            </div>
                                            <div class="text-[10px] text-slate-400">
                                                {{ $invitation->expires_at->diffForHumans() }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            @if($invitation->status !== 'accepted')
                                                <!-- Resend Invitation -->
                                                <form action="{{ route('admin.invitations.resend', $invitation) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition-colors" title="Generate fresh single-use token and resend email">
                                                        Resend
                                                    </button>
                                                </form>

                                                @if($invitation->status === 'pending')
                                                    <!-- Revoke Invitation -->
                                                    <form action="{{ route('admin.invitations.revoke', $invitation) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" 
                                                                data-confirm-modal
                                                                data-variant="danger"
                                                                data-icon="trash-2"
                                                                data-title="Revoke this pending invitation?"
                                                                data-message="Revoke this pending invitation for {{ addslashes($invitation->email) }}? The existing link will immediately stop working."
                                                                data-confirm-text="Revoke Invitation"
                                                                data-cancel-text="Cancel"
                                                                class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-[#C71D21] text-[11px] font-bold transition-colors cursor-pointer" 
                                                                title="Revoke token">
                                                            Revoke
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-2 text-slate-400">
                                            <x-icon name="mail" class="w-6 h-6" />
                                        </div>
                                        <p class="font-bold text-slate-700">No invitations found</p>
                                        <p class="text-slate-400 text-[11px] mt-0.5">Issue an invitation to securely invite a new staff or employee user.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($invitations->hasPages())
                    <div class="p-4 border-t border-[#DDE4E9] bg-[#F4F6F8]">
                        {{ $invitations->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: INVITE USER -->
        <div x-show="inviteModalOpen" 
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto" 
             aria-labelledby="modal-title" 
             role="dialog" 
             aria-modal="true">
            
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="inviteModalOpen" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="inviteModalOpen = false" 
                     class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="inviteModalOpen" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-[#DDE4E9]">
                    
                    <form action="{{ route('admin.invitations.store') }}" method="POST">
                        @csrf
                        <div class="bg-gradient-to-r from-slate-900 via-black to-slate-900 p-6 text-white relative">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center text-red-400">
                                        <x-icon name="mail-plus" class="w-5 h-5" />
                                    </div>
                                    <div>
                                        <h3 class="text-base font-black tracking-tight" id="modal-title">Invite Authorized User</h3>
                                        <p class="text-xs text-slate-300">Issue a cryptographically secure, expiring invitation token</p>
                                    </div>
                                </div>
                                <button type="button" @click="inviteModalOpen = false" class="text-slate-400 hover:text-white p-1">
                                    ✕
                                </button>
                            </div>
                        </div>

                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Recipient Full Name *</label>
                                <input type="text" name="name" required placeholder="e.g. Nimasha Perera" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Corporate Email Address *</label>
                                <input type="email" name="email" required placeholder="e.g. nimasha@inscript.lk" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Assigned Role *</label>
                                    <select name="role" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                                        <option value="employee" selected>Employee</option>
                                        <option value="staff">Staff Supervisor</option>
                                        <option value="admin">Administrator</option>
                                        @if(auth()->user()?->isSuperAdmin())
                                            <option value="super_admin">Super Admin</option>
                                        @endif
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Invitation Validity *</label>
                                    <select name="expires_in_days" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                                        <option value="3">3 Days</option>
                                        <option value="7" selected>7 Days (Standard)</option>
                                        <option value="14">14 Days</option>
                                        <option value="30">30 Days</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Link to Existing Employee Record (Optional)</label>
                                <select name="employee_id" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                                    <option value="">-- No existing employee link --</option>
                                    @foreach($employees as $emp)
                                        <option value="{{ $emp->id }}">
                                            {{ $emp->employee_id }} - {{ $emp->full_name }} ({{ $emp->email }})
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-[10px] text-slate-500 mt-1">If selected, the employee's existing attendance and task tracker records will automatically connect upon invitation acceptance.</p>
                            </div>
                        </div>

                        <div class="p-6 bg-[#F4F6F8] border-t border-[#DDE4E9] flex items-center justify-end gap-3">
                            <button type="button" @click="inviteModalOpen = false" class="px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold transition-colors">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#C71D21] hover:bg-[#9F1619] text-white text-xs font-bold shadow-xs transition-all">
                                Dispatch Invitation Email
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
