<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lembar Penilaian Wawancara HR - Gelombang {{ $wave->wave_number }}</title>
    <style>
        @page {
            size: A3 landscape;
            margin: 12mm 15mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            margin-bottom: 12px;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
        }
        .header h1 {
            font-size: 16px;
            margin: 0 0 4px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header h2 {
            font-size: 13px;
            margin: 0 0 4px 0;
            font-weight: normal;
        }
        .header .meta {
            font-size: 11px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #333;
            padding: 5px 6px;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            font-size: 10px;
        }
        td {
            vertical-align: middle;
            font-size: 10.5px;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .font-mono { font-family: monospace; }
        .footer-sign {
            margin-top: 25px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }
        .sign-box {
            width: 250px;
            text-align: center;
        }
        .sign-space {
            height: 60px;
        }
        @media print {
            .no-print { display: none; }
            body { -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="background: #eef2ff; border: 1px solid #c7d2fe; padding: 10px 15px; margin-bottom: 15px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <strong>Mode Cetak Lembar Penilaian Fisik A3 (HR Industri)</strong> &bull; Total: {{ $applicants->count() }} Peserta
        </div>
        <button onclick="window.print()" style="background: #1e40af; color: #fff; border: none; padding: 6px 14px; border-radius: 6px; font-weight: bold; cursor: pointer;">
            🖨️ Cetak Dokumen Sekarang
        </button>
    </div>

    <div class="header">
        <h1>SELEKSI PENERIMAAN MAHASISWA BARU - FORM PENILAIAN WAWANCARA</h1>
        <h2>POLITEKNIK MITRA INDUSTRI MM2100 &bull; TAHUN AKADEMIK 2026/2027</h2>
        <div class="meta">
            Gelombang: {{ $wave->name }} @if($batch) &bull; {{ $batch->name }} @endif
            @if($group) &bull; Kelompok: {{ $group->name }} @else &bull; Seluruh Kelompok @endif
            &bull; Waktu Pelaksanaan: 09.00 - 12.00 WIB
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 28px;">NO</th>
                <th rowspan="2" style="width: 75px;">NO. PESERTA</th>
                <th rowspan="2" style="width: 170px;">NAMA LENGKAP</th>
                <th rowspan="2" style="width: 80px;">PRODI PILIHAN</th>
                <th colspan="6">PENILAIAN KARAKTER<br><span style="font-weight: normal; font-size: 9px;">(Skala 1 = Sangat Kurang, 2 = Kurang, 3 = Cukup, 4 = Kuat, 5 = Sangat Kuat)</span></th>
                <th rowspan="2" style="width: 60px;">TOTAL SKOR<br><span style="font-weight: normal; font-size: 8.5px;">(Max 30)</span></th>
                <th rowspan="2" style="width: 110px;">PEMINATAN<br><span style="font-weight: normal; font-size: 8px;">1: DN | 2: LN | 3: Usaha</span></th>
                <th rowspan="2">CATATAN KHUSUS / REKOMENDASI PEWAWANCARA</th>
            </tr>
            <tr>
                <th style="width: 50px;">Motivasi Diri</th>
                <th style="width: 50px;">Disiplin</th>
                <th style="width: 50px;">Tanggung Jawab</th>
                <th style="width: 50px;">Kerja Sama</th>
                <th style="width: 50px;">Komunikasi</th>
                <th style="width: 50px;">Daya Juang</th>
            </tr>
        </thead>
        <tbody>
            @forelse($applicants as $index => $app)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center font-mono font-bold">{{ $app->selection_number ?: ($app->registration_number ?? '-') }}</td>
                    <td class="font-bold">{{ $app->full_name }}</td>
                    <td class="text-center font-bold">{{ $app->studyProgram?->code ?? '-' }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="text-center" style="padding: 20px;">Belum ada peserta siap seleksi di gelombang ini.</td>
                </tr>
            @endforelse

            {{-- 3 Baris Cadangan Kosong untuk Peserta Susulan / Walk-in --}}
            @for($i = 1; $i <= 3; $i++)
                <tr style="background-color: #fafafa;">
                    <td class="text-center" style="color: #888;">{{ $applicants->count() + $i }}</td>
                    <td style="color: #aaa; text-align: center;">Cadangan</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            @endfor
        </tbody>
    </table>

    <div class="footer-sign">
        <div class="sign-box">
            <div>Mengetahui,</div>
            <div style="font-weight: bold; margin-top: 2px;">PIC Dosen (Notulis)</div>
            <div class="sign-space"></div>
            <div style="border-bottom: 1px dotted #000; margin: 0 20px;"></div>
            <div style="font-size: 10px; color: #555; margin-top: 3px;">NIDN / NIP.</div>
        </div>

        <div class="sign-box">
            <div>Bekasi, {{ now()->translatedFormat('d F Y') }}</div>
            <div style="font-weight: bold; margin-top: 2px;">Pewawancara HR Industri 1</div>
            <div class="sign-space"></div>
            <div style="border-bottom: 1px dotted #000; margin: 0 20px;"></div>
            <div style="font-size: 10px; color: #555; margin-top: 3px;">PT. .................................................</div>
        </div>

        <div class="sign-box">
            <div>Bekasi, {{ now()->translatedFormat('d F Y') }}</div>
            <div style="font-weight: bold; margin-top: 2px;">Pewawancara HR Industri 2</div>
            <div class="sign-space"></div>
            <div style="border-bottom: 1px dotted #000; margin: 0 20px;"></div>
            <div style="font-size: 10px; color: #555; margin-top: 3px;">PT. .................................................</div>
        </div>
    </div>

</body>
</html>
