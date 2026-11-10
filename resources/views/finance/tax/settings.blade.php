@extends('finance.layouts.app', ['title' => 'Statutory Tax Settings & Slabs', 'headerTitle' => 'Statutory Tax Rules Configuration'])

@section('content')
<div class="space-y-6">

    <!-- HEADER -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Inland Revenue Department (IRD) Tax Configuration</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Statutory parameters for Sri Lankan APIT progressive brackets, Corporate Income Tax, and Value Added Tax.
            </p>
        </div>

        <a href="{{ route('finance.tax.index') }}" class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 flex items-center gap-1.5">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Back to Tax Overview
        </a>
    </div>

    <!-- SRI LANKAN APIT PROGRESSIVE BRACKETS EXPLANATION CARD -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
        <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
            <i data-lucide="info" class="w-5 h-5 text-blue-600"></i>
            <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Active Sri Lankan APIT Progressive Tax Slabs Structure</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <span class="text-[10px] font-bold uppercase text-slate-500 block">Exempt Base</span>
                <span class="text-base font-extrabold text-emerald-700 font-mono">0.00%</span>
                <p class="text-[11px] text-slate-600 mt-1">First LKR 100,000 / month (LKR 1,200,000 / yr) is fully tax-free.</p>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <span class="text-[10px] font-bold uppercase text-slate-500 block">Tier 1 to 3</span>
                <span class="text-base font-extrabold text-blue-700 font-mono">6% &bull; 12% &bull; 18%</span>
                <p class="text-[11px] text-slate-600 mt-1">Incremental monthly slabs of LKR 41,667 each up to LKR 225,000.</p>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <span class="text-[10px] font-bold uppercase text-slate-500 block">Tier 4 to 5</span>
                <span class="text-base font-extrabold text-amber-700 font-mono">24% &bull; 30%</span>
                <p class="text-[11px] text-slate-600 mt-1">Progressive slabs between LKR 225,000 and LKR 308,333.</p>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <span class="text-[10px] font-bold uppercase text-slate-500 block">Maximum Tier</span>
                <span class="text-base font-extrabold text-rose-700 font-mono">36.00%</span>
                <p class="text-[11px] text-slate-600 mt-1">Applicable to all taxable employment earnings exceeding LKR 308,333 / month.</p>
            </div>
        </div>
    </div>

    <!-- RULES TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">Tax Head / Title</th>
                        <th class="py-3 px-3">Tax Type</th>
                        <th class="py-3 px-3 text-center">Standard Rate</th>
                        <th class="py-3 px-3">Effective Range</th>
                        <th class="py-3 px-4">Description / Inland Revenue Basis</th>
                        <th class="py-3 px-2 text-center">Status</th>
                        @if(auth()->user()->isAdmin())
                            <th class="py-3 px-4 text-center">Edit</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($rules as $rule)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-bold text-slate-900">
                                {{ $rule->title }}
                            </td>
                            <td class="py-3 px-3">
                                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                    {{ ucwords(str_replace('_', ' ', $rule->tax_type)) }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center font-mono font-bold text-slate-900">
                                {{ $rule->standard_rate_percent ? $rule->standard_rate_percent.'%' : 'Progressive' }}
                            </td>
                            <td class="py-3 px-3 font-mono text-slate-600 text-[11px]">
                                {{ \Carbon\Carbon::parse($rule->effective_from)->format('d M Y') }}
                                &rarr; {{ $rule->effective_to ? \Carbon\Carbon::parse($rule->effective_to)->format('d M Y') : 'Present' }}
                            </td>
                            <td class="py-3 px-4 text-slate-600 max-w-sm truncate" title="{{ $rule->description }}">
                                {{ $rule->description }}
                            </td>
                            <td class="py-3 px-2 text-center">
                                @if($rule->is_active)
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Active</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Inactive</span>
                                @endif
                            </td>
                            @if(auth()->user()->isAdmin())
                                <td class="py-3 px-4 text-center">
                                    <button @click="$dispatch('open-edit-rule-modal', {
                                                id: {{ $rule->id }},
                                                title: '{{ addslashes($rule->title) }}',
                                                rate: {{ $rule->standard_rate_percent ?? 0 }},
                                                from: '{{ $rule->effective_from }}',
                                                to: '{{ $rule->effective_to ?? '' }}',
                                                desc: '{{ addslashes($rule->description ?? '') }}',
                                                active: {{ $rule->is_active ? 'true' : 'false' }}
                                            })"
                                            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px]">
                                        Edit
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                No tax rules found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- EDIT RULE MODAL (ADMIN ONLY) -->
    @if(auth()->user()->isAdmin())
        <div x-data="{ open: false, rule: {} }"
             @open-edit-rule-modal.window="open = true; rule = $event.detail"
             x-show="open"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="open = false" class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-2xl space-y-4 text-xs">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Edit Statutory Tax Rule</h3>
                    <button @click="open = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" :action="'{{ url('finance/tax/rules') }}/' + rule.id" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tax Head Title *</label>
                        <input type="text" name="title" :value="rule.title" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Standard Rate (%)</label>
                        <input type="number" step="0.01" name="standard_rate_percent" :value="rule.rate" placeholder="Leave blank if progressive"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-800">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Effective From *</label>
                            <input type="date" name="effective_from" :value="rule.from" required
                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Effective To</label>
                            <input type="date" name="effective_to" :value="rule.to"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Statutory Basis / Description</label>
                        <textarea name="description" rows="3" :value="rule.desc"
                                  class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800"></textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="rule-active" name="is_active" value="1" :checked="rule.active"
                               class="rounded border-slate-300 text-[#E4262A] focus:ring-[#E4262A]">
                        <label for="rule-active" class="font-bold text-slate-700">Active and currently enforceable</label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="open = false" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#E4262A] text-white font-bold hover:bg-[#c71d21]">
                            Save Rule Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
@endsection

