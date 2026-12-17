@extends('layouts.admin')

@section('title', 'Pusat Pos Tes Seleksi - PIC SPMB')
@section('page_title', 'Pusat Pos Tes Seleksi PMB')
@section('page_subtitle', 'Pilih salah satu pos tes seleksi di bawah ini untuk masuk ke menu penilaian sesuai tugas penguji.')

@section('actions')
    <form method="GET" action="{{ route('admin.pic.hub') }}" class="flex items-center gap-2">
        <label for="admission_wave_id" class="text-xs font-bold text-slate-500 whitespace-nowrap hidden sm:inline">Gelombang:</label>
        <select id="admission_wave_id" name="admission_wave_id" onchange="this.form.submit()"
                class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 shadow-xs focus:border-polmind-blue focus:ring-1 focus:ring-polmind-blue">
            @foreach($waves as $w)
                <option value="{{ $w->id }}" {{ (int)$selectedWaveId === (int)$w->id ? 'selected' : '' }}>
                    {{ $w->name }} {{ $w->is_active ? '(Aktif)' : '' }}
                </option>
            @endforeach
        </select>
        @if($batches->count() > 1)
            <select name="selection_batch_id" onchange="this.form.submit()" aria-label="Batch tes"
                    class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 shadow-xs focus:border-polmind-blue focus:ring-1 focus:ring-polmind-blue">
                <option value="all" @selected($selectedBatchId === null)>Semua batch</option>
                @foreach($batches as $batchOption)
                    <option value="{{ $batchOption->id }}" @selected($selectedBatchId === $batchOption->id)>{{ $batchOption->name }}</option>
                @endforeach
            </select>
        @endif
    </form>
@endsection

