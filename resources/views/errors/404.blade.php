<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#163a63">
    <title>404 — Halaman Tidak Ditemukan | SimplePOS</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('icon.png') }}">
    @vite(['resources/css/app.css'])
    <style>
        .pos-logo {
            height: 64px;
            max-width: 260px;
            width: auto;
            object-fit: contain;
            mix-blend-mode: multiply;
            filter: contrast(1.08);
        }
        @keyframes ufo-float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-6px); }
        }
        @keyframes doc-beam {
            0%, 100% { transform: translateY(0px) rotate(-14deg); }
            50% { transform: translateY(-8px) rotate(-6deg); }
        }
        .ufo-float { animation: ufo-float 3.4s ease-in-out infinite; }
        .doc-beam { transform-origin: center; animation: doc-beam 2.8s ease-in-out infinite; }
        @media (prefers-reduced-motion: reduce) {
            .ufo-float, .doc-beam { animation: none; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#f3f6fa] font-sans text-[#20354a] antialiased flex items-center justify-center px-5 py-10">
    <main class="w-full max-w-2xl text-center">
        <!-- Logo langsung tanpa card -->
        <div class="mx-auto mb-5 flex justify-center">
            <img src="{{ asset('logo.png') }}" alt="SimplePOS" class="pos-logo">
        </div>

        <!-- 4 [UFO] 4 -->
        <div class="mx-auto flex max-w-xl items-center justify-center gap-2 sm:gap-4" aria-hidden="true">
            <span class="select-none text-[84px] font-extrabold leading-none tracking-tight text-[#d0deec] sm:text-[128px]">
                4
            </span>

            <svg viewBox="0 0 220 210" class="h-40 w-44 shrink-0 sm:h-52 sm:w-56" fill="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="beamGrad" x1="110" y1="78" x2="110" y2="195" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#2b6da8" stop-opacity="0.34" />
                        <stop offset="100%" stop-color="#eef4fa" stop-opacity="0.08" />
                    </linearGradient>
                    <linearGradient id="domeGrad" x1="110" y1="22" x2="110" y2="76" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#e9f1f9" />
                        <stop offset="100%" stop-color="#9cb9d6" />
                    </linearGradient>
                </defs>

                <circle cx="110" cy="96" r="56" fill="#163a63" />

                <polygon points="82,78 138,78 176,188 44,188" fill="url(#beamGrad)" />
                <ellipse cx="110" cy="188" rx="66" ry="9" fill="#d0deec" fill-opacity="0.65" />

                <g class="doc-beam">
                    <rect x="92" y="114" width="36" height="44" rx="5" fill="#2b6da8" stroke="#163a63" stroke-width="2" />
                    <circle cx="104" cy="131" r="2.6" fill="#ffffff" />
                    <circle cx="116" cy="131" r="2.6" fill="#ffffff" />
                    <path d="M104 143C107 139 113 139 116 143" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" />
                    <path d="M96 168V178M110 171V182M124 168V178" stroke="#2b6da8" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="3 3" />
                </g>

                <polygon points="56,122 68,116 64,132" fill="#9cb9d6" />
                <polygon points="158,114 170,124 156,133" fill="#d0deec" />

                <g class="ufo-float">
                    <line x1="110" y1="14" x2="110" y2="26" stroke="#163a63" stroke-width="3" stroke-linecap="round" />
                    <circle cx="110" cy="12" r="5" fill="#d97706" />

                    <path d="M74 74C74 44 90 26 110 26C130 26 146 44 146 74H74Z" fill="url(#domeGrad)" stroke="#163a63" stroke-width="2.5" />
                    <ellipse cx="110" cy="56" rx="12" ry="13" fill="#4f7ea8" />
                    <circle cx="105.5" cy="54" r="2.2" fill="#163a63" />
                    <circle cx="114.5" cy="54" r="2.2" fill="#163a63" />
                    <path d="M88 45C92 38 98 35 103 34" stroke="#ffffff" stroke-width="3" stroke-linecap="round" opacity="0.85" />

                    <ellipse cx="110" cy="78" rx="68" ry="18" fill="#1f4d80" stroke="#163a63" stroke-width="2.5" />
                    <ellipse cx="110" cy="75" rx="56" ry="10" fill="#2b6da8" fill-opacity="0.55" />

                    <circle cx="72" cy="80" r="6" fill="#eef4fa" stroke="#163a63" stroke-width="2" />
                    <circle cx="110" cy="84" r="6.5" fill="#eef4fa" stroke="#163a63" stroke-width="2" />
                    <circle cx="148" cy="80" r="6" fill="#eef4fa" stroke="#163a63" stroke-width="2" />
                </g>
            </svg>

            <span class="select-none text-[84px] font-extrabold leading-none tracking-tight text-[#d0deec] sm:text-[128px]">
                4
            </span>
        </div>

        <h1 class="mt-2 text-lg font-bold tracking-tight text-[#173653] sm:text-xl">
            uh-oh! Halaman tidak ditemukan...
        </h1>
        <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-[#53677d] sm:text-sm">
            Sepertinya rute yang kamu cari sudah dipindahkan, dihapus, atau salah ketik.
        </p>

        <div class="mt-7 flex justify-center">
            <button
                type="button"
                onclick="history.back()"
                class="inline-flex min-h-11 items-center rounded-full bg-[#163a63] px-7 text-xs font-bold uppercase tracking-wider text-white transition-colors hover:bg-[#1f4d80] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
            >
                Halaman Sebelumnya
            </button>
        </div>
    </main>
</body>
</html>