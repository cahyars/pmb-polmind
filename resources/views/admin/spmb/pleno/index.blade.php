@extends('layouts.admin')

@section('title', 'Rapat Pleno SPMB - Rekap Nilai Total')
@section('page_title', 'Rapat Pleno Kelulusan SPMB')
@section('page_subtitle', 'Rekapitulasi nilai keseluruhan tes (TPA, MCU, Fisik, Wawancara) untuk keputusan rapat pleno panitia.')

@section('content')
<div class="space-y-6" x-data="plenoManager()">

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

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ $errors->first() }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-800">&times;</button>
        </div>
    @endif

    {{-- Banner Informasi Internal SPMB --}}
    <div class="rounded-2xl border border-blue-200 bg-gradient-to-r from-blue-50/90 via-indigo-50/50 to-blue-50/90 p-4 sm:p-5 shadow-xs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-polmind-blue text-white shadow-xs">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-800">Arsip Internal Sidang Pleno Kelulusan SPMB</h2>
                        <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[10px] font-bold text-polmind-blue">
                            Khusus Ketua SPMB & Admin
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        Hasil keputusan dan rekomendasi program studi pada halaman ini disimpan sebagai <strong>arsip internal panitia</strong> dan <strong>BELUM otomatis dipublikasikan ke portal peserta (camaba)</strong>. Keputusan masih dapat disesuaikan selama sidang pleno berlangsung hingga nanti saat penetapan resmi dirilis.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.spmb.pleno.export', request()->all()) }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-emerald-300 bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-md hover:bg-emerald-700 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Ekspor Excel (Rekap Total)</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Bagian: sudah tes (diputuskan di pleno) dan belum tes --}}
    <nav class="flex gap-2" aria-label="Bagian pleno">
        @foreach(['sudah' => ['Sudah Tes', $stats['total']], 'belum' => ['Belum Tes Seleksi', $untestedCounts->sum()]] as $key => [$label, $count])
            <a href="{{ route('admin.spmb.pleno.index', array_filter(['bagian' => $key === 'belum' ? 'belum' : null, 'admission_wave_id' => $selectedWaveId, 'selection_batch_id' => $selectedBatchId])) }}"
               @if($section === $key) aria-current="page" @endif
               class="inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 text-xs font-bold transition {{ $section === $key ? 'border-polmind-blue bg-polmind-blue text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                {{ $label }}
                <span class="rounded-full px-2 py-0.5 text-[11px] {{ $section === $key ? 'bg-white/20' : ($key === 'belum' && $count ? 'bg-amber-100 text-amber-800' : 'bg-slate-100') }}">{{ $count }}</span>
            </a>
        @endforeach
    </nav>

    @if($section === 'belum')
        @include('admin.spmb.pleno.belum-tes')
    @else
    {{-- Stat Cards Pleno --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Sudah Tes</span>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-slate-900">{{ $stats['total'] }}</span>
                <span class="text-xs text-slate-400">Peserta</span>
            </div>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider block">Rekomendasi Lolos</span>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-emerald-600">{{ $stats['lolos'] }}</span>
                <span class="text-xs text-emerald-600 font-semibold">({{ $stats['total'] > 0 ? round(($stats['lolos'] / $stats['total']) * 100) : 0 }}%)</span>
            </div>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50/50 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-amber-700 uppercase tracking-wider block">Cadangan</span>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-amber-600">{{ $stats['cadangan'] }}</span>
                <span class="text-xs text-slate-400">Peserta</span>
            </div>
        </div>

        <div class="rounded-2xl border border-red-200 bg-red-50/50 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-red-700 uppercase tracking-wider block">Tidak Lolos</span>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-red-600">{{ $stats['tidak_lolos'] }}</span>
                <span class="text-xs text-slate-400">Peserta</span>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Belum Diputuskan</span>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-slate-700">{{ $stats['belum_diputuskan'] }}</span>
                <span class="text-xs text-slate-400">Perlu pleno</span>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <form action="{{ route('admin.spmb.pleno.index') }}" method="GET" class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:items-center flex-wrap">
                {{-- Gelombang --}}
                <div class="min-w-[160px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Gelombang</label>
                    <select name="admission_wave_id" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                        @foreach($waves as $w)
                            <option value="{{ $w->id }}" @selected($selectedWaveId == $w->id)>
                                Gelombang {{ $w->wave_number }} ({{ $w->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @include('admin.pic.partials.batch-filter')

                {{-- Kelompok Tes --}}
                <div class="min-w-[150px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Kelompok Tes</label>
                    <select name="selection_group_id" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                        <option value="">-- Semua Kelompok --</option>
                        @foreach($groups as $grp)
                            <option value="{{ $grp->id }}" @selected(request('selection_group_id') == $grp->id)>
                                {{ $grp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Program Studi --}}
                <div class="min-w-[150px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pilihan Prodi</label>
                    <select name="study_program_id" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                        <option value="">-- Semua Prodi --</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi->id }}" @selected(request('study_program_id') == $prodi->id)>
                                {{ $prodi->code }} - {{ $prodi->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Status Pleno --}}
                <div class="min-w-[150px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Keputusan Pleno</label>
                    <select name="pleno_status" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                        <option value="">-- Semua Status --</option>
                        <option value="belum_diputuskan" @selected(request('pleno_status') === 'belum_diputuskan')>Belum Diputuskan</option>
                        <option value="lolos" @selected(request('pleno_status') === 'lolos')>Lolos</option>
                        <option value="cadangan" @selected(request('pleno_status') === 'cadangan')>Cadangan</option>
                        <option value="tidak_lolos" @selected(request('pleno_status') === 'tidak_lolos')>Tidak Lolos</option>
                    </select>
                </div>

                {{-- Filter Khusus TPA (Nilai Rendah / Standar) --}}
                <div class="min-w-[160px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Filter Nilai TPA</label>
                    <select name="tpa_filter" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                        <option value="">-- Semua Nilai TPA --</option>
                        <option value="below_20" @selected(request('tpa_filter') === 'below_20')>TPA &lt; 20 (Nilai Kecil / Perhatian)</option>
                        <option value="above_20" @selected(request('tpa_filter') === 'above_20')>TPA &ge; 20 (Standar Lulus)</option>
                    </select>
                </div>

                {{-- Urutkan Data (Sort) --}}
                <div class="min-w-[180px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Urutkan Data</label>
                    <select name="sort_preset" @change="changeSortPreset($event.target.value)"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                        <option value="default" @selected(($currentSortPreset ?? 'default') === 'default')>Urutan Peserta (Default)</option>
                        <option value="tpa_asc" @selected(($currentSortPreset ?? '') === 'tpa_asc')>TPA Terendah (Kecil &rarr; Besar)</option>
                        <option value="tpa_desc" @selected(($currentSortPreset ?? '') === 'tpa_desc')>TPA Tertinggi (Besar &rarr; Kecil)</option>
                        <option value="fisik_asc" @selected(($currentSortPreset ?? '') === 'fisik_asc')>Fisik Terendah (Kecil &rarr; Besar)</option>
                        <option value="fisik_desc" @selected(($currentSortPreset ?? '') === 'fisik_desc')>Fisik Tertinggi (Besar &rarr; Kecil)</option>
                        <option value="wawancara_asc" @selected(($currentSortPreset ?? '') === 'wawancara_asc')>Wawancara Terendah (Kecil &rarr; Besar)</option>
                        <option value="wawancara_desc" @selected(($currentSortPreset ?? '') === 'wawancara_desc')>Wawancara Tertinggi (Besar &rarr; Kecil)</option>
                        <option value="mcu_asc" @selected(($currentSortPreset ?? '') === 'mcu_asc')>Hasil MCU (Fit &rarr; Unfit)</option>
                        <option value="name_asc" @selected(($currentSortPreset ?? '') === 'name_asc')>Nama Peserta (A &rarr; Z)</option>
                        <option value="name_desc" @selected(($currentSortPreset ?? '') === 'name_desc')>Nama Peserta (Z &rarr; A)</option>
                        <option value="number_asc" @selected(($currentSortPreset ?? '') === 'number_asc')>No. Peserta (Kecil &rarr; Besar)</option>
                    </select>
                </div>

                {{-- Pencarian --}}
                <div class="min-w-[180px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pencarian</label>
                    <div class="relative mt-1">
                        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari nama / no / sekolah..."
                               class="w-full rounded-xl border border-slate-300 bg-white pl-8 pr-3 py-2 text-xs font-medium text-slate-800 outline-none focus:border-polmind-blue">
                        <svg class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>

                <div class="pt-5 flex items-center gap-2">
                    <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-slate-700 transition">
                        Filter
                    </button>
                    @if(request()->anyFilled(['selection_group_id', 'study_program_id', 'pleno_status', 'tpa_filter', 'sort_preset', 'sort_by', 'keyword']))
                        <a href="{{ route('admin.spmb.pleno.index', array_filter(['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => $selectedBatchId])) }}"
                           class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" @click="saveAll()"
                        :disabled="isSavingAll"
                        class="inline-flex items-center gap-2 rounded-xl bg-polmind-blue px-4 py-2 text-xs font-bold text-white shadow-md hover:bg-blue-900 transition disabled:opacity-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span x-text="isSavingAll ? 'Menyimpan...' : 'Simpan Semua Keputusan'"></span>
                </button>
            </div>
        </form>
    </div>

    {{-- Form Batch Simpan & Fullscreen Container --}}
    @php
        $th = 'whitespace-nowrap border border-slate-300 px-3 py-2 text-xs font-bold';
        $td = 'whitespace-nowrap border border-slate-200 px-3 py-2 text-xs';
    @endphp

    <style>
        #pleno-fullscreen-box:fullscreen {
            background-color: #ffffff;
            padding: 1rem;
            width: 100vw;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        #pleno-fullscreen-box:-webkit-full-screen {
            background-color: #ffffff;
            padding: 1rem;
            width: 100vw;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
    </style>

    <form id="batchPlenoForm" action="{{ route('admin.spmb.pleno.update-batch') }}" method="POST">
        @csrf
        <div id="pleno-fullscreen-box"
             class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden transition-all"
             :class="{ 'fixed inset-0 z-50 rounded-none p-4 overflow-hidden bg-white flex flex-col h-screen w-screen': isFullscreen }">

            <div class="border-b border-slate-200 bg-white px-5 py-3 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5">
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">
                        Lembar Rekap Total Sidang Pleno
                    </h3>
                    <span class="rounded bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-polmind-blue">
                        Gelombang {{ $wave?->wave_number ?? 1 }}
                    </span>
                    <span id="pleno-counter-info" class="text-xs text-slate-500">
                        · Menampilkan {{ $applicants->total() }} peserta
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Tombol Layar Penuh (Fullscreen) --}}
                    <button type="button" @click="toggleFullscreen()"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:text-polmind-blue transition"
                            :title="isFullscreen ? 'Keluar Layar Penuh (ESC)' : 'Layar Penuh (Fullscreen)'">
                        <template x-if="!isFullscreen">
                            <div class="flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                                </svg>
                                <span>Fullscreen</span>
                            </div>
                        </template>
                        <template x-if="isFullscreen">
                            <div class="flex items-center gap-1.5 text-amber-700 font-bold">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Keluar Fullscreen</span>
                            </div>
                        </template>
                    </button>

                    {{-- Tombol Simpan Cepat Header --}}
                    <button type="button" @click="saveAll()"
                            :disabled="isSavingAll"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-polmind-blue px-3.5 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-blue-900 transition disabled:opacity-50">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                        </svg>
                        <span x-text="isSavingAll ? 'Menyimpan...' : 'Simpan Semua'"></span>
                    </button>
                </div>
            </div>

            <div id="pleno-table-scroll"
                 x-ref="tableScroll"
                 class="overflow-auto border-t border-slate-200 bg-white"
                 :class="isFullscreen ? 'flex-1 max-h-none' : 'max-h-[72vh]'">
                <table id="pleno-main-table"
                       class="min-w-full border-collapse text-left text-xs bg-white transition-opacity duration-150"
                       :class="{ 'opacity-50 pointer-events-none': isLoadingSort }">
                    <thead class="sticky top-0 z-10 text-slate-700 bg-slate-100 shadow-2xs">
                        <tr class="bg-slate-100">
                            <th rowspan="2" class="{{ $th }} bg-slate-100 text-slate-800 text-center w-10">No</th>
                            <th rowspan="2" class="border border-slate-300 bg-slate-100 text-slate-800 text-center px-1.5 py-1 text-xs font-bold w-14 max-w-[60px]">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'number', 'sort_direction' => request('sort_by') === 'number' && request('sort_direction') === 'asc' ? 'desc' : 'asc', 'sort_preset' => null]) }}"
                                   @click.prevent="loadSortAjax($el.href)"
                                   class="inline-flex flex-col items-center justify-center leading-tight hover:text-polmind-blue transition group"
                                   title="Klik untuk urutkan No. Peserta (tanpa reload)">
                                    <span>No.</span>
                                    <span class="inline-flex items-center gap-0.5">
                                        <span>Peserta</span>
                                        @if(request('sort_by') === 'number')
                                            <span class="text-polmind-blue text-[9px]">{{ request('sort_direction') === 'desc' ? '▼' : '▲' }}</span>
                                        @else
                                            <span class="text-slate-400 group-hover:text-slate-600 text-[8px]">↕</span>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th rowspan="2" class="{{ $th }} bg-slate-100 text-slate-800 min-w-[140px]">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'name', 'sort_direction' => request('sort_by') === 'name' && request('sort_direction') === 'asc' ? 'desc' : 'asc', 'sort_preset' => null]) }}"
                                   @click.prevent="loadSortAjax($el.href)"
                                   class="inline-flex items-center gap-1 hover:text-polmind-blue transition group"
                                   title="Klik untuk urutkan Nama (tanpa reload)">
                                    <span>Nama Lengkap</span>
                                    @if(request('sort_by') === 'name')
                                        <span class="text-polmind-blue">{{ request('sort_direction') === 'desc' ? '▼' : '▲' }}</span>
                                    @else
                                        <span class="text-slate-400 group-hover:text-slate-600 text-[10px]">↕</span>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" class="{{ $th }} bg-slate-100 text-slate-800 min-w-[120px] max-w-[160px]">Asal Sekolah</th>
                            <th rowspan="2" class="{{ $th }} bg-slate-100 text-slate-800 text-center">Prodi</th>
                            <th rowspan="2" class="{{ $th }} bg-slate-100 text-slate-800 text-center">Kelas</th>
                            <th colspan="4" class="{{ $th }} bg-blue-100/70 text-blue-950 font-extrabold text-center border-b border-slate-300">Hasil Tes</th>
                            <th colspan="2" class="{{ $th }} bg-amber-100/80 text-amber-950 font-bold text-center border-b border-slate-300">HASIL</th>
                            <th rowspan="2" class="{{ $th }} bg-amber-100/80 text-amber-950 font-bold min-w-[140px]">Catatan</th>
                            <th rowspan="2" class="{{ $th }} bg-slate-100 text-slate-800 text-center w-12">Aksi</th>
                        </tr>
                        <tr class="bg-blue-50/70">
                            {{-- TPA --}}
                            <th class="{{ $th }} bg-blue-50/70 text-slate-800 text-center">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'tpa', 'sort_direction' => request('sort_by') === 'tpa' && request('sort_direction') === 'asc' ? 'desc' : 'asc', 'sort_preset' => null]) }}"
                                   @click.prevent="loadSortAjax($el.href)"
                                   class="inline-flex items-center gap-1 hover:text-polmind-blue transition group"
                                   title="Klik untuk urutkan nilai TPA (tanpa reload)">
                                    <span>TPA</span>
                                    @if(request('sort_by') === 'tpa')
                                        <span class="text-polmind-blue font-bold">{{ request('sort_direction') === 'desc' ? '▼' : '▲' }}</span>
                                    @else
                                        <span class="text-slate-400 group-hover:text-slate-600 text-[9px]">↕</span>
                                    @endif
                                </a>
                            </th>
                            {{-- MCU --}}
                            <th class="{{ $th }} bg-blue-50/70 text-slate-800 text-center">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'mcu', 'sort_direction' => request('sort_by') === 'mcu' && request('sort_direction') === 'asc' ? 'desc' : 'asc', 'sort_preset' => null]) }}"
                                   @click.prevent="loadSortAjax($el.href)"
                                   class="inline-flex items-center gap-1 hover:text-polmind-blue transition group"
                                   title="Klik untuk urutkan hasil MCU (tanpa reload)">
                                    <span>MCU</span>
                                    @if(request('sort_by') === 'mcu')
                                        <span class="text-polmind-blue font-bold">{{ request('sort_direction') === 'desc' ? '▼' : '▲' }}</span>
                                    @else
                                        <span class="text-slate-400 group-hover:text-slate-600 text-[9px]">↕</span>
                                    @endif
                                </a>
                            </th>
                            {{-- FISIK --}}
                            <th class="{{ $th }} bg-blue-50/70 text-slate-800 text-center">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'fisik', 'sort_direction' => request('sort_by') === 'fisik' && request('sort_direction') === 'asc' ? 'desc' : 'asc', 'sort_preset' => null]) }}"
                                   @click.prevent="loadSortAjax($el.href)"
                                   class="inline-flex items-center gap-1 hover:text-polmind-blue transition group"
                                   title="Klik untuk urutkan nilai Fisik (tanpa reload)">
                                    <span>FISIK</span>
                                    @if(request('sort_by') === 'fisik')
                                        <span class="text-polmind-blue font-bold">{{ request('sort_direction') === 'desc' ? '▼' : '▲' }}</span>
                                    @else
                                        <span class="text-slate-400 group-hover:text-slate-600 text-[9px]">↕</span>
                                    @endif
                                </a>
                            </th>
                            {{-- WAWANCARA --}}
                            <th class="{{ $th }} bg-blue-50/70 text-slate-800 text-center">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'wawancara', 'sort_direction' => request('sort_by') === 'wawancara' && request('sort_direction') === 'asc' ? 'desc' : 'asc', 'sort_preset' => null]) }}"
                                   @click.prevent="loadSortAjax($el.href)"
                                   class="inline-flex items-center gap-1 hover:text-polmind-blue transition group"
                                   title="Klik untuk urutkan nilai Wawancara (tanpa reload)">
                                    <span>WAWANCARA</span>
                                    @if(request('sort_by') === 'wawancara')
                                        <span class="text-polmind-blue font-bold">{{ request('sort_direction') === 'desc' ? '▼' : '▲' }}</span>
                                    @else
                                        <span class="text-slate-400 group-hover:text-slate-600 text-[9px]">↕</span>
                                    @endif
                                </a>
                            </th>
                            {{-- HASIL Sub-kolom: Kelulusan & Prodi --}}
                            <th class="{{ $th }} bg-amber-50 text-amber-950 font-bold text-center w-28 min-w-[105px]">Kelulusan</th>
                            <th class="{{ $th }} bg-amber-50 text-amber-950 font-bold text-center w-20 min-w-[75px]">Prodi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($applicants as $index => $app)
                            @php
                                $selection = $app->selection;
                                $scores = $selection?->scores ?? collect();

                                $tpaScore = $scores->firstWhere('component.code', 'TPA');
                                $mcuScore = $scores->firstWhere('component.code', 'MCU');
                                $fisikScore = $scores->firstWhere('component.code', 'FISIK');
                                $wawancaraScore = $scores->firstWhere('component.code', 'WAWANCARA');

                                // TPA (hanya angka)
                                $tpaVal = null;
                                if ($tpaScore) {
                                    $tpaVal = $tpaScore->score !== null ? round((float) $tpaScore->score, 2) : ($tpaScore->raw_score !== null ? round(((float) $tpaScore->raw_score / 45) * 100, 2) : null);
                                }

                                // MCU
                                $mcuRes = $mcuScore?->result_text;

                                // Fisik (cukup scorenya saja)
                                $fisikScoreVal = $fisikScore?->score;
                                $fisikNotes = $fisikScore?->notes;

                                // Wawancara (Skala 1-100)
                                $wawancaraVal = null;
                                if ($app->interview?->final_percentage !== null) {
                                    $wawancaraVal = round((float) $app->interview->final_percentage, 2);
                                } elseif ($wawancaraScore?->score !== null) {
                                    $wawancaraVal = round((float) $wawancaraScore->score, 2);
                                } elseif ($app->interview?->actual_score !== null) {
                                    $wawancaraVal = round(((float) $app->interview->actual_score / 30) * 100, 2);
                                }

                                $currentStatus = $selection?->pleno_status;
                                $currentProdiId = $selection?->pleno_study_program_id ?: ($app->study_program_id);
                                $currentNotes = $selection?->pleno_notes;

                                // Kelas dipendekkan (misal Reguler A -> Reg A)
                                $kelasLabel = $app->classType ? trim(str_ireplace('reguler', 'Reg', $app->classType->name)) : '-';

                                // Jalur Pendaftaran & Dokumen Sertifikat
                                $isPrestasi = strcasecmp((string)$app->registration_path, 'prestasi') === 0;
                                $sertifikatDoc = $app->documents->first(fn ($d) => strcasecmp((string)($d->documentType?->code ?? ''), 'SERTIFIKAT') === 0 && !empty($d->file_path));

                                // Notulensi Wawancara List
                                $careerLabel = $app->interview?->career_interest ? (\App\Models\SelectionInterview::CAREER_INTERESTS[$app->interview->career_interest] ?? $app->interview->career_interest) : '-';
                                $interviewNotesList = [];
                                if ($app->interview) {
                                    if ($app->interview->general_notes) {
                                        $interviewNotesList[] = ['label' => 'Catatan Umum / Notulensi', 'content' => $app->interview->general_notes];
                                    }
                                    if ($app->interview->strengths_notes) {
                                        $interviewNotesList[] = ['label' => 'Kelebihan / Potensi Diri', 'content' => $app->interview->strengths_notes];
                                    }
                                    if ($app->interview->weaknesses_notes) {
                                        $interviewNotesList[] = ['label' => 'Kekurangan / Hal yang Perlu Diperhatikan', 'content' => $app->interview->weaknesses_notes];
                                    }
                                    if ($app->interview->introduction_notes) {
                                        $interviewNotesList[] = ['label' => 'Perkenalan & Latar Belakang', 'content' => $app->interview->introduction_notes];
                                    }
                                    if ($app->interview->failure_notes) {
                                        $interviewNotesList[] = ['label' => 'Respon Terhadap Kegagalan / Tantangan', 'content' => $app->interview->failure_notes];
                                    }
                                    if ($app->interview->project_notes) {
                                        $interviewNotesList[] = ['label' => 'Pengalaman Praktik / Proyek', 'content' => $app->interview->project_notes];
                                    }
                                    if ($app->interview->industry_notes) {
                                        $interviewNotesList[] = ['label' => 'Pemahaman Budaya Industri', 'content' => $app->interview->industry_notes];
                                    }
                                }
                                if ($wawancaraScore?->notes && !in_array($wawancaraScore->notes, array_column($interviewNotesList, 'content'))) {
                                    $interviewNotesList[] = ['label' => 'Catatan Tambahan Skor', 'content' => $wawancaraScore->notes];
                                }
                            @endphp
                            <tr id="row-app-{{ $app->id }}" class="bg-white hover:bg-blue-50/40 transition">
                                <input type="hidden" name="decisions[{{ $index }}][applicant_id]" value="{{ $app->id }}">

                                {{-- 1. No --}}
                                <td class="{{ $td }} text-center text-slate-500 font-mono">
                                    {{ $applicants->firstItem() + $index }}
                                </td>

                                {{-- 2. No. Peserta --}}
                                <td class="border border-slate-200 bg-white px-1 py-1.5 text-center w-14 max-w-[60px]">
                                    <span class="font-mono text-xs font-bold text-polmind-blue tracking-tight">
                                        {{ $app->selection_number ?: ($app->registration_number ?? '-') }}
                                    </span>
                                </td>

                                {{-- 3. Nama Lengkap (tanpa nama kelompok) --}}
                                <td class="{{ $td }}">
                                    <span class="font-bold text-polmind-blue uppercase tracking-tight">
                                        {{ $app->full_name }}
                                    </span>
                                </td>

                                {{-- 4. Asal Sekolah --}}
                                <td class="{{ $td }} text-slate-700">
                                    <span class="truncate block max-w-[180px]" title="{{ $app->education?->school_name ?? '-' }}">
                                        {{ $app->education?->school_name ?: '-' }}
                                    </span>
                                </td>

                                {{-- 5. Prodi --}}
                                <td class="{{ $td }} text-center text-slate-700">
                                    <span class="font-bold text-slate-800">{{ $app->studyProgram?->code ?? '-' }}</span>
                                    @if($app->secondStudyProgram)
                                        <span class="text-[10px] text-slate-400 block mt-0.5">Pil 2: {{ $app->secondStudyProgram->code }}</span>
                                    @endif
                                </td>

                                {{-- 6. Kelas (Reg A / Reg B) & Info Jalur --}}
                                <td class="{{ $td }} text-center">
                                    <div class="font-medium text-slate-700 leading-tight">
                                        {{ $kelasLabel }}
                                    </div>
                                    @if($isPrestasi)
                                        <button type="button"
                                                @click="openCertificateModal(@js([
                                                    'name' => $app->full_name,
                                                    'number' => $app->selection_number ?: ($app->registration_number ?? '-'),
                                                    'level' => $app->achievementLevel?->name ?? null,
                                                    'hasFile' => (bool) $sertifikatDoc,
                                                    'fileUrl' => $sertifikatDoc ? route('admin.documents.file', $sertifikatDoc) : null,
                                                    'fileName' => $sertifikatDoc?->file_name ?? 'Sertifikat Prestasi',
                                                    'fileExt' => strtolower($sertifikatDoc?->file_extension ?: pathinfo($sertifikatDoc?->file_path ?? '', PATHINFO_EXTENSION))
                                                ]))"
                                                class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded text-[10px] font-bold text-amber-800 bg-amber-50 hover:bg-amber-100 hover:text-amber-900 border border-amber-200/80 transition cursor-pointer shadow-2xs group active:scale-95"
                                                title="Jalur Prestasi - Klik untuk melihat sertifikat">
                                            <svg class="w-3 h-3 text-amber-600 group-hover:scale-110 transition shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            <span>Prestasi</span>
                                        </button>
                                    @else
                                        <span class="block mt-0.5 text-[10px] text-slate-400 font-normal leading-tight">
                                            {{ $app->registration_path_label }}
                                        </span>
                                    @endif
                                </td>

                                {{-- 7. TPA (Nilai < 20 full kotak warna kuning) --}}
                                <td class="{{ $td }} text-center {{ ($tpaVal !== null && $tpaVal < 20) ? 'bg-yellow-100 text-yellow-900 font-bold' : '' }}"
                                    @if($tpaVal !== null && $tpaVal < 20) title="Nilai TPA di bawah 20 (Perlu Perhatian)" @endif>
                                    @if($tpaVal !== null)
                                        <span class="font-mono text-xs {{ $tpaVal < 20 ? 'text-yellow-900 font-extrabold' : 'font-bold text-slate-800' }}">
                                            {{ number_format($tpaVal, 2) }}
                                        </span>
                                    @else
                                        <span class="text-slate-300 italic">-</span>
                                    @endif
                                </td>

                                {{-- 8. MCU (Fit dibuat kapital FIT tanpa warna/bold, Klik untuk popup catatan/keterangan) --}}
                                <td class="{{ $td }} text-center">
                                    @if(strcasecmp((string)$mcuRes, 'Fit') === 0)
                                        <button type="button"
                                                @click="openMcuModal(@js([
                                                    'name' => $app->full_name,
                                                    'number' => $app->selection_number ?: ($app->registration_number ?? '-'),
                                                    'result' => 'FIT',
                                                    'notes' => $mcuScore?->notes ?? ''
                                                ]))"
                                                class="cursor-pointer text-xs font-normal text-slate-800 hover:underline transition"
                                                title="Klik untuk melihat detail MCU">
                                            FIT
                                        </button>
                                    @elseif($mcuRes)
                                        <button type="button"
                                                @click="openMcuModal(@js([
                                                    'name' => $app->full_name,
                                                    'number' => $app->selection_number ?: ($app->registration_number ?? '-'),
                                                    'result' => $mcuRes,
                                                    'notes' => $mcuScore?->notes ?? ''
                                                ]))"
                                                class="group inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-bold cursor-pointer transition hover:scale-105 active:scale-95 shadow-2xs {{ strcasecmp((string)$mcuRes, 'Fit with notes') === 0 ? 'bg-amber-100 text-amber-800 hover:bg-amber-200 ring-1 ring-amber-300' : (strcasecmp((string)$mcuRes, 'Unfit') === 0 ? 'bg-red-100 text-red-800 hover:bg-red-200' : 'bg-slate-100 text-slate-700 hover:bg-slate-200') }}"
                                                title="Klik untuk melihat catatan / keterangan hasil MCU">
                                            <span>{{ $mcuRes }}</span>
                                            @if($mcuScore?->notes)
                                                <span class="inline-block h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse" title="Ada catatan khusus dokter"></span>
                                            @endif
                                        </button>
                                    @else
                                        <span class="text-slate-300 italic">-</span>
                                    @endif
                                </td>

                                {{-- 9. FISIK (score saja) --}}
                                <td class="{{ $td }} text-center font-mono font-bold text-slate-800">
                                    @if($fisikScoreVal !== null)
                                        {{ is_numeric($fisikScoreVal) ? number_format((float)$fisikScoreVal, 2) : $fisikScoreVal }}
                                    @elseif($fisikNotes)
                                        <span class="text-slate-400 text-[10px] italic font-normal" title="{{ $fisikNotes }}">{{ Str::limit($fisikNotes, 15) }}</span>
                                    @else
                                        <span class="text-slate-300 italic font-normal">-</span>
                                    @endif
                                </td>

                                {{-- 10. WAWANCARA (skala 1-100 warna hitam, Klik untuk popup catatan notulensi) --}}
                                <td class="{{ $td }} text-center font-mono">
                                    @if($wawancaraVal !== null)
                                        <button type="button"
                                                @click="openInterviewModal(@js([
                                                    'name' => $app->full_name,
                                                    'number' => $app->selection_number ?: ($app->registration_number ?? '-'),
                                                    'score' => number_format($wawancaraVal, 2),
                                                    'interviewer' => $app->interview?->interviewer_dosen_name ?: ($app->interview?->interviewer_1_name ?? '-'),
                                                    'recommendedProdi' => $app->interview?->recommendedStudyProgram?->name ?? ($app->interview?->recommendedStudyProgram?->code ?? '-'),
                                                    'careerInterest' => $careerLabel,
                                                    'details' => $interviewNotesList
                                                ]))"
                                                class="group inline-flex items-center justify-center font-mono font-bold text-xs text-slate-900 hover:text-black hover:underline cursor-pointer transition active:scale-95"
                                                title="Klik untuk melihat catatan notulensi wawancara">
                                            <span>{{ number_format($wawancaraVal, 2) }}</span>
                                        </button>
                                    @else
                                        <span class="text-slate-300 italic font-normal">-</span>
                                    @endif
                                </td>

                                {{-- 11. HASIL: Kelulusan (warna instan reaktif: lolos > hijau, cadangan > kuning, tidak lolos > merah) --}}
                                <td class="border border-slate-200 bg-white px-1.5 py-1.5 w-28 min-w-[105px]"
                                    x-data="{ currentStatus: '{{ $currentStatus ?? '' }}' }">
                                    <select name="decisions[{{ $index }}][pleno_status]"
                                            id="status-{{ $app->id }}"
                                            x-model="currentStatus"
                                            class="w-full block rounded-lg px-2 py-1.5 text-xs outline-none transition shadow-2xs border cursor-pointer"
                                            :class="{
                                                'bg-emerald-100 text-emerald-900 border-emerald-400 font-bold': currentStatus === 'lolos',
                                                'bg-amber-100 text-amber-900 border-amber-400 font-bold': currentStatus === 'cadangan',
                                                'bg-red-100 text-red-900 border-red-400 font-bold': currentStatus === 'tidak_lolos',
                                                'bg-white text-slate-700 border-slate-300 font-medium': !currentStatus || !['lolos', 'cadangan', 'tidak_lolos'].includes(currentStatus)
                                            }">
                                        <option value="" @selected(empty($currentStatus)) class="bg-white text-slate-700 font-medium">-- Putusan --</option>
                                        <option value="lolos" @selected($currentStatus === 'lolos') class="bg-white text-emerald-800 font-bold">Lolos</option>
                                        <option value="cadangan" @selected($currentStatus === 'cadangan') class="bg-white text-amber-800 font-bold">Cadangan</option>
                                        <option value="tidak_lolos" @selected($currentStatus === 'tidak_lolos') class="bg-white text-red-800 font-bold">Tidak Lolos</option>
                                    </select>
                                </td>

                                {{-- 12. HASIL: Prodi Diterima --}}
                                <td class="border border-slate-200 bg-white px-1.5 py-1.5 w-20 min-w-[75px]">
                                    <select name="decisions[{{ $index }}][pleno_study_program_id]"
                                            id="prodi-{{ $app->id }}"
                                            class="w-full block rounded-lg border border-slate-200 bg-slate-50 px-1.5 py-1.5 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue transition">
                                        @foreach($studyPrograms as $prodi)
                                            <option value="{{ $prodi->id }}" @selected($currentProdiId == $prodi->id)>
                                                {{ $prodi->code }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>

                                {{-- 13. Catatan (Hanya inputan) --}}
                                <td class="border border-slate-200 bg-white px-2 py-1.5 min-w-[140px]">
                                    <input type="text"
                                           name="decisions[{{ $index }}][pleno_notes]"
                                           id="notes-{{ $app->id }}"
                                           value="{{ $currentNotes }}"
                                           placeholder="Catatan..."
                                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-800 outline-none focus:border-polmind-blue shadow-2xs">
                                </td>

                                {{-- 14. Aksi Simpan Baris --}}
                                <td class="border border-slate-200 bg-white px-2 py-2 text-center w-12 whitespace-nowrap">
                                    <button type="button"
                                            @click="saveRow({{ $selection?->id ?? 'null' }}, {{ $app->id }})"
                                            id="btn-save-{{ $app->id }}"
                                            title="Simpan baris ini"
                                            class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-slate-100 text-slate-700 hover:bg-polmind-blue hover:text-white transition shadow-2xs">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="py-12 text-center text-slate-400 italic bg-white">
                                    Belum ada peserta yang sudah tes dan cocok dengan filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Pagination & Batch Submit --}}
            <div class="border-t border-slate-200 bg-white px-5 py-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between shrink-0">
                <div id="pleno-pagination-container" @click="handlePaginationClick($event)">
                    {{ $applicants->links() }}
                </div>

                <div class="flex items-center gap-3">
                    <button type="button" @click="saveAll()"
                            :disabled="isSavingAll"
                            class="inline-flex items-center gap-2 rounded-xl bg-polmind-blue px-5 py-2.5 text-xs font-bold text-white shadow-md hover:bg-blue-900 transition disabled:opacity-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                        </svg>
                        <span x-text="isSavingAll ? 'Menyimpan Perubahan...' : 'Simpan Semua Keputusan di Halaman Ini'"></span>
                    </button>
                </div>
            </div>

            {{-- MODAL POPUP DETAIL CATATAN (MCU & NOTULENSI WAWANCARA) --}}
            <div x-show="modalDetail.open"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">

                <div @click.outside="closeDetailModal()"
                     x-show="modalDetail.open"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="w-full rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[85vh] transition-all"
                     :class="modalDetail.type === 'sertifikat' ? 'max-w-3xl' : 'max-w-lg'">

                    {{-- Header Modal --}}
                    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3 bg-slate-50/80 shrink-0">
                        <div class="flex items-center gap-3">
                            <template x-if="modalDetail.type === 'mcu'">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 shadow-2xs">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-3-3v6m-7 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            </template>
                            <template x-if="modalDetail.type === 'wawancara'">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 shadow-2xs">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                    </svg>
                                </div>
                            </template>
                            <template x-if="modalDetail.type === 'sertifikat'">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700 shadow-2xs">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                            </template>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800" x-text="modalDetail.title"></h3>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="font-mono text-xs font-bold text-polmind-blue" x-text="modalDetail.applicantNumber"></span>
                                    <span class="text-xs text-slate-400">·</span>
                                    <span class="text-xs font-semibold text-slate-700 uppercase" x-text="modalDetail.applicantName"></span>
                                </div>
                            </div>
                        </div>

                        <button type="button" @click="closeDetailModal()"
                                class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200 hover:text-slate-600 transition">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    {{-- Body Modal --}}
                    <div class="p-5 overflow-y-auto space-y-4 text-xs">
                        {{-- Bagian MCU --}}
                        <template x-if="modalDetail.type === 'mcu'">
                            <div class="space-y-4">
                                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                                    <span class="font-bold text-slate-600">Hasil / Status Kelayakan Medis:</span>
                                    <span :class="modalDetail.badgeClass" class="px-2.5 py-1 rounded-lg text-xs font-bold shadow-2xs" x-text="modalDetail.badgeText"></span>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                                        Keterangan & Catatan Medis Dokter:
                                    </label>
                                    <div class="rounded-xl bg-amber-50/60 border border-amber-200/80 p-3.5 text-slate-800 leading-relaxed font-medium whitespace-pre-wrap"
                                         x-text="modalDetail.notes">
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- Bagian Wawancara (Fokus Notulensi Wawancara) --}}
                        <template x-if="modalDetail.type === 'wawancara'">
                            <div class="space-y-3.5">
                                {{-- Skor & Rekomendasi Prodi Ringkas --}}
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div class="p-2.5 rounded-xl bg-indigo-50/60 border border-indigo-100">
                                        <span class="block text-[10px] font-bold text-indigo-700 uppercase">Nilai Wawancara (1-100)</span>
                                        <span class="text-base font-extrabold font-mono text-indigo-900 mt-0.5 block" x-text="modalDetail.badgeText"></span>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                                        <span class="block text-[10px] font-bold text-slate-500 uppercase">Saran / Rekomendasi Prodi</span>
                                        <span class="text-xs font-bold text-slate-800 mt-1 block" x-text="modalDetail.recommendedProdi || '-'"></span>
                                    </div>
                                </div>

                                {{-- Notulensi Wawancara --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">
                                        Catatan Notulensi Wawancara:
                                    </label>
                                    
                                    <template x-if="modalDetail.details && modalDetail.details.length > 0">
                                        <div class="space-y-2.5">
                                            <template x-for="(item, idx) in modalDetail.details" :key="idx">
                                                <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-2xs">
                                                    <div class="font-bold text-[11px] text-polmind-blue mb-1" x-text="item.label"></div>
                                                    <div class="text-xs text-slate-700 leading-relaxed whitespace-pre-wrap" x-text="item.content"></div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="!modalDetail.details || modalDetail.details.length === 0">
                                        <div class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-slate-400 italic">
                                            Belum ada catatan notulensi wawancara yang tersimpan untuk peserta ini.
                                        </div>
                                    </template>
                                </div>

                                {{-- Meta Pewawancara & Minat Karir --}}
                                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between text-[11px] text-slate-500">
                                    <span>Pewawancara: <strong class="text-slate-700" x-text="modalDetail.interviewer"></strong></span>
                                    <span x-show="modalDetail.careerInterest && modalDetail.careerInterest !== '-'">Minat Karir: <strong class="text-slate-700" x-text="modalDetail.careerInterest"></strong></span>
                                </div>
                            </div>
                        </template>

                        {{-- Bagian Sertifikat Prestasi --}}
                        <template x-if="modalDetail.type === 'sertifikat'">
                            <div class="space-y-4">
                                {{-- Info Jalur & Tingkat Prestasi --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-amber-50/80 border border-amber-200/80">
                                    <div>
                                        <span class="text-[10px] font-bold text-amber-800 uppercase block">Jalur Pendaftaran</span>
                                        <span class="text-xs font-extrabold text-amber-950">Jalur Prestasi</span>
                                    </div>
                                    <div x-show="modalDetail.level">
                                        <span class="text-[10px] font-bold text-amber-800 uppercase block sm:text-right">Tingkat Prestasi</span>
                                        <span class="text-xs font-bold text-amber-950" x-text="modalDetail.level"></span>
                                    </div>
                                </div>

                                {{-- Jika ada berkas sertifikat --}}
                                <template x-if="modalDetail.hasFile">
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                                            <div class="min-w-0">
                                                <span class="text-[10px] font-bold text-slate-400 uppercase block">Nama Berkas</span>
                                                <span class="text-xs font-bold text-slate-800 truncate block" x-text="modalDetail.fileName"></span>
                                            </div>
                                            <a :href="modalDetail.fileUrl" target="_blank"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-polmind-blue text-white text-xs font-semibold hover:bg-blue-700 transition shrink-0 shadow-2xs">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                                </svg>
                                                <span>Buka / Unduh Berkas</span>
                                            </a>
                                        </div>

                                        {{-- Preview jika PDF --}}
                                        <template x-if="modalDetail.fileExt === 'pdf'">
                                            <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-100 h-96 sm:h-[480px]">
                                                <iframe :src="modalDetail.fileUrl" class="w-full h-full border-0"></iframe>
                                            </div>
                                        </template>

                                        {{-- Preview jika Gambar --}}
                                        <template x-if="['jpg', 'jpeg', 'png', 'webp'].includes(modalDetail.fileExt)">
                                            <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-900/5 flex items-center justify-center p-2 max-h-[480px]">
                                                <img :src="modalDetail.fileUrl" alt="Sertifikat Prestasi" class="max-h-[460px] w-auto max-w-full rounded-lg object-contain shadow-xs">
                                            </div>
                                        </template>

                                        {{-- Preview jika format lain --}}
                                        <template x-if="modalDetail.fileExt && modalDetail.fileExt !== 'pdf' && !['jpg', 'jpeg', 'png', 'webp'].includes(modalDetail.fileExt)">
                                            <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center bg-slate-50">
                                                <p class="text-xs text-slate-600 mb-3">Format berkas (<span x-text="modalDetail.fileExt"></span>) tidak dapat dipratinjau langsung di browser.</p>
                                                <a :href="modalDetail.fileUrl" target="_blank"
                                                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-polmind-blue text-white text-xs font-bold hover:bg-blue-700 transition">
                                                    Unduh Dokumen Sertifikat
                                                </a>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- Jika TIDAK ada berkas sertifikat --}}
                                <template x-if="!modalDetail.hasFile">
                                    <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/50 p-6 text-center">
                                        <svg class="w-10 h-10 text-amber-500 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                        <div class="font-bold text-slate-800 text-sm">Belum Ada Berkas Sertifikat</div>
                                        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Peserta mendaftar melalui Jalur Prestasi, namun belum mengunggah berkas sertifikat atau bukti prestasi pada portal pendaftaran.</p>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- Footer Modal --}}
                    <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-end shrink-0">
                        <button type="button" @click="closeDetailModal()"
                                class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white hover:bg-slate-700 transition shadow-2xs">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    @endif

