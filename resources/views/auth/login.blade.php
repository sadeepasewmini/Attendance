<!DOCTYPE html>
<html lang="en" class="h-full bg-[#090D14]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | INSCRIPT (PRIVATE) LIMITED</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">

    <!-- Google Fonts: Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CDN + Alpine.js + Three.js r128 -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    },
                    colors: {
                        inscript: {
                            red: '#E4262A',
                            darkRed: '#9F1619',
                            bg: '#090D14',
                        }
                    }
                }
            }
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>

    <style>
        :root {
            --hero-band-height: clamp(260px, 38vh, 420px);
            --inscript-red: #E4262A;
            --inscript-red-dark: #9F1619;
            --inscript-bg: #090D14;
        }

        [x-cloak] { display: none !important; }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background-color: var(--inscript-bg);
            color: #F1F5F9;
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .font-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
        }

        .login-shell {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            width: 100%;
            position: relative;
            background: radial-gradient(circle at 28% 30%, rgba(228, 38, 42, 0.14), transparent 52%),
                        radial-gradient(circle at 80% 80%, rgba(159, 22, 25, 0.12), transparent 50%),
                        #090D14;
        }

        .hero-stage {
            position: relative;
            width: 100%;
            height: var(--hero-band-height);
            flex-shrink: 0;
            overflow: hidden;
        }

        .hero-stage canvas {
            display: block;
            width: 100%;
            height: 100%;
        }

        .hero-readout {
            display: none;
        }

        .login-panel-wrap {
            width: 100%;
            padding: 20px 16px 36px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            position: relative;
            z-index: 10;
        }

        @media (min-width: 1024px) {
            .login-shell {
                flex-direction: row;
            }

            .hero-stage {
                position: fixed;
                left: 0;
                top: 0;
                width: 58%;
                height: 100vh;
            }

            .hero-readout {
                display: flex;
                position: absolute;
                left: 36px;
                bottom: 32px;
                z-index: 5;
                pointer-events: none;
                flex-direction: column;
                gap: 4px;
                padding: 14px 18px;
                border-radius: 16px;
                background: rgba(9, 13, 20, 0.62);
                border: 1px solid rgba(255, 255, 255, 0.10);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
            }

            .login-panel-wrap {
                margin-left: 58%;
                width: 42%;
                min-height: 100vh;
                padding: 36px 32px;
                justify-content: center;
            }
        }

        .glass-panel {
            width: 100%;
            max-width: 430px;
            background: rgba(14, 19, 31, 0.78);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.11);
            box-shadow: 0 28px 70px -15px rgba(0, 0, 0, 0.85), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 28px;
        }

        @media (min-width: 640px) {
            .glass-panel {
                padding: 34px;
            }
        }

        .inset-field {
            background: rgba(9, 13, 20, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #F8FAFC;
            box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.45);
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }

        .inset-field:focus {
            outline: none;
            border-color: var(--inscript-red);
            box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.45), 0 0 0 3px rgba(228, 38, 42, 0.35);
        }

        .tactile-btn {
            background: linear-gradient(180deg, #EE3337 0%, #E4262A 100%);
            box-shadow: 0 5px 0 var(--inscript-red-dark), 0 14px 28px -6px rgba(228, 38, 42, 0.50);
            transition: transform 90ms ease, box-shadow 90ms ease, filter 150ms ease;
        }

        .tactile-btn:hover {
            filter: brightness(1.06);
        }

        .tactile-btn:active {
            transform: translateY(4px);
            box-shadow: 0 1px 0 var(--inscript-red-dark), 0 4px 10px -2px rgba(228, 38, 42, 0.40);
        }

        :focus-visible {
            outline: 2px solid var(--inscript-red);
            outline-offset: 2px;
        }
    </style>
</head>
<body class="selection:bg-[#E4262A] selection:text-white">
    <main class="login-shell">
        <!-- 3D Shift Clock Hero Stage -->
        <section id="hero-stage" class="hero-stage" aria-label="3D Shift Clock">
            <div id="webgl-fallback" class="hidden absolute inset-0 flex items-center justify-center p-6 text-center pointer-events-none">
                <div class="px-5 py-4 rounded-2xl bg-[#0E131F]/80 border border-white/10">
                    <p class="font-mono text-2xl font-bold text-white" id="fallback-digital-time">--:--:--</p>
                    <p class="text-xs text-slate-400 mt-1">INSCRIPT Attendance &amp; Shift System</p>
                </div>
            </div>

            <!-- Desktop Live Digital Time + System Name -->
            <div class="hero-readout">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#E4262A]"></span>
                    <span class="text-[11px] font-semibold uppercase tracking-widest text-slate-300">INSCRIPT (PRIVATE) LIMITED</span>
                </div>
                <div id="desktop-digital-clock" class="font-mono text-2xl font-bold text-white tracking-tight">--:--:--</div>
                <p class="text-xs text-slate-400 font-medium">Attendance &amp; Shift System</p>
            </div>
        </section>

        <!-- Right-Side / Bottom Login Panel -->
        <section class="login-panel-wrap" aria-label="Sign in form">
            <div class="glass-panel">
                <!-- White Logo Badge -->
                <div class="flex items-center justify-between gap-3 mb-6">
                    <div class="inline-flex items-center bg-white px-4 py-2.5 rounded-2xl shadow-lg shadow-black/40 border border-white/20">
                        <img src="{{ asset('images/inscript-logo-official.png') }}" alt="INSCRIPT" class="h-9 w-auto object-contain">
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#E4262A]/15 border border-[#E4262A]/35 text-[11px] font-mono font-semibold text-red-300">
                        Shift Portal
                    </span>
                </div>

                <h1 class="text-xl font-bold text-white tracking-tight">Sign in to your account</h1>
                <p class="text-xs text-slate-400 mt-1">Enter your verified work email and password to continue.</p>

                @if(session('success'))
                    <div role="status" class="mt-4 p-3.5 rounded-xl bg-emerald-500/15 border border-emerald-400/30 text-emerald-200 text-xs font-medium flex items-center gap-2">
                        <span aria-hidden="true">&#10003;</span>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div role="alert" class="mt-4 p-3.5 rounded-xl bg-[#E4262A]/15 border border-[#E4262A]/40 text-red-200 text-xs font-medium flex items-center gap-2">
                        <span aria-hidden="true">!</span>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="mt-5 space-y-4" x-data="{ showPass: false }">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-medium text-slate-200 mb-1.5">
                            Email address
                        </label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            placeholder="you@inscript.lk"
                            class="inset-field w-full px-3.5 py-2.5 rounded-xl text-sm placeholder-slate-500"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-medium text-slate-200 mb-1.5">
                            Password
                        </label>
                        <div class="relative">
                            <input
                                :type="showPass ? 'text' : 'password'"
                                id="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••••••"
                                class="inset-field w-full px-3.5 py-2.5 pr-16 rounded-xl text-sm font-mono placeholder-slate-500"
                            >
                            <button
                                type="button"
                                @click="showPass = !showPass"
                                :aria-label="showPass ? 'Hide password' : 'Show password'"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 px-2 py-1 rounded-md text-[11px] font-semibold text-slate-400 hover:text-white cursor-pointer"
                            >
                                <span x-text="showPass ? 'Hide' : 'Show'">Show</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label for="remember" class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                id="remember"
                                name="remember"
                                class="w-4 h-4 rounded border-white/20 bg-[#090D14] text-[#E4262A] focus:ring-[#E4262A]"
                            >
                            <span>Remember me</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#E4262A] hover:text-red-400 transition-colors">
                            Forgot password?
                        </a>
                    </div>

                    <button type="submit" class="tactile-btn w-full mt-2 py-3 px-4 rounded-xl text-white font-bold text-sm cursor-pointer flex items-center justify-center gap-2">
                        <span>Sign in</span>
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </form>

                <div class="mt-6 pt-4 border-t border-white/10 text-center text-[11px] text-slate-400 space-y-1">
                    <p>&copy; {{ date('Y') }} <strong class="text-slate-200 font-semibold">INSCRIPT (PRIVATE) LIMITED</strong></p>
                    <p class="font-mono text-slate-500">Attendance &amp; Shift System &bull; Halloluwa, Kandy</p>
                </div>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const digitalEl = document.getElementById('desktop-digital-clock');
            const fallbackDigitalEl = document.getElementById('fallback-digital-time');

            function formatLocalClock(now) {
                const hh = String(now.getHours()).padStart(2, '0');
                const mm = String(now.getMinutes()).padStart(2, '0');
                const ss = String(now.getSeconds()).padStart(2, '0');
                return `${hh}:${mm}:${ss}`;
            }

            function updateDigitalClock() {
                const formatted = formatLocalClock(new Date());
                if (digitalEl) digitalEl.textContent = formatted;
                if (fallbackDigitalEl) fallbackDigitalEl.textContent = formatted;
            }
            updateDigitalClock();
            setInterval(updateDigitalClock, 500);

            const stage = document.getElementById('hero-stage');
            const fallbackEl = document.getElementById('webgl-fallback');
            if (!stage || !window.THREE) {
                if (fallbackEl) fallbackEl.classList.remove('hidden');
                return;
            }

            let renderer;
            try {
                renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
            } catch (e) {
                if (fallbackEl) fallbackEl.classList.remove('hidden');
                return;
            }

            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
            stage.insertBefore(renderer.domElement, stage.firstChild);

            const scene = new THREE.Scene();
            const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 100);

            // Lighting: low ambient, hemisphere, white key light, moving red point lights
            const ambientLight = new THREE.AmbientLight(0xffffff, 0.35);
            scene.add(ambientLight);

            const hemiLight = new THREE.HemisphereLight(0xe2e8f0, 0x1e293b, 0.45);
            scene.add(hemiLight);

            const keyLight = new THREE.DirectionalLight(0xffffff, 1.15);
            keyLight.position.set(5, 6, 8);
            scene.add(keyLight);

            const redLightA = new THREE.PointLight(0xE4262A, 2.2, 18);
            redLightA.position.set(-4, 2.5, 4);
            scene.add(redLightA);

            const redLightB = new THREE.PointLight(0x9F1619, 1.8, 18);
            redLightB.position.set(4, -2.5, 3.5);
            scene.add(redLightB);

            const rootGroup = new THREE.Group();
            scene.add(rootGroup);

            const clockGroup = new THREE.Group();
            rootGroup.add(clockGroup);

            // Outer red torus ring (low metalness + small red emissive so it stays bright without envMap)
            const outerRing = new THREE.Mesh(
                new THREE.TorusGeometry(2.15, 0.14, 28, 96),
                new THREE.MeshStandardMaterial({
                    color: 0xE4262A,
                    emissive: 0x4A080A,
                    emissiveIntensity: 0.55,
                    metalness: 0.22,
                    roughness: 0.32
                })
            );
            clockGroup.add(outerRing);

            // Thin white bezel
            const whiteBezel = new THREE.Mesh(
                new THREE.TorusGeometry(1.94, 0.025, 16, 96),
                new THREE.MeshStandardMaterial({
                    color: 0xF8FAFC,
                    emissive: 0x334155,
                    emissiveIntensity: 0.25,
                    metalness: 0.15,
                    roughness: 0.3
                })
            );
            whiteBezel.position.z = 0.04;
            clockGroup.add(whiteBezel);

            // Dark slate face
            const clockFace = new THREE.Mesh(
                new THREE.CylinderGeometry(1.93, 1.93, 0.12, 64),
                new THREE.MeshStandardMaterial({
                    color: 0x0E1624,
                    metalness: 0.15,
                    roughness: 0.65
                })
            );
            clockFace.rotation.x = Math.PI / 2;
            clockFace.position.z = -0.04;
            clockGroup.add(clockFace);

            // 12 Hour Markers (12, 3, 6, 9 larger and red)
            for (let i = 0; i < 12; i++) {
                const isMajor = (i % 3 === 0);
                const angle = (i / 12) * Math.PI * 2;
                const radius = 1.66;
                const marker = new THREE.Mesh(
                    new THREE.BoxGeometry(isMajor ? 0.08 : 0.04, isMajor ? 0.24 : 0.14, 0.05),
                    new THREE.MeshStandardMaterial({
                        color: isMajor ? 0xE4262A : 0xCBD5E1,
                        emissive: isMajor ? 0x5A0A0D : 0x1E293B,
                        emissiveIntensity: isMajor ? 0.6 : 0.2,
                        metalness: 0.15,
                        roughness: 0.35
                    })
                );
                marker.position.set(Math.sin(angle) * radius, Math.cos(angle) * radius, 0.05);
                marker.rotation.z = -angle;
                clockGroup.add(marker);
            }

            // Clock Hands Pivots
            const hourPivot = new THREE.Group();
            hourPivot.position.z = 0.09;
            const hourMesh = new THREE.Mesh(
                new THREE.BoxGeometry(0.085, 0.92, 0.035),
                new THREE.MeshStandardMaterial({ color: 0xF8FAFC, metalness: 0.2, roughness: 0.3 })
            );
            hourMesh.position.y = 0.36;
            hourPivot.add(hourMesh);
            clockGroup.add(hourPivot);

            const minutePivot = new THREE.Group();
            minutePivot.position.z = 0.13;
            const minuteMesh = new THREE.Mesh(
                new THREE.BoxGeometry(0.055, 1.34, 0.03),
                new THREE.MeshStandardMaterial({ color: 0xE2E8F0, metalness: 0.2, roughness: 0.3 })
            );
            minuteMesh.position.y = 0.56;
            minutePivot.add(minuteMesh);
            clockGroup.add(minutePivot);

            const secondPivot = new THREE.Group();
            secondPivot.position.z = 0.17;
            const secondMesh = new THREE.Mesh(
                new THREE.BoxGeometry(0.025, 1.54, 0.02),
                new THREE.MeshStandardMaterial({
                    color: 0xE4262A,
                    emissive: 0x6B0B0E,
                    emissiveIntensity: 0.7,
                    metalness: 0.15,
                    roughness: 0.3
                })
            );
            secondMesh.position.y = 0.58;
            secondPivot.add(secondMesh);
            clockGroup.add(secondPivot);

            // Center Pin
            const centerCap = new THREE.Mesh(
                new THREE.CylinderGeometry(0.09, 0.09, 0.14, 24),
                new THREE.MeshStandardMaterial({ color: 0xE4262A, emissive: 0x4A080A, emissiveIntensity: 0.5, metalness: 0.2, roughness: 0.3 })
            );
            centerCap.rotation.x = Math.PI / 2;
            centerCap.position.z = 0.14;
            clockGroup.add(centerCap);

            // Two tilted thin white orbit rings, each with a travelling dot
            const orbitMat = new THREE.MeshBasicMaterial({ color: 0xFFFFFF, transparent: true, opacity: 0.35 });
            const dotMat = new THREE.MeshStandardMaterial({ color: 0xFFFFFF, emissive: 0x334155, emissiveIntensity: 0.45, roughness: 0.2 });
            const redDotMat = new THREE.MeshStandardMaterial({ color: 0xE4262A, emissive: 0x9F1619, emissiveIntensity: 0.9, roughness: 0.2 });

            const orbit1Group = new THREE.Group();
            orbit1Group.rotation.set(0.55, 0.35, 0.15);
            orbit1Group.add(new THREE.Mesh(new THREE.TorusGeometry(2.65, 0.015, 12, 96), orbitMat));
            const dot1 = new THREE.Mesh(new THREE.SphereGeometry(0.075, 16, 16), dotMat);
            orbit1Group.add(dot1);
            rootGroup.add(orbit1Group);

            const orbit2Group = new THREE.Group();
            orbit2Group.rotation.set(-0.48, 0.42, -0.35);
            orbit2Group.add(new THREE.Mesh(new THREE.TorusGeometry(2.95, 0.015, 12, 96), orbitMat));
            const dot2 = new THREE.Mesh(new THREE.SphereGeometry(0.08, 16, 16), redDotMat);
            orbit2Group.add(dot2);
            rootGroup.add(orbit2Group);

            // ~260 Floating white depth particles
            const particleCount = 260;
            const positions = new Float32Array(particleCount * 3);
            for (let i = 0; i < particleCount; i++) {
                positions[i * 3] = (Math.random() - 0.5) * 14;
                positions[i * 3 + 1] = (Math.random() - 0.5) * 10;
                positions[i * 3 + 2] = (Math.random() - 0.5) * 8 - 1.5;
            }
            const particleGeom = new THREE.BufferGeometry();
            particleGeom.setAttribute('position', new THREE.BufferAttribute(positions, 3));
            const particles = new THREE.Points(
                particleGeom,
                new THREE.PointsMaterial({ color: 0xFFFFFF, size: 0.045, transparent: true, opacity: 0.55 })
            );
            scene.add(particles);

            // Dynamic Camera Fit (never hardcoded distance)
            function fitCamera() {
                const rect = stage.getBoundingClientRect();
                const w = Math.max(rect.width, 1);
                const h = Math.max(rect.height, 1);
                const aspect = w / h;

                camera.aspect = aspect;
                const vfov = camera.fov * (Math.PI / 180);
                const hfov = 2 * Math.atan(Math.tan(vfov / 2) * aspect);
                const R = window.innerWidth < 1024 ? 3.4 : 4.2;
                const distance = (R * 1.08) / Math.sin(Math.min(vfov, hfov) / 2);

                camera.position.set(0, 0, distance);
                camera.updateProjectionMatrix();
                renderer.setSize(w, h, false);
            }

            fitCamera();
            window.addEventListener('resize', fitCamera);
            if (window.ResizeObserver) {
                const ro = new ResizeObserver(fitCamera);
                ro.observe(stage);
            }

            // Mouse pointer smoothing
            let pointerX = 0;
            let pointerY = 0;
            window.addEventListener('pointermove', function (e) {
                pointerX = (e.clientX / window.innerWidth) * 2 - 1;
                pointerY = (e.clientY / window.innerHeight) * 2 - 1;
            });

            function updateHandsFromLocalTime() {
                const now = new Date();
                const ms = now.getMilliseconds();
                const sec = now.getSeconds() + ms / 1000;
                const min = now.getMinutes() + sec / 60;
                const hr = (now.getHours() % 12) + min / 60;

                secondPivot.rotation.z = -(sec / 60) * Math.PI * 2;
                minutePivot.rotation.z = -(min / 60) * Math.PI * 2;
                hourPivot.rotation.z = -(hr / 12) * Math.PI * 2;
            }

            const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const startTime = performance.now();

            function renderScene(nowMs) {
                const elapsed = (nowMs - startTime) * 0.001;
                updateHandsFromLocalTime();

                if (!prefersReducedMotion) {
                    const targetRotY = pointerX * 0.34 + Math.sin(elapsed * 0.45) * 0.12;
                    const targetRotX = pointerY * 0.22 + Math.cos(elapsed * 0.38) * 0.08;
                    rootGroup.rotation.y += (targetRotY - rootGroup.rotation.y) * 0.06;
                    rootGroup.rotation.x += (targetRotX - rootGroup.rotation.x) * 0.06;
                    rootGroup.position.y = Math.sin(elapsed * 0.85) * 0.10;

                    dot1.position.set(Math.cos(elapsed * 0.9) * 2.65, Math.sin(elapsed * 0.9) * 2.65, 0);
                    dot2.position.set(Math.cos(-elapsed * 0.7 + 1.2) * 2.95, Math.sin(-elapsed * 0.7 + 1.2) * 2.95, 0);

                    redLightA.position.x = Math.cos(elapsed * 0.6) * 4.5;
                    redLightA.position.y = Math.sin(elapsed * 0.5) * 3.0;
                    redLightB.position.x = Math.sin(elapsed * 0.45) * 4.5;
                    redLightB.position.y = Math.cos(elapsed * 0.55) * 3.0;

                    particles.rotation.y = elapsed * 0.025;
                } else {
                    dot1.position.set(2.65, 0, 0);
                    dot2.position.set(-2.95, 0, 0);
                }

                renderer.render(scene, camera);

                if (!prefersReducedMotion) {
                    requestAnimationFrame(renderScene);
                }
            }

            requestAnimationFrame(renderScene);
        })();
    </script>
</body>
</html>
