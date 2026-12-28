<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#163a63">
    <title>403 — Akses Ditolak | SimplePOS</title>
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
        @keyframes hand-wave {
            0%, 100% { transform: rotate(0deg); }
            50% { transform: rotate(5deg); }
        }
        @keyframes guard-idle {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-3px); }
        }
        .guard-idle { animation: guard-idle 4s ease-in-out infinite; }
        .hand-stop { transform-origin: 140px 95px; animation: hand-wave 2.5s ease-in-out infinite; }
        @media (prefers-reduced-motion: reduce) {
            .guard-idle, .hand-stop { animation: none; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#f3f6fa] font-sans text-[#20354a] antialiased flex items-center justify-center px-5 py-10">
    <main class="w-full max-w-2xl text-center">
        <!-- Logo SimplePOS -->
        <div class="mx-auto mb-6 flex justify-center">
            <img src="{{ asset('logo.png') }}" alt="SimplePOS" class="pos-logo">
        </div>

        <!-- Ilustrasi 403 / Penjaga dengan tanda STOP -->
        <div class="mx-auto flex max-w-xl items-center justify-center gap-2 sm:gap-4" aria-hidden="true">
            <!-- Angka 4 -->
            <span class="select-none text-[84px] font-extrabold leading-none tracking-tight text-[#d0deec] sm:text-[128px]">
                4
            </span>

            <!-- Vektor Penjaga Keamanan / Bouncer STOP -->
            <svg viewBox="0 0 220 210" class="h-40 w-44 shrink-0 sm:h-52 sm:w-56" fill="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="badgeGrad" x1="110" y1="160" x2="110" y2="195" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#163a63" />
                        <stop offset="100%" stop-color="#0f2642" />
                    </linearGradient>
                </defs>

                <!-- Lingkaran latar belakang biru khas SimplePOS -->
                <circle cx="110" cy="100" r="54" fill="#eef4fa" stroke="#d0deec" stroke-width="1.5" />

                <!-- Karakter Penjaga (Bouncer) -->
                <g class="guard-idle">
                    <!-- Telinga kiri & Kawat komunikator -->
                    <path d="M60 90C55 90 53 96 55 101C57 106 61 106 63 101" fill="#fbc3a1" stroke="#163a63" stroke-width="2.5" />
                    <path d="M54 99C51 100 48 103 48 106C48 111 53 113 54 116" stroke="#163a63" stroke-width="1.5" stroke-linecap="round" />

                    <!-- Telinga kanan -->
                    <path d="M142 90C147 90 149 96 147 101C145 106 141 106 139 101" fill="#fbc3a1" stroke="#163a63" stroke-width="2.5" />

                    <!-- Kepala / Muka -->
                    <path d="M62 92C62 58 140 58 140 92C140 114 130 126 101 126C72 126 62 114 62 92Z" fill="#fbc3a1" stroke="#163a63" stroke-width="2.5" stroke-linejoin="round" />

                    <!-- Alis tegas & Kacamata Hitam (Sunglasses) -->
                    <path d="M72 73C82 72 88 77 90 82C90 89 80 94 71 91C65 89 66 79 72 73Z" fill="#163a63" stroke="#0f2642" stroke-width="1.5" />
                    <path d="M130 73C120 72 114 77 112 82C112 89 122 94 131 91C137 89 136 79 130 73Z" fill="#163a63" stroke="#0f2642" stroke-width="1.5" />
                    <!-- Penghubung kacamata -->
                    <line x1="90" y1="80" x2="112" y2="80" stroke="#163a63" stroke-width="3" />
                    <!-- Kilauan kacamata -->
                    <path d="M74 78L84 84" stroke="#ffffff" stroke-width="2" stroke-linecap="round" opacity="0.6" />
                    <path d="M116 78L126 84" stroke="#ffffff" stroke-width="2" stroke-linecap="round" opacity="0.6" />

                    <!-- Hidung besar & Mulut cemberut tegas -->
                    <ellipse cx="101" cy="98" rx="11" ry="10" fill="#f8af84" stroke="#163a63" stroke-width="2.5" />
                    <path d="M85 114C92 109 110 109 117 114" stroke="#163a63" stroke-width="2.8" stroke-linecap="round" />

                    <!-- Tubuh / Setelan Jas Hitam & Dasi -->
                    <path d="M60 125C54 140 52 176 52 188C101 192 101 192 150 188C150 176 148 140 142 125H60Z" fill="#163a63" stroke="#0f2642" stroke-width="2.5" />
                    <!-- Kemeja Putih -->
                    <polygon points="90,125 112,125 101,152" fill="#ffffff" />
                    <!-- Dasi Hitam -->
                    <polygon points="98,136 104,136 106,170 101,176 96,170" fill="#0f2642" />
                    <!-- Kerah Jas -->
                    <path d="M66 125L88 154" stroke="#d0deec" stroke-width="2.5" stroke-linecap="round" />
                    <path d="M136 125L114 154" stroke="#d0deec" stroke-width="2.5" stroke-linecap="round" />

                    <!-- Lengan Kiri (Pegang Rambu STOP) -->
                    <path d="M60 134L45 158C42 163 37 163 36 158L38 138" fill="#163a63" stroke="#0f2642" stroke-width="2.5" />
                    <circle cx="36" cy="162" r="6" fill="#fbc3a1" stroke="#163a63" stroke-width="2" />

                    <!-- Lengan Kanan (Tangan Menghentikan / STOP) -->
                    <g class="hand-stop">
                        <path d="M142 134L156 118C162 112 168 114 165 124L150 148" fill="#163a63" stroke="#0f2642" stroke-width="2.5" />
                        <!-- Telapak Tangan Stop -->
                        <path d="M156 112C154 105 160 101 165 101C171 101 176 105 174 112" fill="#fbc3a1" stroke="#163a63" stroke-width="2" />
                        <path d="M162 108C161 101 166 97 172 97C177 97 181 102 179 108" fill="#fbc3a1" stroke="#163a63" stroke-width="2" />
                        <path d="M168 112C167 104 172 101 177 101C182 101 185 105 183 112" fill="#fbc3a1" stroke="#163a63" stroke-width="2" />
                        <path d="M152 116C150 114 152 110 156 111" fill="#fbc3a1" stroke="#163a63" stroke-width="2" />
                        <path d="M151 123C158 112 184 106 182 122C180 131 168 135 156 130" fill="#fbc3a1" stroke="#163a63" stroke-width="2" />
                    </g>
                </g>

                <!-- Rambu STOP (Papan Segidelapan Merah) -->
                <g>
                    <!-- Tiang Rambu -->
                    <rect x="33" y="90" width="6" height="74" rx="2" fill="#9cb9d6" stroke="#163a63" stroke-width="2" />
                    <!-- Papan STOP -->
                    <polygon points="21,50 36,35 56,35 71,50 71,70 56,85 36,85 21,70" fill="#dc2626" stroke="#163a63" stroke-width="2.5" />
                    <!-- Garis Tepi Dalam Putih -->
                    <polygon points="23,51 37,37 55,37 69,51 69,69 55,83 37,83 23,69" fill="none" stroke="#ffffff" stroke-width="1.8" />
                    <!-- Tulisan STOP -->
                    <text x="46" y="66" fill="#ffffff" font-family="sans-serif" font-weight="900" font-size="11" text-anchor="middle" letter-spacing="0.5">STOP</text>
                </g>
            </svg>

            <!-- Angka 3 -->
            <span class="select-none text-[84px] font-extrabold leading-none tracking-tight text-[#d0deec] sm:text-[128px]">
                3
            </span>
        </div>

        <h1 class="mt-2 text-lg font-bold tracking-tight text-[#173653] sm:text-xl">
            Akses tidak diizinkan! (Error 403)
        </h1>
        <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-[#53677d] sm:text-sm">
            Kamu tidak memiliki izin atau otorisasi untuk membuka halaman ini.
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