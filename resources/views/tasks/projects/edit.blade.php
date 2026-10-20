@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <a href="{{ route('tasktracker.projects.show', $project) }}" class="hover:underline">{{ $project->code }}</a>
                <span>&bull;</span>
                <span class="text-[#E4262A] font-extrabold">EDIT PROJECT</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <x-icon name="edit" class="w-6 h-6 text-[#E4262A]" />
                <span>Edit Project: {{ $project->name }}</span>
            </h1>
        </div>

        <a href="{{ route('tasktracker.projects.show', $project) }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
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

    <form method="POST" action="{{ route('tasktracker.projects.update', $project) }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Project Name -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Project Name *</label>
                <input type="text" name="name" value="{{ old('name', $project->name) }}" required 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <!-- Project Code -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Project Code *</label>
                <input type="text" name="code" value="{{ old('code', $project->code) }}" required 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-mono uppercase focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <!-- Project Leader -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Designated Project Leader</label>
                <select name="leader_id" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">Select Project Leader (Optional)</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ old('leader_id', $project->leader_id) == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }} ({{ $emp->employee_id }} - {{ $emp->job_position }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Priority -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Priority Level *</label>
                <select name="priority" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none font-semibold">
                    <option value="low" {{ old('priority', $project->priority) === 'low' ? 'selected' : '' }}>Low</option>
                    <option value="medium" {{ old('priority', $project->priority) === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="high" {{ old('priority', $project->priority) === 'high' ? 'selected' : '' }}>High</option>
                    <option value="urgent" {{ old('priority', $project->priority) === 'urgent' ? 'selected' : '' }}>Urgent</option>
                </select>
            </div>

            <!-- Status -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status *</label>
                <select name="status" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none font-semibold">
                    <option value="planning" {{ old('status', $project->status) === 'planning' ? 'selected' : '' }}>Planning</option>
                    <option value="not_started" {{ old('status', $project->status) === 'not_started' ? 'selected' : '' }}>Not Started</option>
                    <option value="in_progress" {{ old('status', $project->status) === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="on_hold" {{ old('status', $project->status) === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                    <option value="completed" {{ old('status', $project->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ old('status', $project->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <!-- Start Date -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ old('start_date', $project->start_date ? $project->start_date->format('Y-m-d') : '') }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Expected Deadline -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Expected Deadline</label>
                <input type="date" name="deadline" value="{{ old('deadline', $project->deadline ? $project->deadline->format('Y-m-d') : '') }}" 
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none font-mono">
            </div>

            <!-- Archive Status -->
            <div class="sm:col-span-2">
                <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_archived" value="1" {{ old('is_archived', $project->is_archived) ? 'checked' : '' }} 
                           class="rounded text-[#E4262A] focus:ring-[#E4262A]">
                    <span>Archive Project (Hides from active views but keeps historical records)</span>
                </label>
            </div>

            <!-- Description -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Project Description & Scope</label>
                <textarea name="description" rows="3" 
                          class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none leading-relaxed">{{ old('description', $project->description) }}</textarea>
            </div>

            <!-- Team Members Selection -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-2">Assign Team Members to Project</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 max-h-56 overflow-y-auto p-3 border border-slate-200 rounded-xl bg-slate-50/50">
                    @foreach($employees as $emp)
                        <label class="flex items-center gap-2 p-2 rounded-lg bg-white border border-slate-200/80 hover:border-slate-300 text-xs cursor-pointer">
                            <input type="checkbox" name="members[]" value="{{ $emp->id }}" 
                                   {{ (is_array(old('members')) && in_array($emp->id, old('members'))) || (!old('members') && in_array($emp->id, $selectedMemberIds)) ? 'checked' : '' }}
                                   class="rounded text-[#E4262A] focus:ring-[#E4262A]">
                            <div class="truncate">
                                <span class="font-bold text-slate-800 block truncate">{{ $emp->full_name }}</span>
                                <span class="text-[10px] text-slate-400 block truncate">{{ $emp->job_position }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('tasktracker.projects.show', $project) }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 cursor-pointer">
                Save Changes
            </button>
        </div>
    </form>
</div>
@endsection
