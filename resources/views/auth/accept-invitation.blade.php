<!DOCTYPE html>
<html lang="en" class="h-full bg-[#090D14]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accept Invitation | INSCRIPT (PVT) LTD</title>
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
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-full flex items-center justify-center p-4 sm:p-6 antialiased bg-[#090D14] text-slate-100 relative overflow-x-hidden selection:bg-[#E4262A] selection:text-white"
      x-data="{ showPass: false, showConfirm: false, passInput: '', confirmInput: '' }">

    <!-- Ambient Lighting -->
    <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[700px] h-[450px] bg-[#E4262A]/20 rounded-full blur-[130px] pointer-events-none"></div>

    <div class="w-full max-w-lg relative z-10 py-8">
        
        <!-- Header Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex bg-white px-7 py-4 rounded-3xl shadow-2xl shadow-black/80 border border-white/20 items-center justify-center mb-4">
                <img src="{{ asset('images/inscript-logo-official.png') }}" alt="INSCRIPT" class="h-11 sm:h-12 w-auto object-contain">
            </div>
            <div class="flex items-center justify-center gap-2 mt-1">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-white/90 border border-white/15 text-xs font-mono font-bold tracking-wider uppercase">
                    Admin Invitation Portal
                </span>
            </div>
        </div>

        <!-- Card -->
        <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-[0_25px_70px_-15px_rgba(0,0,0,0.8)] border border-white/20 relative overflow-hidden text-slate-900">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-black to-[#E4262A]"></div>

            <div>
                <h2 class="text-2xl font-black text-black tracking-tight">Accept Your Invitation</h2>
                <p class="text-xs text-slate-500 font-medium mt-1">
                    Set a secure password to activate your provisioned account and access the dashboard.
                </p>
            </div>

            <!-- Invitation Summary Pill -->
            <div class="mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-500">Invited User</span>
                    <span class="font-extrabold text-slate-900">{{ $invitation->name }}</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-500">Login Email</span>
                    <span class="font-mono font-bold text-slate-900">{{ $invitation->email }}</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-500">Provisioned Role</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-50 text-[#E4262A] border border-red-200">
                        {{ strtoupper($invitation->role) }}
                    </span>
                </div>
            </div>

            @if($errors->any())
                <div class="mt-4 p-4 rounded-xl bg-red-50 border border-red-200 text-[#E4262A] text-xs font-semibold flex items-center gap-2">
                    <span class="font-bold">!</span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('invitations.accept', ['token' => $token]) }}" method="POST" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="password" class="block text-xs font-black uppercase tracking-wider text-black mb-1.5">
                        Choose Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showPass ? 'text' : 'password'" id="password" name="password" x-model="passInput" required
                               placeholder="Minimum 12 characters"
                               class="w-full px-4 py-3 bg-slate-50 hover:bg-white focus:bg-white border-2 border-slate-200 focus:border-[#E4262A] rounded-xl text-slate-900 font-mono text-xs outline-none pr-12">
                        <button type="button" @click="showPass = !showPass" class="absolute right-3.5 top-3 text-[11px] font-bold text-slate-400 hover:text-slate-800 cursor-pointer">
                            <span x-text="showPass ? 'HIDE' : 'SHOW'"></span>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-black uppercase tracking-wider text-black mb-1.5">
                        Confirm Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showConfirm ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" x-model="confirmInput" required
                               placeholder="Re-enter your chosen password"
                               class="w-full px-4 py-3 bg-slate-50 hover:bg-white focus:bg-white border-2 border-slate-200 focus:border-[#E4262A] rounded-xl text-slate-900 font-mono text-xs outline-none pr-12">
                        <button type="button" @click="showConfirm = !showConfirm" class="absolute right-3.5 top-3 text-[11px] font-bold text-slate-400 hover:text-slate-800 cursor-pointer">
                            <span x-text="showConfirm ? 'HIDE' : 'SHOW'"></span>
                        </button>
                    </div>
                </div>

                <!-- Password checklist -->
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 text-[11px] space-y-1">
                    <div class="flex items-center gap-1.5" :class="passInput.length >= 12 ? 'text-emerald-600 font-bold' : 'text-slate-400'">
                        <span>&bull;</span>
                        <span>At least 12 characters</span>
                    </div>
                    <div class="flex items-center gap-1.5" :class="/[a-zA-Z]/.test(passInput) && /[0-9]/.test(passInput) ? 'text-emerald-600 font-bold' : 'text-slate-400'">
                        <span>&bull;</span>
                        <span>Contains letters and numbers</span>
                    </div>
                    <div class="flex items-center gap-1.5" :class="passInput.length > 0 && passInput === confirmInput ? 'text-emerald-600 font-bold' : 'text-slate-400'">
                        <span>&bull;</span>
                        <span>Passwords match</span>
                    </div>
                </div>

                <button type="submit" class="w-full mt-2 py-3.5 px-4 bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] hover:from-[#C91F23] hover:to-[#9F1619] text-white font-black text-xs uppercase tracking-wider rounded-xl shadow-lg shadow-red-600/30 transition-all cursor-pointer flex items-center justify-center gap-2">
                    <span>Activate Account & Sign In</span>
                    <span class="text-sm">&rarr;</span>
                </button>
            </form>
        </div>
    </div>
    <x-theme-switcher :auth-mode="true" />
</body>
</html>
