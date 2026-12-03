<x-app-layout>
    <x-slot name="header">Staff &bull; Extra Work Details</x-slot>

    <div class="max-w-4xl mx-auto space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0">
        <x-page-banner 
            title="Extra Work Record Details"
            subtitle="{{ $extraWork->employee->full_name }} &bull; {{ $extraWork->work_date->format('M d, Y') }} &bull; {{ $extraWork->hours_worked }} Hours Logged"
            icon="briefcase"
            badge="Extra Work Inspection"
            badge-icon="clock"
        >
            <x-slot:actions>
                <a href="{{ route('staff.extra-work.index') }}" 
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white text-[#0F766E] hover:bg-[#D9EFEC] text-xs font-bold border border-white/80 transition-all min-h-[42px] sm:min-h-0 text-center shadow-xs">
                    <x-icon name="arrow-left" class="w-4 h-4 text-[#0F766E] shrink-0" />
                    <span>Back to Logs</span>
                </a>
            </x-slot:actions>
        </x-page-banner>

        @php
            $typeBadge = $extraWork->type_badge;
            $statusBadge = $extraWork->status_badge;
        @endphp

        <div class="bg-white rounded-2xl border border-[#D5E0E3] p-4 sm:p-6 lg:p-8 shadow-xs space-y-5 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 pb-5 sm:pb-6 border-b border-[#D5E0E3] min-w-0">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <img src="{{ $extraWork->employee->avatar_url }}" alt="" class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover ring-2 ring-[#D5E0E3] shrink-0">
                    <div class="min-w-0">
                        <h3 class="text-base sm:text-lg font-bold text-[#12303A] truncate">{{ $extraWork->employee->full_name }}</h3>
                        <p class="text-xs text-[#50626B] font-mono truncate">{{ $extraWork->employee->employee_id }} &bull; {{ $extraWork->employee->job_position }}</p>
                    </div>
                </div>
                <div class="self-start sm:self-auto shrink-0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                        <span>{{ $statusBadge['icon'] }}</span>
                        <span>{{ $statusBadge['label'] }}</span>
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-6 py-4 sm:py-6 border-b border-[#D5E0E3] text-xs">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase text-[#50626B] tracking-wider">Date of Work</p>
                    <p class="font-bold text-[#12303A] text-sm mt-1">{{ $extraWork->work_date->format('M d, Y') }} ({{ $extraWork->work_date->format('l') }})</p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase text-[#50626B] tracking-wider">Work Category</p>
                    <p class="font-bold text-[#12303A] text-sm mt-1">{{ $typeBadge['icon'] }} {{ $typeBadge['label'] }}</p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase text-[#50626B] tracking-wider">Time Window</p>
                    <p class="font-bold font-mono text-[#12303A] text-sm mt-1">
                        {{ \Carbon\Carbon::parse($extraWork->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($extraWork->end_time)->format('h:i A') }}
                    </p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase text-[#50626B] tracking-wider">Duration</p>
                    <p class="font-bold font-mono text-[#0F766E] text-sm mt-1">{{ $extraWork->formatted_duration }} ({{ number_format($extraWork->duration_hours, 2) }} hrs)</p>
                </div>
            </div>

            <div class="py-4 sm:py-6 border-b border-[#D5E0E3] min-w-0">
                <p class="text-xs font-semibold uppercase text-[#50626B] tracking-wider">Work Description / Reason</p>
                <p class="text-xs text-[#12303A] leading-relaxed mt-1.5 bg-[#F1F5F6] p-3.5 sm:p-4 rounded-xl border border-[#D5E0E3] break-words">
                    {{ $extraWork->reason }}
                </p>
            </div>

            @if($extraWork->attendance)
                <div class="py-4 sm:py-6 border-b border-[#D5E0E3] min-w-0">
                    <p class="text-xs font-semibold uppercase text-[#50626B] tracking-wider mb-2">Linked Office Attendance on This Day</p>
                    <div class="p-3.5 sm:p-4 rounded-xl bg-[#F1F5F6] border border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-bold text-[#12303A]">Office Attendance:</span>
                            <span class="font-mono text-[#50626B] ml-1">
                                {{ $extraWork->attendance->check_in ? \Carbon\Carbon::parse($extraWork->attendance->check_in)->format('h:i A') : '--' }}
                                &rarr;
                                {{ $extraWork->attendance->check_out ? \Carbon\Carbon::parse($extraWork->attendance->check_out)->format('h:i A') : '--' }}
                            </span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#DDF3E6] text-[#14683A] border border-[#C3EAD2] self-start sm:self-auto">
                            {{ ucfirst($extraWork->attendance->status) }} ({{ number_format($extraWork->attendance->working_hours, 1) }}h)
                        </span>
                    </div>
                </div>
            @endif

            @if($extraWork->actionedByUser || $extraWork->admin_notes)
                <div class="pt-2 text-xs text-[#50626B] space-y-1">
                    @if($extraWork->actionedByUser)
                        <div class="flex items-center justify-between">
                            <span>Supervised / Actioned by: <strong class="text-[#12303A]">{{ $extraWork->actionedByUser->name }}</strong></span>
                            @if($extraWork->actioned_at)
                                <span class="font-mono">{{ $extraWork->actioned_at->format('M d, Y h:i A') }}</span>
                            @endif
                        </div>
                    @endif
                    @if($extraWork->admin_notes)
                        <p class="text-[#12303A] italic bg-[#F1F5F6] p-2.5 rounded-lg border border-[#D5E0E3]">
                            "{{ $extraWork->admin_notes }}"
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
