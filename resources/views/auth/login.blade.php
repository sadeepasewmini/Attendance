<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | AttendancePro System</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        brand: {
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="h-full flex items-center justify-center p-4 antialiased text-slate-100 bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950">

    <div class="w-full max-w-lg">
        
        <!-- Logo & Header -->
        <div class="text-center mb-8">
            <div class="inline-flex w-16 h-16 rounded-2xl bg-gradient-to-tr from-brand-600 to-indigo-400 items-center justify-center text-white shadow-xl shadow-brand-500/20 mb-4">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Attendance<span class="text-brand-400">Pro</span></h1>
            <p class="text-sm text-slate-400 mt-1.5">Role-Based Attendance & Day/Night Shift Management System</p>
        </div>

        <!-- Login Card -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-6 sm:p-10 shadow-2xl backdrop-blur-xl">
            
            @if(session('success'))
                <div class="mb-6 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-2">Email Address</label>
                    <div class="relative">
                        <input type="email" id="email" name="email" value="{{ old('email', 'admin@attendance.com') }}" required 
                               class="w-full px-4 py-3 bg-slate-800/80 border border-slate-700 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 text-sm transition-all"
                               placeholder="you@company.com">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-300">Password</label>
                    </div>
                    <input type="password" id="password" name="password" value="password" required 
                           class="w-full px-4 py-3 bg-slate-800/80 border border-slate-700 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 text-sm transition-all"
                           placeholder="••••••••">
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center text-xs text-slate-400 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-700 bg-slate-800 text-brand-500 focus:ring-brand-500">
                        <span class="ml-2">Remember credentials</span>
                    </label>
                    <span class="text-xs text-slate-500">Password: <strong class="text-slate-300">password</strong></span>
                </div>

                <button type="submit" class="w-full py-3.5 px-4 bg-gradient-to-r from-brand-600 to-indigo-600 hover:from-brand-500 hover:to-indigo-500 text-white font-bold text-sm rounded-xl shadow-lg shadow-brand-500/25 transition-all transform active:scale-95">
                    Sign In to Dashboard &rarr;
                </button>
            </form>

            <!-- Quick Demo Accounts -->
            <div class="mt-8 pt-6 border-t border-slate-800">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 text-center mb-3">Quick Demo Login (Click to Fill):</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                    <button type="button" onclick="fillCreds('admin@attendance.com')" class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 border border-slate-700 text-left transition-colors flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        <div class="truncate">
                            <span class="font-bold text-white block">Admin User</span>
                            <span class="text-[10px] text-slate-400 truncate">admin@attendance.com</span>
                        </div>
                    </button>

                    <button type="button" onclick="fillCreds('staff@attendance.com')" class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 border border-slate-700 text-left transition-colors flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                        <div class="truncate">
                            <span class="font-bold text-white block">Staff Monitor</span>
                            <span class="text-[10px] text-slate-400 truncate">staff@attendance.com</span>
                        </div>
                    </button>

                    <button type="button" onclick="fillCreds('ravindu@attendance.com')" class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 border border-slate-700 text-left transition-colors flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <div class="truncate">
                            <span class="font-bold text-white block">Ravindu</span>
                            <span class="text-[10px] text-slate-400 truncate">ravindu@attendance.com</span>
                        </div>
                    </button>

                    <button type="button" onclick="fillCreds('tharun@attendance.com')" class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 border border-slate-700 text-left transition-colors flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                        <div class="truncate">
                            <span class="font-bold text-white block">Tharun</span>
                            <span class="text-[10px] text-slate-400 truncate">tharun@attendance.com</span>
                        </div>
                    </button>

                    <button type="button" onclick="fillCreds('jerry@attendance.com')" class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 border border-slate-700 text-left transition-colors flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-purple-400"></span>
                        <div class="truncate">
                            <span class="font-bold text-white block">Jerry</span>
                            <span class="text-[10px] text-slate-400 truncate">jerry@attendance.com</span>
                        </div>
                    </button>

                    <button type="button" onclick="fillCreds('saduka@attendance.com')" class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 border border-slate-700 text-left transition-colors flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                        <div class="truncate">
                            <span class="font-bold text-white block">Saduka</span>
                            <span class="text-[10px] text-slate-400 truncate">saduka@attendance.com</span>
                        </div>
                    </button>
                </div>
            </div>

        </div>

        <p class="text-center text-xs text-slate-500 mt-6">
            &copy; 2026 Apex Technologies Corp &bull; Built with Laravel & Tailwind CSS
        </p>

    </div>

    <script>
        function fillCreds(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    </script>
</body>
</html>
