<!DOCTYPE html>
<html lang="en" class="h-full bg-[#090D14]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | INSCRIPT (PVT) LTD</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('')inscript-favicon.png }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">
    <!-- Google Fonts: Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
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
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-white/90 border border-white/15 text-xs font-mono font-bold tracking-wider uppercase">
                    Account Recovery Portal
                </span>
            </div>
        </div>

        <!-- Card -->
        <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-[0_25px_70px_-15px_rgba(0,0,0,0.8)] border border-white/20 relative overflow-hidden text-slate-900">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-black to-[#E4262A]"></div>

            <div>
                <h2 class="text-2xl font-black text-black tracking-tight">Forgot Password?</h2>
                <p class="text-xs text-slate-500 font-medium mt-1">
                    Enter your registered account email below to receive a secure password recovery link.
                </p>
            </div>

            @if(session('status'))
                <div class="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                    <span class="text-emerald-600 font-bold">✓</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mt-4 p-4 rounded-xl bg-red-50 border border-red-200 text-[#E4262A] text-xs font-semibold flex items-center gap-2">
                    <span class="font-bold">!</span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-black uppercase tracking-wider text-black mb-1.5">
                        Registered Email Address
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full px-4 py-3 bg-slate-50 hover:bg-white focus:bg-white border-2 border-slate-200 focus:border-[#E4262A] focus:ring-4 focus:ring-red-500/10 rounded-xl text-slate-900 placeholder-slate-400 font-semibold text-xs transition-all outline-none"
                           placeholder="you@company.com">
                </div>

                <button type="submit" class="w-full mt-2 py-3.5 px-4 bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] hover:from-[#C91F23] hover:to-[#9F1619] text-white font-black text-xs uppercase tracking-wider rounded-xl shadow-lg shadow-red-600/30 transition-all cursor-pointer flex items-center justify-center gap-2">
                    <span>Send Password Reset Link</span>
                    <span class="text-sm">&rarr;</span>
                </button>

                <div class="pt-4 text-center border-t border-slate-100">
                    <a href="{{ route('login') }}" class="text-xs font-bold text-slate-600 hover:text-[#E4262A] transition-colors inline-flex items-center gap-1">
                        <span>&larr;</span>
                        <span>Back to Sign In</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
