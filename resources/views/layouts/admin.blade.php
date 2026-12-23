<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'PMB') - Politeknik Mitra Industri</title>
    @include('partials.favicon')

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-polmind-bg font-jakarta text-slate-800 antialiased flex flex-col" x-data="{ mobileMenuOpen: false }">

    @php
        $adminUser = auth('web')->user();
        // Lonceng berisi pekerjaan operasional; Ketua SPMB/PIC tanpa peran lain tidak menindaklanjutinya.
        $hideNotifications = (bool) $adminUser?->isSelectionChair() && ! $adminUser?->hasRole(['operator', 'keuangan']);

        // Simpan modul jika ada query ?module=
        if (request()->filled('module') && in_array(request('module'), ['pmb', 'spmb', 'pic', 'keuangan', 'admin'], true)) {
            session(['active_admin_module' => request('module')]);
        }

        // Tentukan modul aktif:
        if ($adminUser?->isExclusively('ketua_spmb')) {
            $activeModule = (request()->is('admin/pic*') || session('active_admin_module') === 'pic') ? 'pic' : 'spmb';
            session(['active_admin_module' => $activeModule]);
        } elseif ($adminUser?->isExclusively('pic_spmb')) {
            $activeModule = 'pic';
        } elseif ($adminUser?->isExclusively('keuangan')) {
            $activeModule = 'keuangan';
        } elseif ($adminUser?->isExclusively('operator')) {
            $activeModule = 'pmb';
        } else {
            // Untuk Admin PMB atau user multi-role:
            if (request()->is('admin/system*', 'admin/master-data*') && $adminUser?->isAdmin()) {
                $activeModule = 'admin';
                session(['active_admin_module' => 'admin']);
            } elseif (request()->is('admin/users*') && !request()->is('admin/users/log-aktivitas*') && $adminUser?->isAdmin()) {
                $activeModule = 'admin';
                session(['active_admin_module' => 'admin']);
            } elseif (request()->is('admin/activity-logs*', 'admin/users/log-aktivitas*') && $adminUser?->isAdmin()) {
                $activeModule = 'admin';
                session(['active_admin_module' => 'admin']);
            } elseif (request()->is('admin/integrations*') && $adminUser?->isAdmin()) {
                $activeModule = 'admin';
                session(['active_admin_module' => 'admin']);
            } elseif (request()->is('admin/keuangan*')) {
                $activeModule = 'keuangan';
                session(['active_admin_module' => 'keuangan']);
            } elseif (request()->is('admin/pic*')) {
                $activeModule = 'pic';
                session(['active_admin_module' => 'pic']);
            } elseif (request()->is('admin/dashboard')) {
                $activeModule = 'pmb';
                session(['active_admin_module' => 'pmb']);
            } else {
                $activeModule = session('active_admin_module', 'pmb');

                // Jika modul aktif session adalah spmb tapi user buka halaman operasional pmb
                if ($activeModule === 'spmb' && request()->is('admin/applicants*', 'admin/documents*', 'admin/follow-ups*', 'admin/announcements*', 'admin/brochures*')) {
                    $activeModule = 'pmb';
                    session(['active_admin_module' => 'pmb']);
                }

                // Jika modul aktif session adalah admin tapi user buka halaman operasional pmb
                if ($activeModule === 'admin' && request()->is('admin/applicants*', 'admin/documents*', 'admin/follow-ups*', 'admin/announcements*')) {
                    $activeModule = 'pmb';
                    session(['active_admin_module' => 'pmb']);
                }
            }
        }

        // Akun multi-peran: jangan tampilkan menu modul yang bukan miliknya.
        $accessibleModules = $adminUser?->accessibleModules() ?? [];
        $moduleKeys = array_column($accessibleModules, 'key');

        if ($moduleKeys !== [] && ! in_array($activeModule, $moduleKeys, true)) {
            $pageModule = match (true) {
                request()->is('admin/payments*', 'admin/invoices*', 'admin/reports*') => 'keuangan',
                request()->is('admin/seleksi*', 'admin/selections*', 'admin/re-registrations*', 'admin/nim*') => 'spmb',
                default => null,
            };
            $activeModule = in_array($pageModule, $moduleKeys, true) ? $pageModule : $moduleKeys[0];
            session(['active_admin_module' => $activeModule]);
        }

        $moduleTitles = [
            'pmb' => 'SIM Penerimaan Mahasiswa Baru',
            'spmb' => 'SIM Seleksi Penerimaan Mahasiswa Baru',
            'pic' => 'SIM Penilaian Seleksi Masuk',
            'keuangan' => 'SIM Keuangan PMB',
            'admin' => 'SIM Pengaturan & Master Data',
        ];

        $activeModuleName = $moduleTitles[$activeModule] ?? 'SIM Penerimaan Mahasiswa Baru';

        // Badges notifikasi
        $badges = $hideNotifications
            ? array_fill_keys(array_keys(\App\Services\AdminNotifications::LABELS), 0)
            : \App\Services\AdminNotifications::counts($adminUser);

        $adminName = $adminUser?->name ?: 'Petugas PMB';
        $adminInitials = collect(preg_split('/\s+/', trim($adminName)))
            ->filter()
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    @endphp

    {{-- ========================================================================= --}}
    {{-- BAR ATAS 1: HEADER UTAMA SEVIMA/POLMIND (Biru Polmind + Shortcut Launcher) --}}
    {{-- ========================================================================= --}}
    <header class="bg-polmind-blue text-white shadow-xs z-30">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2.5 sm:px-6 lg:px-8">

            {{-- Brand & Judul Modul Aktif --}}
            <div class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">
                <a href="{{ route('admin.portal') }}" title="Kembali ke Daftar Modul" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow-xs transition hover:scale-105 sm:h-11 sm:w-11">
                    <img src="{{ asset('images/logo-polmind.png') }}" alt="Logo Politeknik Mitra Industri" class="h-full w-full object-contain">
                </a>
                <div class="min-w-0">
                    <div class="truncate text-[11px] font-medium tracking-wide text-blue-200">
                        {{ $activeModuleName }}
                    </div>
                    <div class="truncate text-[13px] font-bold tracking-tight text-white uppercase sm:text-base">
                        Politeknik Mitra Industri
                    </div>
                </div>
            </div>

            {{-- Menu Kanan: Notifikasi, Home, App Launcher, Profil --}}
            {{-- Di layar kecil Home & Launcher disembunyikan: logo sudah ke Daftar Modul, ganti modul lewat drawer Menu. --}}
            <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">

                {{-- Notifikasi Pekerjaan Tertunda --}}
                @unless($hideNotifications)
                <div class="relative" x-data="{ notifOpen: false }" @click.outside="notifOpen = false">
                    <button type="button" @click="notifOpen = ! notifOpen"
                            title="Notifikasi Pekerjaan"
                            class="relative flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white transition hover:bg-white/20">
                        <x-icon name="bell" class="h-5 w-5" stroke-width="1.8" />
                        <span x-show="$store.adminBadges.items().length > 0" @if(! array_sum($badges)) style="display: none" @endif
                              class="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-polmind-blue"></span>
                    </button>

                    <div x-show="notifOpen" x-cloak x-transition.origin.top.right
                         class="absolute right-0 mt-2 w-72 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-200 bg-white p-2 text-slate-800 shadow-xl z-50">
                        <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Perlu ditindaklanjuti</p>
                        <template x-for="item in $store.adminBadges.items()" :key="item.key">
                            <a :href="item.url"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs text-slate-600 transition hover:bg-slate-50">
                                <span class="inline-flex min-w-6 justify-center rounded-full bg-polmind-blue px-1.5 py-0.5 text-[11px] font-semibold text-white" x-text="item.count"></span>
                                <span x-text="item.label"></span>
                            </a>
                        </template>
                        <p x-show="$store.adminBadges.items().length === 0" class="px-3 py-3 text-xs text-slate-500">Tidak ada pekerjaan tertunda.</p>
                        <button type="button" @click="$store.adminBadges.toggleSound()"
                                class="mt-1 flex w-full items-center justify-between rounded-lg border-t border-slate-100 px-3 py-2 text-xs font-medium text-slate-500 hover:bg-slate-50">
                            <span>Bunyi lonceng</span>
                            <span x-text="$store.adminBadges.sound ? 'Aktif' : 'Mati'"
                                  :class="$store.adminBadges.sound ? 'text-green-600 font-semibold' : 'text-slate-400'"></span>
                        </button>
                    </div>
                </div>
                @endunless

                {{-- Shortcut Home (Daftar Modul) --}}
                <a href="{{ route('admin.portal') }}"
                   title="Halaman Daftar Modul"
                   class="hidden h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white transition hover:bg-white/20 sm:flex">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                </a>

                {{-- APP LAUNCHER (Grid 4 Kotak - Ganti Modul Cepat) --}}
                <div class="relative hidden sm:block" x-data="{ launcherOpen: false }" @click.outside="launcherOpen = false">
                    <button type="button" @click="launcherOpen = ! launcherOpen"
                            title="Pilih / Ganti Modul Aplikasi"
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white transition hover:bg-white/20">
                        {{-- 4-Squares Grid Icon --}}
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25a2.25 2.25 0 01-2.25 2.25h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25h-2.25a2.25 2.25 0 01-2.25-2.25v-2.25z" />
                        </svg>
                    </button>

                    <div x-show="launcherOpen" x-cloak x-transition.origin.top.right
                         class="absolute right-0 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-3 text-slate-800 shadow-2xl z-50">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2 px-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pilih Modul</span>
                            <a href="{{ route('admin.portal') }}" class="text-[11px] font-semibold text-polmind-blue hover:underline">Semua Modul &rarr;</a>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            @foreach($accessibleModules as $m)
                                <a href="{{ $m['url'] }}"
                                   class="flex flex-col items-center rounded-xl p-3 text-center transition hover:bg-slate-50 border {{ $activeModule === $m['key'] ? 'border-polmind-blue/50 bg-blue-50/40 font-bold text-polmind-blue' : 'border-slate-100 text-slate-700' }}">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg
                                        @if($m['key'] === 'pmb') bg-sky-100 text-sky-700
                                        @elseif($m['key'] === 'spmb') bg-indigo-100 text-indigo-700
                                        @elseif($m['key'] === 'pic') bg-teal-100 text-teal-700
                                        @elseif($m['key'] === 'keuangan') bg-emerald-100 text-emerald-700
                                        @else bg-slate-100 text-slate-700 @endif">
                                        @if($m['key'] === 'pmb') <x-icon name="users" class="h-5 w-5" />
                                        @elseif($m['key'] === 'spmb') <x-icon name="cap" class="h-5 w-5" />
                                        @elseif($m['key'] === 'pic') <x-icon name="check" class="h-5 w-5" />
                                        @elseif($m['key'] === 'keuangan') <x-icon name="card" class="h-5 w-5" />
                                        @else <x-icon name="cog" class="h-5 w-5" /> @endif
                                    </div>
                                    <span class="mt-1.5 text-xs leading-tight line-clamp-1">{{ $m['subtitle'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Profil & Avatar Dropdown --}}
                <div class="relative sm:ml-1" x-data="{ profileOpen: false }" @click.outside="profileOpen = false">
                    <button type="button" @click="profileOpen = ! profileOpen" title="Profil & Tahun PMB"
                            class="flex items-center gap-2 rounded-xl bg-white/10 p-0.5 transition hover:bg-white/20 sm:p-1.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-xs font-bold text-polmind-blue shadow-xs">
                            {{ $adminInitials ?: 'PM' }}
                        </div>
                        <svg class="hidden h-3.5 w-3.5 text-blue-200 sm:block" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>

                    <div x-show="profileOpen" x-cloak x-transition.origin.top.right
                         class="absolute right-0 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-2 text-slate-800 shadow-xl z-50">
                        <div class="border-b border-slate-100 px-3 py-2.5">
                            <p class="text-xs font-bold text-slate-900 truncate">{{ $adminName }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $adminUser?->email }}</p>
                            <span class="mt-1.5 inline-block rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-polmind-blue">
                                {{ $adminUser?->role_label }}
                            </span>
                        </div>

                        {{-- Switch Tahun PMB --}}
                        @if(isset($adminPmbYears) && $adminPmbYears->isNotEmpty())
                            <div class="border-b border-slate-100 px-3 py-2">
                                <label class="text-[11px] font-semibold text-slate-400 block mb-1">Tahun PMB Aktif</label>
                                <form action="{{ route('admin.pmb-year.select') }}" method="POST">
                                    @csrf
                                    <select name="pmb_year_id" onchange="this.form.submit()"
                                            class="w-full rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-medium text-slate-800 outline-none focus:border-polmind-blue">
                                        @foreach($adminPmbYears as $pmbYear)
                                            <option value="{{ $pmbYear->id }}" @selected($selectedPmbYear?->id === $pmbYear->id)>
                                                {{ $pmbYear->name }}{{ $pmbYear->is_active ? ' (Aktif)' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            </div>
                        @endif

                        <form action="{{ route('admin.logout') }}" method="POST" class="mt-1">
                            @csrf
                            <button type="submit"
                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                                <x-icon name="logout" class="h-4 w-4" stroke-width="2" />
                                <span>Keluar Sistem</span>
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </header>

    {{-- ========================================================================= --}}
    {{-- BAR BAWAH 2: NAVBAR HORIZONTAL SEVIMA STYLE (Navigasi Bergaris Bawah Aktif) --}}
    {{-- ========================================================================= --}}
    <nav class="bg-[#002B63] text-white shadow-md z-20">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">

            {{-- Tombol Hamburger untuk Mobile --}}
            <div class="flex items-center py-2.5 lg:hidden">
                <button type="button" @click="mobileMenuOpen = ! mobileMenuOpen"
                        class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold text-white">
                    <x-icon name="menu" class="h-4 w-4" />
                    <span>Menu Navigasi</span>
                </button>
            </div>

            {{-- Daftar Menu Desktop --}}
            <div class="hidden lg:flex lg:items-center lg:space-x-1 text-xs font-medium">

                {{-- ----------------------------------------------------------------- --}}
                {{-- A. Menu Modul 1: Operasional PMB (Admin & Operator)               --}}
                {{-- ----------------------------------------------------------------- --}}
                @if($activeModule === 'pmb')
                    <a href="{{ route('admin.dashboard') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.dashboard') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Dashboard
                    </a>

                    {{-- Dropdown Pendaftar --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open"
                                class="flex items-center gap-1.5 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/applicants*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            <span>Pendaftar</span>
                            <span x-show="$store.adminBadges.counts.applicants > 0"
                                  @if(! ($badges['applicants'] ?? 0)) style="display: none" @endif
                                  class="rounded-full bg-red-500 text-white px-1.5 py-0.2 text-[10px] font-bold"
                                  title="{{ $badges['applicants'] ?? 0 }} {{ \App\Services\AdminNotifications::LABELS['applicants']['label'] }}"
                                  :title="$store.adminBadges.counts.applicants + @js(' ' . \App\Services\AdminNotifications::LABELS['applicants']['label'])"
                                  x-text="$store.adminBadges.label('applicants')">
                                {{ ($badges['applicants'] ?? 0) > 99 ? '99+' : ($badges['applicants'] ?? 0) }}
                            </span>
                            <svg class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.left
                             class="absolute left-0 mt-0.5 w-52 rounded-xl border border-slate-200 bg-white py-1.5 text-slate-800 shadow-xl z-50">
                            <a href="{{ route('admin.applicants.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50 {{ request()->routeIs('admin.applicants.index') ? 'font-bold text-polmind-blue bg-blue-50' : '' }}">Semua Data Camaba</a>
                            <a href="{{ route('admin.applicants.create') }}" class="block px-4 py-2 text-xs hover:bg-slate-50 {{ request()->routeIs('admin.applicants.create') ? 'font-bold text-polmind-blue bg-blue-50' : '' }}">Pendaftaran Langsung (Walk-In)</a>
                        </div>
                    </div>

                    <a href="{{ route('admin.documents.index') }}"
                       class="flex items-center gap-1.5 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/documents*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        <span>Verifikasi Berkas</span>
                        <span x-show="$store.adminBadges.counts.documents > 0"
                              @if(! ($badges['documents'] ?? 0)) style="display: none" @endif
                              class="rounded-full bg-red-500 text-white px-1.5 py-0.2 text-[10px] font-bold"
                              title="{{ $badges['documents'] ?? 0 }} {{ \App\Services\AdminNotifications::LABELS['documents']['label'] }}"
                              :title="$store.adminBadges.counts.documents + @js(' ' . \App\Services\AdminNotifications::LABELS['documents']['label'])"
                              x-text="$store.adminBadges.label('documents')">
                            {{ ($badges['documents'] ?? 0) > 99 ? '99+' : ($badges['documents'] ?? 0) }}
                        </span>
                    </a>

                    @if($adminUser?->hasRole(['admin', 'keuangan']))
                        <a href="{{ route('admin.payments.index') }}"
                           class="flex items-center gap-1.5 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/payments*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            <span>Verifikasi Pembayaran</span>
                            <span x-show="$store.adminBadges.counts.payments > 0"
                                  @if(! ($badges['payments'] ?? 0)) style="display: none" @endif
                                  class="rounded-full bg-red-500 text-white px-1.5 py-0.2 text-[10px] font-bold"
                                  title="{{ $badges['payments'] ?? 0 }} {{ \App\Services\AdminNotifications::LABELS['payments']['label'] }}"
                                  :title="$store.adminBadges.counts.payments + @js(' ' . \App\Services\AdminNotifications::LABELS['payments']['label'])"
                                  x-text="$store.adminBadges.label('payments')">
                                {{ ($badges['payments'] ?? 0) > 99 ? '99+' : ($badges['payments'] ?? 0) }}
                            </span>
                        </a>
                    @endif

                    {{-- Dropdown Komunikasi --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open"
                                class="flex items-center gap-1 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/follow-ups*', 'admin/announcements*', 'admin/brochures*', 'admin/information-sources*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            <span>Komunikasi</span>
                            <svg class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.left
                             class="absolute left-0 mt-0.5 w-48 rounded-xl border border-slate-200 bg-white py-1.5 text-slate-800 shadow-xl z-50">
                            <a href="{{ route('admin.follow-ups.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Follow Up Camaba</a>
                            <a href="{{ route('admin.announcements.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Pengumuman</a>
                            <a href="{{ route('admin.brochures.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Kelola Brosur</a>
                            <a href="{{ route('admin.information-sources.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Sumber Informasi</a>
                        </div>
                    </div>

                    {{-- Dropdown Laporan --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open"
                                class="flex items-center gap-1 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/reports*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            <span>Laporan</span>
                            <svg class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.left
                             class="absolute left-0 mt-0.5 w-52 rounded-xl border border-slate-200 bg-white py-1.5 text-slate-800 shadow-xl z-50">
                            @foreach(\App\Http\Controllers\Admin\ReportController::SECTIONS as $key => $meta)
                                <a href="{{ route('admin.reports.show', $key) }}" class="block px-4 py-2 text-xs hover:bg-slate-50">{{ $meta['label'] }}</a>
                            @endforeach
                            <div class="border-t border-slate-100 my-1"></div>
                            <a href="{{ route('admin.reports.export-applicants') }}" class="block px-4 py-2 text-xs font-semibold text-polmind-blue hover:bg-blue-50">Ekspor Camaba (.xlsx)</a>
                        </div>
                    </div>

                    @if($adminUser?->isAdmin())
                        <a href="{{ route('admin.login-as.index') }}"
                           class="px-3.5 py-3 border-b-2 transition {{ request()->is('admin/login-as*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            Login As
                        </a>
                    @endif

                {{-- ----------------------------------------------------------------- --}}
                {{-- B. Menu Modul 2: SPMB & Seleksi (Admin & Ketua SPMB)              --}}
                {{-- ----------------------------------------------------------------- --}}
                @elseif($activeModule === 'spmb')
                    <a href="{{ route('admin.spmb.dashboard') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.spmb.dashboard') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Dashboard Seleksi
                    </a>

                    {{-- Dropdown Pengaturan Tes --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open"
                                class="flex items-center gap-1 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/seleksi/jadwal*', 'admin/seleksi/pic-tes*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            <span>Pengaturan Tes</span>
                            <svg class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.left
                             class="absolute left-0 mt-0.5 w-48 rounded-xl border border-slate-200 bg-white py-1.5 text-slate-800 shadow-xl z-50">
                            <a href="{{ route('admin.spmb.schedules.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Jadwal Tes</a>
                            <a href="{{ route('admin.spmb.pics.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">PIC Tes</a>
                        </div>
                    </div>

                    {{-- Dropdown Peserta --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open"
                                class="flex items-center gap-1 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/seleksi/batch*', 'admin/seleksi/nomor-peserta*', 'admin/seleksi/kelompok*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            <span>Peserta Seleksi</span>
                            <svg class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.left
                             class="absolute left-0 mt-0.5 w-52 rounded-xl border border-slate-200 bg-white py-1.5 text-slate-800 shadow-xl z-50">
                            @if($adminUser?->hasRole('ketua_spmb'))
                                <a href="{{ route('admin.spmb.batches.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Batch &amp; Kehadiran</a>
                            @endif
                            <a href="{{ route('admin.spmb.numbers.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Nomor Peserta</a>
                            <a href="{{ route('admin.spmb.groups.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Kelompok Tes</a>
                        </div>
                    </div>

                    <a href="{{ route('admin.spmb.prints.index') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->is('admin/seleksi/cetak*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Cetak Dokumen Tes
                    </a>

                    <a href="{{ route('admin.spmb.pleno.index') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->is('admin/seleksi/pleno*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Rapat Pleno (Rekap Nilai)
                    </a>

                    <a href="{{ route('admin.selections.index') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->is('admin/selections*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Penetapan Hasil
                    </a>

                    {{-- Dropdown Kelulusan --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open"
                                class="flex items-center gap-1 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/re-registrations*', 'admin/nim*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            <span>Kelulusan & NIM</span>
                            <svg class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.left
                             class="absolute left-0 mt-0.5 w-48 rounded-xl border border-slate-200 bg-white py-1.5 text-slate-800 shadow-xl z-50">
                            <a href="{{ route('admin.re-registrations.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Validasi Daftar Ulang</a>
                            <a href="{{ route('admin.nim.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Generate NIM</a>
                        </div>
                    </div>

                {{-- ----------------------------------------------------------------- --}}
                {{-- C. Menu Modul 3: PIC SPMB (Admin, Ketua & PIC)                    --}}
                {{-- ----------------------------------------------------------------- --}}
                @elseif($activeModule === 'pic')
                    @php
                        $userAssigned = $adminUser?->assignedComponentCodes();
                        $isAdminOrChair = (bool) ($adminUser?->isAdmin() || $adminUser?->isSelectionChair());
                        $hasWawancara = $isAdminOrChair || in_array('WAWANCARA', $userAssigned ?? [], true);
                        $hasOthers = $isAdminOrChair || ! empty(array_diff($userAssigned ?? [], ['WAWANCARA']));
                    @endphp

                    @if($isAdminOrChair)
                        <a href="{{ route('admin.pic.hub') }}"
                           class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.pic.hub*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            Pilih Pos (Hub)
                        </a>
                        <a href="{{ route('admin.pic.index', ['component' => 'TPA']) }}"
                           class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.pic.index*') && (request('component') === 'TPA' || (isset($activeComponent) && $activeComponent?->code === 'TPA')) ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            Pos TPA
                        </a>
                        <a href="{{ route('admin.pic.index', ['component' => 'MCU']) }}"
                           class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.pic.index*') && (request('component') === 'MCU' || (isset($activeComponent) && $activeComponent?->code === 'MCU')) ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            Pos MCU
                        </a>
                        <a href="{{ route('admin.pic.index', ['component' => 'FISIK']) }}"
                           class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.pic.index*') && (request('component') === 'FISIK' || (isset($activeComponent) && $activeComponent?->code === 'FISIK')) ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            Pos Fisik
                        </a>
                        <a href="{{ route('admin.pic.interview.index') }}"
                           class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.pic.interview.index', 'admin.pic.interview.sheet') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            Pos Wawancara (Live)
                        </a>
                        <a href="{{ route('admin.pic.interview.hr-scores') }}"
                           class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.pic.interview.hr-scores*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            Nilai HR Industri
                        </a>
                    @else
                        @if($hasWawancara)
                            <a href="{{ route('admin.pic.interview.index') }}"
                               class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.pic.interview.index', 'admin.pic.interview.sheet') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                                Antrean Wawancara (Live)
                            </a>
                            <a href="{{ route('admin.pic.interview.hr-scores') }}"
                               class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.pic.interview.hr-scores*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                                Nilai HR Industri
                            </a>
                        @endif

                        @if($hasOthers || ! $hasWawancara)
                            @php
                                $singleNonWawancara = (count($userAssigned ?? []) === 1 && ! in_array('WAWANCARA', $userAssigned ?? []))
                                    ? ($userAssigned[0] ?? null)
                                    : null;
                            @endphp
                            <a href="{{ route('admin.pic.index') }}"
                               class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.pic.index') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                                Input Nilai Tes {{ $singleNonWawancara ? "({$singleNonWawancara})" : '' }}
                            </a>
                        @endif
                    @endif

                {{-- ----------------------------------------------------------------- --}}
                {{-- D. Menu Modul 4: Keuangan PMB (Admin & Keuangan)                  --}}
                {{-- ----------------------------------------------------------------- --}}
                @elseif($activeModule === 'keuangan')
                    <a href="{{ route('admin.keuangan.dashboard') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.keuangan.dashboard') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Dashboard Keuangan
                    </a>

                    <a href="{{ route('admin.payments.index') }}"
                       class="flex items-center gap-1.5 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/payments*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        <span>Verifikasi Pembayaran</span>
                        @if(($badges['payments'] ?? 0) > 0)
                            <span class="rounded-full bg-red-500 text-white px-1.5 py-0.2 text-[10px] font-bold"
                                  title="{{ $badges['payments'] }} {{ \App\Services\AdminNotifications::LABELS['payments']['label'] }}"
                                  :title="$store.adminBadges.counts.payments + @js(' ' . \App\Services\AdminNotifications::LABELS['payments']['label'])">
                                {{ $badges['payments'] > 99 ? '99+' : $badges['payments'] }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('admin.reports.show', 'pembayaran') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.reports.show') && request('section') === 'pembayaran' ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Rekapitulasi Pembayaran
                    </a>

                    <a href="{{ route('admin.reports.export-payments') }}"
                       class="px-3.5 py-3 border-b-2 transition border-transparent text-blue-100 hover:text-white hover:border-blue-300">
                        Ekspor Excel
                    </a>

                    <a href="{{ route('admin.payment-methods.index') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->is('admin/payment-methods*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Tujuan Pembayaran
                    </a>

                {{-- ----------------------------------------------------------------- --}}
                {{-- E. Menu Modul 5: Pengaturan & Master Data (Khusus Admin PMB)       --}}
                {{-- ----------------------------------------------------------------- --}}
                @elseif($activeModule === 'admin')
                    <a href="{{ route('admin.system.dashboard') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->routeIs('admin.system.dashboard') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Dashboard Sistem
                    </a>

                    {{-- Dropdown Master Data --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open"
                                class="flex items-center gap-1 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/master-data*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            <span>Master Data</span>
                            <svg class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.left
                             class="absolute left-0 mt-0.5 w-56 rounded-xl border border-slate-200 bg-white py-1.5 text-slate-800 shadow-xl z-50">
                            @foreach(\App\Http\Controllers\Admin\MasterDataController::SECTIONS as $key => $meta)
                                <a href="{{ route('admin.master-data.show', $key) }}" class="block px-4 py-2 text-xs hover:bg-slate-50">{{ $meta['label'] }}</a>
                            @endforeach
                            <div class="border-t border-slate-100 my-1"></div>
                            <a href="{{ route('admin.payment-methods.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Rekening Bank Pembayaran</a>
                            <a href="{{ route('admin.information-sources.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Sumber Informasi Camaba</a>
                            <a href="{{ route('admin.brochures.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Brosur PMB</a>
                        </div>
                    </div>

                    <a href="{{ route('admin.users.index') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->is('admin/users*') && ! request()->is('admin/users/log-aktivitas*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Kelola Akun & Hak Akses
                    </a>

                    <a href="{{ route('admin.activity-logs.index') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->is('admin/users/log-aktivitas*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Log Aktivitas
                    </a>

                    {{-- Dropdown Integrasi SIAKAD --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open"
                                class="flex items-center gap-1 px-3.5 py-3 border-b-2 transition {{ request()->is('admin/integrations*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                            <span>Integrasi SIAKAD</span>
                            <svg class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.left
                             class="absolute left-0 mt-0.5 w-48 rounded-xl border border-slate-200 bg-white py-1.5 text-slate-800 shadow-xl z-50">
                            <a href="{{ route('admin.integrations.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Monitoring Sinkron</a>
                            @if($adminUser?->isAdmin())
                                <a href="{{ route('admin.integrations.api') }}" class="block px-4 py-2 text-xs hover:bg-slate-50">Token API</a>
                            @endif
                        </div>
                    </div>

                    <a href="{{ route('admin.login-as.index') }}"
                       class="px-3.5 py-3 border-b-2 transition {{ request()->is('admin/login-as*') ? 'border-white text-white font-bold' : 'border-transparent text-blue-100 hover:text-white hover:border-blue-300' }}">
                        Login As
                    </a>
                @endif

            </div>

            {{-- Label Tahun Akademik di Kanan Navbar --}}
            <div class="hidden lg:flex items-center text-xs text-blue-200 font-medium">
                <span>Tahun PMB: <strong class="text-white">{{ $selectedPmbYear?->name ?? 'Semua' }}</strong></span>
            </div>

        </div>
    </nav>

        {{-- Mobile Menu Slide Drawer Backdrop & Panel --}}
        {{-- Sengaja di luar <nav>: nav (z-20) adalah stacking context, drawer di dalamnya tertutup header dan dock bawah. --}}
        <div x-show="mobileMenuOpen"
             x-cloak
             class="fixed inset-0 z-50 lg:hidden"
             role="dialog"
             aria-modal="true">
            {{-- Backdrop Blur Overlay --}}
            <div x-show="mobileMenuOpen"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="mobileMenuOpen = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            {{-- Slide-over Drawer Panel --}}
            <div x-show="mobileMenuOpen"
                 x-transition:enter="transform transition ease-in-out duration-300"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transform transition ease-in-out duration-300"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full"
                 class="fixed inset-y-0 right-0 z-50 w-full max-w-xs bg-white text-slate-800 shadow-2xl flex flex-col justify-between overflow-y-auto">

                <div>
                    {{-- Drawer Header --}}
                    <div class="flex items-center justify-between border-b border-slate-100 p-4 bg-polmind-blue text-white">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-white p-1 shadow-xs">
                                <img src="{{ asset('images/logo-polmind.png') }}" alt="Logo Politeknik Mitra Industri" class="h-full w-full object-contain">
                            </div>
                            <div>
                                <span class="text-[10px] font-bold tracking-wider uppercase text-blue-200 block">SIM PMB Polmind</span>
                                <span class="text-xs font-black tracking-tight text-white block">{{ $activeModuleName }}</span>
                            </div>
                        </div>
                        <button type="button" @click="mobileMenuOpen = false" class="rounded-lg p-1.5 text-white/80 hover:bg-white/10 hover:text-white">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Quick Module Switcher on Mobile --}}
                    @if(count($accessibleModules) > 1)
                        <div class="p-3 bg-slate-50 border-b border-slate-100">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pilih Modul</span>
                                <a href="{{ route('admin.portal') }}" class="text-[10px] font-bold text-polmind-blue hover:underline">Semua Modul &rarr;</a>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach($accessibleModules as $m)
                                    <a href="{{ $m['url'] }}"
                                       class="flex items-center gap-2 rounded-lg p-2 text-xs font-semibold transition {{ $activeModule === $m['key'] ? 'bg-polmind-blue text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-100' }}">
                                        <div class="h-2 w-2 rounded-full {{ $activeModule === $m['key'] ? 'bg-emerald-400 animate-pulse' : 'bg-slate-300' }}"></div>
                                        <span class="truncate">{{ $m['subtitle'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Categorized Menu List --}}
                    <div class="p-3 space-y-1 text-xs">
                        <div class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Navigasi Modul</div>

                        @if($activeModule === 'pmb')
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="chart" class="h-4 w-4" />
                                <span>Dashboard</span>
                            </a>
                            <a href="{{ route('admin.applicants.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/applicants*') && !request()->is('admin/applicants/create') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="users" class="h-4 w-4" />
                                <span>Semua Data Camaba</span>
                            </a>
                            <a href="{{ route('admin.applicants.create') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/applicants/create') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="user-plus" class="h-4 w-4" />
                                <span>Pendaftaran Walk-In</span>
                            </a>
                            <a href="{{ route('admin.documents.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/documents*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <div class="flex items-center gap-3">
                                    <x-icon name="document" class="h-4 w-4" />
                                    <span>Verifikasi Berkas</span>
                                </div>
                                @if(($badges['documents'] ?? 0) > 0)
                                    <span class="rounded-full bg-red-500 text-white px-2 py-0.5 text-[10px] font-bold">{{ $badges['documents'] }}</span>
                                @endif
                            </a>
                            <a href="{{ route('admin.payments.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/payments*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <div class="flex items-center gap-3">
                                    <x-icon name="card" class="h-4 w-4" />
                                    <span>Verifikasi Pembayaran</span>
                                </div>
                                @if(($badges['payments'] ?? 0) > 0)
                                    <span class="rounded-full bg-red-500 text-white px-2 py-0.5 text-[10px] font-bold">{{ $badges['payments'] }}</span>
                                @endif
                            </a>
                            <a href="{{ route('admin.follow-ups.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/follow-ups*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <div class="flex items-center gap-3">
                                    <x-icon name="chat" class="h-4 w-4" />
                                    <span>Follow Up Camaba</span>
                                </div>
                                @if(($badges['follow_ups'] ?? 0) > 0)
                                    <span class="rounded-full bg-red-500 text-white px-2 py-0.5 text-[10px] font-bold">{{ $badges['follow_ups'] }}</span>
                                @endif
                            </a>
                            <a href="{{ route('admin.announcements.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/announcements*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="bell" class="h-4 w-4" />
                                <span>Pengumuman</span>
                            </a>
                            <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/reports*') && request('section') !== 'format-mitra' ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="document" class="h-4 w-4" />
                                <span>Laporan PMB</span>
                            </a>
                            <a href="{{ route('admin.reports.show', 'format-mitra') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.reports.show') && request('section') === 'format-mitra' ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="chart" class="h-4 w-4" />
                                <span>Format Laporan Mitra</span>
                            </a>

                        @elseif($activeModule === 'spmb')
                            <a href="{{ route('admin.spmb.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.spmb.dashboard') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="dashboard" class="h-4 w-4" />
                                <span>Dashboard Seleksi</span>
                            </a>
                            <a href="{{ route('admin.spmb.groups.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.spmb.groups.index') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="cap" class="h-4 w-4" />
                                <span>Kelompok Tes</span>
                            </a>
                            <a href="{{ route('admin.spmb.schedules.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/seleksi/jadwal*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="calendar" class="h-4 w-4" />
                                <span>Jadwal Tes</span>
                            </a>
                            <a href="{{ route('admin.spmb.pics.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/seleksi/pic-tes*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="users" class="h-4 w-4" />
                                <span>PIC Tes</span>
                            </a>
                            <a href="{{ route('admin.spmb.batches.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/seleksi/batch*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="users" class="h-4 w-4" />
                                <span>Batch &amp; Kehadiran</span>
                            </a>
                            <a href="{{ route('admin.spmb.numbers.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/seleksi/nomor-peserta*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="badge" class="h-4 w-4" />
                                <span>Nomor Peserta</span>
                            </a>
                            <a href="{{ route('admin.spmb.prints.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/seleksi/cetak*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="document" class="h-4 w-4" />
                                <span>Cetak Dokumen Tes</span>
                            </a>
                            <a href="{{ route('admin.spmb.pleno.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/seleksi/pleno*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="document" class="h-4 w-4" />
                                <span>Rapat Pleno (Rekap Nilai)</span>
                            </a>
                            <a href="{{ route('admin.selections.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/selections*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="check" class="h-4 w-4" />
                                <span>Penetapan Hasil</span>
                            </a>
                            <a href="{{ route('admin.re-registrations.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/re-registrations*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="card" class="h-4 w-4" />
                                <span>Validasi Daftar Ulang</span>
                            </a>
                            <a href="{{ route('admin.nim.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/nim*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="badge" class="h-4 w-4" />
                                <span>Generate NIM</span>
                            </a>

                        @elseif($activeModule === 'pic')
                            @php
                                $userAssigned = $adminUser?->assignedComponentCodes();
                                $hasWawancara = $adminUser?->isAdmin() || $adminUser?->isSelectionChair() || in_array('WAWANCARA', $userAssigned ?? [], true);
                                $hasOthers = $adminUser?->isAdmin() || $adminUser?->isSelectionChair() || ! empty(array_diff($userAssigned ?? [], ['WAWANCARA']));
                            @endphp

                            @if($hasWawancara)
                                <a href="{{ route('admin.pic.interview.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.pic.interview.index', 'admin.pic.interview.sheet') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                    <x-icon name="user" class="h-4 w-4" />
                                    <span>Antrean Wawancara (Live)</span>
                                </a>
                                <a href="{{ route('admin.pic.interview.hr-scores') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.pic.interview.hr-scores*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                    <x-icon name="clipboard-document-check" class="h-4 w-4" />
                                    <span>Nilai HR Industri</span>
                                </a>
                            @endif

                            @if($hasOthers || ! $hasWawancara)
                                @php
                                    $singleNonWawancaraMobile = (! $adminUser?->isAdmin() && ! $adminUser?->isSelectionChair() && count($userAssigned ?? []) === 1 && ! in_array('WAWANCARA', $userAssigned ?? []))
                                        ? ($userAssigned[0] ?? null)
                                        : null;
                                @endphp
                                <a href="{{ route('admin.pic.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.pic.index') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                    <x-icon name="check" class="h-4 w-4" />
                                    <span>Input Nilai Tes {{ $singleNonWawancaraMobile ? "({$singleNonWawancaraMobile})" : '' }}</span>
                                </a>
                            @endif

                        @elseif($activeModule === 'keuangan')
                            <a href="{{ route('admin.keuangan.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.keuangan.dashboard') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="chart" class="h-4 w-4" />
                                <span>Dashboard Keuangan</span>
                            </a>
                            <a href="{{ route('admin.payments.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/payments*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <div class="flex items-center gap-3">
                                    <x-icon name="card" class="h-4 w-4" />
                                    <span>Verifikasi Pembayaran</span>
                                </div>
                                @if(($badges['payments'] ?? 0) > 0)
                                    <span class="rounded-full bg-red-500 text-white px-2 py-0.5 text-[10px] font-bold">{{ $badges['payments'] }}</span>
                                @endif
                            </a>
                            <a href="{{ route('admin.reports.show', 'pembayaran') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.reports.show') && request('section') === 'pembayaran' ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="document" class="h-4 w-4" />
                                <span>Rekapitulasi Pembayaran</span>
                            </a>
                            <a href="{{ route('admin.reports.export-payments') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition text-slate-700 hover:bg-slate-50">
                                <x-icon name="download" class="h-4 w-4" />
                                <span>Ekspor Excel Pembayaran</span>
                            </a>
                            <a href="{{ route('admin.payment-methods.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/payment-methods*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="cog" class="h-4 w-4" />
                                <span>Tujuan Pembayaran (Bank)</span>
                            </a>

                        @elseif($activeModule === 'admin')
                            <a href="{{ route('admin.system.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->routeIs('admin.system.dashboard') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="chart" class="h-4 w-4" />
                                <span>Dashboard Sistem</span>
                            </a>
                            <a href="{{ route('admin.master-data.show', 'tahun-pmb') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/master-data*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="cog" class="h-4 w-4" />
                                <span>Master Data</span>
                            </a>
                            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/users*') && !request()->is('admin/users/log-aktivitas*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="users" class="h-4 w-4" />
                                <span>Kelola Pengguna</span>
                            </a>
                            <a href="{{ route('admin.activity-logs.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/users/log-aktivitas*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="document" class="h-4 w-4" />
                                <span>Log Aktivitas</span>
                            </a>
                            <a href="{{ route('admin.integrations.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/integrations*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="link" class="h-4 w-4" />
                                <span>Integrasi SIAKAD</span>
                            </a>
                            <a href="{{ route('admin.login-as.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition {{ request()->is('admin/login-as*') ? 'bg-blue-50 text-polmind-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <x-icon name="users" class="h-4 w-4" />
                                <span>Login As</span>
                            </a>
                        @endif

                        <div class="pt-2">
                            <a href="{{ route('admin.portal') }}" class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-bold text-polmind-blue hover:bg-slate-100 transition">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                                </svg>
                                <span>Kembali ke Halaman Modul</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Drawer Footer: User & Logout --}}
                <div class="border-t border-slate-100 p-4 bg-slate-50">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-polmind-blue text-xs font-bold text-white shadow-xs">
                            {{ $adminInitials ?: 'PM' }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ $adminName }}</p>
                            <p class="text-[10px] text-slate-500 font-medium truncate">{{ $adminUser?->role_label }}</p>
                        </div>
                    </div>

                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full flex items-center justify-center gap-2 rounded-xl bg-red-50 px-3 py-2 text-xs font-bold text-red-600 border border-red-100 hover:bg-red-100 transition">
                            <x-icon name="logout" class="h-4 w-4" stroke-width="2" />
                            <span>Keluar dari Akun</span>
                        </button>
                    </form>
                </div>

            </div>
        </div>

    {{-- ========================================================================= --}}
    {{-- BAR 3: BREADCRUMB & HEADER HALAMAN (Persis Screenshot SIAKAD)             --}}
    {{-- ========================================================================= --}}
    <div class="border-b border-slate-200/80 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">

            <div>
                {{-- Breadcrumb Mini --}}
                <div class="flex items-center gap-1.5 text-xs text-slate-400 mb-1">
                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <span>&gt;</span>
                    <span class="text-slate-600 font-medium">@yield('page_title', 'Dashboard')</span>
                </div>

                {{-- Judul Halaman Utama --}}
                <div class="flex items-baseline gap-3">
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:shrink-0 sm:text-2xl">
                        @yield('page_title', 'Dashboard')
                    </h1>
                    <span class="hidden min-w-0 text-xs text-slate-500 sm:inline">
                        @yield('page_subtitle', 'Sistem Informasi Penerimaan Mahasiswa Baru')
                    </span>
                </div>
            </div>

            {{-- Kolom Aksi / Pencarian Cepat di Kanan --}}
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                @if(request()->is('admin/applicants*') || request()->is('admin/dashboard*'))
                    <form action="{{ route('admin.applicants.index') }}" method="GET" class="relative hidden sm:block w-48 xl:w-64">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" stroke-width="2" />
                        <input type="search" name="keyword" value="{{ request('keyword') }}"
                               placeholder="Cari camaba..."
                               class="w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pl-8 pr-3 text-xs outline-none focus:border-polmind-blue focus:bg-white">
                    </form>
                @endif

                @yield('actions')
            </div>

        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- KONTEN UTAMA HALAMAN                                                      --}}
    {{-- ========================================================================= --}}
    <main class="flex-1 pb-24 lg:pb-8">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            @yield('content')
        </div>
    </main>

    {{-- Footer --}}
    <footer class="border-t border-slate-200 bg-white py-3.5 text-center text-xs text-slate-500 mb-16 lg:mb-0">
        &copy; {{ date('Y') }} Politeknik Mitra Industri &bull; Sistem Informasi Penerimaan Mahasiswa Baru
    </footer>

    {{-- ========================================================================= --}}
    {{-- NATIVE MOBILE BOTTOM NAVIGATION DOCK (iOS/Android App Style)               --}}
    {{-- ========================================================================= --}}
    <div class="fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-4px_20px_rgba(0,0,0,0.08)] px-2 py-1.5 flex items-center justify-around lg:hidden select-none">
        @if($activeModule === 'pmb')
            <a href="{{ route('admin.dashboard') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.dashboard') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="chart" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Dashboard</span>
            </a>

            <a href="{{ route('admin.applicants.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/applicants*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="users" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Camaba</span>
            </a>

            <a href="{{ route('admin.documents.index') }}"
               class="relative flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/documents*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="document" class="h-5 w-5 mb-0.5" />
                @if(($badges['documents'] ?? 0) > 0)
                    <span class="absolute top-0.5 right-4 h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                @endif
                <span class="text-[10px] leading-tight">Berkas</span>
            </a>

            <a href="{{ route('admin.payments.index') }}"
               class="relative flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/payments*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="card" class="h-5 w-5 mb-0.5" />
                @if(($badges['payments'] ?? 0) > 0)
                    <span class="absolute top-0.5 right-4 h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                @endif
                <span class="text-[10px] leading-tight">Bayar</span>
            </a>

        @elseif($activeModule === 'spmb')
            <a href="{{ route('admin.spmb.dashboard') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.spmb.dashboard') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="dashboard" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Dashboard</span>
            </a>

            <a href="{{ route('admin.spmb.groups.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.spmb.groups.index') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="cap" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Kelompok</span>
            </a>

            <a href="{{ route('admin.spmb.schedules.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/seleksi/jadwal*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="calendar" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Jadwal</span>
            </a>

            <a href="{{ route('admin.spmb.numbers.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/seleksi/nomor-peserta*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="badge" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Nomor</span>
            </a>

            <a href="{{ route('admin.selections.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/selections*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="check" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Hasil</span>
            </a>

        @elseif($activeModule === 'keuangan')
            <a href="{{ route('admin.keuangan.dashboard') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.keuangan.dashboard') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="chart" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Dashboard</span>
            </a>

            <a href="{{ route('admin.payments.index') }}"
               class="relative flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/payments*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="card" class="h-5 w-5 mb-0.5" />
                @if(($badges['payments'] ?? 0) > 0)
                    <span class="absolute top-0.5 right-4 h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                @endif
                <span class="text-[10px] leading-tight">Verifikasi</span>
            </a>

            <a href="{{ route('admin.reports.show', 'pembayaran') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.reports.show') && request('section') === 'pembayaran' ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="document" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Rekap</span>
            </a>

        @elseif($activeModule === 'pic')
            @php
                $isAdminOrChairMobile = (bool) ($adminUser?->isAdmin() || $adminUser?->isSelectionChair());
            @endphp
            @if($isAdminOrChairMobile)
                <a href="{{ route('admin.pic.hub') }}"
                   class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.pic.hub*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                    <x-icon name="clipboard-check" class="h-5 w-5 mb-0.5" />
                    <span class="text-[10px] leading-tight">Hub Pos</span>
                </a>
                <a href="{{ route('admin.pic.index', ['component' => 'TPA']) }}"
                   class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.pic.index*') && (request('component') === 'TPA' || (isset($activeComponent) && $activeComponent?->code === 'TPA')) ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                    <x-icon name="book" class="h-5 w-5 mb-0.5" />
                    <span class="text-[10px] leading-tight">TPA</span>
                </a>
                <a href="{{ route('admin.pic.index', ['component' => 'MCU']) }}"
                   class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.pic.index*') && (request('component') === 'MCU' || (isset($activeComponent) && $activeComponent?->code === 'MCU')) ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                    <x-icon name="badge-check" class="h-5 w-5 mb-0.5" />
                    <span class="text-[10px] leading-tight">MCU</span>
                </a>
                <a href="{{ route('admin.pic.index', ['component' => 'FISIK']) }}"
                   class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.pic.index*') && (request('component') === 'FISIK' || (isset($activeComponent) && $activeComponent?->code === 'FISIK')) ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                    <x-icon name="check" class="h-5 w-5 mb-0.5" />
                    <span class="text-[10px] leading-tight">Fisik</span>
                </a>
                <a href="{{ route('admin.pic.interview.index') }}"
                   class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.pic.interview.*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                    <x-icon name="chat" class="h-5 w-5 mb-0.5" />
                    <span class="text-[10px] leading-tight">Wawancara</span>
                </a>
            @else
                <a href="{{ route('admin.pic.index') }}"
                   class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.pic.index') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                    <x-icon name="check" class="h-5 w-5 mb-0.5" />
                    <span class="text-[10px] leading-tight">Input Nilai</span>
                </a>
            @endif

        @elseif($activeModule === 'admin')
            <a href="{{ route('admin.system.dashboard') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->routeIs('admin.system.dashboard') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="chart" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Dashboard</span>
            </a>

            <a href="{{ route('admin.master-data.show', 'tahun-pmb') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/master-data*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="cog" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Master</span>
            </a>

            <a href="{{ route('admin.users.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/users*') && !request()->is('admin/users/log-aktivitas*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="users" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">Akun</span>
            </a>

            <a href="{{ route('admin.integrations.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-center transition {{ request()->is('admin/integrations*') ? 'text-polmind-blue font-bold' : 'text-slate-400 hover:text-slate-700' }}">
                <x-icon name="link" class="h-5 w-5 mb-0.5" />
                <span class="text-[10px] leading-tight">SIAKAD</span>
            </a>
        @endif

        {{-- Always visible button: "Menu" triggers slide-over drawer --}}
        <button type="button" @click="mobileMenuOpen = true"
                class="flex flex-col items-center justify-center flex-1 py-1 text-center text-slate-500 hover:text-polmind-blue transition active:scale-95">
            <svg class="h-5 w-5 mb-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
            <span class="text-[10px] leading-tight font-medium">Menu</span>
        </button>
    </div>

    {{-- Modal & Skrip Bawaan --}}
    @include('partials.file-preview-modal')
    @unless($hideNotifications)
        @include('partials.admin-notifications', ['badges' => $badges])
    @endunless
    @include('partials.admin-scroll-restore')

    @stack('scripts')
</body>
</html>
