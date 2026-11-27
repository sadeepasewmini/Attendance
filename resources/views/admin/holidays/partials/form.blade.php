@props([
    'holiday' => null,
    'action' => route('admin.holidays.store'),
    'method' => 'POST',
    'submitLabel' => 'Save Holiday',
    'inModal' => false,
])

@php
    $initialName = old('name', $holiday?->name ?? '');
    $initialType = old('type', $holiday?->type ?? \App\Models\Holiday::TYPE_PUBLIC);
    $initialStart = old('start_date', $holiday?->start_date?->toDateString() ?? '');
    $initialEnd = old('end_date', $holiday?->end_date?->toDateString() ?? '');
    $initialDesc = old('description', $holiday?->description ?? '');
    $initialStatus = old('status', $holiday?->status ?? \App\Models\Holiday::STATUS_ACTIVE);
    $hasOverlapError = $errors->has('overlap_detected');
@endphp

<form action="{{ $action }}" method="POST"
      x-data="{
          name: @js($initialName),
          type: @js($initialType),
          startDate: @js($initialStart),
          endDate: @js($initialEnd),
          status: @js($initialStatus),
          confirmOverlap: {{ old('confirm_overlap') ? 'true' : 'false' }},

          syncEndDate() {
              if (this.startDate && (!this.endDate || this.endDate < this.startDate)) {
                  this.endDate = this.startDate;
              }
          },

          get isValidRange() {
              return this.startDate && this.endDate && this.endDate >= this.startDate;
          },

          get calendarDaysCount() {
              if (!this.isValidRange) return 0;
              const s = new Date(this.startDate + 'T00:00:00');
              const e = new Date(this.endDate + 'T00:00:00');
              const diffMs = e - s;
              return Math.floor(diffMs / 86400000) + 1;
          },

          get weekdaysAndWeekends() {
              if (!this.isValidRange || this.calendarDaysCount > 366) {
                  return { weekdays: 0, weekends: 0 };
              }
              let weekdays = 0;
              let weekends = 0;
              const s = new Date(this.startDate + 'T00:00:00');
              const e = new Date(this.endDate + 'T00:00:00');
              const cur = new Date(s);
              while (cur <= e) {
                  const day = cur.getDay();
                  if (day === 0 || day === 6) weekends++;
                  else weekdays++;
                  cur.setDate(cur.getDate() + 1);
              }
              return { weekdays, weekends };
          },

          get formattedPeriod() {
              if (!this.isValidRange) return '';
              const opts = { day: 'numeric', month: 'long', year: 'numeric' };
              const s = new Date(this.startDate + 'T00:00:00');
              const e = new Date(this.endDate + 'T00:00:00');
              if (this.startDate === this.endDate) {
                  return s.toLocaleDateString('en-GB', opts);
              }
              if (s.getFullYear() === e.getFullYear() && s.getMonth() === e.getMonth()) {
                  return `${s.getDate()} – ${e.toLocaleDateString('en-GB', opts)}`;
              }
              return `${s.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })} – ${e.toLocaleDateString('en-GB', opts)}`;
          }
      }"
      class="space-y-4">
    @csrf
    @if(strtoupper($method) !== 'POST')
        @method($method)
    @endif

    @if($hasOverlapError)
        <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-xs space-y-2">
            <div class="flex items-start gap-2">
                <x-icon name="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                <div>
                    <p class="font-black">Overlapping Holiday Period Detected</p>
                    <p class="mt-0.5">{{ $errors->first('start_date') }}</p>
                </div>
            </div>
            <label class="flex items-center gap-2 pt-1 cursor-pointer select-none font-bold text-amber-950 dark:text-amber-100">
                <input type="checkbox" name="confirm_overlap" value="1" x-model="confirmOverlap" class="rounded border-amber-400 text-[#C71D21] focus:ring-[#C71D21]">
                <span>I understand these dates overlap — proceed and keep both holidays</span>
            </label>
        </div>
    @endif

    <!-- A. Holiday Name -->
    <div>
        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
            Holiday Name <span class="text-[#C71D21]">*</span>
        </label>
        <input type="text" name="name" x-model="name" required maxlength="191"
               placeholder="e.g. Sinhala &amp; Hindu New Year"
               class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all">
        @error('name')
            <p class="mt-1 text-[11px] font-bold text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <!-- B. Holiday Type & F. Status -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                Holiday Type <span class="text-[#C71D21]">*</span>
            </label>
            <select name="type" x-model="type" required
                    class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all cursor-pointer">
                <option value="public">Public Holiday</option>
                <option value="company">Company Holiday</option>
                <option value="special">Special Holiday</option>
            </select>
            @error('type')
                <p class="mt-1 text-[11px] font-bold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                Status <span class="text-[#C71D21]">*</span>
            </label>
            <select name="status" x-model="status" required
                    class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all cursor-pointer">
                <option value="active">Active (Applies to Attendance &amp; Payroll)</option>
                <option value="inactive">Inactive (Excluded from Calculations)</option>
            </select>
            @error('status')
                <p class="mt-1 text-[11px] font-bold text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- C. Start Date & D. End Date -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                Start Date <span class="text-[#C71D21]">*</span>
            </label>
            <input type="date" name="start_date" x-model="startDate" @change="syncEndDate()" required
                   class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all">
            @error('start_date')
                @if(!$hasOverlapError)
                    <p class="mt-1 text-[11px] font-bold text-rose-600">{{ $message }}</p>
                @endif
            @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                End Date <span class="text-[#C71D21]">*</span>
            </label>
            <input type="date" name="end_date" x-model="endDate" :min="startDate" required
                   class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all">
            @error('end_date')
                <p class="mt-1 text-[11px] font-bold text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Validation Warning if End < Start in client UI -->
    <div x-show="startDate && endDate && endDate < startDate" x-cloak
         class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-xs font-bold flex items-center gap-2">
        <x-icon name="alert-circle" class="w-4 h-4 shrink-0" />
        <span>End Date cannot be earlier than Start Date.</span>
    </div>

    <!-- Live Holiday-Period Preview -->
    <div x-show="isValidRange" x-cloak
         class="p-3.5 rounded-xl border transition-all"
         :class="{
             'bg-blue-50/70 border-blue-200 text-blue-950 dark:bg-blue-950/40 dark:border-blue-800 dark:text-blue-100': type === 'public',
             'bg-emerald-50/70 border-emerald-200 text-emerald-950 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-100': type === 'company',
             'bg-purple-50/70 border-purple-200 text-purple-950 dark:bg-purple-950/40 dark:border-purple-800 dark:text-purple-100': type === 'special',
         }">
        <div class="flex items-start justify-between gap-2">
            <div>
                <span class="text-[10px] font-black uppercase tracking-wider opacity-75 block">Live Holiday-Period Preview</span>
                <p class="text-xs sm:text-sm font-black mt-0.5">
                    Holiday Period: <span x-text="formattedPeriod"></span>
                </p>
                <p class="text-xs font-bold mt-0.5">
                    Total Duration: <span x-text="calendarDaysCount"></span>
                    <span x-text="calendarDaysCount === 1 ? 'Calendar Day' : 'Calendar Days'"></span>
                    <span class="text-[11px] font-medium opacity-80 ml-1"
                          x-text="`(${weekdaysAndWeekends.weekdays} Standard Weekdays excluded · ${weekdaysAndWeekends.weekends} Weekend Days)`"></span>
                </p>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase border border-current/20 bg-white/60 dark:bg-black/20 shrink-0"
                  x-text="type === 'public' ? 'Public' : (type === 'company' ? 'Company' : 'Special')">
            </span>
        </div>
    </div>

    <!-- E. Description -->
    <div>
        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
            Description <span class="text-slate-400 font-normal">(Optional)</span>
        </label>
        <textarea name="description" rows="3" maxlength="1000"
                  placeholder="e.g. Sinhala and Tamil New Year celebrations."
                  class="w-full px-3.5 py-2.5 bg-[#F4F6F8] dark:bg-slate-900 border border-[#DDE4E9] dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all leading-relaxed">{{ $initialDesc }}</textarea>
        @error('description')
            <p class="mt-1 text-[11px] font-bold text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="pt-4 flex flex-col-reverse xs:flex-row items-stretch xs:items-center justify-end gap-2.5 border-t border-[#DDE4E9] dark:border-slate-700">
        @if($inModal)
            <button type="button" @click="$dispatch('close-holiday-modal')"
                    class="px-4 py-2.5 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold border border-[#DDE4E9] dark:border-slate-600 cursor-pointer transition-colors text-center">
                Cancel
            </button>
        @else
            <a href="{{ route('admin.holidays.index') }}"
               class="px-4 py-2.5 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold border border-[#DDE4E9] dark:border-slate-600 text-center transition-colors">
                Cancel
            </a>
        @endif
        <button type="submit"
                :disabled="startDate && endDate && endDate < startDate"
                class="px-5 py-2.5 bg-[#C71D21] hover:bg-[#9F1619] disabled:opacity-50 disabled:cursor-not-allowed active:scale-95 text-white rounded-xl text-xs font-black shadow-sm cursor-pointer transition-all text-center">
            {{ $submitLabel }}
        </button>
    </div>
</form>
