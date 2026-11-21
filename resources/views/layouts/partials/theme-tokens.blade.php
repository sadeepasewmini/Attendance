<style>
    /* DESIGN TOKENS BY ROLE */
    :root, [data-role="employee"] {
        --bg: #FBF8F5;
        --surface: #FFFFFF;
        --ink: #1F2A33;
        --muted: #55626B;
        --border: #EADFD8;
        --accent: #C71D21;
        --accent-soft: #FDE8E8;
        --accent-ink: #9F1619;
        --hero: #032E42;
        --sidebar: #FFFFFF;
        --sidebar-ink: #1F2A33;
        --sidebar-border: #EADFD8;
    }

    [data-role="staff"] {
        --bg: #F1F5F6;
        --surface: #FFFFFF;
        --ink: #12303A;
        --muted: #50626B;
        --border: #D5E0E3;
        --accent: #0F766E;
        --accent-soft: #D9EFEC;
        --accent-ink: #0B5C55;
        --hero: #032E42;
        --sidebar: #FFFFFF;
        --sidebar-ink: #12303A;
        --sidebar-border: #D5E0E3;
    }

    [data-role="admin"] {
        --bg: #F4F6F8;
        --surface: #FFFFFF;
        --ink: #16232B;
        --muted: #4B5C66;
        --border: #DDE4E9;
        --accent: #C71D21;
        --sidebar: #032E42;
        --sidebar-ink: #D3E1E8;
        --sidebar-border: rgba(255, 255, 255, 0.08);
        --hero: #032E42;
    }

    [data-role="super_admin"] {
        --bg: #0D1B24;
        --sidebar: #091219;
        --surface: #14262F;
        --border: #24404D;
        --ink: #E8EEF1;
        --muted: #9DB1BB;
        --accent: #F2B84B;
        --on-accent: #1A1200;
        --sidebar-ink: #E8EEF1;
        --sidebar-border: #24404D;
        --hero: #14262F;
    }

    /* Universal Status Chip Classes */
    .chip-present { background-color: #DDF3E6 !important; color: #14683A !important; border-color: #C3EAD2 !important; }
    .chip-late    { background-color: #FFF0D1 !important; color: #7A4A00 !important; border-color: #FFE0A3 !important; }
    .chip-absent  { background-color: #FDE3E3 !important; color: #9F1619 !important; border-color: #FAC7C7 !important; }
    .chip-leave   { background-color: #E0ECFB !important; color: #1E4E8C !important; border-color: #C6DEF8 !important; }
    .chip-pending { background-color: #FFF0D1 !important; color: #7A4A00 !important; border-color: #FFE0A3 !important; }

    /* WCAG AA 4.5:1 Text Contrast Enforcement for Light Themes */
    [data-role="employee"] .text-slate-400:not(.no-contrast-fix):not(.printable-slip),
    [data-role="employee"] .text-slate-300:not(.no-contrast-fix):not(.printable-slip),
    [data-role="employee"] .text-gray-400:not(.no-contrast-fix):not(.printable-slip),
    [data-role="employee"] .text-gray-300:not(.no-contrast-fix):not(.printable-slip),
    [data-role="staff"] .text-slate-400:not(.no-contrast-fix):not(.printable-slip),
    [data-role="staff"] .text-slate-300:not(.no-contrast-fix):not(.printable-slip),
    [data-role="staff"] .text-gray-400:not(.no-contrast-fix):not(.printable-slip),
    [data-role="staff"] .text-gray-300:not(.no-contrast-fix):not(.printable-slip),
    [data-role="admin"] .text-slate-400:not(.no-contrast-fix):not(.printable-slip),
    [data-role="admin"] .text-slate-300:not(.no-contrast-fix):not(.printable-slip),
    [data-role="admin"] .text-gray-400:not(.no-contrast-fix):not(.printable-slip),
    [data-role="admin"] .text-gray-300:not(.no-contrast-fix):not(.printable-slip),
    :root .text-slate-400:not(.no-contrast-fix):not(.printable-slip),
    :root .text-slate-300:not(.no-contrast-fix):not(.printable-slip),
    :root .text-gray-400:not(.no-contrast-fix):not(.printable-slip),
    :root .text-gray-300:not(.no-contrast-fix):not(.printable-slip) {
        color: var(--muted, #50626B) !important;
    }

    /* Super Admin Finance Dark Theme Overrides */
    [data-role="super_admin"] {
        color: var(--ink);
    }

    [data-role="super_admin"] .bg-white:not(.printable-slip):not([data-theme-ignore]) {
        background-color: var(--surface) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }

    [data-role="super_admin"] .bg-slate-50:not(.printable-slip):not([data-theme-ignore]),
    [data-role="super_admin"] .bg-slate-100:not(.printable-slip):not([data-theme-ignore]) {
        background-color: var(--sidebar) !important;
        border-color: var(--border) !important;
    }

    [data-role="super_admin"] .border-slate-200:not(.printable-slip),
    [data-role="super_admin"] .border-slate-200\/90:not(.printable-slip),
    [data-role="super_admin"] .border-slate-100:not(.printable-slip),
    [data-role="super_admin"] .divide-slate-100:not(.printable-slip) > * + *,
    [data-role="super_admin"] .divide-slate-200:not(.printable-slip) > * + * {
        border-color: var(--border) !important;
    }

    [data-role="super_admin"] .text-slate-900:not(.printable-slip):not(.no-dark),
    [data-role="super_admin"] .text-slate-800:not(.printable-slip):not(.no-dark) {
        color: var(--ink) !important;
    }

    [data-role="super_admin"] .text-slate-700:not(.printable-slip),
    [data-role="super_admin"] .text-slate-600:not(.printable-slip),
    [data-role="super_admin"] .text-slate-500:not(.printable-slip),
    [data-role="super_admin"] .text-slate-400:not(.printable-slip),
    [data-role="super_admin"] .text-slate-300:not(.printable-slip),
    [data-role="super_admin"] .text-gray-500:not(.printable-slip),
    [data-role="super_admin"] .text-gray-400:not(.printable-slip),
    [data-role="super_admin"] .text-gray-300:not(.printable-slip) {
        color: var(--muted) !important;
    }

    [data-role="super_admin"] input:not([type="checkbox"]):not([type="radio"]):not(.printable-slip),
    [data-role="super_admin"] select:not(.printable-slip),
    [data-role="super_admin"] textarea:not(.printable-slip) {
        background-color: var(--sidebar) !important;
        border-color: var(--border) !important;
        color: var(--ink) !important;
    }

    [data-role="super_admin"] td.text-right,
    [data-role="super_admin"] th.text-right {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important;
        font-feature-settings: "tnum" on, "lnum" on !important;
    }

    /* KEYBOARD FOCUS RINGS */
    :focus-visible {
        outline: 2px solid var(--accent, #C71D21) !important;
        outline-offset: 2px !important;
    }
    a:focus-visible,
    button:focus-visible,
    input:focus-visible,
    select:focus-visible,
    textarea:focus-visible,
    [tabindex]:focus-visible {
        outline: 2px solid var(--accent, #C71D21) !important;
        outline-offset: 2px !important;
    }

    /* RESPONSIVE NAVIGATION BREAKPOINTS */
    /* Mobile: below 900px; below 820px for employee */
    .mobile-top-nav-bar::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }
    .mobile-top-nav-bar {
        -ms-overflow-style: none !important;
        scrollbar-width: none !important;
    }

    @media (max-width: 899.98px) {
        html:not([data-role="employee"]) .desktop-sidebar {
            display: none !important;
        }
        html:not([data-role="employee"]) .mobile-top-nav-bar {
            display: flex !important;
        }
        html:not([data-role="employee"]) .mobile-sidebar-backdrop {
            display: none !important;
        }
    }
    @media (min-width: 900px) {
        html:not([data-role="employee"]) .desktop-sidebar {
            display: flex !important;
        }
        html:not([data-role="employee"]) .mobile-top-nav-bar {
            display: none !important;
        }
        html:not([data-role="employee"]) .mobile-menu-toggle {
            display: none !important;
        }
    }

    @media (max-width: 819.98px) {
        html[data-role="employee"] .desktop-sidebar {
            display: none !important;
        }
        html[data-role="employee"] .mobile-top-nav-bar {
            display: flex !important;
        }
        html[data-role="employee"] .mobile-sidebar-backdrop {
            display: none !important;
        }
    }
    @media (min-width: 820px) {
        html[data-role="employee"] .desktop-sidebar {
            display: flex !important;
        }
        html[data-role="employee"] .mobile-top-nav-bar {
            display: none !important;
        }
        html[data-role="employee"] .mobile-menu-toggle {
            display: none !important;
        }
    }

    /* Print styles preservation */
    @media print {
        body, [data-role="super_admin"], [data-role="super_admin"] * {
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
</style>
