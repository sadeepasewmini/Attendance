@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <a href="{{ route('tasktracker.tasks.show', $task) }}" class="hover:underline">{{ $task->task_code }}</a>
                <span>&bull;</span>
                <span class="text-[#E4262A] font-extrabold">EDIT TASK</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <x-icon name="edit" class="w-6 h-6 text-[#E4262A]" />
                <span>Edit Task: {{ $task->task_code }}</span>
            </h1>
        </div>

        <a href="{{ route('tasktracker.tasks.show', $task) }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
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

    <form method="POST" action="{{ route('tasktracker.tasks.update', $task) }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Parent Project (Read-Only) -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Parent Project</label>
                <div class="px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-800 flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded font-mono font-bold bg-slate-200 text-slate-700">{{ $project->code }}</span>
                    <span>{{ $project->name }}</span>
                </div>
            </div>

            <!-- Task Title -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Task Title *</label>
                <input type="text" name="title" value="{{ old('title', $task->title) }}" required 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <!-- Assigned Employee -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Assigned Employee</label>
                <select name="assigned_to" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">Unassigned</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ old('assigned_to', $task->assigned_to) == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }} ({{ $emp->employee_id }} - {{ $emp->job_position }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Priority -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Priority Level *</label>
                <select name="priority" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none font-semibold">
                    <option value="low" {{ old('priority', $task->priority) === 'low' ? 'selected' : '' }}>Low</option>
                    <option value="medium" {{ old('priority', $task->priority) === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="high" {{ old('priority', $task->priority) === 'high' ? 'selected' : '' }}>High</option>
                    <option value="urgent" {{ old('priority', $task->priority) === 'urgent' ? 'selected' : '' }}>Urgent</option>
                </select>
            </div>

            <!-- Status -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status *</label>
                <select name="status" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none font-semibold">
                    <option value="backlog" {{ old('status', $task->status) === 'backlog' ? 'selected' : '' }}>Backlog</option>
                    <option value="to_do" {{ old('status', $task->status) === 'to_do' ? 'selected' : '' }}>To Do</option>
                    <option value="in_progress" {{ old('status', $task->status) === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="blocked" {{ old('status', $task->status) === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    <option value="in_review" {{ old('status', $task->status) === 'in_review' ? 'selected' : '' }}>In Review</option>
                    <option value="revision_required" {{ old('status', $task->status) === 'revision_required' ? 'selected' : '' }}>Revision Required</option>
                    <option value="completed" {{ old('status', $task->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ old('status', $task->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <!-- Progress % -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Progress Percentage (0 - 100%)</label>
                <input type="number" min="0" max="100" name="progress_percent" value="{{ old('progress_percent', $task->progress_percent) }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Estimated Hours -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Estimated Hours</label>
                <input type="number" step="0.5" min="0" max="999" name="estimated_hours" value="{{ old('estimated_hours', $task->estimated_hours) }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Actual Hours -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Actual Hours Spent</label>
                <input type="number" step="0.5" min="0" max="999" name="actual_hours" value="{{ old('actual_hours', $task->actual_hours) }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Start Date -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ old('start_date', $task->start_date ? $task->start_date->format('Y-m-d') : '') }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Due Date -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Due Date</label>
                <input type="date" name="due_date" value="{{ old('due_date', $task->due_date ? $task->due_date->format('Y-m-d') : '') }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Blocker Reason -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Blocker Reason (If Blocked)</label>
                <input type="text" name="blocker_reason" value="{{ old('blocker_reason', $task->blocker_reason) }}" placeholder="Describe any obstacle preventing progress..." 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <!-- Review Notes -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Review Notes / Supervisor Feedback</label>
                <textarea name="review_notes" rows="2" placeholder="QA review instructions or revision requirements..." 
                          class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none">{{ old('review_notes', $task->review_notes) }}</textarea>
            </div>

            <!-- Detailed Description -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Detailed Description & Acceptance Criteria</label>
                <textarea name="description" rows="4" 
                          class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none leading-relaxed">{{ old('description', $task->description) }}</textarea>
            </div>

            <!-- Dependencies -->
            @if($otherTasks->isNotEmpty())
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-2">Prerequisite Tasks (Dependencies)</label>
                    <div class="max-h-44 overflow-y-auto p-3 border border-slate-200 rounded-xl bg-slate-50/50 space-y-1.5">
                        @foreach($otherTasks as $ot)
                            <label class="flex items-center gap-2 p-1.5 rounded-lg bg-white border border-slate-200/80 text-xs cursor-pointer">
                                <input type="checkbox" name="dependencies[]" value="{{ $ot->id }}" 
                                       {{ (is_array(old('dependencies')) && in_array($ot->id, old('dependencies'))) || (!old('dependencies') && in_array($ot->id, $selectedDependencies)) ? 'checked' : '' }}
                                       class="rounded text-[#E4262A] focus:ring-[#E4262A]">
                                <span class="font-mono font-bold text-slate-700">[{{ $ot->task_code }}]</span>
                                <span class="truncate text-slate-800">{{ $ot->title }}</span>
                                <span class="ml-auto text-[10px] font-bold text-slate-400">({{ $ot->status_label }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Submit Bar -->
        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('tasktracker.tasks.show', $task) }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 cursor-pointer">
                Save Task Changes
            </button>
        </div>
    </form>
</div>
@endsection
