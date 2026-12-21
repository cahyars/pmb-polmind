@extends('layouts.admin')

@section('title', 'Input Nilai HR Wawancara')
@section('page_title', 'Nilai HR Industri (Wawancara)')
@section('page_subtitle', 'Input skor lembar fisik HR Industri (skala 1–30) setelah sesi tes wawancara selesai.')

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

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700 shadow-xs" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Sub-Navigation Header Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs" x-data="{ importOpen: false }">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 font-bold">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-800">Rekapitulasi Nilai Fisik HR Industri (A3)</h2>
                    <p class="text-xs text-slate-500">Input nilai dari lembar kertas A3 setelah wawancara. Nilai otomatis terhitung dan masuk ke seleksi pleno.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.pic.interview.index', ['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')]) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-xs hover:bg-slate-50 transition">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Monitoring Antrean Live</span>
                </a>

                <a href="{{ route('admin.pic.interview.print-a3', ['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')]) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-xs hover:bg-slate-50 transition">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Form A3 Kosong</span>
                </a>

                <button type="button" @click="importOpen = true"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 transition">
                    <x-icon name="upload" class="h-4 w-4" stroke-width="2" />
                    <span>Import Excel</span>
                </button>
            </div>
        </div>

        {{-- Modal import nilai HR --}}
        <div x-show="importOpen" x-cloak @keydown.escape.window="importOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="importOpen = false" role="dialog" aria-modal="true" aria-labelledby="import-hr-title"
                 class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 id="import-hr-title" class="text-base font-bold text-slate-800">Import Nilai HR</h3>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $wave?->name }}</p>
                    </div>
                    <button type="button" @click="importOpen = false" aria-label="Tutup" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        <x-icon name="close" class="h-5 w-5" stroke-width="2" />
                    </button>
                </div>

                <ol class="mt-4 list-inside list-decimal space-y-1.5 text-xs leading-5 text-slate-600">
                    <li>
                        Unduh
                        <a href="{{ route('admin.pic.interview.hr-scores.template', array_filter(['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id'), 'selection_group_id' => request('selection_group_id')])) }}"
                           class="font-bold text-emerald-700 underline">template Excel</a>{{ request('selection_group_id') ? ' (kelompok yang sedang difilter)' : '' }}.
                    </li>
                    <li>Isi total skor HR 1 dan HR 2 dari lembar A3, masing-masing 0&ndash;30.</li>
                    <li>Unggah filenya, lalu periksa pratinjau sebelum disimpan.</li>
                </ol>

                <form action="{{ route('admin.pic.interview.hr-scores.import.preview') }}" method="POST" enctype="multipart/form-data" class="mt-5">
                    @csrf
                    <input type="hidden" name="admission_wave_id" value="{{ $selectedWaveId }}">
                    <label for="import-hr-file" class="text-xs font-bold text-slate-700">File Excel (.xlsx, .xls)</label>
                    <input id="import-hr-file" type="file" name="file" accept=".xlsx,.xls" required
                           class="mt-1.5 block w-full cursor-pointer rounded-xl border border-slate-300 bg-slate-50 text-xs text-slate-500 file:mr-3 file:border-0 file:bg-emerald-50 file:px-4 file:py-2.5 file:text-xs file:font-bold file:text-emerald-700">
                    <p class="mt-1.5 text-[11px] text-slate-500">Sel nilai yang kosong dilewati dan tidak menghapus nilai yang sudah tersimpan.</p>

                    <div class="mt-5 flex justify-end gap-2.5">
                        <button type="button" @click="importOpen = false" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-emerald-700">Unggah &amp; Periksa</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Filter & Action Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <form action="{{ route('admin.pic.interview.hr-scores') }}" method="GET" class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <input type="hidden" name="score_status" value="{{ $scoreFilter }}">

            <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:items-center">
                {{-- Gelombang --}}
                <div class="min-w-[180px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Gelombang</label>
                    <select name="admission_wave_id" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-indigo-600">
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
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-indigo-600">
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
                               class="w-full rounded-xl border border-slate-300 bg-white pl-8 pr-3 py-2 text-xs font-medium text-slate-800 outline-none focus:border-indigo-600">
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
                        <a href="{{ route('admin.pic.interview.hr-scores', ['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')]) }}"
                           class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            {{-- Info Petunjuk Input --}}
            <div class="text-xs text-slate-500 italic max-w-xs text-right hidden lg:block">
                *Skor tiap HR diinput dalam skala <strong>0 – 30</strong>. Rata-rata & konversi skala 100 dihitung otomatis.
            </div>
        </form>

        {{-- Filter Tabs Status Nilai --}}
        <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
            <a href="{{ request()->fullUrlWithQuery(['score_status' => 'all']) }}"
               class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua Peserta ({{ $totalCount }})
            </a>
            <a href="{{ request()->fullUrlWithQuery(['score_status' => 'unscored']) }}"
               class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'unscored' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                Belum Diinput ({{ $unscoredCount }})
            </a>
            <a href="{{ request()->fullUrlWithQuery(['score_status' => 'scored']) }}"
               class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $scoreFilter === 'scored' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                Sudah Diinput ({{ $scoredCount }})
            </a>
        </div>
    </div>

    {{-- Main Batch Input Form --}}
    <form id="form-batch-hr" action="{{ route('admin.pic.interview.hr-scores.update') }}" method="POST">
        @csrf

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 font-bold text-slate-700">
                            <th class="px-3 py-3.5 w-12 text-center">No</th>
                            <th class="px-3 py-3.5 w-24">No. Peserta</th>
                            <th class="px-3 py-3.5 min-w-[200px]">Calon Mahasiswa</th>
                            <th class="px-3 py-3.5 min-w-[130px]">Pilihan Prodi</th>
                            <th class="px-3 py-3.5 w-24 text-center">Notulensi</th>
                            <th class="px-3 py-3.5 w-40 text-center bg-indigo-50/50 border-x border-indigo-100">
                                Skor HR 1 (0–30)
                            </th>
                            <th class="px-3 py-3.5 w-40 text-center bg-indigo-50/50 border-r border-indigo-100">
                                Skor HR 2 (0–30)
                            </th>
                            <th class="px-3 py-3.5 w-32 text-center">Hasil Skor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($applicants as $index => $app)
                            @php
                                $itw = $app->interview;
                                $hr1Score = $itw?->interviewer_1_score;
                                $hr2Score = $itw?->interviewer_2_score;
                                $actual = $itw?->actual_score;
                                $finalPct = $itw?->final_percentage;
                                $isScored = $hr1Score !== null || $hr2Score !== null;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition {{ $isScored ? 'bg-emerald-50/15' : '' }}">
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
                                    @if($itw?->recommendedStudyProgram)
                                        <div class="text-[10px] font-bold text-indigo-600 mt-0.5">
                                            Alih &rarr; {{ $itw->recommendedStudyProgram->code }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Status Notulensi Dosen --}}
                                <td class="px-3 py-3 text-center">
                                    @if($itw && $itw->status === 'completed')
                                        <button type="button"
                                                onclick="openNotesModal(@js($app->full_name), @js($app->selection_number), @js([
                                                    'dosen' => $itw->interviewer_dosen_name ?: '-',
                                                    'room' => $itw->room_number ?: '-',
                                                    'career' => $itw->career_interest_label,
                                                    'rekomendasi' => $itw->recommendedStudyProgram?->name,
                                                    'intro' => $itw->introduction_notes,
                                                    'strengths' => $itw->strengths_notes,
                                                    'weaknesses' => $itw->weaknesses_notes,
                                                    'failure' => $itw->failure_notes,
                                                    'project' => $itw->project_notes,
                                                    'industry' => $itw->industry_notes,
                                                    'general' => $itw->general_notes,
                                                ]))"
                                                class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-bold transition {{ (int)$itw->room_number === 2 ? 'bg-purple-50 border border-purple-200 text-purple-700 hover:bg-purple-100' : 'bg-blue-50 border border-blue-200 text-blue-700 hover:bg-blue-100' }}"
                                                style="{{ (int)$itw->room_number === 2 ? 'background-color: #faf5ff; border-color: #e9d5ff; color: #7c3aed;' : 'background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8;' }}">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>R{{ $itw->room_number }}</span>
                                        </button>
                                    @elseif($itw && $itw->status === 'in_progress')
                                        @if((int)$itw->room_number === 2)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-purple-100 px-2 py-0.5 text-[10px] font-bold text-purple-800 animate-pulse border border-purple-200" style="background-color: #f3e8ff; color: #6b21a8;">
                                                Sedang R2
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-800 animate-pulse border border-blue-200" style="background-color: #dbeafe; color: #1e40af;">
                                                Sedang R1
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-slate-300 text-[11px] italic">Belum diuji</span>
                                    @endif
                                </td>

                                {{-- HR 1 Score Input (Direct) --}}
                                <td class="px-3 py-3 bg-indigo-50/20 border-x border-indigo-100 text-center">
                                    <div class="relative max-w-[130px] mx-auto">
                                        <input type="number"
                                               step="0.1"
                                               min="0"
                                               max="30"
                                               id="hr1-{{ $app->id }}"
                                               name="scores[{{ $app->id }}][interviewer_1_score]"
                                               value="{{ $hr1Score !== null ? $hr1Score : '' }}"
                                               placeholder="0 - 30"
                                               oninput="recalcRow({{ $app->id }})"
                                               class="score-input w-full rounded-xl border border-slate-300 bg-white px-3 py-2 pr-7 text-xs font-bold text-slate-900 text-center outline-none focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition">
                                        <span class="absolute right-2.5 top-2.5 text-[10px] text-slate-400 font-medium">/30</span>
                                    </div>
                                </td>

                                {{-- HR 2 Score Input (Direct) --}}
                                <td class="px-3 py-3 bg-indigo-50/20 border-r border-indigo-100 text-center">
                                    <div class="relative max-w-[130px] mx-auto">
                                        <input type="number"
                                               step="0.1"
                                               min="0"
                                               max="30"
                                               id="hr2-{{ $app->id }}"
                                               name="scores[{{ $app->id }}][interviewer_2_score]"
                                               value="{{ $hr2Score !== null ? $hr2Score : '' }}"
                                               placeholder="0 - 30"
                                               oninput="recalcRow({{ $app->id }})"
                                               class="score-input w-full rounded-xl border border-slate-300 bg-white px-3 py-2 pr-7 text-xs font-bold text-slate-900 text-center outline-none focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition">
                                        <span class="absolute right-2.5 top-2.5 text-[10px] text-slate-400 font-medium">/30</span>
                                    </div>
                                </td>

                                {{-- Live Calculated Result --}}
                                <td class="px-3 py-3 text-center">
                                    <div class="inline-flex flex-col items-center">
                                        <div class="font-mono font-black text-xs text-slate-900" id="actual-{{ $app->id }}">
                                            {{ $actual !== null ? number_format($actual, 2) : '-' }}
                                        </div>
                                        <div class="text-[10px] font-bold text-emerald-600 mt-0.5" id="pct-{{ $app->id }}">
                                            @if($finalPct !== null)
                                                {{ number_format($finalPct, 2) }}
                                            @else
                                                <span class="text-slate-300">-</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-slate-400">
                                    Tidak ada calon mahasiswa yang sesuai dengan filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($applicants->hasPages())
                <div class="border-t border-slate-200 bg-white px-4 py-3">
                    {{ $applicants->links() }}
                </div>
            @endif
        </div>

        {{-- Floating Bottom Action Bar --}}
        <div class="sticky bottom-4 z-20 mt-4 rounded-2xl border border-slate-300 bg-white/95 backdrop-blur-md p-4 shadow-lg flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-2 text-xs text-slate-600">
                <span class="flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                <span>Menampilkan <strong>{{ $applicants->count() }}</strong> peserta pada halaman ini. Tekan <strong>Tab</strong> atau <strong>Enter</strong> untuk berpindah kolom skor.</span>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('admin.pic.interview.hr-scores', ['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id')]) }}"
                   class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </a>

                <button type="submit"
                        class="rounded-xl bg-emerald-600 px-6 py-2.5 text-xs font-bold text-white shadow-md hover:bg-emerald-700 transition flex items-center gap-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Simpan Nilai HR Industri</span>
                </button>
            </div>
        </div>
    </form>

