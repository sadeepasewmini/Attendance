@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
        title="Create New Project"
        subtitle="Initialize project scope, assign leadership, set target deadlines, and define deliverables."
        icon="folder-plus"
        badge="Task Tracker & Projects • NEW PROJECT REGISTRATION"
    >
        <x-slot:actions>
            <a href="{{ route('tasktracker.projects.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                <span>&larr; Back to Projects</span>
            </a>
        </x-slot:actions>
    </x-page-banner>
@if($errors->any())
        <div class="p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium space-y-1">
            <strong class="font-bold">Please correct the following errors:</strong>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('tasktracker.projects.store') }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-6">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Project Name -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Project Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Website Redesign & CMS Integration" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <!-- Project Code -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Project Code *</label>
                <input type="text" name="code" value="{{ old('code', $suggestedCode ?? '') }}" required placeholder="e.g. PRJ-001" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-mono uppercase focus:ring-2 focus:ring-[#E4262A] outline-none">
                <p class="text-[11px] text-slate-400 mt-1">Auto-generated sequential ID used for task IDs (e.g. PRJ-001-T01). Editable if needed.</p>
            </div>

            <!-- Project Leader -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Designated Project Leader</label>
                <select name="leader_id" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">Select Project Leader (Optional)</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ old('leader_id') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }} ({{ $emp->employee_id }} - {{ $emp->job_position }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Priority -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Priority Level *</label>
                <select name="priority" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none font-semibold">
                    <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Low</option>
                    <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                </select>
            </div>

            <!-- Status -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Initial Status *</label>
                <select name="status" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none font-semibold">
                    <option value="planning" {{ old('status', 'planning') === 'planning' ? 'selected' : '' }}>Planning</option>
                    <option value="not_started" {{ old('status') === 'not_started' ? 'selected' : '' }}>Not Started</option>
                    <option value="in_progress" {{ old('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="on_hold" {{ old('status') === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                </select>
            </div>

            <!-- Start Date -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ old('start_date') }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Expected Deadline -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Expected Deadline</label>
                <input type="date" name="deadline" value="{{ old('deadline') }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Description -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Project Description & Scope</label>
                <textarea name="description" rows="3" placeholder="Outline objectives, deliverables, and requirements..." 
                          class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none leading-relaxed">{{ old('description') }}</textarea>
            </div>

            <!-- Team Members Selection -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-2">Assign Team Members to Project</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 max-h-56 overflow-y-auto p-3 border border-slate-200 rounded-xl bg-slate-50/50">
                    @foreach($employees as $emp)
                        <label class="flex items-center gap-2 p-2 rounded-lg bg-white border border-slate-200/80 hover:border-slate-300 text-xs cursor-pointer">
                            <input type="checkbox" name="members[]" value="{{ $emp->id }}" 
                                   {{ is_array(old('members')) && in_array($emp->id, old('members')) ? 'checked' : '' }}
                                   class="rounded text-[#E4262A] focus:ring-[#E4262A]">
                            <div class="truncate">
                                <span class="font-bold text-slate-800 block truncate">{{ $emp->full_name }}</span>
                                <span class="text-[10px] text-slate-400 block truncate">{{ $emp->job_position }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Employees selected here will be able to view this project and receive task assignments.</p>
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('tasktracker.projects.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 cursor-pointer">
                Create Project
            </button>
        </div>
    </form>
</div>
@endsection