@section('content')
<div class="space-y-6">

    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-5 py-4 text-sm font-semibold text-green-700 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-green-600 hover:text-green-800">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-800">&times;</button>
        </div>
    @endif

    {{-- Banner Ringkasan Periode & Peserta --}}
    <div class="rounded-2xl border border-blue-200 bg-gradient-to-r from-blue-50 via-white to-blue-50/50 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-polmind-blue text-white shadow-md shadow-blue-500/20 shrink-0">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-base font-bold text-slate-800">Penilaian Seleksi Masuk &bull; {{ $wave?->name ?? 'Gelombang Seleksi' }}</h2>
                    <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-bold text-polmind-blue">
                        Tahun: {{ $pmbYear?->year ?? 'PMB' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Total Peserta Berkas & Pembayaran Valid: <strong class="text-slate-800 font-bold">{{ $totalApplicants }} Calon Mahasiswa</strong>.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-xl bg-white border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 shadow-xs">
                <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Role: {{ auth()->user()->role === 'admin' ? 'Admin PMB' : (auth()->user()->role === 'ketua_spmb' ? 'Ketua SPMB' : 'PIC SPMB') }}</span>
            </span>
        </div>
    </div>

    {{-- Grid 4 Pilihan Pos Tes --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">

        {{-- ----------------------------------------------------------------- --}}
        {{-- KARTU 1: TPA                                                      --}}
        {{-- ----------------------------------------------------------------- --}}
        <div class="rounded-2xl border border-indigo-200 bg-gradient-to-b from-indigo-50/50 via-white to-white p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2 mb-3">
                    <span class="rounded-full bg-indigo-100 px-2.5 py-1 text-[11px] font-black tracking-wider text-indigo-700 uppercase">
                        POS 01 &bull; TPA
                    </span>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-500/20">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                </div>

                <h3 class="text-lg font-black text-slate-800">Tes Potensi Akademik</h3>
                <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                    Input nilai ujian tertulis, status kelulusan passing grade TPA, dan catatan akademik calon mahasiswa.
                </p>

                {{-- Metrik Penilaian --}}
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-2.5 text-center">
                        <div class="text-[11px] font-bold text-indigo-600">Sudah Dinilai</div>
                        <div class="text-lg font-black text-indigo-950 mt-0.5">{{ $tpaStats['scored'] }} <span class="text-xs font-normal text-indigo-500">/ {{ $tpaStats['total'] }}</span></div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 text-center">
                        <div class="text-[11px] font-bold text-slate-500">Belum Dinilai</div>
                        <div class="text-lg font-black text-slate-700 mt-0.5">{{ $tpaStats['unscored'] }}</div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500 bg-slate-50 rounded-lg px-2.5 py-1.5 border border-slate-100">
                    <span>Rata-rata: <strong class="text-slate-800">{{ $tpaStats['avg'] }}</strong></span>
                    <span>Lulus: <strong class="text-emerald-700">{{ $tpaStats['lulus'] }}</strong> | Tidak: <strong class="text-red-700">{{ $tpaStats['tidak_lulus'] }}</strong></span>
                </div>

                {{-- Petugas PIC --}}
                <div class="mt-3 text-[11px] text-slate-500 flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="truncate">PIC: <strong class="text-slate-700">{{ !empty($tpaStats['pics']) ? implode(', ', $tpaStats['pics']) : 'Belum Ditentukan' }}</strong></span>
                </div>
            </div>

            <div class="mt-5 pt-3 border-t border-indigo-100">
                <a href="{{ route('admin.pic.index', array_filter(['component' => 'TPA', 'admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')])) }}"
                   class="w-full flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-indigo-600/20 hover:bg-indigo-700 transition">
                    <span>Buka Pos TPA</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- ----------------------------------------------------------------- --}}
        {{-- KARTU 2: MCU (Tes Kesehatan)                                      --}}
        {{-- ----------------------------------------------------------------- --}}
        <div class="rounded-2xl border border-emerald-200 bg-gradient-to-b from-emerald-50/50 via-white to-white p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2 mb-3">
                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-black tracking-wider text-emerald-800 uppercase">
                        POS 02 &bull; MCU
                    </span>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-md shadow-emerald-500/20">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                </div>

                <h3 class="text-lg font-black text-slate-800">Pemeriksaan Kesehatan</h3>
                <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                    Penetapan status medis calon mahasiswa (Fit, Fit with notes, Unfit) beserta rekam catatan kesehatan dokter.
                </p>

                {{-- Metrik Penilaian --}}
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-2.5 text-center">
                        <div class="text-[11px] font-bold text-emerald-700">Sudah Dinilai</div>
                        <div class="text-lg font-black text-emerald-950 mt-0.5">{{ $mcuStats['scored'] }} <span class="text-xs font-normal text-emerald-500">/ {{ $mcuStats['total'] }}</span></div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 text-center">
                        <div class="text-[11px] font-bold text-slate-500">Belum Dinilai</div>
                        <div class="text-lg font-black text-slate-700 mt-0.5">{{ $mcuStats['unscored'] }}</div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500 bg-slate-50 rounded-lg px-2.5 py-1.5 border border-slate-100">
                    <span>Fit: <strong class="text-emerald-700">{{ $mcuStats['fit'] }}</strong></span>
                    <span>Notes: <strong class="text-amber-700">{{ $mcuStats['fit_with_notes'] }}</strong></span>
                    <span>Unfit: <strong class="text-red-700">{{ $mcuStats['unfit'] }}</strong></span>
                </div>

                {{-- Petugas PIC --}}
                <div class="mt-3 text-[11px] text-slate-500 flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="truncate">PIC: <strong class="text-slate-700">{{ !empty($mcuStats['pics']) ? implode(', ', $mcuStats['pics']) : 'Belum Ditentukan' }}</strong></span>
                </div>
            </div>

            <div class="mt-5 pt-3 border-t border-emerald-100">
                <a href="{{ route('admin.pic.index', array_filter(['component' => 'MCU', 'admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')])) }}"
                   class="w-full flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-600/20 hover:bg-emerald-700 transition">
                    <span>Buka Pos MCU</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- ----------------------------------------------------------------- --}}
        {{-- KARTU 3: FISIK (Tes Fisik & Kesamaptaan)                           --}}
        {{-- ----------------------------------------------------------------- --}}
        <div class="rounded-2xl border border-amber-200 bg-gradient-to-b from-amber-50/50 via-white to-white p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2 mb-3">
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-black tracking-wider text-amber-900 uppercase">
                        POS 03 &bull; FISIK
                    </span>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-600 text-white shadow-md shadow-amber-500/20">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                </div>

                <h3 class="text-lg font-black text-slate-800">Tes Fisik &amp; Kesamaptaan</h3>
                <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                    Penilaian uji ketahanan fisik (lari 5 menit / putaran lapangan), lebih jarak, dan catatan kesamaptaan.
                </p>

                {{-- Metrik Penilaian --}}
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <div class="rounded-xl border border-amber-100 bg-amber-50/60 p-2.5 text-center">
                        <div class="text-[11px] font-bold text-amber-800">Sudah Dinilai</div>
                        <div class="text-lg font-black text-amber-950 mt-0.5">{{ $fisikStats['scored'] }} <span class="text-xs font-normal text-amber-600">/ {{ $fisikStats['total'] }}</span></div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 text-center">
                        <div class="text-[11px] font-bold text-slate-500">Belum Dinilai</div>
                        <div class="text-lg font-black text-slate-700 mt-0.5">{{ $fisikStats['unscored'] }}</div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500 bg-slate-50 rounded-lg px-2.5 py-1.5 border border-slate-100">
                    <span>Rata-rata Skor: <strong class="text-slate-800">{{ $fisikStats['avg_score'] }}</strong></span>
                    <span>Rata-rata Putaran: <strong class="text-amber-800">{{ $fisikStats['avg_laps'] }}</strong> lap</span>
                </div>

                {{-- Petugas PIC --}}
                <div class="mt-3 text-[11px] text-slate-500 flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="truncate">PIC: <strong class="text-slate-700">{{ !empty($fisikStats['pics']) ? implode(', ', $fisikStats['pics']) : 'Belum Ditentukan' }}</strong></span>
                </div>
            </div>

            <div class="mt-5 pt-3 border-t border-amber-100">
                <a href="{{ route('admin.pic.index', array_filter(['component' => 'FISIK', 'admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')])) }}"
                   class="w-full flex items-center justify-center gap-2 rounded-xl bg-amber-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-amber-600/20 hover:bg-amber-700 transition">
                    <span>Buka Pos Fisik</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- ----------------------------------------------------------------- --}}
        {{-- KARTU 4: WAWANCARA                                                --}}
        {{-- ----------------------------------------------------------------- --}}
        <div class="rounded-2xl border border-purple-200 bg-gradient-to-b from-purple-50/50 via-white to-white p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2 mb-3">
                    <span class="rounded-full bg-purple-100 px-2.5 py-1 text-[11px] font-black tracking-wider text-purple-700 uppercase">
                        POS 04 &bull; WAWANCARA
                    </span>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-600 text-white shadow-md shadow-purple-500/20">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z" />
                        </svg>
                    </div>
                </div>

                <h3 class="text-lg font-black text-slate-800">Tes Wawancara</h3>
                <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                    Live monitoring antrean paralel Ruang 1 &amp; 2, pemanggilan peserta, lembar penilaian dosen, dan nilai HR Industri.
                </p>

                {{-- Metrik Penilaian --}}
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <div class="rounded-xl border border-purple-100 bg-purple-50/60 p-2.5 text-center">
                        <div class="text-[11px] font-bold text-purple-700">Selesai</div>
                        <div class="text-lg font-black text-purple-950 mt-0.5">{{ $wawancaraStats['completed'] }} <span class="text-xs font-normal text-purple-500">/ {{ $wawancaraStats['total'] }}</span></div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 text-center">
                        <div class="text-[11px] font-bold text-slate-500">Menunggu</div>
                        <div class="text-lg font-black text-slate-700 mt-0.5">{{ $wawancaraStats['waiting'] }}</div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500 bg-slate-50 rounded-lg px-2.5 py-1.5 border border-slate-100">
                    <span>Sedang Berjalan: <strong class="text-purple-700">{{ $wawancaraStats['in_progress'] }}</strong></span>
                    <span>Monitoring: <strong class="text-slate-800">R1 &amp; R2</strong></span>
                </div>

                {{-- Petugas PIC --}}
                <div class="mt-3 text-[11px] text-slate-500 flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="truncate">PIC: <strong class="text-slate-700">{{ !empty($wawancaraStats['pics']) ? implode(', ', $wawancaraStats['pics']) : 'Dosen Penguji SPMB' }}</strong></span>
                </div>
            </div>

            <div class="mt-5 pt-3 border-t border-purple-100">
                <a href="{{ route('admin.pic.interview.index', array_filter(['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')])) }}"
                   class="w-full flex items-center justify-center gap-2 rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-purple-600/20 hover:bg-purple-700 transition">
                    <span>Buka Pos Wawancara</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>
        </div>

    </div>

    {{-- Info Card Tambahan / Petunjuk --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex items-start gap-4">
        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-polmind-blue shrink-0">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div class="text-xs text-slate-600 space-y-1">
            <p class="font-bold text-slate-800 text-sm">Hak Akses Penuh Pos Tes PMB</p>
            <p>
                Sebagai <strong class="text-slate-900">{{ auth()->user()->role === 'admin' ? 'Admin PMB' : 'Ketua SPMB' }}</strong>, Anda memiliki wewenang untuk membuka setiap pos tes di atas, melihat tampilan input yang sama persis seperti yang digunakan oleh PIC penguji, menginput/mengedit nilai langsung di tabel, serta mengunduh atau mengimpor berkas Excel penilaian.
            </p>
        </div>
    </div>

</div>
@endsection
