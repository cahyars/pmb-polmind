{{-- Siswa SMK Mitra Industri / Afiliasi yang terlanjur bayar formulir (untuk refund bendahara). Variabel: $report dari MitraFormatReport.
     Gaya .mx-* berasal dari partial mitra-sheets yang dimuat di halaman yang sama. --}}
@php
    $paid = $report['partnerPaid'];
    $paidTotal = $paid->sum(fn (array $item) => (float) $item['payment']->amount);
    $fileSuffix = \Illuminate\Support\Str::slug($report['wave']->name) . '-' . $report['date']->format('Y-m-d');
@endphp

<style>
    .mx-paid tbody td { height: 30px; }
    .mx-paid tbody td.mx-left { text-align: left; }
    .mx-paid .mx-proof { display: block; margin: 6px auto; height: 110px; max-width: 150px; object-fit: contain; border: 1px solid #D9D9D9; }
</style>

<section class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-base font-bold text-slate-900">Siswa SMK Mitra Industri dan Afiliasi yang Bayar</h2>
            <p class="mt-1 text-xs leading-5 text-slate-500">
                Formulir siswa mitra gratis, jadi pembayaran valid di bawah perlu direfund bendahara.
                Data mengikuti gelombang dan tanggal H di atas.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" data-download-report="mitra-paid"
                    data-filename="siswa-mitra-bayar-formulir-{{ $fileSuffix }}.png"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-polmind-yellow px-4 py-2.5 text-sm font-bold text-polmind-blue-dark transition hover:brightness-95 disabled:cursor-wait disabled:opacity-70">
                <x-icon name="download" class="h-4 w-4" stroke-width="2" />
                <span data-label>Download PNG</span>
            </button>
            <a href="{{ route('admin.reports.export-mitra-paid', ['wave' => $report['wave']->id, 'date' => $report['date']->toDateString()]) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-green-700">
                <x-icon name="download" class="h-4 w-4" stroke-width="2" />
                Export Excel
            </a>
        </div>
    </div>

    {{-- Klik bukti membuka pratinjau. Handler sengaja di luar #mitra-paid: atribut Alpine (@click) membuat
         serialisasi html-to-image tidak valid sehingga Download PNG gagal. --}}
    <div class="overflow-x-auto p-4"
         @click="const link = $event.target.closest('a[data-preview-name]'); if (link) { $event.preventDefault(); $store.preview.show(link.href, link.dataset.previewName) }">
        <div id="mitra-paid" class="mx-report mx-paid">
            <div class="mx-title">
                {{ \App\Services\Reports\MitraPaidExport::TITLE }}<br>
                @if($report['academicYear'])TAHUN AKADEMIK {{ $report['academicYear'] }}<br>@endif
                {{ mb_strtoupper($report['wave']->name) }}
            </div>

            <table class="mx-sheet">
                <colgroup>
                    <col style="width: 42px"><col style="width: 140px"><col style="width: 260px"><col style="width: 250px">
                    <col style="width: 150px"><col style="width: 112px"><col style="width: 170px">
                </colgroup>
                <thead>
                    <tr style="height: 44px">
                        <th>NO</th>
                        <th class="mx-wrap">NOMOR PENDAFTAR</th>
                        <th>NAMA</th>
                        <th>ASAL SEKOLAH</th>
                        <th class="mx-wrap">TANGGAL BAYAR</th>
                        <th class="mx-wrap">NOMINAL<br>(Rp)</th>
                        <th>BUKTI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paid as $item)
                        @php($payment = $item['payment'])
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item['applicant']->registration_number }}</td>
                            <td class="mx-left">{{ $item['applicant']->full_name }}</td>
                            <td class="mx-left">{{ $item['applicant']->education?->school_name }}</td>
                            <td>{{ $item['paid_on']->translatedFormat('d F Y') }}</td>
                            <td class="mx-money">{{ number_format((float) $payment->amount, 0, '.', ',') }}</td>
                            <td>
                                @if($payment->proof_file_path)
                                    <a href="{{ route('admin.payments.proof', $payment) }}" target="_blank" rel="noopener"
                                       data-preview-name="{{ basename($payment->proof_file_path) }}" title="Lihat bukti {{ $payment->payment_number }}">
                                        <img src="{{ route('admin.payments.proof', $payment) }}" alt="Bukti {{ $payment->payment_number }}" class="mx-proof">
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Tidak ada siswa mitra yang membayar formulir.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="mx-grand">
                        <td colspan="5" class="mx-yellow">JUMLAH</td>
                        <td class="mx-yellow" style="text-align: right">{{ $paidTotal > 0 ? number_format($paidTotal, 0, '.', ',') : '-' }}</td>
                        <td class="mx-yellow"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>
