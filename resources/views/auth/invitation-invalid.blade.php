<!DOCTYPE html>
<html lang="en" class="h-full bg-[#090D14]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invalid Invitation | INSCRIPT (PVT) LTD</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">
    <!-- Google Fonts: Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    @include('layouts.partials.guest-theme-head')
    <style>
        body, button, input, select, textarea {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
    </style>
</head>
<body class="min-h-full flex items-center justify-center p-4 sm:p-6 antialiased bg-[#090D14] text-slate-100 relative overflow-x-hidden selection:bg-[#E4262A] selection:text-white">

    <!-- Ambient Lighting: Inscript Red & Crisp Contrast -->
    <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[700px] h-[450px] bg-[#E4262A]/20 rounded-full blur-[130px] pointer-events-none"></div>
    <div class="absolute -bottom-40 right-10 w-[450px] h-[350px] bg-[#E4262A]/10 rounded-full blur-[120px] pointer-events-none"></div>

    <div class="w-full max-w-lg relative z-10 py-8">
        
        <!-- Header Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex bg-white px-7 py-4 rounded-3xl shadow-2xl shadow-black/80 border border-white/20 items-center justify-center mb-4">
                <img src="{{ asset('images/inscript-logo-official.png') }}" alt="INSCRIPT" class="h-11 sm:h-12 w-auto object-contain">
            </div>
            <div class="flex items-center justify-center gap-2 mt-1">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-500/10 text-red-400 border border-red-500/20 text-xs font-mono font-bold tracking-wider uppercase">
                    Invitation Status Notice
                </span>
            </div>
        </div>

        <!-- Card -->
        <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-[0_25px_70px_-15px_rgba(0,0,0,0.8)] border border-white/20 relative overflow-hidden text-slate-900 text-center">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-black to-[#E4262A]"></div>

            <div class="mx-auto w-16 h-16 rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 mb-5 shadow-sm">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>

            <h2 class="text-2xl font-black text-black tracking-tight">Invitation Unavailable</h2>
            <p class="text-sm text-slate-600 font-medium mt-3 leading-relaxed">
                {{ $message ?? 'This invitation link is invalid, has expired, or has already been accepted.' }}
            </p>

            <div class="mt-8 pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('login') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 rounded-2xl bg-black hover:bg-slate-900 text-white font-bold text-sm shadow-md transition-all">
                    Back to Sign In
                </a>
            </div>

            <p class="text-xs text-slate-400 mt-6">
                If you believe this is in error, please contact your company system administrator to issue a fresh invitation.
            </p>
        </div>

        <div class="text-center mt-6">
            <p class="text-xs text-slate-500 font-mono">
                INSCRIPT (PVT) LTD &bull; Attendance & Task Command Center
            </p>
        </div>
    </div>

    <x-theme-switcher :auth-mode="true" />
</body>
</html>
