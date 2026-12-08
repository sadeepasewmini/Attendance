<x-app-layout>
    <x-slot name="header">Monthly Report Email</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="Monthly Report Email"
            subtitle="Schedule automated Monthly Work Summary emails (PDF and/or CSV) with To &amp; CC recipients"
            icon="mail"
            badge="System Administration"
        />

        <!-- Settings Navigation Tabs -->
        <div class="flex flex-wrap items-center gap-2 border-b border-[#DDE4E9] pb-3">
            <a href="{{ route('admin.settings.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
                <x-icon name="sliders" class="w-3.5 h-3.5 text-slate-400" />
                <span>General &amp; Organization</span>
            </a>
            <a href="{{ route('admin.settings.email-recipients') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
                <x-icon name="mail" class="w-3.5 h-3.5 text-slate-400" />
                <span>Email Recipients Settings</span>
            </a>
            <a href="{{ route('admin.settings.monthly-report-email') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all bg-[#032E42] text-white shadow-xs flex items-center gap-2">
                <x-icon name="calendar" class="w-3.5 h-3.5 text-[#E4262A]" />
                <span>Monthly Report Email</span>
            </a>
        </div>

        @if(! $pdfLibraryAvailable)
            <div class="p-4 bg-amber-50 border border-amber-300 rounded-2xl flex items-start gap-3 text-amber-900 text-xs font-semibold">
                <x-icon name="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
                <div>
                    <div class="font-bold">PDF library is not installed</div>
                    <p class="text-[11px] font-normal mt-0.5">
                        <code>dompdf/dompdf</code> is not available. Emails configured for PDF or Both will automatically fall back to sending <strong>CSV</strong> instead.
                    </p>
                </div>
            </div>
        @endif

        @if(session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3 text-emerald-800 text-xs font-semibold">
                <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 bg-red-50 border border-red-200 rounded-2xl flex items-center gap-3 text-red-800 text-xs font-semibold">
                <x-icon name="alert-circle" class="w-5 h-5 text-red-600 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 bg-red-50 border border-red-200 rounded-2xl text-red-800 text-xs space-y-1">
                <div class="font-bold flex items-center gap-2">
                    <x-icon name="alert-circle" class="w-4 h-4 text-red-600 shrink-0" />
                    <span>Please correct the errors below:</span>
                </div>
                <ul class="list-disc pl-6 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.settings.monthly-report-email.update') }}"
              method="POST"
              x-data="{
                  period: '{{ old('monthly_report_email_period', $settings['period']) }}',
                  customStart: '{{ old('monthly_report_email_custom_start', $settings['custom_start'] ?? '') }}',
                  customEnd: '{{ old('monthly_report_email_custom_end', $settings['custom_end'] ?? '') }}',
                  previews: {{ json_encode($periodPreviews) }}
              }"
              class="bg-white p-8 rounded-2xl border border-[#DDE4E9] shadow-sm space-y-6">
            @csrf

            <!-- Header & Enable Switch -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#DDE4E9] pb-4">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-[#032E42]">Automated Monthly Work Summary Email</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Automatically sends the previous month's attendance report on the scheduled day and time ({{ $appTimezone }}).
                    </p>
                </div>

                <label class="inline-flex items-center gap-3 cursor-pointer select-none">
                    <input type="hidden" name="monthly_report_email_enabled" value="0">
                    <input type="checkbox"
                           name="monthly_report_email_enabled"
                           value="1"
                           {{ old('monthly_report_email_enabled', $settings['enabled'] ? '1' : '0') === '1' ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-slate-300 text-[#E4262A] focus:ring-[#E4262A]">
                    <span class="text-xs font-bold text-slate-800">Enable Automated Email</span>
                </label>
            </div>

            <!-- Recipients -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                        <span>To Recipients <span class="text-[#E4262A]">*</span></span>
                        <span class="text-[10px] text-emerald-700 font-semibold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">Required when On</span>
                    </label>
                    <input type="text"
                           name="monthly_report_email_to"
                           value="{{ old('monthly_report_email_to', $settings['to']) }}"
                           placeholder="e.g. director@inscript.lk, hr@inscript.lk"
                           class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                    <span class="text-[10px] text-slate-500 mt-1.5 block">
                        Separate multiple email addresses with commas. Duplicates are removed and addresses are lowercased.
                    </span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                        <span>CC Recipients</span>
                        <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">Optional</span>
                    </label>
                    <input type="text"
                           name="monthly_report_email_cc"
                           value="{{ old('monthly_report_email_cc', $settings['cc']) }}"
                           placeholder="e.g. finance@inscript.lk, admin@inscript.lk"
                           class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                    <span class="text-[10px] text-slate-500 mt-1.5 block">
                        Optional comma-separated email addresses to receive a carbon copy (CC).
                    </span>
                </div>
            </div>

            <!-- Schedule, Period & Attachment Format -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Date Period</label>
                    <select name="monthly_report_email_period"
                            x-model="period"
                            class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                        <option value="last_month" {{ old('monthly_report_email_period', $settings['period']) === 'last_month' ? 'selected' : '' }}>Previous month</option>
                        <option value="this_month" {{ old('monthly_report_email_period', $settings['period']) === 'this_month' ? 'selected' : '' }}>This month so far</option>
                        <option value="last_30_days" {{ old('monthly_report_email_period', $settings['period']) === 'last_30_days' ? 'selected' : '' }}>Last 30 days</option>
                        <option value="custom" {{ old('monthly_report_email_period', $settings['period']) === 'custom' ? 'selected' : '' }}>Custom range</option>
                    </select>
                    <span class="text-[10px] text-slate-500 mt-1.5 block">
                        Range sent in each email.
                    </span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Day of Month (1–28)</label>
                    <input type="number"
                           name="monthly_report_email_day"
                           min="1"
                           max="28"
                           required
                           value="{{ old('monthly_report_email_day', $settings['day']) }}"
                           class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                    <span class="text-[10px] text-slate-500 mt-1.5 block">
                        Runs safely on days 1–28 of every month.
                    </span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Send Time ({{ $appTimezone }})</label>
                    <input type="time"
                           name="monthly_report_email_time"
                           required
                           value="{{ old('monthly_report_email_time', $settings['time']) }}"
                           class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                    <span class="text-[10px] text-slate-500 mt-1.5 block">
                        24-hour HH:MM in {{ $appTimezone }}.
                    </span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Attachment Format</label>
                    <select name="monthly_report_email_attachment"
                            class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                        <option value="both" {{ old('monthly_report_email_attachment', $settings['attachment']) === 'both' ? 'selected' : '' }}>Both (PDF &amp; CSV)</option>
                        <option value="pdf" {{ old('monthly_report_email_attachment', $settings['attachment']) === 'pdf' ? 'selected' : '' }}>PDF Only</option>
                        <option value="csv" {{ old('monthly_report_email_attachment', $settings['attachment']) === 'csv' ? 'selected' : '' }}>CSV Only</option>
                    </select>
                    <span class="text-[10px] text-slate-500 mt-1.5 block">
                        Choose which file(s) to attach.
                    </span>
                </div>
            </div>

            <!-- Custom Date Range Inputs -->
            <div x-show="period === 'custom'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-[#F8FAFC] border border-[#DDE4E9] rounded-xl p-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Custom Start Date <span class="text-[#E4262A]">*</span></label>
                    <input type="date"
                           name="monthly_report_email_custom_start"
                           x-model="customStart"
                           value="{{ old('monthly_report_email_custom_start', $settings['custom_start'] ?? '') }}"
                           class="w-full px-3.5 py-2.5 bg-white border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Custom End Date <span class="text-[#E4262A]">*</span></label>
                    <input type="date"
                           name="monthly_report_email_custom_end"
                           x-model="customEnd"
                           value="{{ old('monthly_report_email_custom_end', $settings['custom_end'] ?? '') }}"
                           class="w-full px-3.5 py-2.5 bg-white border border-[#DDE4E9] rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#032E42] focus:border-[#032E42]">
                </div>
            </div>

            <!-- Period Preview & Last Sent Info -->
            @php $activePreview = $periodPreviews[$settings['period']] ?? reset($periodPreviews); @endphp
            <div class="bg-[#F8FAFC] border border-[#DDE4E9] rounded-xl p-4 space-y-2 text-xs text-slate-600">
                <div>
                    <span class="font-bold text-slate-800">If run today, this report would cover:</span>
                    <template x-if="period === 'custom'">
                        <span class="font-semibold text-[#032E42]" x-text="(customStart || '—') + ' to ' + (customEnd || '—')"></span>
                    </template>
                    <template x-if="period !== 'custom'">
                        <span class="font-semibold text-[#032E42]" x-text="previews[period] ? (previews[period].dates + ' (' + previews[period].label + ')') : '{{ $activePreview['dates'] }} ({{ $activePreview['label'] }})'"></span>
                    </template>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-800">Last Sent:</span>
                        @if(! empty($settings['last_sent_at']))
                            <span class="font-mono text-slate-700">{{ $settings['last_sent_at'] }} ({{ $appTimezone }})</span>
                            @if(! empty($settings['last_sent_range']))
                                <span class="ml-2 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                    Last Automated Range: {{ $settings['last_sent_range'] }}
                                </span>
                            @endif
                        @else
                            <span class="text-slate-500">Never sent yet</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-[#DDE4E9] flex items-center justify-end gap-3">
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#032E42] hover:bg-[#022231] text-white text-xs font-bold shadow-sm transition-all cursor-pointer">
                    Save Settings
                </button>
            </div>
        </form>

        <!-- Test Send Card -->
        <div class="bg-white p-6 rounded-2xl border border-[#DDE4E9] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h4 class="text-xs font-black uppercase tracking-wider text-[#032E42]">Test Delivery</h4>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Sends the latest (previous month) Monthly Work Summary to the currently saved To &amp; CC addresses.
                </p>
            </div>

            <form action="{{ route('admin.settings.monthly-report-email.send-now') }}" method="POST">
                @csrf
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-xs font-bold shadow-sm transition-all cursor-pointer whitespace-nowrap">
                    Send Now
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
