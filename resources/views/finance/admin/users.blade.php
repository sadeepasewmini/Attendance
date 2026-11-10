@extends('finance.layouts.app', ['title' => 'Finance Roles & Access', 'headerTitle' => 'Finance User Roles & Permissions'])

@section('content')
<div class="space-y-6">

    <!-- HEADER -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Finance Portal Access Control</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Assign Accountant and Finance Manager roles. Staff and Project Leaders do NOT automatically receive finance access.
            </p>
        </div>
    </div>

    <!-- ROLE TIERS EXPLANATION -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs space-y-1.5">
            <div class="flex items-center gap-2 text-rose-600 font-bold">
                <i data-lucide="shield-check" class="w-4 h-4"></i> Administrator
            </div>
            <p class="text-slate-600 leading-relaxed text-[11px]">
                Full system access. Approves salary revisions, approves payroll, manages statutory tax rules, and assigns finance roles.
            </p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs space-y-1.5">
            <div class="flex items-center gap-2 text-blue-600 font-bold">
                <i data-lucide="user-check" class="w-4 h-4"></i> Finance Manager
            </div>
            <p class="text-slate-600 leading-relaxed text-[11px]">
                Reviews submitted payroll, approves P&L statements, certifies tax computations, and accesses all management dashboards.
            </p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs space-y-1.5">
            <div class="flex items-center gap-2 text-amber-600 font-bold">
                <i data-lucide="calculator" class="w-4 h-4"></i> Accountant
            </div>
            <p class="text-slate-600 leading-relaxed text-[11px]">
                Prepares and runs payroll calculations, manages variable allowances & deductions, manually inputs monthly P&L statements.
            </p>
        </div>
    </div>

    <!-- USERS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">User</th>
                        <th class="py-3 px-3">System Role</th>
                        <th class="py-3 px-3">Linked Employee</th>
                        <th class="py-3 px-4">Finance Portal Role</th>
                        <th class="py-3 px-4 text-center">Manage Role</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $u->email }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    @if($u->isSuperAdmin()) bg-purple-100 text-purple-800
                                    @elseif($u->role === 'admin') bg-rose-100 text-rose-800
                                    @elseif($u->role === 'staff') bg-blue-100 text-blue-800
                                    @else bg-slate-100 text-slate-700 @endif">
                                    {{ $u->role === 'super_admin' ? 'Super Admin' : ($u->role === 'admin' ? 'System Admin' : $u->role) }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-slate-600">
                                {{ $u->employee?->full_name ?? 'None' }}
                            </td>
                            <td class="py-3 px-4">
                                @if($u->isSuperAdmin())
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800">
                                        Super Admin (Full Authority)
                                    </span>
                                @elseif($u->role === 'admin')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                        System Admin (No Finance Access)
                                    </span>
                                @elseif($u->finance_role === 'finance_manager')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                        Finance Manager
                                    </span>
                                @elseif($u->finance_role === 'accountant')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        Accountant
                                    </span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-400">
                                        No Finance Access
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($u->isSuperAdmin())
                                    <span class="text-[11px] text-purple-700 font-semibold">Super Admin (Owner)</span>
                                @elseif($u->role === 'admin')
                                    <span class="text-[11px] text-slate-400 font-semibold">System Admin Only</span>
                                @elseif(auth()->user()->isSuperAdmin())
                                    <form method="POST" action="{{ route('finance.admin.users.update-role', $u->id) }}" class="flex items-center justify-center gap-1.5">
                                        @csrf
                                        <select name="finance_role" class="px-2 py-1 rounded-lg border border-slate-200 text-xs font-semibold text-slate-800">
                                            <option value="">No Role</option>
                                            <option value="accountant" {{ $u->finance_role === 'accountant' ? 'selected' : '' }}>Accountant</option>
                                            <option value="finance_manager" {{ $u->finance_role === 'finance_manager' ? 'selected' : '' }}>Finance Manager</option>
                                        </select>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-bold text-[11px] hover:bg-slate-800">
                                            Save
                                        </button>
                                    </form>
                                @else
                                    <span class="text-slate-400 text-xs">Super Admin Only</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">
                                No users found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50/50">
            {{ $users->links() }}
        </div>
    </div>

</div>
@endsection

