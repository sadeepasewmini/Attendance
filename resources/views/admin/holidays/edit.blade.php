<x-app-layout>
    <x-slot name="header">Edit Holiday</x-slot>

    <div class="max-w-2xl mx-auto space-y-6">
        <x-page-banner
            title="Edit Holiday: {{ $holiday->name }}"
            subtitle="Update the holiday name, period dates, type, description, or active status."
            icon="calendar-cog"
            badge="Holiday Management &bull; Edit"
        >
            <x-slot:actions>
                <a href="{{ route('admin.holidays.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                    <span>Back to Holidays</span>
                </a>
            </x-slot:actions>
        </x-page-banner>

        <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs p-5 sm:p-7">
            @include('admin.holidays.partials.form', [
                'holiday' => $holiday,
                'action' => route('admin.holidays.update', $holiday),
                'method' => 'PUT',
                'submitLabel' => 'Update Holiday',
                'inModal' => false,
            ])
        </div>
    </div>
</x-app-layout>
