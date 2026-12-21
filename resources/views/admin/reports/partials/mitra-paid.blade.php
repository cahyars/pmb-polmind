{{-- Siswa SMK Mitra Industri / Afiliasi yang terlanjur bayar formulir (untuk refund bendahara). Variabel: $report dari MitraFormatReport.
     Gaya .mx-* berasal dari partial mitra-sheets yang dimuat di halaman yang sama. --}}
@php
    $paid = $report['partnerPaid'];
    $paidTotal = $paid->sum(fn (array $item) => (float) $item['payment']->amount);
    $fileSuffix = \Illuminate\Support\Str::slug($report['wave']->name) . '-' . $report['date']->format('Y-m-d');
    $pendingRefund = $paid->filter(fn (array $item) => ! $item['payment']->refunded_at)->count();
    $canMarkRefund = (bool) auth('web')->user()?->canOpenRoute('admin.payments.refund');
@endphp

<style>
    .mx-paid tbody td { height: 30px; }
    .mx-paid tbody td.mx-left { text-align: left; white-space: normal; line-height: 1.35; padding: 4px 8px; }
    .mx-paid .mx-proof { display: block; margin: 6px auto; height: 110px; max-width: 130px; object-fit: contain; border: 1px solid #D9D9D9; }
    .mx-refund { display: inline-block; padding: 4px 12px; border: 1px solid; border-radius: 9999px; font: 700 12px/1.4 Arial, 'Liberation Sans', Helvetica, sans-serif; white-space: nowrap; }
    button.mx-refund { cursor: pointer; }
    button.mx-refund:hover { filter: brightness(0.94); }
    .mx-refund-todo { background: #FEF2F2; color: #B91C1C; border-color: #FCA5A5; }
    .mx-refund-done { background: #F0FDF4; color: #15803D; border-color: #86EFAC; }
    .mx-refund-meta { margin-top: 4px; font-size: 11px; color: #4B5563; }
</style>

<section id="refund-mitra" class="rounded-xl border border-slate-200 bg-white shadow-sm" style="scroll-margin-top: 96px">
    <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-base font-bold text-slate-900">Siswa SMK Mitra Industri dan Afiliasi yang Bayar</h2>
            <p class="mt-1 text-xs leading-5 text-slate-500">
                Formulir siswa mitra gratis, jadi pembayaran valid di bawah perlu direfund bendahara.
                Data mengikuti gelombang dan tanggal H di atas.
                @if($canMarkRefund)Klik badge Status Refund untuk mengubah statusnya.@endif
            </p>
        </div>
        <div class="flex shrink-0 gap-2">
            {{-- Tanpa [data-label]: teks tetap "PNG" saat gambar disiapkan, tombol cukup redup (disabled). --}}
            <button type="button" data-download-report="mitra-paid"
                    data-filename="siswa-mitra-bayar-formulir-{{ $fileSuffix }}.png"
                    title="Download PNG" aria-label="Download PNG"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-polmind-yellow px-4 py-2.5 text-sm font-bold text-polmind-blue-dark transition hover:brightness-95 disabled:cursor-wait disabled:opacity-70">
                <x-icon name="download" class="h-4 w-4" stroke-width="2" />
                PNG
            </button>
            <a href="{{ route('admin.reports.export-mitra-paid', ['wave' => $report['wave']->id, 'date' => $report['date']->toDateString()]) }}"
               title="Export Excel (XLSX)" aria-label="Export Excel (XLSX)"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-green-700">
                <x-icon name="download" class="h-4 w-4" stroke-width="2" />
                XLSX
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mx-4 mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700" role="status">
            {{ session('success') }}
        </div>
    @endif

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
                    <col style="width: 42px"><col style="width: 130px"><col style="width: 210px"><col style="width: 210px">
                    <col style="width: 135px"><col style="width: 100px"><col style="width: 150px"><col style="width: 140px">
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
                        <th class="mx-wrap">STATUS REFUND</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paid as $item)
                        @php
                            $payment = $item['payment'];
                        @endphp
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
                            <td>
                                {{-- Form biasa tanpa atribut Alpine agar tetap aman untuk Download PNG. --}}
                                @php
                                    $refunded = (bool) $payment->refunded_at;
                                    $badgeLabel = $refunded ? 'Sudah direfund' : 'Belum direfund';
                                    $badgeClass = 'mx-refund ' . ($refunded ? 'mx-refund-done' : 'mx-refund-todo');
                                    $who = $payment->payment_number . ' (' . $item['applicant']->full_name . ')';
                                @endphp
                                @if($canMarkRefund)
                                    <form method="POST" action="{{ route('admin.payments.refund', $payment) }}"
                                          onsubmit="return confirm({{ $refunded ? \Illuminate\Support\Js::from('Batalkan tanda refund ' . $who . '? Status kembali menjadi Belum direfund.') : \Illuminate\Support\Js::from('Tandai pembayaran ' . $who . ' sudah direfund?') }})">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="refunded" value="{{ $refunded ? 0 : 1 }}">
                                        <button type="submit" class="{{ $badgeClass }}"
                                                title="{{ $refunded ? 'Ditandai ' . $payment->refunded_by_name . ' pada ' . $payment->refunded_at->translatedFormat('d F Y H.i') . '. Klik untuk membatalkan.' : 'Klik bila uang sudah dikembalikan ke camaba.' }}">
                                            {{ $badgeLabel }}
                                        </button>
                                    </form>
                                @else
                                    <span class="{{ $badgeClass }}">{{ $badgeLabel }}</span>
                                @endif
                                @if($refunded)
                                    <div class="mx-refund-meta">{{ $payment->refunded_at->translatedFormat('d F Y') }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">Tidak ada siswa mitra yang membayar formulir.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="mx-grand">
                        <td colspan="5" class="mx-yellow">JUMLAH</td>
                        <td class="mx-yellow" style="text-align: right">{{ $paidTotal > 0 ? number_format($paidTotal, 0, '.', ',') : '-' }}</td>
                        <td class="mx-yellow"></td>
                        <td class="mx-yellow">{{ $paid->isEmpty() ? '' : ($pendingRefund ? $pendingRefund . ' belum direfund' : 'Semua sudah direfund') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>
