{{--
    Expected Employee Salary Data Fields ($e):
    - id (int|string)
    - name (string)
    - code (string)
    - position (string)
    - status ('active' | 'inactive')
    - basic_salary (float)
    - required_hours (float)
    - actual_hours (float)
    - shortfall_hours (float)
    - ot_rate, ot_worked, ot_amount (float)
    - weekend_rate, weekend_worked, weekend_amount (float)
    - wfh_rate, wfh_worked, wfh_amount (float)
    - night_rate, night_worked, night_amount (float)
    - gross (float)
    - epf (float)
    - penalty (float)
    - net (float)

    Usage:
    @include('salaries._table_light', ['employees' => $employees])
--}}

<style>
    .st-wrapper {
        width: 100%;
        overflow-x: auto;
        background: transparent;
        -webkit-overflow-scrolling: touch;
    }
    .st-card {
        background-color: #ffffff;
        border: 1px solid #e3e9ef;
        border-radius: 14px;
        overflow: hidden;
        min-width: 1000px;
        font-family: 'Segoe UI', Helvetica, Arial, sans-serif;
        color: #0b2a3b;
    }
    .st-table {
        width: 100%;
        border-collapse: collapse;
        font-variant-numeric: tabular-nums;
        text-align: left;
    }
    .st-thead th {
        background-color: #f6f8fa;
        color: #5b6b7a;
        font-size: 12px;
        font-weight: 600;
        text-transform: none;
        letter-spacing: normal;
        padding: 14px 16px;
        border-bottom: 1px solid #edf1f5;
        white-space: nowrap;
    }
    .st-tbody tr {
        border-bottom: 1px solid #edf1f5;
        transition: background-color 0.15s ease;
    }
    .st-tbody tr:last-child {
        border-bottom: none;
    }
    .st-tbody tr:hover {
        background-color: #f3f7fb;
    }
    .st-td {
        padding: 14px 16px;
        vertical-align: middle;
        font-size: 13px;
    }
    .st-align-right {
        text-align: right;
    }
    .st-employee-cell {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .st-avatar {
        width: 40px;
        height: 40px;
        min-width: 40px;
        border-radius: 50%;
        background-color: #0b2a3b;
        color: #ffffff;
        font-size: 15px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        text-transform: uppercase;
    }
    .st-emp-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .st-emp-name-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .st-emp-name {
        font-weight: 700;
        color: #0b2a3b;
        font-size: 14px;
        line-height: 1.3;
    }
    .st-emp-sub {
        font-size: 12px;
        color: #5b6b7a;
        line-height: 1.3;
    }
    .st-pill {
        display: inline-block;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
        border-radius: 9999px;
        line-height: 1.2;
        text-transform: capitalize;
    }
    .st-pill-active {
        background-color: #eaf7f0;
        color: #1f9d62;
        border: 1px solid #c7ebd7;
    }
    .st-pill-inactive {
        background-color: #fdf0f0;
        color: #c62832;
        border: 1px solid #f9d2d4;
    }
    .st-basic-salary {
        font-weight: 700;
        color: #0b2a3b;
        font-size: 13px;
        white-space: nowrap;
    }
    .st-hours-box {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 130px;
    }
    .st-hours-title {
        font-weight: 700;
        color: #0b2a3b;
        font-size: 13px;
    }
    .st-progress-bar {
        width: 100%;
        height: 5px;
        background-color: #edf1f5;
        border-radius: 3px;
        overflow: hidden;
    }
    .st-progress-fill {
        height: 100%;
        border-radius: 3px;
        transition: width 0.3s ease;
    }
    .st-progress-green {
        background-color: #1f9d62;
    }
    .st-progress-red {
        background-color: #e02b35;
    }
    .st-hours-status {
        font-size: 11px;
        font-weight: 600;
        line-height: 1.2;
    }
    .st-text-danger {
        color: #c62832;
    }
    .st-text-success {
        color: #1f9d62;
    }
    .st-earnings-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(115px, 1fr));
        gap: 6px;
    }
    .st-chip {
        padding: 6px 8px;
        border-radius: 8px;
        font-size: 11px;
        line-height: 1.3;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .st-chip-solid {
        background-color: #ffffff;
        border: 1px solid #e3e9ef;
    }
    .st-chip-zero {
        background-color: #fafbfc;
        border: 1px dashed #d7dfe6;
        color: #5b6b7a;
        opacity: 0.85;
    }
    .st-chip-header {
        display: flex;
        align-items: center;
        gap: 5px;
        font-weight: 600;
    }
    .st-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .st-chip-amount {
        font-weight: 700;
        font-size: 11.5px;
        color: #0b2a3b;
    }
    .st-chip-zero .st-chip-amount {
        color: #5b6b7a;
    }
    .st-chip-muted {
        font-size: 10px;
        color: #5b6b7a;
        white-space: nowrap;
    }
    .st-deductions-box {
        display: flex;
        flex-direction: column;
        gap: 3px;
        font-size: 12px;
        min-width: 140px;
    }
    .st-deduction-gross {
        color: #0b2a3b;
        font-weight: 600;
    }
    .st-deduction-item {
        color: #c62832;
        font-weight: 600;
    }
    .st-net-salary {
        font-size: 18px;
        font-weight: 700;
        color: #0b2a3b;
        white-space: nowrap;
    }
    .st-actions-cell {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
    }
    .st-btn-modify {
        background-color: #e02b35;
        color: #ffffff;
        padding: 6px 16px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 9999px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.1s ease;
        line-height: 1.4;
    }
    .st-btn-modify:hover {
        background-color: #c62832;
    }
    .st-btn-modify:focus-visible {
        outline: 2px solid #0b2a3b;
        outline-offset: 2px;
    }
    .st-btn-settings {
        width: 36px;
        height: 36px;
        min-width: 36px;
        border-radius: 50%;
        border: 1px solid #d0d9e2;
        background-color: #ffffff;
        color: #5b6b7a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        cursor: pointer;
        transition: border-color 0.15s ease, color 0.15s ease, background-color 0.15s ease;
    }
    .st-btn-settings:hover {
        border-color: #0b2a3b;
        color: #0b2a3b;
        background-color: #f6f8fa;
    }
    .st-btn-settings:focus-visible {
        outline: 2px solid #0b2a3b;
        outline-offset: 2px;
    }
    .st-empty {
        text-align: center;
        padding: 42px 20px;
        color: #5b6b7a;
        font-size: 14px;
    }
</style>

<div class="st-wrapper">
    <div class="st-card">
        <table class="st-table">
            <thead class="st-thead">
                <tr>
                    <th>Employee</th>
                    <th class="st-align-right">Basic salary</th>
                    <th>Office hours</th>
                    <th>Earnings</th>
                    <th>Deductions</th>
                    <th class="st-align-right">Net salary</th>
                    <th class="st-align-right">Actions</th>
                </tr>
            </thead>
            <tbody class="st-tbody">
                @forelse($employees as $e)
                    @php
                        $firstInitial = strtoupper(substr(trim($e->name ?? 'E'), 0, 1));
                        $isActive = strtolower($e->status ?? '') === 'active';
                        $actualHours = (float) ($e->actual_hours ?? 0);
                        $requiredHours = (float) ($e->required_hours ?? 0);
                        $shortfallHours = (float) ($e->shortfall_hours ?? 0);
                        $hasShortfall = $shortfallHours > 0.05;
                        $progressPercent = $requiredHours > 0 ? min(100, round(($actualHours / $requiredHours) * 100, 1)) : 0;

                        $earningTypes = [
                            [
                                'key' => 'ot',
                                'label' => 'Overtime',
                                'dot' => '#5b6bd6',
                                'amount' => (float) ($e->ot_amount ?? 0),
                                'rate' => (float) ($e->ot_rate ?? 0),
                                'worked' => (float) ($e->ot_worked ?? 0),
                                'unit' => 'hrs',
                                'rate_unit' => 'hr',
                            ],
                            [
                                'key' => 'weekend',
                                'label' => 'Weekend',
                                'dot' => '#d99a0b',
                                'amount' => (float) ($e->weekend_amount ?? 0),
                                'rate' => (float) ($e->weekend_rate ?? 0),
                                'worked' => (float) ($e->weekend_worked ?? 0),
                                'unit' => 'days',
                                'rate_unit' => 'day',
                            ],
                            [
                                'key' => 'wfh',
                                'label' => 'WFH',
                                'dot' => '#1a8fc4',
                                'amount' => (float) ($e->wfh_amount ?? 0),
                                'rate' => (float) ($e->wfh_rate ?? 0),
                                'worked' => (float) ($e->wfh_worked ?? 0),
                                'unit' => 'days',
                                'rate_unit' => 'day',
                            ],
                            [
                                'key' => 'night',
                                'label' => 'Night',
                                'dot' => '#9b5de5',
                                'amount' => (float) ($e->night_amount ?? 0),
                                'rate' => (float) ($e->night_rate ?? 0),
                                'worked' => (float) ($e->night_worked ?? 0),
                                'unit' => 'days',
                                'rate_unit' => 'day',
                            ],
                        ];
                    @endphp
                    <tr>
                        <!-- 1. Employee -->
                        <td class="st-td">
                            <div class="st-employee-cell">
                                <div class="st-avatar" aria-hidden="true">{{ $firstInitial }}</div>
                                <div class="st-emp-info">
                                    <div class="st-emp-name-row">
                                        <span class="st-emp-name">{{ $e->name }}</span>
                                        <span class="st-pill {{ $isActive ? 'st-pill-active' : 'st-pill-inactive' }}">
                                            {{ $isActive ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                    <div class="st-emp-sub">
                                        {{ $e->code }}, {{ $e->position }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- 2. Basic Salary -->
                        <td class="st-td st-align-right">
                            <span class="st-basic-salary">
                                {{ finance_money($e->basic_salary ?? 0) }}
                            </span>
                        </td>

                        <!-- 3. Office Hours -->
                        <td class="st-td">
                            <div class="st-hours-box">
                                <span class="st-hours-title">
                                    {{ number_format($actualHours, 1) }} / {{ number_format($requiredHours, 1) }} h
                                </span>
                                <div class="st-progress-bar">
                                    <div class="st-progress-fill {{ $hasShortfall ? 'st-progress-red' : 'st-progress-green' }}"
                                         style="width: {{ $progressPercent }}%;"></div>
                                </div>
                                <span class="st-hours-status {{ $hasShortfall ? 'st-text-danger' : 'st-text-success' }}">
                                    @if($hasShortfall)
                                        Shortfall: {{ number_format($shortfallHours, 1) }} h
                                    @else
                                        Hours met
                                    @endif
                                </span>
                            </div>
                        </td>

                        <!-- 4. Earnings (2x2 Grid) -->
                        <td class="st-td">
                            <div class="st-earnings-grid">
                                @foreach($earningTypes as $chip)
                                    @php
                                        $isZero = $chip['amount'] <= 0;
                                        $workedVal = $chip['worked'] == (int) $chip['worked'] ? (int) $chip['worked'] : $chip['worked'];
                                        $unitLabel = ($chip['unit'] === 'days' && $workedVal == 1) ? 'day' : $chip['unit'];
                                    @endphp
                                    <div class="st-chip {{ $isZero ? 'st-chip-zero' : 'st-chip-solid' }}">
                                        <div class="st-chip-header">
                                            <span class="st-dot" style="background-color: {{ $chip['dot'] }};"></span>
                                            <span>{{ $chip['label'] }}</span>
                                        </div>
                                        <span class="st-chip-amount">
                                            {{ finance_money($chip['amount']) }}
                                        </span>
                                        <span class="st-chip-muted">
                                            {{ $workedVal }} {{ $unitLabel }} at {{ finance_money($chip['rate'], showSymbol: false) }}/{{ $chip['rate_unit'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </td>

                        <!-- 5. Deductions -->
                        <td class="st-td">
                            <div class="st-deductions-box">
                                <span class="st-deduction-gross">
                                    Gross: {{ finance_money($e->gross ?? 0) }}
                                </span>
                                <span class="st-deduction-item">
                                    EPF ({{ (float) finance_setting('employee_epf_rate', 8) }}%): - {{ finance_money($e->epf ?? 0) }}
                                </span>
                                @if((float) ($e->penalty ?? 0) > 0)
                                    <span class="st-deduction-item">
                                        Shortfall penalty ({{ (float) finance_setting('office_reduction_penalty_percent', 50) }}%): - {{ finance_money($e->penalty) }}
                                    </span>
                                @endif
                            </div>
                        </td>

                        <!-- 6. Net Salary -->
                        <td class="st-td st-align-right">
                            <span class="st-net-salary">
                                {{ finance_money($e->net ?? 0) }}
                            </span>
                        </td>

                        <!-- 7. Actions -->
                        <td class="st-td st-align-right">
                            <div class="st-actions-cell">
                                <a href="{{ Route::has('salaries.edit') ? route('salaries.edit', $e->id) : (Route::has('admin.finance.salaries.edit') ? route('admin.finance.salaries.edit', $e->id) : url('/admin/finance/salaries/' . $e->id . '/edit')) }}"
                                   class="st-btn-modify">
                                    Modify
                                </a>
                                <a href="{{ Route::has('salaries.settings') ? route('salaries.settings', $e->id) : (Route::has('admin.finance.settings.index') ? route('admin.finance.settings.index') : url('/admin/finance/settings')) }}"
                                   class="st-btn-settings"
                                   aria-label="Settings for {{ $e->name }}">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="3"></circle>
                                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="st-empty">
                            No employees found. Add an employee to see salary details here.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
