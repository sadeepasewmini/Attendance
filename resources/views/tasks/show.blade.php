@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    statusModalOpen: false,
    reviewModalOpen: false,
    blockerModalOpen: false,
    targetStatus: '{{ $task->status }}',
    progressPercent: {{ $task->progress_percent }},
    explanation: '',
    blockerReason: '{{ addslashes($task->blocker_reason ?? '') }}',
    reviewNotes: '{{ addslashes($task->review_notes ?? '') }}'
}">

    <!-- Top Action & Navigation Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                @if($task->project)
                    <a href="{{ route('tasktracker.projects.show', $task->project) }}" class="hover:underline flex items-center gap-1">
                        <x-icon name="folder" class="w-3.5 h-3.5 text-slate-400" />
                        <span>{{ $task->project->code }} - {{ $task->project->name }}</span>
                    </a>
                    <span>&bull;</span>
                @endif
                <span class="font-mono text-[#E4262A] font-extrabold">{{ $task->task_code }}</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <span>{{ $task->title }}</span>
            </h1>
            <div class="flex flex-wrap items-center gap-2 mt-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->status_badge_color }}">
                    {{ $task->status_label }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->priority_badge_color }}">
                    {{ ucfirst($task->priority) }} Priority
                </span>
                <span class="text-xs text-slate-400 font-mono">&bull;</span>
                <span class="text-xs text-slate-500 font-mono">
                    {{ $task->due_date ? 'Due: ' . $task->due_date->format('M d, Y') : 'No due date' }}
                </span>
                @if($task->isOverdue())
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-red-100 text-red-700 border border-red-200">
                        OVERDUE
                    </span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Quick Status Change Button -->
            <button type="button" @click="statusModalOpen = true" 
                    class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 cursor-pointer">
                <x-icon name="refresh-cw" class="w-4 h-4 text-white" />
                <span>Update Status</span>
            </button>

            @can('update', $task)
                <a href="{{ route('tasktracker.tasks.edit', $task) }}" 
                   class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer">
                    <x-icon name="edit" class="w-4 h-4 text-slate-600" />
                    <span>Edit</span>
                </a>
            @endcan

            @can('delete', $task)
                <form action="{{ route('tasktracker.tasks.destroy', $task) }}" method="POST" onsubmit="return confirm('Delete this task permanently?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-2.5 rounded-xl border border-red-200 hover:bg-red-50 text-red-600 text-xs font-bold transition-all cursor-pointer" title="Delete Task">
                        <x-icon name="trash-2" class="w-4 h-4" />
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <!-- Blocker Alert Banner (if task is blocked) -->
    @if($task->status === 'blocked')
        <div class="bg-red-50 border border-red-200 rounded-2xl p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-xs">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0 mt-0.5">
                    <x-icon name="alert-triangle" class="w-5 h-5 animate-pulse" />
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-red-900">Task Currently Blocked</h3>
                    <p class="text-xs text-red-700 mt-1 leading-relaxed">
                        <strong class="font-bold">Reason:</strong> {{ $task->blocker_reason ?: 'No specific reason reported.' }}
                    </p>
                </div>
            </div>
            @can('updateStatus', $task)
                <form action="{{ route('tasktracker.tasks.updateStatus', $task) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="in_progress">
                    <input type="hidden" name="explanation" value="Blocker resolved. Resumed work.">
                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs shrink-0 cursor-pointer">
                        Mark Blocker Resolved &rarr;
                    </button>
                </form>
            @endcan
        </div>
    @endif

    <!-- Review Submission Banner (if task is in_review or revision_required) -->
    @if($task->status === 'in_review')
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <x-icon name="eye" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-amber-900">Submitted for Quality Review</h3>
                    <p class="text-xs text-amber-700 mt-0.5">The assignee completed work and requested project leader / supervisor sign-off.</p>
                </div>
            </div>

            @can('review', $task)
                <button type="button" @click="reviewModalOpen = true" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs shrink-0 cursor-pointer">
                    Review & Decide
                </button>
            @endcan
        </div>
    @elseif($task->status === 'revision_required')
        <div class="bg-orange-50 border border-orange-200 rounded-2xl p-5 flex items-start gap-3 shadow-xs">
            <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center shrink-0 mt-0.5">
                <x-icon name="rotate-ccw" class="w-5 h-5" />
            </div>
            <div>
                <h3 class="text-sm font-extrabold text-orange-900">Revisions Required Before Approval</h3>
                <p class="text-xs text-orange-800 mt-1 leading-relaxed">
                    <strong class="font-bold">Supervisor Notes:</strong> {{ $task->review_notes ?: 'Please make required updates before re-submitting.' }}
                </p>
            </div>
        </div>
    @endif

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2 Cols: Details, Progress, Dependencies, Comments -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Details Card -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div>
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1">Description & Acceptance Criteria</h3>
                    <div class="text-xs text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50/50 p-4 rounded-xl border border-slate-100">
                        {{ $task->description ?: 'No detailed description provided.' }}
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="space-y-2 pt-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-extrabold text-slate-700 uppercase tracking-wider">Completion Progress</span>
                        <span class="font-mono font-black text-slate-900">{{ $task->progress_percent }}%</span>
                    </div>
                    <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $task->progress_percent == 100 ? 'bg-emerald-500' : 'bg-[#E4262A]' }} transition-all duration-300" style="width: {{ $task->progress_percent }}%"></div>
                    </div>
                </div>

                <!-- Hours Breakdown -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2">
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Estimated Hours</span>
                        <span class="text-base font-black font-mono text-slate-900">{{ $task->estimated_hours }}h</span>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Actual Hours Spent</span>
                        <span class="text-base font-black font-mono text-slate-900">{{ $task->actual_hours }}h</span>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Completed At</span>
                        <span class="text-xs font-bold font-mono text-slate-800">
                            {{ $task->completed_at ? $task->completed_at->format('M d, Y H:i') : 'Not yet' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Dependencies Card -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                        <x-icon name="link-2" class="w-4 h-4 text-slate-400" />
                        <span>Task Dependencies</span>
                    </h3>
                    @if(!$task->areDependenciesMet())
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-red-100 text-red-700">
                            Prerequisites Pending
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
                            Dependencies Cleared
                        </span>
                    @endif
                </div>

                <!-- Prerequisite Tasks -->
                <div>
                    <span class="text-[11px] font-bold text-slate-500 block mb-2">Prerequisites (Must complete first):</span>
                    @if($task->dependencies->isEmpty())
                        <p class="text-xs text-slate-400 italic">No prerequisite tasks specified.</p>
                    @else
                        <div class="space-y-1.5">
                            @foreach($task->dependencies as $dep)
                                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50 border border-slate-100 text-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-slate-700">[{{ $dep->task_code }}]</span>
                                        <a href="{{ route('tasktracker.tasks.show', $dep) }}" class="font-semibold text-slate-900 hover:text-[#E4262A] transition-colors">
                                            {{ $dep->title }}
                                        </a>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $dep->status_badge_color }}">
                                        {{ $dep->status_label }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Dependent Tasks (Waiting on this task) -->
                @if($task->dependentOnMe->isNotEmpty())
                    <div class="pt-3 border-t border-slate-100">
                        <span class="text-[11px] font-bold text-slate-500 block mb-2">Tasks Waiting On This:</span>
                        <div class="space-y-1.5">
                            @foreach($task->dependentOnMe as $waiting)
                                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50 border border-slate-100 text-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-slate-700">[{{ $waiting->task_code }}]</span>
                                        <a href="{{ route('tasktracker.tasks.show', $waiting) }}" class="font-semibold text-slate-900 hover:text-[#E4262A] transition-colors">
                                            {{ $waiting->title }}
                                        </a>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $waiting->status_badge_color }}">
                                        {{ $waiting->status_label }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Comments & Discussion Stream -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                        <x-icon name="message-square" class="w-4 h-4 text-slate-400" />
                        <span>Task Discussion & Updates</span>
                    </h3>
                    <span class="text-xs font-mono text-slate-400">{{ $task->comments->count() }} Comments</span>
                </div>

                <!-- New Comment Form -->
                <form action="{{ route('tasktracker.tasks.addComment', $task) }}" method="POST" class="space-y-2.5">
                    @csrf
                    <textarea name="comment" rows="2" required placeholder="Add a progress update, ask a question, or leave feedback..." 
                              class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none leading-relaxed"></textarea>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-black text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                            Post Comment
                        </button>
                    </div>
                </form>

                <!-- Comments List -->
                <div class="space-y-3 pt-2">
                    @forelse($task->comments as $c)
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-slate-200 text-slate-700 text-[10px] font-bold flex items-center justify-center">
                                        {{ substr($c->user->name, 0, 1) }}
                                    </div>
                                    <span class="text-xs font-bold text-slate-900">{{ $c->user->name }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono">({{ ucfirst($c->user->role) }})</span>
                                </div>
                                <span class="text-[10px] font-mono text-slate-400">{{ $c->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs text-slate-700 pl-8 leading-relaxed whitespace-pre-line">{{ $c->comment }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-4">No comments yet. Start the discussion!</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right 1 Col: Metadata, Assignee, Attachments, Activity History -->
        <div class="space-y-6">
            <!-- Assignment & Project Card -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400 border-b border-slate-100 pb-2">Assignment Details</h3>

                <!-- Assignee -->
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-1">Assignee</span>
                    @if($task->assignee)
                        <div class="flex items-center gap-2.5 p-2 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="w-8 h-8 rounded-xl bg-slate-200 text-slate-800 text-xs font-bold flex items-center justify-center">
                                {{ substr($task->assignee->full_name, 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $task->assignee->full_name }}</p>
                                <p class="text-[10px] text-slate-500 truncate">{{ $task->assignee->job_position }}</p>
                            </div>
                        </div>
                    @else
                        <span class="text-xs text-slate-400 italic">No employee assigned</span>
                    @endif
                </div>

                <!-- Project Leader -->
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-1">Project Leader</span>
                    <p class="text-xs font-bold text-slate-800">{{ $task->project?->leader?->full_name ?? 'None' }}</p>
                </div>

                <!-- Creator -->
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-1">Created By</span>
                    <p class="text-xs font-bold text-slate-800">{{ $task->creator?->name ?? 'System' }}</p>
                    <span class="text-[10px] font-mono text-slate-400">{{ $task->created_at->format('M d, Y H:i') }}</span>
                </div>
            </div>

            <!-- Attachments Card -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                        <x-icon name="paperclip" class="w-4 h-4 text-slate-400" />
                        <span>Attachments</span>
                    </h3>
                    <span class="text-xs font-mono text-slate-400">{{ $task->attachments->count() }} Files</span>
                </div>

                <!-- Upload Form -->
                <form action="{{ route('tasktracker.tasks.uploadAttachment', $task) }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                    @csrf
                    <input type="file" name="file" required class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                    <button type="submit" class="w-full py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold rounded-lg transition-all cursor-pointer">
                        Upload Document
                    </button>
                </form>

                <!-- Files List -->
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    @forelse($task->attachments as $att)
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                            <div class="truncate mr-2">
                                <a href="{{ route('tasktracker.tasks.downloadAttachment', $att) }}" class="font-bold text-slate-800 hover:text-[#E4262A] truncate block">
                                    {{ $att->file_name }}
                                </a>
                                <span class="text-[10px] text-slate-400 font-mono">{{ $att->formatted_size }} &bull; {{ $att->user->name }}</span>
                            </div>
                            <a href="{{ route('tasktracker.tasks.downloadAttachment', $att) }}" class="p-1 text-slate-400 hover:text-slate-700" title="Download">
                                <x-icon name="download" class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-2">No files attached.</p>
                    @endforelse
                </div>
            </div>

            <!-- Activity Timeline Card -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 border-b border-slate-100 pb-2 flex items-center gap-2">
                    <x-icon name="history" class="w-4 h-4 text-slate-400" />
                    <span>Activity History</span>
                </h3>

                <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                    @forelse($task->activityLogs as $log)
                        <div class="text-xs space-y-0.5 border-l-2 border-slate-200 pl-3">
                            <p class="font-semibold text-slate-800">{{ $log->description }}</p>
                            <span class="text-[10px] font-mono text-slate-400 block">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-2">No activity recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Status Modal -->
    <div x-show="statusModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="statusModalOpen = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-extrabold text-slate-900">Update Task Progress & Status</h3>
                <button @click="statusModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <form action="{{ route('tasktracker.tasks.updateStatus', $task) }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                    <select name="status" x-model="targetStatus" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 font-semibold focus:ring-2 focus:ring-[#E4262A] outline-none">
                        <option value="backlog">Backlog</option>
                        <option value="to_do">To Do</option>
                        <option value="in_progress">In Progress</option>
                        <option value="blocked">Blocked</option>
                        <option value="in_review">In Review</option>
                        @if(auth()->user()->isAdmin() || auth()->user()->isProjectLeader())
                            <option value="revision_required">Revision Required</option>
                            <option value="completed">Completed</option>
                        @endif
                    </select>
                </div>

                <div x-show="targetStatus === 'blocked'" class="space-y-1 bg-red-50 p-3 rounded-xl border border-red-200">
                    <label class="block text-xs font-bold text-red-900">Describe Blocker *</label>
                    <textarea name="blocker_reason" x-model="blockerReason" rows="2" class="w-full px-3 py-2 rounded-lg border border-red-200 text-xs bg-white focus:ring-2 focus:ring-red-500 outline-none"></textarea>
                </div>

                <div>
                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                        <span>Progress Percentage</span>
                        <span class="font-mono text-[#E4262A]" x-text="progressPercent + '%'"></span>
                    </div>
                    <input type="range" name="progress_percent" min="0" max="100" step="5" x-model="progressPercent" class="w-full accent-[#E4262A] cursor-pointer">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Actual Hours Spent (Optional)</label>
                    <input type="number" step="0.5" min="0" name="actual_hours" value="{{ $task->actual_hours }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Note / Explanation (Optional)</label>
                    <input type="text" name="explanation" x-model="explanation" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs outline-none">
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" @click="statusModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold shadow-md shadow-red-500/20">
                        Save Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Supervisor Review Modal -->
    <div x-show="reviewModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="reviewModalOpen = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-extrabold text-slate-900">Review Task Submission</h3>
                <button @click="reviewModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <form action="{{ route('tasktracker.tasks.updateStatus', $task) }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Review Decision *</label>
                    <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 font-semibold focus:ring-2 focus:ring-[#E4262A] outline-none">
                        <option value="completed">Approve & Mark as Completed</option>
                        <option value="revision_required">Request Revisions</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Review Notes & Feedback *</label>
                    <textarea name="review_notes" rows="3" required placeholder="Specify what was well done or required fixes..." 
                              class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" @click="reviewModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold shadow-md shadow-red-500/20">
                        Submit Decision
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
