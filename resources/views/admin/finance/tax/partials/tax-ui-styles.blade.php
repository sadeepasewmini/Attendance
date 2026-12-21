<style>
  /* ==================== INSCRIPT Corporate Tax Management (.tx) ==================== */
  .tx {
    --tx-ok: #15803d;
    --tx-ok-bg: rgba(22, 163, 74, 0.1);
    --tx-ok-border: rgba(22, 163, 74, 0.28);
    --tx-ok-ink: #166534;

    --tx-warn: #b45309;
    --tx-warn-bg: rgba(245, 158, 11, 0.12);
    --tx-warn-border: rgba(245, 158, 11, 0.34);
    --tx-warn-ink: #92400e;

    --tx-neg: #be123c;
    --tx-neg-bg: rgba(225, 29, 72, 0.1);
    --tx-neg-border: rgba(225, 29, 72, 0.3);
    --tx-neg-ink: #9f1239;

    --tx-info: #1d4ed8;
    --tx-info-bg: rgba(59, 130, 246, 0.1);
    --tx-info-border: rgba(59, 130, 246, 0.28);
    --tx-info-ink: #1e40af;

    color: var(--ink);
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    max-width: 100%;
    overflow-x: clip;
  }

  html.dark .tx,
  [data-theme="dark"] .tx {
    --tx-ok: #4ade80;
    --tx-ok-bg: rgba(34, 197, 94, 0.15);
    --tx-ok-border: rgba(74, 222, 128, 0.32);
    --tx-ok-ink: #86efac;

    --tx-warn: #fbbf24;
    --tx-warn-bg: rgba(245, 158, 11, 0.16);
    --tx-warn-border: rgba(251, 191, 36, 0.34);
    --tx-warn-ink: #fde68a;

    --tx-neg: #fb7185;
    --tx-neg-bg: rgba(244, 63, 94, 0.16);
    --tx-neg-border: rgba(251, 113, 133, 0.34);
    --tx-neg-ink: #fda4af;

    --tx-info: #60a5fa;
    --tx-info-bg: rgba(59, 130, 246, 0.16);
    --tx-info-border: rgba(96, 165, 250, 0.34);
    --tx-info-ink: #93c5fd;
  }

  .tx-num {
    font-variant-numeric: tabular-nums;
    font-feature-settings: "tnum" 1;
  }

  .tx-sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
  }

  .tx :is(a, button, input, select, textarea):focus-visible {
    outline: 2px solid var(--accent);
    outline-offset: 2px;
  }

  /* ==================== HERO (Matches Finance Dashboard Banner) ==================== */
  .tx-hero {
    position: relative;
    overflow: hidden;
    border-radius: 16px;
    background: linear-gradient(to right, #E4262A, #C91F23, #B91C1C);
    color: #ffffff;
    padding: 1.35rem 1.5rem;
    border: 1px solid rgba(248, 113, 113, 0.3);
    box-shadow: 0 20px 25px -5px rgba(239, 68, 68, 0.15), 0 8px 10px -6px rgba(239, 68, 68, 0.1);
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1.25rem;
    align-items: center;
  }

  @media (min-width: 1024px) {
    .tx-hero {
      grid-template-columns: minmax(0, 1.45fr) minmax(300px, 0.85fr);
      padding: 1.5rem 2rem;
    }
  }

  .tx-hero::before {
    content: "";
    position: absolute;
    inset: 0;
    background-image: radial-gradient(#ffffff 1px, transparent 1px);
    background-size: 16px 16px;
    opacity: 0.1;
    pointer-events: none;
  }

  .tx-hero::after {
    content: "";
    position: absolute;
    top: -96px;
    right: -96px;
    width: 384px;
    height: 384px;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.1);
    filter: blur(48px);
    pointer-events: none;
  }

  .tx-hero-left,
  .tx-hero-glass {
    position: relative;
    z-index: 1;
    min-width: 0;
  }

  .tx-hero-chips {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.45rem;
    margin-bottom: 0.65rem;
  }

  .tx-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.25rem 0.6rem;
    border-radius: 9999px;
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    background: rgba(255, 255, 255, 0.12);
    color: #f8fafc;
    border: 1px solid rgba(255, 255, 255, 0.18);
    backdrop-filter: blur(6px);
  }

  .tx-chip--accent {
    background: rgba(255, 255, 255, 0.2);
    color: #ffffff;
    border-color: rgba(255, 255, 255, 0.3);
  }

  .tx-chip--ok {
    background: rgba(34, 197, 94, 0.22);
    color: #dcfce7;
    border-color: rgba(74, 222, 128, 0.4);
  }

  .tx-chip--warn {
    background: rgba(245, 158, 11, 0.22);
    color: #fef3c7;
    border-color: rgba(251, 191, 36, 0.4);
  }

  .tx-hero h1 {
    margin: 0;
    font-size: clamp(1.25rem, 2.2vw, 1.65rem);
    font-weight: 800;
    letter-spacing: -0.02em;
    color: #ffffff;
    line-height: 1.2;
  }

  .tx-hero-sub {
    margin: 0.35rem 0 0;
    font-size: 0.8125rem;
    color: rgba(241, 245, 249, 0.85);
    line-height: 1.45;
  }

  .tx-hero-glass {
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 16px;
    padding: 1rem 1.1rem;
    backdrop-filter: blur(12px);
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
  }

  .tx-hero-pos-label {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: rgba(226, 232, 240, 0.85);
  }

  .tx-hero-pos-val {
    font-size: 1.375rem;
    font-weight: 800;
    color: #ffffff;
    line-height: 1.2;
    margin-top: 0.15rem;
    word-break: break-word;
  }

  .tx-fy-form {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    align-items: center;
  }

  .tx-fy-select {
    flex: 1 1 130px;
    min-width: 0;
    height: 36px;
    padding: 0 0.7rem;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.45);
    background: rgba(255, 255, 255, 0.94);
    color: #0f172a;
    font-size: 0.75rem;
    font-weight: 700;
  }

  .tx-fy-select option {
    background: #ffffff;
    color: #0f172a;
  }

  .tx-hero .tx-btn--primary {
    background: #ffffff;
    color: #C71D21;
    border: 1px solid rgba(255, 255, 255, 0.85);
    font-weight: 800;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.12);
  }

  .tx-hero .tx-btn--primary:hover {
    background: #F4F6F8;
    color: #B91C1C;
  }

  /* ==================== ALERTS ==================== */
  .tx-alert {
    display: flex;
    align-items: flex-start;
    gap: 0.7rem;
    padding: 0.85rem 1rem;
    border-radius: 14px;
    font-size: 0.8125rem;
    border: 1px solid var(--border);
    background: var(--surface);
  }

  .tx-alert i {
    flex-shrink: 0;
    width: 18px;
    height: 18px;
    margin-top: 1px;
  }

  .tx-alert--warn {
    background: var(--tx-warn-bg);
    border-color: var(--tx-warn-border);
    color: var(--tx-warn-ink);
  }

  .tx-alert--neg {
    background: var(--tx-neg-bg);
    border-color: var(--tx-neg-border);
    color: var(--tx-neg-ink);
  }

  .tx-alert--info {
    background: var(--tx-info-bg);
    border-color: var(--tx-info-border);
    color: var(--tx-info-ink);
  }

  /* ==================== SHELL & TOP NAVBAR ==================== */
  .tx-shell {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    min-width: 0;
    width: 100%;
  }

  .tx-nav {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 0.5rem 0.6rem;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    display: flex;
    flex-direction: row;
    flex-wrap: nowrap;
    align-items: center;
    gap: 0.35rem;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
  }

  @media (min-width: 1024px) {
    .tx-nav {
      flex-wrap: wrap;
      overflow-x: visible;
      padding: 0.55rem 0.65rem;
      gap: 0.38rem;
    }
  }

  .tx-nav-group {
    display: none;
  }

  .tx-nav-item {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.45rem 0.72rem;
    border-radius: 11px;
    border: 1px solid transparent;
    background: transparent;
    color: var(--ink);
    text-align: left;
    cursor: pointer;
    flex-shrink: 0;
    transition: background-color 0.15s ease, border-color 0.15s ease;
  }

  .tx-nav-item:hover {
    background: var(--hover-bg);
  }

  .tx-nav-item.is-active {
    background: var(--accent-soft);
    border-color: var(--border);
  }

  .tx-nav-item.is-active::after {
    content: "";
    position: absolute;
    left: 10px;
    right: 10px;
    bottom: 0;
    height: 2.5px;
    border-radius: 3px 3px 0 0;
    background: var(--accent);
  }

  .tx-nav-icon {
    width: 26px;
    height: 26px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--surface-secondary);
    color: var(--muted);
    flex-shrink: 0;
    transition: background-color 0.15s ease, color 0.15s ease;
  }

  .tx-nav-icon i {
    width: 14px;
    height: 14px;
  }

  .tx-nav-item.is-active .tx-nav-icon {
    background: var(--accent);
    color: var(--on-accent);
  }

  .tx-nav-text {
    min-width: 0;
    flex: 0 1 auto;
  }

  .tx-nav-title {
    display: block;
    font-size: 0.75rem;
    font-weight: 700;
    color: var(--ink);
    white-space: nowrap;
  }

  .tx-nav-item.is-active .tx-nav-title {
    color: var(--accent-ink);
  }

  .tx-nav-desc {
    display: none;
  }

  .tx-nav-step {
    display: inline-block;
    font-size: 0.625rem;
    font-weight: 700;
    color: var(--muted);
    font-variant-numeric: tabular-nums;
  }

  .tx-main {
    min-width: 0;
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
  }

  .tx-pane {
    animation: txPaneIn 0.2s ease-out;
    display: flex;
    flex-direction: column;
    gap: 1.15rem;
    min-width: 0;
  }

  @keyframes txPaneIn {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: translateY(0); }
  }

  @media (prefers-reduced-motion: reduce) {
    .tx-pane,
    .tx-bar-fill,
    .tx-wiz-progress-fill {
      animation: none !important;
      transition: none !important;
    }
  }

  /* ==================== CARDS & SECTION HEADERS ==================== */
  .tx-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 1.15rem 1.25rem;
    min-width: 0;
  }

  .tx-sechead {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding-bottom: 0.85rem;
    border-bottom: 1px solid var(--border);
    margin-bottom: 1rem;
  }

  .tx-sechead h2,
  .tx-sechead h3 {
    margin: 0;
    font-size: 0.95rem;
    font-weight: 800;
    color: var(--ink);
  }

  .tx-sechead p {
    margin: 0.2rem 0 0;
    font-size: 0.75rem;
    color: var(--muted);
  }

  /* ==================== KPI GRIDS ==================== */
  .tx-kpi-grid-lg {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 0.85rem;
  }

  @media (min-width: 640px) {
    .tx-kpi-grid-lg {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }

  @media (min-width: 1280px) {
    .tx-kpi-grid-lg {
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }
  }

  .tx-kpi-lg {
    background: var(--surface);
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    border-radius: 16px;
    padding: 1rem 1.05rem;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
  }

  .tx-kpi-lg--info { border-top-color: var(--tx-info); }
  .tx-kpi-lg--ok { border-top-color: var(--tx-ok); }
  .tx-kpi-lg--warn { border-top-color: var(--tx-warn); }

  .tx-kpi-lg-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
  }

  .tx-kpi-lg-label {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--muted);
  }

  .tx-kpi-lg-icon {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: var(--surface-secondary);
    color: var(--ink);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  .tx-kpi-lg-icon i {
    width: 14px;
    height: 14px;
  }

  .tx-kpi-lg-val {
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--ink);
    word-break: break-word;
  }

  .tx-kpi-lg-sub {
    font-size: 0.7rem;
    color: var(--muted);
  }

  .tx-kpi-grid-sm {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.7rem;
  }

  @media (min-width: 1280px) {
    .tx-kpi-grid-sm {
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }
  }

  .tx-kpi-sm {
    background: var(--surface-secondary);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 0.75rem 0.85rem;
    min-width: 0;
  }

  .tx-kpi-sm-label {
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--muted);
  }

  .tx-kpi-sm-val {
    font-size: 0.875rem;
    font-weight: 800;
    color: var(--ink);
    margin-top: 0.2rem;
    word-break: break-word;
  }

  .tx-kpi-sm-sub {
    font-size: 0.65rem;
    color: var(--muted);
    margin-top: 0.15rem;
  }

  /* ==================== CHARTS ==================== */
  .tx-charts-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1rem;
  }

  @media (min-width: 1024px) {
    .tx-charts-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }

  .tx-bar-row {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    margin-bottom: 0.65rem;
  }

  .tx-bar-row:last-child {
    margin-bottom: 0;
  }

  .tx-bar-head {
    display: flex;
    justify-content: space-between;
    gap: 0.5rem;
    font-size: 0.75rem;
    color: var(--ink);
  }

  .tx-bar-track {
    width: 100%;
    height: 8px;
    border-radius: 9999px;
    background: var(--surface-secondary);
    overflow: hidden;
  }

  .tx-bar-fill {
    height: 100%;
    border-radius: 9999px;
    background: var(--accent);
    transition: width 0.4s ease;
  }

  .tx-bar-fill--warn { background: var(--tx-warn); }
  .tx-bar-fill--ok { background: var(--tx-ok); }
  .tx-bar-fill--neg { background: var(--tx-neg); }

  .tx-bar-empty {
    padding: 1.25rem 0.5rem;
    text-align: center;
    font-size: 0.75rem;
    color: var(--muted);
  }

  /* ==================== WIZARD ==================== */
  .tx-wiz-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
  }

  .tx-wiz-progress {
    width: 100%;
    height: 8px;
    border-radius: 9999px;
    background: var(--surface-secondary);
    overflow: hidden;
    margin-bottom: 1rem;
    border: 1px solid var(--border);
  }

  .tx-wiz-progress-fill {
    height: 100%;
    background: var(--tx-ok);
    transition: width 0.35s ease;
  }

  .tx-wiz-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 0.65rem;
  }

  @media (min-width: 640px) {
    .tx-wiz-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }

  @media (min-width: 1280px) {
    .tx-wiz-grid {
      grid-template-columns: repeat(5, minmax(0, 1fr));
    }
  }

  .tx-wiz-step {
    text-align: left;
    padding: 0.75rem;
    border-radius: 12px;
    border: 1px solid var(--border);
    background: var(--surface-secondary);
    color: var(--ink);
    cursor: pointer;
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    transition: border-color 0.15s ease, background-color 0.15s ease;
  }

  .tx-wiz-step:hover {
    border-color: var(--accent);
  }

  .tx-wiz-step.is-done {
    background: var(--tx-ok-bg);
    border-color: var(--tx-ok-border);
  }

  .tx-wiz-check {
    display: inline-flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.65rem;
    font-weight: 800;
    text-transform: uppercase;
    color: var(--muted);
  }

  .tx-wiz-step.is-done .tx-wiz-check {
    color: var(--tx-ok-ink);
  }

  /* ==================== FORMS, INPUTS, BUTTONS ==================== */
  .tx-form-panel {
    background: var(--surface-secondary);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 1rem;
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 0.75rem;
    align-items: end;
  }

  @media (min-width: 768px) {
    .tx-form-panel {
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }
  }

  .tx-field {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    min-width: 0;
  }

  .tx-field label {
    font-size: 0.6875rem;
    font-weight: 700;
    color: var(--muted);
  }

  .tx-input {
    width: 100%;
    min-width: 0;
    height: 36px;
    padding: 0 0.7rem;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: var(--input-bg);
    color: var(--input-text);
    font-size: 0.75rem;
  }

  .tx-input::placeholder {
    color: var(--placeholder);
  }

  .tx-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    height: 36px;
    padding: 0 0.9rem;
    border-radius: 10px;
    font-size: 0.75rem;
    font-weight: 700;
    border: 1px solid transparent;
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
    transition: opacity 0.15s ease, background-color 0.15s ease;
  }

  .tx-btn i {
    width: 14px;
    height: 14px;
  }

  .tx-btn--primary {
    background: var(--accent);
    color: var(--on-accent);
  }

  .tx-btn--primary:hover {
    opacity: 0.92;
  }

  .tx-btn--ghost {
    background: var(--surface-secondary);
    color: var(--ink);
    border-color: var(--border);
  }

  .tx-btn--ghost:hover {
    background: var(--hover-bg);
  }

  .tx-btn--sm {
    height: 30px;
    padding: 0 0.65rem;
    font-size: 0.7rem;
    border-radius: 8px;
  }

  /* ==================== TABLES & BADGES ==================== */
  .tx-table-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: var(--surface);
  }

  .tx-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 0.75rem;
  }

  .tx-table th {
    background: var(--surface-secondary);
    color: var(--muted);
    font-size: 0.65rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.65rem 0.8rem;
    border-bottom: 1px solid var(--border);
    white-space: nowrap;
  }

  .tx-table td {
    padding: 0.65rem 0.8rem;
    border-bottom: 1px solid var(--border);
    color: var(--ink);
    vertical-align: middle;
  }

  .tx-table tbody tr:last-child td {
    border-bottom: 0;
  }

  .tx-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.2rem 0.55rem;
    border-radius: 9999px;
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    border: 1px solid transparent;
    white-space: nowrap;
  }

  .tx-badge--ok { background: var(--tx-ok-bg); color: var(--tx-ok-ink); border-color: var(--tx-ok-border); }
  .tx-badge--warn { background: var(--tx-warn-bg); color: var(--tx-warn-ink); border-color: var(--tx-warn-border); }
  .tx-badge--neg { background: var(--tx-neg-bg); color: var(--tx-neg-ink); border-color: var(--tx-neg-border); }
  .tx-badge--info { background: var(--tx-info-bg); color: var(--tx-info-ink); border-color: var(--tx-info-border); }
  .tx-badge--mute { background: var(--surface-secondary); color: var(--muted); border-color: var(--border); }

  /* ==================== WORKSPACE PARTIAL (.tx-ws) REMAP ==================== */
  .tx-ws {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    overflow: hidden;
    color: var(--ink);
    min-width: 0;
  }

  .tx-ws-top {
    background: var(--surface-secondary);
    border-bottom: 1px solid var(--border);
    padding: 0.75rem 1rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
  }

  .tx-ws-tabs {
    background: var(--surface-secondary);
    border-bottom: 1px solid var(--border);
    padding: 0.55rem 1rem;
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    gap: 0.4rem;
    -webkit-overflow-scrolling: touch;
  }

  .tx-ws-tab {
    padding: 0.42rem 0.8rem;
    border-radius: 9999px;
    font-size: 0.72rem;
    font-weight: 700;
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--muted);
    cursor: pointer;
    white-space: nowrap;
    flex-shrink: 0;
    transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
  }

  .tx-ws-tab:hover {
    color: var(--ink);
    background: var(--hover-bg);
  }

  .tx-ws-tab.is-active {
    background: var(--accent);
    color: var(--on-accent);
    border-color: var(--accent);
  }

  /* Remap legacy hard-coded dark classes inside .tx-ws */
  .tx-ws [class~="bg-[#12202b]"] { background-color: var(--surface) !important; }
  .tx-ws [class~="bg-[#0f1b24]"],
  .tx-ws [class~="bg-[#1a2e3d]"],
  .tx-ws [class~="bg-[#0f1b24]/60"],
  .tx-ws [class~="bg-[#0f1b24]/50"] { background-color: var(--surface-secondary) !important; }
  .tx-ws [class~="text-white"] { color: var(--ink) !important; }
  .tx-ws [class~="text-slate-300"],
  .tx-ws [class~="text-slate-400"] { color: var(--muted) !important; }
  .tx-ws [class~="text-amber-300"],
  .tx-ws [class~="text-amber-200"] { color: var(--tx-warn-ink) !important; }
  .tx-ws [class~="text-emerald-300"],
  .tx-ws [class~="text-emerald-400"] { color: var(--tx-ok-ink) !important; }
  .tx-ws [class~="text-rose-300"],
  .tx-ws [class~="text-rose-400"] { color: var(--tx-neg-ink) !important; }
  .tx-ws [class~="text-blue-300"] { color: var(--tx-info-ink) !important; }
  .tx-ws [class~="border-[#1e3547]"],
  .tx-ws [class~="border-[#2a475e]"],
  .tx-ws [class~="divide-[#1e3547]"] > :not(:first-child) { border-color: var(--border) !important; }
  .tx-ws [class~="bg-[#c71d21]"] { background-color: var(--accent) !important; color: var(--on-accent) !important; }

  .tx-ws input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
  .tx-ws select,
  .tx-ws textarea {
    background-color: var(--input-bg) !important;
    color: var(--input-text) !important;
    border-color: var(--border) !important;
  }

  .tx-ws input::placeholder,
  .tx-ws textarea::placeholder {
    color: var(--placeholder) !important;
  }

  .tx-ws input[type="file"]::file-selector-button {
    background: var(--surface-secondary);
    color: var(--ink);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 0.3rem 0.65rem;
    font-size: 0.72rem;
    font-weight: 700;
    cursor: pointer;
    margin-right: 0.5rem;
  }

  /* ==================== PRINT ==================== */
  @media print {
    .tx-nav,
    .tx-fy-form,
    .tx-no-print {
      display: none !important;
    }
    .tx-shell {
      display: block !important;
    }
  }
</style>
