<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Daftar Modul - PMB Politeknik Mitra Industri</title>
    @include('partials.favicon')

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800,900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen h-[100dvh] max-h-screen max-h-[100dvh] overflow-hidden bg-[#F0F4F9] font-jakarta text-slate-800 antialiased flex flex-col justify-between selection:bg-polmind-blue selection:text-white relative select-none">

    {{-- Subtle Decorative Mesh Ambient Glow --}}
    <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
        <div class="absolute -top-32 -left-32 h-72 w-72 rounded-full bg-blue-500/10 blur-3xl"></div>
        <div class="absolute top-1/4 -right-32 h-72 w-72 rounded-full bg-indigo-500/10 blur-3xl"></div>
        <div class="absolute -bottom-32 left-1/4 h-72 w-72 rounded-full bg-emerald-500/10 blur-3xl"></div>
    </div>

    {{-- Header: Native App Bar Style (Compact & Locked) --}}
    <header class="relative z-20 shrink-0 w-full border-b border-slate-200/80 bg-white/85 backdrop-blur-md">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-2 sm:py-2.5 sm:px-6 lg:px-8">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl bg-white p-1.5 shadow-2xs border border-slate-100">
                    <img src="{{ asset('images/logo-polmind.png') }}" alt="Logo Politeknik Mitra Industri" class="h-full w-full object-contain">
                </div>
                <div>
                    <span class="text-[9px] sm:text-[10px] font-bold tracking-wider uppercase text-polmind-blue block leading-none">Portal SPMB</span>
                    <span class="text-xs sm:text-sm font-extrabold text-slate-900 tracking-tight block mt-0.5 leading-tight">Politeknik Mitra Industri</span>
                </div>
            </div>

            {{-- User Badge & Logout Shortcut --}}
            <div class="flex items-center gap-2 sm:gap-2.5">
                <div class="hidden sm:block text-right">
                    <div class="text-xs font-bold text-slate-800 leading-tight">{{ $user->name }}</div>
                    <div class="text-[10px] font-medium text-slate-500 leading-none mt-0.5">{{ $user->role_label }}</div>
                </div>

                <div class="flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-xl bg-polmind-blue/10 text-xs font-bold text-polmind-blue">
                    {{ collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn($w) => mb_substr($w, 0, 1))->implode('') }}
                </div>

                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            title="Keluar dari akun"
                            class="flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-red-50 hover:text-red-600 hover:border-red-200 active:scale-95">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- Main Launcher Hub: Auto-Fit 100% VH, Vertically Centered, No Scroll --}}
    <main class="relative z-10 flex-1 min-h-0 flex flex-col justify-center px-4 sm:px-6 lg:px-8 py-2 sm:py-3">
        <div class="mx-auto w-full max-w-4xl flex flex-col items-center justify-center">

            {{-- Title Section: Clean & Compact --}}
            <div class="mb-3 sm:mb-5 md:mb-6 text-center">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[10px] sm:text-[11px] font-bold text-polmind-blue border border-blue-100/80 mb-1 sm:mb-1.5">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Sistem Terintegrasi SPMB</span>
                </div>
                <h1 class="text-xl sm:text-2xl md:text-3xl font-black tracking-tight text-slate-900 leading-tight">
                    Daftar Modul
                </h1>
                <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 max-w-md mx-auto">
                    Pilih modul untuk masuk ke ruang kerja aplikasi Anda
                </p>
            </div>

            {{-- Grid Modul: Minimalist Icon + Title Card Buttons (Auto-Fit Height) --}}
            <div class="w-full grid grid-cols-2 gap-2.5 sm:gap-4 md:gap-5 md:grid-cols-3">
                @foreach($modules as $mod)
                    @php
                        $key = $mod['key'];
                        $theme = match($key) {
                            'pmb' => [
                                'bg' => 'from-[#0066FF] via-[#0047C4] to-[#002B63]',
                                'shadow' => 'shadow-blue-600/25 hover:shadow-blue-600/35',
                                'ring' => 'hover:ring-sky-300/60',
                                'title' => 'Operasional PMB',
                            ],
                            'spmb' => [
                                'bg' => 'from-[#7C3AED] via-[#6366F1] to-[#312E81]',
                                'shadow' => 'shadow-indigo-600/25 hover:shadow-indigo-600/35',
                                'ring' => 'hover:ring-indigo-300/60',
                                'title' => 'SPMB & Seleksi',
                            ],
                            'pic' => [
                                'bg' => 'from-[#0D9488] via-[#0F766E] to-[#134E4A]',
                                'shadow' => 'shadow-teal-600/25 hover:shadow-teal-600/35',
                                'ring' => 'hover:ring-teal-300/60',
                                'title' => 'PIC Tes Seleksi',
                            ],
                            'keuangan' => [
                                'bg' => 'from-[#10B981] via-[#059669] to-[#064E3B]',
                                'shadow' => 'shadow-emerald-600/25 hover:shadow-emerald-600/35',
                                'ring' => 'hover:ring-emerald-300/60',
                                'title' => 'Keuangan PMB',
                            ],
                            default => [
                                'bg' => 'from-[#475569] via-[#334155] to-[#0F172A]',
                                'shadow' => 'shadow-slate-700/25 hover:shadow-slate-700/35',
                                'ring' => 'hover:ring-slate-300/60',
                                'title' => 'Master & Sistem',
                            ],
                        };
                    @endphp

                    <a href="{{ $mod['url'] }}"
                       class="group relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-br {{ $theme['bg'] }} p-3 sm:p-4 md:p-5 text-white shadow-md {{ $theme['shadow'] }} transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:ring-4 {{ $theme['ring'] }} active:scale-95 flex flex-col items-center justify-center text-center h-28 sm:h-36 md:h-40 ring-1 ring-white/20 select-none @if($loop->last && $loop->count % 2 !== 0) col-span-2 sm:col-span-1 max-w-[260px] sm:max-w-none mx-auto w-full @endif">

                        {{-- Rich Decorative Watermark / Geometric Pattern in Background --}}
                        <div class="pointer-events-none absolute -right-4 -bottom-4 h-24 w-24 sm:h-32 sm:w-32 rounded-full bg-white/10 blur-lg transition-all duration-500 group-hover:scale-150 group-hover:bg-white/20"></div>

                        <div class="pointer-events-none absolute top-2 right-2 h-16 w-16 sm:h-24 sm:w-24 opacity-15 transition-transform duration-500 group-hover:rotate-12 group-hover:scale-110">
                            @if($key === 'pmb')
                                <svg viewBox="0 0 100 100" fill="currentColor" class="h-full w-full">
                                    <circle cx="50" cy="50" r="45" stroke="currentColor" stroke-width="6" fill="none" stroke-dasharray="10 6" />
                                    <circle cx="50" cy="50" r="25" />
                                </svg>
                            @elseif($key === 'spmb')
                                <svg viewBox="0 0 100 100" fill="currentColor" class="h-full w-full">
                                    <polygon points="50,15 90,40 50,65 10,40" stroke="currentColor" stroke-width="4" fill="none" />
                                    <circle cx="50" cy="75" r="12" />
                                </svg>
                            @elseif($key === 'pic')
                                <svg viewBox="0 0 100 100" fill="currentColor" class="h-full w-full">
                                    <rect x="25" y="20" width="50" height="60" rx="8" stroke="currentColor" stroke-width="5" fill="none" />
                                    <line x1="35" y1="40" x2="65" y2="40" stroke="currentColor" stroke-width="5" stroke-linecap="round" />
                                    <line x1="35" y1="55" x2="55" y2="55" stroke="currentColor" stroke-width="5" stroke-linecap="round" />
                                </svg>
                            @elseif($key === 'keuangan')
                                <svg viewBox="0 0 100 100" fill="currentColor" class="h-full w-full">
                                    <circle cx="50" cy="50" r="40" stroke="currentColor" stroke-width="6" fill="none" />
                                    <text x="50" y="65" font-size="44" font-weight="900" text-anchor="middle" fill="currentColor">Rp</text>
                                </svg>
                            @else
                                <svg viewBox="0 0 100 100" fill="currentColor" class="h-full w-full">
                                    <circle cx="50" cy="50" r="35" stroke="currentColor" stroke-width="10" stroke-dasharray="14 8" fill="none" />
                                    <circle cx="50" cy="50" r="14" />
                                </svg>
                            @endif
                        </div>

                        {{-- Subtle Top-Right Arrow Pill --}}
                        <div class="pointer-events-none absolute top-2.5 right-2.5 sm:top-3 sm:right-3 flex h-5 w-5 sm:h-6 sm:w-6 items-center justify-center rounded-full bg-white/10 backdrop-blur-2xs transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:bg-white/25">
                            <svg class="h-2.5 w-2.5 sm:h-3 sm:w-3 text-white/90" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25" />
                            </svg>
                        </div>

                        {{-- Prominent Modern Glassmorphic App Icon --}}
                        <div class="relative z-10 flex h-11 w-11 sm:h-13 sm:w-13 md:h-14 md:w-14 items-center justify-center rounded-xl sm:rounded-2xl bg-white/20 backdrop-blur-md ring-1 ring-white/40 shadow-inner transition-transform duration-300 group-hover:scale-110 mb-2 sm:mb-2.5 md:mb-3">
                            @if($key === 'pmb')
                                <svg class="h-5 w-5 sm:h-6 sm:w-6 md:h-7 md:w-7 text-white drop-shadow-2xs" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                </svg>
                            @elseif($key === 'spmb')
                                <svg class="h-5 w-5 sm:h-6 sm:w-6 md:h-7 md:w-7 text-white drop-shadow-2xs" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5" />
                                </svg>
                            @elseif($key === 'pic')
                                <svg class="h-5 w-5 sm:h-6 sm:w-6 md:h-7 md:w-7 text-white drop-shadow-2xs" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.09 1.976 1.053 1.976 2.188V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.25c0-1.135.845-2.098 1.976-2.188.374-.03.748-.057 1.124-.08" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75" />
                                </svg>
                            @elseif($key === 'keuangan')
                                <svg class="h-5 w-5 sm:h-6 sm:w-6 md:h-7 md:w-7 text-white drop-shadow-2xs" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6H2.25m0 0v8.25m0-8.25a4.5 4.5 0 014.5-4.5h10.5a4.5 4.5 0 014.5 4.5v.75m-19.5 0h19.5m-19.5 0v8.25m19.5-8.25v8.25m0 0a4.5 4.5 0 01-4.5 4.5H6.75a4.5 4.5 0 01-4.5-4.5m19.5 0v.75c0 .754-.726 1.294-1.453 1.096A60.075 60.075 0 013.75 19.5" />
                                </svg>
                            @else
                                <svg class="h-5 w-5 sm:h-6 sm:w-6 md:h-7 md:w-7 text-white drop-shadow-2xs" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 010 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.241.437-.613.43-.991a6.932 6.932 0 010-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            @endif
                        </div>

                        {{-- Minimalist Title Only --}}
                        <div class="relative z-10 px-1">
                            <h2 class="text-xs sm:text-sm md:text-base font-extrabold tracking-tight text-white leading-tight">
                                {{ $theme['title'] }}
                            </h2>
                        </div>

                    </a>
                @endforeach
            </div>

        </div>
    </main>

    {{-- Minimalist App Footer (Compact & Locked) --}}
    <footer class="relative z-20 shrink-0 py-2 sm:py-2.5 text-center text-[10px] sm:text-[11px] font-medium text-slate-400">
        &copy; {{ date('Y') }} Politeknik Mitra Industri &bull; SIM SPMB Terpadu
    </footer>

</body>
</html>