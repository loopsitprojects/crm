@if(\App\Models\Setting::isChristmasTheme())
<div x-data="christmasCelebration()"
     x-init="initCelebration()"
     x-show="show"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 scale-95"
     x-transition:enter-end="opacity-100 scale-100"
     x-transition:leave="transition ease-in duration-300"
     x-transition:leave-start="opacity-100 scale-100"
     x-transition:leave-end="opacity-0 scale-95"
     @keydown.escape.window="dismiss()"
     class="fixed inset-0 z-[100] flex items-center justify-center p-4 overflow-hidden select-none"
     style="display: none; background: radial-gradient(circle at center, rgba(11, 46, 31, 0.94) 0%, rgba(3, 15, 10, 0.98) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);">

    <!-- Background Festive Ambience Orbs -->
    <div class="absolute inset-0 pointer-events-none overflow-hidden">
        <div class="absolute top-1/4 left-1/4 w-[32rem] h-[32rem] rounded-full bg-emerald-600/25 blur-3xl animate-pulse"></div>
        <div class="absolute bottom-1/4 right-1/4 w-[32rem] h-[32rem] rounded-full bg-red-600/25 blur-3xl animate-pulse" style="animation-delay: 1.5s;"></div>
    </div>

    <!-- Gentle Falling Snow Across the Entire Screen -->
    <div class="absolute inset-0 pointer-events-none overflow-hidden z-10">
        @for ($i = 0; $i < 30; $i++)
            <i class="fas fa-snowflake animate-snow-fall text-sky-100" style="left: {{ rand(0, 100) }}%; font-size: {{ rand(10, 26) }}px; opacity: {{ rand(40, 85) / 100 }}; animation-duration: {{ rand(6, 14) }}s; animation-delay: {{ rand(0, 8) }}s;"></i>
        @endfor
    </div>

    <!-- Santa's Sleigh Flying Across the Entire Screen -->
    <div class="absolute inset-0 pointer-events-none overflow-hidden z-20">
        <div class="santa-flight absolute top-[6%] sm:top-[8%] w-[340px] sm:w-[560px]">
            <div class="santa-bob">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 220" class="w-full h-auto drop-shadow-[0_8px_18px_rgba(0,0,0,0.55)]" aria-label="Santa flying in his sleigh">
                    <defs>
                    <g id="xmas-deer">
                      <!-- legs (galloping) -->
                      <g stroke="#6b3f1d" stroke-width="5" stroke-linecap="round" fill="none">
                        <path d="M-24 8 L-42 32"/>
                        <path d="M-15 9 L-30 35"/>
                        <path d="M18 8 L38 28"/>
                        <path d="M27 6 L46 22"/>
                      </g>
                      <g fill="#2b1a0e">
                        <circle cx="-42" cy="33" r="3"/><circle cx="-30" cy="36" r="3"/>
                        <circle cx="39" cy="29" r="3"/><circle cx="47" cy="23" r="3"/>
                      </g>
                      <!-- tail -->
                      <circle cx="-37" cy="-6" r="5" fill="#f5f5f5"/>
                      <!-- body -->
                      <ellipse cx="0" cy="0" rx="37" ry="15" fill="#8d5524"/>
                      <ellipse cx="3" cy="7" rx="25" ry="6" fill="#c49a6c"/>
                      <!-- neck -->
                      <path d="M20 -8 Q33 -22 40 -36 L52 -31 Q45 -14 34 5 Z" fill="#8d5524"/>
                      <!-- collar with bells -->
                      <path d="M24 -10 Q33 -2 40 -6" stroke="#c0392b" stroke-width="5" fill="none" stroke-linecap="round"/>
                      <circle cx="31" cy="-3" r="3.2" fill="#d4af37"/>
                      <!-- antlers -->
                      <g stroke="#5c3a1e" stroke-width="3" stroke-linecap="round" fill="none">
                        <path d="M45 -45 L39 -63 M41 -56 L32 -60 M40 -61 L43 -71"/>
                        <path d="M52 -45 L56 -63 M55 -55 L64 -58 M56 -61 L52 -71"/>
                      </g>
                      <!-- ear -->
                      <path d="M43 -42 L34 -47 L41 -38 Z" fill="#6b3f1d"/>
                      <!-- head -->
                      <ellipse cx="50" cy="-37" rx="13" ry="9" transform="rotate(-12 50 -37)" fill="#8d5524"/>
                      <ellipse cx="61" cy="-33" rx="8" ry="5.5" fill="#a8703f"/>
                      <circle cx="49" cy="-40" r="1.9" fill="#111"/>
                    </g>
                  </defs>
                
                  <text x="226" y="34" font-family="'Mountains of Christmas', cursive" font-size="30" font-weight="700" fill="#ffd166">Ho Ho Ho!</text>
                
                  <!-- sparkle trail -->
                  <g fill="#ffd166">
                    <circle cx="20" cy="150" r="2.5" opacity="0.5"/>
                    <circle cx="38" cy="140" r="3.5" opacity="0.7"/>
                    <circle cx="10" cy="132" r="1.8" opacity="0.4"/>
                    <circle cx="52" cy="160" r="2" opacity="0.6"/>
                    <path d="M30 120 l3 7 7 3 -7 3 -3 7 -3 -7 -7 -3 7 -3z" opacity="0.8"/>
                    <path d="M60 135 l2 5 5 2 -5 2 -2 5 -2 -5 -5 -2 5 -2z" opacity="0.9"/>
                  </g>
                
                  <!-- reins -->
                  <path d="M244 100 Q300 102 331 97 Q390 92 431 89 Q490 84 531 81" stroke="#d4af37" stroke-width="2.5" fill="none"/>
                
                  <!-- reindeer: two followers + Rudolph leading -->
                  <use href="#xmas-deer" x="300" y="104"/>
                  <use href="#xmas-deer" x="400" y="96"/>
                  <use href="#xmas-deer" x="500" y="88"/>
                  <!-- Rudolph's glowing red nose -->
                  <circle cx="569" cy="55" r="9" fill="#ff3b3b" opacity="0.35"/>
                  <circle cx="569" cy="55" r="5" fill="#ff2a2a"/>
                  <!-- plain noses on the followers -->
                  <circle cx="469" cy="63" r="3.5" fill="#2b1a0e"/>
                  <circle cx="369" cy="71" r="3.5" fill="#2b1a0e"/>
                
                  <!-- gift sack -->
                  <path d="M78 122 Q70 88 96 76 Q122 70 132 92 Q138 110 130 124 Z" fill="#8b5a2b"/>
                  <rect x="88" y="62" width="20" height="18" rx="2" fill="#1b5e3f"/>
                  <rect x="96" y="62" width="4" height="18" fill="#d4af37"/>
                  <rect x="106" y="56" width="18" height="22" rx="2" fill="#c0392b" transform="rotate(10 115 67)"/>
                  <rect x="113" y="56" width="4" height="22" fill="#ffd166" transform="rotate(10 115 67)"/>
                
                  <!-- Santa -->
                  <g>
                    <!-- coat -->
                    <path d="M140 124 Q138 88 170 84 Q202 88 202 124 Z" fill="#d62828"/>
                    <rect x="140" y="110" width="62" height="7" fill="#1f1f1f"/>
                    <rect x="164" y="108" width="12" height="11" rx="1.5" fill="none" stroke="#d4af37" stroke-width="2.5"/>
                    <!-- waving arm -->
                    <path d="M192 96 Q206 84 214 66" stroke="#d62828" stroke-width="11" stroke-linecap="round" fill="none"/>
                    <circle cx="215" cy="62" r="7" fill="#1f1f1f"/>
                    <rect x="207" y="66" width="15" height="6" rx="3" fill="#ffffff" transform="rotate(-20 214 69)"/>
                    <!-- head -->
                    <circle cx="170" cy="68" r="14" fill="#f6c9a8"/>
                    <!-- beard -->
                    <path d="M155 70 Q156 98 170 100 Q184 98 185 70 Q178 78 170 77 Q162 78 155 70 Z" fill="#ffffff"/>
                    <circle cx="165" cy="65" r="1.8" fill="#222"/>
                    <circle cx="176" cy="65" r="1.8" fill="#222"/>
                    <circle cx="170" cy="71" r="3" fill="#e8907a"/>
                    <!-- hat, flopping back -->
                    <path d="M155 60 Q154 34 174 34 Q192 36 188 60 Z" fill="#d62828"/>
                    <path d="M162 40 Q146 34 140 50 L148 53 Q151 44 164 47 Z" fill="#d62828"/>
                    <rect x="152" y="54" width="38" height="9" rx="4.5" fill="#ffffff"/>
                    <circle cx="141" cy="54" r="6" fill="#ffffff"/>
                  </g>
                
                  <!-- sleigh -->
                  <path d="M68 118 L200 118 Q226 118 230 98 Q234 84 246 88 Q256 93 248 105 Q240 114 236 132 Q228 162 188 162 L96 162 Q68 162 68 136 Z" fill="#c0392b" stroke="#d4af37" stroke-width="3"/>
                  <path d="M86 132 Q140 142 214 130" stroke="#d4af37" stroke-width="2" fill="none" opacity="0.8"/>
                  <!-- runner -->
                  <g stroke="#d4af37" stroke-width="5" fill="none" stroke-linecap="round">
                    <path d="M100 162 L100 178 M190 162 L190 178"/>
                    <path d="M56 178 L218 178 Q250 178 254 154"/>
                  </g>
                </svg>
            </div>
        </div>
    </div>

    <!-- Floating Festive Emoji Particles -->
    <div class="absolute inset-0 pointer-events-none overflow-hidden z-10">
        <span class="absolute animate-treat-float text-3xl sm:text-4xl" style="top: 22%; left: 12%; animation-delay: 0.3s;">🎁</span>
        <span class="absolute animate-treat-float text-3xl sm:text-4xl" style="top: 28%; right: 14%; animation-delay: 0.7s;">❄️</span>
        <span class="absolute animate-treat-float text-3xl sm:text-4xl" style="top: 68%; left: 16%; animation-delay: 0.5s;">🔔</span>
        <span class="absolute animate-treat-float text-3xl sm:text-4xl" style="top: 64%; right: 18%; animation-delay: 0.9s;">⭐</span>
        <span class="absolute animate-treat-float text-3xl sm:text-4xl" style="top: 75%; left: 48%; animation-delay: 1.2s;">🎄</span>
    </div>

    <!-- Dismiss Button in Top-Right -->
    <button @click="dismiss()"
            class="absolute top-6 right-6 z-40 px-4 py-2 bg-white/10 hover:bg-white/20 text-emerald-200 hover:text-white rounded-full border border-emerald-500/30 text-xs sm:text-sm font-bold flex items-center gap-1.5 transition-all shadow-lg focus:outline-none">
        <i class="fas fa-times"></i>
        <span>Dismiss</span>
    </button>

    <!-- Center Stage: Glowing Gift Box & Merry Christmas Banner -->
    <div class="relative z-30 max-w-lg w-full flex flex-col items-center text-center p-4 sm:p-6 cursor-pointer" @click="dismiss()">

        <!-- Glowing Gift Box with Pulsating Aura -->
        <div class="relative animate-gift-appear mb-3">
            <div class="absolute inset-0 rounded-full bg-gradient-to-r from-emerald-600/50 via-amber-400/60 to-red-600/50 blur-3xl animate-flame-aura"></div>
            <div class="relative animate-gift-wiggle">
                <i class="fas fa-gift text-[7rem] sm:text-[9rem] text-red-500 drop-shadow-[0_0_40px_rgba(16,145,70,0.95)]"></i>
            </div>
        </div>

        <!-- Merry Christmas Banner with Festive Neon Text Shadows -->
        <div class="space-y-3 w-full">
            <div class="flex items-center justify-center gap-2 sm:gap-4 select-none">
                <span class="text-3xl sm:text-5xl animate-bounce filter drop-shadow-[0_0_15px_rgba(16,145,70,0.9)]" style="animation-duration: 2s;">🎄</span>
                <h1 class="text-4xl sm:text-6xl font-black font-festive tracking-widest text-[#ffd166] animate-bounce-gentle"
                    style="text-shadow: 0 0 14px #1b5e3f, 0 0 28px #c0392b, 0 0 45px #0b2e1f, 0 4px 8px #000000;">
                    <span x-text="title">MERRY CHRISTMAS!</span>
                </h1>
                <span class="text-3xl sm:text-5xl animate-bounce filter drop-shadow-[0_0_15px_rgba(16,145,70,0.9)]" style="animation-duration: 2s; animation-delay: 0.3s;">🎄</span>
            </div>

            <div class="bg-[#0b2e1f]/92 border-2 border-emerald-500/50 rounded-2xl p-4 sm:p-5 shadow-[0_0_35px_rgba(16,145,70,0.4)] backdrop-blur-md">
                <p class="text-lg sm:text-2xl font-bold text-white flex items-center justify-center gap-2.5 drop-shadow-md">
                    <i class="fas fa-file-invoice text-amber-300"></i>
                    <span x-text="message">Estimate moved to Ready to Invoice!</span>
                </p>
                <p class="text-xs sm:text-sm text-emerald-200/90 font-medium mt-1.5" x-text="submessage">
                    'Tis the season for closing deals! 🎁🔔
                </p>
            </div>
        </div>

        <p class="text-[11px] text-emerald-300/60 mt-3.5 uppercase tracking-widest font-semibold">
            Click anywhere or press Esc to continue
        </p>
    </div>
