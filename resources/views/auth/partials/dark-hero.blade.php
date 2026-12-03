        <div class="auth-glow" aria-hidden="true"></div>

        <!-- Left Brand Hero -->
        <aside class="auth-hero" aria-label="INSCRIPT Attendance and Shift System">
            <svg class="hero-rings" viewBox="0 0 560 560" aria-hidden="true">
                <g class="hero-ring-outer">
                    <circle cx="280" cy="280" r="248" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="1" stroke-dasharray="3 12" />
                    <circle cx="280" cy="32" r="4" fill="#E4262A" />
                </g>
                <g class="hero-ring-inner">
                    <circle cx="280" cy="280" r="196" fill="none" stroke="rgba(255,255,255,0.06)" stroke-width="1" />
                </g>
            </svg>

            <div class="hero-header">
                <img src="{{ asset('images/inscript-logo-white.svg') }}" alt="INSCRIPT" class="hero-logo">
                <span class="hero-system">Attendance &amp; Shift System</span>
            </div>

            <div class="hero-body">
                <div class="hero-pill">
                    <span class="pulse-dot" aria-hidden="true"></span>
                    <span>{{ $badge ?? 'Account security' }}</span>
                </div>
                <h2 class="hero-title">{{ $heroTitle ?? 'INSCRIPT Workforce & Shift Portal' }}</h2>
                <p class="hero-desc">{{ $heroDesc ?? 'Secure attendance tracking, shift management, and workforce operations for INSCRIPT (Private) Limited.' }}</p>
            </div>

            <div class="hero-footer">
                &copy; {{ date('Y') }} INSCRIPT (PRIVATE) LIMITED &middot; Halloluwa, Kandy &middot; <a href="https://inscript.lk" target="_blank" rel="noopener noreferrer">inscript.lk</a>
            </div>
        </aside>