</div>

<script>
    function plenoManager() {
        return {
            isSavingAll: false,
            isFullscreen: false,
            isLoadingSort: false,

            modalDetail: {
                open: false,
                type: '',
                title: '',
                applicantName: '',
                applicantNumber: '',
                badgeText: '',
                badgeClass: '',
                level: '',
                hasFile: false,
                fileUrl: '',
                fileName: '',
                fileExt: '',
                notes: '',
                interviewer: '',
                recommendedProdi: '',
                careerInterest: '',
                details: []
            },

            openMcuModal(payload) {
                const result = payload.result || '';
                let badgeClass = 'bg-slate-100 text-slate-800';
                const lowerRes = result.toLowerCase();
                if (lowerRes === 'fit') {
                    badgeClass = 'bg-emerald-100 text-emerald-800 border border-emerald-300';
                } else if (lowerRes.includes('notes')) {
                    badgeClass = 'bg-amber-100 text-amber-800 border border-amber-300';
                } else if (lowerRes === 'unfit') {
                    badgeClass = 'bg-red-100 text-red-800 border border-red-300';
                }

                this.modalDetail = {
                    open: true,
                    type: 'mcu',
                    title: 'Hasil & Catatan Pemeriksaan Medis (MCU)',
                    applicantName: payload.name || '',
                    applicantNumber: payload.number || '',
                    badgeText: result || 'Belum ada hasil',
                    badgeClass: badgeClass,
                    notes: payload.notes && payload.notes.trim() !== '' ? payload.notes : 'Tidak ada catatan medis tambahan dari dokter/klinik.',
                    interviewer: '',
                    recommendedProdi: '',
                    careerInterest: '',
                    details: []
                };
            },

            openInterviewModal(payload) {
                this.modalDetail = {
                    open: true,
                    type: 'wawancara',
                    title: 'Catatan Notulensi Wawancara',
                    applicantName: payload.name || '',
                    applicantNumber: payload.number || '',
                    badgeText: payload.score ? 'Skor: ' + payload.score : 'Belum diwawancara',
                    badgeClass: 'bg-indigo-100 text-indigo-800 border border-indigo-200 font-mono font-bold',
                    notes: '',
                    interviewer: payload.interviewer || '-',
                    recommendedProdi: payload.recommendedProdi || '-',
                    careerInterest: payload.careerInterest || '-',
                    details: payload.details || []
                };
            },

            openCertificateModal(payload) {
                this.modalDetail = {
                    open: true,
                    type: 'sertifikat',
                    title: 'Berkas Sertifikat Prestasi',
                    applicantName: payload.name || '',
                    applicantNumber: payload.number || '',
                    badgeText: 'Prestasi',
                    badgeClass: 'bg-amber-100 text-amber-800 border border-amber-300 font-bold',
                    level: payload.level || '',
                    hasFile: !!payload.hasFile,
                    fileUrl: payload.fileUrl || '',
                    fileName: payload.fileName || '',
                    fileExt: (payload.fileExt || '').toLowerCase(),
                    notes: '',
                    interviewer: '',
                    recommendedProdi: '',
                    careerInterest: '',
                    details: []
                };
            },

            closeDetailModal() {
                this.modalDetail.open = false;
            },

            async loadSortAjax(url) {
                if (this.isLoadingSort) return;
                this.isLoadingSort = true;

                const currentWindowScrollY = window.scrollY;
                const tableScrollBox = this.$refs.tableScroll || document.getElementById('pleno-table-scroll');
                const prevScrollTop = tableScrollBox ? tableScrollBox.scrollTop : 0;
                const prevScrollLeft = tableScrollBox ? tableScrollBox.scrollLeft : 0;

                try {
                    const response = await fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html'
                        }
                    });

                    if (response.ok) {
                        const html = await response.text();
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');

                        // 1. Perbarui Lembar Tabel Utama
                        const newTable = doc.getElementById('pleno-main-table');
                        const currentTable = document.getElementById('pleno-main-table');
                        if (newTable && currentTable) {
                            currentTable.innerHTML = newTable.innerHTML;
                            if (window.Alpine) {
                                window.Alpine.initTree(currentTable);
                            }
                        }

                        // 2. Perbarui Info Counter Peserta
                        const newCounter = doc.getElementById('pleno-counter-info');
                        const currentCounter = document.getElementById('pleno-counter-info');
                        if (newCounter && currentCounter) {
                            currentCounter.innerHTML = newCounter.innerHTML;
                        }

                        // 3. Perbarui Pagination
                        const newPagination = doc.getElementById('pleno-pagination-container');
                        const currentPagination = document.getElementById('pleno-pagination-container');
                        if (newPagination && currentPagination) {
                            currentPagination.innerHTML = newPagination.innerHTML;
                        }

                        // 4. Sinkronkan Dropdown Sort Preset
                        const newSortSelect = doc.querySelector('select[name="sort_preset"]');
                        const currentSortSelect = document.querySelector('select[name="sort_preset"]');
                        if (newSortSelect && currentSortSelect) {
                            currentSortSelect.value = newSortSelect.value;
                        }

                        // 5. Update browser history URL tanpa refresh
                        window.history.pushState(null, '', url);

                        // 6. Pertahankan posisi scroll tetap presisi (diam di tempat)
                        window.scrollTo({
                            top: currentWindowScrollY,
                            behavior: 'instant'
                        });
                        if (tableScrollBox) {
                            tableScrollBox.scrollTop = prevScrollTop;
                            tableScrollBox.scrollLeft = prevScrollLeft;
                        }
                    } else {
                        window.location.href = url;
                    }
                } catch (e) {
                    console.error('AJAX sort error:', e);
                    window.location.href = url;
                } finally {
                    this.isLoadingSort = false;
                }
            },

            changeSortPreset(preset) {
                const url = new URL(window.location.href);
                url.searchParams.set('sort_preset', preset);
                url.searchParams.delete('sort_by');
                url.searchParams.delete('sort_direction');
                this.loadSortAjax(url.toString());
            },

            handlePaginationClick(e) {
                const a = e.target.closest('a');
                if (a && a.href) {
                    e.preventDefault();
                    this.loadSortAjax(a.href);
                }
            },

            init() {
                const updateFsState = () => {
                    this.isFullscreen = !!(document.fullscreenElement || document.webkitFullscreenElement || document.msFullscreenElement);
                };

                document.addEventListener('fullscreenchange', updateFsState);
                document.addEventListener('webkitfullscreenchange', updateFsState);
                document.addEventListener('msfullscreenchange', updateFsState);

                window.addEventListener('popstate', () => {
                    this.loadSortAjax(window.location.href);
                });

                window.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        if (this.modalDetail && this.modalDetail.open) {
                            this.closeDetailModal();
                        } else if (this.isFullscreen) {
                            this.exitFullscreen();
                        }
                    }
                });
            },

            async toggleFullscreen() {
                if (!this.isFullscreen) {
                    await this.enterFullscreen();
                } else {
                    await this.exitFullscreen();
                }
            },

            async enterFullscreen() {
                const el = document.getElementById('pleno-fullscreen-box') || document.documentElement;
                try {
                    if (el.requestFullscreen) {
                        await el.requestFullscreen();
                    } else if (el.webkitRequestFullscreen) {
                        await el.webkitRequestFullscreen();
                    } else if (el.msRequestFullscreen) {
                        await el.msRequestFullscreen();
                    }
                    this.isFullscreen = true;
                } catch (err) {
                    // Fallback windowed fullscreen
                    this.isFullscreen = true;
                }
            },

            async exitFullscreen() {
                try {
                    if (document.fullscreenElement || document.webkitFullscreenElement || document.msFullscreenElement) {
                        if (document.exitFullscreen) {
                            await document.exitFullscreen();
                        } else if (document.webkitExitFullscreen) {
                            await document.webkitExitFullscreen();
                        } else if (document.msExitFullscreen) {
                            await document.msExitFullscreen();
                        }
                    }
                } catch (err) {
                    // Ignore
                }
                this.isFullscreen = false;
            },

            saveAll() {
                this.isSavingAll = true;
                document.getElementById('batchPlenoForm').submit();
            },

            async saveRow(selectionId, applicantId) {
                const btn = document.getElementById('btn-save-' + applicantId);
                const statusEl = document.getElementById('status-' + applicantId);
                const prodiEl = document.getElementById('prodi-' + applicantId);
                const notesEl = document.getElementById('notes-' + applicantId);

                const statusVal = statusEl ? statusEl.value : null;
                const prodiVal = prodiEl ? prodiEl.value : null;
                const notesVal = notesEl ? notesEl.value : null;

                if (btn) {
                    btn.innerHTML = '<svg class="animate-spin h-3.5 w-3.5 text-polmind-blue" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>';
                }

                try {
                    // Gunakan batch endpoint untuk single row jika selection belum ada di DB
                    const payload = {
                        _token: '{{ csrf_token() }}',
                        decisions: [{
                            applicant_id: applicantId,
                            pleno_status: statusVal,
                            pleno_study_program_id: prodiVal,
                            pleno_notes: notesVal
                        }]
                    };

                    const response = await fetch('{{ route('admin.spmb.pleno.update-batch') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });

                    if (response.ok) {
                        if (btn) {
                            btn.className = 'inline-flex items-center justify-center h-8 w-8 rounded-lg bg-emerald-600 text-white shadow-xs transition';
                            btn.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>';
                            setTimeout(() => {
                                btn.className = 'inline-flex items-center justify-center h-8 w-8 rounded-lg bg-slate-100 text-slate-700 hover:bg-polmind-blue hover:text-white transition shadow-2xs';
                            }, 2000);
                        }
                    } else {
                        alert('Gagal menyimpan baris. Silakan coba lagi.');
                        if (btn) {
                            btn.innerHTML = '<svg class="h-4 w-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
                        }
                    }
                } catch (e) {
                    console.error(e);
                    alert('Terjadi kesalahan jaringan.');
                    if (btn) {
                        btn.innerHTML = '<svg class="h-4 w-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
                    }
                }
            }
        };
    }
</script>
@endsection
