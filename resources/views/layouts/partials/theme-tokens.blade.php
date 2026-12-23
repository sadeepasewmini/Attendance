<style>
    /* ==========================================================================
       CENTRALIZED INSCRIPT THEME TOKENS (LIGHT & DARK)
       ========================================================================== */
    :root,
    html[data-theme="light"] {
        color-scheme: light;
        --bg: #F5F7FA;
        --surface: #FFFFFF;
        --surface-secondary: #F8FAFC;
        --ink: #172B3A;
        --muted: #64748B;
        --icon-primary: #334155;
        --icon-secondary: #64748B;
        --border: #E2E8F0;
        --hover-bg: #F1F5F9;
        --sidebar: #FFFFFF;
        --sidebar-ink: #172B3A;
        --sidebar-border: #E2E8F0;
        --input-bg: #FFFFFF;
        --input-text: #172B3A;
        --placeholder: #94A3B8;
        --accent: #C71D21;
        --accent-soft: #FDE8E8;
        --accent-ink: #9F1619;
        --on-accent: #FFFFFF;
        --hero: #032E42;
    }

    html[data-role="staff"][data-theme="light"] {
        --accent: #0F766E;
        --accent-soft: #D9EFEC;
        --accent-ink: #0B5C55;
    }

    html[data-role="admin"][data-theme="light"] {
        --sidebar: #032E42;
        --sidebar-ink: #D3E1E8;
        --sidebar-border: rgba(255, 255, 255, 0.08);
    }

    html[data-role="super_admin"][data-theme="light"] {
        --accent: #D98A00;
        --on-accent: #1A1200;
    }

    html.dark,
    html[data-theme="dark"] {
        color-scheme: dark;
        --bg: #0B1920;
        --surface: #142832;
        --surface-secondary: #10232C;
        --ink: #FFFFFF;
        --muted: #A9C4D5;
        --icon-primary: #E2E8F0;
        --icon-secondary: #A9C4D5;
        --border: #24414D;
        --hover-bg: #203E4D;
        --sidebar: #0B1920;
        --sidebar-ink: #FFFFFF;
        --sidebar-border: #24414D;
        --input-bg: #10232C;
        --input-text: #FFFFFF;
        --placeholder: #7895A5;
        --accent-soft: rgba(228, 38, 42, 0.22);
        --accent-ink: #FCA5A5;
        --hero: #142832;
    }

    html[data-role="staff"].dark,
    html[data-role="staff"][data-theme="dark"] {
        --accent: #14B8A6;
        --accent-soft: rgba(20, 184, 166, 0.20);
        --accent-ink: #5EEAD4;
    }

    html[data-role="super_admin"].dark,
    html[data-role="super_admin"][data-theme="dark"] {
        --accent: #F2B84B;
        --accent-soft: rgba(242, 184, 75, 0.20);
        --accent-ink: #FDE68A;
        --on-accent: #1A1200;
    }

    /* Protect official brand logo badges & images from any Day/Night theme overrides */
    [data-theme-ignore].bg-white:not([class*="dark:bg-"]) {
        background-color: #FFFFFF !important;
        color: #172B3A !important;
    }
    [data-theme-ignore] img {
        filter: none !important;
        mix-blend-mode: normal !important;
    }

    /* Universal Status Chip Classes */
    .chip-present { background-color: #DDF3E6 !important; color: #14683A !important; border-color: #C3EAD2 !important; }
    .chip-late    { background-color: #FFF0D1 !important; color: #7A4A00 !important; border-color: #FFE0A3 !important; }
    .chip-absent  { background-color: #FDE3E3 !important; color: #9F1619 !important; border-color: #FAC7C7 !important; }
    .chip-leave   { background-color: #E0ECFB !important; color: #1E4E8C !important; border-color: #C6DEF8 !important; }
    .chip-pending { background-color: #FFF0D1 !important; color: #7A4A00 !important; border-color: #FFE0A3 !important; }

    /* ==========================================================================
       GLOBAL ICON & INPUT SYNCHRONIZATION (LIGHT & DARK)
       ========================================================================== */
    i[data-lucide],
    svg.lucide,
    .fa, .fas, .far, .fab, .bi {
        color: currentColor;
    }

    input:not([type="checkbox"]):not([type="radio"]):not(.printable-slip):not(.bg-transparent),
    select:not(.printable-slip):not(.bg-transparent),
    textarea:not(.printable-slip):not(.bg-transparent) {
        background-color: var(--input-bg);
        border-color: var(--border);
        color: var(--input-text);
    }

    input[type="month"].bg-transparent.text-white::-webkit-calendar-picker-indicator,
    input[type="date"].bg-transparent.text-white::-webkit-calendar-picker-indicator {
        filter: invert(1);
        opacity: 0.9;
    }

    select option {
        background-color: var(--surface);
        color: var(--ink);
    }

    input::placeholder,
    textarea::placeholder {
        color: var(--placeholder) !important;
        opacity: 1 !important;
    }

    /* ==========================================================================
       LIGHT MODE TEXT, ICON & DARK-FIRST CARD SYNCHRONIZATION
       ========================================================================== */
    html[data-theme="light"] body {
        background-color: var(--bg);
        color: var(--ink);
    }

    html[data-theme="light"] .text-slate-400:not(.no-contrast-fix):not(.printable-slip),
    html[data-theme="light"] .text-slate-300:not(.no-contrast-fix):not(.printable-slip),
    html[data-theme="light"] .text-gray-400:not(.no-contrast-fix):not(.printable-slip),
    html[data-theme="light"] .text-gray-300:not(.no-contrast-fix):not(.printable-slip) {
        color: var(--muted) !important;
    }

    /* Light Mode overrides for ALL dark-first Finance Portal surfaces, sidebar, tables, badges, text & icons */
    html[data-theme="light"] .bg-\[\#12202b\]:not(.printable-slip):not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#14262F\]:not(.printable-slip):not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#142832\]:not(.printable-slip):not([data-theme-ignore]) {
        background-color: var(--surface) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }
    html[data-theme="light"] .bg-\[\#0f1b24\]:not(.printable-slip):not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#0b141b\]:not(.printable-slip):not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#0D1B24\]:not(.printable-slip):not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#091219\]:not(aside *):not(.printable-slip):not([data-theme-ignore]),
    html[data-theme="light"] aside.desktop-sidebar > .bg-\[\#091219\]:not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#10232C\]:not(.printable-slip):not([data-theme-ignore]),
    html[data-theme="light"] [class*="bg-[#203E4D"]:not(.printable-slip):not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#24404D\]:not(.printable-slip):not([data-theme-ignore]) {
        background-color: var(--surface-secondary) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }
    html[data-theme="light"] [class*="bg-[#F2B84B]/"]:not([data-theme-ignore]) {
        background-color: #FEF3C7 !important;
        border-color: #FCD34D !important;
        color: #B45309 !important;
    }
    html[data-theme="light"] [class*="bg-[#c084fc]/"]:not([data-theme-ignore]) {
        background-color: #F3E8FF !important;
        border-color: #D8B4FE !important;
        color: #6D28D9 !important;
    }
    html[data-theme="light"] [class*="hover:bg-[#14262F]"]:hover,
    html[data-theme="light"] [class*="hover:bg-[#1f3a47]"]:hover,
    html[data-theme="light"] [class*="hover:bg-[#203E4D"]:hover,
    html[data-theme="light"] [class*="hover:bg-[#2E5060]"]:hover,
    html[data-theme="light"] [class*="hover:bg-[#091219"]:hover,
    html[data-theme="light"] [class*="hover:bg-[#04080b]"]:hover {
        background-color: var(--hover-bg) !important;
        color: var(--ink) !important;
    }
    html[data-theme="light"] [class*="text-[#E8EEF1"]:not([data-theme-ignore]),
    html[data-theme="light"] [class*="hover:bg-[#14262F]"][class*="hover:text-white"]:hover,
    html[data-theme="light"] [class*="hover:bg-[#203E4D"][class*="hover:text-white"]:hover,
    html[data-theme="light"] aside.desktop-sidebar .group:hover [class*="text-[#9DB1BB]"],
    html[data-theme="light"] aside.desktop-sidebar [class*="text-[#E8EEF1"]:not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#12202b\] .text-white:not([class*="bg-"]):not(button[class*="bg-"]),
    html[data-theme="light"] .bg-\[\#14262F\] .text-white:not([class*="bg-"]):not(button[class*="bg-"]),
    html[data-theme="light"] .bg-\[\#0f1b24\] .text-white:not([class*="bg-"]):not(button[class*="bg-"]),
    html[data-theme="light"] .bg-\[\#0b141b\] .text-white:not([class*="bg-"]):not(button[class*="bg-"]),
    html[data-theme="light"] .bg-\[\#091219\] .text-white:not([class*="bg-"]):not(button[class*="bg-"]),
    html[data-theme="light"] .bg-\[\#142832\] .text-white:not([class*="bg-"]):not(button[class*="bg-"]),
    html[data-theme="light"] .bg-\[\#0f1b24\] a.bg-white\/15.text-white,
    html[data-theme="light"] .bg-\[\#0f1b24\] a[class*="hover:text-white"]:hover {
        color: var(--ink) !important;
    }
    html[data-theme="light"] .bg-\[\#0f1b24\] a.bg-white\/15 {
        background-color: var(--surface, #FFFFFF) !important;
        border: 1px solid var(--border, #E2E8F0) !important;
    }
    html[data-theme="light"] [class*="text-[#A9C4D5]"]:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#9DB1BB]"]:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#718794]"]:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#6FA3BA]"]:not([data-theme-ignore]) {
        color: #475569 !important;
    }
    html[data-theme="light"] [class*="text-[#F2B84B]"]:not([class*="bg-[#F2B84B]"]):not([data-theme-ignore]),
    html[data-theme="light"] [class*="hover:text-[#F2B84B]"]:hover {
        color: #B45309 !important;
    }
    html[data-theme="light"] [class*="border-[#24404D"],
    html[data-theme="light"] .border-\[\#24414D\],
    html[data-theme="light"] [class*="divide-[#24404D"] > * + * {
        border-color: var(--border) !important;
    }
    html[data-theme="light"][data-role="super_admin"] .text-blue-300:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#93c5fd]"]:not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#12202b\] .text-blue-300:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-sky-300:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-sky-400:not([data-theme-ignore]) {
        color: #0369A1 !important;
    }
    html[data-theme="light"][data-role="super_admin"] .text-cyan-300:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-cyan-400:not([data-theme-ignore]) {
        color: #0E7490 !important;
    }
    html[data-theme="light"][data-role="super_admin"] .text-teal-300:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-teal-400:not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#12202b\] .text-teal-300:not([data-theme-ignore]) {
        color: #0F766E !important;
    }
    html[data-theme="light"] .bg-teal-950\/20:not([data-theme-ignore]) {
        background-color: #F0FDFA !important;
        border-color: #99F6E4 !important;
        color: #134E4A !important;
    }
    html[data-theme="light"] .bg-teal-950\/20 .text-white:not([data-theme-ignore]) {
        color: #0F766E !important;
    }
    html[data-theme="light"][data-role="super_admin"] .text-amber-300:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-amber-400:not([data-theme-ignore]),
    html[data-theme="light"] .bg-\[\#12202b\] .text-amber-300:not([data-theme-ignore]) {
        color: #B45309 !important;
    }
    html[data-theme="light"][data-role="super_admin"] .text-emerald-300:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-emerald-400:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#34d399]"]:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#10b981]"]:not([data-theme-ignore]) {
        color: #047857 !important;
    }
    html[data-theme="light"][data-role="super_admin"] .text-rose-300:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-rose-400:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#f87171]"]:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#fb7185]"]:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#f43f5e]"]:not([data-theme-ignore]),
    html[data-theme="light"] [class*="text-[#ff6b6e]"]:not([data-theme-ignore]) {
        color: #BE123C !important;
    }
    html[data-theme="light"] [class*="text-[#c084fc]"]:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-purple-300:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-purple-400:not([data-theme-ignore]) {
        color: #6D28D9 !important;
    }
    html[data-theme="light"][data-role="super_admin"] .text-indigo-300:not([data-theme-ignore]),
    html[data-theme="light"][data-role="super_admin"] .text-indigo-400:not([data-theme-ignore]) {
        color: #4338CA !important;
    }

    /* ==========================================================================
       GLOBAL DARK MODE SURFACE, TEXT, ICON & FORM THEME OVERRIDES
       ========================================================================== */
    html.dark,
    html.dark body {
        background-color: var(--bg) !important;
        color: var(--ink) !important;
    }

    html.dark aside.desktop-sidebar,
    html.dark .mobile-top-nav-bar {
        background-color: var(--sidebar) !important;
        border-color: var(--sidebar-border) !important;
        color: var(--sidebar-ink) !important;
    }

    html.dark aside.desktop-sidebar a:not([class*="accent-soft"]):not([class*="bg-[#FDE8E8]"]):not([class*="bg-[#D9EFEC]"]),
    html.dark aside.desktop-sidebar button,
    html.dark .mobile-top-nav-bar a:not([class*="accent-soft"]):not([class*="bg-[#FDE8E8]"]):not([class*="bg-[#D9EFEC]"]),
    html.dark .mobile-top-nav-bar button {
        color: var(--sidebar-ink);
    }

    html.dark aside.desktop-sidebar a[class*="accent-soft"],
    html.dark aside.desktop-sidebar a[class*="bg-[#FDE8E8]"],
    html.dark aside.desktop-sidebar a[class*="bg-[#D9EFEC]"],
    html.dark .mobile-top-nav-bar a[class*="accent-soft"],
    html.dark .mobile-top-nav-bar a[class*="bg-[#FDE8E8]"],
    html.dark .mobile-top-nav-bar a[class*="bg-[#D9EFEC]"] {
        background-color: var(--accent-soft) !important;
        color: var(--accent-ink) !important;
    }

    html.dark .bg-white:not([data-theme-ignore]),
    html.dark .glass-card:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-white/9"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-white/8"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-white/7"]:not(.printable-slip):not([data-theme-ignore]) {
        background-color: var(--surface) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }

    html.dark [class*="bg-white/6"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-white/5"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-white/4"]:not(.printable-slip):not([data-theme-ignore]) {
        background-color: var(--surface-secondary) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }

    html.dark [class*="bg-gradient-to-"][class*="from-slate-50"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-gradient-to-"][class*="from-slate-100"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-gradient-to-"][class*="from-white"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-gradient-to-"][class*="from-gray-50"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-gradient-to-"][class*="from-gray-100"]:not(.printable-slip):not([data-theme-ignore]) {
        background-image: none !important;
        background-color: var(--surface-secondary) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }

    html.dark .bg-slate-50:not(.printable-slip):not([data-theme-ignore]),
    html.dark .bg-slate-100:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-slate-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-slate-100"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-slate-200"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-gray-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-gray-100"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-[#F8FAFC]"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-[#F5F7FA]"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-[#F4F6F8]"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-[#FBF8F5]"]:not(.printable-slip):not([data-theme-ignore]),
    html.dark [class*="bg-[#F1F5F6]"]:not(.printable-slip):not([data-theme-ignore]) {
        background-color: var(--surface-secondary) !important;
        border-color: var(--border) !important;
    }

    /* Dark-tinted semantic surfaces for cards, calendar day cells, and ledger columns */
    html.dark div[class*="bg-emerald-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark td[class*="bg-emerald-50"]:not([class*="-500"]):not(.printable-slip),
    html.dark th[class*="bg-emerald-50"]:not([class*="-500"]):not(.printable-slip) {
        background-color: rgba(16, 185, 129, 0.12) !important;
        border-color: rgba(16, 185, 129, 0.30) !important;
    }
    html.dark div[class*="bg-amber-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark td[class*="bg-amber-50"]:not([class*="-500"]):not(.printable-slip),
    html.dark th[class*="bg-amber-50"]:not([class*="-500"]):not(.printable-slip) {
        background-color: rgba(245, 158, 11, 0.12) !important;
        border-color: rgba(245, 158, 11, 0.30) !important;
    }
    html.dark div[class*="bg-purple-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark td[class*="bg-purple-50"]:not([class*="-500"]):not(.printable-slip),
    html.dark th[class*="bg-purple-50"]:not([class*="-500"]):not(.printable-slip) {
        background-color: rgba(168, 85, 247, 0.12) !important;
        border-color: rgba(168, 85, 247, 0.30) !important;
    }
    html.dark div[class*="bg-blue-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark div[class*="bg-sky-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark td[class*="bg-blue-50"]:not([class*="-500"]):not(.printable-slip),
    html.dark td[class*="bg-sky-50"]:not([class*="-500"]):not(.printable-slip),
    html.dark th[class*="bg-blue-50"]:not([class*="-500"]):not(.printable-slip),
    html.dark th[class*="bg-sky-50"]:not([class*="-500"]):not(.printable-slip) {
        background-color: rgba(59, 130, 246, 0.12) !important;
        border-color: rgba(59, 130, 246, 0.30) !important;
    }
    html.dark div[class*="bg-indigo-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark td[class*="bg-indigo-50"]:not([class*="-500"]):not(.printable-slip),
    html.dark th[class*="bg-indigo-50"]:not([class*="-500"]):not(.printable-slip) {
        background-color: rgba(99, 102, 241, 0.14) !important;
        border-color: rgba(99, 102, 241, 0.32) !important;
    }
    html.dark div[class*="bg-rose-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark div[class*="bg-red-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark td[class*="bg-rose-50"]:not([class*="-500"]):not(.printable-slip),
    html.dark th[class*="bg-rose-50"]:not([class*="-500"]):not(.printable-slip) {
        background-color: rgba(239, 68, 68, 0.12) !important;
        border-color: rgba(239, 68, 68, 0.30) !important;
    }
    html.dark div[class*="bg-teal-50"]:not([class*="-500"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark td[class*="bg-teal-50"]:not([class*="-500"]):not(.printable-slip),
    html.dark th[class*="bg-teal-50"]:not([class*="-500"]):not(.printable-slip) {
        background-color: rgba(20, 184, 166, 0.12) !important;
        border-color: rgba(20, 184, 166, 0.30) !important;
    }

    /* Night/Dark Mode ONLY: semantic -50 / -100 badges, pills & action buttons (excludes -500 solid pills/dots!) */
    html.dark :is(span, a, button)[class*="bg-emerald-50"]:not([class*="-500"]):not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-emerald-100"]:not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]) {
        background-color: rgba(16, 185, 129, 0.18) !important;
        color: #6EE7B7 !important;
        border-color: rgba(16, 185, 129, 0.35) !important;
    }
    html.dark :is(span, a, button)[class*="bg-amber-50"]:not([class*="-500"]):not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-amber-100"]:not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]) {
        background-color: rgba(245, 158, 11, 0.18) !important;
        color: #FCD34D !important;
        border-color: rgba(245, 158, 11, 0.35) !important;
    }
    html.dark :is(span, a, button)[class*="bg-purple-50"]:not([class*="-500"]):not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-purple-100"]:not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]) {
        background-color: rgba(168, 85, 247, 0.18) !important;
        color: #D8B4FE !important;
        border-color: rgba(168, 85, 247, 0.35) !important;
    }
    html.dark :is(span, a, button)[class*="bg-blue-50"]:not([class*="-500"]):not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-blue-100"]:not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]) {
        background-color: rgba(59, 130, 246, 0.18) !important;
        color: #93C5FD !important;
        border-color: rgba(59, 130, 246, 0.35) !important;
    }
    html.dark :is(span, a, button)[class*="bg-sky-50"]:not([class*="-500"]):not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-sky-100"]:not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]) {
        background-color: rgba(14, 165, 233, 0.18) !important;
        color: #7DD3FC !important;
        border-color: rgba(14, 165, 233, 0.35) !important;
    }
    html.dark :is(span, a, button)[class*="bg-indigo-50"]:not([class*="-500"]):not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-indigo-100"]:not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]) {
        background-color: rgba(99, 102, 241, 0.20) !important;
        color: #A5B4FC !important;
        border-color: rgba(99, 102, 241, 0.35) !important;
    }
    html.dark :is(span, a, button)[class*="bg-rose-50"]:not([class*="-500"]):not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-rose-100"]:not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-red-50"]:not([class*="-500"]):not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-red-100"]:not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]) {
        background-color: rgba(239, 68, 68, 0.18) !important;
        color: #FCA5A5 !important;
        border-color: rgba(239, 68, 68, 0.35) !important;
    }
    html.dark :is(span, a, button)[class*="bg-teal-50"]:not([class*="-500"]):not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]),
    html.dark :is(span, a, button)[class*="bg-teal-100"]:not([class*="chip-"]):not(.printable-slip):not([data-theme-ignore]) {
        background-color: rgba(20, 184, 166, 0.18) !important;
        color: #5EEAD4 !important;
        border-color: rgba(20, 184, 166, 0.35) !important;
    }
    html.dark :is(a, button)[class*="bg-slate-100"]:not(.printable-slip):not([data-theme-ignore]) {
        background-color: #1B3543 !important;
        color: #E2E8F0 !important;
        border: 1px solid #2A4B5C !important;
    }
    html.dark :is(a, button)[class*="bg-slate-100"]:not(.printable-slip):not([data-theme-ignore]):hover {
        background-color: #244556 !important;
        color: #FFFFFF !important;
    }

    html.dark .border-slate-200:not(.printable-slip),
    html.dark .border-slate-200\/90:not(.printable-slip),
    html.dark .border-slate-100:not(.printable-slip),
    html.dark .border-gray-200:not(.printable-slip),
    html.dark .border-gray-100:not(.printable-slip),
    html.dark [class*="border-[#DDE4E9]"]:not(.printable-slip),
    html.dark [class*="border-[#EADFD8]"]:not(.printable-slip),
    html.dark [class*="border-[#D5E0E3]"]:not(.printable-slip),
    html.dark [class*="border-[#E2E8F0]"]:not(.printable-slip),
    html.dark .divide-slate-100:not(.printable-slip) > * + *,
    html.dark .divide-slate-200:not(.printable-slip) > * + * {
        border-color: var(--border) !important;
    }

    /* Primary Text & Icons in Dark Mode */
    html.dark .text-black:not(.printable-slip):not(.no-dark),
    html.dark .text-slate-950:not(.printable-slip):not(.no-dark),
    html.dark .text-slate-900:not(.printable-slip):not(.no-dark),
    html.dark .text-slate-800:not(.printable-slip):not(.no-dark),
    html.dark .text-gray-900:not(.printable-slip):not(.no-dark),
    html.dark .text-gray-800:not(.printable-slip):not(.no-dark),
    html.dark [class*="text-[#16232B]"]:not(.printable-slip):not(.no-dark),
    html.dark [class*="text-[#172B3A]"]:not(.printable-slip):not(.no-dark),
    html.dark [class*="text-[#1F2A33]"]:not(.printable-slip):not(.no-dark),
    html.dark [class*="text-[#12303A]"]:not(.printable-slip):not(.no-dark) {
        color: var(--ink) !important;
    }

    /* Secondary Text & Icons in Dark Mode */
    html.dark .text-slate-700:not(.printable-slip):not(.no-dark),
    html.dark .text-slate-600:not(.printable-slip):not(.no-dark),
    html.dark .text-slate-500:not(.printable-slip):not(.no-dark),
    html.dark .text-slate-400:not(.printable-slip):not(.no-dark),
    html.dark .text-slate-300:not(.printable-slip):not(.no-dark),
    html.dark .text-gray-700:not(.printable-slip):not(.no-dark),
    html.dark .text-gray-600:not(.printable-slip):not(.no-dark),
    html.dark .text-gray-500:not(.printable-slip):not(.no-dark),
    html.dark .text-gray-400:not(.printable-slip):not(.no-dark),
    html.dark .text-gray-300:not(.printable-slip):not(.no-dark),
    html.dark [class*="text-[#4B5C66]"]:not(.printable-slip),
    html.dark [class*="text-[#55626B]"]:not(.printable-slip),
    html.dark [class*="text-[#50626B]"]:not(.printable-slip),
    html.dark [class*="text-[#64748B]"]:not(.printable-slip) {
        color: var(--muted) !important;
    }

    /* High-contrast Semantic & Brand Accent Text on Dark Surfaces */
    html.dark [class*="text-[#032E42]"]:not(.printable-slip):not([data-theme-ignore]) {
        color: #7DD3FC !important;
    }
    html.dark [class*="text-[#7A4A00]"]:not(.chip-late):not(.chip-pending):not([class*="bg-[#FFF0D1]"]):not(.printable-slip) {
        color: #FCD34D !important;
    }
    html.dark [class*="text-[#1E4E8C]"]:not(.chip-leave):not([class*="bg-[#E0ECFB]"]):not(.printable-slip) {
        color: #93C5FD !important;
    }
    html.dark [class*="text-[#14683A]"]:not(.chip-present):not([class*="bg-[#DDF3E6]"]):not(.printable-slip) {
        color: #6EE7B7 !important;
    }
    html.dark [class*="text-[#9F1619]"]:not(.chip-absent):not([class*="bg-[#FDE"]):not(.printable-slip) {
        color: #FCA5A5 !important;
    }
    html.dark .text-indigo-950:not([class*="bg-indigo-"]):not(.printable-slip),
    html.dark .text-indigo-900:not([class*="bg-indigo-"]):not(.printable-slip),
    html.dark .text-indigo-800:not([class*="bg-indigo-"]):not(.printable-slip),
    html.dark .text-indigo-700:not(.rounded-full):not([class*="bg-indigo-"]):not(.printable-slip) {
        color: #A5B4FC !important;
    }
    html.dark .text-blue-950:not([class*="bg-blue-"]):not(.printable-slip),
    html.dark .text-blue-900:not([class*="bg-blue-"]):not(.printable-slip),
    html.dark .text-blue-800:not([class*="bg-blue-"]):not(.printable-slip),
    html.dark .text-blue-700:not(.rounded-full):not([class*="bg-blue-"]):not(.printable-slip) {
        color: #93C5FD !important;
    }
    html.dark .text-purple-950:not([class*="bg-purple-"]):not(.printable-slip),
    html.dark .text-purple-900:not([class*="bg-purple-"]):not(.printable-slip),
    html.dark .text-purple-800:not([class*="bg-purple-"]):not(.printable-slip),
    html.dark .text-purple-700:not(.rounded-full):not([class*="bg-purple-"]):not(.printable-slip) {
        color: #D8B4FE !important;
    }
    html.dark .text-emerald-950:not([class*="bg-emerald-"]):not(.printable-slip),
    html.dark .text-emerald-900:not([class*="bg-emerald-"]):not(.printable-slip),
    html.dark .text-emerald-800:not([class*="bg-emerald-"]):not(.printable-slip),
    html.dark .text-emerald-700:not(.rounded-full):not([class*="bg-emerald-"]):not(.printable-slip) {
        color: #6EE7B7 !important;
    }
    html.dark .text-amber-950:not([class*="bg-amber-"]):not(.printable-slip),
    html.dark .text-amber-900:not([class*="bg-amber-"]):not(.printable-slip),
    html.dark .text-amber-800:not([class*="bg-amber-"]):not(.printable-slip),
    html.dark .text-amber-700:not(.rounded-full):not([class*="bg-amber-"]):not(.printable-slip) {
        color: #FCD34D !important;
    }
    html.dark .text-rose-950:not([class*="bg-rose-"]):not(.printable-slip),
    html.dark .text-rose-900:not([class*="bg-rose-"]):not(.printable-slip),
    html.dark .text-rose-800:not([class*="bg-rose-"]):not(.printable-slip),
    html.dark .text-rose-700:not(.rounded-full):not([class*="bg-rose-"]):not(.printable-slip) {
        color: #FCA5A5 !important;
    }
    html.dark .text-teal-950:not([class*="bg-teal-"]):not(.printable-slip),
    html.dark .text-teal-900:not([class*="bg-teal-"]):not(.printable-slip),
    html.dark .text-teal-800:not([class*="bg-teal-"]):not(.printable-slip),
    html.dark .text-teal-700:not(.rounded-full):not([class*="bg-teal-"]):not(.printable-slip) {
        color: #5EEAD4 !important;
    }
    html.dark .text-sky-950:not([class*="bg-sky-"]):not(.printable-slip),
    html.dark .text-sky-900:not([class*="bg-sky-"]):not(.printable-slip),
    html.dark .text-sky-800:not([class*="bg-sky-"]):not(.printable-slip),
    html.dark .text-sky-700:not(.rounded-full):not([class*="bg-sky-"]):not(.printable-slip) {
        color: #7DD3FC !important;
    }
    html.dark .text-cyan-950:not([class*="bg-cyan-"]):not(.printable-slip),
    html.dark .text-cyan-900:not([class*="bg-cyan-"]):not(.printable-slip),
    html.dark .text-cyan-800:not([class*="bg-cyan-"]):not(.printable-slip),
    html.dark .text-cyan-700:not(.rounded-full):not([class*="bg-cyan-"]):not(.printable-slip) {
        color: #67E8F9 !important;
    }
    html.dark td span.rounded-full.bg-slate-900:not([data-theme-ignore]) {
        background-color: #94A3B8 !important;
    }

    html.dark svg[stroke="#000"],
    html.dark svg[stroke="#000000"],
    html.dark svg[stroke="black"] {
        stroke: var(--icon-primary) !important;
    }

    html.dark input:not([type="checkbox"]):not([type="radio"]):not(.printable-slip):not(.bg-transparent),
    html.dark select:not(.printable-slip):not(.bg-transparent),
    html.dark textarea:not(.printable-slip):not(.bg-transparent) {
        background-color: var(--input-bg) !important;
        border-color: var(--border) !important;
        color: var(--input-text) !important;
    }

    html.dark ::-webkit-scrollbar-track {
        background: #0B1920;
    }
    html.dark ::-webkit-scrollbar-thumb {
        background: #24414D;
    }

    [data-role="super_admin"] td.text-right,
    [data-role="super_admin"] th.text-right {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important;
        font-feature-settings: "tnum" on, "lnum" on !important;
    }

    /* ==========================================================================
       GLOBAL TABLE & ROW HOVER ARCHITECTURE (LIGHT & DARK)
       ========================================================================== */
    table {
        border-collapse: separate;
        border-spacing: 0;
    }

    table tbody tr {
        transition: background-color 160ms ease-in-out, color 160ms ease-in-out;
    }

    /* Light Mode Table Hover */
    html[data-theme="light"] table tbody tr:not(.no-hover):hover,
    html[data-theme="light"] tbody tr[class*="hover:bg-"]:not(.no-hover):hover {
        background-color: var(--hover-bg) !important;
    }
    html[data-theme="light"] table tbody tr:not(.no-hover):hover > td:not(.sticky):not([class*="bg-emerald-"]):not([class*="bg-amber-"]):not([class*="bg-rose-"]):not([class*="bg-blue-"]):not(.col-final-salary) {
        background-color: transparent !important;
    }
    html[data-theme="light"] table tbody tr:not(.no-hover):hover > td.sticky {
        background-color: var(--hover-bg) !important;
    }
    html[data-theme="light"] tbody tr:not(.no-hover):hover .text-white:not([class*="bg-"]):not(a):not(button) {
        color: var(--ink) !important;
    }

    /* Dark Mode Table Hover (#203E4D) */
    html.dark table tbody tr:not(.no-hover):hover,
    html.dark tbody tr:not(.no-hover):hover,
    html.dark tbody tr[class*="hover:bg-"]:not(.no-hover):hover,
    html.dark .table-hover tbody tr:not(.no-hover):hover {
        background-color: var(--hover-bg) !important;
    }

    html.dark table tbody tr:not(.no-hover):hover > td:not(.sticky):not(.col-special-highlight):not(.col-final-salary):not([class*="bg-emerald-"]):not([class*="bg-amber-"]):not([class*="bg-rose-"]):not([class*="bg-purple-"]):not([class*="bg-indigo-"]):not([class*="bg-teal-"]):not([class*="bg-blue-"]),
    html.dark tbody tr:not(.no-hover):hover > td:not(.sticky):not(.col-special-highlight):not(.col-final-salary):not([class*="bg-emerald-"]):not([class*="bg-amber-"]):not([class*="bg-rose-"]):not([class*="bg-purple-"]):not([class*="bg-indigo-"]):not([class*="bg-teal-"]):not([class*="bg-blue-"]) {
        background-color: transparent !important;
    }
    html.dark table tbody tr:not(.no-hover):hover > td.sticky,
    html.dark tbody tr:not(.no-hover):hover > td.sticky {
        background-color: var(--hover-bg) !important;
    }

    html.dark td.bg-emerald-50\/20,
    html.dark td[class*="dark:bg-emerald-950"],
    html.dark td.col-final-salary {
        background-color: rgba(6, 78, 59, 0.25) !important;
        transition: background-color 160ms ease-in-out;
    }

    html.dark tbody tr:not(.no-hover):hover > td.bg-emerald-50\/20,
    html.dark tbody tr:not(.no-hover):hover > td[class*="dark:bg-emerald-950"],
    html.dark tbody tr:not(.no-hover):hover > td.col-final-salary {
        background-color: rgba(6, 95, 70, 0.45) !important;
    }

    html.dark tbody tr:not(.no-hover):hover .text-black,
    html.dark tbody tr:not(.no-hover):hover .text-slate-900,
    html.dark tbody tr:not(.no-hover):hover .text-slate-800,
    html.dark tbody tr:not(.no-hover):hover .text-gray-900,
    html.dark tbody tr:not(.no-hover):hover .text-gray-800,
    html.dark tbody tr:not(.no-hover):hover .text-\[\#16232B\],
    html.dark tbody tr:not(.no-hover):hover .text-\[\#172B3A\],
    html.dark tbody tr:not(.no-hover):hover td.text-slate-800,
    html.dark tbody tr:not(.no-hover):hover td.text-slate-900,
    html.dark tbody tr:not(.no-hover):hover td > .font-bold:not([class*="text-"]):not(a):not(button),
    html.dark tbody tr:not(.no-hover):hover td > .font-black:not([class*="text-"]):not(a):not(button) {
        color: #FFFFFF !important;
    }

    html.dark tbody tr:not(.no-hover):hover .text-slate-700:not([class*="chip"]):not([class*="badge"]):not(span.rounded):not(span.rounded-full),
    html.dark tbody tr:not(.no-hover):hover .text-slate-600:not([class*="chip"]):not([class*="badge"]):not(span.rounded):not(span.rounded-full),
    html.dark tbody tr:not(.no-hover):hover .text-slate-500:not([class*="chip"]):not([class*="badge"]):not(span.rounded):not(span.rounded-full),
    html.dark tbody tr:not(.no-hover):hover .text-slate-400:not([class*="chip"]):not([class*="badge"]):not(span.rounded):not(span.rounded-full),
    html.dark tbody tr:not(.no-hover):hover .text-slate-300:not([class*="chip"]):not([class*="badge"]):not(span.rounded):not(span.rounded-full),
    html.dark tbody tr:not(.no-hover):hover .text-gray-500:not([class*="chip"]):not([class*="badge"]):not(span.rounded):not(span.rounded-full),
    html.dark tbody tr:not(.no-hover):hover .text-gray-400:not([class*="chip"]):not([class*="badge"]):not(span.rounded):not(span.rounded-full),
    html.dark tbody tr:not(.no-hover):hover .text-gray-300:not([class*="chip"]):not([class*="badge"]):not(span.rounded):not(span.rounded-full),
    html.dark tbody tr:not(.no-hover):hover td.text-slate-700,
    html.dark tbody tr:not(.no-hover):hover td.text-slate-600,
    html.dark tbody tr:not(.no-hover):hover td.text-slate-500,
    html.dark tbody tr:not(.no-hover):hover td.text-slate-400 {
        color: #A9C4D5 !important;
    }

    html.dark tbody tr:not(.no-hover):hover [class*="text-emerald-"]:not([class*="bg-"]),
    html.dark tbody tr:not(.no-hover):hover [class*="text-teal-"]:not([class*="bg-"]),
    html.dark tbody tr:not(.no-hover):hover [class*="text-green-"]:not([class*="bg-"]) {
        color: #34D399 !important;
    }

    html.dark tbody tr:not(.no-hover):hover [class*="text-rose-"]:not([class*="bg-"]),
    html.dark tbody tr:not(.no-hover):hover [class*="text-red-"]:not([class*="bg-"]),
    html.dark tbody tr:not(.no-hover):hover [class*="text-[#E4262A]"]:not([class*="bg-"]),
    html.dark tbody tr:not(.no-hover):hover [class*="text-[#c71d21]"]:not([class*="bg-"]) {
        color: #F87171 !important;
    }

    html.dark tbody tr:not(.no-hover):hover [class*="text-amber-"]:not([class*="bg-amber-"]),
    html.dark tbody tr:not(.no-hover):hover [class*="text-yellow-"]:not([class*="bg-yellow-"]),
    html.dark tbody tr:not(.no-hover):hover [class*="text-[#F2B84B]"]:not([class*="bg-"]) {
        color: #FCD34D !important;
    }

    html.dark tbody tr:not(.no-hover):hover [class*="text-indigo-"]:not([class*="bg-indigo-"]),
    html.dark tbody tr:not(.no-hover):hover [class*="text-purple-"]:not([class*="bg-purple-"]) {
        color: #C084FC !important;
    }
    html.dark tbody tr:not(.no-hover):hover [class*="text-sky-"]:not([class*="bg-sky-"]),
    html.dark tbody tr:not(.no-hover):hover [class*="text-blue-"]:not([class*="bg-blue-"]) {
        color: #38BDF8 !important;
    }

    html.dark tbody tr:not(.no-hover):hover [class*="bg-emerald-"]:not(td):not([class*="-400"]):not([class*="-500"]):not([class*="-600"]):not([class*="-700"]) {
        background-color: rgba(16, 185, 129, 0.22) !important;
        color: #6EE7B7 !important;
        border: 1px solid rgba(16, 185, 129, 0.40) !important;
    }
    html.dark tbody tr:not(.no-hover):hover [class*="bg-blue-"]:not(td):not([class*="-400"]):not([class*="-500"]):not([class*="-600"]):not([class*="-700"]) {
        background-color: rgba(59, 130, 246, 0.22) !important;
        color: #93C5FD !important;
        border: 1px solid rgba(59, 130, 246, 0.40) !important;
    }
    html.dark tbody tr:not(.no-hover):hover [class*="bg-amber-"]:not(td):not([class*="-400"]):not([class*="-500"]):not([class*="-600"]):not([class*="-700"]) {
        background-color: rgba(245, 158, 11, 0.22) !important;
        color: #FCD34D !important;
        border: 1px solid rgba(245, 158, 11, 0.40) !important;
    }
    html.dark tbody tr:not(.no-hover):hover [class*="bg-rose-"]:not(td):not([class*="-400"]):not([class*="-500"]):not([class*="-600"]):not([class*="-700"]),
    html.dark tbody tr:not(.no-hover):hover [class*="bg-red-"]:not(td):not([class*="-400"]):not([class*="-500"]):not([class*="-600"]):not([class*="-700"]) {
        background-color: rgba(239, 68, 68, 0.22) !important;
        color: #FCA5A5 !important;
        border: 1px solid rgba(239, 68, 68, 0.40) !important;
    }
    html.dark tbody tr:not(.no-hover):hover [class*="bg-purple-"]:not(td):not([class*="-400"]):not([class*="-500"]):not([class*="-600"]):not([class*="-700"]) {
        background-color: rgba(168, 85, 247, 0.22) !important;
        color: #D8B4FE !important;
        border: 1px solid rgba(168, 85, 247, 0.40) !important;
    }
    html.dark tbody tr:not(.no-hover):hover [class*="bg-slate-100"]:not(td):not(a):not(button) {
        background-color: rgba(255, 255, 255, 0.10) !important;
        color: #A9C4D5 !important;
        border: 1px solid rgba(255, 255, 255, 0.15) !important;
    }

    html.dark tbody tr:not(.no-hover):hover a[class*="bg-slate-100"],
    html.dark tbody tr:not(.no-hover):hover button[class*="bg-slate-100"] {
        background-color: rgba(255, 255, 255, 0.12) !important;
        color: #FFFFFF !important;
        border: 1px solid rgba(255, 255, 255, 0.20) !important;
    }
    html.dark tbody tr:not(.no-hover):hover a[class*="bg-slate-100"]:hover,
    html.dark tbody tr:not(.no-hover):hover button[class*="bg-slate-100"]:hover {
        background-color: rgba(255, 255, 255, 0.22) !important;
        color: #FFFFFF !important;
    }
    html.dark tbody tr:not(.no-hover):hover [class*="bg-[#E4262A]"],
    html.dark tbody tr:not(.no-hover):hover [class*="bg-brand-600"] {
        background-color: #E4262A !important;
        color: #FFFFFF !important;
    }
    html.dark tbody tr:not(.no-hover):hover [class*="bg-[#E4262A]"]:hover,
    html.dark tbody tr:not(.no-hover):hover [class*="bg-brand-600"]:hover {
        background-color: #C91F23 !important;
    }
    html.dark tbody tr:not(.no-hover):hover a[class*="text-slate-500"]:not(:hover),
    html.dark tbody tr:not(.no-hover):hover button[class*="text-slate-500"]:not(:hover) {
        color: #A9C4D5 !important;
    }

    html.dark tbody tr.font-black[class*="bg-"],
    html.dark tfoot tr {
        background-color: var(--surface-secondary) !important;
    }

    tbody tr:has(td[colspan]):hover {
        background-color: transparent !important;
    }

    @media (hover: none) {
        table tbody tr:hover,
        tbody tr:hover,
        tbody tr[class*="hover:bg-"]:hover {
            background-color: transparent !important;
        }
    }

    /* KEYBOARD FOCUS RINGS */
    :focus-visible {
        outline: 2px solid var(--accent, #C71D21) !important;
        outline-offset: 2px !important;
    }
    a:focus-visible,
    button:focus-visible,
    [tabindex]:focus-visible {
        outline: 2px solid var(--accent, #C71D21) !important;
        outline-offset: 2px !important;
    }
    input:focus-visible,
    select:focus-visible,
    textarea:focus-visible {
        outline: 2px solid var(--accent, #C71D21) !important;
        outline-offset: 0px !important;
    }

    /* RESPONSIVE NAVIGATION BREAKPOINTS (Unified with Tailwind lg: 1024px) */
    .mobile-top-nav-bar::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }
    .mobile-top-nav-bar {
        -ms-overflow-style: none !important;
        scrollbar-width: none !important;
    }

    @media (max-width: 1023.98px) {
        .mobile-top-nav-bar {
            display: flex !important;
        }
    }
    @media (min-width: 1024px) {
        .desktop-sidebar {
            display: flex !important;
        }
        .mobile-top-nav-bar {
            display: none !important;
        }
        .mobile-menu-toggle {
            display: none !important;
        }
        .mobile-sidebar-backdrop {
            display: none !important;
        }
    }

    /* MOBILE FORM ZOOM PREVENTION (iOS >= 16px) & SAFE AREA HELPERS */
    @media (max-width: 767.98px) {
        input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="range"]),
        select,
        textarea {
            font-size: 16px !important;
        }
    }

    @media (max-width: 1023.98px) {
        .table-sticky-first th:first-child,
        .table-sticky-first td:first-child {
            position: sticky;
            left: 0;
            z-index: 10;
            background-color: var(--surface, #ffffff);
        }
    }

    .safe-pb {
        padding-bottom: calc(1rem + env(safe-area-inset-bottom, 0px));
    }

    /* Print styles preservation */
    @media print {
        body, html.dark, html.dark * {
            background-color: transparent !important;
            color: #000000 !important;
            box-shadow: none !important;
            text-shadow: none !important;
        }
        .printable-slip, .printable-slip * {
            background-color: #FFFFFF !important;
            color: #000000 !important;
        }
    }

    /* ==========================================================================
       GLOBAL CLEAN UI POLISH (TYPOGRAPHY, TABLES, FOCUS RINGS & FORMS)
       ========================================================================== */
    :is(a, button, input, select, textarea, [tabindex]):focus-visible {
        outline: 2px solid var(--accent);
        outline-offset: 2px;
    }

    td.text-right,
    th.text-right,
    .tabular-nums {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum" 1;
    }

    table tbody tr {
        transition: background-color 120ms ease;
    }

    input:not([type="checkbox"]):not([type="radio"]):not(.printable-slip):not(.bg-transparent),
    select:not(.printable-slip):not(.bg-transparent),
    textarea:not(.printable-slip):not(.bg-transparent) {
        transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
    }

    input:not([type="checkbox"]):not([type="radio"]):not(.printable-slip):not(.bg-transparent):focus,
    select:not(.printable-slip):not(.bg-transparent):focus,
    textarea:not(.printable-slip):not(.bg-transparent):focus {
        border-color: var(--accent) !important;
        box-shadow: 0 0 0 3px var(--accent-soft);
    }

    /* Unified clean dashboard card & surface polish (all dashboards, light & dark) */
    main .rounded-2xl.shadow-xs,
    main .rounded-2xl.shadow-2xs {
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    html.dark main .rounded-2xl.shadow-xs,
    html.dark main .rounded-2xl.shadow-2xs,
    [data-theme="dark"] main .rounded-2xl.shadow-xs,
    [data-theme="dark"] main .rounded-2xl.shadow-2xs {
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.28);
    }

    /* ==========================================================================
       INSCRIPT FINANCE PORTAL TYPOGRAPHY (IBM Plex Sans, Weight 500 Medium)
       Scoped strictly to .finance-portal so Attendance/Staff/Employee stay untouched.
       ========================================================================== */
    body.finance-portal {
        --font-finance: 'IBM Plex Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
        font-family: var(--font-finance) !important;
        font-weight: 500 !important;
        line-height: 1.5;
        letter-spacing: -0.005em;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    body.finance-portal :is(
        h1, h2, h3, h4, h5, h6,
        p, span, a, li, label, dt, dd, strong, b, small,
        button, input, select, textarea,
        table, thead, tbody, tfoot, tr, th, td,
        aside, header, main, nav, section, article, div,
        .font-display, .font-sans, .font-mono, [class*="font-mono"],
        .font-normal, .font-medium, .font-semibold, .font-bold, .font-extrabold, .font-black
    ) {
        font-family: var(--font-finance) !important;
        font-weight: 500 !important;
    }

    body.finance-portal :is(h1, h2, h3, h4, h5, h6, .font-display) {
        letter-spacing: -0.015em;
        line-height: 1.25;
    }

    body.finance-portal :is(
        .font-mono, [class*="font-mono"],
        .tabular-nums, .tx-num, .is-num,
        td.text-right, th.text-right,
        input[type="number"]
    ) {
        font-variant-numeric: tabular-nums !important;
        font-feature-settings: "tnum" 1 !important;
        letter-spacing: -0.01em;
    }

    body.finance-portal :is(table, th, td) {
        line-height: 1.45;
    }

    body.finance-portal :is(input, select, textarea, button) {
        line-height: 1.4;
    }

    /* Smooth theme switching transitions (applied only during active theme toggle) */
    html.theme-transitioning body,
    html.theme-transitioning aside,
    html.theme-transitioning header,
    html.theme-transitioning main,
    html.theme-transitioning div,
    html.theme-transitioning section,
    html.theme-transitioning nav,
    html.theme-transitioning button,
    html.theme-transitioning a,
    html.theme-transitioning input,
    html.theme-transitioning select,
    html.theme-transitioning textarea,
    html.theme-transitioning table,
    html.theme-transitioning th,
    html.theme-transitioning td,
    html.theme-transitioning svg {
        transition-property: background-color, border-color, color, fill, stroke !important;
        transition-duration: 200ms !important;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1) !important;
    }

    @media (prefers-reduced-motion: reduce) {
        .theme-switcher-btn,
        table tbody tr,
        html.theme-transitioning * {
            transition: none !important;
        }
    }
</style>
