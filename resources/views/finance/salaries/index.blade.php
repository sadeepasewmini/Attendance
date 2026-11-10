@extends('finance.layouts.app', ['title' => 'Employee Salaries', 'headerTitle' => 'Employee Salaries Management'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & FILTERS -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Employee Salaries & Compensation</h2>
            <p class="text-xs text-slate-600 mt-0.5">
                Month: <span class="font-bold text-slate-800">{{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</span>
                &bull; Protected Basic Salary & Attendance-Integrated OT/Night Work Calculation
            </p>
        </div>

        <form method="GET" action="{{ route('finance.salaries.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search name, ID, designation..."
                   class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 w-48 sm:w-60 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">

            <input type="month" name="month" value="{{ $selectedMonth }}"
                   class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">

            <select name="status" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active Employees</option>
                <option value="resigned" {{ $status === 'resigned' ? 'selected' : '' }}>Resigned</option>
                <option value="terminated" {{ $status === 'terminated' ? 'selected' : '' }}>Terminated</option>
                <option value="" {{ empty($status) ? 'selected' : '' }}>All Headcount</option>
            </select>

            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-semibold hover:bg-[#c71d21] transition shadow-xs">
                Filter
            </button>
            @if($search || $status !== 'active')
                <a href="{{ route('finance.salaries.index', ['month' => $selectedMonth]) }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs text-slate-500 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- PROTECTED SALARY POLICY BANNER -->
    <div class="bg-blue-50/70 border border-blue-200/80 p-3.5 rounded-xl flex items-center justify-between text-xs text-blue-900">
        <div class="flex items-center gap-2.5">
            <i data-lucide="shield-alert" class="w-4 h-4 text-blue-600 shrink-0"></i>
            <span>
                <strong class="font-bold">Basic Salary Protection Active:</strong>
                Basic Salary cannot be reduced by attendance shortages, OT cuts, or night penalties. Changes require an authorized Salary Revision.
            </span>
        </div>
        <span class="hidden md:inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">
            50% OT/Night Rule Enforced
        </span>
    </div>

    <!-- EMPLOYEE SALARY TABLE (16 COLUMNS) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                        <th class="py-3 px-3">Emp ID</th>
                        <th class="py-3 px-3">Employee</th>
                        <th class="py-3 px-3">Designation</th>
                        <th class="py-3 px-3 text-right">Basic Salary</th>
                        <th class="py-3 px-3 text-right">Allowances</th>
                        <th class="py-3 px-2 text-center">Days</th>
                        <th class="py-3 px-2 text-center">Req. Hrs</th>
                        <th class="py-3 px-2 text-center">Act. Hrs</th>
                        <th class="py-3 px-3 text-right">OT Pay</th>
                        <th class="py-3 px-3 text-right">Night Pay</th>
                        <th class="py-3 px-3 text-right">WFH Pay</th>
                        <th class="py-3 px-3 text-right">Deductions</th>
                        <th class="py-3 px-3 text-right">Gross</th>
                        <th class="py-3 px-3 text-right">Net Salary</th>
                        <th class="py-3 px-2 text-center">Status</th>
                        <th class="py-3 px-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($employeeRows as $row)
                        @php
                            $emp = $row->employee;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- 1. Employee ID -->
                            <td class="py-3 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ $emp->employee_id }}
                            </td>

                            <!-- 2 & 3. Photo & Name -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                                        @if($emp->profile_photo)
                                            <img src="{{ asset('storage/' . $emp->profile_photo) }}" alt="{{ $emp->full_name }}" class="w-full h-full object-cover">
                                        @else
                                            <span class="font-bold text-[11px] text-slate-600">{{ substr($emp->full_name, 0, 2) }}</span>
                                        @endif
                                    </div>
                                    <div>
                                        <a href="{{ route('finance.salaries.show', ['id' => $emp->id, 'month' => $selectedMonth]) }}" class="font-bold text-slate-900 hover:text-[#E4262A] transition">
                                            {{ $emp->full_name }}
                                        </a>
                                        <div class="text-[10px] text-slate-600">{{ $emp->user?->email }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- 4. Designation -->
                            <td class="py-3 px-3 text-slate-600 max-w-[140px] truncate" title="{{ $emp->job_position }}">
                                {{ $emp->job_position ?? 'Staff' }}
                            </td>

                            <!-- 5. Protected Basic Salary -->
                            <td class="py-3 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1" title="Protected Basic Salary">
                                    {{ number_format($row->basic_salary, 2) }}
                                </span>
                            </td>

                            <!-- 6. Allowances -->
                            <td class="py-3 px-3 text-right font-mono text-slate-600 whitespace-nowrap">
                                {{ number_format($row->allowances, 2) }}
                            </td>

                            <!-- 7. Attendance Count -->
                            <td class="py-3 px-2 text-center font-mono">
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                    {{ $row->attendance_count }}
                                </span>
                            </td>

                            <!-- 8. Required Office Hours -->
                            <td class="py-3 px-2 text-center font-mono text-slate-500">
                                {{ number_format($row->required_hours, 1) }}h
                            </td>

                            <!-- 9. Actual Office Hours -->
                            <td class="py-3 px-2 text-center font-mono font-semibold {{ $row->reduction_applied ? 'text-amber-600' : 'text-emerald-700' }}">
                                {{ number_format($row->actual_hours, 1) }}h
                                @if($row->reduction_applied)
                                    <span class="inline-block text-[9px] font-bold text-amber-700 bg-amber-50 px-1 rounded" title="Actual hours < Required hours (-50% OT/Night applied)">
                                        &darr; 50%
                                    </span>
                                @endif
                            </td>

                            <!-- 10. OT Amount -->
                            <td class="py-3 px-3 text-right font-mono whitespace-nowrap">
                                <span class="{{ $row->reduction_applied ? 'text-amber-700 font-bold' : 'text-slate-700' }}">
                                    {{ number_format($row->ot_amount, 2) }}
                                </span>
                            </td>

                            <!-- 11. Night Payment -->
                            <td class="py-3 px-3 text-right font-mono whitespace-nowrap">
                                <span class="{{ $row->reduction_applied ? 'text-amber-700 font-bold' : 'text-slate-700' }}">
                                    {{ number_format($row->night_payment, 2) }}
                                </span>
                            </td>

                            <!-- 11b. Work-from-Home (WFH) Payment -->
                            <td class="py-3 px-3 text-right font-mono whitespace-nowrap">
                                <span class="{{ $row->reduction_applied ? 'text-amber-700 font-bold' : 'text-slate-700' }}" title="{{ number_format($row->wfh_hours, 1) }} remote hrs">
                                    {{ number_format($row->wfh_payment, 2) }}
                                </span>
                            </td>

                            <!-- 12. Deductions -->
                            <td class="py-3 px-3 text-right font-mono text-rose-600 whitespace-nowrap">
                                {{ number_format($row->deductions, 2) }}
                            </td>

                            <!-- 13. Gross Salary -->
                            <td class="py-3 px-3 text-right font-mono font-semibold text-slate-800 whitespace-nowrap">
                                {{ number_format($row->gross_salary, 2) }}
                            </td>

                            <!-- 14. Net Salary -->
                            <td class="py-3 px-3 text-right font-mono font-extrabold text-slate-950 bg-slate-50/50 whitespace-nowrap">
                                {{ number_format($row->net_salary, 2) }}
                            </td>

                            <!-- 15. Payment Status -->
                            <td class="py-3 px-2 text-center whitespace-nowrap">
                                @if($row->payment_status === 'paid')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        Paid
                                    </span>
                                @elseif($row->payment_status === 'approved')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                        Approved
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        Pending
                                    </span>
                                @endif
                            </td>

                            <!-- 16. Actions -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('finance.salaries.show', ['id' => $emp->id, 'month' => $selectedMonth]) }}"
                                       class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                       title="View Salary Breakdown">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="{{ route('finance.adjustments.index', ['employee_id' => $emp->id, 'month' => $selectedMonth]) }}"
                                       class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-blue-700 transition"
                                       title="Edit Salary Adjustments">
                                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                                    </a>
                                    @if($row->record && $row->record->payslip)
                                        <a href="{{ route('employee.payslips.print', $row->record->payslip->id) }}" target="_blank"
                                           class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-purple-700 transition"
                                           title="Generate Payslip">
                                            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="py-8 text-center text-slate-400">
                                No employee salary records found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- PAGINATION -->
        <div class="p-4 border-t border-slate-200 bg-slate-50/50">
            {{ $employees->links() }}
        </div>
    </div>

</div>
@endsection

