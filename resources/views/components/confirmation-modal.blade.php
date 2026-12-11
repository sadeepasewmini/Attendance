@props([
    'id' => 'confirmationModal',
])

<div 
    x-data="{ ...confirmationModalHandler(), backdropPointerDown: false }" 
    x-init="init()"
    @open-confirmation-modal.window="openModal($event.detail)"
    @keydown.escape.window="if(isOpen && !loading) close()"
    x-cloak
    class="relative z-50"
>
    <!-- MODAL BACKDROP -->
    <div 
        x-show="isOpen"
        x-transition:enter="transition-opacity ease-out duration-180"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-6 overflow-y-auto confirm-modal-backdrop"
        style="background-color: rgba(10, 20, 30, 0.55); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);"
        @pointerdown="backdropPointerDown = ($event.target === $el)"
        @click.self="if(backdropPointerDown && !loading) { backdropPointerDown = false; close(); } else { backdropPointerDown = false; }"
    >
        <!-- MODAL CARD (max-width: 420px, 20px radius, 5px amber/red top border, 28px padding, soft shadow) -->
        <div 
            x-show="isOpen"
            x-transition:enter="transition-all cubic-bezier(0.16, 1, 0.3, 1) duration-220"
            x-transition:enter-start="opacity-0 scale-95 translate-y-3"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition-all ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            @keydown.tab="handleFocusTrap($event)"
            @keydown.enter.prevent="if(isOpen && !loading && $event.target !== $refs.cancelBtn) confirmAction()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-modal-title"
            aria-describedby="confirm-modal-desc"
            tabindex="-1"
            class="relative w-full md:max-w-[420px] md:mx-auto bg-white dark:bg-[#14262F] rounded-t-2xl md:rounded-[20px] shadow-[0_24px_60px_rgba(0,0,0,0.28)] p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] md:p-[28px] max-h-[90dvh] overflow-y-auto border-x border-b border-slate-200/80 dark:border-[#24404D] text-slate-800 dark:text-[#E8EEF1] focus:outline-hidden confirm-modal-card"
            :class="cardBorderClass"
        >
            <!-- 1. TOP CIRCULAR ICON (56px, centered) -->
            <div 
                class="w-14 h-14 rounded-full mx-auto mb-4 flex items-center justify-center shrink-0 border transition-all"
                :class="iconContainerClass"
            >
                <!-- Undo icon -->
                <template x-if="icon === 'undo-2'">
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 14l-4-4m0 0l4-4m-4 4h11a4 4 0 014 4v2"/>
                    </svg>
                </template>

                <!-- Log-out / Punch-out icon -->
                <template x-if="icon === 'log-out'">
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </template>

                <!-- Trash / Delete icon -->
                <template x-if="icon === 'trash-2'">
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </template>

                <!-- Log-in / Punch-in icon -->
                <template x-if="icon === 'log-in'">
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                </template>

                <!-- Sun / Day Shift icon -->
                <template x-if="icon === 'sun'">
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </template>

                <!-- Moon / Night Shift icon -->
                <template x-if="icon === 'moon'">
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </template>

                <!-- Generic alert/warning fallback icon -->
                <template x-if="!['log-out', 'undo-2', 'trash-2', 'log-in', 'sun', 'moon'].includes(icon)">
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </template>
            </div>

            <!-- 2. TITLE (21px, bold, centered) -->
            <h2 
                id="confirm-modal-title" 
                class="text-[21px] font-bold text-center text-[#0f2a3d] dark:text-white leading-tight font-display tracking-tight"
                x-text="title"
            ></h2>

            <!-- 3. SUBTEXT (14px, muted, centered) -->
            <p 
                id="confirm-modal-desc" 
                class="text-[14px] text-slate-500 dark:text-[#9DB1BB] text-center mt-2 leading-relaxed"
                x-text="message"
            ></p>

            <!-- 4. EMPLOYEE ROW (light gray box, 14px radius, avatar initial / image, bold name, EMP-004 · Job title) -->
            <template x-if="employee && employee.name">
                <div class="mt-4 p-3 rounded-[14px] bg-slate-50 dark:bg-[#0f1b24] border border-slate-100 dark:border-[#24404D] flex items-center gap-3 text-left">
                    <template x-if="employee.avatarUrl">
                        <img 
                            :src="employee.avatarUrl" 
                            alt="" 
                            class="w-10 h-10 rounded-xl object-cover ring-2 ring-slate-200 dark:ring-slate-700 shrink-0"
                        >
                    </template>
                    <template x-if="!employee.avatarUrl">
                        <div 
                            class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#0f2a3d] to-[#1e4d6b] text-white flex items-center justify-center font-bold text-sm shrink-0 shadow-xs"
                            x-text="employee.initials || '?'"
                        ></div>
                    </template>

                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-slate-900 dark:text-white text-sm truncate" x-text="employee.name"></div>
                        <div class="text-xs text-slate-500 dark:text-[#9DB1BB] truncate font-medium mt-0.5 flex items-center gap-1.5">
                            <span x-text="employee.code || 'EMP'"></span>
                            <span>&bull;</span>
                            <span x-text="employee.title || 'Staff'"></span>
                        </div>
                    </div>
                </div>
            </template>

            <!-- 5. CHANGE SUMMARY BOX (For Undo Out: Check-out struck through, Worked time struck through, Green Status Pill) -->
            <template x-if="hasChangeSummary">
                <div class="mt-3 rounded-[14px] bg-slate-50 dark:bg-[#0f1b24] border border-slate-100 dark:border-[#24404D] divide-y divide-slate-200/90 dark:divide-[#24404D] overflow-hidden text-xs text-left">
                    <!-- Check-out Row -->
                    <template x-if="changeSummary.checkOut">
                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2">
                            <span class="text-slate-500 dark:text-[#9DB1BB] font-semibold">Check-out:</span>
                            <div class="flex items-center gap-2">
                                <span class="line-through text-slate-400 dark:text-slate-500 font-mono text-xs" x-text="changeSummary.checkOut"></span>
                                <span class="font-bold text-[#e0283a] dark:text-[#ff5252]">Removed</span>
                            </div>
                        </div>
                    </template>

                    <!-- Worked Duration Row -->
                    <template x-if="changeSummary.workedDuration">
                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2">
                            <span class="text-slate-500 dark:text-[#9DB1BB] font-semibold">Worked time:</span>
                            <div class="flex items-center gap-2">
                                <span class="line-through text-slate-400 dark:text-slate-500 font-mono text-xs" x-text="changeSummary.workedDuration"></span>
                                <span class="font-bold text-[#d98a00] dark:text-amber-400">Resets</span>
                            </div>
                        </div>
                    </template>

                    <!-- Status Pill Row -->
                    <div class="px-3.5 py-2.5 flex items-center justify-between gap-2">
                        <span class="text-slate-500 dark:text-[#9DB1BB] font-semibold">Status:</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 shadow-2xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span x-text="changeSummary.newStatus || 'Present &bull; In progress'">Present &bull; In progress</span>
                        </span>
                    </div>

                    <!-- Custom detail rows if provided -->
                    <template x-for="(row, idx) in customDetails" :key="idx">
                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2">
                            <span class="text-slate-500 dark:text-[#9DB1BB] font-semibold" x-text="row.label"></span>
                            <span class="font-bold text-slate-800 dark:text-white" :class="row.class || ''" x-text="row.value"></span>
                        </div>
                    </template>
                </div>
            </template>

            <!-- 6. STATS STRIP (For Punch Out: Check-in, Live Punch-out, Duration in Red) -->
            <template x-if="hasStats && !hasChangeSummary">
                <div class="mt-3 grid grid-cols-3 divide-x divide-slate-200 dark:divide-[#24404D] rounded-[14px] bg-slate-50 dark:bg-[#0f1b24] border border-slate-100 dark:border-[#24404D] p-3 text-center">
                    <!-- Cell 1: Check-in Time -->
                    <div class="px-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 block">Check-in</span>
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-1 font-mono block truncate" x-text="stats.checkIn || '—'"></span>
                    </div>

                    <!-- Cell 2: Punch-out Time (Current live time) -->
                    <div class="px-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 block">Punch-out</span>
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-1 font-mono block truncate" x-text="currentTime"></span>
                    </div>

                    <!-- Cell 3: Worked Duration (Computed from check-in, highlighted in red) -->
                    <div class="px-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 block">Duration</span>
                        <span class="text-xs font-black text-[#e0283a] dark:text-[#ff5252] mt-1 font-mono block truncate" x-text="workedDuration"></span>
                    </div>
                </div>
            </template>

            <!-- 7. INLINE ERROR MESSAGE (Keeps modal open on failure) -->
            <template x-if="errorMessage">
                <div class="mt-3 p-3 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 text-xs font-bold text-[#e0283a] dark:text-[#ff5252] flex items-center gap-2 text-left">
                    <svg class="w-4 h-4 shrink-0 text-[#e0283a] dark:text-[#ff5252]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span x-text="errorMessage"></span>
                </div>
            </template>

            <!-- 8. ACTION BUTTONS (Equal widths, side-by-side on desktop & mobile >= 360px, stacked below 360px) -->
            <div class="flex flex-col min-[360px]:flex-row items-center gap-3 mt-6">
                <!-- Cancel / Safe choice Button (Outlined) -->
                <button 
                    type="button" 
                    x-ref="cancelBtn"
                    @click="close()" 
                    :disabled="loading"
                    class="w-full min-[360px]:flex-1 py-2.5 px-4 rounded-[10px] border border-slate-300 dark:border-[#24404D] bg-transparent hover:bg-slate-100 dark:hover:bg-[#203E4D] text-slate-700 dark:text-[#A9C4D5] text-sm font-bold transition-all text-center cursor-pointer shadow-2xs focus:outline-hidden focus:ring-2 focus:ring-slate-300 dark:focus:ring-[#24404D] disabled:opacity-50"
                    x-text="cancelText"
                ></button>

                <!-- Confirm Action Button (Solid amber/red with soft shadow) -->
                <button 
                    type="button" 
                    x-ref="confirmBtn"
                    @click="confirmAction()" 
                    :disabled="loading"
                    class="w-full min-[360px]:flex-1 py-2.5 px-4 rounded-[10px] text-white text-sm font-bold transition-all text-center cursor-pointer flex items-center justify-center gap-2 focus:outline-hidden focus:ring-2 disabled:opacity-70 disabled:cursor-not-allowed"
                    :class="confirmBtnClass"
                >
                    <template x-if="loading">
                        <svg class="animate-spin w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <span x-text="loading ? 'Processing...' : confirmText"></span>
                </button>
            </div>

            <!-- 9. KEYBOARD HINT UNDER BUTTONS (12px, muted) -->
            <p class="text-[12px] text-slate-400 dark:text-slate-500 text-center mt-3 font-medium select-none">
                Esc to cancel &bull; Enter to confirm
            </p>
        </div>
    </div>

    <!-- FLOATING TOAST NOTIFICATION CONTAINER -->
    <div 
        x-data="toastSystemHandler()" 
        @show-toast.window="addToast($event.detail)"
        class="fixed top-5 right-5 z-[100] flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4 sm:px-0"
        role="status" 
        aria-live="polite"
    >
        <template x-for="toast in toasts" :key="toast.id">
            <div 
                x-show="toast.visible"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-[-10px] scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-[-10px] scale-95"
                class="pointer-events-auto w-full p-4 rounded-2xl bg-white dark:bg-[#14262F] border border-slate-200 dark:border-[#24404D] shadow-xl flex items-center justify-between gap-3 text-slate-800 dark:text-[#E8EEF1]"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div 
                        class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 shadow-xs"
                        :class="toast.type === 'danger' ? 'bg-[#e0283a] text-white' : (toast.type === 'warning' ? 'bg-[#d98a00] text-white' : 'bg-emerald-600 text-white')"
                    >
                        <template x-if="toast.type === 'danger'">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </template>
                        <template x-if="toast.type === 'warning'">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </template>
                        <template x-if="toast.type !== 'danger' && toast.type !== 'warning'">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </template>
                    </div>
                    <span class="text-xs sm:text-sm font-bold truncate" x-text="toast.message"></span>
                </div>
                <button 
                    type="button"
                    @click="dismiss(toast.id)" 
                    class="text-slate-400 hover:text-slate-600 dark:hover:text-white text-lg font-bold p-1 leading-none cursor-pointer"
                    aria-label="Dismiss toast"
                >&times;</button>
            </div>
        </template>
    </div>
