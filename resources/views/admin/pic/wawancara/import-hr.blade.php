@extends('layouts.admin')

@section('title', 'Pratinjau Import Nilai HR')
@section('page_title', 'Pratinjau Import Nilai HR')
@section('page_subtitle', 'Periksa dulu, nilai belum disimpan.')

@section('content')
@php
    $backUrl = route('admin.pic.interview.hr-scores', ['admission_wave_id' => $wave->id]);
    $score = fn ($value) => $value === null ? '-' : rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    $validRows = collect($preview['rows'])->where('status', 'valid');
    $overwriteCount = $validRows->where('overwrites', true)->count();
    $statusClasses = [
        'valid' => 'bg-green-100 text-green-700',
        'empty' => 'bg-slate-100 text-slate-600',
        'invalid' => 'bg-red-100 text-red-700',
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="truncate text-sm font-bold text-slate-800">{{ $fileName }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ $wave->name }} · Sheet {{ $preview['sheet'] }}</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs font-bold">
            <span class="rounded-full px-3 py-1 {{ $statusClasses['valid'] }}">{{ $preview['counts']['valid'] }} siap diimpor</span>
            <span class="rounded-full px-3 py-1 {{ $statusClasses['empty'] }}">{{ $preview['counts']['empty'] }} belum diisi</span>
            <span class="rounded-full px-3 py-1 {{ $statusClasses['invalid'] }}">{{ $preview['counts']['invalid'] }} bermasalah</span>
        </div>
    </div>

    @if($overwriteCount)
        <p class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-3.5 text-xs leading-5 text-amber-800">
            <strong>{{ $overwriteCount }} peserta</strong> sudah punya nilai HR yang berbeda dan akan ditimpa. Nilai lamanya dicoret di tabel.
        </p>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="relative overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-3 py-3 text-center">Baris</th>
                        <th class="px-3 py-3">Peserta</th>
                        <th class="px-3 py-3 text-center">HR 1</th>
                        <th class="px-3 py-3 text-center">HR 2</th>
                        <th class="px-3 py-3 text-center">Nilai Akhir</th>
                        <th class="px-3 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($preview['rows'] as $row)
                        <tr class="{{ $row['status'] === 'invalid' ? 'bg-red-50/40' : '' }}">
                            <td class="px-3 py-2.5 text-center text-slate-400">{{ $row['row'] }}</td>
                            <td class="px-3 py-2.5">
                                <span class="block font-bold text-slate-800">{{ $row['applicant']?->full_name ?? ($row['name'] ?: '-') }}</span>
                                <span class="text-[11px] text-slate-500">
                                    {{ $row['applicant']?->selection_number ?? ($row['number'] ?: '-') }}
                                    @if($row['applicant']) · {{ $row['applicant']->studyProgram?->code ?? '-' }} @endif
                                    @if($row['status'] === 'invalid' && $row['applicant'] && $row['name']) · di Excel: {{ $row['name'] }} @endif
                                </span>
                            </td>
                            @foreach([['hr1', 'old_hr1'], ['hr2', 'old_hr2']] as [$new, $old])
                                <td class="px-3 py-2.5 text-center font-bold text-slate-800">
                                    @if($row['status'] === 'valid' && $row[$new] !== null && $row[$old] !== null && $row[$new] !== (float) $row[$old])
                                        <s class="mr-1 font-medium text-slate-400">{{ $score($row[$old]) }}</s>
                                    @endif
                                    @if($row[$new] === null && $row[$old] !== null && $row['status'] !== 'invalid')
                                        <span class="font-medium text-slate-400" title="Kosong di Excel, nilai tersimpan dipertahankan">{{ $score($row[$old]) }}</span>
                                    @else
                                        {{ $score($row[$new]) }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-3 py-2.5 text-center font-bold text-emerald-700">{{ $score($row['final']) }}</td>
                            <td class="px-3 py-2.5">
                                <span class="inline-block rounded-lg px-2 py-0.5 text-[11px] font-bold {{ $statusClasses[$row['status']] }}">{{ $row['message'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada baris peserta di file ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form action="{{ route('admin.pic.interview.hr-scores.import.confirm') }}" method="POST"
              class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            @csrf
            <input type="hidden" name="admission_wave_id" value="{{ $wave->id }}">
            <input type="hidden" name="rows" value="{{ $validRows->map(fn ($row) => ['id' => $row['applicant']->id, 'hr1' => $row['hr1'], 'hr2' => $row['hr2']])->values()->toJson() }}">
            <p class="text-xs text-slate-500">Hanya baris berstatus "Siap diimpor" yang disimpan. Notulensi tidak berubah.</p>
            <div class="flex gap-2.5">
                <a href="{{ $backUrl }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Batal</a>
                <button type="submit" @disabled($validRows->isEmpty())
                        class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Simpan {{ $validRows->count() }} Nilai
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
