@extends('layouts.admin')

@section('title', 'Dashboard Keuangan PMB')
@section('page_title', 'Dashboard Keuangan PMB')
@section('page_subtitle', 'Ringkasan penerimaan pembayaran formulir, daftar ulang (SPI & UKT), serta tagihan calon mahasiswa.')

@section('content')
<div class="space-y-8">

    {{-- Alert Berhasil / Gagal --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-5 py-4 text-sm font-semibold text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Kartu Statistik Pemasukan --}}
    {{-- Empat kolom baru di layar lebar (xl) agar nominal miliaran tetap muat di kartunya. --}}
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Total Kas Masuk --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Kas Diterima</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                Rp {{ number_format($validAmount, 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xs text-slate-500 font-medium">
                {{ $validCount }} transaksi terverifikasi
            </div>
        </div>

        {{-- Menunggu Approval --}}
        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-800">Menunggu Verifikasi</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold tracking-tight text-amber-950">
                Rp {{ number_format($waitingAmount, 0, ',', '.') }}
            </div>
            <div class="mt-1 flex items-center justify-between text-xs">
                <span class="font-semibold text-amber-700">{{ $waitingCount }} bukti pembayaran</span>
                <a href="{{ route('admin.payments.index', ['status' => 'waiting_verification']) }}" class="font-bold text-amber-800 hover:underline">
                    Periksa &rarr;
                </a>
            </div>
        </div>

        {{-- Pembayaran Formulir --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pemasukan Formulir</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                Rp {{ number_format($registrationPaidAmount, 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xs text-slate-500 font-medium">
                Biaya registrasi camaba
            </div>
        </div>

        {{-- Pemasukan Daftar Ulang --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pemasukan Daftar Ulang</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                Rp {{ number_format($reRegistrationPaidAmount, 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xs text-slate-500 font-medium">
                SPI, UKT & komponen awal
            </div>
        </div>
    </div>

    {{-- Status Tagihan Daftar Ulang (SPI & UKT) --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Status Tagihan Daftar Ulang</h3>
                <p class="mt-1 text-xs text-slate-500">Progres pelunasan tagihan SPI dan UKT camaba diterima.</p>

                <div class="mt-6 space-y-4">
                    <div class="flex items-center justify-between text-xs">
                        <span class="flex items-center gap-2 text-slate-700 font-medium">
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                            Lunas Penuh
                        </span>
                        <span class="font-bold text-slate-900">{{ $reRegPaidInvoices }} camaba</span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="flex items-center gap-2 text-slate-700 font-medium">
                            <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                            Skema Cicilan (Sebagian)
                        </span>
                        <span class="font-bold text-slate-900">{{ $reRegPartialInvoices }} camaba</span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="flex items-center gap-2 text-slate-700 font-medium">
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                            Belum Lunas / Menunggu
                        </span>
                        <span class="font-bold text-slate-900">{{ $reRegUnpaidInvoices }} camaba</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 border-t border-slate-100 pt-4 flex gap-2">
                <a href="{{ route('admin.payments.index') }}" class="w-full text-center rounded-lg border border-slate-300 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Buka Semua Pembayaran
                </a>
            </div>
        </div>

        {{-- Shortcut Laporan & Rekap --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2 flex flex-col justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Aksi Cepat & Laporan Keuangan</h3>
                <p class="mt-1 text-xs text-slate-500">Unduh data transaksi pembayaran dan monitoring rekening tujuan.</p>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <a href="{{ route('admin.reports.show', 'pembayaran') }}"
                       class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-polmind-blue hover:bg-blue-50/40">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-polmind-blue">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-900 block">Laporan Rekapitulasi</span>
                            <span class="text-[11px] text-slate-500">Tabel komparasi target & realisasi pemasukan per jalur/gelombang.</span>
                        </div>
                    </a>

                    <a href="{{ route('admin.reports.export-payments') }}"
                       class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-emerald-600 hover:bg-emerald-50/40">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-900 block">Ekspor Excel Pembayaran</span>
                            <span class="text-[11px] text-slate-500">Download rekap data lengkap pembayaran ke format spreadsheet.</span>
                        </div>
                    </a>
                </div>
            </div>

            <div class="mt-6 border-t border-slate-100 pt-4 flex justify-between items-center text-xs">
                <span class="text-slate-500">Tahun Akademik: <strong>{{ $pmbYear?->name ?? 'Semua' }}</strong></span>
                <a href="{{ route('admin.payment-methods.index') }}" class="font-semibold text-polmind-blue hover:underline">
                    Kelola Rekening Bank Tujuan &rarr;
                </a>
            </div>
        </div>
    </div>

    {{-- Pembayaran Terbaru Menunggu Approval --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Antrean Verifikasi Pembayaran Terbaru</h3>
                <p class="text-xs text-slate-500">Bukti transfer yang baru saja diunggah oleh calon mahasiswa.</p>
            </div>
            <a href="{{ route('admin.payments.index', ['status' => 'waiting_verification']) }}" class="text-xs font-bold text-polmind-blue hover:underline">
                Lihat Semua Antrean ({{ $waitingCount }}) &rarr;
            </a>
        </div>

        <div class="relative overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-500 [&_th]:px-5 [&_th]:py-3.5 [&_th]:font-semibold">
                    <tr>
                        <th>Tgl Unggah</th>
                        <th>No. Tagihan</th>
                        <th>Nama Camaba</th>
                        <th>Jenis Tagihan</th>
                        <th>Nominal</th>
                        <th>Bank / Pengirim</th>
                        <th class="text-right">Aksi Approval</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pendingPayments as $pay)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3 text-slate-500 whitespace-nowrap">
                                {{ $pay->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-5 py-3 font-mono font-semibold text-slate-800">
                                {{ $pay->invoice?->invoice_number ?: '-' }}
                            </td>
                            <td class="px-5 py-3">
                                <div class="font-bold text-slate-900">{{ $pay->applicant?->full_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $pay->applicant?->studyProgram?->name }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold
                                    {{ $pay->invoice?->type === 'registration' ? 'bg-sky-100 text-sky-700' : 'bg-indigo-100 text-indigo-700' }}">
                                    {{ $pay->invoice?->type === 'registration' ? 'Formulir' : 'Daftar Ulang' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 font-bold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($pay->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                <div>{{ $pay->sender_bank ?: 'Bank' }}</div>
                                <div class="text-[11px] text-slate-400">a.n. {{ $pay->sender_name ?: '-' }}</div>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.payments.index', ['keyword' => $pay->applicant?->registration_number]) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg bg-polmind-blue px-3 py-1.5 text-xs font-semibold text-white hover:bg-polmind-blue-dark">
                                    <span>Verifikasi</span>
                                    <span>&rarr;</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-slate-500">
                                Tidak ada antrean pembayaran yang menunggu verifikasi saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
