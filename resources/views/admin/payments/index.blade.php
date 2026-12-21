@extends('layouts.admin')

@section('title', 'Verifikasi Pembayaran')
@section('page_title', 'Verifikasi Pembayaran')
@section('page_subtitle', 'Validasi bukti pembayaran pendaftaran dan daftar ulang camaba.')

@section('content')
@php
    $statusLabels = [
        'waiting_verification' => 'Menunggu Validasi',
        'valid' => 'Valid',
        'rejected' => 'Ditolak',
    ];

    $statusClasses = [
        'waiting_verification' => 'bg-yellow-100 text-yellow-700',
        'valid' => 'bg-green-100 text-green-700',
        'rejected' => 'bg-red-100 text-red-700',
    ];

    $invoiceTypeLabels = [
        'registration' => 'Pendaftaran',
        're_registration' => 'Daftar Ulang',
    ];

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

    {{-- Summary Cards. Total Masuk dapat dua kolom agar nominal besar (hingga miliaran) tidak meluber dari kartunya. --}}
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-6">
        @foreach([
            [
                'label' => 'Menunggu Validasi',
                'value' => $waitingPayments,
                'desc' => 'Perlu dicek admin',
                'class' => 'text-yellow-700',
            ],
            [
                'label' => 'Pembayaran Valid',
                'value' => $validPayments,
                'desc' => 'Sudah diterima',
                'class' => 'text-green-700',
            ],
            [
                'label' => 'Pembayaran Ditolak',
                'value' => $rejectedPayments,
                'desc' => 'Perlu upload ulang',
                'class' => 'text-red-700',
            ],
            [
                'label' => 'Invoice Cicilan',
                'value' => $partialInvoices,
                'desc' => 'Tagihan belum lunas',
                'class' => 'text-polmind-blue',
            ],
            [
                'label' => 'Total Masuk',
                'value' => 'Rp' . number_format($totalValidAmount, 0, ',', '.'),
                'desc' => 'Nominal valid',
                'class' => 'text-polmind-blue',
                'span' => 'sm:col-span-2',
            ],
        ] as $card)
            <div class="min-w-0 rounded-lg border border-slate-200 bg-white p-6 shadow-sm {{ $card['span'] ?? '' }}">
                <p class="text-sm font-semibold text-slate-500">{{ $card['label'] }}</p>
                <p class="mt-3 text-3xl font-bold tabular-nums {{ $card['class'] }}">{{ $card['value'] }}</p>
                <p class="mt-2 text-xs font-medium text-slate-500">{{ $card['desc'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-6">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-lg font-bold text-yellow-800">Total Menunggu Verifikasi</h2>
                <p class="mt-2 text-sm leading-6 text-yellow-800">
                    Nominal ini belum masuk sebagai pembayaran valid sampai admin melakukan validasi.
                </p>
            </div>

            <p class="text-3xl font-bold text-yellow-800">
                Rp{{ number_format($totalWaitingAmount, 0, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="border-b border-slate-200 pb-5">
            <h2 class="text-base font-semibold text-slate-900">Filter Pembayaran</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Cari berdasarkan nama camaba, nomor pendaftaran, invoice, nomor pembayaran, nama pengirim, atau bank.
            </p>
        </div>

        <form action="{{ route('admin.payments.index') }}" method="GET" class="mt-6 grid gap-5 md:grid-cols-2 xl:grid-cols-6">
            <div class="xl:col-span-2">
                <label class="text-sm font-semibold text-slate-700">Pencarian</label>
                <input type="text"
                       name="keyword"
                       value="{{ request('keyword') }}"
                       placeholder="Nama, invoice, payment number, bank..."
                       class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700">Jenis Tagihan</label>
                <select name="invoice_type"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua Tagihan</option>
                    <option value="registration" @selected(request('invoice_type') === 'registration')>
                        Pendaftaran
                    </option>
                    <option value="re_registration" @selected(request('invoice_type') === 're_registration')>
                        Daftar Ulang
                    </option>
                </select>
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700">Program Studi</label>
                <select name="study_program"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua Prodi</option>
                    @foreach($studyPrograms as $program)
                        <option value="{{ $program->id }}" @selected(request('study_program') == $program->id)>
                            {{ $program->code }}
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
                <label class="text-sm font-semibold text-slate-700">Status</label>
                <select name="status"
                        class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua Status</option>
                    @foreach([
                        'waiting_verification' => 'Menunggu Validasi',
                        'valid' => 'Valid',
                        'rejected' => 'Ditolak',
                    ] as $key => $label)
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

                <a href="{{ route('admin.payments.index') }}"
                   class="rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Table: ringkas agar muat tanpa geser samping di layar laptop (min-w hanya untuk layar sempit). --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 p-6 lg:flex-row lg:items-center">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Antrian Verifikasi Pembayaran</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Admin dapat melihat apakah pembayaran akan melunasi tagihan atau menjadi cicilan.
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <span class="w-fit shrink-0 rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-polmind-blue">
                    {{ $payments->total() }} Data
                </span>

                {{-- Cari nama camaba / pengirim; filter lain yang sedang aktif ikut terbawa. --}}
                <form action="{{ route('admin.payments.index') }}" method="GET" role="search" class="relative sm:w-72">
                    @foreach(request()->except(['keyword', 'page']) as $name => $value)
                        @if(is_scalar($value) && filled($value))
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" stroke-width="2" />
                    <input type="search"
                           name="keyword"
                           value="{{ request('keyword') }}"
                           placeholder="Cari nama camaba / pengirim..."
                           aria-label="Cari nama camaba atau nama pengirim"
                           class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none transition focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
                </form>
            </div>
        </div>

        <div class="relative overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="border-b border-slate-200 bg-white text-xs text-slate-400 [&_th]:font-medium">
                    <tr>
                        <th class="py-3 pl-5 pr-2">No</th>
                        <th class="min-w-44 px-3 py-3">Camaba</th>
                        <th class="px-3 py-3">Progress</th>
                        <th class="px-3 py-3">Pembayaran Ini</th>
                        <th class="px-3 py-3">Pengirim</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="py-3 pl-3 pr-5 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="table-zebra">
                    @forelse($payments as $payment)
                        @php
                            $invoice = $payment->invoice;
                            $totalAmount = (float) ($invoice?->total_amount ?? 0);

                            $validPaidAmount = (float) ($invoice?->payments?->where('status', 'valid')->sum('amount') ?? 0);

                            $remainingNow = max(0, $totalAmount - $validPaidAmount);

                            $afterValidationPaid = $payment->status === 'waiting_verification'
                                ? $validPaidAmount + (float) $payment->amount
                                : $validPaidAmount;

                            $remainingAfterValidation = max(0, $totalAmount - $afterValidationPaid);

                            $percentOf = fn ($amount) => $totalAmount > 0 ? (int) min(100, round($amount / $totalAmount * 100)) : 0;
                            $progressPercentage = $percentOf($validPaidAmount);
                            $afterValidationPercentage = $percentOf($afterValidationPaid);

                            $willFullyPaid = $payment->status === 'waiting_verification' && $remainingAfterValidation <= 0;

                            // Kolom Progress cukup persentase; rincian nominal ada di tooltip.
                            $rupiahShort = fn ($amount) => 'Rp' . number_format($amount, 0, ',', '.');
                            [$progressLabel, $progressClass, $progressDetail] = match (true) {
                                $payment->status === 'waiting_verification' => [
                                    'Menunggu verifikasi',
                                    'text-yellow-700',
                                    $willFullyPaid ? 'Jika divalidasi: lunas' : 'Jika divalidasi: sisa ' . $rupiahShort($remainingAfterValidation),
                                ],
                                $remainingNow <= 0 && $totalAmount > 0 => ['Lunas', 'text-green-700', $rupiahShort($validPaidAmount) . ' terbayar'],
                                $validPaidAmount > 0 => ['Cicilan', 'text-polmind-blue', 'Sisa ' . $rupiahShort($remainingNow) . ' dari ' . $rupiahShort($totalAmount)],
                                default => ['Belum dibayar', 'text-red-600', 'Sisa ' . $rupiahShort($remainingNow)],
                            };

                            $proofUrl = $payment->proof_file_path
                                ? route('admin.payments.proof', $payment)
                                : null;

                            $registrationPath = $payment->applicant?->registration_path ?? 'umum';
                        @endphp

                        <tr class="align-top transition hover:bg-slate-50">
                            <td class="py-3 pl-5 pr-2 text-slate-500">{{ $payments->firstItem() + $loop->index }}</td>
                            <td class="px-3 py-3">
                                <p class="font-bold text-polmind-blue">
                                    {{ $payment->applicant?->registration_number }}
                                </p>
                                <p class="mt-0.5 font-semibold text-slate-800">
                                    {{ $payment->applicant?->full_name }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $payment->applicant?->studyProgram?->code ?? '-' }}
                                    ·
                                    {{ $payment->applicant?->classType?->name ?? '-' }}
                                </p>

                                <span class="mt-1.5 inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ \App\Models\RegistrationPath::badgeClass($registrationPath) }}">
                                    {{ $payment->applicant?->registration_path_label ?? 'Umum' }}
                                </span>
                            </td>

                            <td class="px-3 py-3" title="{{ $progressLabel }} · {{ $progressDetail }} · Total tagihan {{ $rupiahShort($totalAmount) }}">
                                <p class="text-base font-bold tabular-nums {{ $progressClass }}">{{ $progressPercentage }}%</p>
                                @if($payment->status === 'waiting_verification')
                                    <p class="mt-0.5 whitespace-nowrap text-[11px] font-semibold text-slate-500">&rarr; {{ $afterValidationPercentage }}% jika valid</p>
                                @endif
                            </td>

                            <td class="px-3 py-3">
                                <p class="whitespace-nowrap text-xs font-semibold text-slate-500">
                                    {{ $payment->payment_number }}
                                </p>

                                <p class="mt-0.5 text-base font-bold text-slate-900">
                                    Rp{{ number_format($payment->amount, 0, ',', '.') }}
                                </p>

                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $invoiceTypeLabels[$invoice?->type] ?? '-' }}
                                    · Transfer {{ $payment->transfer_date?->format('d/m/Y') ?? '-' }}
                                </p>

                                @if($payment->allocations->isNotEmpty())
                                    <ul class="mt-1 space-y-0.5 text-xs text-slate-600">
                                        @foreach($payment->allocations as $allocation)
                                            <li>{{ $allocation->feeComponent?->name ?? $allocation->name }}: <span class="font-semibold">Rp{{ number_format($allocation->amount, 0, ',', '.') }}</span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>

                            <td class="px-3 py-3">
                                <p class="font-semibold text-slate-700">
                                    {{ $payment->sender_name ?? '-' }}
                                </p>

                                <p class="mt-0.5 max-w-56 text-xs text-slate-500">
                                    {{ $payment->sender_bank ?? '-' }}
                                    @if($payment->paymentMethod)
                                        &rarr; <span class="font-semibold text-slate-700">{{ $payment->paymentMethod->label }}</span>
                                    @endif
                                </p>
                            </td>

                            <td class="px-3 py-3">
                                <span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-bold {{ $statusClasses[$payment->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $statusLabels[$payment->status] ?? $payment->status }}
                                </span>

                                @if($payment->verified_at)
                                    <p class="mt-1 whitespace-nowrap text-[11px] text-slate-500">
                                        {{ $payment->verified_at->format('d/m/Y H:i') }}
                                    </p>
                                @endif

                                @if($payment->admin_note)
                                    {{-- Merah hanya untuk alasan penolakan; catatan lain (mis. bayar di kampus) netral. --}}
                                    <div class="mt-2 max-w-56 rounded-lg border p-2 text-xs leading-5 {{ $payment->status === 'rejected' ? 'border-red-200 bg-red-50 text-red-700' : 'border-slate-200 bg-slate-50 text-slate-600' }}">
                                        <p class="font-bold">Catatan</p>
                                        <p class="mt-0.5">{{ $payment->admin_note }}</p>
                                    </div>
                                @endif
                            </td>

                            <td class="py-3 pl-3 pr-5">
                                {{-- Tombol kecil yang membungkus jadi dua baris agar kolom aksi tetap sempit. --}}
                                <div class="ml-auto flex max-w-44 flex-wrap justify-end gap-1.5">
                                    @if($payment->invoice)
                                        <a href="{{ route('admin.invoices.print', $payment->invoice) }}" target="_blank" rel="noopener"
                                           title="Cetak invoice {{ $payment->invoice->invoice_number }}"
                                           class="inline-flex items-center gap-1 rounded-md border border-slate-300 px-2 py-1 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-50">
                                            <x-icon name="document-text" class="h-3.5 w-3.5" stroke-width="2" />
                                            Invoice
                                        </a>

                                        @if($payment->status === 'valid')
                                            <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" rel="noopener"
                                               title="Cetak kwitansi {{ $payment->receipt_number ?? $payment->payment_number }}"
                                               class="inline-flex items-center gap-1 rounded-md border border-green-200 bg-green-50 px-2 py-1 text-[11px] font-semibold text-green-700 transition hover:bg-green-100">
                                                <x-icon name="document-text" class="h-3.5 w-3.5" stroke-width="2" />
                                                Kwitansi
                                            </a>
                                        @endif
                                    @endif

                                    <a href="{{ url('/admin/applicants/' . $payment->applicant?->registration_number) }}"
                                       class="rounded-md border border-slate-300 px-2 py-1 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50">
                                        Detail
                                    </a>

                                    @if($proofUrl)
                                        <a href="{{ $proofUrl }}"
                                           @click.prevent="$store.preview.show($el.href, @js(basename($payment->proof_file_path)))"
                                           title="{{ $payment->proof_file_name }}"
                                           class="rounded-md border border-blue-200 bg-blue-50 px-2 py-1 text-[11px] font-semibold text-polmind-blue transition hover:bg-blue-100">
                                            Bukti
                                        </a>
                                    @endif

                                    @if($payment->status === 'waiting_verification')
                                        <form action="{{ route('admin.payments.accept', $payment) }}"
                                              method="POST"
                                              onsubmit="return confirm('{{ $willFullyPaid ? 'Validasi pembayaran ini dan lunaskan tagihan?' : 'Validasi pembayaran ini sebagai cicilan?' }}')">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="rounded-md bg-green-600 px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-green-700">
                                                Valid
                                            </button>
                                        </form>

                                        <button type="button"
                                                onclick="document.getElementById('reject-payment-form-{{ $payment->id }}').classList.toggle('hidden')"
                                                class="rounded-md bg-red-600 px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-red-700">
                                            Tolak
                                        </button>
                                    @elseif($payment->status === 'rejected')
                                        <form action="{{ route('admin.payments.destroy', $payment) }}"
                                              method="POST"
                                              x-data
                                              @submit.prevent="window.Swal.fire({
                                                  icon: 'warning',
                                                  title: 'Hapus pembayaran ditolak?',
                                                  text: @js($payment->payment_number . ' beserta bukti transfernya akan dihapus permanen dari riwayat pembayaran.'),
                                                  showCancelButton: true,
                                                  confirmButtonText: 'Ya, hapus',
                                                  cancelButtonText: 'Batal',
                                                  confirmButtonColor: '#dc2626',
                                              }).then((result) => result.isConfirmed && $el.submit())">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="rounded-md border border-red-200 bg-red-50 px-2 py-1 text-[11px] font-semibold text-red-700 transition hover:bg-red-100">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if($payment->status === 'waiting_verification')
                                    <form id="reject-payment-form-{{ $payment->id }}"
                                          action="{{ route('admin.payments.reject', $payment) }}"
                                          method="POST"
                                          class="ml-auto mt-2 hidden max-w-56 rounded-lg border border-red-200 bg-red-50 p-2">
                                        @csrf
                                        @method('PATCH')

                                        <textarea name="admin_note"
                                                  rows="3"
                                                  required
                                                  placeholder="Tulis alasan penolakan pembayaran..."
                                                  class="w-full rounded-lg border border-red-200 px-3 py-2 text-xs outline-none focus:border-red-500 focus:ring-4 focus:ring-red-100">{{ old('admin_note') }}</textarea>

                                        <div class="mt-2 flex justify-end gap-2">
                                            <button type="button"
                                                    onclick="document.getElementById('reject-payment-form-{{ $payment->id }}').classList.add('hidden')"
                                                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">
                                                Batal
                                            </button>

                                            <button type="submit"
                                                    class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white">
                                                Simpan Tolak
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-600">
                                    Tidak ada data pembayaran ditemukan.
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Coba reset filter atau tunggu camaba mengupload bukti pembayaran.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 p-6">
            <x-pagination :paginator="$payments" />
        </div>
    </div>

</div>
@endsection