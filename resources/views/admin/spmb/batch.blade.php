@extends('layouts.admin')

@section('title', 'Batch & Kehadiran')
@section('page_title', 'Batch & Kehadiran')
@section('page_subtitle', 'Seleksi · Bagi gelombang menjadi beberapa batch tes, tandai kehadiran, dan atur tes susulan.')

@section('content')
@php
    $field = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-polmind-blue focus:ring-4 focus:ring-blue-100';
    $label = 'text-xs font-semibold text-slate-600';
    $attendanceClasses = [
        'hadir' => 'bg-green-100 text-green-700',
        'sebagian' => 'bg-amber-100 text-amber-800',
        'tidak_hadir' => 'bg-red-100 text-red-700',
    ];
    $number = fn ($sequence) => \App\Services\SelectionNumber::format($selectedWave, $sequence);
@endphp

<div class="space-y-6">
    @include('admin.spmb.partials.header')

    @if($selectedWave)
        @if($unscheduled)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                <span class="font-semibold">{{ $unscheduled }} camaba {{ $selectedWave->name }} sudah bayar formulir tetapi belum dijadwalkan.</span>
                <a href="{{ route('admin.spmb.numbers.index', ['gelombang' => $selectedWave->id, 'batch' => $selectedBatch->id]) }}" class="font-semibold text-polmind-blue underline">Beri nomor peserta</a>
                untuk memasukkannya ke {{ $selectedBatch->name }}.
            </div>
        @endif

        {{-- Daftar batch --}}
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm" x-data="{ adding: {{ old('_form') === 'batch-create' ? 'true' : 'false' }} }">
            <div class="flex flex-col justify-between gap-4 border-b border-slate-200 p-6 md:flex-row md:items-center">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Batch {{ $selectedWave->name }}</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">
                        Tiap batch punya jadwal, PIC, kelompok, range nomor, dan tanggal pengumuman sendiri. Satu peserta hanya berada di satu batch.
                    </p>
                </div>
                <button type="button" @click="adding = ! adding" class="shrink-0 rounded-lg bg-polmind-yellow px-5 py-3 text-sm font-semibold text-polmind-blue-dark hover:brightness-95"
                        x-text="adding ? 'Tutup Form' : 'Tambah Batch'">Tambah Batch</button>
            </div>

            <form x-show="adding" x-cloak action="{{ route('admin.spmb.batches.store', $selectedWave) }}" method="POST" class="border-b border-slate-200 bg-slate-50 p-6">
                @csrf
                <input type="hidden" name="_form" value="batch-create">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="batch-name" class="{{ $label }}">Nama batch</label>
                        <input id="batch-name" type="text" name="name" maxlength="100" value="{{ old('name') }}" placeholder="Batch {{ $batches->max('number') + 1 }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="batch-start" class="{{ $label }}">Nomor peserta mulai</label>
                        <input id="batch-start" type="number" name="number_start" min="1" max="9900" value="{{ old('number_start', $nextRangeStart) }}" class="{{ $field }}">
                        <p class="mt-1 text-xs text-slate-500">Contoh {{ $nextRangeStart }} menjadi {{ $number($nextRangeStart) }}. Mitra mulai {{ $number($nextRangeStart + 100) }}.</p>
                    </div>
                    <label class="flex items-center gap-2 self-start pt-7 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="is_makeup" value="1" @checked(old('is_makeup')) class="h-4 w-4 rounded border-slate-300 text-polmind-blue">
                        Khusus tes susulan
                    </label>
                </div>
                <div class="mt-4 flex justify-end">
                    <button type="submit" class="rounded-lg bg-polmind-blue px-5 py-3 text-sm font-semibold text-white">Simpan Batch</button>
                </div>
            </form>

            <div class="grid gap-4 p-6 md:grid-cols-2 xl:grid-cols-3">
                @foreach($batches as $batch)
                    @php
                        $count = $counts->get($batch->id, []);
                        $testDates = $batch->schedules->pluck('test_date')->filter()->sort()->values();
                    @endphp
                    <div x-data="{ editing: false }" class="flex flex-col rounded-xl border p-4 {{ $selectedBatch->is($batch) ? 'border-polmind-blue ring-2 ring-blue-100' : 'border-slate-200' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-slate-900">
                                    {{ $batch->name }}
                                    @if($batch->is_makeup)
                                        <span class="ml-1 rounded-full bg-purple-100 px-2 py-0.5 text-[11px] font-bold text-purple-700">Susulan</span>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    Tes: {{ \App\Models\AdmissionWave::formatDateRange($testDates->first(), $testDates->last()) }} · mulai {{ $number($batch->number_start) }}
                                </p>
                            </div>
                            <p class="text-right text-2xl font-bold tabular-nums text-slate-900">{{ $count['total'] ?? 0 }}<span class="block text-[11px] font-medium text-slate-500">peserta</span></p>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-1.5 text-[11px] font-semibold">
                            @foreach(\App\Models\Applicant::ATTENDANCES as $key => $attendanceLabel)
                                @if($count[$key] ?? 0)
                                    <span class="rounded-full px-2 py-0.5 {{ $attendanceClasses[$key] }}">{{ $count[$key] }} {{ mb_strtolower($attendanceLabel) }}</span>
                                @endif
                            @endforeach
                            @if($count['belum'] ?? 0)
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600">{{ $count['belum'] }} belum ditandai</span>
                            @endif
                        </div>

                        <div class="mt-auto flex flex-wrap gap-2 pt-4 text-xs font-semibold">
                            <a href="{{ route('admin.spmb.batches.index', ['gelombang' => $selectedWave->id, 'batch' => $batch->id]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700 hover:bg-slate-50">Peserta</a>
                            <a href="{{ route('admin.spmb.schedules.index', ['gelombang' => $selectedWave->id, 'batch' => $batch->id]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700 hover:bg-slate-50">Jadwal</a>
                            <button type="button" @click="editing = ! editing" class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-polmind-blue">Edit</button>
                            @if(! $batch->isFirst() && empty($count['total']))
                                <form action="{{ route('admin.spmb.batches.destroy', $batch) }}" method="POST" onsubmit="return confirm(@js('Hapus ' . $batch->name . ' beserta jadwal dan kelompoknya?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-red-600 hover:bg-red-50">Hapus</button>
                                </form>
                            @endif
                        </div>

                        <form x-show="editing" x-cloak action="{{ route('admin.spmb.batches.update', $batch) }}" method="POST" class="mt-4 space-y-3 border-t border-slate-200 pt-4">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="batch-name-{{ $batch->id }}" class="{{ $label }}">Nama batch</label>
                                <input id="batch-name-{{ $batch->id }}" type="text" name="name" maxlength="100" required value="{{ $batch->name }}" class="{{ $field }}">
                            </div>
                            <div>
                                <label for="batch-start-{{ $batch->id }}" class="{{ $label }}">Nomor peserta mulai</label>
                                <input id="batch-start-{{ $batch->id }}" type="number" name="number_start" min="1" max="9900" required value="{{ $batch->number_start }}" class="{{ $field }}">
                                <p class="mt-1 text-xs text-slate-500">Nomor yang sudah diberikan tidak berubah sampai disusun ulang.</p>
                            </div>
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="is_makeup" value="1" @checked($batch->is_makeup) class="h-4 w-4 rounded border-slate-300 text-polmind-blue">
                                Khusus tes susulan
                            </label>
                            <button type="submit" class="w-full rounded-lg bg-polmind-blue px-4 py-2.5 text-sm font-semibold text-white">Simpan</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Kehadiran peserta --}}
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-4 border-b border-slate-200 p-6 lg:flex-row lg:items-end">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Peserta {{ $selectedBatch->name }}</h2>
                    <p class="mt-1 max-w-xl text-sm leading-6 text-slate-600">
                        Tandai yang tidak hadir agar muncul di bagian "Belum Tes Seleksi" sidang pleno, lalu pindahkan ke batch berikutnya.
                    </p>
                </div>
                <form method="GET" action="{{ route('admin.spmb.batches.index') }}" class="flex flex-wrap items-end gap-2">
                    <input type="hidden" name="gelombang" value="{{ $selectedWave->id }}">
                    <input type="hidden" name="batch" value="{{ $selectedBatch->id }}">
                    <div>
                        <label for="filter-kehadiran" class="{{ $label }}">Kehadiran</label>
                        <select id="filter-kehadiran" name="kehadiran" onchange="this.form.submit()" class="{{ $field }}">
                            <option value="">Semua</option>
                            <option value="belum" @selected(($filters['kehadiran'] ?? '') === 'belum')>Belum ditandai</option>
                            @foreach(\App\Models\Applicant::ATTENDANCES as $key => $attendanceLabel)
                                <option value="{{ $key }}" @selected(($filters['kehadiran'] ?? '') === $key)>{{ $attendanceLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filter-keyword" class="{{ $label }}">Nama</label>
                        <input id="filter-keyword" type="search" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="Cari nama" class="{{ $field }}">
                    </div>
                    <button type="submit" class="rounded-lg bg-polmind-blue px-4 py-2.5 text-sm font-semibold text-white">Cari</button>
                </form>
            </div>

            <form id="batch-participants" action="{{ route('admin.spmb.batches.attendance', $selectedBatch) }}" method="POST"
                  x-data="{ selected: [], all: @js($participants->pluck('id')) }">
                @csrf
                @method('PATCH')

                @if($participants->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-6 py-3 text-xs font-semibold">
                        <span class="mr-1 text-sm font-normal text-slate-600"><span class="font-bold text-slate-900" x-text="selected.length">0</span> dipilih</span>
                        @foreach(['hadir' => 'border-green-200 text-green-700 hover:bg-green-50', 'sebagian' => 'border-amber-200 text-amber-800 hover:bg-amber-50', 'tidak_hadir' => 'border-red-200 text-red-600 hover:bg-red-50'] as $key => $class)
                            <button type="submit" name="attendance" value="{{ $key }}" :disabled="selected.length === 0"
                                    class="rounded-lg border bg-white px-3 py-2 disabled:cursor-not-allowed disabled:opacity-50 {{ $class }}">{{ \App\Models\Applicant::ATTENDANCES[$key] }}</button>
                        @endforeach
                        <button type="submit" name="attendance" value="hapus" :disabled="selected.length === 0"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Hapus tanda</button>

                        @if($batches->count() > 1)
                            <span class="mx-1 hidden h-6 w-px bg-slate-300 sm:block"></span>
                            <select name="target" aria-label="Batch tujuan" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                                @foreach($batches->reject(fn ($batch) => $batch->is($selectedBatch)) as $batch)
                                    <option value="{{ $batch->id }}">{{ $batch->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" formaction="{{ route('admin.spmb.batches.move', $selectedWave) }}" :disabled="selected.length === 0"
                                    onclick="return confirm('Pindahkan peserta terpilih? Mereka mendapat nomor peserta baru, jadi kartu pesertanya perlu dicetak ulang.')"
                                    class="rounded-lg bg-polmind-blue px-3 py-2 text-white disabled:cursor-not-allowed disabled:opacity-50">Pindahkan</button>
                        @endif
                    </div>
                @endif

                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs text-slate-500 [&_th]:px-5 [&_th]:py-3 [&_th]:font-medium">
                            <tr>
                                <th class="w-10">
                                    <input type="checkbox" aria-label="Pilih semua" :checked="all.length && selected.length === all.length"
                                           @change="selected = $event.target.checked ? [...all] : []" class="rounded border-slate-300 text-polmind-blue">
                                </th>
                                <th class="w-28">No. Peserta</th>
                                <th>Nama</th>
                                <th>Prodi</th>
                                <th>Kelompok</th>
                                <th>Kehadiran</th>
                                <th>Tes</th>
                            </tr>
                        </thead>
                        <tbody class="table-zebra">
                            @forelse($participants as $applicant)
                                @php $status = $progress[$applicant->id]; @endphp
                                <tr>
                                    <td class="px-5 py-3">
                                        <input type="checkbox" name="applicants[]" value="{{ $applicant->id }}" x-model.number="selected"
                                               aria-label="Pilih {{ $applicant->full_name }}" class="rounded border-slate-300 text-polmind-blue">
                                    </td>
                                    <td class="px-5 py-3 text-base font-bold tabular-nums text-polmind-blue">{{ $applicant->selection_number ?? '-' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="font-semibold text-slate-800">{{ $applicant->full_name }}</span>
                                        @include('admin.spmb.partials.batch-history', ['histories' => $applicant->selectionBatchHistories])
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $applicant->studyProgram?->code ?? '-' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $applicant->selectionGroup?->name ?? '-' }}</td>
                                    <td class="px-5 py-3">
                                        @if($applicant->selection_attendance)
                                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $attendanceClasses[$applicant->selection_attendance] }}">{{ \App\Models\Applicant::ATTENDANCES[$applicant->selection_attendance] }}</span>
                                        @else
                                            <span class="text-xs text-slate-500">Belum ditandai</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-xs">
                                        @if($status['tested'])
                                            <span class="font-semibold text-green-700">Sudah tes</span>
                                        @else
                                            <span class="text-slate-600">{{ \App\Services\SelectionProgress::REASONS[$status['reason']] }}</span>
                                            @if($status['missing'])
                                                <span class="block text-[11px] text-slate-500">Belum: {{ implode(', ', $status['missing']) }}</span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada peserta yang sesuai di {{ $selectedBatch->name }}.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
