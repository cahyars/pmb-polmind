@extends('layouts.admin')

@section('title', 'Seleksi Camaba')
@section('page_title', 'Seleksi Camaba')
@section('page_subtitle', 'Kelola keputusan seleksi calon mahasiswa baru.')

@section('content')
@php
    $selectionLabels = [
        'belum_diseleksi' => 'Belum Diseleksi',
        'diterima' => 'Diterima',
        'cadangan' => 'Cadangan',
        'ditolak' => 'Ditolak',
    ];

    $selectionClasses = [
        'belum_diseleksi' => 'bg-slate-100 text-slate-600',
        'diterima' => 'bg-green-100 text-green-700',
        'cadangan' => 'bg-yellow-100 text-yellow-700',
        'ditolak' => 'bg-red-100 text-red-700',
    ];

    $invoiceStatusLabels = [
        'unpaid' => 'Belum Bayar',
        'waiting_verification' => 'Menunggu Verifikasi',
        'partial' => 'Belum Lunas',
        'paid' => 'Lunas',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];
@endphp

<div class="space-y-8" x-data="selectionModalManager()">

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-5 py-4 text-sm font-semibold text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Summary --}}
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['label' => 'Siap Seleksi', 'value' => $readySelection, 'desc' => 'Pembayaran formulir valid', 'class' => 'text-polmind-blue'],
            ['label' => 'Diterima', 'value' => $acceptedApplicants, 'desc' => 'Lolos seleksi', 'class' => 'text-green-700'],
            ['label' => 'Cadangan', 'value' => $reserveApplicants, 'desc' => 'Menunggu kuota', 'class' => 'text-yellow-700'],
            ['label' => 'Ditolak', 'value' => $rejectedApplicants, 'desc' => 'Tidak lolos', 'class' => 'text-red-700'],
        ] as $card)
            <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm font-semibold text-slate-500">{{ $card['label'] }}</p>
                <p class="mt-3 text-[28px] font-bold leading-tight {{ $card['class'] }}">{{ $card['value'] }}</p>
                <p class="mt-2 text-xs font-medium text-slate-500">{{ $card['desc'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Filter --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-5 md:flex-row md:items-center">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Filter Seleksi</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Cari dan filter camaba sebelum menentukan keputusan seleksi.
                </p>
            </div>

            <a href="{{ route('admin.spmb.prints.cards', array_filter(['study_program' => request('study_program')])) }}" target="_blank"
               class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-polmind-yellow px-5 py-3 text-sm font-bold text-polmind-blue-dark shadow-sm transition hover:brightness-95">
                <x-icon name="printer" class="h-5 w-5" stroke-width="2" />
                Cetak Kartu Peserta
            </a>
        </div>

        <form action="{{ route('admin.selections.index') }}" method="GET" class="mt-6 grid gap-5 md:grid-cols-2 xl:grid-cols-6">
            <div class="xl:col-span-2">
                <label class="text-sm font-semibold text-slate-700">Pencarian</label>
                <input type="text"
                       name="keyword"
                       value="{{ request('keyword') }}"
                       placeholder="Nama, nomor pendaftaran, NIK, sekolah..."
                       class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700">Program Studi</label>
                <select name="study_program"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua Prodi</option>
                    @foreach($studyPrograms as $program)
                        <option value="{{ $program->id }}" @selected(request('study_program') == $program->id)>
                            {{ $program->code }} - {{ $program->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700">Jalur</label>
                <select name="registration_path"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua Jalur</option>
                    @foreach(\App\Models\RegistrationPath::ordered() as $pathOption)
                        <option value="{{ $pathOption->code }}" @selected(request('registration_path') === $pathOption->code)>{{ $pathOption->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700">Kesiapan</label>
                <select name="ready_status"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua</option>
                    <option value="ready" @selected(request('ready_status') === 'ready')>Siap Seleksi (Sudah Bayar)</option>
                    <option value="not_ready" @selected(request('ready_status') === 'not_ready')>Belum Bayar Formulir</option>
                </select>
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700">Status Seleksi</label>
                <select name="status"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua Status</option>
                    @foreach($selectionLabels as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-3 xl:col-span-6">
                <button type="submit"
                        class="rounded-lg bg-polmind-blue px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-polmind-blue-dark">
                    Terapkan Filter
                </button>

                <a href="{{ route('admin.selections.index') }}"
                   class="rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 p-6 md:flex-row md:items-center">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Seleksi Camaba</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Klik Proses untuk input nilai per komponen tes dan menentukan keputusan. Nilai hanya untuk internal kampus.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form action="{{ route('admin.selections.sync-pleno') }}" method="POST"
                      onsubmit="return confirm('Sinkronkan seluruh keputusan seleksi dengan hasil rapat pleno sebelumnya? Status seleksi peserta akan otomatis ditetapkan sesuai rekomendasi pleno (Lolos/Cadangan/Ditolak) dan invoice daftar ulang akan dibuat.')">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-indigo-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Sinkron dari Hasil Pleno</span>
                    </button>
                </form>

                <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-polmind-blue">
                    {{ $applicants->total() }} Data
                </span>
            </div>
        </div>

        {{-- Desktop (xl ke atas) tabel tampil utuh tanpa scroll; di layar lebih kecil tabel digeser di dalam kartu, bukan seluruh halaman. --}}
        <div class="relative max-xl:overflow-x-auto">
        <table class="w-full text-left text-sm table-auto">
            <thead class="border-b border-slate-200 bg-white text-xs text-slate-500 [&_th]:font-semibold">
                <tr>
                    <th class="px-3.5 py-3 text-center w-10">No</th>
                    <th class="px-3.5 py-3 min-w-[150px]">Peserta</th>
                    <th class="px-3.5 py-3 min-w-[160px]">Asal Sekolah</th>
                    <th class="px-3.5 py-3 whitespace-nowrap">Pilihan Prodi</th>
                    <th class="px-3.5 py-3 whitespace-nowrap">Kelas</th>
                    <th class="px-3.5 py-3 whitespace-nowrap">Administrasi</th>
                    <th class="px-3.5 py-3 text-center whitespace-nowrap">Jalur Daftar</th>
                    <th class="px-3.5 py-3 min-w-[160px]">Status Seleksi</th>
                    <th class="px-3.5 py-3 text-right whitespace-nowrap w-20">Aksi</th>
                </tr>
            </thead>

            <tbody class="table-zebra">
                @forelse($applicants as $applicant)
                    @php
                        $selection = $applicant->selection;
                        $selectionStatus = $applicant->selection_status ?? 'belum_diseleksi';
                        $registrationPath = $applicant->registration_path ?? 'umum';
                        $isReadyForSelection = $applicant->payment_status === 'valid';
                        $acceptedChoice = $applicant->acceptedChoice();
                        $reRegistrationInvoice = $applicant->reRegistrationInvoice;
                        $hasReRegistrationActivity = filled($applicant->nim) || ($reRegistrationInvoice
                            && in_array($reRegistrationInvoice->status, ['waiting_verification', 'partial', 'paid']));
                        $plenoStatus = $selection?->pleno_status;
                        $plenoProdiCode = $selection?->plenoStudyProgram?->code ?? $applicant->studyProgram?->code ?? '-';

                        $defaultDecision = match (true) {
                            $acceptedChoice !== null => 'diterima_' . $acceptedChoice,
                            in_array($selectionStatus, ['cadangan', 'ditolak'], true) => $selectionStatus,
                            $plenoStatus === 'lolos' && $selection?->pleno_study_program_id == $applicant->second_study_program_id => 'diterima_2',
                            $plenoStatus === 'lolos' => 'diterima_1',
                            $plenoStatus === 'cadangan' => 'cadangan',
                            $plenoStatus === 'tidak_lolos' => 'ditolak',
                            default => 'diterima_1',
                        };

                        $appData = [
                            'id' => $applicant->id,
                            'rn' => $applicant->registration_number,
                            'sn' => $applicant->selection_number,
                            'name' => $applicant->full_name,
                            'school' => $applicant->education?->school_name ?? '-',
                            'wave' => $applicant->admissionWave?->name ?? '-',
                            'path' => $applicant->registration_path_label,
                            'isPrestasi' => $applicant->registration_path === 'prestasi',
                            'achievementLevel' => (string) ($applicant->achievement_level_id ?? ''),
                            'status' => $selectionStatus,
                            'prodi1' => $applicant->studyProgram ? $applicant->studyProgram->code . ' - ' . $applicant->studyProgram->degree . ' ' . $applicant->studyProgram->name : '-',
                            'prodi1Code' => $applicant->studyProgram?->code ?? '-',
                            'prodi2' => $applicant->secondStudyProgram ? $applicant->secondStudyProgram->code . ' - ' . $applicant->secondStudyProgram->degree . ' ' . $applicant->secondStudyProgram->name : null,
                            'prodi2Code' => $applicant->secondStudyProgram?->code,
                            'classType' => $applicant->classType?->name ?? '-',
                            'plenoStatus' => $plenoStatus,
                            'plenoProdi' => $plenoProdiCode,
                            'plenoNotes' => $selection?->pleno_notes ?? '',
                            'note' => $selection?->note ?? '',
                            'hasActivity' => $hasReRegistrationActivity,
                            'currentDecision' => $defaultDecision,
                            'decideUrl' => route('admin.selections.decide', $applicant),
                            'showUrl' => route('admin.selections.show', $applicant->registration_number),
                        ];
                    @endphp

                    <tr class="align-top transition hover:bg-slate-50">
                        {{-- 1. No --}}
                        <td class="px-3.5 py-3.5 text-center text-xs font-mono text-slate-400">
                            {{ $applicants->firstItem() + $loop->index }}
                        </td>

                        {{-- 2. Peserta (No Peserta & Nama) --}}
                        <td class="px-3.5 py-3.5">
                            @if($applicant->selection_number)
                                <span class="font-mono text-xs font-black text-polmind-blue block">
                                    {{ $applicant->selection_number }}
                                </span>
                            @else
                                <span class="font-mono text-[11px] text-slate-400 italic block">
                                    Belum ada no. tes
                                </span>
                            @endif
                            <p class="font-bold text-xs uppercase text-slate-900 leading-snug mt-0.5">
                                {{ $applicant->full_name }}
                            </p>
                        </td>

                        {{-- 3. Asal Sekolah --}}
                        <td class="px-3.5 py-3.5">
                            <span class="text-xs font-medium text-slate-700 block truncate max-w-[190px]" title="{{ $applicant->education?->school_name ?? '-' }}">
                                {{ $applicant->education?->school_name ?? '-' }}
                            </span>
                        </td>

                        {{-- 4. Pilihan Prodi --}}
                        <td class="px-3.5 py-3.5 whitespace-nowrap text-xs">
                            <p class="text-slate-500">1. <span class="font-bold text-slate-800">{{ $applicant->studyProgram?->code ?? '-' }}</span></p>
                            @if($applicant->secondStudyProgram)
                                <p class="mt-0.5 text-slate-500">2. <span class="font-bold text-slate-800">{{ $applicant->secondStudyProgram->code }}</span></p>
                            @endif
                        </td>

                        {{-- 5. Kelas --}}
                        <td class="px-3.5 py-3.5 whitespace-nowrap text-xs">
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">
                                {{ $applicant->classType?->name ?? '-' }}
                            </span>
                        </td>

                        {{-- 6. Administrasi --}}
                        <td class="px-3.5 py-3.5 whitespace-nowrap text-xs">
                            <p class="font-semibold {{ $applicant->document_status === 'valid' ? 'text-green-700' : 'text-yellow-700' }}">
                                {{ $applicant->document_status === 'valid' ? '✓' : '•' }} Berkas {{ str_replace('_', ' ', $applicant->document_status) }}
                            </p>
                            <p class="mt-0.5 font-semibold {{ $applicant->payment_status === 'valid' ? 'text-green-700' : 'text-yellow-700' }}">
                                {{ $applicant->payment_status === 'valid' ? '✓' : '•' }} Bayar {{ str_replace('_', ' ', $applicant->payment_status) }}
                            </p>
                        </td>

                        {{-- 7. Jalur Daftar --}}
                        <td class="px-3.5 py-3.5 text-center whitespace-nowrap">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ \App\Models\RegistrationPath::badgeClass($registrationPath) }}">
                                {{ $applicant->registration_path_label }}
                            </span>
                        </td>

                        {{-- 8. Status Seleksi --}}
                        <td class="px-3.5 py-3.5 text-xs">
                            @if($selectionStatus === 'diterima')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">
                                    <span>✓</span> Diterima ({{ $applicant->acceptedStudyProgram?->code ?? $applicant->studyProgram?->code }})
                                </span>

                                @if($acceptedChoice)
                                    <p class="mt-1 text-[11px] font-semibold text-green-700">
                                        Pilihan {{ $acceptedChoice }} · {{ $applicant->enrolled_study_program?->code }}
                                    </p>
                                @endif

                                @if($reRegistrationInvoice)
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        Invoice DU: {{ $invoiceStatusLabels[$reRegistrationInvoice->status] ?? $reRegistrationInvoice->status }}
                                    </p>
                                @endif
                            @elseif($selectionStatus === 'cadangan')
                                <span class="inline-flex rounded-full bg-yellow-100 px-3 py-1 text-xs font-bold text-yellow-700">
                                    Cadangan
                                </span>
                            @elseif($selectionStatus === 'ditolak')
                                <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                                    Ditolak
                                </span>
                            @else
                                {{-- selectionStatus === 'belum_diseleksi' --}}
                                @if($plenoStatus === 'lolos')
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 border border-emerald-200 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                            Rekomendasi diterima ({{ $plenoProdiCode }})
                                        </span>
                                        <p class="text-[10px] font-medium text-slate-400">Hasil Pleno (Belum Terbit)</p>
                                    </div>
                                @elseif($plenoStatus === 'cadangan')
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 border border-amber-200 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-600"></span>
                                            Rekomendasi cadangan
                                        </span>
                                        <p class="text-[10px] font-medium text-slate-400">Hasil Pleno (Belum Terbit)</p>
                                    </div>
                                @elseif($plenoStatus === 'tidak_lolos')
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 border border-rose-200 px-2.5 py-0.5 text-xs font-bold text-rose-800">
                                            <span class="h-1.5 w-1.5 rounded-full bg-rose-600"></span>
                                            Rekomendasi ditolak
                                        </span>
                                        <p class="text-[10px] font-medium text-slate-400">Hasil Pleno (Belum Terbit)</p>
                                    </div>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-600">
                                        Belum Diseleksi
                                    </span>
                                @endif
                            @endif
                        </td>

                        {{-- 9. Aksi --}}
                        <td class="px-3.5 py-3.5 text-right whitespace-nowrap">
                            @if($isReadyForSelection)
                                <button type="button"
                                        @click="openModal(@js($appData))"
                                        class="inline-flex rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $selectionStatus === 'belum_diseleksi' ? 'bg-polmind-blue text-white hover:bg-polmind-blue-dark' : 'border border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                                    {{ $selectionStatus === 'belum_diseleksi' ? 'Proses' : 'Ubah' }}
                                </button>
                            @else
                                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-500" title="Pembayaran formulir pendaftaran harus valid">
                                    Belum Bayar
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold text-slate-600">
                                Data seleksi tidak ditemukan.
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                Coba reset filter atau tunggu camaba menyelesaikan administrasi.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <div class="border-t border-slate-200 p-6">
            <x-pagination :paginator="$applicants" />
        </div>
    </div>

    {{-- Modal Pop-up Keputusan Seleksi --}}
    <div x-show="showModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs transition-opacity"
         @keydown.escape.window="closeModal()"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div @click.away="closeModal()"
             class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-100 overflow-hidden transform transition-all max-h-[90vh] flex flex-col"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             role="dialog" aria-modal="true">

            {{-- Modal Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/70">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Keputusan Seleksi Camaba</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <span x-text="activeApplicant?.rn" class="font-mono font-semibold text-polmind-blue"></span>
                        <template x-if="activeApplicant?.sn">
                            <span> · No. Peserta <strong x-text="activeApplicant.sn" class="text-slate-700"></strong></span>
                        </template>
                        <span> · </span>
                        <strong x-text="activeApplicant?.name" class="text-slate-800 uppercase"></strong>
                    </p>
                </div>
                <button type="button" @click="closeModal()" class="rounded-lg p-1 text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-6 overflow-y-auto space-y-5">
                {{-- Info Ringkas Camaba --}}
                <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs">
                        <div>
                            <span class="text-slate-400 block font-medium">Asal Sekolah &amp; Jalur</span>
                            <span class="font-semibold text-slate-800" x-text="(activeApplicant?.school || '-') + ' · ' + (activeApplicant?.path || '-')"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block font-medium">Hasil Sidang Pleno</span>
                            <template x-if="activeApplicant?.plenoStatus === 'lolos'">
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800 mt-0.5">
                                    <span>✓</span> Rekomendasi Lolos (<span x-text="activeApplicant.plenoProdi"></span>)
                                </span>
                            </template>
                            <template x-if="activeApplicant?.plenoStatus === 'cadangan'">
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800 mt-0.5">
                                    <span>•</span> Rekomendasi Cadangan
                                </span>
                            </template>
                            <template x-if="activeApplicant?.plenoStatus === 'tidak_lolos'">
                                <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-800 mt-0.5">
                                    <span>✕</span> Rekomendasi Tidak Lolos
                                </span>
                            </template>
                            <template x-if="!activeApplicant?.plenoStatus">
                                <span class="text-slate-400 italic">Belum ada keputusan pleno</span>
                            </template>
                        </div>
                        <template x-if="activeApplicant?.plenoNotes">
                            <div class="sm:col-span-2">
                                <span class="text-slate-500 block font-medium">Catatan pleno (internal, tidak tampil ke camaba)</span>
                                <span class="whitespace-pre-line font-semibold text-slate-800" x-text="activeApplicant.plenoNotes"></span>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Form Keputusan Seleksi --}}
                <form id="selectionDecisionModalForm" :action="decideUrl" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="text-xs font-bold uppercase tracking-wider text-slate-700 block mb-2">
                            Tentukan Keputusan Seleksi
                        </label>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            {{-- Diterima Pilihan 1 --}}
                            <label class="cursor-pointer">
                                <input type="radio" name="decision" value="diterima_1" x-model="decision" class="peer sr-only">
                                <span class="block h-full rounded-xl border-2 border-slate-200 p-3.5 transition peer-checked:border-emerald-600 peer-checked:bg-emerald-50/70 hover:border-slate-300">
                                    <span class="block text-sm font-bold text-slate-900">Diterima di Pilihan 1</span>
                                    <span class="mt-0.5 block text-xs font-medium text-slate-600" x-text="activeApplicant?.prodi1"></span>
                                </span>
                            </label>

                            {{-- Diterima Pilihan 2 --}}
                            <label :class="activeApplicant?.prodi2 ? 'cursor-pointer' : 'cursor-not-allowed opacity-50'">
                                <input type="radio" name="decision" value="diterima_2" x-model="decision" :disabled="!activeApplicant?.prodi2" class="peer sr-only">
                                <span class="block h-full rounded-xl border-2 border-slate-200 p-3.5 transition peer-checked:border-emerald-600 peer-checked:bg-emerald-50/70 hover:border-slate-300">
                                    <span class="block text-sm font-bold text-slate-900">Diterima di Pilihan 2</span>
                                    <span class="mt-0.5 block text-xs font-medium text-slate-600" x-text="activeApplicant?.prodi2 || 'Camaba tidak memilih prodi 2'"></span>
                                </span>
                            </label>

                            {{-- Cadangan --}}
                            <label :class="!activeApplicant?.hasActivity ? 'cursor-pointer' : 'cursor-not-allowed opacity-50'">
                                <input type="radio" name="decision" value="cadangan" x-model="decision" :disabled="activeApplicant?.hasActivity" class="peer sr-only">
                                <span class="block h-full rounded-xl border-2 border-slate-200 p-3.5 transition peer-checked:border-amber-500 peer-checked:bg-amber-50/70 hover:border-slate-300">
                                    <span class="block text-sm font-bold text-slate-900">Cadangan</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">Menunggu kuota. Invoice DU dibatalkan.</span>
                                </span>
                            </label>

                            {{-- Tidak Lolos --}}
                            <label :class="!activeApplicant?.hasActivity ? 'cursor-pointer' : 'cursor-not-allowed opacity-50'">
                                <input type="radio" name="decision" value="ditolak" x-model="decision" :disabled="activeApplicant?.hasActivity" class="peer sr-only">
                                <span class="block h-full rounded-xl border-2 border-slate-200 p-3.5 transition peer-checked:border-rose-600 peer-checked:bg-rose-50/70 hover:border-slate-300">
                                    <span class="block text-sm font-bold text-slate-900">Tidak Lolos</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">Catatan wajib diisi.</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    {{-- Kategori Prestasi jika jalur prestasi --}}
                    <div x-show="activeApplicant?.isPrestasi && (decision === 'diterima_1' || decision === 'diterima_2')" class="pt-2">
                        <label for="modal_achievement_level" class="text-xs font-bold uppercase tracking-wider text-slate-700">Kategori Prestasi</label>
                        <p class="text-[11px] text-slate-500">Wajib dipilih jika diterima untuk menentukan nominal SPI di invoice daftar ulang.</p>
                        <select id="modal_achievement_level" name="achievement_level" x-model="achievementLevel"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                            <option value="">Pilih kategori prestasi</option>
                            @foreach($achievementLevels as $level)
                                <option value="{{ $level->id }}">
                                    {{ $level->name }} · SPI {{ 'Rp' . number_format((float) $level->spi_amount, 0, ',', '.') }}
                                </option>
                            @endforeach
                            <option value="none">
                                Tanpa kategori · SPI Default{{ $spiWithoutLevel !== null ? ' Rp' . number_format((float) $spiWithoutLevel, 0, ',', '.') : '' }}
                            </option>
                        </select>
                    </div>

                    {{-- Catatan untuk Camaba --}}
                    <div class="pt-2">
                        <label for="modal_note" class="text-xs font-bold uppercase tracking-wider text-slate-700">Catatan untuk Camaba</label>
                        <p class="text-[11px] text-slate-500 mt-0.5">Tampil di halaman camaba. Wajib diisi jika tidak lolos.</p>
                        <textarea id="modal_note" name="note" x-model="note" rows="2" maxlength="1000"
                                  placeholder="Opsional, wajib diisi jika tidak lolos."
                                  class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs text-slate-800 outline-none focus:border-polmind-blue focus:ring-2 focus:ring-blue-100"></textarea>
                    </div>

                    {{-- Peringatan jika terkunci --}}
                    <template x-if="activeApplicant?.hasActivity">
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                            Camaba sudah memiliki aktivitas pembayaran daftar ulang atau NIM, sehingga status dan prodi diterima tidak dapat diubah.
                        </div>
                    </template>
                </form>
            </div>

            {{-- Modal Footer --}}
            <div class="flex items-center justify-between px-6 py-4 border-t border-slate-100 bg-slate-50/70">
                <div>
                    <a :href="activeApplicant?.showUrl" target="_blank" class="text-xs font-semibold text-slate-500 hover:text-polmind-blue underline">
                        Buka Halaman Lengkap ↗
                    </a>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="closeModal()"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Batal
                    </button>
                    <button type="button" onclick="document.getElementById('selectionDecisionModalForm').submit()"
                            class="rounded-xl bg-polmind-blue px-5 py-2 text-xs font-bold text-white shadow-md hover:bg-blue-900 transition">
                        Simpan Keputusan
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
    function selectionModalManager() {
        return {
            showModal: false,
            activeApplicant: null,
            decision: '',
            note: '',
            achievementLevel: '',
            decideUrl: '',

            openModal(data) {
                this.activeApplicant = data;
                this.decision = data.currentDecision;
                this.note = data.note || '';
                this.achievementLevel = data.achievementLevel || '';
                this.decideUrl = data.decideUrl;
                this.showModal = true;
            },

            closeModal() {
                this.showModal = false;
                this.activeApplicant = null;
            }
        };
    }
</script>
@endsection