@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <a href="{{ route('tasktracker.tasks.index') }}" class="hover:underline">Tasks</a>
                <span>&bull;</span>
                <span class="text-[#E4262A] font-extrabold">NEW TASK CREATION</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <x-icon name="plus-circle" class="w-6 h-6 text-[#E4262A]" />
                <span>Create New Task</span>
            </h1>
        </div>

        <a href="{{ route('tasktracker.tasks.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
            Cancel
        </a>
    </div>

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

    <form method="POST" action="{{ route('tasktracker.tasks.store') }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-6">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Parent Project -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Parent Project *</label>
                <select name="project_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 font-semibold focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">Select Target Project</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" {{ (old('project_id') == $p->id || ($selectedProject && $selectedProject->id == $p->id)) ? 'selected' : '' }}>
                            {{ $p->code }} - {{ $p->name }} (Leader: {{ $p->leader?->full_name ?? 'None' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Task Title -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Task Title *</label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. Implement OAuth2 Google authentication flow" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <!-- Assigned Employee -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Assigned Employee</label>
                <select name="assigned_to" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">Unassigned (Assign later)</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ old('assigned_to') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }} ({{ $emp->employee_id }} - {{ $emp->job_position }})
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Assigning will automatically sync the employee into the project roster.</p>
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
                    <option value="backlog" {{ old('status') === 'backlog' ? 'selected' : '' }}>Backlog</option>
                    <option value="to_do" {{ old('status', 'to_do') === 'to_do' ? 'selected' : '' }}>To Do</option>
                    <option value="in_progress" {{ old('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="blocked" {{ old('status') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    <option value="in_review" {{ old('status') === 'in_review' ? 'selected' : '' }}>In Review</option>
                </select>
            </div>

            <!-- Estimated Hours -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Estimated Hours</label>
                <input type="number" step="0.5" min="0" max="999" name="estimated_hours" value="{{ old('estimated_hours', '4.0') }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
                <p class="text-[11px] text-slate-400 mt-1">Used for weighted project progress & capacity workload analysis.</p>
            </div>

            <!-- Start Date -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ old('start_date', now()->format('Y-m-d')) }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Due Date -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Due Date (Deadline)</label>
                <input type="date" name="due_date" value="{{ old('due_date', now()->addDays(3)->format('Y-m-d')) }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Detailed Description -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Detailed Description & Acceptance Criteria</label>
                <textarea name="description" rows="4" placeholder="Provide background, steps to reproduce or complete, links, and acceptance criteria..." 
                          class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none leading-relaxed">{{ old('description') }}</textarea>
            </div>

            <!-- Dependencies -->
            @if($otherTasks->isNotEmpty())
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-2">Prerequisite Tasks (Dependencies)</label>
                    <div class="max-h-44 overflow-y-auto p-3 border border-slate-200 rounded-xl bg-slate-50/50 space-y-1.5">
                        @foreach($otherTasks as $ot)
                            <label class="flex items-center gap-2 p-1.5 rounded-lg bg-white border border-slate-200/80 text-xs cursor-pointer">
                                <input type="checkbox" name="dependencies[]" value="{{ $ot->id }}" 
                                       {{ is_array(old('dependencies')) && in_array($ot->id, old('dependencies')) ? 'checked' : '' }}
                                       class="rounded text-[#E4262A] focus:ring-[#E4262A]">
                                <span class="font-mono font-bold text-slate-700">[{{ $ot->task_code }}]</span>
                                <span class="truncate text-slate-800">{{ $ot->title }}</span>
                                <span class="ml-auto text-[10px] font-bold text-slate-400">({{ $ot->status_label }})</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">This task cannot be marked completed until all selected prerequisite tasks are completed.</p>
                </div>
            @endif
        </div>

        <!-- Submit Bar -->
        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('tasktracker.tasks.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 cursor-pointer">
                Create & Assign Task
            </button>
        </div>
    </form>
</div>
@endsection
