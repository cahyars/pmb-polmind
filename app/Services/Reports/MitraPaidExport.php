<?php

namespace App\Services\Reports;

use App\Models\Payment;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Excel "Siswa SMK Mitra Industri dan Afiliasi yang bayar" untuk bendahara (refund formulir),
 * dengan gambar bukti transfer tertanam di kolom Bukti agar bisa dicek tanpa login PMB.
 */
class MitraPaidExport
{
    public const TITLE = 'SISWA SMK MITRA INDUSTRI DAN AFILIASI YANG BAYAR';

    private const HEADERS = ['NO', 'NOMOR PENDAFTAR', 'NAMA', 'ASAL SEKOLAH', 'TANGGAL BAYAR', 'NOMINAL (Rp)', 'BUKTI', 'STATUS REFUND'];

    private const FILL_HEADER = '5C9BD5';

    private const FILL_TOTAL = 'FFFF00';

    private const MONEY = '#,##0';

    private const HEADER_ROW = 5;

    // Ukuran gambar bukti di sel (piksel layar) dan sisi terpanjang yang disimpan (masih terbaca saat di-zoom).
    private const PROOF_HEIGHT = 160;

    private const PROOF_MAX_WIDTH = 216;

    private const PROOF_MAX_EDGE = 1200;

    private const PROOF_COLUMN_WIDTH = 32;

