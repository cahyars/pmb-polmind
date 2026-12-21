@extends('layouts.admin')

@section('title', 'Pratinjau Import Nilai ' . $component->name)
@section('page_title', 'Pratinjau Import Nilai: ' . $component->name)
@section('page_subtitle', 'Periksa hasil pembacaan berkas Excel sebelum disimpan secara permanen ke sistem PMB.')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb Navigation --}}
    <div class="flex items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('admin.pic.index', ['component_id' => $component->id, 'admission_wave_id' => $wave->id]) }}" class="hover:text-polmind-blue">
            Penilaian {{ $component->name }}
        </a>
        <span>/</span>
        <span class="text-slate-800">Pratinjau Import Excel</span>
    </div>

    {{-- Header Card --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-polmind-blue font-bold border border-blue-100 shadow-xs">
                    <svg class="h-6 w-6 text-polmind-blue" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-slate-800">Pratinjau Data Nilai {{ $component->name }} ({{ $component->code }})</h2>
                        <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-polmind-blue">
                            Sheet: {{ $preview['sheet_name'] }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Berkas: <strong class="text-slate-700">{{ $fileName }}</strong> · Gelombang {{ $wave->wave_number }} ({{ $wave->name }})
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('admin.pic.index', ['component_id' => $component->id, 'admission_wave_id' => $wave->id]) }}"
                   class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition shadow-xs">
                    &larr; Batal & Kembali
                </a>
            </div>
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Total Baris Terdeteksi</span>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-slate-900">{{ $preview['summary']['total_rows'] }}</span>
                <span class="text-xs text-slate-400">Baris</span>
            </div>
        </div>

        <div class="rounded-2xl border border-green-200 bg-green-50/50 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-green-700 uppercase tracking-wider block">Siap Diimpor (Valid)</span>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-green-600">{{ $preview['summary']['valid_rows'] }}</span>
                <span class="text-xs text-green-600 font-semibold">Peserta cocok</span>
            </div>
        </div>

        <div class="rounded-2xl border {{ $preview['summary']['invalid_rows'] > 0 ? 'border-amber-200 bg-amber-50/50' : 'border-slate-200 bg-white' }} p-4 shadow-xs">
            <span class="text-[11px] font-bold {{ $preview['summary']['invalid_rows'] > 0 ? 'text-amber-700' : 'text-slate-500' }} uppercase tracking-wider block">Baris Bermasalah (Dilewati)</span>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-black {{ $preview['summary']['invalid_rows'] > 0 ? 'text-amber-600' : 'text-slate-400' }}">{{ $preview['summary']['invalid_rows'] }}</span>
                <span class="text-xs text-slate-400">Tidak cocok / kosong</span>
            </div>
        </div>
    </div>

    @if($preview['summary']['invalid_rows'] > 0)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-3.5 text-xs text-amber-800 flex items-start gap-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div>
                <strong>Perhatian:</strong> Terdapat {{ $preview['summary']['invalid_rows'] }} baris yang tidak cocok dengan pendaftar di gelombang ini atau data nilainya tidak valid. Baris tersebut akan <strong>otomatis dilewati</strong> saat Anda menekan tombol konfirmasi di bawah.
            </div>
        </div>
    @endif

    {{-- Tabel Preview --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-3 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                Daftar Hasil Pembacaan Berkas
            </h3>
            <span class="text-xs text-slate-500">
                Menampilkan {{ count($preview['rows']) }} baris
            </span>
        </div>

        <div class="relative overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-100/60 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                        <th class="py-3 px-3 text-center w-12">Baris</th>
                        <th class="py-3 px-3">Data di Excel</th>
                        <th class="py-3 px-3">Peserta PMB Cocok</th>
                        <th class="py-3 px-3 text-center w-28">Status</th>

                        @if($component->code === 'TPA')
                            <th class="py-3 px-3 text-center">Skor Aktual</th>
                            <th class="py-3 px-3 text-center">Skor Akhir</th>
                            <th class="py-3 px-3 text-center">Keterangan</th>
                        @elseif($component->code === 'FISIK')
                            <th class="py-3 px-3 text-center">Score (0-100)</th>
                            <th class="py-3 px-3 text-center">Putaran</th>
                            <th class="py-3 px-3 text-center">Lebih Jarak</th>
                            <th class="py-3 px-3">Keterangan</th>
                        @elseif($component->code === 'MCU')
                            <th class="py-3 px-3 text-center">Hasil MCU</th>
                            <th class="py-3 px-3">Catatan Medis</th>
                        @else
                            <th class="py-3 px-3 text-center">Nilai (0-100)</th>
                        @endif

                        <th class="py-3 px-3 text-center">Nilai Saat Ini (DB)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($preview['rows'] as $r)
                        <tr class="{{ $r['is_valid'] ? 'hover:bg-slate-50/50' : 'bg-red-50/40 text-slate-400' }}">
                            {{-- Baris Excel --}}
                            <td class="py-3 px-3 text-center font-mono text-[11px] text-slate-400">
                                #{{ $r['excel_row'] }}
                            </td>

                            {{-- Data di Excel --}}
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-800">{{ $r['excel_name'] }}</div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $r['excel_id'] }}</div>
                            </td>

                            {{-- Peserta PMB Cocok --}}
                            <td class="py-3 px-3">
                                @if($r['applicant_id'])
                                    <div class="font-bold text-slate-900">{{ $r['applicant_name'] }}</div>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="rounded bg-blue-50 px-1.5 py-0.5 font-mono text-[10px] font-bold text-polmind-blue">
                                            {{ $r['selection_number'] }}
                                        </span>
                                        <span class="text-[10px] text-slate-400">
                                            Prodi: {{ $r['study_program'] }}
                                        </span>
                                    </div>
                                @else
                                    <span class="italic text-red-500 font-medium">Tidak Ditemukan</span>
                                @endif
                            </td>

                            {{-- Status Validasi --}}
                            <td class="py-3 px-3 text-center">
                                @if($r['is_valid'])
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 border border-emerald-200">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Valid
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-bold text-red-700 border border-red-200" title="{{ $r['status_message'] }}">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                        {{ Str::limit($r['status_message'], 16) }}
                                    </span>
                                @endif
                            </td>

                            {{-- Data Spesifik Komponen --}}
                            @if($component->code === 'TPA')
                                <td class="py-3 px-3 text-center font-bold text-slate-800">
                                    {{ $r['payload']['raw_score'] !== null ? $r['payload']['raw_score'] : '-' }}
                                </td>
                                <td class="py-3 px-3 text-center font-black text-indigo-700 font-mono">
                                    {{ $r['payload']['score'] !== null ? number_format($r['payload']['score'], 2) : '-' }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if(($r['payload']['result_text'] ?? '') === 'LULUS')
                                        <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">LULUS</span>
                                    @elseif(($r['payload']['result_text'] ?? '') === 'TIDAK LULUS')
                                        <span class="rounded bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-800">TIDAK LULUS</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            @elseif($component->code === 'FISIK')
                                <td class="py-3 px-3 text-center font-bold text-slate-800">
                                    {{ $r['payload']['score'] !== null ? $r['payload']['score'] : '-' }}
                                </td>
                                <td class="py-3 px-3 text-center font-mono text-slate-700">
                                    {{ $r['payload']['laps'] !== null ? $r['payload']['laps'] : '-' }}
                                </td>
                                <td class="py-3 px-3 text-center font-mono text-slate-700">
                                    {{ $r['payload']['extra_distance'] ?: '-' }}
                                </td>
                                <td class="py-3 px-3 text-slate-600">
                                    {{ $r['payload']['notes'] ?: '-' }}
                                </td>
                            @elseif($component->code === 'MCU')
                                <td class="py-3 px-3 text-center">
                                    @if(strcasecmp($r['payload']['result_text'] ?? '', 'Fit') === 0)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">Fit</span>
                                    @elseif(strcasecmp($r['payload']['result_text'] ?? '', 'Fit with notes') === 0)
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">Fit with notes</span>
                                    @elseif(strcasecmp($r['payload']['result_text'] ?? '', 'Unfit') === 0)
                                        <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-[11px] font-bold text-red-800">Unfit</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-slate-600">
                                    {{ $r['payload']['notes'] ?: '-' }}
                                </td>
                            @else
                                <td class="py-3 px-3 text-center font-bold text-slate-800">
                                    {{ $r['payload']['score'] !== null ? $r['payload']['score'] : '-' }}
                                </td>
                            @endif

                            {{-- Data Database Saat Ini --}}
                            <td class="py-3 px-3 text-center text-[11px] text-slate-400">
                                @if($component->code === 'MCU')
                                    @if($r['current_db']['result_text'])
                                        <span class="font-medium text-slate-600">{{ $r['current_db']['result_text'] }}</span>
                                    @else
                                        <span class="text-slate-300 italic">Belum ada</span>
                                    @endif
                                @elseif($component->code === 'TPA')
                                    @if($r['current_db']['score'] !== null)
                                        <span class="font-bold text-slate-600">{{ number_format($r['current_db']['score'], 2) }}</span>
                                        <span class="text-[10px] text-slate-400">({{ $r['current_db']['raw_score'] ?? '-' }}/45)</span>
                                    @else
                                        <span class="text-slate-300 italic">Belum ada</span>
                                    @endif
                                @else
                                    @if($r['current_db']['score'] !== null)
                                        <span class="font-bold text-slate-600">{{ $r['current_db']['score'] }}</span>
                                    @else
                                        <span class="text-slate-300 italic">Belum ada</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-8 text-center text-slate-400 italic">
                                Tidak ada data yang ditemukan dalam file Excel ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer Konfirmasi Form --}}
        <div class="border-t border-slate-200 bg-slate-50 px-5 py-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-xs text-slate-500">
                Menyimpan data akan memperbarui skor <strong>{{ $component->name }}</strong> dan menghitung ulang skor akhir seleksi peserta.
            </div>

            <form action="{{ route('admin.pic.import.confirm') }}" method="POST" class="flex items-center gap-3">
                @csrf
                <input type="hidden" name="component_id" value="{{ $component->id }}">
                <input type="hidden" name="admission_wave_id" value="{{ $wave->id }}">
                <input type="hidden" name="verified_rows" value="{{ json_encode($preview['rows']) }}">

                <a href="{{ route('admin.pic.index', ['component_id' => $component->id, 'admission_wave_id' => $wave->id]) }}"
                   class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                    Batal
                </a>

                <button type="submit"
                        @disabled($preview['summary']['valid_rows'] === 0)
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-md hover:bg-emerald-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Konfirmasi & Simpan {{ $preview['summary']['valid_rows'] }} Nilai ke Sistem</span>
                </button>
            </form>
        </div>
    </div>

</div>
@endsection
