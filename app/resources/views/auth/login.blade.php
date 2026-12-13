<x-layouts.guest title="Staff Sign In">
    @php $shop = \App\Models\ShopSetting::current(); @endphp

    <div class="w-full max-w-4xl overflow-hidden rounded-[2rem] bg-white p-3 shadow-2xl ring-1 ring-yellow-400/25 sm:p-4">
        <div class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-12">
            <!-- Left Form Column -->
            <div class="flex flex-col justify-center rounded-2xl bg-neutral-50 px-5 py-8 sm:px-10 md:col-span-6">
                <div class="mx-auto w-full max-w-sm">
                    <div class="text-center">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-neutral-950 px-3 py-1 text-[11px] font-bold tracking-wide text-yellow-400">
                            {{ $shop->shop_name }} • Staff Sign In
                        </span>
                        <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-neutral-950">Hello Again!</h1>
                        <p class="mt-1.5 text-xs font-medium text-neutral-500">
                            Sign in to manage repairs, inventory, and billing
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800" role="status">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" role="alert">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-3.5" onsubmit="this.querySelector('button[type=submit]').disabled = true;">
                        @csrf

                        <div>
                            <label for="email" class="sr-only">Staff Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                                placeholder="Email"
                                class="block w-full rounded-xl border border-neutral-200 bg-white px-4 py-3 text-sm text-neutral-950 placeholder:text-neutral-400 shadow-xs focus:border-neutral-950 focus:outline-none focus:ring-2 focus:ring-yellow-400/60">
                        </div>

                        <div class="relative">
                            <label for="password" class="sr-only">Password</label>
                            <input id="password" name="password" type="password" required autocomplete="current-password"
                                placeholder="Password"
                                class="block w-full rounded-xl border border-neutral-200 bg-white py-3 pl-4 pr-11 text-sm text-neutral-950 placeholder:text-neutral-400 shadow-xs focus:border-neutral-950 focus:outline-none focus:ring-2 focus:ring-yellow-400/60">
                            <button type="button" onclick="toggleLoginPassword()"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-400 hover:text-neutral-900 focus-visible:outline-none focus-visible:text-neutral-950"
                                aria-label="Show or hide password">
                                <svg id="eye-off-icon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                                <svg id="eye-on-icon" class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            </button>
                        </div>

                        <div class="flex items-center justify-between pt-0.5 text-xs">
                            <label class="inline-flex items-center gap-2 text-neutral-700">
                                <input type="checkbox" name="remember" class="h-3.5 w-3.5 rounded border-neutral-300 text-neutral-950 focus:ring-yellow-400">
                                <span>Keep me signed in</span>
                            </label>
                            <span class="text-neutral-500" title="Contact your shop Administrator to reset staff credentials">Need reset? Ask Admin</span>
                        </div>

                        <button type="submit"
                            class="mt-2 w-full rounded-xl bg-yellow-400 px-4 py-3 text-sm font-bold text-neutral-950 shadow-md shadow-yellow-400/20 transition hover:bg-yellow-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-950 disabled:opacity-60">
                            Sign In
                        </button>
                    </form>

                    <div class="mt-7 flex items-center gap-3">
                        <div class="h-px flex-1 bg-neutral-200"></div>
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Workshop Roles</span>
                        <div class="h-px flex-1 bg-neutral-200"></div>
                    </div>

                    <div class="mt-3 flex flex-wrap justify-center gap-1.5 text-[11px] text-neutral-700">
                        <span class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1 font-semibold">Advisor</span>
                        <span class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1 font-semibold">Mechanic</span>
                        <span class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1 font-semibold">Inventory</span>
                        <span class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1 font-semibold">Cashier</span>
                        <span class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1 font-semibold">Manager</span>
                    </div>
                </div>
            </div>

            <!-- Right Artwork Panel (Black, White & Yellow) -->
            <div class="relative hidden min-h-[460px] overflow-hidden rounded-[1.5rem] bg-neutral-950 md:col-span-6 md:flex md:flex-col md:justify-end">
                <svg class="absolute inset-0 h-full w-full" viewBox="0 0 500 620" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                    <defs>
                        <linearGradient id="bwSky" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#09090b" />
                            <stop offset="48%" stop-color="#18181b" />
                            <stop offset="80%" stop-color="#422006" />
                            <stop offset="100%" stop-color="#fef08a" />
                        </linearGradient>
                        <radialGradient id="yellowSun" cx="24%" cy="42%" r="28%">
                            <stop offset="0%" stop-color="#ffffff" stop-opacity="1" />
                            <stop offset="35%" stop-color="#facc15" stop-opacity="0.9" />
                            <stop offset="100%" stop-color="#facc15" stop-opacity="0" />
                        </radialGradient>
                        <linearGradient id="bwCliff" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#f4f4f5" />
                            <stop offset="45%" stop-color="#52525b" />
                            <stop offset="100%" stop-color="#09090b" />
                        </linearGradient>
                    </defs>
                    <rect width="500" height="620" fill="url(#bwSky)" />
                    <rect width="500" height="620" fill="url(#yellowSun)" />
                    <!-- Distant ridges -->
                    <path d="M0 400 Q110 340 230 375 T500 350 L500 620 L0 620 Z" fill="#18181b" opacity="0.85" />
                    <path d="M0 430 Q140 385 280 415 T500 395 L500 620 L0 620 Z" fill="#27272a" opacity="0.75" />
                    <!-- Horizon band -->
                    <rect x="0" y="435" width="500" height="185" fill="#18181b" opacity="0.8" />
                    <path d="M0 470 Q150 452 300 475 T500 462 L500 620 L0 620 Z" fill="#facc15" opacity="0.16" />
                    <!-- Cliff overhang -->
                    <path d="M180 315 C260 285 415 280 500 300 L500 620 L405 620 C395 545 360 475 300 430 C250 390 155 340 180 315 Z" fill="url(#bwCliff)" />
                    <path d="M295 310 C365 292 435 292 500 305 L500 388 C410 374 320 355 245 330 C260 320 278 314 295 310 Z" fill="#ffffff" opacity="0.9" />
                    <!-- Silhouettes -->
                    <path d="M235 294 C235 268 275 262 292 288 Z" fill="#09090b" />
                    <path d="M460 284 C465 256 496 252 500 280 Z" fill="#09090b" />
                    <g stroke="#09090b" stroke-width="2.2" fill="none" stroke-linecap="round">
                        <path d="M105 560 V485 M105 520 L92 502 M105 510 L118 494" />
                        <path d="M150 570 V495 M150 530 L138 515 M150 520 L162 506" />
                        <path d="M225 580 V478 M225 525 L208 504 M225 512 L242 492" />
                        <path d="M350 560 V475 M350 515 L337 498 M350 505 L364 490" />
                    </g>
                    <!-- Yellow accent stripe -->
                    <rect x="32" y="32" width="48" height="5" rx="2.5" fill="#facc15" />
                </svg>

                <div class="relative z-10 bg-gradient-to-t from-black/90 via-black/45 to-transparent p-7 text-white">
                    <p id="login-slide-caption" class="text-sm font-medium leading-relaxed text-white">
                        Finally, all your shop operations in one place.
                    </p>
                    <div class="mt-4 flex items-center gap-2.5">
                        <button type="button" onclick="cycleSlide(-1)"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-yellow-400/60 bg-black/50 text-yellow-400 hover:bg-yellow-400 hover:text-black focus-visible:outline-2 focus-visible:outline-yellow-400"
                            aria-label="Previous highlight">
                            &larr;
                        </button>
                        <button type="button" onclick="cycleSlide(1)"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-yellow-400/60 bg-black/50 text-yellow-400 hover:bg-yellow-400 hover:text-black focus-visible:outline-2 focus-visible:outline-yellow-400"
                            aria-label="Next highlight">
                            &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleLoginPassword() {
            const input = document.getElementById('password');
            const eyeOff = document.getElementById('eye-off-icon');
            const eyeOn = document.getElementById('eye-on-icon');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            eyeOff.classList.toggle('hidden', show);
            eyeOn.classList.toggle('hidden', !show);
        }

        const slides = [
            'Finally, all your shop operations in one place.',
            'Track bay schedules, approved quotes, and parts reservations accurately.',
            'Enforce quality checks, immutable payments, and verified vehicle releases.'
        ];
        let slideIndex = 0;

        function cycleSlide(delta) {
            slideIndex = (slideIndex + delta + slides.length) % slides.length;
            const el = document.getElementById('login-slide-caption');
            if (el) el.textContent = slides[slideIndex];
        }
    </script>
</x-layouts.guest>