</div>

<style>
    /* Santa's sleigh: one pass across the screen, left to right */
    @keyframes santaFlight {
        0% { left: -620px; transform: translateY(40px) rotate(-4deg); }
        50% { transform: translateY(-10px) rotate(-6deg); }
        100% { left: calc(100vw + 40px); transform: translateY(-40px) rotate(-3deg); }
    }
    .santa-flight {
        left: -620px;
        animation: santaFlight 4.2s cubic-bezier(0.45, 0.05, 0.55, 0.95) 0.15s forwards;
        will-change: left, transform;
    }
    @keyframes santaBob {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-8px); }
    }
    .santa-bob {
        animation: santaBob 0.6s ease-in-out infinite;
    }

    /* Gift Box Pop-In */
    @keyframes giftAppear {
        0% {
            transform: scale(0.3) rotate(-15deg);
            opacity: 0;
        }
        60% {
            transform: scale(1.12) rotate(3deg);
            opacity: 1;
        }
        80% {
            transform: scale(0.96) rotate(-1deg);
        }
        100% {
            transform: scale(1) rotate(0deg);
            opacity: 1;
        }
    }
    .animate-gift-appear {
        animation: giftAppear 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
    }

    /* Gift Box Joyful Wiggle Animation */
    @keyframes giftWiggle {
        0%, 100% {
            transform: scale(1) rotate(0deg);
            filter: drop-shadow(0 0 30px rgba(16, 145, 70, 0.75));
        }
        15% {
            transform: scale(1.05) rotate(-4deg);
        }
        30% {
            transform: scale(1.08) rotate(4deg);
            filter: drop-shadow(0 0 42px rgba(192, 57, 43, 0.9)) brightness(1.1);
        }
        45% {
            transform: scale(1.04) rotate(-3deg);
        }
        60% {
            transform: scale(1.1) rotate(3deg);
            filter: drop-shadow(0 0 50px rgba(16, 145, 70, 1)) brightness(1.15);
        }
        75% {
            transform: scale(1.03) rotate(-2deg);
        }
        100% {
            transform: scale(1) rotate(0deg);
            filter: drop-shadow(0 0 30px rgba(16, 145, 70, 0.75));
        }
    }
    .animate-gift-wiggle {
        animation: giftWiggle 2.4s ease-in-out infinite;
    }

    /* Pulsating Festive Aura */
    @keyframes flameAuraPulse {
        0%, 100% {
            transform: scale(1);
            opacity: 0.65;
        }
        35% {
            transform: scale(1.2);
            opacity: 0.95;
        }
        70% {
            transform: scale(1.08);
            opacity: 0.8;
        }
    }
    .animate-flame-aura {
        animation: flameAuraPulse 1.8s ease-in-out infinite;
    }

    /* Festive Floaters */
    @keyframes treatFloat {
        0% {
            transform: translateY(0) scale(0.8) rotate(0deg);
            opacity: 0;
        }
        20% { opacity: 1; }
        50% {
            transform: translateY(-25px) scale(1.1) rotate(15deg);
        }
        80% { opacity: 1; }
        100% {
            transform: translateY(-50px) scale(0.9) rotate(-15deg);
            opacity: 0;
        }
    }
    .animate-treat-float {
        animation: treatFloat 3s ease-in-out infinite;
    }

    @keyframes bounceGentle {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-6px); }
    }
    .animate-bounce-gentle {
        animation: bounceGentle 2s ease-in-out infinite;
    }

    @media (prefers-reduced-motion: reduce) {
        .animate-gift-appear, .animate-gift-wiggle, .animate-flame-aura,
        .animate-treat-float, .animate-bounce-gentle, .animate-snow-fall, .santa-bob {
            animation: none !important;
            transform: none !important;
        }
        .santa-flight { display: none !important; }
    }
