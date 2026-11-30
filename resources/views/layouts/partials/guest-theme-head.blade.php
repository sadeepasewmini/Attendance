<script>
    (function () {
        const STORAGE_KEY = 'inscript_theme_preference';
        const VALID = ['light', 'dark'];
        const mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
        let pref = (mq && mq.matches) ? 'dark' : 'light';
        try {
            const saved = localStorage.getItem(STORAGE_KEY);
            if (VALID.includes(saved)) pref = saved;
        } catch (e) {}

        function applyTheme(mode) {
            const resolved = mode === 'dark' ? 'dark' : 'light';
            const root = document.documentElement;
            root.dataset.themePref = resolved;
            root.dataset.theme = resolved;
            root.style.colorScheme = resolved;
            root.classList.toggle('dark', resolved === 'dark');
            window.dispatchEvent(new CustomEvent('inscript:theme-changed', {
                detail: { preference: resolved, resolved: resolved }
            }));
        }

        applyTheme(pref);

        let transitionTimer = null;
        window.InscriptTheme = {
            getPreference: function () { return document.documentElement.dataset.themePref || pref; },
            getResolved: function () { return document.documentElement.dataset.theme || pref; },
            setPreference: function (mode) {
                const next = mode === 'dark' ? 'dark' : 'light';
                const root = document.documentElement;
                pref = next;
                try { localStorage.setItem(STORAGE_KEY, next); } catch (e) {}
                root.classList.add('theme-transitioning');
                clearTimeout(transitionTimer);
                transitionTimer = setTimeout(function () {
                    root.classList.remove('theme-transitioning');
                }, 220);
                applyTheme(next);
            }
        };
    })();
</script>
<style>
    :root, html[data-theme="light"] {
        --bg: #F5F7FA;
        --surface: #FFFFFF;
        --surface-secondary: #F8FAFC;
        --ink: #172B3A;
        --muted: #64748B;
        --border: #E2E8F0;
        --hover-bg: #F1F5F9;
        --input-bg: #FFFFFF;
    }
    html.dark, html[data-theme="dark"] {
        color-scheme: dark;
        --bg: #0B1920;
        --surface: #142832;
        --surface-secondary: #10232C;
        --ink: #FFFFFF;
        --muted: #A9C4D5;
        --border: #24414D;
        --hover-bg: #203E4D;
        --input-bg: #10232C;
    }
    html[data-theme="light"], html[data-theme="light"] body {
        background-color: var(--bg) !important;
        color: var(--ink) !important;
    }
    html[data-theme="light"] .bg-\[\#0E131F\]\/90,
    html[data-theme="light"] .bg-\[\#0E131F\] {
        background-color: var(--surface) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }
    html[data-theme="light"] .bg-\[\#090D14\]\/80,
    html[data-theme="light"] .bg-\[\#090D14\]\/50,
    html[data-theme="light"] .bg-\[\#090D14\] {
        background-color: var(--input-bg) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }
    html[data-theme="light"] .text-white:not([class*="bg-gradient-"]):not([class*="bg-[#E4262A]"]):not(button[type="submit"]),
    html[data-theme="light"] .text-slate-100,
    html[data-theme="light"] .text-slate-200 {
        color: var(--ink) !important;
    }
    html[data-theme="light"] .text-slate-300,
    html[data-theme="light"] .text-slate-400,
    html[data-theme="light"] .text-white\/40,
    html[data-theme="light"] .text-white\/70 {
        color: var(--muted) !important;
    }
    html.dark, html.dark body {
        background-color: var(--bg) !important;
        color: var(--ink) !important;
    }
    html.dark .bg-\[\#0E131F\]\/90,
    html.dark .bg-\[\#0E131F\] {
        background-color: var(--surface) !important;
        border-color: var(--border) !important;
    }
    html.dark input, html.dark select, html.dark textarea {
        background-color: var(--input-bg) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }
    html.theme-transitioning body,
    html.theme-transitioning div,
    html.theme-transitioning button,
    html.theme-transitioning a,
    html.theme-transitioning input,
    html.theme-transitioning select,
    html.theme-transitioning textarea,
    html.theme-transitioning svg {
        transition-property: background-color, border-color, color, fill, stroke !important;
        transition-duration: 200ms !important;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1) !important;
    }
    @media (prefers-reduced-motion: reduce) {
        html.theme-transitioning * {
            transition: none !important;
        }
    }
</style>