</div>

<style>
@media (min-width: 768px) {
    .confirm-modal-backdrop {
        align-items: center;
        padding: 1.5rem;
    }
    .confirm-modal-card {
        max-width: 420px;
        margin-left: auto;
        margin-right: auto;
        border-radius: 20px;
        padding: 28px;
    }
}
/* PREFERS REDUCED MOTION */
@media (prefers-reduced-motion: reduce) {
    .confirm-modal-backdrop,
    .confirm-modal-card {
        transition: none !important;
        transform: none !important;
    }
}
</style>

<script>
/**
 * Global Toast System Handler
 */
function toastSystemHandler() {
    return {
        toasts: [],
        init() {
            // Check for pending toast stored before page reload
            try {
                const pending = sessionStorage.getItem('pending_toast');
                if (pending) {
                    sessionStorage.removeItem('pending_toast');
                    const toastData = JSON.parse(pending);
                    this.$nextTick(() => {
                        this.addToast(toastData);
                    });
                }
            } catch (e) {
                // Ignore storage errors
            }
        },
        addToast(detail) {
            const id = Date.now() + Math.random();
            const toast = {
                id,
                message: typeof detail === 'string' ? detail : (detail.message || 'Action completed successfully.'),
                type: detail.type || 'success',
                visible: true,
            };
            this.toasts.push(toast);

            setTimeout(() => {
                this.dismiss(id);
            }, detail.duration || 4000);
        },
        dismiss(id) {
            const idx = this.toasts.findIndex(t => t.id === id);
            if (idx !== -1) {
                this.toasts[idx].visible = false;
                setTimeout(() => {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                }, 200);
            }
        }
    };
}

