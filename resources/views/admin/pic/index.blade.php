@extends('layouts.admin')

@section('title', 'Penilaian Tes ' . ($activeComponent?->name ?? 'SPMB'))
@section('page_title', 'Penilaian Tes: ' . ($activeComponent?->name ?? 'SPMB'))
@section('page_subtitle', 'Input hasil penilaian seleksi masuk calon mahasiswa sesuai lembar pos tes.')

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

    {{-- Tabs Pemilihan Komponen Tes (Jika user memiliki akses lebih dari 1 komponen, misal Admin/Ketua SPMB) --}}
    @if($components->count() > 1 || auth()->user()?->isAdmin() || auth()->user()?->isSelectionChair())
        <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-xs">
            <div class="flex flex-wrap items-center gap-2">
                @if(auth()->user()?->isAdmin() || auth()->user()?->isSelectionChair())
                    <a href="{{ route('admin.pic.hub', array_filter(['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')])) }}"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition shadow-xs">
                        <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>Pilih Pos (Hub)</span>
                    </a>
                @endif
                <span class="px-2 text-xs font-bold text-slate-400 uppercase tracking-wider">Pilih Pos Penilaian:</span>
                @foreach($components as $cmp)
                    @php
                        $isActive = $activeComponent && ($activeComponent->id === $cmp->id);
                        $targetUrl = ($cmp->code === 'WAWANCARA')
                            ? route('admin.pic.interview.index', array_filter(['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')]))
                            : request()->fullUrlWithQuery(['component_id' => $cmp->id, 'component' => null]);
                    @endphp
                    <a href="{{ $targetUrl }}"
                       class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition shadow-xs {{ $isActive ? 'bg-polmind-blue text-white shadow-md' : 'bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                        @if($cmp->code === 'TPA')
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        @elseif($cmp->code === 'FISIK')
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        @elseif($cmp->code === 'MCU')
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        @else
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        @endif
                        <span>{{ $cmp->name }}</span>
                        <span class="rounded-md px-1.5 py-0.5 text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-200/70 text-slate-600' }}">
                            {{ $cmp->code }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Banner Header Pos Tes --}}
    @if($activeComponent)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs" x-data="{ showImportModal: false }">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-polmind-blue font-bold border border-blue-100 shadow-xs">
                        @if($activeComponent->code === 'TPA')
                            <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        @elseif($activeComponent->code === 'FISIK')
                            <svg class="h-6 w-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        @elseif($activeComponent->code === 'MCU')
                            <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        @else
                            <svg class="h-6 w-6 fill-none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        @endif
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-bold text-slate-800">Pos {{ $activeComponent->name }} ({{ $activeComponent->code }})</h2>
                            <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-polmind-blue">
                                Sheet: {{ $activeComponent->code }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            @if($activeComponent->code === 'TPA')
                                Input <strong>Skor Aktual (0–45)</strong>. Skor Akhir ((Skor/45)*100) dan Keterangan (LULUS/TIDAK LULUS) otomatis terhitung persis sheet TPA.
                            @elseif($activeComponent->code === 'FISIK')
                                Input <strong>Score (0–100)</strong>, <strong>Putaran</strong>, <strong>Lebih Jarak</strong>, dan <strong>Keterangan</strong> persis sheet Fisik.
                            @elseif($activeComponent->code === 'MCU')
                                Input status hasil <strong>FIT</strong> atau <strong>FIT With Notes</strong> (atau Unfit) serta <strong>Catatan Medis</strong> persis sheet MCU.
                            @else
                                Masukkan penilaian tes peserta sesuai panduan pos penguji.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-500">
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>PIC: <strong>{{ auth('web')->user()?->name }}</strong></span>
                    </span>

                    {{-- Unduh Template Excel --}}
                    <a href="{{ route('admin.pic.template', ['component_id' => $activeComponent->id, 'admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id'), 'selection_group_id' => request('selection_group_id')]) }}"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-100 hover:border-emerald-400 transition shadow-xs">
                        <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Unduh Template</span>
                    </a>

                    {{-- Import Excel Button --}}
                    <button type="button"
                            @click="showImportModal = true"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-700 transition shadow-xs">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span>Import Excel</span>
                    </button>
                </div>
            </div>

            {{-- Modal Import Excel --}}
            <div x-show="showImportModal"
                 x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs transition-opacity"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">
                <div @click.away="showImportModal = false"
                     class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-slate-100 transform transition-all"
                     x-transition:enter="ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95">

                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-800">Import Nilai {{ $activeComponent->name }}</h3>
                                <p class="text-xs text-slate-500">Gelombang {{ $wave?->wave_number ?? 1 }} · Format .xlsx / .xls</p>
                            </div>
                        </div>
                        <button type="button" @click="showImportModal = false" class="text-slate-400 hover:text-slate-600 transition">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form action="{{ route('admin.pic.import.preview') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                        @csrf
                        <input type="hidden" name="component_id" value="{{ $activeComponent->id }}">
                        <input type="hidden" name="admission_wave_id" value="{{ $selectedWaveId }}">

                        {{-- Info Box Panduan --}}
                        <div class="rounded-xl border border-blue-100 bg-blue-50/70 p-3.5 text-xs text-blue-900 leading-relaxed">
                            <div class="font-bold flex items-center gap-1.5 mb-1 text-polmind-blue">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Alur Dua Langkah (Aman):</span>
                            </div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-700 ml-1">
                                <li>Unduh template Excel resmi di atas agar susunan kolom sesuai.</li>
                                <li>Isi nilai peserta di file Excel, simpan, lalu pilih file di bawah.</li>
                                <li>Klik <strong>Unggah & Tinjau Data</strong> untuk melihat pratinjau sebelum disimpan.</li>
                            </ol>
                        </div>

                        {{-- File Input --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pilih Berkas Excel (.xlsx, .xls)</label>
                            <input type="file" name="file" accept=".xlsx,.xls" required
                                   class="block w-full text-xs text-slate-500 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-slate-300 rounded-xl cursor-pointer bg-slate-50 focus:outline-none">
                            <span class="text-[11px] text-slate-400 mt-1 block">Maksimal ukuran berkas 10 MB.</span>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button type="button" @click="showImportModal = false"
                                    class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                Batal
                            </button>
                            <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-md hover:bg-emerald-700 transition">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>Unggah & Tinjau Data</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Stat Cards --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Total Peserta Gelombang</span>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="text-2xl font-black text-slate-900">{{ $stats['total'] }}</span>
                    <span class="text-xs text-slate-400">Peserta</span>
                </div>
            </div>

            @if($activeComponent->code === 'MCU')
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider block">Hasil FIT</span>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-2xl font-black text-emerald-600">{{ $stats['fit'] }}</span>
                        <span class="text-xs text-slate-400">Peserta</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <span class="text-[11px] font-bold text-amber-700 uppercase tracking-wider block">FIT With Notes</span>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-2xl font-black text-amber-600">{{ $stats['fit_with_notes'] }}</span>
                        <span class="text-xs text-slate-400">Ada catatan</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Belum Diperiksa</span>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-2xl font-black text-slate-700">{{ $stats['unscored'] }}</span>
                        <span class="text-xs text-slate-400">Peserta</span>
                    </div>
                </div>
            @elseif($activeComponent->code === 'TPA')
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider block">Lulus (Skor > 20)</span>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-2xl font-black text-emerald-600">{{ $stats['lulus'] }}</span>
                        <span class="text-xs text-emerald-600 font-semibold">({{ $stats['total'] > 0 ? round(($stats['lulus'] / $stats['total']) * 100) : 0 }}%)</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <span class="text-[11px] font-bold text-red-700 uppercase tracking-wider block">Tidak Lulus (&le; 20)</span>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-2xl font-black text-red-600">{{ $stats['tidak_lulus'] }}</span>
                        <span class="text-xs text-slate-400">Peserta</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <span class="text-[11px] font-bold text-indigo-700 uppercase tracking-wider block">Rata-Rata Skor Akhir</span>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-2xl font-black text-indigo-600">{{ $stats['avg_score'] > 0 ? number_format($stats['avg_score'], 2) : '-' }}</span>
                        <span class="text-xs text-slate-400">Dari {{ $stats['scored'] }} dinilai</span>
                    </div>
                </div>
            @else
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider block">Sudah Dinilai</span>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-2xl font-black text-emerald-600">{{ $stats['scored'] }}</span>
                        <span class="text-xs font-semibold text-emerald-600">({{ $stats['total'] > 0 ? round(($stats['scored'] / $stats['total']) * 100) : 0 }}%)</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <span class="text-[11px] font-bold text-amber-700 uppercase tracking-wider block">Belum Dinilai</span>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-2xl font-black text-amber-600">{{ $stats['unscored'] }}</span>
                        <span class="text-xs text-amber-600 font-medium">Perlu diisi</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <span class="text-[11px] font-bold text-indigo-700 uppercase tracking-wider block">Rata-Rata Score</span>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-2xl font-black text-indigo-600">{{ $stats['avg_score'] > 0 ? number_format($stats['avg_score'], 2) : '-' }}</span>
                        <span class="text-xs text-slate-400">Dari {{ $stats['scored'] }} dinilai</span>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Filter & Action Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <form action="{{ route('admin.pic.index') }}" method="GET" class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            @if($activeComponent)
                <input type="hidden" name="component_id" value="{{ $activeComponent->id }}">
            @endif
            <input type="hidden" name="score_status" value="{{ $scoreFilter }}">

            <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:items-center">
                {{-- Gelombang --}}
                <div class="min-w-[180px]">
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
                <div class="min-w-[180px]">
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

                {{-- Cari Nama / No --}}
                <div class="min-w-[200px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pencarian</label>
                    <div class="relative mt-1">
                        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari nomor/nama peserta..."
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
                    @if(request()->anyFilled(['selection_group_id', 'keyword', 'score_status']))
                        <a href="{{ route('admin.pic.index', array_filter(['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id'), 'component_id' => $activeComponent?->id])) }}"
                           class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            {{-- Info Petunjuk Input --}}
            <div class="text-xs text-slate-500 italic max-w-xs text-right hidden lg:block">
                @if($activeComponent?->code === 'MCU')
                    *Hasil MCU berupa <strong>FIT</strong> atau <strong>FIT With Notes</strong> beserta catatan medis.
                @elseif($activeComponent?->code === 'TPA')
                    *Input Skor Aktual (0–45). Skor Akhir dihitung rumus <strong>=(Aktual/45)*100</strong>.
                @else
                    *Input data kolom per baris. Tekan <strong>Enter</strong> untuk melompat ke baris berikutnya.
                @endif
            </div>
        </form>

        {{-- Filter Tabs Status Nilai --}}
        @if($activeComponent)
            <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                <a href="{{ request()->fullUrlWithQuery(['score_status' => 'all']) }}"
                   class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Semua Peserta ({{ $stats['total'] }})
                </a>

                @if($activeComponent->code === 'MCU')
                    <a href="{{ request()->fullUrlWithQuery(['score_status' => 'unscored']) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'unscored' ? 'bg-slate-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Belum Diperiksa ({{ $stats['unscored'] }})
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['score_status' => 'fit']) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'fit' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                        FIT ({{ $stats['fit'] }})
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['score_status' => 'fit_with_notes']) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'fit_with_notes' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                        FIT With Notes ({{ $stats['fit_with_notes'] }})
                    </a>
                @elseif($activeComponent->code === 'TPA')
                    <a href="{{ request()->fullUrlWithQuery(['score_status' => 'unscored']) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'unscored' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                        Belum Diinput ({{ $stats['unscored'] }})
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['score_status' => 'lulus']) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'lulus' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                        Lulus ({{ $stats['lulus'] }})
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['score_status' => 'tidak_lulus']) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'tidak_lulus' ? 'bg-red-600 text-white' : 'bg-red-50 text-red-700 hover:bg-red-100' }}">
                        Tidak Lulus ({{ $stats['tidak_lulus'] }})
                    </a>
                @else
                    <a href="{{ request()->fullUrlWithQuery(['score_status' => 'unscored']) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'unscored' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                        Belum Diinput ({{ $stats['unscored'] }})
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['score_status' => 'scored']) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'scored' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                        Sudah Diinput ({{ $stats['scored'] }})
                    </a>
                @endif
            </div>
        @endif
    </div>

    {{-- Main Batch Input Form --}}
    @if($activeComponent)
        <form id="form-batch-score" action="{{ route('admin.pic.scores.update') }}" method="POST">
            @csrf
            <input type="hidden" name="active_component_id" value="{{ $activeComponent->id }}">

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 font-bold text-slate-700">
                                <th class="px-3 py-3.5 w-12 text-center">No</th>
                                <th class="px-3 py-3.5 w-24">No. Peserta</th>
                                <th class="px-3 py-3.5 min-w-[180px]">Calon Mahasiswa</th>
                                <th class="px-3 py-3.5 w-28">Pilihan Prodi</th>

                                {{-- Kolom Header Dinamis Sesuai Sheet Excel --}}
                                @if($activeComponent->code === 'TPA')
                                    <th class="px-3 py-3.5 w-32 text-center bg-indigo-50/70 border-x border-indigo-100">
                                        Skor Aktual (Max 45)
                                    </th>
                                    <th class="px-3 py-3.5 w-28 text-center bg-indigo-50/40 border-r border-indigo-100">
                                        Skor Akhir
                                    </th>
                                    <th class="px-3 py-3.5 w-28 text-center">
                                        Keterangan
                                    </th>
                                @elseif($activeComponent->code === 'FISIK')
                                    <th class="px-3 py-3.5 w-28 text-center bg-amber-50/70 border-l border-amber-100">
                                        SCORE (0–100)
                                    </th>
                                    <th class="px-3 py-3.5 w-28 text-center bg-amber-50/50">
                                        Putaran
                                    </th>
                                    <th class="px-3 py-3.5 w-28 text-center bg-amber-50/50">
                                        Lebih Jarak
                                    </th>
                                    <th class="px-3 py-3.5 min-w-[180px] bg-amber-50/30 border-r border-amber-100">
                                        Keterangan
                                    </th>
                                @elseif($activeComponent->code === 'MCU')
                                    <th class="px-3 py-3.5 w-48 text-center bg-emerald-50/70 border-x border-emerald-100">
                                        Hasil MCU
                                    </th>
                                    <th class="px-3 py-3.5 min-w-[260px] bg-emerald-50/30 border-r border-emerald-100">
                                        Keterangan (Catatan Medis)
                                    </th>
                                @else
                                    <th class="px-3 py-3.5 w-32 text-center bg-blue-50/60 border-x border-blue-100">
                                        Nilai (0–100)
                                    </th>
                                @endif

                                <th class="px-3 py-3.5 w-24 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($applicants as $index => $app)
                                @php
                                    $scoreObj = $app->selection?->scores->firstWhere('selection_component_id', $activeComponent->id);
                                    $isScored = false;
                                    if ($activeComponent->code === 'MCU') {
                                        $isScored = ! empty($scoreObj?->result_text);
                                    } elseif ($activeComponent->code === 'TPA') {
                                        $isScored = $scoreObj?->raw_score !== null || $scoreObj?->score !== null;
                                    } elseif ($activeComponent->code === 'FISIK') {
                                        $isScored = $scoreObj?->score !== null || $scoreObj?->laps !== null;
                                    } else {
                                        $isScored = $scoreObj?->score !== null;
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition {{ $isScored ? 'bg-emerald-50/15' : '' }}" id="row-{{ $app->id }}">
                                    {{-- No --}}
                                    <td class="px-3 py-3 text-center text-slate-400 font-medium">
                                        {{ $applicants->firstItem() + $index }}
                                    </td>

                                    {{-- No Peserta --}}
                                    <td class="px-3 py-3">
                                        <span class="inline-block rounded-lg bg-slate-100 px-2 py-1 font-mono font-bold text-slate-800 text-[11px] border border-slate-200">
                                            {{ $app->selection_number ?: ($app->registration_number ?? '-') }}
                                        </span>
                                    </td>

                                    {{-- Calon Mahasiswa --}}
                                    <td class="px-3 py-3">
                                        <div class="font-bold text-slate-900 text-xs leading-tight">{{ $app->full_name }}</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5 truncate max-w-[200px]">
                                            {{ $app->education?->school_name ?: '-' }}
                                        </div>
                                        <div class="text-[10px] text-slate-500 mt-0.5">
                                            Kelompok: <strong class="text-slate-700">{{ $app->selectionGroup?->name ?? 'Reguler' }}</strong>
                                        </div>
                                    </td>

                                    {{-- Prodi Pilihan --}}
                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-slate-800">
                                            {{ $app->studyProgram?->code ?? '-' }}
                                        </div>
                                        @if($app->secondStudyProgram)
                                            <div class="text-[10px] text-slate-400">
                                                Pil 2: {{ $app->secondStudyProgram->code }}
                                            </div>
                                        @endif
                                    </td>

                                    {{-- ======================================================= --}}
                                    {{-- A. POS TPA: Skor Aktual (0-45), Skor Akhir, Keterangan  --}}
                                    {{-- ======================================================= --}}
                                    @if($activeComponent->code === 'TPA')
                                        @php
                                            $rawScore = $scoreObj?->raw_score;
                                            $finalScore = $scoreObj?->score;
                                            $keterangan = $scoreObj?->result_text ?: ($finalScore !== null ? ($finalScore > 20 ? 'LULUS' : 'TIDAK LULUS') : null);
                                        @endphp
                                        <td class="px-3 py-2 text-center bg-indigo-50/40 border-x border-indigo-100">
                                            <div class="inline-flex items-center gap-1.5 justify-center">
                                                <input type="number" step="0.5" min="0" max="45"
                                                       name="scores[{{ $app->id }}][raw_score]"
                                                       value="{{ $rawScore !== null ? (float)$rawScore : '' }}"
                                                       placeholder="0–45"
                                                       data-app-id="{{ $app->id }}"
                                                       class="tpa-raw-input w-24 rounded-xl border border-slate-300 bg-white px-3 py-2 text-center text-sm font-bold text-slate-800 outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 hover:border-slate-400">
                                                <span class="text-[11px] font-bold text-slate-400">/ 45</span>
                                            </div>
                                        </td>

                                        <td class="px-3 py-2 text-center bg-indigo-50/20 border-r border-indigo-100">
                                            <span class="font-mono font-bold text-sm text-indigo-700" id="final-score-{{ $app->id }}">
                                                {{ $finalScore !== null ? number_format($finalScore, 2) : '-' }}
                                            </span>
                                        </td>

                                        <td class="px-3 py-2 text-center" id="badge-ket-{{ $app->id }}">
                                            @if($keterangan === 'LULUS')
                                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800 border border-emerald-200">
                                                    LULUS
                                                </span>
                                            @elseif($keterangan === 'TIDAK LULUS')
                                                <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-[10px] font-bold text-red-800 border border-red-200">
                                                    TIDAK LULUS
                                                </span>
                                            @else
                                                <span class="text-slate-300 font-mono text-xs">-</span>
                                            @endif
                                        </td>

                                    {{-- ======================================================= --}}
                                    {{-- B. POS FISIK: SCORE, Putaran, Lebih Jarak, Keterangan   --}}
                                    {{-- ======================================================= --}}
                                    @elseif($activeComponent->code === 'FISIK')
                                        @php
                                            $scoreVal = $scoreObj?->score;
                                            $lapsVal = $scoreObj?->laps;
                                            $extraDistance = $scoreObj?->extra_distance;
                                            $notesVal = $scoreObj?->notes;
                                        @endphp
                                        <td class="px-2 py-2 text-center bg-amber-50/40 border-l border-amber-100">
                                            <input type="number" step="0.1" min="0" max="100"
                                                   name="scores[{{ $app->id }}][score]"
                                                   value="{{ $scoreVal !== null ? (float)$scoreVal : '' }}"
                                                   placeholder="0-100"
                                                   class="fisik-input w-20 rounded-xl border border-slate-300 bg-white px-2 py-2 text-center text-xs font-bold text-slate-800 outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-100 hover:border-slate-400">
                                        </td>

                                        <td class="px-2 py-2 text-center bg-amber-50/20">
                                            <input type="number" step="0.1" min="0" max="50"
                                                   name="scores[{{ $app->id }}][laps]"
                                                   value="{{ $lapsVal !== null ? (float)$lapsVal : '' }}"
                                                   placeholder="e.g. 8.6"
                                                   class="fisik-input w-20 rounded-xl border border-slate-300 bg-white px-2 py-2 text-center text-xs font-semibold text-slate-800 outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-100 hover:border-slate-400">
                                        </td>

                                        <td class="px-2 py-2 text-center bg-amber-50/20">
                                            <input type="text"
                                                   name="scores[{{ $app->id }}][extra_distance]"
                                                   value="{{ $extraDistance }}"
                                                   placeholder="e.g. 80m"
                                                   class="fisik-input w-20 rounded-xl border border-slate-300 bg-white px-2 py-2 text-center text-xs text-slate-800 outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-100 hover:border-slate-400">
                                        </td>

                                        <td class="px-2 py-2 bg-amber-50/10 border-r border-amber-100">
                                            <input type="text"
                                                   name="scores[{{ $app->id }}][notes]"
                                                   value="{{ $notesVal }}"
                                                   placeholder="e.g. MAGANG TRPL / sakit dada"
                                                   class="fisik-input w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-100 hover:border-slate-400">
                                        </td>

                                    {{-- ======================================================= --}}
                                    {{-- C. POS MCU: Hasil MCU (Fit/Fit with notes), Keterangan   --}}
                                    {{-- ======================================================= --}}
                                    @elseif($activeComponent->code === 'MCU')
                                        @php
                                            $resultText = $scoreObj?->result_text;
                                            $notesVal = $scoreObj?->notes;
                                        @endphp
                                        <td class="px-3 py-2 text-center bg-emerald-50/40 border-x border-emerald-100">
                                            <select name="scores[{{ $app->id }}][result_text]"
                                                    class="mcu-select w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 hover:border-slate-400
                                                    {{ $resultText === 'Fit' ? 'text-emerald-700 bg-emerald-50/50 border-emerald-300' : ($resultText === 'Fit with notes' ? 'text-amber-700 bg-amber-50/50 border-amber-300' : ($resultText === 'Unfit' ? 'text-red-700 bg-red-50/50 border-red-300' : 'text-slate-700')) }}">
                                                <option value="" @selected(empty($resultText))>-- Belum Diperiksa --</option>
                                                <option value="Fit" @selected(strcasecmp($resultText ?? '', 'Fit') === 0)>🟢 FIT</option>
                                                <option value="Fit with notes" @selected(strcasecmp($resultText ?? '', 'Fit with notes') === 0)>🟡 FIT With Notes</option>
                                                <option value="Unfit" @selected(strcasecmp($resultText ?? '', 'Unfit') === 0)>🔴 UNFIT</option>
                                            </select>
                                        </td>

                                        <td class="px-3 py-2 bg-emerald-50/20 border-r border-emerald-100">
                                            <textarea name="scores[{{ $app->id }}][notes]"
                                                      rows="2"
                                                      placeholder="Catatan medis: BMI, Tekanan Darah, Riwayat alergi, Serumen, Myopia..."
                                                      class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 hover:border-slate-400 resize-y">{{ $notesVal }}</textarea>
                                        </td>

                                    {{-- ======================================================= --}}
                                    {{-- D. Komponen Lain / Generic                              --}}
                                    {{-- ======================================================= --}}
                                    @else
                                        @php
                                            $val = $scoreObj?->score;
                                        @endphp
                                        <td class="px-3 py-2 text-center bg-blue-50/30 border-x border-blue-50">
                                            <input type="number" step="0.01" min="0" max="100"
                                                   name="scores[{{ $app->id }}][score]"
                                                   value="{{ $val !== null ? (float)$val : '' }}"
                                                   placeholder="0 - 100"
                                                   class="w-28 rounded-xl border border-slate-300 bg-white px-3 py-2 text-center text-sm font-bold text-slate-800 outline-none transition focus:border-polmind-blue focus:ring-2 focus:ring-blue-100 hover:border-slate-400">
                                        </td>
                                    @endif

                                    {{-- Status Baris --}}
                                    <td class="px-3 py-3 text-center">
                                        @if($isScored)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-800 border border-emerald-200">
                                                <svg class="h-3 w-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                </svg>
                                                <span>Sudah Diisi</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500 border border-slate-200">
                                                Belum Diisi
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                                        Tidak ada calon mahasiswa yang sesuai dengan filter pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($applicants->hasPages())
                    <div class="border-t border-slate-200 bg-white px-4 py-3">
                        <x-pagination :paginator="$applicants" />
                    </div>
                @endif
            </div>

            {{-- Floating Bottom Action Bar --}}
            <div class="sticky bottom-4 z-20 mt-4 rounded-2xl border border-slate-300 bg-white/95 backdrop-blur-md p-4 shadow-lg flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2 text-xs text-slate-600">
                    <span class="flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                    <span>Menampilkan <strong>{{ $applicants->count() }}</strong> peserta pada halaman ini. Tekan <strong>Enter</strong> atau <strong>Tab</strong> untuk berpindah baris.</span>
                </div>

                <div class="flex items-center gap-2.5">
                    <a href="{{ route('admin.pic.index', array_filter(['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id'), 'component_id' => $activeComponent->id])) }}"
                       class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                        Batal
                    </a>

                    <button type="submit"
                            class="rounded-xl bg-emerald-600 px-6 py-2.5 text-xs font-bold text-white shadow-md hover:bg-emerald-700 transition flex items-center gap-2">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Nilai {{ $activeComponent->name }}</span>
                    </button>
                </div>
            </div>
        </form>
    @else
        <div class="rounded-2xl border border-slate-200 bg-white p-12 text-center text-slate-500 shadow-xs">
            <svg class="mx-auto h-12 w-12 text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <h3 class="text-base font-bold text-slate-800">Tidak Ada Komponen Tes Aktif</h3>
            <p class="text-xs text-slate-500 mt-1">Anda belum ditugaskan sebagai PIC pada tes seleksi apapun. Silakan hubungi Ketua SPMB.</p>
        </div>
    @endif

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // TPA Live Calculation: (raw / 45) * 100 & Keterangan Lulus / Tidak Lulus
        const tpaInputs = document.querySelectorAll('.tpa-raw-input');
        tpaInputs.forEach(input => {
            input.addEventListener('input', function () {
                const appId = this.dataset.appId;
                const finalEl = document.getElementById('final-score-' + appId);
                const badgeEl = document.getElementById('badge-ket-' + appId);
                const raw = parseFloat(this.value);

                if (!isNaN(raw) && raw >= 0) {
                    const finalScore = ((raw / 45) * 100);
                    const formatted = finalScore.toFixed(2);
                    if (finalEl) finalEl.textContent = formatted;

                    if (badgeEl) {
                        if (finalScore > 20) {
                            badgeEl.innerHTML = '<span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800 border border-emerald-200">LULUS</span>';
                        } else {
                            badgeEl.innerHTML = '<span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-[10px] font-bold text-red-800 border border-red-200">TIDAK LULUS</span>';
                        }
                    }
                } else {
                    if (finalEl) finalEl.textContent = '-';
                    if (badgeEl) badgeEl.innerHTML = '<span class="text-slate-300 font-mono text-xs">-</span>';
                }
            });
        });

        // Fast keyboard navigation between inputs
        const allInputs = Array.from(document.querySelectorAll('input:not([type="hidden"]), select, textarea'));
        allInputs.forEach((el, index) => {
            el.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    // Jangan preventDefault pada textarea multiline kecuali Shift tidak ditekan
                    if (el.tagName === 'TEXTAREA' && e.shiftKey) return;
                    e.preventDefault();
                    if (index + 1 < allInputs.length) {
                        allInputs[index + 1].focus();
                        if (allInputs[index + 1].select) allInputs[index + 1].select();
                    }
                }
            });
        });
    });
</script>
@endsection
