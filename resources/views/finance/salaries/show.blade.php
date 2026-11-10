@extends('finance.layouts.app', ['title' => "Salary Breakdown: {$employee->full_name}", 'headerTitle' => 'Employee Compensation Profile'])

@section('content')
<div class="space-y-6">

    <!-- BREADCRUMB & BACK -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-xs">
            <a href="{{ route('finance.salaries.index', ['month' => $selectedMonth]) }}" class="text-slate-500 hover:text-slate-900 flex items-center gap-1 font-medium">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Back to Employee Salaries
            </a>
            <span class="text-slate-300">/</span>
            <span class="font-bold text-slate-800">{{ $employee->full_name }} ({{ $employee->employee_id }})</span>
        </div>

        <form method="GET" action="{{ route('finance.salaries.show', $employee->id) }}" class="flex items-center gap-2">
            <input type="month" name="month" value="{{ $selectedMonth }}"
                   class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-semibold hover:bg-[#c71d21] transition shadow-xs">
                Switch Month
            </button>
        </form>
    </div>

    <!-- EMPLOYEE PROFILE HEADER CARD -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center overflow-hidden shrink-0 shadow-inner">
                @if($employee->profile_photo)
                    <img src="{{ asset('storage/' . $employee->profile_photo) }}" alt="{{ $employee->full_name }}" class="w-full h-full object-cover">
                @else
                    <span class="font-extrabold text-xl text-slate-500">{{ substr($employee->full_name, 0, 2) }}</span>
                @endif
            </div>
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">{{ $employee->full_name }}</h2>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold {{ $employee->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                        {{ ucfirst($employee->status) }}
                    </span>
                </div>
                <div class="text-xs text-slate-500 mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span>ID: <strong class="text-slate-800 font-mono">{{ $employee->employee_id }}</strong></span>
                    <span>Role: <strong class="text-slate-800">{{ $employee->job_position ?? 'Staff' }}</strong></span>
                    <span>Joined: <strong class="text-slate-800">{{ ($employee->joining_date ?? $employee->joined_date) ? \Carbon\Carbon::parse($employee->joining_date ?? $employee->joined_date)->format('d M Y') : 'N/A' }}</strong></span>
                    <span>Bank: <strong class="text-slate-800">{{ $employee->salaryStructure?->bank_name ?? 'Commercial Bank' }}</strong></span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <!-- Salary Revision Button -->
            <button @click="$dispatch('open-revision-modal')"
                    class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-xs flex items-center gap-2">
                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i> Request Base Salary Revision
            </button>

            @if($record && $record->payslip)
                <a href="{{ route('employee.payslips.print', $record->payslip->id) }}" target="_blank"
                   class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold transition shadow-xs flex items-center gap-2">
                    <i data-lucide="printer" class="w-3.5 h-3.5"></i> Print Official Payslip
                </a>
            @endif
        </div>
    </div>

    <!-- 3 MAIN BREAKDOWN CARDS -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- CARD 1: ATTENDANCE METRICS -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i data-lucide="calendar-clock" class="w-4 h-4 text-blue-600"></i>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Monthly Attendance</h3>
                </div>
                <span class="text-xs font-bold text-slate-500 font-mono">
                    {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}
                </span>
            </div>

            <div class="space-y-2.5 text-xs">
                <div class="flex justify-between py-1 border-b border-slate-50">
                    <span class="text-slate-500">Scheduled Working Days</span>
                    <span class="font-bold font-mono text-slate-800">{{ $breakdown['scheduled_working_days'] }} days</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-50">
                    <span class="text-slate-500">Present Days</span>
                    <span class="font-bold font-mono text-emerald-700">{{ $breakdown['present_days'] }} days</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-50">
                    <span class="text-slate-500">Absent Days</span>
                    <span class="font-bold font-mono text-rose-600">{{ $breakdown['absent_days'] }} days</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-50">
                    <span class="text-slate-500">Approved Leave Days</span>
                    <span class="font-bold font-mono text-blue-700">{{ $breakdown['approved_leave_days'] }} days</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-50">
                    <span class="text-slate-500">Late Days</span>
                    <span class="font-bold font-mono text-amber-600">{{ $breakdown['late_days'] }} days</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-50">
                    <span class="text-slate-500">Off Days / Worked Off Days</span>
                    <span class="font-bold font-mono text-slate-800">{{ $breakdown['off_days'] }} / {{ $breakdown['off_days_worked'] }} days</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-50">
                    <span class="text-slate-500">Work-from-Home (WFH)</span>
                    <span class="font-bold font-mono text-purple-700">{{ number_format($breakdown['remote_hours'], 1) }} hrs</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-50 bg-slate-50/50 px-2 rounded-lg">
                    <span class="font-semibold text-slate-700">Required Office Hours (9am-5pm)</span>
                    <span class="font-extrabold font-mono text-slate-900">{{ number_format($breakdown['required_office_hours'], 1) }} hrs</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-50 bg-slate-50/50 px-2 rounded-lg">
                    <span class="font-semibold text-slate-700">Actual Office Hours Worked</span>
                    <span class="font-extrabold font-mono {{ $breakdown['ot_night_reduction_applied'] ? 'text-amber-600' : 'text-emerald-700' }}">
                        {{ number_format($breakdown['actual_office_hours'], 1) }} hrs
                    </span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-slate-500">Attendance Percentage</span>
                    <span class="font-bold font-mono text-slate-900">{{ $breakdown['attendance_percentage'] ?? round(($breakdown['actual_office_hours'] / max(1, $breakdown['required_office_hours'])) * 100, 1) }}%</span>
                </div>
            </div>

            <!-- Attendance rule evaluation -->
            @if($breakdown['ot_night_reduction_applied'])
                <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900">
                    <div class="flex items-center gap-1.5 font-bold mb-1">
                        <i data-lucide="alert-triangle" class="w-3.5 h-3.5 text-amber-600"></i>
                        <span>50% Adjustment Rule Triggered</span>
                    </div>
                    <p class="text-[11px] leading-relaxed">
                        Actual hours ({{ number_format($breakdown['actual_office_hours'], 1) }}h) are less than Required hours ({{ number_format($breakdown['required_office_hours'], 1) }}h).
                        A 50% deduction was applied to Overtime (OT), Work-From-Home (WFH), and Overnight pay. Basic Salary remains 100% unchanged.
                    </p>
                </div>
            @else
                <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-xs text-emerald-900">
                    <div class="flex items-center gap-1.5 font-bold mb-1">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>Office Hours Fulfilled (100% Payable)</span>
                    </div>
                    <p class="text-[11px] leading-relaxed">
                        Office hours met or exceeded the requirement. Full 100% Overtime, Work-from-Home, and Overnight payments are payable.
                    </p>
                </div>
            @endif
        </div>

        <!-- CARD 2: MONTHLY EARNINGS -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i data-lucide="plus-circle" class="w-4 h-4 text-emerald-600"></i>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Monthly Earnings</h3>
                </div>
                <span class="text-xs font-bold text-emerald-700 font-mono">
                    LKR {{ number_format($breakdown['gross_salary'], 2) }}
                </span>
            </div>

            <div class="space-y-2.5 text-xs">
                <!-- Basic Salary -->
                <div class="flex justify-between py-2 border-b border-slate-100 bg-slate-50/60 px-2 rounded-lg">
                    <div>
                        <div class="font-bold text-slate-900">Basic Salary</div>
                        <div class="text-[10px] text-emerald-600 font-semibold">Protected Component</div>
                    </div>
                    <div class="font-mono font-extrabold text-slate-900 text-right">
                        LKR {{ number_format($breakdown['basic_salary'], 2) }}
                    </div>
                </div>

                <!-- Allowances -->
                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-600">Fixed Allowances</span>
                    <span class="font-mono font-bold text-slate-800">LKR {{ number_format($breakdown['fixed_allowances'] ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-600">Monthly Variable Allowances</span>
                    <span class="font-mono font-bold text-slate-800">LKR {{ number_format($breakdown['monthly_allowances'] ?? ($breakdown['allowances_total'] ?? 0), 2) }}</span>
                </div>

                <!-- Overtime -->
                <div class="flex justify-between py-2 border-b border-slate-50 bg-slate-50/30 px-2 rounded-lg">
                    <div>
                        <div class="font-semibold text-slate-800">Overtime ({{ number_format($breakdown['ot_hours'], 1) }} hrs)</div>
                        @if($breakdown['ot_night_reduction_applied'])
                            <div class="text-[10px] text-amber-700">Orig: LKR {{ number_format($breakdown['ot_payment_before_adjustment'] ?? ($breakdown['ot_payment_original'] ?? 0), 2) }} (-50%)</div>
                        @endif
                    </div>
                    <div class="font-mono font-extrabold text-slate-900 text-right">
                        LKR {{ number_format($breakdown['ot_payment_final'], 2) }}
                    </div>
                </div>

                <!-- Night Work -->
                <div class="flex justify-between py-2 border-b border-slate-50 bg-slate-50/30 px-2 rounded-lg">
                    <div>
                        <div class="font-semibold text-slate-800">Overnight Pay ({{ $breakdown['night_work_days'] }} distinct days)</div>
                        @if($breakdown['ot_night_reduction_applied'])
                            <div class="text-[10px] text-amber-700">Orig: LKR {{ number_format($breakdown['night_payment_before_adjustment'] ?? ($breakdown['night_payment_original'] ?? 0), 2) }} (-50%)</div>
                        @endif
                    </div>
                    <div class="font-mono font-extrabold text-slate-900 text-right">
                        LKR {{ number_format($breakdown['night_payment_final'], 2) }}
                    </div>
                </div>

                <!-- Work-from-Home (WFH) -->
                <div class="flex justify-between py-2 border-b border-slate-50 bg-slate-50/30 px-2 rounded-lg">
                    <div>
                        <div class="font-semibold text-slate-800">Work-from-Home ({{ number_format($breakdown['remote_hours'], 1) }} hrs)</div>
                        @if($breakdown['ot_night_reduction_applied'])
                            <div class="text-[10px] text-amber-700">Orig: LKR {{ number_format($breakdown['remote_payment_before_adjustment'], 2) }} (-50%)</div>
                        @endif
                    </div>
                    <div class="font-mono font-extrabold text-slate-900 text-right">
                        LKR {{ number_format($breakdown['remote_payment_final'], 2) }}
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 flex justify-between font-bold text-sm">
                    <span class="text-slate-900">Total Gross Earnings</span>
                    <span class="font-mono text-blue-700">LKR {{ number_format($breakdown['gross_salary'], 2) }}</span>
                </div>
            </div>
        </div>

        <!-- CARD 3: DEDUCTIONS & NET SALARY -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i data-lucide="minus-circle" class="w-4 h-4 text-rose-600"></i>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Monthly Deductions</h3>
                </div>
                <span class="text-xs font-bold text-rose-600 font-mono">
                    LKR {{ number_format($breakdown['total_deductions'], 2) }}
                </span>
            </div>

            <div class="space-y-2.5 text-xs">
                <!-- OT/Night/WFH Reduction adjustment note -->
                @if($breakdown['ot_night_reduction_applied'])
                    <div class="flex justify-between py-1.5 border-b border-slate-50 text-amber-700">
                        <span>Attendance Shortage Adjustment (OT/Night/WFH)</span>
                        <span class="font-mono font-bold">- LKR {{ number_format($breakdown['attendance_adjustments_total'], 2) }}</span>
                    </div>
                @endif

                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-600">Employee APIT (Income Tax)</span>
                    <span class="font-mono font-bold text-rose-600">LKR {{ number_format($breakdown['employee_tax'], 2) }}</span>
                </div>

                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-600">EPF Employee Contribution (8%)</span>
                    <span class="font-mono font-bold text-slate-700">
                        LKR {{ number_format($breakdown['basic_salary'] * 0.08, 2) }}
                    </span>
                </div>

                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-600">Advance / Loan Recovery</span>
                    <span class="font-mono font-bold text-slate-700">LKR {{ number_format($breakdown['loan_deductions'] ?? 0, 2) }}</span>
                </div>

                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-600">Other Authorized Deductions</span>
                    <span class="font-mono font-bold text-slate-700">LKR {{ number_format($breakdown['other_deductions'] ?? ($breakdown['authorized_deductions_total'] ?? 0), 2) }}</span>
                </div>

                <!-- FINAL NET SALARY BANNER -->
                <div class="mt-4 p-4 rounded-xl bg-slate-900 text-white space-y-2">
                    <div class="flex justify-between text-xs text-slate-400">
                        <span>Gross Earnings</span>
                        <span class="font-mono text-slate-200">LKR {{ number_format($breakdown['gross_salary'], 2) }}</span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-400">
                        <span>Total Deductions</span>
                        <span class="font-mono text-rose-300">- LKR {{ number_format($breakdown['total_deductions'], 2) }}</span>
                    </div>
                    <div class="pt-2 border-t border-slate-700 flex justify-between items-center">
                        <span class="text-xs font-bold uppercase tracking-wider text-white">Net Payable</span>
                        <span class="text-lg font-mono font-extrabold text-emerald-400">
                            LKR {{ number_format($breakdown['net_salary'], 2) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- BASIC SALARY REVISION HISTORY -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Basic Salary Revision Audit History</h3>
                <p class="text-xs text-slate-500">Every change to base salary requires admin authorization and is permanently logged.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-800">
                {{ $revisions->count() }} Revisions Recorded
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider">
                        <th class="py-2.5 px-3">Date</th>
                        <th class="py-2.5 px-3">Effective Date</th>
                        <th class="py-2.5 px-3 text-right">Old Basic</th>
                        <th class="py-2.5 px-3 text-right">New Basic</th>
                        <th class="py-2.5 px-3">Reason</th>
                        <th class="py-2.5 px-3">Requested By</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3">Approved / Rejected By</th>
                        @if(auth()->user()->isAdmin())
                            <th class="py-2.5 px-3 text-center">Admin Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($revisions as $rev)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-3 text-slate-500 font-mono">{{ $rev->created_at->format('d M Y') }}</td>
                            <td class="py-3 px-3 font-semibold text-slate-900 font-mono">{{ \Carbon\Carbon::parse($rev->effective_date)->format('d M Y') }}</td>
                            <td class="py-3 px-3 text-right font-mono text-slate-500">LKR {{ number_format($rev->old_basic_salary, 2) }}</td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-emerald-700">LKR {{ number_format($rev->new_basic_salary, 2) }}</td>
                            <td class="py-3 px-3 text-slate-600 max-w-xs truncate" title="{{ $rev->reason }}">{{ $rev->reason }}</td>
                            <td class="py-3 px-3 text-slate-700 font-medium">{{ $rev->requester?->name ?? 'System' }}</td>
                            <td class="py-3 px-3">
                                @if($rev->status === 'approved')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Approved</span>
                                @elseif($rev->status === 'rejected')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Rejected</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pending Review</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-slate-700">{{ $rev->approver?->name ?? '-' }}</td>
                            @if(auth()->user()->isAdmin())
                                <td class="py-3 px-3 text-center">
                                    @if($rev->status === 'pending')
                                        <div class="flex items-center justify-center gap-2">
                                            <form method="POST" action="{{ route('finance.revisions.approve', $rev->id) }}">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700 shadow-2xs">
                                                    Approve
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('finance.revisions.reject', $rev->id) }}">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded bg-rose-600 text-white text-[11px] font-bold hover:bg-rose-700 shadow-2xs">
                                                    Reject
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-xs">Processed</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 9 : 8 }}" class="py-6 text-center text-slate-400">
                                No salary revision requests recorded for this employee.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SALARY REVISION MODAL -->
    <div x-data="{ open: false }"
         @open-revision-modal.window="open = true"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="open = false" class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i data-lucide="shield-check" class="w-5 h-5 text-[#E4262A]"></i>
                    <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Request Basic Salary Revision</h3>
                </div>
                <button @click="open = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('finance.salaries.requestRevision', $employee->id) }}" class="space-y-4 text-xs">
                @csrf

                <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-amber-900">
                    <strong class="font-bold">Important Audit Rule:</strong>
                    Basic Salary is a protected contract component. Revisions require Administrator sign-off and create an auditable salary revision entry.
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Current Basic Salary</label>
                        <input type="text" disabled value="LKR {{ number_format($breakdown['basic_salary'], 2) }}"
                               class="w-full px-3 py-2 rounded-lg bg-slate-100 border border-slate-200 font-mono font-bold text-slate-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">New Basic Salary (LKR) *</label>
                        <input type="number" step="0.01" name="new_basic_salary" required placeholder="e.g. 150000"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">New Fixed Allowances</label>
                        <input type="number" step="0.01" name="new_fixed_allowances" value="{{ $employee->salaryStructure?->fixed_allowances ?? 0 }}"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Effective Date *</label>
                        <input type="date" name="effective_date" value="{{ date('Y-m-01') }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Justification / Reason *</label>
                    <textarea name="reason" rows="3" required placeholder="State promotion, annual appraisal, contract adjustment, or market benchmarking reason..."
                              class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="open = false" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#E4262A] text-white font-bold hover:bg-[#c71d21] shadow-xs">
                        Submit Revision Request
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

