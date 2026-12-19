@extends('layouts.admin')

@section('title', 'Dashboard Master & Sistem - PMB')
@section('page_title', 'Dashboard Master & Sistem')
@section('page_subtitle', 'Pusat Konfigurasi Master Data PMB, Pengelolaan Hak Akses Pengguna, dan Integrasi Sistem')

@section('content')
<div class="space-y-6">

    {{-- ========================================================================= --}}
    {{-- BARIS 1: STATUS RINGKASAN UTAMA SISTEM                                     --}}
    {{-- ========================================================================= --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

        {{-- 1. Tahun PMB Aktif --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Tahun PMB Aktif</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-polmind-blue">
                    <x-icon name="calendar" class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-3">
                <div class="text-xl font-black text-slate-900">
                    {{ $activePmbYear?->name ?? 'Belum Diatur' }}
                </div>
                <div class="mt-1 flex items-center gap-1.5 text-xs text-slate-500">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Tahun Akademik {{ $activePmbYear?->year ?? date('Y') }}</span>
                </div>
            </div>
            <div class="mt-3 border-t border-slate-100 pt-2.5">
                <a href="{{ route('admin.master-data.show', 'tahun-pmb') }}" class="text-[11px] font-bold text-polmind-blue hover:underline">
                    Kelola Periode &rarr;
                </a>
            </div>
        </div>

        {{-- 2. Gelombang Pendaftaran --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Gelombang Berjalan</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <x-icon name="chart" class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-3">
                @php
                    $openWave = $waves->first(fn($w) => $w->is_active ?? false) ?? $waves->first();
                @endphp
                <div class="text-xl font-black text-slate-900 truncate">
                    {{ $openWave?->name ?? 'Semua Ditutup' }}
                </div>
                <div class="mt-1 text-xs text-slate-500 truncate">
                    Total {{ $waves->count() }} gelombang terdaftar
                </div>
            </div>
            <div class="mt-3 border-t border-slate-100 pt-2.5">
                <a href="{{ route('admin.master-data.show', 'gelombang') }}" class="text-[11px] font-bold text-indigo-600 hover:underline">
                    Kelola Gelombang &rarr;
                </a>
            </div>
        </div>

        {{-- 3. Total Pengguna Sistem (5 Role) --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Pengguna Sistem</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <x-icon name="users" class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-3">
                <div class="text-xl font-black text-slate-900">
                    {{ $totalUsers }} Akun
                </div>
                <div class="mt-1 flex flex-wrap gap-1 text-[10px] text-slate-500 font-semibold">
                    <span class="rounded bg-slate-100 px-1 py-0.5">Admin: {{ $rolesCount['admin'] }}</span>
                    <span class="rounded bg-slate-100 px-1 py-0.5">Operator: {{ $rolesCount['operator'] }}</span>
                    <span class="rounded bg-slate-100 px-1 py-0.5">Ketua: {{ $rolesCount['ketua_spmb'] }}</span>
                    <span class="rounded bg-slate-100 px-1 py-0.5">PIC: {{ $rolesCount['pic_spmb'] }}</span>
                    <span class="rounded bg-slate-100 px-1 py-0.5">Keuangan: {{ $rolesCount['keuangan'] }}</span>
                </div>
            </div>
            <div class="mt-3 border-t border-slate-100 pt-2.5">
                <a href="{{ route('admin.users.index') }}" class="text-[11px] font-bold text-teal-600 hover:underline">
                    Kelola Akun & Hak Akses &rarr;
                </a>
            </div>
        </div>

        {{-- 4. Status Integrasi SIAKAD --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Integrasi SIAKAD</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <x-icon name="link" class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-3">
                <div class="text-xl font-black text-slate-900">
                    {{ $counts['siakad_synced'] }} Mahasiswa
                </div>
                <div class="mt-1 flex items-center gap-1.5 text-xs">
                    @if($hasSiakadToken)
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span class="font-semibold text-emerald-600">Token API Aktif</span>
                    @else
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        <span class="font-semibold text-amber-600">Token Belum Diatur</span>
                    @endif
                </div>
            </div>
            <div class="mt-3 border-t border-slate-100 pt-2.5 flex items-center justify-between">
                <a href="{{ route('admin.integrations.index') }}" class="text-[11px] font-bold text-emerald-600 hover:underline">
                    Monitoring &rarr;
                </a>
                <a href="{{ route('admin.integrations.api') }}" class="text-[11px] font-bold text-slate-500 hover:underline">
                    Token API
                </a>
            </div>
        </div>

    </div>

    {{-- ========================================================================= --}}
    {{-- BARIS 2: KATALOG MASTER DATA LENGKAP (12 Bagian Pengaturan PMB)           --}}
    {{-- ========================================================================= --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Katalog Konfigurasi Master Data</h2>
                <p class="text-xs text-slate-500 mt-0.5">Kelola seluruh parameter operasional, skema pendaftaran, dan tarif PMB</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">

            {{-- 1. Tahun PMB --}}
            <a href="{{ route('admin.master-data.show', 'tahun-pmb') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-100 text-polmind-blue transition group-hover:scale-110">
                        <x-icon name="calendar" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Tahun PMB</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Periode & Akademik</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-polmind-blue">
                    {{ $counts['pmb_years'] }} Periode &rarr;
                </div>
            </a>

            {{-- 2. Gelombang --}}
            <a href="{{ route('admin.master-data.show', 'gelombang') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 transition group-hover:scale-110">
                        <x-icon name="chart" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Gelombang</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Jadwal & Biaya Form</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-indigo-700">
                    {{ $counts['waves'] }} Gelombang &rarr;
                </div>
            </a>

            {{-- 3. Komponen Tes --}}
            <a href="{{ route('admin.master-data.show', 'komponen-tes') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-teal-100 text-teal-700 transition group-hover:scale-110">
                        <x-icon name="check" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Komponen Tes</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">CBT, Wawancara, dll</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-teal-700">
                    {{ $counts['tes'] }} Komponen &rarr;
                </div>
            </a>

            {{-- 4. Program Studi --}}
            <a href="{{ route('admin.master-data.show', 'prodi') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-purple-100 text-purple-700 transition group-hover:scale-110">
                        <x-icon name="cap" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Program Studi</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Jurusan & Kuota</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-purple-700">
                    {{ $counts['prodi'] }} Prodi &rarr;
                </div>
            </a>

            {{-- 5. Jalur Pendaftaran --}}
            <a href="{{ route('admin.master-data.show', 'jalur') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-100 text-amber-700 transition group-hover:scale-110">
                        <x-icon name="badge" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Jalur Masuk</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Reguler, Mitra, Prestasi</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-amber-700">
                    {{ $counts['jalur'] }} Jalur &rarr;
                </div>
            </a>

            {{-- 6. Jenis Kelas --}}
            <a href="{{ route('admin.master-data.show', 'kelas') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 transition group-hover:scale-110">
                        <x-icon name="users" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Jenis Kelas</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Reguler, Karyawan</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-emerald-700">
                    {{ $counts['kelas'] }} Skema &rarr;
                </div>
            </a>

            {{-- 7. Jenis Berkas --}}
            <a href="{{ route('admin.master-data.show', 'berkas') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-100 text-sky-700 transition group-hover:scale-110">
                        <x-icon name="document" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Persyaratan Berkas</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Wajib & Tambahan</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-sky-700">
                    {{ $counts['berkas'] }} Jenis &rarr;
                </div>
            </a>

            {{-- 8. Komponen Biaya --}}
            <a href="{{ route('admin.master-data.show', 'biaya') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-rose-100 text-rose-700 transition group-hover:scale-110">
                        <x-icon name="card" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Komponen Biaya</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">SPI, UKT, Formulir</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-rose-700">
                    Atur Tarif &rarr;
                </div>
            </a>

            {{-- 9. Penomoran --}}
            <a href="{{ route('admin.master-data.show', 'penomoran') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-200 text-slate-700 transition group-hover:scale-110">
                        <x-icon name="badge" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Penomoran</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Format NIM & Kwitansi</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-slate-700">
                    Pola Nomor &rarr;
                </div>
            </a>

            {{-- 10. Rekening Bank --}}
            <a href="{{ route('admin.payment-methods.index') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700 transition group-hover:scale-110">
                        <x-icon name="card" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Rekening Bank</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Tujuan Transfer</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-cyan-700">
                    {{ $counts['bank'] }} Akun Bank &rarr;
                </div>
            </a>

            {{-- 11. Sumber Informasi --}}
            <a href="{{ route('admin.information-sources.index') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-orange-100 text-orange-700 transition group-hover:scale-110">
                        <x-icon name="chat" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Sumber Info</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Medsos, Teman, dll</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-orange-700">
                    {{ $counts['sumber'] }} Sumber &rarr;
                </div>
            </a>

            {{-- 12. Brosur PMB --}}
            <a href="{{ route('admin.brochures.index') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-pink-100 text-pink-700 transition group-hover:scale-110">
                        <x-icon name="document" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Brosur PMB</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">File Promosi & Unduhan</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-pink-700">
                    {{ $counts['brosur'] }} Brosur &rarr;
                </div>
            </a>

            {{-- 13. Grup WhatsApp Camaba --}}
            <a href="{{ route('admin.master-data.show', 'grup-wa') }}"
               class="group flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition hover:border-polmind-blue hover:bg-blue-50/30 hover:shadow-xs">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 transition group-hover:scale-110">
                        <x-icon name="chat" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2.5 text-xs font-bold text-slate-800 group-hover:text-polmind-blue">Grup WhatsApp</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Link Gabung Camaba</p>
                </div>
                <div class="mt-3 text-[10px] font-bold text-emerald-700">
                    {{ $whatsappGroupVisible ? 'Tampil' : 'Disembunyikan' }} &rarr;
                </div>
            </a>

        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- BARIS 3: PUSAT KONTROL PENGGUNA, AUDIT TRAIL & LOG AKTIVITAS               --}}
    {{-- ========================================================================= --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- Log Aktivitas Terbaru --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                        <x-icon name="document" class="h-4 w-4" />
                    </span>
                    <h2 class="text-sm font-bold text-slate-900">Audit Trail Aktivitas Sistem Terbaru</h2>
                </div>
                <a href="{{ route('admin.activity-logs.index') }}" class="text-xs font-bold text-polmind-blue hover:underline">
                    Lihat Semua Log &rarr;
                </a>
            </div>

            <div class="divide-y divide-slate-100 text-xs">
                @forelse($recentLogs as $log)
                    <div class="py-2.5 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="font-bold text-slate-800">{{ $log->actor_name ?: 'Sistem' }}</span>
                            <span class="text-slate-500">melakukan</span>
                            <span class="inline-block rounded bg-slate-100 px-1.5 py-0.2 font-semibold text-slate-700">{{ $log->action }}</span>
                            @if($log->description)
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $log->description }}</p>
                            @endif
                        </div>
                        <span class="text-[11px] text-slate-400 whitespace-nowrap shrink-0">
                            {{ $log->created_at->diffForHumans() }}
                        </span>
                    </div>
                @empty
                    <p class="py-4 text-center text-xs text-slate-400">Belum ada catatan aktivitas sistem.</p>
                @endforelse
            </div>
        </div>

        {{-- Pintasan Cepat Akses & Pengawasan --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs flex flex-col justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 mb-3">Pintasan Keamanan</h2>
                <div class="space-y-2">
                    <a href="{{ route('admin.users.index') }}" class="flex items-center justify-between rounded-xl p-2.5 transition hover:bg-slate-50 border border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-polmind-blue">
                                <x-icon name="users" class="h-4 w-4" />
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-800">Kelola Pengguna</p>
                                <p class="text-[10px] text-slate-500">Atur hak akses 5 role akun</p>
                            </div>
                        </div>
                        <span class="text-xs text-slate-400">&rarr;</span>
                    </a>

                    <a href="{{ route('admin.integrations.api') }}" class="flex items-center justify-between rounded-xl p-2.5 transition hover:bg-slate-50 border border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <x-icon name="key" class="h-4 w-4" />
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-800">Token API SIAKAD</p>
                                <p class="text-[10px] text-slate-500">Generate & kelola token integrasi</p>
                            </div>
                        </div>
                        <span class="text-xs text-slate-400">&rarr;</span>
                    </a>

                    <a href="{{ route('admin.login-as.index') }}" class="flex items-center justify-between rounded-xl p-2.5 transition hover:bg-slate-50 border border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-50 text-purple-600">
                                <x-icon name="users" class="h-4 w-4" />
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-800">Login As Camaba</p>
                                <p class="text-[10px] text-slate-500">Simulasi akun calon mahasiswa</p>
                            </div>
                        </div>
                        <span class="text-xs text-slate-400">&rarr;</span>
                    </a>
                </div>
            </div>

            <div class="mt-4 border-t border-slate-100 pt-3">
                <a href="{{ route('admin.portal') }}" class="flex items-center justify-center gap-2 w-full rounded-xl bg-slate-100 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200 transition">
                    <span>&larr; Kembali ke Daftar Modul</span>
                </a>
            </div>
        </div>

    </div>

</div>
@endsection
