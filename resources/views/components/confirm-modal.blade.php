<div
    x-data="financeConfirmModal()"
    x-init="init()"
    @confirm.window="open($event.detail)"
    @keydown.escape.window="if (isOpen && !submitting) close()"
    x-cloak
    class="relative z-[90]"
>
    <!-- BACKDROP -->
    <div
        x-show="isOpen"
        x-transition:enter="transition-opacity ease-out duration-[180ms] confirm-motion-backdrop"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-[150ms] confirm-motion-backdrop"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[90] flex items-end md:items-center justify-center p-0 md:p-4 overflow-y-auto"
        style="background-color: rgba(3, 8, 12, 0.65); backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px);"
        @pointerdown="backdropDown = ($event.target === $el)"
        @click.self="if (backdropDown && !submitting) { backdropDown = false; close(); } else { backdropDown = false; }"
    >
        <!-- MODAL CARD -->
        <div
            x-show="isOpen"
            x-transition:enter="transition-all ease-out duration-[220ms] confirm-motion-card"
            x-transition:enter-start="opacity-0 scale-95 translate-y-3"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition-all ease-in duration-[150ms] confirm-motion-card"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            @keydown.tab="trapFocus($event)"
            @keydown.enter.prevent="if (isOpen && !submitting && document.activeElement !== $refs.cancelBtn) confirm()"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="confirm-modal-title"
            aria-describedby="confirm-modal-desc"
            tabindex="-1"
            class="relative w-full md:max-w-[440px] mx-auto rounded-t-2xl md:rounded-[20px] border border-[var(--border,#DDE4E9)] border-t-[5px] bg-[var(--surface,#FFFFFF)] text-[var(--ink,#16232B)] shadow-[0_24px_60px_rgba(0,0,0,0.45)] p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] md:p-7 max-h-[90dvh] overflow-y-auto md:my-auto focus:outline-hidden confirm-modal-shell"
            :style="'border-top-color: ' + variantAccent"
        >
            <!-- 58px CIRCULAR ICON WITH SOFT HALO -->
            <div
                class="w-[58px] h-[58px] rounded-full mx-auto mb-4 flex items-center justify-center shrink-0 ring-8"
                :class="iconWrapperClass"
            >
                <template x-if="icon === 'bin' || icon === 'trash'">
                    <svg class="w-6 h-6 shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
                    </svg>
                </template>
                <template x-if="icon === 'lock'">
                    <svg class="w-6 h-6 shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </template>
                <template x-if="icon === 'check'">
                    <svg class="w-6 h-6 shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </template>
                <template x-if="icon === 'refresh'">
                    <svg class="w-6 h-6 shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/>
                    </svg>
                </template>
            </div>

            <!-- TITLE & MESSAGE -->
            <h2
                id="confirm-modal-title"
                class="text-[21px] leading-snug font-bold text-center text-[var(--ink,#16232B)]"
                x-text="title"
            ></h2>
            <p
                id="confirm-modal-desc"
                class="mt-2 text-xs sm:text-[13px] leading-relaxed text-center text-[var(--muted,#50626B)]"
                x-text="message"
            ></p>

            <!-- ITEM CARD -->
            <div
                x-show="item && item.name"
                class="mt-4 rounded-xl border border-[var(--border,#DDE4E9)] bg-[var(--surface-secondary,#F8FAFC)] px-3.5 py-3 flex items-center justify-between gap-3 confirm-item-box"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div
                        class="w-9 h-9 rounded-lg flex items-center justify-center font-black text-sm shrink-0 border border-[var(--border,#DDE4E9)] bg-[var(--surface,#FFFFFF)] text-[var(--ink,#16232B)]"
                        x-text="itemInitial"
                    ></div>
                    <div class="min-w-0">
                        <p class="text-xs sm:text-sm font-bold text-[var(--ink,#16232B)] truncate" x-text="item?.name"></p>
                        <p class="text-[11px] text-[var(--muted,#50626B)] truncate" x-show="item?.subtitle" x-text="item?.subtitle"></p>
                    </div>
                </div>
                <span
                    x-show="item?.amount"
                    class="font-mono tabular-nums text-xs sm:text-sm font-bold text-[#e0283a] dark:text-[#fb7185] shrink-0 text-right"
                    x-text="item?.amount"
                ></span>
            </div>

            <!-- IMPACT BOX -->
            <div
                x-show="Array.isArray(impact) && impact.length > 0"
                class="mt-3 rounded-xl border border-[var(--border,#DDE4E9)] bg-[var(--surface-secondary,#F8FAFC)] px-3.5 py-2.5 space-y-2 confirm-impact-box"
            >
                <template x-for="(row, idx) in impact" :key="idx">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 text-[11px] sm:text-xs">
                        <span class="text-[var(--muted,#50626B)] font-medium" x-text="row.label"></span>
                        <div class="font-mono tabular-nums flex items-center gap-1.5 ml-auto">
                            <span x-show="row.oldValue" class="line-through opacity-60 text-[var(--muted,#50626B)]" x-text="row.oldValue"></span>
                            <span
                                class="font-bold"
                                :class="row.trend === 'up' ? 'text-emerald-700 dark:text-emerald-400' : (row.trend === 'down' ? 'text-[#e0283a] dark:text-[#fb7185]' : 'text-[var(--ink,#16232B)]')"
                                x-text="row.newValue"
                            ></span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- DETAILS LIST (Optional) -->
            <div
                x-show="Array.isArray(details) && details.length > 0"
                class="mt-3 rounded-xl border border-[var(--border,#DDE4E9)] bg-[var(--surface-secondary,#F8FAFC)] px-3.5 py-2.5 space-y-1.5 confirm-details-box"
            >
                <template x-for="(detail, idx) in details" :key="idx">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-[var(--muted,#50626B)]" x-text="detail.label"></span>
                        <span class="font-mono tabular-nums font-bold text-[var(--ink,#16232B)]" x-text="detail.value"></span>
                    </div>
                </template>
            </div>

            <!-- NOTE BOX -->
            <div
                x-show="note && note.text"
                class="mt-3 rounded-xl border px-3.5 py-2.5 text-[11px] sm:text-xs leading-relaxed font-medium"
                :class="note?.type === 'danger'
                    ? 'bg-rose-50 text-rose-900 border-rose-200 dark:bg-rose-950/40 dark:text-rose-200 dark:border-rose-500/30'
                    : 'bg-amber-50 text-amber-900 border-amber-200 dark:bg-amber-950/40 dark:text-amber-200 dark:border-amber-500/30'"
                x-text="note?.text"
            ></div>

            <!-- ACTION BUTTONS (Mobile: stacked with Confirm on top; Desktop: equal-width side by side) -->
            <div class="mt-5 flex flex-col-reverse sm:flex-row gap-2.5">
                <button
                    x-ref="cancelBtn"
                    type="button"
                    @click="close()"
                    :disabled="submitting"
                    class="w-full sm:flex-1 min-h-[44px] px-4 py-2.5 rounded-xl border border-[var(--border,#DDE4E9)] bg-transparent text-[var(--ink,#16232B)] hover:bg-slate-100/80 dark:hover:bg-white/10 text-xs sm:text-sm font-bold transition-colors cursor-pointer focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-slate-400 disabled:opacity-50"
                    x-text="cancelText"
                ></button>

                <button
                    x-ref="confirmBtn"
                    type="button"
                    @click="confirm()"
                    :disabled="submitting"
                    class="w-full sm:flex-1 min-h-[44px] px-4 py-2.5 rounded-xl text-white text-xs sm:text-sm font-bold transition-colors shadow-sm cursor-pointer inline-flex items-center justify-center gap-2 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-70 disabled:cursor-wait"
                    :class="confirmButtonClass"
                >
                    <svg x-show="submitting" class="w-4 h-4 animate-spin shrink-0 pointer-events-none" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="submitting ? submittingText : confirmText"></span>
                </button>
            </div>

            <!-- KEYBOARD HINT ROW -->
            <p class="mt-3 text-center text-[11px] text-[var(--muted,#50626B)]">
                Esc to cancel &middot; Enter to confirm
            </p>
        </div>
    </div>
</div>

<style>
    @media (min-width: 768px) {
        .confirm-modal-shell {
            max-width: 440px;
            margin-left: auto;
            margin-right: auto;
            border-radius: 20px;
            padding: 1.75rem;
        }
    }
    html.dark[data-role="super_admin"] .confirm-item-box,
    html.dark[data-role="super_admin"] .confirm-impact-box,
    html.dark[data-role="super_admin"] .confirm-details-box,
    html[data-theme="dark"][data-role="super_admin"] .confirm-item-box,
    html[data-theme="dark"][data-role="super_admin"] .confirm-impact-box,
    html[data-theme="dark"][data-role="super_admin"] .confirm-details-box {
        background-color: rgba(13, 27, 36, 0.72) !important;
        border-color: var(--border, #24404D) !important;
    }
    @media (prefers-reduced-motion: reduce) {
        .confirm-motion-backdrop,
        .confirm-motion-card {
            transition-duration: 0.01ms !important;
            animation-duration: 0.01ms !important;
        }
    }
</style>

<script>
    function financeConfirmModal() {
        return {
            isOpen: false,
            submitting: false,
            backdropDown: false,
            title: 'Confirm action',
            message: '',
            variant: 'danger',
            icon: 'bin',
            confirmText: 'Confirm',
            submittingText: 'Processing…',
            cancelText: 'Cancel',
            item: null,
            details: [],
            impact: [],
            note: null,
            targetForm: null,
            onConfirmCallback: null,
            previousFocus: null,
            previousBodyOverflow: '',

            get variantAccent() {
                if (this.variant === 'warning') return '#d98a00';
                if (this.variant === 'success') return '#16a34a';
                return '#e0283a';
            },

            get iconWrapperClass() {
                if (this.variant === 'warning') {
                    return 'bg-amber-500/15 text-[#d98a00] dark:text-amber-400 ring-amber-500/10';
                }
                if (this.variant === 'success') {
                    return 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 ring-emerald-500/10';
                }
                return 'bg-[#e0283a]/15 text-[#e0283a] dark:text-[#fb7185] ring-[#e0283a]/10';
            },

            get confirmButtonClass() {
                if (this.variant === 'warning') {
                    return 'bg-[#d98a00] hover:bg-[#b87500] focus-visible:ring-[#d98a00]';
                }
                if (this.variant === 'success') {
                    return 'bg-emerald-600 hover:bg-emerald-700 focus-visible:ring-emerald-500';
                }
                return 'bg-[#e0283a] hover:bg-[#c51f2f] focus-visible:ring-[#e0283a]';
            },

            get itemInitial() {
                if (this.item && this.item.initial) {
                    return String(this.item.initial).charAt(0).toUpperCase();
                }
                if (this.item && this.item.name) {
                    return String(this.item.name).trim().charAt(0).toUpperCase() || '?';
                }
                return '?';
            },

            init() {
                if (window.__financeConfirmModalInitialized) {
                    return;
                }
                window.__financeConfirmModalInitialized = true;

                document.addEventListener('submit', (e) => {
                    const form = e.target;
                    if (!form || !form.matches || !form.matches('form[data-confirm]')) {
                        return;
                    }
                    if (form.dataset.confirmBypass === '1') {
                        delete form.dataset.confirmBypass;
                        return;
                    }
                    e.preventDefault();
                    e.stopPropagation();

                    let payload = {};
                    try {
                        payload = JSON.parse(form.getAttribute('data-confirm') || '{}');
                    } catch (err) {
                        payload = {};
                    }
                    payload.formEl = form;
                    this.open(payload);
                }, true);
            },

            open(options = {}) {
                this.previousFocus = document.activeElement;
                this.previousBodyOverflow = document.body.style.overflow || '';

                this.title = options.title || 'Confirm action';
                this.message = options.message || '';
                this.variant = options.variant || 'danger';
                this.icon = options.icon || (this.variant === 'warning' ? 'lock' : (this.variant === 'success' ? 'check' : 'bin'));
                this.confirmText = options.confirmText || 'Confirm';
                this.submittingText = options.submittingText || (this.variant === 'danger' ? 'Deleting…' : 'Processing…');
                this.cancelText = options.cancelText || 'Cancel';
                this.item = options.item || null;
                this.details = Array.isArray(options.details) ? options.details : [];
                this.impact = Array.isArray(options.impact) ? options.impact : [];
                this.note = options.note || null;
                this.onConfirmCallback = typeof options.onConfirm === 'function' ? options.onConfirm : null;

                if (options.formEl) {
                    this.targetForm = options.formEl;
                } else if (options.formId) {
                    this.targetForm = document.getElementById(options.formId);
                } else {
                    this.targetForm = null;
                }

                this.submitting = false;
                this.backdropDown = false;
                this.isOpen = true;
                document.body.style.overflow = 'hidden';

                this.$nextTick(() => {
                    if (this.variant === 'danger' && this.$refs.cancelBtn) {
                        this.$refs.cancelBtn.focus();
                    } else if (this.$refs.confirmBtn) {
                        this.$refs.confirmBtn.focus();
                    }
                });
            },

            close() {
                if (this.submitting) {
                    return;
                }
                this.isOpen = false;
                document.body.style.overflow = this.previousBodyOverflow;
                const toFocus = this.previousFocus;
                this.previousFocus = null;
                this.$nextTick(() => {
                    if (toFocus && typeof toFocus.focus === 'function' && document.contains(toFocus)) {
                        toFocus.focus();
                    }
                });
            },

            trapFocus(e) {
                const focusables = [this.$refs.cancelBtn, this.$refs.confirmBtn].filter((el) => el && !el.disabled);
                if (focusables.length === 0) {
                    return;
                }
                const first = focusables[0];
                const last = focusables[focusables.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    last.focus();
                    e.preventDefault();
                } else if (!e.shiftKey && document.activeElement === last) {
                    first.focus();
                    e.preventDefault();
                }
            },

            confirm() {
                if (this.submitting) {
                    return;
                }
                this.submitting = true;

                if (this.onConfirmCallback) {
                    Promise.resolve(this.onConfirmCallback()).catch(() => {
                        this.submitting = false;
                    });
                    return;
                }

                if (this.targetForm) {
                    this.targetForm.dataset.confirmBypass = '1';
                    document.body.style.overflow = this.previousBodyOverflow;
                    this.targetForm.submit();
                    return;
                }

                this.submitting = false;
                this.close();
            }
        };
    }
</script>
