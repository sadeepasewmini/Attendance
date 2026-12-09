@props([
    'authMode' => false,
])

<div
    x-data="{
        pref: window.InscriptTheme ? window.InscriptTheme.getResolved() : 'light',
        init() {
            if (window.InscriptTheme) {
                this.pref = window.InscriptTheme.getResolved();
                window.addEventListener('inscript:theme-changed', (e) => {
                    this.pref = e.detail.resolved;
                });
            }
        },
        select(mode) {
            if (window.InscriptTheme) {
                window.InscriptTheme.setPreference(mode);
            }
        }
    }"
    role="group"
    aria-label="Application theme switcher"
    style="backdrop-filter: blur(18px) saturate(160%); -webkit-backdrop-filter: blur(18px) saturate(160%);"
    class="hidden lg:flex fixed right-1.5 sm:right-3 top-1/2 -translate-y-1/2 z-[75] no-print flex-col items-center gap-1 p-1 sm:p-1.5 rounded-full border border-white/60 dark:border-white/15 bg-white/45 dark:bg-slate-900/45 shadow-[0_8px_30px_rgba(15,23,42,0.14),inset_0_1px_1px_rgba(255,255,255,0.8)] dark:shadow-[0_8px_30px_rgba(0,0,0,0.5),inset_0_1px_1px_rgba(255,255,255,0.14)] transition-all duration-200"
>
    <!-- Light Mode (Sun) -->
    <button
        type="button"
        @click="select('light')"
        :aria-pressed="(pref === 'light').toString()"
        aria-label="Switch to Light Mode"
        title="Light Mode"
        class="theme-switcher-btn group relative w-8 h-8 sm:w-9 sm:h-9 rounded-full flex items-center justify-center transition-all duration-150 cursor-pointer focus:outline-hidden"
        :class="pref === 'light'
            ? 'bg-[var(--accent,#C71D21)] text-[var(--on-accent,#FFFFFF)] shadow-[0_4px_14px_rgba(199,29,33,0.35),inset_0_1px_0_rgba(255,255,255,0.3)] ring-2 ring-white/60 dark:ring-white/20'
            : 'text-[var(--icon-primary,#334155)] hover:text-[var(--ink,#172B3A)] hover:bg-white/60 dark:hover:bg-white/10'"
    >
        <svg class="w-4 h-4 shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>
        </svg>
        <span class="pointer-events-none hidden sm:block opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity absolute right-full mr-2.5 px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap bg-slate-900 text-white shadow-md">
            Light Mode
        </span>
    </button>

    <!-- Dark Mode (Moon) -->
    <button
        type="button"
        @click="select('dark')"
        :aria-pressed="(pref === 'dark').toString()"
        aria-label="Switch to Dark Mode"
        title="Dark Mode"
        class="theme-switcher-btn group relative w-8 h-8 sm:w-9 sm:h-9 rounded-full flex items-center justify-center transition-all duration-150 cursor-pointer focus:outline-hidden"
        :class="pref === 'dark'
            ? 'bg-[var(--accent,#C71D21)] text-[var(--on-accent,#FFFFFF)] shadow-[0_4px_14px_rgba(199,29,33,0.35),inset_0_1px_0_rgba(255,255,255,0.3)] ring-2 ring-white/60 dark:ring-white/20'
            : 'text-[var(--icon-primary,#334155)] hover:text-[var(--ink,#172B3A)] hover:bg-white/60 dark:hover:bg-white/10'"
    >
        <svg class="w-4 h-4 shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
        </svg>
        <span class="pointer-events-none hidden sm:block opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity absolute right-full mr-2.5 px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap bg-slate-900 text-white shadow-md">
            Dark Mode
        </span>
    </button>
</div>