/**
 * Global helper to trigger toast anywhere
 */
window.showToast = function(detail) {
    window.dispatchEvent(new CustomEvent('show-toast', {
        detail: typeof detail === 'string' ? { message: detail } : detail
    }));
};

/**
 * Confirmation Modal Alpine Component Handler
 */
function confirmationModalHandler() {
    return {
        isOpen: false,
        loading: false,
        errorMessage: '',
        variant: 'danger', // danger | warning | success | info
        icon: 'log-out',
        title: 'Confirm Action',
        message: 'Are you sure you want to proceed?',
        confirmText: 'Confirm',
        cancelText: 'Cancel',
        employee: {
            name: '',
            code: '',
            title: '',
            avatarUrl: '',
            initials: '',
        },
        changeSummary: {
            checkOut: '',
            workedDuration: '',
            newStatus: '',
        },
        customDetails: [],
        hasChangeSummary: false,
        stats: {
            checkIn: '',
            checkInRaw: '',
            punchOut: '',
            duration: '',
        },
        currentTime: '',
        workedDuration: '—',
        hasStats: false,
        targetForm: null,
        onConfirmCallback: null,
        lastActiveElement: null,
        clockInterval: null,
        successToastMsg: '',

        get cardBorderClass() {
            if (this.variant === 'warning') return 'border-t-[5px] border-t-[#d98a00]';
            if (this.variant === 'success') return 'border-t-[5px] border-t-[#10b981]';
            if (this.variant === 'info') return 'border-t-[5px] border-t-[#3b82f6]';
            return 'border-t-[5px] border-t-[#e0283a]';
        },

        get iconContainerClass() {
            if (this.variant === 'warning') {
                return 'bg-[#fdf0c8] text-[#d98a00] border-[#f1dc9a] dark:bg-[#38260a] dark:text-[#f59e0b] dark:border-amber-900/50 shadow-xs';
            }
            if (this.variant === 'success') {
                return 'bg-[#d1fae5] text-[#059669] border-[#a7f3d0] dark:bg-[#064e3b] dark:text-[#34d399] dark:border-emerald-900/40 shadow-xs';
            }
            if (this.variant === 'info') {
                return 'bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-950/50 dark:text-blue-400 dark:border-blue-900/40 shadow-xs';
            }
            return 'bg-red-50 text-[#e0283a] border-red-100 dark:bg-red-950/50 dark:text-red-400 dark:border-red-900/40 shadow-xs';
        },

        get confirmBtnClass() {
            if (this.variant === 'warning') {
                return 'bg-[#d98a00] hover:bg-[#b87500] shadow-md shadow-amber-500/25 focus:ring-amber-500';
            }
            if (this.variant === 'success') {
                return 'bg-[#10b981] hover:bg-[#059669] shadow-md shadow-emerald-500/25 focus:ring-emerald-500';
            }
            if (this.variant === 'info') {
                return 'bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/25 focus:ring-blue-500';
            }
            return 'bg-[#e0283a] hover:bg-[#c71d21] shadow-md shadow-[#e0283a]/25 focus:ring-[#e0283a]';
        },

        init() {
            // Global delegate for data-confirm-modal triggers
            document.addEventListener('click', (e) => {
                const trigger = e.target.closest('[data-confirm-modal]');
                if (!trigger) return;

                e.preventDefault();
                e.stopPropagation();

                const dataset = trigger.dataset;
                const form = trigger.closest('form') || (dataset.formId ? document.getElementById(dataset.formId) : null);

                let customDetails = [];
                if (dataset.details) {
                    try {
                        customDetails = JSON.parse(dataset.details);
                    } catch (err) {}
                }

                this.openModal({
                    title: dataset.title || 'Confirm Action',
                    message: dataset.message || '',
                    variant: dataset.variant || 'danger',
                    icon: dataset.icon || (dataset.variant === 'warning' ? 'undo-2' : (dataset.variant === 'success' ? 'log-in' : 'log-out')),
                    confirmText: dataset.confirmText || 'Confirm',
                    cancelText: dataset.cancelText || 'Cancel',
                    employee: {
                        name: dataset.employeeName || '',
                        code: dataset.employeeCode || '',
                        title: dataset.employeeTitle || '',
                        avatarUrl: dataset.employeeAvatar || '',
                        initials: dataset.employeeInitials || '',
                    },
                    changeSummary: (dataset.checkOut || dataset.workedDuration || dataset.newStatus || dataset.details) ? {
                        checkOut: dataset.checkOut || '',
                        workedDuration: dataset.workedDuration || '',
                        newStatus: dataset.newStatus || 'Present • In progress',
                    } : null,
                    customDetails: customDetails,
                    stats: dataset.checkIn ? {
                        checkIn: dataset.checkIn,
                        checkInRaw: dataset.checkInRaw || '',
                    } : null,
                    successToastMsg: dataset.successToast || '',
                    form: form,
                    triggerElement: trigger,
                });
            }, true);
        },

        openModal(detail) {
            this.lastActiveElement = detail.triggerElement || document.activeElement;
            this.variant = detail.variant || 'danger';
            this.icon = detail.icon || (this.variant === 'warning' ? 'undo-2' : (this.variant === 'success' ? 'log-in' : 'log-out'));
            this.title = detail.title || 'Confirm Action';
            this.message = detail.message || '';
            this.confirmText = detail.confirmText || (this.variant === 'warning' ? 'Undo punch-out' : 'Confirm');
            this.cancelText = detail.cancelText || (this.variant === 'warning' ? 'Keep punched out' : 'Cancel');
            const emp = detail.employee || { name: '', code: '', title: '', avatarUrl: '', initials: '' };
            if (!emp.initials && emp.name) {
                emp.initials = emp.name.trim().split(/\s+/).filter(Boolean).slice(0, 2).map(p => p.charAt(0).toUpperCase()).join('');
            }
            this.employee = emp;
            this.targetForm = detail.form || null;
            this.onConfirmCallback = detail.onConfirm || null;
            this.successToastMsg = detail.successToastMsg || '';
            this.errorMessage = '';
            this.loading = false;

            // Change Summary setup (e.g. Undo Out)
            if (detail.changeSummary) {
                this.hasChangeSummary = true;
                this.changeSummary = detail.changeSummary;
                this.customDetails = detail.customDetails || [];
            } else {
                this.hasChangeSummary = false;
                this.changeSummary = { checkOut: '', workedDuration: '', newStatus: '' };
                this.customDetails = [];
            }

            // Stats setup (e.g. Punch Out live duration)
            if (detail.stats && detail.stats.checkIn) {
                this.hasStats = true;
                this.stats = detail.stats;
                this.startClock(detail.stats.checkInRaw);
            } else {
                this.hasStats = false;
                this.stats = { checkIn: '', checkInRaw: '', punchOut: '', duration: '' };
                this.stopClock();
            }

            this.isOpen = true;

            // Focus confirm button on open
            this.$nextTick(() => {
                if (this.$refs.confirmBtn) {
                    this.$refs.confirmBtn.focus();
                }
            });
        },

        close() {
            this.stopClock();
            this.isOpen = false;
            this.loading = false;
            this.errorMessage = '';
            if (this.lastActiveElement && typeof this.lastActiveElement.focus === 'function') {
                this.lastActiveElement.focus();
            }
        },

        startClock(checkInRaw) {
            this.updateClockAndDuration(checkInRaw);
            this.stopClock();
            this.clockInterval = setInterval(() => {
                this.updateClockAndDuration(checkInRaw);
            }, 1000);
        },

        stopClock() {
            if (this.clockInterval) {
                clearInterval(this.clockInterval);
                this.clockInterval = null;
            }
        },

        updateClockAndDuration(checkInRaw) {
            const now = new Date();
            let hours = now.getHours();
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12;
            this.currentTime = `${String(hours).padStart(2, '0')}:${minutes} ${ampm}`;

            // Calculate duration from check-in
            if (!checkInRaw) {
                this.workedDuration = '—';
                return;
            }

            const start = new Date(checkInRaw);
            if (isNaN(start.getTime())) {
                this.workedDuration = '—';
                return;
            }

            let diffMs = now - start;
            if (diffMs < 0) diffMs = 0;
            const totalMinutes = Math.floor(diffMs / 60000);
            const durHours = Math.floor(totalMinutes / 60);
            const durMins = totalMinutes % 60;

            if (durHours > 0) {
                this.workedDuration = `${durHours}h ${durMins}m`;
            } else {
                this.workedDuration = `${durMins}m`;
            }
        },

        handleFocusTrap(e) {
            const focusables = [this.$refs.cancelBtn, this.$refs.confirmBtn].filter(Boolean);
            if (!focusables.length) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (e.shiftKey) {
                if (document.activeElement === first) {
                    last.focus();
                    e.preventDefault();
                }
            } else {
                if (document.activeElement === last) {
                    first.focus();
                    e.preventDefault();
                }
            }
        },

        async confirmAction() {
            if (this.loading) return;
            this.loading = true;
            this.errorMessage = '';

            // Custom JS callback
            if (typeof this.onConfirmCallback === 'function') {
                try {
                    await this.onConfirmCallback();
                    this.close();
                } catch (e) {
                    this.errorMessage = e?.message || 'Operation failed. Please try again.';
                    this.loading = false;
                }
                return;
            }

            // Form submission
            if (this.targetForm) {
                try {
                    const form = this.targetForm;
                    const formData = new FormData(form);
                    const rawAction = form.getAttribute('action') || form.action;
                    let url = rawAction;
                    try {
                        const parsed = new URL(rawAction, window.location.href);
                        if (parsed.hostname === window.location.hostname) {
                            url = parsed.pathname + parsed.search;
                        }
                    } catch (e) {}
                    const method = (form.method || 'POST').toUpperCase();

                    // Try fetch to capture JSON message for toast
                    const response = await fetch(url, {
                        method: method,
                        body: formData,
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        }
                    });

                    const contentType = response.headers.get('content-type') || '';
                    if (contentType.includes('application/json')) {
                        const data = await response.json();
                        if (data.success) {
                            const empName = this.employee.name || 'Employee';
                            const toastMsg = this.successToastMsg || data.message || (
                                this.variant === 'warning'
                                    ? `${empName}'s shift is active again`
                                    : `${empName} punched out at ${this.currentTime}`
                            );

                            // Store toast for across reloads
                            try {
                                sessionStorage.setItem('pending_toast', JSON.stringify({
                                    message: toastMsg,
                                    type: 'success'
                                }));
                            } catch (e) {}

                            // Also trigger immediately
                            window.showToast({ message: toastMsg, type: 'success' });

                            this.close();

                            // Soft reload after 500ms so ledger reflects state
                            setTimeout(() => {
                                window.location.reload();
                            }, 500);
                            return;
                        } else {
                            // Keep modal open and show inline red error message
                            this.errorMessage = data.error || data.message || 'Action could not be completed. Please try again.';
                            this.loading = false;
                            return;
                        }
                    } else {
                        // If response status is not 2xx/3xx, capture error
                        if (!response.ok) {
                            this.errorMessage = `Server returned error (${response.status}). Please try again.`;
                            this.loading = false;
                            return;
                        }
                        // Fetch already executed the request and followed any redirect;
                        // do not re-submit the form (which would double-execute toggles/mutations).
                        this.close();
                        if (response.redirected && response.url) {
                            window.location.href = response.url;
                        } else {
                            window.location.reload();
                        }
                        return;
                    }
                } catch (err) {
                    if (err instanceof TypeError && this.targetForm) {
                        HTMLFormElement.prototype.submit.call(this.targetForm);
                        return;
                    }
                    // If network fails, display error and allow retry
                    this.errorMessage = err?.message || 'Network error occurred. Please try again.';
                    this.loading = false;
                    return;
                }
            }

            this.close();
        }
    };
}

/**
 * Global helper function to trigger the confirmation modal programmatically
 */
window.openConfirmationModal = function(options) {
    window.dispatchEvent(new CustomEvent('open-confirmation-modal', {
        detail: options
    }));
};
</script>