    public static function download(array $report, string $filename): StreamedResponse
    {
        $spreadsheet = self::spreadsheet($report);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public static function spreadsheet(array $report): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Mitra Bayar Formulir');

        // Baris 1-3: judul seperti sheet laporan sore.
        $titles = [self::TITLE, $report['academicYear'] ? 'TAHUN AKADEMIK ' . $report['academicYear'] : null, mb_strtoupper($report['wave']->name)];
        foreach (array_values(array_filter($titles)) as $index => $title) {
            $row = $index + 1;
            $sheet->setCellValue("A{$row}", $title);
            $sheet->mergeCells("A{$row}:H{$row}");
        }
        $sheet->getStyle('A1:H3')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1:H3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $header = self::HEADER_ROW;
        $sheet->fromArray(self::HEADERS, null, "A{$header}");

        $row = $header + 1;
        foreach ($report['partnerPaid'] as $index => $item) {
            $applicant = $item['applicant'];
            $payment = $item['payment'];

            $sheet->fromArray([
                $index + 1,
                $applicant->registration_number,
                $applicant->full_name,
                $applicant->education?->school_name,
                $item['paid_on']->translatedFormat('d F Y'),
                (float) $payment->amount,
            ], null, "A{$row}");

            $drawing = self::proofDrawing($payment);
            if ($drawing) {
                $drawing->setCoordinates("G{$row}");
                // Tengah kolom: lebar kolom Excel ~ 7 px per karakter + 5 px.
                $drawing->setOffsetX(max(6, (int) round((self::PROOF_COLUMN_WIDTH * 7 + 5 - $drawing->getWidth()) / 2)));
                $drawing->setOffsetY(6);
                $drawing->setWorksheet($sheet);
                // Tinggi baris dalam poin (1 px = 0,75 pt), sisakan margin atas-bawah.
                $sheet->getRowDimension($row)->setRowHeight(($drawing->getHeight() + 12) * 0.75);
            } else {
                $sheet->setCellValue("G{$row}", $payment->proof_file_path ? 'Berkas tidak ditemukan' : 'Tanpa berkas');
            }

            $refunded = $payment->refunded_at !== null;
            $sheet->setCellValue("H{$row}", $refunded ? "Sudah direfund\n" . $payment->refunded_at->translatedFormat('d F Y') : 'Belum direfund');
            // Warna sama dengan badge Status Refund di halaman: [isi, teks].
            [$fill, $color] = $refunded ? ['F0FDF4', '15803D'] : ['FEF2F2', 'B91C1C'];
            $sheet->getStyle("H{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fill);
            $sheet->getStyle("H{$row}")->getFont()->setBold(true)->getColor()->setRGB($color);

            $row++;
        }

        if ($report['partnerPaid']->isEmpty()) {
            $sheet->setCellValue("A{$row}", 'Tidak ada siswa mitra yang membayar formulir.');
            $sheet->mergeCells("A{$row}:H{$row}");
            $row++;
        }

        // Baris jumlah: total nominal dan sisa yang belum direfund.
        $total = $row;
        $sheet->setCellValue("A{$total}", 'JUMLAH');
        $sheet->mergeCells("A{$total}:E{$total}");
        $sheet->setCellValue("F{$total}", $report['partnerPaid']->isEmpty() ? 0 : '=SUM(F' . ($header + 1) . ':F' . ($total - 1) . ')');
        $pending = $report['partnerPaid']->filter(fn (array $item) => $item['payment']->refunded_at === null)->count();
        if ($report['partnerPaid']->isNotEmpty()) {
            $sheet->setCellValue("H{$total}", $pending ? $pending . ' belum direfund' : 'Semua sudah direfund');
        }

        // Gaya: header biru laporan sore, garis tipis, angka ribuan, baris jumlah kuning.
        $table = "A{$header}:H{$total}";
        $sheet->getStyle($table)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($table)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$header}:H{$header}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$header}:H{$header}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::FILL_HEADER);
        $sheet->getStyle("A{$header}:H{$header}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension($header)->setRowHeight(30);
        $sheet->getStyle('A' . ($header + 1) . ":B{$total}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('E' . ($header + 1) . ":E{$total}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('G' . ($header + 1) . ":H{$total}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('H' . ($header + 1) . ":H{$total}")->getAlignment()->setWrapText(true);
        $sheet->getStyle('C' . ($header + 1) . ':D' . ($total - 1))->getAlignment()->setWrapText(true);
        $sheet->getStyle("F{$header}:F{$total}")->getNumberFormat()->setFormatCode(self::MONEY);
        $sheet->getStyle("A{$total}:H{$total}")->getFont()->setBold(true);
        $sheet->getStyle("A{$total}:H{$total}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::FILL_TOTAL);
        $sheet->getStyle("A{$total}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension($total)->setRowHeight(22);
        $sheet->freezePane('A' . ($header + 1));

        foreach (['A' => 5, 'B' => 19, 'C' => 32, 'D' => 34, 'E' => 19, 'F' => 15, 'G' => self::PROOF_COLUMN_WIDTH, 'H' => 21] as $letter => $width) {
            $sheet->getColumnDimension($letter)->setWidth($width);
        }

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);

        return $spreadsheet;
    }

    /**
     * Gambar bukti transfer sebagai thumbnail di sel. Foto HP menyimpan arah putar di EXIF yang
     * diabaikan GD, jadi diputar dulu; resolusi diperkecil agar ukuran berkas Excel tetap wajar.
     */
    private static function proofDrawing(Payment $payment): ?MemoryDrawing
    {
        $disk = Storage::disk('local');

        if (! $payment->proof_file_path || ! $disk->exists($payment->proof_file_path)) {
            return null;
        }

        $contents = $disk->get($payment->proof_file_path);
        $image = @imagecreatefromstring($contents);
        $info = @getimagesizefromstring($contents);

        if (! $image || ! $info) {
            return null;
        }

        $orientation = $info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')
            ? (int) (@exif_read_data($disk->path($payment->proof_file_path))['Orientation'] ?? 1)
            : 1;
        $image = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        $scale = self::PROOF_MAX_EDGE / max(imagesx($image), imagesy($image));
        if ($scale < 1) {
            $image = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale));
        }

        $png = $info[2] === IMAGETYPE_PNG;
        if ($png) {
            imagesavealpha($image, true);
        }

        $drawing = new MemoryDrawing;
        $drawing->setName('Bukti ' . $payment->payment_number);
        $drawing->setDescription('Bukti transfer ' . $payment->payment_number);
        $drawing->setImageResource($image);
        $drawing->setRenderingFunction($png ? MemoryDrawing::RENDERING_PNG : MemoryDrawing::RENDERING_JPEG);
        $drawing->setMimeType($png ? MemoryDrawing::MIMETYPE_PNG : MemoryDrawing::MIMETYPE_JPEG);
        $drawing->setResizeProportional(true);
        $drawing->setHeight(self::PROOF_HEIGHT);
        if ($drawing->getWidth() > self::PROOF_MAX_WIDTH) {
            $drawing->setWidth(self::PROOF_MAX_WIDTH);
        }

        return $drawing;
    }
}
