@extends('layouts.admin')

@section('title', 'Dashboard Admin PMB')
@section('page_title', 'Dashboard PMB')
@section('page_subtitle', 'Ringkasan penerimaan mahasiswa baru Politeknik Mitra Industri.')

@section('content')
<div class="space-y-5 sm:space-y-8">

    {{-- Hero --}}
    <div class="overflow-hidden rounded-xl bg-polmind-blue shadow-xl shadow-blue-900/20">
        <div class="grid gap-5 p-5 text-white sm:gap-6 sm:p-6 lg:grid-cols-3 lg:p-8">
            <div class="lg:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-100 sm:text-sm">
                    Admin PMB Polmind
                </p>

                <h2 class="mt-2 text-2xl font-bold leading-tight sm:mt-3 sm:text-4xl">
                    Monitoring Penerimaan Mahasiswa Baru
                </h2>

                <p class="mt-3 max-w-2xl text-sm leading-6 text-blue-100 sm:mt-4">
                    Pantau progres pendaftaran, kelengkapan biodata, verifikasi berkas,
                    pembayaran, seleksi, daftar ulang, dan kesiapan sinkronisasi ke SIAKAD.
                </p>

                <div class="mt-4 flex flex-wrap gap-2 sm:mt-6 sm:gap-3">
                    <span class="rounded-full bg-white/10 px-3 py-1.5 text-xs font-bold text-blue-100 sm:px-4 sm:py-2">
                        Tahun PMB: {{ $selectedPmbYear?->name ?? '-' }}
                    </span>
                    @php $openWave = \App\Models\AdmissionWave::current(); @endphp
                    <span class="rounded-full bg-polmind-yellow px-3 py-1.5 text-xs font-bold text-polmind-blue-dark sm:px-4 sm:py-2">
                        {{ $openWave ? $openWave->name . ' Dibuka' : 'Belum ada gelombang dibuka' }}
                    </span>
                </div>
            </div>

            <div class="rounded-xl bg-white/10 p-4 sm:p-6">
                <p class="text-sm font-semibold text-blue-100">Mahasiswa Baru</p>
                <p class="mt-2 text-3xl font-bold sm:mt-3 sm:text-4xl">
                    {{ $validReRegistrations }}<span class="text-xl font-semibold text-blue-100"> / {{ $targetNewStudents }}</span>
                </p>

                <div class="mt-4 h-3 overflow-hidden rounded-full bg-white/20 sm:mt-5">
                    <div class="h-full rounded-full bg-polmind-yellow" style="width: {{ min($targetProgress, 100) }}%"></div>
                </div>

                <p class="mt-3 text-xs leading-5 text-blue-100 sm:mt-4">
                    Target {{ $targetNewStudents }} mahasiswa baru (daftar ulang valid). Progress sekitar {{ $targetProgress }}% · Total pendaftar {{ $totalApplicants }}.
                </p>
            </div>
        </div>
    </div>

    {{-- Main Stats --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-4">
        @foreach([
            [
                'label' => 'Total Camaba',
                'value' => $totalApplicants,
                'desc' => 'Semua pendaftar',
                'url' => '/admin/applicants',
                'icon' => 'users',
                'class' => 'bg-polmind-blue text-white',
                'chip' => 'bg-white/15 group-hover:bg-white/25',
            ],
            [
                'label' => 'Berkas Menunggu',
                'value' => $pendingDocuments,
                'desc' => 'Perlu diverifikasi',
                'url' => '/admin/documents?status=menunggu_verifikasi',
                'icon' => 'document-text',
                'class' => 'bg-sky-700 text-white',
                'chip' => 'bg-white/15 group-hover:bg-white/25',
            ],
            [
                'label' => 'Pembayaran Menunggu',
                'value' => $pendingPayments,
                'desc' => 'Perlu validasi pembayaran',
                'url' => '/admin/payments?status=waiting_verification',
                'icon' => 'card',
                'class' => 'bg-polmind-yellow text-polmind-blue-dark',
                'chip' => 'bg-polmind-blue-dark/10 group-hover:bg-polmind-blue-dark/20',
            ],
            [
                'label' => 'Daftar Ulang Valid',
                'value' => $validReRegistrations,
                'desc' => 'Siap proses akademik',
                'url' => '/admin/re-registrations?status=valid',
                'icon' => 'cap',
                'class' => 'bg-teal-700 text-white',
                'chip' => 'bg-white/15 group-hover:bg-white/25',
            ],
        ] as $card)
            <a href="{{ url($card['url']) }}"
               class="group relative flex flex-col overflow-hidden rounded-xl p-4 shadow-sm transition hover:-translate-y-1 hover:shadow-lg sm:p-5 {{ $card['class'] }}">
                <x-icon :name="$card['icon']" class="pointer-events-none absolute -bottom-5 -right-4 h-20 w-20 opacity-10 sm:h-28 sm:w-28" stroke-width="1.2" />

                <div class="relative flex items-start justify-between gap-2 sm:gap-4">
                    <p class="text-xs font-semibold leading-snug opacity-90 sm:text-sm">{{ $card['label'] }}</p>
                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full p-1.5 text-xs font-bold transition sm:px-2.5 sm:py-1 {{ $card['chip'] }}">
                        <span class="hidden sm:inline">Detail</span>
                        <x-icon name="arrow-up-right" class="h-3 w-3" stroke-width="2.5" />
                    </span>
                </div>
                <p class="relative mt-auto pt-1 text-3xl font-bold leading-tight tabular-nums sm:text-4xl">{{ number_format((int) $card['value'], 0, ',', '.') }}</p>
                <p class="relative mt-1 text-xs font-medium leading-snug opacity-80 sm:mt-3">{{ $card['desc'] }}</p>
            </a>
        @endforeach
    </div>

    {{-- Registration Path Stats. grid-cols-1 (minmax(0, 1fr)) agar kolom tidak melebar mengikuti label panjang di HP. --}}
    <div class="grid grid-cols-1 gap-3 sm:gap-5 md:grid-cols-3">
        @foreach(\App\Models\RegistrationPath::ordered()
            ->filter(fn ($path) => $path->is_active || ($registrationPathStats[$path->code] ?? 0) > 0)
            ->map(fn ($path) => [
                'label' => 'Jalur ' . $path->name,
                'value' => $registrationPathStats[$path->code] ?? 0,
                'desc' => 'Pendaftar jalur ' . mb_strtolower($path->name),
                'class' => \App\Models\RegistrationPath::textClass($path->code),
                'badge' => \App\Models\RegistrationPath::badgeClass($path->code),
                'url' => '/admin/applicants?registration_path=' . $path->code,
            ]) as $card)
            @php
                $share = $totalApplicants > 0 ? round($card['value'] / $totalApplicants * 100) : 0;
            @endphp
            <a href="{{ url($card['url']) }}"
               class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-1 hover:shadow-lg sm:gap-4 sm:p-5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl sm:h-12 sm:w-12 {{ $card['badge'] }}">
                    <x-icon name="bookmark" class="h-5 w-5 sm:h-6 sm:w-6" stroke-width="1.8" />
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="min-w-0 text-sm font-semibold leading-snug text-slate-600">{{ $card['label'] }}</p>
                        <p class="shrink-0 text-2xl font-bold tabular-nums {{ $card['class'] }}">{{ number_format((int) $card['value'], 0, ',', '.') }}</p>
                    </div>

                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100 {{ $card['class'] }}" aria-hidden="true">
                        <div class="h-full rounded-full bg-current" style="width: {{ $share }}%"></div>
                    </div>
                    <p class="mt-1.5 text-xs text-slate-500">{{ $card['desc'] }} · {{ $share }}% dari total</p>
                </div>
            </a>
        @endforeach
    </div>

    {{-- Module Shortcuts --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-4 sm:pb-5 md:flex-row md:items-center">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    Shortcut Modul PMB
                </h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Akses cepat ke seluruh modul utama admin PMB.
                </p>
            </div>

            <a href="{{ url('/admin/reports') }}"
               class="shrink-0 rounded-lg bg-polmind-yellow px-5 py-2.5 text-center text-sm font-bold text-polmind-blue-dark shadow-sm transition hover:brightness-95 sm:py-3">
                Lihat Laporan
            </a>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 sm:mt-6 sm:grid-cols-3 sm:gap-5 xl:grid-cols-5">
            @foreach([
                ['label' => 'Data Camaba', 'desc' => 'Kelola data pendaftar', 'url' => '/admin/applicants', 'icon' => 'users'],
                ['label' => 'Berkas', 'desc' => 'Validasi dokumen', 'url' => '/admin/documents', 'icon' => 'document'],
                ['label' => 'Pembayaran', 'desc' => 'Verifikasi bukti bayar', 'url' => '/admin/payments', 'icon' => 'card'],
                ['label' => 'Seleksi', 'desc' => 'Tetapkan hasil seleksi', 'url' => '/admin/selections', 'icon' => 'check'],
                ['label' => 'Daftar Ulang', 'desc' => 'Validasi DU camaba', 'url' => '/admin/re-registrations', 'icon' => 'cap'],
                ['label' => 'Follow Up', 'desc' => 'CRM dan reminder WA', 'url' => '/admin/follow-ups', 'icon' => 'chat'],
                ['label' => 'Laporan', 'desc' => 'Rekap pimpinan', 'url' => '/admin/reports', 'icon' => 'chart'],
                ...(auth('web')->user()?->isAdmin() ? [['label' => 'Master Data', 'desc' => 'Konfigurasi PMB', 'url' => '/admin/master-data', 'icon' => 'cog']] : []),
                ['label' => 'Integrasi', 'desc' => 'Sinkron ke SIAKAD', 'url' => '/admin/integrations', 'icon' => 'sync'],
                ['label' => 'Landing PMB', 'desc' => 'Lihat halaman publik', 'url' => '/', 'icon' => 'computer'],
            ] as $module)
                <a href="{{ url($module['url']) }}"
                   class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50 sm:p-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-polmind-blue shadow-sm sm:h-12 sm:w-12">
                        <x-icon :name="$module['icon']" class="h-5 w-5 sm:h-6 sm:w-6" />
                    </div>

                    <h3 class="mt-3 text-sm font-bold text-polmind-blue sm:mt-4">
                        {{ $module['label'] }}
                    </h3>

                    <p class="mt-1 text-xs leading-5 text-slate-600 sm:mt-2">
                        {{ $module['desc'] }}
                    </p>
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid gap-5 sm:gap-8 xl:grid-cols-3">

        {{-- Main Column --}}
        <div class="min-w-0 space-y-5 sm:space-y-8 xl:col-span-2">

            {{-- Funnel --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="border-b border-slate-200 pb-4 sm:pb-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        Funnel PMB
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Progres camaba dari registrasi awal sampai siap sinkron akademik.
                    </p>
                </div>

                <div class="mt-4 sm:mt-6">
                    @include('admin.partials.funnel', ['stages' => $funnel])
                </div>
            </div>

            {{-- Prodi Distribution --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-4 sm:pb-5 md:flex-row md:items-center">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">
                            Sebaran Program Studi
                        </h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Ringkasan pendaftar dan daftar ulang berdasarkan program studi.
                        </p>
                    </div>

                    <a href="{{ url('/admin/reports') }}"
                       class="shrink-0 rounded-lg border border-polmind-blue bg-white px-5 py-2.5 text-center text-sm font-semibold text-polmind-blue transition hover:bg-blue-50 sm:py-3">
                        Detail Laporan
                    </a>
                </div>

                <div class="mt-4 grid gap-3 sm:mt-6 sm:gap-5 md:grid-cols-3">
                    @foreach($programs as $program)
                        @php
                            $target = max($program->quota, 1);
                            $percent = round(($program->re_registered_count / $target) * 100);
                        @endphp

                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 sm:p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-base font-semibold text-slate-900">
                                        {{ $program->code }}
                                    </h3>
                                    <p class="mt-1 text-xs leading-5 text-slate-500">
                                        {{ $program->name }}
                                    </p>
                                </div>

                                <span class="shrink-0 rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-polmind-blue">
                                    {{ $program->re_registered_count }}/{{ $program->quota }}
                                </span>
                            </div>

                            <div class="mt-4 sm:mt-5">
                                <div class="flex justify-between text-xs font-semibold text-slate-600">
                                    <span>Pendaftar: {{ $program->registrants_count }}</span>
                                    <span>{{ $percent }}%</span>
                                </div>

                                <div class="mt-2 h-3 overflow-hidden rounded-full bg-white">
                                    <div class="h-full rounded-full bg-polmind-blue" style="width: {{ min($percent, 100) }}%"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Recent Activity --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-4 sm:pb-5 md:flex-row md:items-center">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">
                            Aktivitas Terbaru
                        </h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Log aktivitas PMB yang perlu dipantau admin.
                        </p>
                    </div>

                    <span class="self-start rounded-full bg-green-100 px-4 py-2 text-xs font-bold text-green-700 md:self-auto">
                        Real Database
                    </span>
                </div>

                <div class="mt-4 space-y-3 sm:mt-6 sm:space-y-5">
                    @forelse($latestPayments as $payment)
                        <a href="{{ url('/admin/payments') }}"
                        class="flex gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 transition hover:bg-blue-50 sm:gap-4 sm:p-5">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-polmind-blue shadow-sm sm:h-11 sm:w-11">
                                <x-icon name="card" class="h-5 w-5" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-col justify-between gap-1 sm:flex-row sm:items-start sm:gap-2">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-slate-900 sm:text-base">
                                            Pembayaran {{ $payment->applicant?->full_name ?? '-' }}
                                        </p>
                                        <p class="mt-0.5 break-words text-xs leading-5 text-slate-600 sm:mt-1 sm:text-sm sm:leading-6">
                                            {{ $payment->payment_number }} ·
                                            Rp{{ number_format($payment->amount, 0, ',', '.') }} ·
                                            {{ str_replace('_', ' ', $payment->status) }}
                                        </p>
                                    </div>

                                    <span class="shrink-0 text-xs font-semibold text-slate-500">
                                        {{ $payment->created_at?->diffForHumans() }}
                                    </span>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm font-semibold text-slate-500 sm:p-5">
                            Belum ada aktivitas pembayaran terbaru.
                        </div>
                    @endforelse

                    @forelse($latestDocuments->take(3) as $document)
                        <a href="{{ url('/admin/documents') }}"
                        class="flex gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 transition hover:bg-blue-50 sm:gap-4 sm:p-5">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-polmind-blue shadow-sm sm:h-11 sm:w-11">
                                <x-icon name="document" class="h-5 w-5" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-col justify-between gap-1 sm:flex-row sm:items-start sm:gap-2">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-slate-900 sm:text-base">
                                            Berkas {{ $document->documentType?->name ?? '-' }}
                                        </p>
                                        <p class="mt-0.5 break-words text-xs leading-5 text-slate-600 sm:mt-1 sm:text-sm sm:leading-6">
                                            {{ $document->applicant?->full_name ?? '-' }} ·
                                            {{ str_replace('_', ' ', $document->status) }}
                                        </p>
                                    </div>

                                    <span class="shrink-0 text-xs font-semibold text-slate-500">
                                        {{ $document->created_at?->diffForHumans() }}
                                    </span>
                                </div>
                            </div>
                        </a>
                    @empty
                    @endforelse
                </div>
            </div>

        </div>

        {{-- Side Column --}}
        <aside class="min-w-0 space-y-5 sm:space-y-6">

            {{-- Attention Needed --}}
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 shadow-sm sm:p-6">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-100 text-red-700 sm:h-12 sm:w-12">
                    <x-icon name="bell" class="h-5 w-5 sm:h-6 sm:w-6" />
                </div>

                <h3 class="mt-4 text-lg font-bold text-red-800 sm:mt-5">
                    Perlu Tindak Lanjut
                </h3>

                <p class="mt-2 text-sm leading-6 text-red-800 sm:mt-3">
                    Ada beberapa data yang perlu diproses agar flow PMB tidak tertahan.
                </p>

                <div class="mt-4 space-y-2 sm:mt-5 sm:space-y-3">
                    @foreach([
                        ['label' => 'Berkas menunggu', 'value' => $pendingDocuments, 'url' => '/admin/documents'],
                        ['label' => 'Pembayaran menunggu', 'value' => $pendingPayments, 'url' => '/admin/payments'],
                        ['label' => 'Siap sinkron SIAKAD', 'value' => $readySyncApplicants, 'url' => '/admin/integrations'],
                    ] as $item)
                        <a href="{{ url($item['url']) }}"
                           class="flex items-center justify-between gap-3 rounded-lg bg-white/70 px-4 py-3 transition hover:bg-white sm:py-4">
                            <span class="text-sm font-semibold text-red-800">{{ $item['label'] }}</span>
                            <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                                {{ $item['value'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Sync Status --}}
            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 shadow-sm sm:p-6">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-polmind-blue sm:h-12 sm:w-12">
                    <x-icon name="sync" class="h-5 w-5 sm:h-6 sm:w-6" />
                </div>

                <h3 class="mt-4 text-base font-semibold text-slate-900 sm:mt-5">
                    Status Integrasi
                </h3>

                <p class="mt-2 text-sm leading-6 text-slate-600 sm:mt-3">
                    Data daftar ulang valid akan disiapkan untuk sinkronisasi ke SIAKAD.
                </p>

                <div class="mt-4 grid gap-3 sm:mt-5">
                    <div class="rounded-lg bg-white p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Siap Sinkron
                        </p>
                        <p class="mt-1 text-2xl font-bold text-purple-700 sm:mt-2 sm:text-3xl">
                            {{ $readySyncApplicants }} Data
                        </p>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="rounded-lg bg-white p-3 text-center">
                            <p class="text-xs font-semibold text-slate-500">Proses</p>
                            <p class="mt-1 text-xl font-bold text-yellow-700">
                                {{ $processingSyncApplicants }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-white p-3 text-center">
                            <p class="text-xs font-semibold text-slate-500">Sukses</p>
                            <p class="mt-1 text-xl font-bold text-green-700">
                                {{ $syncedApplicants }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-white p-3 text-center">
                            <p class="text-xs font-semibold text-slate-500">Gagal</p>
                            <p class="mt-1 text-xl font-bold text-red-700">
                                {{ $failedSyncApplicants }}
                            </p>
                        </div>
                    </div>
                </div>

                <a href="{{ url('/admin/integrations') }}"
                   class="mt-4 inline-flex w-full justify-center rounded-lg bg-polmind-blue px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-polmind-blue-dark sm:mt-5 sm:py-3">
                    Buka Integrasi
                </a>
            </div>

            {{-- Rekap harian untuk grup WhatsApp --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6" x-data="{ copied: false }">
                <h2 class="text-base font-semibold text-slate-900">Laporan Singkat</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Rekap harian semua pendaftar yang sudah registrasi. Pertambahan dihitung dari
                    {{ $recapWindow[0]->translatedFormat('d/m/Y H.i') }} s.d. {{ $recapWindow[1]->translatedFormat('d/m/Y H.i') }} WIB.
                </p>

                <form action="{{ route('admin.dashboard') }}" method="GET" class="mt-4 grid grid-cols-2 gap-2">
                    <select name="rekap_gelombang" aria-label="Gelombang rekap" onchange="this.form.submit()"
                            class="min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-xs outline-none focus:border-polmind-blue">
                        <option value="semua" @selected(! $recapWave)>Semua gelombang</option>
                        @foreach($recapWaves as $wave)
                            <option value="{{ $wave->id }}" @selected($recapWave?->id === $wave->id)>{{ $wave->name }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="rekap_tanggal" aria-label="Tanggal rekap" value="{{ $recapDate->toDateString() }}" max="{{ now()->toDateString() }}"
                           onchange="this.form.submit()"
                           class="min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-xs outline-none focus:border-polmind-blue">
                </form>

                <pre class="mt-3 max-h-80 overflow-y-auto sm:max-h-96 whitespace-pre-wrap rounded-lg border border-slate-200 bg-slate-50 p-4 font-sans text-xs leading-5 text-slate-700">{{ $recapText }}</pre>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button"
                            @click="navigator.clipboard.writeText(@js($recapText)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                            class="rounded-lg border border-polmind-blue bg-white px-3 py-2.5 text-sm font-semibold leading-tight text-polmind-blue transition hover:bg-blue-50">
                        <span x-text="copied ? 'Tersalin' : 'Salin Teks'">Salin Teks</span>
                    </button>
                    <a href="https://wa.me/?text={{ rawurlencode($recapText) }}" target="_blank" rel="noopener"
                       class="flex items-center justify-center rounded-lg bg-green-600 px-3 py-2.5 text-center text-sm font-semibold leading-tight text-white transition hover:bg-green-700">
                        Kirim ke WhatsApp
                    </a>
                </div>
                <p class="mt-2 text-xs leading-5 text-slate-500">"Kirim ke WhatsApp" membuka WhatsApp untuk memilih grup tujuan.</p>
            </div>

        </aside>
    </div>

    {{-- Catatan Pengembangan: blok penutup selebar halaman --}}
    <footer class="overflow-hidden rounded-xl bg-polmind-blue-dark text-white shadow-sm">
        <div class="grid gap-4 p-5 sm:gap-6 sm:p-6 lg:grid-cols-3 lg:p-8">
            <div>
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-white/10 text-polmind-yellow">
                        <x-icon name="bookmark" class="h-5 w-5" />
                    </span>
                    <h3 class="text-base font-semibold">Catatan Pengembangan</h3>
                </div>
                <p class="mt-3 text-sm leading-6 text-blue-100">
                    Status fitur admin PMB Politeknik Mitra Industri.
                </p>
            </div>

            <ul class="grid gap-3 text-sm leading-6 text-blue-100 sm:grid-cols-2 lg:col-span-2">
                @foreach([
                    'Dashboard sudah menggunakan data real database.',
                    'Monitoring jalur pendaftaran sudah aktif.',
                    'Integrasi SIAKAD sudah masuk tahap simulasi workflow.',
                    'Laporan detail dan export CSV tersedia; PDF & XLSX menyusul.',
                ] as $note)
                    <li class="flex gap-2.5">
                        <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-polmind-yellow" />
                        <span>{{ $note }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="flex flex-col gap-1 border-t border-white/10 px-5 py-4 text-xs sm:px-6 text-blue-200 sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <span>&copy; {{ now()->year }} PMB Politeknik Mitra Industri &middot; Admin Panel</span>
            <span>Tahun PMB {{ $selectedPmbYear?->name ?? '-' }}</span>
        </div>
    </footer>

</div>
@endsection