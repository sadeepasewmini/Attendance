<x-app-layout>
    <x-slot name="header">Add Holiday</x-slot>

    <div class="max-w-2xl mx-auto space-y-6">
        <x-page-banner
            title="Create New Holiday"
            subtitle="Define a single-day holiday or a continuous multi-day holiday period."
            icon="calendar-plus"
            badge="Holiday Management &bull; Create"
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
                'holiday' => null,
                'action' => route('admin.holidays.store'),
                'method' => 'POST',
                'submitLabel' => 'Create Holiday',
                'inModal' => false,
            ])
        </div>
    </div>
</x-app-layout>
