<!DOCTYPE html>
<html lang="en" class="h-full bg-[#090D14]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code | INSCRIPT (PVT) LTD</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">
    <!-- Google Fonts: Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
      x-data="otpVerifier({
          initialExpiresIn: {{ (int) ($expiresIn ?? 300) }},
          initialCooldown: {{ (int) ($cooldown ?? 0) }}
      })">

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
                    Identity Verification
                </span>
                <span class="text-white/40">&bull;</span>
                <a href="https://inscript.lk" target="_blank" class="text-xs text-[#E4262A] hover:text-red-400 font-mono font-semibold transition-colors">inscript.lk</a>
            </div>
        </div>

        <!-- Verification Card -->
        <div class="bg-white rounded-3xl p-5 sm:p-10 shadow-[0_25px_70px_-15px_rgba(0,0,0,0.8)] border border-white/20 relative overflow-hidden text-slate-900">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-black to-[#E4262A]"></div>

            <div class="text-center sm:text-left">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#E4262A] flex items-center justify-center font-bold text-xl mb-3 border border-red-100 shadow-xs mx-auto sm:mx-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h2 class="text-2xl font-black text-black tracking-tight font-display">Verify Your Code</h2>
                <p class="text-xs text-slate-500 font-medium mt-1 leading-relaxed">
                    We sent a 6-digit verification code to
                    <span class="font-bold text-slate-900 font-mono bg-slate-100 px-2 py-0.5 rounded-md inline-block mt-0.5">{{ $maskedEmail ?? $email }}</span>.
                </p>
            </div>

            <!-- Flash Status Messages -->
            @if(session('status'))
                <div class="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2 shadow-xs">
                    <span class="text-emerald-600 font-bold">&#10003;</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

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

            <!-- Expiry Countdown Pill -->
            <div class="mt-5 p-3 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                <span class="text-slate-600 font-semibold flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke-width="2"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6l4 2"/>
                    </svg>
                    <span>Code expires in:</span>
                </span>
                <span class="font-mono font-black text-sm px-2.5 py-0.5 rounded-lg"
                      :class="expiresIn > 60 ? 'bg-slate-200 text-slate-800' : 'bg-red-100 text-[#E4262A] animate-pulse'"
                      x-text="formatTime(expiresIn)">
                </span>
            </div>

            <!-- OTP Input Form -->
            <form id="otp-verify-form" action="{{ route('password.otp.verify') }}" method="POST" class="mt-6" @submit.prevent="handleSubmit">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <input type="hidden" id="otp-hidden-input" name="otp" :value="fullOtp">

                <label class="block text-xs font-black uppercase tracking-wider text-black mb-2 text-center sm:text-left">
                    Enter 6-Digit Code
                </label>

                <!-- 6 Unified Digit Input Boxes -->
                <div class="flex items-center justify-between gap-1 xs:gap-1.5 sm:gap-2.5 my-3" @paste.prevent="handlePaste($event)">
                    <template x-for="(digit, index) in digits" :key="index">
                        <input type="text"
                               inputmode="numeric"
                               pattern="[0-9]*"
                               maxlength="1"
                               autocomplete="one-time-code"
                               :id="'otp-box-' + index"
                               :value="digits[index]"
                               @input="handleInput($event, index)"
                               @keydown="handleKeyDown($event, index)"
                               @focus="$event.target.select()"
                               class="w-10 h-12 xs:w-11 xs:h-13 sm:w-14 sm:h-16 text-center text-lg xs:text-xl sm:text-2xl font-black font-mono bg-slate-50 hover:bg-white focus:bg-white border-2 border-slate-200 focus:border-[#E4262A] focus:ring-4 focus:ring-red-500/10 rounded-xl text-slate-900 transition-all outline-none"
                               :disabled="expiresIn <= 0 || isVerifying">
                    </template>
                </div>

                <div class="text-[11px] text-slate-400 text-center sm:text-left mt-2">
                    Tip: You can paste the complete 6-digit code directly into the boxes.
                </div>

                <!-- Submit Button -->
                <button type="submit"
                        :disabled="fullOtp.length !== 6 || expiresIn <= 0 || isVerifying"
                        :class="(fullOtp.length === 6 && expiresIn > 0 && !isVerifying) ? 'bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] hover:from-[#C91F23] hover:to-[#9F1619] shadow-lg shadow-red-600/30 cursor-pointer active:scale-[0.98]' : 'bg-slate-300 text-slate-500 cursor-not-allowed shadow-none'"
                        class="w-full mt-6 py-3.5 px-4 text-white font-black text-xs uppercase tracking-wider rounded-xl transition-all flex items-center justify-center gap-2">
                    <template x-if="isVerifying">
                        <span class="inline-flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Verifying Code...</span>
                        </span>
                    </template>
                    <template x-if="!isVerifying">
                        <span class="inline-flex items-center gap-2">
                            <span>Verify Code &amp; Proceed</span>
                            <span class="text-sm">&rarr;</span>
                        </span>
                    </template>
                </button>
            </form>

            <!-- Resend Section with 60-Second Cooldown -->
            <div class="mt-6 pt-5 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <span class="text-slate-500 font-medium">Didn't receive the email?</span>
                
                <form action="{{ route('password.otp.resend') }}" method="POST" class="inline">
                    @csrf
                    <input type="hidden" name="email" value="{{ $email }}">
                    
                    <button type="submit"
                            :disabled="cooldown > 0"
                            :class="cooldown > 0 ? 'text-slate-400 cursor-not-allowed font-semibold' : 'text-[#E4262A] hover:underline font-bold cursor-pointer'"
                            class="inline-flex items-center gap-1.5 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span x-show="cooldown > 0" x-text="'Resend Code in ' + cooldown + 's'"></span>
                        <span x-show="cooldown <= 0">Resend Code Now</span>
                    </button>
                </form>
            </div>

            <!-- Back to Email Entry -->
            <div class="pt-4 text-center">
                <a href="{{ route('password.request') }}" class="text-xs font-bold text-slate-500 hover:text-[#E4262A] transition-colors inline-flex items-center gap-1">
                    <span>&larr;</span>
                    <span>Use a different email address</span>
                </a>
            </div>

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

    <!-- Alpine Script Component for OTP Box Navigation, Timers, and Paste -->
    <script>
        function otpVerifier(config) {
            return {
                digits: ['', '', '', '', '', ''],
                expiresIn: config.initialExpiresIn,
                cooldown: config.initialCooldown,
                isVerifying: false,

                init() {
                    // Start expiry timer countdown
                    if (this.expiresIn > 0) {
                        const expiryInterval = setInterval(() => {
                            if (this.expiresIn > 0) {
                                this.expiresIn--;
                            } else {
                                clearInterval(expiryInterval);
                            }
                        }, 1000);
                    }

                    // Start resend cooldown countdown
                    if (this.cooldown > 0) {
                        const cooldownInterval = setInterval(() => {
                            if (this.cooldown > 0) {
                                this.cooldown--;
                            } else {
                                clearInterval(cooldownInterval);
                            }
                        }, 1000);
                    }

                    // Auto-focus first input box
                    this.$nextTick(() => {
                        const firstBox = document.getElementById('otp-box-0');
                        if (firstBox) firstBox.focus();
                    });
                },

                get fullOtp() {
                    return this.digits.join('');
                },

                handleInput(event, index) {
                    const value = event.target.value.replace(/[^0-9]/g, '');
                    this.digits[index] = value ? value.slice(-1) : '';

                    if (this.digits[index] && index < 5) {
                        const nextInput = document.getElementById('otp-box-' + (index + 1));
                        if (nextInput) nextInput.focus();
                    }

                    // Auto submit if all 6 digits entered
                    if (this.fullOtp.length === 6) {
                        this.handleSubmit();
                    }
                },

                handleKeyDown(event, index) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        if (this.fullOtp.length === 6) {
                            this.handleSubmit();
                        }
                        return;
                    }
                    if (event.key === 'Backspace') {
                        if (!this.digits[index] && index > 0) {
                            this.digits[index - 1] = '';
                            const prevInput = document.getElementById('otp-box-' + (index - 1));
                            if (prevInput) prevInput.focus();
                        } else {
                            this.digits[index] = '';
                        }
                    } else if (event.key === 'ArrowLeft' && index > 0) {
                        const prev = document.getElementById('otp-box-' + (index - 1));
                        if (prev) prev.focus();
                    } else if (event.key === 'ArrowRight' && index < 5) {
                        const next = document.getElementById('otp-box-' + (index + 1));
                        if (next) next.focus();
                    }
                },

                handlePaste(event) {
                    const pasteData = (event.clipboardData || window.clipboardData).getData('text');
                    const cleanNumbers = pasteData.replace(/[^0-9]/g, '').slice(0, 6);

                    if (cleanNumbers.length > 0) {
                        cleanNumbers.split('').forEach((char, i) => {
                            if (i < 6) {
                                this.digits[i] = char;
                            }
                        });

                        const focusIndex = Math.min(cleanNumbers.length, 5);
                        const targetInput = document.getElementById('otp-box-' + focusIndex);
                        if (targetInput) targetInput.focus();

                        if (this.fullOtp.length === 6) {
                            this.handleSubmit();
                        }
                    }
                },

                handleSubmit() {
                    if (this.fullOtp.length === 6 && this.expiresIn > 0 && !this.isVerifying) {
                        this.isVerifying = true;
                        const hiddenInput = document.getElementById('otp-hidden-input');
                        if (hiddenInput) {
                            hiddenInput.value = this.fullOtp;
                        }
                        const form = document.getElementById('otp-verify-form');
                        if (form) {
                            form.submit();
                        }
                    }
                },

                formatTime(seconds) {
                    if (seconds <= 0) return '0:00 (Expired)';
                    const mins = Math.floor(seconds / 60);
                    const secs = seconds % 60;
                    return mins + ':' + (secs < 10 ? '0' : '') + secs;
                }
            };
        }
    </script>
    <x-theme-switcher :auth-mode="true" />
</body>
</html>