</div>

{{-- Modal Popup Notulensi Dosen --}}
<div id="notes-modal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="w-full max-w-2xl rounded-2xl bg-white shadow-xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900" id="modal-title">Notulensi Wawancara Dosen</h3>
                <p class="text-xs text-slate-500" id="modal-subtitle">-</p>
            </div>
            <button type="button" onclick="closeNotesModal()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="overflow-y-auto p-5 space-y-4 text-xs" id="modal-content">
            <!-- Modal Body injected by JS -->
        </div>

        <div class="border-t border-slate-200 px-5 py-3 text-right bg-slate-50">
            <button type="button" onclick="closeNotesModal()" class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white hover:bg-slate-700">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    // Live calculation for row
    function recalcRow(appId) {
        const hr1Input = document.getElementById('hr1-' + appId);
        const hr2Input = document.getElementById('hr2-' + appId);
        const actualEl = document.getElementById('actual-' + appId);
        const pctEl = document.getElementById('pct-' + appId);

        const v1 = parseFloat(hr1Input.value);
        const v2 = parseFloat(hr2Input.value);

        let actual = null;
        if (!isNaN(v1) && !isNaN(v2)) {
            actual = (v1 + v2) / 2;
        } else if (!isNaN(v1)) {
            actual = v1;
        } else if (!isNaN(v2)) {
            actual = v2;
        }

        if (actual !== null) {
            const pct = ((actual / 30) * 100).toFixed(2);
            actualEl.textContent = actual.toFixed(2);
            pctEl.innerHTML = `<span class="text-emerald-700 font-bold">${pct}</span>`;
        } else {
            actualEl.textContent = '-';
            pctEl.innerHTML = '<span class="text-slate-300">-</span>';
        }
    }

    // Modal Notulensi Dosen
    function openNotesModal(name, no, data) {
        document.getElementById('modal-title').textContent = 'Notulensi: ' + name;
        document.getElementById('modal-subtitle').textContent = (no ? 'No. ' + no + ' • ' : '') + 'Dosen: ' + data.dosen + ' (Ruang ' + data.room + ')';

        const content = document.getElementById('modal-content');
        content.innerHTML = `
            <div class="grid grid-cols-2 gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Minat Karir</span>
                    <strong class="text-slate-800 text-xs">${data.career || '-'}</strong>
                </div>
                <div>
                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Rekomendasi Alih Prodi</span>
                    <strong class="text-slate-800 text-xs">${data.rekomendasi ? 'Alih ke: ' + data.rekomendasi : 'Tetap Pilihan 1'}</strong>
                </div>
            </div>

            <div class="space-y-3">
                ${renderNoteBlock('Perkenalan & Minat Masuk Polmind', data.intro)}
                ${renderNoteBlock('Kelebihan / Potensi Diri', data.strengths)}
                ${renderNoteBlock('Kelemahan / Hal yang Perlu Ditingkatkan', data.weaknesses)}
                ${renderNoteBlock('Kegagalan & Cara Mengatasi', data.failure)}
                ${renderNoteBlock('Projek / Karya / Pengalaman Berkesan', data.project)}
                ${renderNoteBlock('Tanggapan Terhadap Dunia Industri (Shift, Disiplin, Lembur)', data.industry)}
                ${renderNoteBlock('Catatan Umum / Rekomendasi Pewawancara', data.general)}
            </div>
        `;

        document.getElementById('notes-modal').classList.remove('hidden');
    }

    function renderNoteBlock(title, text) {
        if (!text) return '';
        return `
            <div class="p-3 rounded-xl border border-slate-200 bg-white">
                <span class="font-bold text-slate-700 block mb-1">${title}</span>
                <p class="text-slate-600 whitespace-pre-line">${escapeHtml(text)}</p>
            </div>
        `;
    }

    function escapeHtml(str) {
        return str.replace(/[&<>'"]/g, tag => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#39;',
            '"': '&quot;'
        }[tag] || tag));
    }

    function closeNotesModal() {
        document.getElementById('notes-modal').classList.add('hidden');
    }

    // Enter to next input field
    document.addEventListener('DOMContentLoaded', function () {
        const scoreInputs = Array.from(document.querySelectorAll('.score-input'));
        scoreInputs.forEach((input, idx) => {
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (scoreInputs[idx + 1]) {
                        scoreInputs[idx + 1].focus();
                        scoreInputs[idx + 1].select();
                    }
                }
            });
        });
    });
</script>
@endsection
