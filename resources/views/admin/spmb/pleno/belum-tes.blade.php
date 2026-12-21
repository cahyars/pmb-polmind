{{-- Bagian "Belum tes seleksi" di sidang pleno: siapa, alasannya, dan pemindahan ke batch/susulan berikutnya. --}}
@php
    $reasonClasses = [
        'unscheduled' => 'bg-slate-100 text-slate-700',
        'waiting' => 'bg-blue-100 text-polmind-blue',
        'absent' => 'bg-red-100 text-red-700',
        'partial' => 'bg-amber-100 text-amber-800',
        'overdue' => 'bg-orange-100 text-orange-800',
    ];
    $sectionUrl = fn (array $query = []) => route('admin.spmb.pleno.index', array_filter([
        'bagian' => 'belum',
        'admission_wave_id' => $selectedWaveId,
        'selection_batch_id' => $selectedBatchId,
    ] + $query));
@endphp

<div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="flex flex-col gap-4 border-b border-slate-200 p-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="text-sm font-bold text-slate-800">Belum Tes Seleksi</h2>
            <p class="mt-1 max-w-2xl text-xs leading-5 text-slate-600">
                Sudah bayar formulir tetapi belum selesai tes, sehingga belum bisa diputuskan. Centang peserta untuk memasukkannya ke batch atau tes susulan berikutnya.
            </p>
        </div>

        <form action="{{ route('admin.spmb.pleno.index') }}" method="GET" class="flex flex-wrap gap-3">
            <input type="hidden" name="bagian" value="belum">
            <div class="min-w-[160px]">
                <label for="untested-wave" class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Gelombang</label>
                <select id="untested-wave" name="admission_wave_id" onchange="this.form.submit()"
                        class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                    @foreach($waves as $w)
                        <option value="{{ $w->id }}" @selected($selectedWaveId == $w->id)>{{ $w->name }}</option>
                    @endforeach
                </select>
            </div>
            @include('admin.pic.partials.batch-filter')
        </form>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-slate-200 px-5 py-3">
        <a href="{{ $sectionUrl() }}"
           class="rounded-full px-3 py-1.5 text-xs font-bold {{ $reasonFilter ? 'bg-slate-100 text-slate-600 hover:bg-slate-200' : 'bg-slate-800 text-white' }}">Semua ({{ $untestedCounts->sum() }})</a>
        @foreach(\App\Services\SelectionProgress::REASONS as $reason => $label)
            @if($untestedCounts[$reason])
                <a href="{{ $sectionUrl(['alasan' => $reason]) }}"
                   class="rounded-full px-3 py-1.5 text-xs font-bold {{ $reasonFilter === $reason ? 'bg-slate-800 text-white' : $reasonClasses[$reason] }}">{{ $label }} ({{ $untestedCounts[$reason] }})</a>
            @endif
        @endforeach
    </div>

    <form action="{{ $wave ? route('admin.spmb.batches.move', $wave) : '#' }}" method="POST"
          x-data="{ selected: [], all: @js($untested->pluck('id')) }">
        @csrf
        @method('PATCH')

        @if($untested->isNotEmpty())
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 bg-slate-50 px-5 py-3 text-xs">
                <span class="text-slate-600"><span class="font-bold text-slate-900" x-text="selected.length">0</span> dipilih</span>
                <select name="target" required aria-label="Batch tujuan" class="rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-700">
                    <option value="">Masukkan ke…</option>
                    @foreach($batches as $batchOption)
                        <option value="{{ $batchOption->id }}">{{ $batchOption->name }}{{ $batchOption->lastTestDate() ? ' · ' . $batchOption->lastTestDate()->format('d/m/Y') : ' · jadwal belum diisi' }}</option>
                    @endforeach
                </select>
                <button type="submit" :disabled="selected.length === 0"
                        class="rounded-lg bg-polmind-blue px-4 py-2 font-bold text-white disabled:cursor-not-allowed disabled:opacity-50">Pindahkan</button>
                <a href="{{ route('admin.spmb.batches.index', ['gelombang' => $selectedWaveId]) }}" class="font-semibold text-polmind-blue underline">Buat batch baru</a>
            </div>
        @endif

        <div class="relative overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 text-slate-500 [&_th]:px-4 [&_th]:py-3 [&_th]:font-semibold">
                    <tr>
                        <th class="w-10">
                            <input type="checkbox" aria-label="Pilih semua" :checked="all.length && selected.length === all.length"
                                   @change="selected = $event.target.checked ? [...all] : []" class="rounded border-slate-300 text-polmind-blue">
                        </th>
                        <th>No. Peserta</th>
                        <th>Nama</th>
                        <th>Prodi</th>
                        <th>No. HP</th>
                        <th>Batch</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($untested as $applicant)
                        @php $status = $progress[$applicant->id]; @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <input type="checkbox" name="applicants[]" value="{{ $applicant->id }}" x-model.number="selected"
                                       aria-label="Pilih {{ $applicant->full_name }}" class="rounded border-slate-300 text-polmind-blue">
                            </td>
                            <td class="px-4 py-3 font-bold tabular-nums text-slate-800">{{ $applicant->selection_number ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="block font-bold text-slate-900">{{ $applicant->full_name }}</span>
                                <span class="text-[11px] text-slate-500">{{ $applicant->education?->school_name ?? '-' }}</span>
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-700">{{ $applicant->studyProgram?->code ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $applicant->phone ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $applicant->selectionBatch?->name ?? '-' }}
                                @include('admin.spmb.partials.batch-history', ['histories' => $applicant->selectionBatchHistories])
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $reasonClasses[$status['reason']] }}">{{ \App\Services\SelectionProgress::REASONS[$status['reason']] }}</span>
                                @if($status['missing'])
                                    <span class="mt-1 block text-[11px] text-slate-500">Belum: {{ implode(', ', $status['missing']) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-slate-500">Semua peserta sudah tes seleksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>
</div>
