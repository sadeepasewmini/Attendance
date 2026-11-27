<!DOCTYPE html>
<html lang="en" class="h-full bg-[#090D14]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password | INSCRIPT (PVT) LTD</title>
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
<body class="min-h-full flex items-center justify-center p-4 sm:p-6 antialiased bg-[#090D14] text-slate-100 relative overflow-x-hidden selection:bg-[#E4262A] selection:text-white"
      x-data="{ 
          showPass: false, 
          showConfirm: false, 
          passInput: '', 
          confirmInput: '',
          submitting: false,
          get isValid() {
              return this.passInput.length >= 12 && 
                     /[a-zA-Z]/.test(this.passInput) && 
                     /[0-9]/.test(this.passInput) && 
                     this.passInput === this.confirmInput;
          }
      }">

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
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    OTP Verified &bull; Set Password
                </span>
                <span class="text-white/40">&bull;</span>
                <a href="https://inscript.lk" target="_blank" class="text-xs text-[#E4262A] hover:text-red-400 font-mono font-semibold transition-colors">inscript.lk</a>
            </div>
        </div>

        <!-- Card -->
        <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-[0_25px_70px_-15px_rgba(0,0,0,0.8)] border border-white/20 relative overflow-hidden text-slate-900">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-emerald-500 via-black to-[#E4262A]"></div>

            <div>
                <h2 class="text-2xl font-black text-black tracking-tight font-display">Create New Password</h2>
                <p class="text-xs text-slate-500 font-medium mt-1 leading-relaxed">
                    Identity verified for <span class="font-bold text-slate-800 font-mono bg-slate-100 px-2 py-0.5 rounded">{{ $email }}</span>. Enter your new password below.
                </p>
            </div>

            @if(session('success'))
                <div class="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2 shadow-xs">
                    <span class="text-emerald-600 font-bold">&#10003;</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mt-4 p-4 rounded-xl bg-red-50 border border-red-200 text-[#E4262A] text-xs font-semibold flex items-start gap-2 shadow-xs">
                    <span class="font-bold mt-0.5">!</span>
                    <div>
                        @foreach($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" class="mt-6 space-y-4" @submit="submitting = true">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-black mb-1.5">
                        Account Email
                    </label>
                    <input type="email" value="{{ $email }}" disabled
                           class="w-full px-4 py-3 bg-slate-100 border border-slate-200 rounded-xl text-slate-600 font-mono text-xs cursor-not-allowed select-none">
                </div>

                <div>
                    <label for="password" class="block text-xs font-black uppercase tracking-wider text-black mb-1.5">
                        New Password
                    </label>
                    <div class="relative">
                        <input :type="showPass ? 'text' : 'password'" id="password" name="password" x-model="passInput" required autofocus
                               placeholder="Minimum 12 characters"
                               class="w-full px-4 py-3 bg-slate-50 hover:bg-white focus:bg-white border-2 border-slate-200 focus:border-[#E4262A] focus:ring-4 focus:ring-red-500/10 rounded-xl text-slate-900 font-mono text-xs transition-all outline-none pr-16">
                        <button type="button" @click="showPass = !showPass" class="absolute right-3.5 top-3 text-[11px] font-bold text-slate-400 hover:text-slate-800 cursor-pointer">
                            <span x-text="showPass ? 'HIDE' : 'SHOW'"></span>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-black uppercase tracking-wider text-black mb-1.5">
                        Confirm New Password
                    </label>
                    <div class="relative">
                        <input :type="showConfirm ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" x-model="confirmInput" required
                               placeholder="Re-enter your new password"
                               class="w-full px-4 py-3 bg-slate-50 hover:bg-white focus:bg-white border-2 border-slate-200 focus:border-[#E4262A] focus:ring-4 focus:ring-red-500/10 rounded-xl text-slate-900 font-mono text-xs transition-all outline-none pr-16">
                        <button type="button" @click="showConfirm = !showConfirm" class="absolute right-3.5 top-3 text-[11px] font-bold text-slate-400 hover:text-slate-800 cursor-pointer">
                            <span x-text="showConfirm ? 'HIDE' : 'SHOW'"></span>
                        </button>
                    </div>
                </div>

                <!-- Password Requirements Checklist -->
                <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200 text-xs space-y-1.5">
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Password Requirements</div>
                    <div class="flex items-center gap-2" :class="passInput.length >= 12 ? 'text-emerald-700 font-bold' : 'text-slate-400'">
                        <span x-text="passInput.length >= 12 ? '✓' : '•'"></span>
                        <span>At least 12 characters long</span>
                    </div>
                    <div class="flex items-center gap-2" :class="/[a-zA-Z]/.test(passInput) && /[0-9]/.test(passInput) ? 'text-emerald-700 font-bold' : 'text-slate-400'">
                        <span x-text="/[a-zA-Z]/.test(passInput) && /[0-9]/.test(passInput) ? '✓' : '•'"></span>
                        <span>Contains both letters and numbers</span>
                    </div>
                    <div class="flex items-center gap-2" :class="passInput.length > 0 && passInput === confirmInput ? 'text-emerald-700 font-bold' : 'text-slate-400'">
                        <span x-text="passInput.length > 0 && passInput === confirmInput ? '✓' : '•'"></span>
                        <span>Password confirmation matches</span>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" 
                        :disabled="!isValid || submitting"
                        :class="(isValid && !submitting) ? 'bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] hover:from-[#C91F23] hover:to-[#9F1619] shadow-lg shadow-red-600/30 cursor-pointer active:scale-[0.98]' : 'bg-slate-300 text-slate-500 cursor-not-allowed shadow-none'"
                        class="w-full mt-4 py-3.5 px-4 text-white font-black text-xs uppercase tracking-wider rounded-xl transition-all flex items-center justify-center gap-2">
                    <template x-if="submitting">
                        <span class="inline-flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Updating Password...</span>
                        </span>
                    </template>
                    <template x-if="!submitting">
                        <span class="inline-flex items-center gap-2">
                            <span>Update Password &amp; Continue</span>
                            <span class="text-sm">&rarr;</span>
                        </span>
                    </template>
                </button>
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
