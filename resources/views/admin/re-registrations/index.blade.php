@extends('layouts.admin')

@section('title', 'Daftar Ulang')
@section('page_title', 'Daftar Ulang')
@section('page_subtitle', 'Monitoring dan validasi daftar ulang calon mahasiswa yang diterima.')

@section('content')
@php
    $statusLabels = [
        'belum_daftar_ulang' => 'Belum Daftar Ulang',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'valid' => 'Valid',
        'ditolak' => 'Ditolak',
        'lewat_batas' => 'Lewat Batas',
    ];

    $statusClasses = [
        'belum_daftar_ulang' => 'bg-slate-100 text-slate-600',
        'menunggu_verifikasi' => 'bg-yellow-100 text-yellow-700',
        'valid' => 'bg-green-100 text-green-700',
        'ditolak' => 'bg-red-100 text-red-700',
        'lewat_batas' => 'bg-red-100 text-red-700',
    ];

    $invoiceStatusLabels = [
        'unpaid' => 'Belum Bayar',
        'waiting_verification' => 'Menunggu Verifikasi',
        'partial' => 'Belum Lunas',
        'paid' => 'Lunas',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    $invoiceStatusClasses = [
        'unpaid' => 'bg-slate-100 text-slate-600',
        'waiting_verification' => 'bg-yellow-100 text-yellow-700',
        'partial' => 'bg-blue-100 text-polmind-blue',
        'paid' => 'bg-green-100 text-green-700',
        'rejected' => 'bg-red-100 text-red-700',
        'cancelled' => 'bg-red-100 text-red-700',
    ];

    $syncStatusClasses = [
        'belum_siap' => 'bg-slate-100 text-slate-600',
        'siap_sinkron' => 'bg-purple-100 text-purple-700',
        'proses_sinkron' => 'bg-yellow-100 text-yellow-700',
        'sudah_sinkron' => 'bg-green-100 text-green-700',
        'gagal_sinkron' => 'bg-red-100 text-red-700',
    ];

    // Label singkat dan ikon untuk badge kecil di tabel; label lengkap muncul di tooltip.
    $statusShortLabels = ['belum_daftar_ulang' => 'Belum DU', 'menunggu_verifikasi' => 'Menunggu'];
    $statusIcons = ['belum_daftar_ulang' => 'clock', 'menunggu_verifikasi' => 'clock', 'valid' => 'check', 'ditolak' => 'close', 'lewat_batas' => 'warning'];
    $invoiceStatusIcons = ['unpaid' => 'card', 'waiting_verification' => 'clock', 'partial' => 'card', 'paid' => 'check', 'rejected' => 'close', 'cancelled' => 'close'];
    $syncStatusIcons = ['belum_siap' => 'clock', 'siap_sinkron' => 'upload', 'proses_sinkron' => 'sync', 'sudah_sinkron' => 'check', 'gagal_sinkron' => 'warning'];
    $paymentLabels = ['valid' => 'Valid', 'waiting_verification' => 'Menunggu', 'rejected' => 'Ditolak'];
    $paymentClasses = ['valid' => 'bg-green-100 text-green-700', 'waiting_verification' => 'bg-yellow-100 text-yellow-700', 'rejected' => 'bg-red-100 text-red-700'];

    $badge = 'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold';
    $action = 'inline-flex h-8 w-8 items-center justify-center rounded-lg border transition';
    $rupiah = fn ($amount) => 'Rp' . number_format((float) $amount, 0, ',', '.');

    $canOpenApplicant = (bool) auth('web')->user()?->canOpenRoute('admin.applicants.show');
    $canOpenProof = (bool) auth('web')->user()?->canOpenRoute('admin.payments.proof');
@endphp

<div class="space-y-8">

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

    {{-- Summary Cards --}}
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-6">
        @foreach([
            [
                'label' => 'Camaba Diterima',
                'value' => $acceptedApplicants,
                'desc' => 'Lolos seleksi',
                'class' => 'text-polmind-blue',
            ],
            [
                'label' => 'Menunggu DU',
                'value' => $waitingReRegistrations,
                'desc' => 'Belum valid',
                'class' => 'text-yellow-700',
            ],
            [
                'label' => 'Cicilan DU',
                'value' => $partialReRegistrations,
                'desc' => 'Belum lunas',
                'class' => 'text-polmind-blue',
            ],
            [
                'label' => 'DU Valid',
                'value' => $validReRegistrations,
                'desc' => 'Sudah divalidasi',
                'class' => 'text-green-700',
            ],
            [
                'label' => 'Siap Sinkron',
                'value' => $readySyncApplicants,
                'desc' => 'Siap ke SIAKAD',
                'class' => 'text-purple-700',
            ],
            [
                'label' => 'Total DU Masuk',
                'value' => 'Rp' . number_format($totalPaidReRegistration, 0, ',', '.'),
                'desc' => 'Pembayaran valid',
                'class' => 'text-polmind-blue',
            ],
        ] as $card)
            <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm font-semibold text-slate-500">{{ $card['label'] }}</p>
                <p class="mt-3 font-bold leading-9 {{ is_string($card['value']) ? 'text-lg tracking-tight' : 'text-3xl' }} {{ $card['class'] }}">{{ $card['value'] }}</p>
                <p class="mt-2 text-xs font-medium text-slate-500">{{ $card['desc'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Langkah berikutnya: NIM --}}
    <div class="flex flex-col justify-between gap-4 rounded-xl border border-blue-200 bg-blue-50 p-6 md:flex-row md:items-center">
        <div>
            <h2 class="text-base font-semibold text-polmind-blue">Langkah berikutnya: pembubuhan NIM</h2>
            <p class="mt-1 text-sm leading-6 text-slate-600">
                {{ $nimCandidates->count() }} camaba sudah daftar ulang valid dan belum memiliki NIM. Setelah NIM dibubuhkan, data siap ditarik SIAKAD.
            </p>
        </div>

        <a href="{{ route('admin.nim.index', ['status' => 'siap_nim']) }}"
           class="shrink-0 rounded-lg bg-polmind-blue px-5 py-3 text-sm font-semibold text-white">
            Buka Generate NIM
        </a>
    </div>

    {{-- Filter --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="border-b border-slate-200 pb-5">
            <h2 class="text-base font-semibold text-slate-900">Filter Daftar Ulang</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Cari berdasarkan nama, nomor pendaftaran, invoice, NIK, atau asal sekolah.
            </p>
        </div>

        <form action="{{ route('admin.re-registrations.index') }}" method="GET" class="mt-6 grid gap-5 md:grid-cols-2 xl:grid-cols-6">
            <div class="xl:col-span-2">
                <label class="text-sm font-semibold text-slate-700">Pencarian</label>
                <input type="text"
                       name="keyword"
                       value="{{ request('keyword') }}"
                       placeholder="Nama, no pendaftaran, invoice, sekolah..."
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
                <label class="text-sm font-semibold text-slate-700">Status DU</label>
                <select name="status"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua Status</option>
                    @foreach($statusLabels as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700">Status Invoice</label>
                <select name="invoice_status"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua Invoice</option>
                    @foreach($invoiceStatusLabels as $key => $label)
                        <option value="{{ $key }}" @selected(request('invoice_status') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700">Sync SIAKAD</label>
                <select name="sync_status"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua Sync</option>
                    <option value="belum_siap" @selected(request('sync_status') === 'belum_siap')>Belum Siap</option>
                    <option value="siap_sinkron" @selected(request('sync_status') === 'siap_sinkron')>Siap Sinkron</option>
                    <option value="proses_sinkron" @selected(request('sync_status') === 'proses_sinkron')>Proses Sinkron</option>
                    <option value="sudah_sinkron" @selected(request('sync_status') === 'sudah_sinkron')>Sudah Sinkron</option>
                    <option value="gagal_sinkron" @selected(request('sync_status') === 'gagal_sinkron')>Gagal Sinkron</option>
                </select>
            </div>

            <div class="flex items-end gap-3 xl:col-span-6">
                <button type="submit"
                        class="rounded-lg bg-polmind-blue px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-polmind-blue-dark">
                    Terapkan Filter
                </button>

                <a href="{{ route('admin.re-registrations.index') }}"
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
                <h2 class="text-base font-semibold text-slate-900">Data Daftar Ulang</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Halaman ini untuk monitoring final daftar ulang. Daftar ulang selesai jika pembayaran sudah valid dan berkas wajib sudah lengkap.
                </p>
            </div>

            <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-polmind-blue">
                {{ $reRegistrations->total() }} Data
            </span>
        </div>

        <div class="relative overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-white text-xs text-slate-500 [&_th]:font-medium">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Camaba</th>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3">Invoice</th>
                        <th class="px-4 py-3">Progres</th>
                        <th class="px-4 py-3">Status DU</th>
                        <th class="px-4 py-3">Sync</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>

                {{-- openRow: baris yang rinciannya dibuka; rejectRow: baris yang form tolaknya dibuka. --}}
                <tbody class="divide-y divide-slate-100" x-data="{ openRow: null, rejectRow: null }">
                    @forelse($reRegistrations as $reRegistration)
                        @php
                            $applicant = $reRegistration->applicant;
                            $invoice = $reRegistration->invoice;
                            $rowId = $reRegistration->id;

                            $payments = $invoice?->payments?->sortByDesc('created_at')->values() ?? collect();

                            $totalAmount = (float) ($invoice?->total_amount ?? 0);
                            $validPaidAmount = (float) $payments->where('status', 'valid')->sum('amount');
                            $waitingPaidAmount = (float) $payments->where('status', 'waiting_verification')->sum('amount');
                            $remainingAmount = max(0, $totalAmount - $validPaidAmount);

                            $progressPercentage = $totalAmount > 0
                                ? min(100, round(($validPaidAmount / $totalAmount) * 100))
                                : 0;

                            $isFullyPaid = $totalAmount <= 0 || $validPaidAmount >= $totalAmount;
                            $registrationPath = $applicant?->registration_path ?? 'umum';
                            $syncStatus = $applicant?->sync_status ?? 'belum_siap';

                            // Berkas wajib lengkap untuk menyelesaikan daftar ulang.
                            $documentsIncomplete = $reRegistration->status !== 'valid' && $applicant?->document_status !== 'valid';

                            $canValidate = $invoice
                                && $isFullyPaid
                                && ! $documentsIncomplete
                                && $reRegistration->status !== 'valid';

                            $canReadySync = $reRegistration->status === 'valid'
                                && $syncStatus !== 'siap_sinkron'
                                && $syncStatus !== 'sudah_sinkron';

                            $canReject = $reRegistration->status !== 'valid'
                                && $validPaidAmount <= 0
                                && $waitingPaidAmount <= 0
                                && ! in_array($syncStatus, ['siap_sinkron', 'proses_sinkron', 'sudah_sinkron']);

                            $invoiceLabel = $invoice ? ($invoiceStatusLabels[$invoice->status] ?? str_replace('_', ' ', ucfirst($invoice->status))) : 'Belum ada';
                            $statusLabel = $statusLabels[$reRegistration->status] ?? $reRegistration->status;
                            $syncLabel = str_replace('_', ' ', ucfirst($syncStatus));
                        @endphp

                        <tr class="transition hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-500">{{ $reRegistrations->firstItem() + $loop->index }}</td>

                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800">{{ $applicant?->full_name ?? '-' }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $applicant?->registration_number ?? '-' }}
                                    <span class="ml-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ \App\Models\RegistrationPath::badgeClass($registrationPath) }}">{{ $applicant?->registration_path_label ?? 'Umum' }}</span>
                                </p>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                <p class="font-semibold text-slate-800">{{ $applicant?->enrolled_study_program?->code ?? '-' }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $applicant?->classType?->name ?? '-' }}</p>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="{{ $badge }} {{ $invoiceStatusClasses[$invoice?->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    <x-icon :name="$invoiceStatusIcons[$invoice?->status] ?? 'card'" class="h-3.5 w-3.5" stroke-width="2" />
                                    {{ $invoiceLabel }}
                                </span>
                                @if($invoice)
                                    <p class="mt-1 text-xs text-slate-500">{{ $rupiah($totalAmount) }}</p>
                                @endif
                            </td>

                            <td class="px-4 py-3" title="Terbayar {{ $rupiah($validPaidAmount) }} dari {{ $rupiah($totalAmount) }}">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full {{ $isFullyPaid ? 'bg-green-600' : 'bg-polmind-blue' }}" style="width: {{ $progressPercentage }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-700">{{ $progressPercentage }}%</span>
                                    @if($waitingPaidAmount > 0)
                                        <span class="text-yellow-700" title="{{ $rupiah($waitingPaidAmount) }} menunggu verifikasi">
                                            <x-icon name="clock" class="h-4 w-4" stroke-width="2" />
                                            <span class="sr-only">Ada pembayaran menunggu verifikasi</span>
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="{{ $badge }} {{ $statusClasses[$reRegistration->status] ?? 'bg-slate-100 text-slate-600' }}" title="{{ $statusLabel }}">
                                    <x-icon :name="$statusIcons[$reRegistration->status] ?? 'clock'" class="h-3.5 w-3.5" stroke-width="2" />
                                    {{ $statusShortLabels[$reRegistration->status] ?? $statusLabel }}
                                </span>
                                @if($documentsIncomplete)
                                    <span class="{{ $badge }} ml-1 bg-orange-100 text-orange-800" title="Berkas wajib belum lengkap atau belum diverifikasi. Daftar ulang baru selesai setelah berkas valid.">
                                        <x-icon name="document-text" class="h-3.5 w-3.5" stroke-width="2" />
                                        Berkas
                                    </span>
                                @endif
                                @if($reRegistration->status !== 'valid' && $reRegistration->deadline_date)
                                    <p class="mt-1 text-xs text-slate-500">s.d. {{ $reRegistration->deadline_date->format('d/m/Y') }}</p>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full {{ $syncStatusClasses[$syncStatus] ?? 'bg-slate-100 text-slate-600' }}" title="Sync SIAKAD: {{ $syncLabel }}">
                                    <x-icon :name="$syncStatusIcons[$syncStatus] ?? 'sync'" class="h-4 w-4" stroke-width="2" />
                                    <span class="sr-only">{{ $syncLabel }}</span>
                                </span>
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    @if($canValidate)
                                        <form action="{{ route('admin.re-registrations.validate', $reRegistration) }}"
                                              method="POST"
                                              onsubmit="return confirm('Validasi daftar ulang ini? Data akan siap sinkron ke SIAKAD.')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="Validasi daftar ulang" aria-label="Validasi daftar ulang"
                                                    class="{{ $action }} border-green-600 bg-green-600 text-white hover:bg-green-700">
                                                <x-icon name="check-mark" class="h-4 w-4" stroke-width="2" />
                                            </button>
                                        </form>
                                    @endif

                                    @if($canReadySync)
                                        <form action="{{ route('admin.re-registrations.ready-sync', $reRegistration) }}"
                                              method="POST"
                                              onsubmit="return confirm('Tandai siap sinkron ke SIAKAD?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="Tandai siap sinkron" aria-label="Tandai siap sinkron"
                                                    class="{{ $action }} border-purple-600 bg-purple-600 text-white hover:bg-purple-700">
                                                <x-icon name="sync" class="h-4 w-4" stroke-width="2" />
                                            </button>
                                        </form>
                                    @endif

                                    @if($canReject)
                                        <button type="button" title="Tolak daftar ulang" aria-label="Tolak daftar ulang"
                                                @click="rejectRow = rejectRow === {{ $rowId }} ? null : {{ $rowId }}"
                                                class="{{ $action }} border-red-200 text-red-600 hover:bg-red-50">
                                            <x-icon name="close" class="h-4 w-4" stroke-width="2" />
                                        </button>
                                    @endif

                                    @if($canOpenApplicant && $applicant)
                                        <a href="{{ route('admin.applicants.show', $applicant->registration_number) }}" title="Detail camaba" aria-label="Detail camaba"
                                           class="{{ $action }} border-slate-300 text-slate-600 hover:bg-slate-50">
                                            <x-icon name="eye" class="h-4 w-4" stroke-width="2" />
                                        </a>
                                    @endif

                                    <button type="button" title="Rincian pembayaran" aria-label="Rincian pembayaran"
                                            @click="openRow = openRow === {{ $rowId }} ? null : {{ $rowId }}"
                                            :aria-expanded="openRow === {{ $rowId }}"
                                            class="{{ $action }} border-slate-300 text-slate-600 hover:bg-slate-50">
                                        <x-icon name="chevron" class="h-4 w-4 transition" ::class="openRow === {{ $rowId }} && 'rotate-180'" stroke-width="2" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        @if($canReject)
                            <tr x-show="rejectRow === {{ $rowId }}" x-cloak class="bg-red-50/60">
                                <td colspan="8" class="px-4 py-3">
                                    <form action="{{ route('admin.re-registrations.reject', $reRegistration) }}" method="POST"
                                          class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="admin_note" required maxlength="1000"
                                               aria-label="Alasan penolakan daftar ulang"
                                               placeholder="Alasan penolakan daftar ulang {{ $applicant?->full_name }}"
                                               class="w-full rounded-lg border border-red-200 bg-white px-3 py-2 text-xs outline-none focus:border-red-500 focus:ring-4 focus:ring-red-100">
                                        <div class="flex shrink-0 gap-2">
                                            <button type="button" @click="rejectRow = null"
                                                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700">Batal</button>
                                            <button type="submit"
                                                    class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700">Simpan Tolak</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif

                        <tr x-show="openRow === {{ $rowId }}" x-cloak class="bg-slate-50">
                            <td colspan="8" class="px-4 py-4">
                                <div class="grid gap-6 text-xs lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                                    <dl class="grid grid-cols-[auto_minmax(0,1fr)] content-start gap-x-4 gap-y-1.5 text-slate-500 [&_dd]:font-semibold [&_dd]:text-slate-800">
                                        <dt>Sudah dibayar</dt><dd>{{ $rupiah($validPaidAmount) }}</dd>
                                        <dt>Menunggu verifikasi</dt><dd>{{ $rupiah($waitingPaidAmount) }}</dd>
                                        <dt>Sisa tagihan</dt><dd>{{ $rupiah($remainingAmount) }}</dd>
                                        <dt>Asal sekolah</dt><dd>{{ $applicant?->education?->school_name ?? '-' }}</dd>
                                        <dt>No. HP</dt><dd>{{ $applicant?->phone ?? '-' }}</dd>
                                        <dt>NIM</dt><dd>{{ $applicant?->nim ?? 'Belum ada' }}</dd>
                                        @if($reRegistration->validated_at)
                                            <dt>{{ $reRegistration->status === 'ditolak' ? 'Ditolak' : 'Divalidasi' }}</dt><dd>{{ $reRegistration->validated_at->format('d/m/Y H:i') }}</dd>
                                        @endif
                                        @if($reRegistration->ready_sync_at)
                                            <dt>Siap sinkron</dt><dd>{{ $reRegistration->ready_sync_at->format('d/m/Y H:i') }}</dd>
                                        @endif
                                        @if($reRegistration->admin_note)
                                            <dt>Catatan admin</dt><dd>{{ $reRegistration->admin_note }}</dd>
                                        @endif
                                    </dl>

                                    <div>
                                        <p class="font-semibold text-slate-700">Riwayat pembayaran</p>
                                        @if($payments->isEmpty())
                                            <p class="mt-2 text-slate-500">Belum ada pembayaran.</p>
                                        @else
                                            <ul class="mt-2 divide-y divide-slate-200">
                                                @foreach($payments as $payment)
                                                    <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2">
                                                        <span class="{{ $badge }} {{ $paymentClasses[$payment->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $paymentLabels[$payment->status] ?? str_replace('_', ' ', ucfirst($payment->status)) }}</span>
                                                        <span class="font-semibold text-slate-800">{{ $rupiah($payment->amount) }}</span>
                                                        <span class="text-slate-500">{{ $payment->transfer_date?->format('d/m/Y') ?? '-' }}</span>
                                                        <span class="text-slate-500">{{ $payment->sender_name ?? '-' }} · {{ $payment->sender_bank ?? '-' }}</span>
                                                        @if($payment->proof_file_path && $canOpenProof)
                                                            <a href="{{ route('admin.payments.proof', $payment) }}"
                                                               @click.prevent="$store.preview.show($el.href, @js(basename($payment->proof_file_path)))"
                                                               class="font-semibold text-polmind-blue hover:underline">Lihat bukti</a>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-600">
                                    Data daftar ulang tidak ditemukan.
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Pastikan camaba sudah dinyatakan diterima agar invoice daftar ulang terbentuk.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 p-6">
            <x-pagination :paginator="$reRegistrations" />
        </div>
    </div>

</div>
@endsection