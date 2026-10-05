<!DOCTYPE html>
<html lang="en" class="h-full bg-[#090D14]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | INSCRIPT (PRIVATE) LIMITED</title>
    <!-- Google Fonts: Plus Jakarta Sans & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        display: ['"Outfit"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50: '#fff1f2',
                            100: '#ffe4e6',
                            200: '#fecdd3',
                            500: '#E4262A',
                            600: '#E4262A',
                            700: '#C91F23',
                            800: '#9F1619',
                            900: '#801518',
                        },
                        inscript: {
                            red: '#E4262A',
                            darkRed: '#C91F23',
                            black: '#090D14',
                            surface: '#0E131F',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-full flex items-center justify-center p-4 sm:p-6 antialiased bg-[#090D14] text-slate-100 relative overflow-x-hidden selection:bg-[#E4262A] selection:text-white">

    <!-- Ambient Lighting: Inscript Red & Crisp Contrast -->
    <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[700px] h-[450px] bg-[#E4262A]/20 rounded-full blur-[130px] pointer-events-none"></div>
    <div class="absolute -bottom-40 right-10 w-[450px] h-[350px] bg-[#E4262A]/10 rounded-full blur-[120px] pointer-events-none"></div>
    <div class="absolute inset-0 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:24px_24px] opacity-[0.035] pointer-events-none"></div>

    <div class="w-full max-w-lg relative z-10 py-8">
        
        <!-- Header: Inscript Red Mark & Pure White Typography on Black -->
        <div class="text-center mb-8">
            <div class="inline-flex w-16 h-16 rounded-2xl bg-gradient-to-br from-[#E4262A] to-[#B91C1C] p-3.5 items-center justify-center shadow-2xl shadow-red-600/40 ring-4 ring-black/60 mb-4 transform hover:scale-105 transition-all duration-300">
                <img src="{{ asset('images/inscript-mark.svg') }}" alt="Inscript Mark" class="w-full h-full object-contain brightness-0 invert">
            </div>
            
            <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight font-display">
                INSCRIPT<span class="text-[#E4262A]">.</span>
            </h1>
            
            <div class="flex items-center justify-center gap-2 mt-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/10 text-white/90 border border-white/15 text-[11px] font-mono font-bold tracking-wider uppercase">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A] animate-pulse"></span>
                    Attendance &amp; Shift System
                </span>
                <span class="text-white/40">&bull;</span>
                <a href="https://inscript.lk" target="_blank" class="text-xs text-[#E4262A] hover:text-red-400 font-mono font-semibold transition-colors">inscript.lk</a>
            </div>
        </div>

        <!-- Login Card: Pure White Card with Bold Black & Red Accents -->
        <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-[0_25px_70px_-15px_rgba(0,0,0,0.8)] border border-white/20 relative overflow-hidden text-slate-900">
            
            <!-- Red-to-Black Top Accent Stripe -->
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-black to-[#E4262A]"></div>

            <!-- Sleek Black Badge Ribbon inside White Card -->
            <div class="flex items-center justify-between p-3 rounded-2xl bg-black text-white mb-6 border border-black shadow-sm">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#E4262A] animate-pulse"></span>
                    <span class="text-[11px] font-black tracking-wider uppercase font-mono text-white">Security Gateway</span>
                </div>
                <span class="text-[10px] text-white/70 font-mono uppercase tracking-widest px-2 py-0.5 rounded-md bg-white/10 border border-white/10">
                    256-Bit SSL
                </span>
            </div>

            <div>
                <h2 class="text-2xl font-black text-black tracking-tight font-display">Sign In to Dashboard</h2>
                <p class="text-xs text-slate-500 font-medium mt-1">Please enter your verified email and password below</p>
            </div>

            @if(session('success'))
                <div class="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                    <span>✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mt-4 p-4 rounded-xl bg-red-50 border border-red-200 text-[#E4262A] text-xs font-semibold flex items-center gap-2">
                    <span>!</span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <!-- Form -->
            <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-black uppercase tracking-wider text-black mb-1.5">
                        Email Address
                    </label>
                    <div class="relative">
                        <input type="email" id="email" name="email" value="{{ old('email', 'admin@attendance.com') }}" required 
                               class="w-full px-4 py-3 bg-slate-50 hover:bg-white focus:bg-white border-2 border-slate-200 focus:border-[#E4262A] focus:ring-4 focus:ring-red-500/10 rounded-xl text-slate-900 placeholder-slate-400 font-semibold text-xs transition-all outline-none"
                               placeholder="you@company.com">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-black uppercase tracking-wider text-black">
                            Password
                        </label>
                        <span class="text-[11px] text-slate-400 font-mono">Default: <strong class="text-black font-bold">password</strong></span>
                    </div>
                    <div class="relative">
                        <input type="password" id="password" name="password" value="password" required 
                               class="w-full px-4 py-3 bg-slate-50 hover:bg-white focus:bg-white border-2 border-slate-200 focus:border-[#E4262A] focus:ring-4 focus:ring-red-500/10 rounded-xl text-slate-900 placeholder-slate-400 font-semibold text-xs transition-all outline-none font-mono"
                               placeholder="••••••••">
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="flex items-center text-xs text-slate-600 font-semibold cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-[#E4262A] focus:ring-[#E4262A]">
                        <span class="ml-2">Remember credentials</span>
                    </label>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Multi-Shift</span>
                </div>

                <!-- Submit Button: Inscript Red with White Text & Black Shadow -->
                <button type="submit" class="w-full mt-2 py-3.5 px-4 bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] hover:from-[#C91F23] hover:to-[#9F1619] text-white font-black text-xs uppercase tracking-wider rounded-xl shadow-lg shadow-red-600/30 hover:shadow-red-600/40 transition-all transform active:scale-[0.98] cursor-pointer flex items-center justify-center gap-2">
                    <span>Sign In to Dashboard</span>
                    <span class="text-sm">&rarr;</span>
                </button>
            </form>

            <!-- Quick Demo Accounts (Interactive Fill) -->
            <div class="mt-8 pt-6 border-t border-slate-100">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-xs font-black uppercase tracking-wider text-black flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A]"></span>
                        <span>Quick Demo Logins</span>
                    </p>
                    <span class="text-[10px] text-slate-400 font-medium">Click to prefill</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                    <!-- Admin -->
                    <button type="button" onclick="fillCreds('admin@attendance.com')" 
                            class="p-2.5 rounded-xl bg-slate-50 hover:bg-black hover:text-white border border-slate-200 hover:border-black text-left transition-all duration-200 group cursor-pointer shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="w-2 h-2 rounded-full bg-[#E4262A] group-hover:scale-125 transition-transform"></span>
                            <span class="text-[9px] font-black uppercase tracking-wider text-red-600 group-hover:text-red-400">Admin</span>
                        </div>
                        <span class="font-extrabold text-slate-900 group-hover:text-white block truncate text-[11px]">Administrator</span>
                        <span class="text-[10px] text-slate-400 group-hover:text-white/60 truncate block font-mono">admin@</span>
                    </button>

                    <!-- Staff -->
                    <button type="button" onclick="fillCreds('staff@attendance.com')" 
                            class="p-2.5 rounded-xl bg-slate-50 hover:bg-black hover:text-white border border-slate-200 hover:border-black text-left transition-all duration-200 group cursor-pointer shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="w-2 h-2 rounded-full bg-slate-900 group-hover:bg-white group-hover:scale-125 transition-transform"></span>
                            <span class="text-[9px] font-black uppercase tracking-wider text-slate-600 group-hover:text-slate-300">Staff</span>
                        </div>
                        <span class="font-extrabold text-slate-900 group-hover:text-white block truncate text-[11px]">Staff Monitor</span>
                        <span class="text-[10px] text-slate-400 group-hover:text-white/60 truncate block font-mono">staff@</span>
                    </button>

                    <!-- Ravindu -->
                    <button type="button" onclick="fillCreds('ravindu@attendance.com')" 
                            class="p-2.5 rounded-xl bg-slate-50 hover:bg-black hover:text-white border border-slate-200 hover:border-black text-left transition-all duration-200 group cursor-pointer shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 group-hover:scale-125 transition-transform"></span>
                            <span class="text-[9px] font-black uppercase tracking-wider text-emerald-600 group-hover:text-emerald-300">Emp</span>
                        </div>
                        <span class="font-extrabold text-slate-900 group-hover:text-white block truncate text-[11px]">Ravindu</span>
                        <span class="text-[10px] text-slate-400 group-hover:text-white/60 truncate block font-mono">ravindu@</span>
                    </button>

                    <!-- Tharun -->
                    <button type="button" onclick="fillCreds('tharun@attendance.com')" 
                            class="p-2.5 rounded-xl bg-slate-50 hover:bg-black hover:text-white border border-slate-200 hover:border-black text-left transition-all duration-200 group cursor-pointer shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="w-2 h-2 rounded-full bg-[#E4262A] group-hover:scale-125 transition-transform"></span>
                            <span class="text-[9px] font-black uppercase tracking-wider text-red-600 group-hover:text-red-300">Emp</span>
                        </div>
                        <span class="font-extrabold text-slate-900 group-hover:text-white block truncate text-[11px]">Tharun</span>
                        <span class="text-[10px] text-slate-400 group-hover:text-white/60 truncate block font-mono">tharun@</span>
                    </button>

                    <!-- Jerry -->
                    <button type="button" onclick="fillCreds('jerry@attendance.com')" 
                            class="p-2.5 rounded-xl bg-slate-50 hover:bg-black hover:text-white border border-slate-200 hover:border-black text-left transition-all duration-200 group cursor-pointer shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="w-2 h-2 rounded-full bg-purple-500 group-hover:scale-125 transition-transform"></span>
                            <span class="text-[9px] font-black uppercase tracking-wider text-purple-600 group-hover:text-purple-300">Emp</span>
                        </div>
                        <span class="font-extrabold text-slate-900 group-hover:text-white block truncate text-[11px]">Jerry</span>
                        <span class="text-[10px] text-slate-400 group-hover:text-white/60 truncate block font-mono">jerry@</span>
                    </button>

                    <!-- Saduka -->
                    <button type="button" onclick="fillCreds('saduka@attendance.com')" 
                            class="p-2.5 rounded-xl bg-slate-50 hover:bg-black hover:text-white border border-slate-200 hover:border-black text-left transition-all duration-200 group cursor-pointer shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="w-2 h-2 rounded-full bg-teal-500 group-hover:scale-125 transition-transform"></span>
                            <span class="text-[9px] font-black uppercase tracking-wider text-teal-600 group-hover:text-teal-300">Emp</span>
                        </div>
                        <span class="font-extrabold text-slate-900 group-hover:text-white block truncate text-[11px]">Saduka</span>
                        <span class="text-[10px] text-slate-400 group-hover:text-white/60 truncate block font-mono">saduka@</span>
                    </button>
                </div>
            </div>

        </div>

        <!-- Footer: High-Contrast White and Red on Deep Black -->
        <div class="text-center text-xs text-white/60 mt-8 space-y-1.5 font-medium">
            <p>&copy; 2026 <strong class="text-white font-bold">INSCRIPT (PRIVATE) LIMITED</strong> &bull; Halloluwa, Kandy, Sri Lanka</p>
            <p class="text-[11px] text-white/40">
                Hotline: <span class="text-white/70 font-mono">+94 70 7000 101</span> &bull; 
                <a href="https://inscript.lk" target="_blank" class="text-[#E4262A] hover:text-red-400 underline font-semibold transition-colors">inscript.lk</a> &bull; 
                <span class="text-white/70 font-mono">info@inscript.lk</span>
            </p>
        </div>

    </div>

    <script>
        function fillCreds(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    </script>
</body>
</html>
