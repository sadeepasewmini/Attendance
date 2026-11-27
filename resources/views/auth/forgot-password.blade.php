<!DOCTYPE html>
<html lang="en" class="h-full bg-[#090D14]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | INSCRIPT (PVT) LTD</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">
    <!-- Google Fonts: Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    @include('layouts.partials.guest-theme-head')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>
        body, button, input, select, textarea {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-full flex items-center justify-center p-4 sm:p-6 antialiased bg-[#090D14] text-slate-100 relative overflow-x-hidden selection:bg-[#E4262A] selection:text-white">

    <!-- Ambient Lighting: Inscript Red & Crisp Contrast -->
    <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[700px] h-[450px] bg-[#E4262A]/20 rounded-full blur-[130px] pointer-events-none"></div>
    <div class="absolute -bottom-40 right-10 w-[450px] h-[350px] bg-[#E4262A]/10 rounded-full blur-[120px] pointer-events-none"></div>
    <div class="absolute inset-0 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:24px_24px] opacity-[0.035] pointer-events-none"></div>

    <div class="w-full max-w-lg relative z-10 py-8">
        
        <!-- Header Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex bg-white px-7 py-4 rounded-3xl shadow-2xl shadow-black/80 border border-white/20 items-center justify-center mb-4 transform hover:scale-105 transition-all duration-300">
                <img src="{{ asset('images/inscript-logo-official.png') }}" alt="INSCRIPT" class="h-11 sm:h-12 w-auto object-contain">
            </div>
            <div class="flex items-center justify-center gap-2 mt-1">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-white/90 border border-white/15 text-xs font-mono font-bold tracking-wider uppercase backdrop-blur-md">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A] animate-pulse"></span>
                    Account Recovery Portal
                </span>
                <span class="text-white/40">&bull;</span>
                <a href="https://inscript.lk" target="_blank" class="text-xs text-[#E4262A] hover:text-red-400 font-mono font-semibold transition-colors">inscript.lk</a>
            </div>
        </div>

        <!-- Card -->
        <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-[0_25px_70px_-15px_rgba(0,0,0,0.8)] border border-white/20 relative overflow-hidden text-slate-900"
             x-data="{ submitting: false }">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-black to-[#E4262A]"></div>

            <div>
                <h2 class="text-2xl font-black text-black tracking-tight font-display">Forgot Password?</h2>
                <p class="text-xs text-slate-500 font-medium mt-1.5 leading-relaxed">
                    Enter your registered account email below. We'll dispatch a secure 6-digit verification code (OTP) to your inbox to reset your password.
                </p>
            </div>

            @if(session('status'))
                <div class="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2 shadow-xs">
                    <span class="text-emerald-600 font-bold">&#10003;</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mt-4 p-4 rounded-xl bg-red-50 border border-red-200 text-[#E4262A] text-xs font-semibold flex items-center gap-2 shadow-xs">
                    <span class="font-bold">!</span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4" @submit="submitting = true">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-black uppercase tracking-wider text-black mb-1.5">
                        Registered Email Address
                    </label>
                    <div class="relative">
                        <input type="email" id="email" name="email" value="{{ old('email', session('password_reset_email')) }}" required autofocus
                               class="w-full px-4 py-3 bg-slate-50 hover:bg-white focus:bg-white border-2 border-slate-200 focus:border-[#E4262A] focus:ring-4 focus:ring-red-500/10 rounded-xl text-slate-900 placeholder-slate-400 font-semibold text-xs transition-all outline-none"
                               placeholder="you@company.com">
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-400 font-medium">Works for all roles: Admin, Staff, Project Leader, and Employee.</p>
                </div>

                <button type="submit" 
                        :disabled="submitting"
                        :class="submitting ? 'opacity-70 cursor-not-allowed' : 'hover:from-[#C91F23] hover:to-[#9F1619] active:scale-[0.98]'"
                        class="w-full mt-2 py-3.5 px-4 bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] text-white font-black text-xs uppercase tracking-wider rounded-xl shadow-lg shadow-red-600/30 transition-all cursor-pointer flex items-center justify-center gap-2">
                    <template x-if="submitting">
                        <span class="inline-flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Sending Verification Code...</span>
                        </span>
                    </template>
                    <template x-if="!submitting">
                        <span class="inline-flex items-center gap-2">
                            <span>Send Verification Code (OTP)</span>
                            <span class="text-sm">&rarr;</span>
                        </span>
                    </template>
                </button>

                <div class="pt-4 text-center border-t border-slate-100">
                    <a href="{{ route('login') }}" class="text-xs font-bold text-slate-600 hover:text-[#E4262A] transition-colors inline-flex items-center gap-1.5">
                        <span>&larr;</span>
                        <span>Back to Sign In</span>
                    </a>
                </div>
            </form>
        </div>

        <!-- Footer -->
        <div class="text-center text-xs text-white/60 mt-8 space-y-1.5 font-medium">
            <p>&copy; {{ date('Y') }} <strong class="text-white font-bold">INSCRIPT (PRIVATE) LIMITED</strong> &bull; Halloluwa, Kandy, Sri Lanka</p>
            <p class="text-[11px] text-white/40">
                Hotline: <span class="text-white/70 font-mono">+94 70 7000 101</span> &bull; 
                <a href="https://inscript.lk" target="_blank" class="text-[#E4262A] hover:text-red-400 underline font-semibold transition-colors">inscript.lk</a> &bull; 
                <span class="text-white/70 font-mono">info@inscript.lk</span>
            </p>
        </div>
    </div>
    <x-theme-switcher :auth-mode="true" />
</body>
</html>