</style>

<script>
    function christmasCelebration() {
        return {
            show: false,
            title: 'MERRY CHRISTMAS!',
            message: 'Estimate moved to Ready to Invoice!',
            submessage: "'Tis the season for closing deals! 🎁🔔",
            timer: null,

            initCelebration() {
                // Register global window trigger for manual invocation
                window.triggerChristmasCelebration = (customTitle, customMessage, customSub) => {
                    this.trigger(customTitle, customMessage, customSub);
                };

                // Trigger automatically from session flash with anti-double-firing protection
                @if(session('christmas_ready_to_invoice'))
                    const celebrationKey = 'christmas_celebration_ack';
                    const lastShown = sessionStorage.getItem(celebrationKey);
                    const now = Date.now();
                    // Guarantee it can only fire once per transition window (4 seconds debounce)
                    if (!lastShown || (now - parseInt(lastShown, 10)) > 4000) {
                        sessionStorage.setItem(celebrationKey, now.toString());
                        this.$nextTick(() => {
                            this.trigger(
                                'MERRY CHRISTMAS!',
                                'Estimate moved to Ready to Invoice!',
                                "'Tis the season for closing deals! 🎁🔔"
                            );
                        });
                    }
                @endif
            },

            trigger(customTitle, customMessage, customSub) {
                if (customTitle) this.title = customTitle;
                if (customMessage) this.message = customMessage;
                if (customSub) this.submessage = customSub;

                this.show = true;
                this.playChimeSound();

                if (this.timer) clearTimeout(this.timer);
                // Auto-dismiss after 4.8 seconds
                this.timer = setTimeout(() => {
                    this.dismiss();
                }, 4800);
            },

            dismiss() {
                this.show = false;
                if (this.timer) {
                    clearTimeout(this.timer);
                    this.timer = null;
                }
            },

            playChimeSound() {
                try {
                    const AudioContext = window.AudioContext || window.webkitAudioContext;
                    if (!AudioContext) return;
                    const ctx = new AudioContext();
                    if (ctx.state === 'suspended') {
                        ctx.resume().catch(() => {});
                    }

                    const now = ctx.currentTime;
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();

                    osc.type = 'triangle';

                    // Cheerful ascending major-triad chime: C5 -> E5 -> G5
                    const chimeNotes = [523.25, 659.25, 783.99];
                    chimeNotes.forEach((freq, idx) => {
                        const t = now + (idx * 0.18);
                        osc.frequency.setValueAtTime(freq, t);
                        gain.gain.setValueAtTime(0.0001, t);
                        gain.gain.linearRampToValueAtTime(0.25, t + 0.03);
                        gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.3);
                    });

                    osc.connect(gain);
                    gain.connect(ctx.destination);

                    osc.start(now);
                    osc.stop(now + 0.8);

                    // Sleigh bells jingling as Santa flies past
                    for (let i = 0; i < 10; i++) {
                        const t = now + 0.65 + (i * 0.09);
                        const bell = ctx.createOscillator();
                        const bellGain = ctx.createGain();
                        bell.type = 'sine';
                        bell.frequency.setValueAtTime(2600 + Math.random() * 900, t);
                        bellGain.gain.setValueAtTime(0.0001, t);
                        bellGain.gain.linearRampToValueAtTime(0.08, t + 0.01);
                        bellGain.gain.exponentialRampToValueAtTime(0.0001, t + 0.12);
                        bell.connect(bellGain);
                        bellGain.connect(ctx.destination);
                        bell.start(t);
                        bell.stop(t + 0.14);
                    }
                } catch (e) {
                    // Audio errors silently caught
                }
            }
        };
    }
</script>
@endif
