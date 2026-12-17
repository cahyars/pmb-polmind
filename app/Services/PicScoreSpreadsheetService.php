<?php

namespace App\Services;

use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\Selection;
use App\Models\SelectionComponent;
use App\Models\SelectionGroup;
use App\Models\SelectionScore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PicScoreSpreadsheetService
{
    private const FILL_HEADER = '003B82'; // Polmind Blue
    private const FILL_INPUT = 'FEF9C3';  // Soft Yellow (kolom input)
    private const FILL_CALC = 'F1F5F9';   // Soft Slate/Gray (kolom kalkulasi)

    /**
     * Download template Excel untuk komponen tes tertentu.
     */
    public function downloadTemplate(
        SelectionComponent $component,
        ?AdmissionWave $wave = null,
        ?SelectionGroup $group = null,
        ?int $batchId = null
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheetTitle = substr($component->code ?: $component->name, 0, 30);
        $sheet->setTitle($sheetTitle);

        // Header Dokumen
        $sheet->setCellValue('A1', 'FORM PENILAIAN SELEKSI PMB - POLITEKNIK MITRA INDUSTRI');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('003B82');

        $waveLabel = $wave ? "Gelombang {$wave->wave_number} ({$wave->name})" : 'Semua Gelombang';
        $groupLabel = $group ? " | Kelompok: {$group->name}" : '';
        $sheet->setCellValue('A2', "Pos Penilaian: {$component->name} ({$component->code}) · Bobot: {$component->weight}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet->setCellValue('A3', "Tahun PMB: " . ($wave?->pmbYear?->name ?? 'PMB') . " · {$waveLabel}{$groupLabel}");
        $sheet->getStyle('A3')->getFont()->setSize(10)->getColor()->setRGB('64748B');

        // Tentukan Kolom Sesuai Jenis Tes
        $colIndex = fn (int $i) => Coordinate::stringFromColumnIndex($i);
        $code = strtoupper((string) $component->code);

        if ($code === 'TPA') {
            $headers = ['No', 'Nomor Peserta', 'Nama Lengkap', 'Program Studi', 'Skor Aktual (Max 45)', 'Skor Akhir (Rumus)', 'Keterangan'];
            $inputColStart = 5;
            $inputColEnd = 5;
        } elseif ($code === 'FISIK') {
            $headers = ['No', 'Nomor Peserta', 'Nama Lengkap', 'Program Studi', 'SCORE (0-100)', 'Putaran', 'Lebih Jarak', 'Keterangan'];
            $inputColStart = 5;
            $inputColEnd = 8;
        } elseif ($code === 'MCU') {
            $headers = ['No', 'Nomor Peserta', 'Nama Lengkap', 'Program Studi', 'Hasil MCU (Fit / Fit with notes / Unfit)', 'Keterangan (Catatan Medis)'];
            $inputColStart = 5;
            $inputColEnd = 6;
        } else {
            $headers = ['No', 'Nomor Peserta', 'Nama Lengkap', 'Program Studi', 'Nilai (0-100)'];
            $inputColStart = 5;
            $inputColEnd = 5;
        }

        // Tulis Baris Header (Baris 5)
        $headerRow = 5;
        foreach ($headers as $idx => $headerText) {
            $colLetter = $colIndex($idx + 1);
            $cellCoord = $colLetter . $headerRow;
            $sheet->setCellValue($cellCoord, $headerText);

            $style = $sheet->getStyle($cellCoord);
            $style->getFont()->setBold(true)->setSize(10);
            $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            // Styling Header
            if (($idx + 1) >= $inputColStart && ($idx + 1) <= $inputColEnd) {
                // Kolom Input: Kuning terang agar mencolok
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FDE047');
                $style->getFont()->getColor()->setRGB('713F12');
                $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            } else {
                // Kolom Data Sistem: Biru Polmind
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::FILL_HEADER);
                $style->getFont()->getColor()->setRGB('FFFFFF');
                $style->getAlignment()->setHorizontal(($idx < 2) ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_LEFT);
            }
        }
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        // Ambil Data Peserta yang Siap Seleksi
        $query = Applicant::testParticipants($wave?->id, $batchId)
            ->notAbsent()
            ->with(['studyProgram', 'selection.scores']);

        if ($group) {
            $query->where('selection_group_id', $group->id);
        }

        $applicants = $query->orderByRaw('selection_sequence is null, selection_sequence asc')
            ->orderBy('full_name')
            ->get();

        // Tulis Baris Data Peserta Mulai Baris 6
        $row = 6;
        foreach ($applicants as $idx => $app) {
            $scoreObj = $app->selection?->scores->firstWhere('selection_component_id', $component->id);

            $sheet->setCellValue('A' . $row, $idx + 1);
            $sheet->setCellValueExplicit('B' . $row, (string) ($app->selection_number ?: $app->registration_number), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $row, $app->full_name);
            $sheet->setCellValue('D' . $row, $app->studyProgram?->code ?? '-');

            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            if ($code === 'TPA') {
                $rawScore = $scoreObj?->raw_score;
                if ($rawScore !== null) {
                    $sheet->setCellValue('E' . $row, (float) $rawScore);
                }
                $sheet->setCellValue('F' . $row, "=(E{$row}/45)*100");
                $sheet->setCellValue('G' . $row, "=IF(F{$row}>20,\"LULUS\",\"TIDAK LULUS\")");

                $sheet->getStyle('E' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('F' . $row)->getNumberFormat()->setFormatCode('0.00');
            } elseif ($code === 'FISIK') {
                if ($scoreObj?->score !== null) {
                    $sheet->setCellValue('E' . $row, (float) $scoreObj->score);
                }
                if ($scoreObj?->laps !== null) {
                    $sheet->setCellValue('F' . $row, (float) $scoreObj->laps);
                }
                if ($scoreObj?->extra_distance !== null) {
                    $sheet->setCellValue('G' . $row, $scoreObj->extra_distance);
                }
                if ($scoreObj?->notes !== null) {
                    $sheet->setCellValue('H' . $row, $scoreObj->notes);
                }

                $sheet->getStyle('E' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            } elseif ($code === 'MCU') {
                if ($scoreObj?->result_text !== null) {
                    $sheet->setCellValue('E' . $row, $scoreObj->result_text);
                }
                if ($scoreObj?->notes !== null) {
                    $sheet->setCellValue('F' . $row, $scoreObj->notes);
                }
                $sheet->getStyle('E' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            } else {
                if ($scoreObj?->score !== null) {
                    $sheet->setCellValue('E' . $row, (float) $scoreObj->score);
                }
                $sheet->getStyle('E' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            // Highlight baris input
            for ($c = $inputColStart; $c <= $inputColEnd; $c++) {
                $sheet->getStyle($colIndex($c) . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEFCE8');
            }

            $row++;
        }

        // Jika belum ada peserta, sediakan 3 baris kosong untuk contoh
        if ($applicants->isEmpty()) {
            for ($i = 0; $i < 3; $i++) {
                $sheet->setCellValue('A' . $row, $i + 1);
                $sheet->setCellValueExplicit('B' . $row, '1.00' . ($i + 1), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue('C' . $row, 'Contoh Nama Peserta ' . ($i + 1));
                $sheet->setCellValue('D' . $row, 'TRPL');

                if ($code === 'TPA') {
                    $sheet->setCellValue('E' . $row, 35 - ($i * 5));
                    $sheet->setCellValue('F' . $row, "=(E{$row}/45)*100");
                    $sheet->setCellValue('G' . $row, "=IF(F{$row}>20,\"LULUS\",\"TIDAK LULUS\")");
                } elseif ($code === 'FISIK') {
                    $sheet->setCellValue('E' . $row, 80);
                    $sheet->setCellValue('F' . $row, 8.6);
                    $sheet->setCellValue('G' . $row, '80m');
                } elseif ($code === 'MCU') {
                    $sheet->setCellValue('E' . $row, $i === 0 ? 'Fit' : 'Fit with notes');
                }
                $row++;
            }
        }

        // Border styling untuk seluruh tabel
        $lastRow = $row - 1;
        $totalCols = count($headers);
        $tableRange = 'A5:' . $colIndex($totalCols) . $lastRow;
        $sheet->getStyle($tableRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Auto-width kolom
        for ($c = 1; $c <= $totalCols; $c++) {
            $sheet->getColumnDimension($colIndex($c))->setAutoSize(true);
        }

        $filename = "Template_Nilai_{$component->code}_" . ($wave ? "Gel_{$wave->wave_number}" : "PMB") . ".xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Parse file Excel yang diunggah dan siapkan data preview sebelum diimpor.
     */
    public function previewUpload(UploadedFile $file, SelectionComponent $component, int $waveId): array
    {
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($file->getRealPath());

        $componentCode = strtoupper((string) $component->code);

        // Pilih sheet yang tepat: utamakan sheet yang mengandung kode komponen (misal 'TPA', 'Fisik', 'MCU')
        $targetSheet = $spreadsheet->getActiveSheet();
        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $normalizedSheet = strtoupper(trim($sheetName));
            if (str_contains($normalizedSheet, $componentCode) || str_contains($normalizedSheet, strtoupper($component->name))) {
                $targetSheet = $spreadsheet->getSheetByName($sheetName);
                break;
            }
        }

        $sheetNameUsed = $targetSheet->getTitle();
        $maxRow = min((int) $targetSheet->getHighestRow(), 1000);
        $maxCol = min(Coordinate::columnIndexFromString($targetSheet->getHighestColumn()), 30);

        // Cari baris header pada 10 baris pertama
        $headerRow = 1;
        $headerKeywords = ['NOMOR', 'NO', 'PESERTA', 'NAMA', 'SCORE', 'SKOR', 'AKTUAL', 'MCU', 'PUTARAN', 'LEBIH'];
        $bestMatchScore = 0;

        for ($r = 1; $r <= min(10, $maxRow); $r++) {
            $matchCount = 0;
            for ($c = 1; $c <= $maxCol; $c++) {
                $val = strtoupper(trim((string) $targetSheet->getCell([$c, $r])->getValue()));
                foreach ($headerKeywords as $kw) {
                    if (str_contains($val, $kw)) {
                        $matchCount++;
                        break;
                    }
                }
            }
            if ($matchCount > $bestMatchScore) {
                $bestMatchScore = $matchCount;
                $headerRow = $r;
            }
        }

        // Petakan indeks kolom berdasarkan nama header
        $colMap = [
            'identifier' => null,
            'name' => null,
            // TPA
            'raw_score' => null,
            'score' => null,
            'result_text' => null,
            // Fisik
            'laps' => null,
            'extra_distance' => null,
            'notes' => null,
        ];

        for ($c = 1; $c <= $maxCol; $c++) {
            $header = strtolower(trim((string) $targetSheet->getCell([$c, $headerRow])->getValue()));
            if ($header === '') {
                continue;
            }

            // Identifikasi No Peserta
            if ($colMap['identifier'] === null && (
                str_contains($header, 'nomor peserta') ||
                str_contains($header, 'no peserta') ||
                str_contains($header, 'no. peserta') ||
                str_contains($header, 'nomor') ||
                str_contains($header, 'no registrasi') ||
                str_contains($header, 'no. registrasi') ||
                str_contains($header, 'registration')
            )) {
                $colMap['identifier'] = $c;
            }

            // Identifikasi Nama
            if ($colMap['name'] === null && (str_contains($header, 'nama') || str_contains($header, 'name'))) {
                $colMap['name'] = $c;
            }

            // Spesifik TPA
            if ($componentCode === 'TPA') {
                if (str_contains($header, 'aktual') || str_contains($header, 'benar') || str_contains($header, 'raw')) {
                    $colMap['raw_score'] = $c;
                } elseif (str_contains($header, 'akhir') || str_contains($header, 'skor akhir') || str_contains($header, 'nilai akhir')) {
                    $colMap['score'] = $c;
                } elseif (str_contains($header, 'keterangan') || str_contains($header, 'status') || str_contains($header, 'hasil')) {
                    $colMap['result_text'] = $c;
                }
            }

            // Spesifik Fisik
            if ($componentCode === 'FISIK') {
                if (str_contains($header, 'score') || str_contains($header, 'skor') || str_contains($header, 'nilai')) {
                    $colMap['score'] = $c;
                } elseif (str_contains($header, 'putaran') || str_contains($header, 'laps') || str_contains($header, 'lap')) {
                    $colMap['laps'] = $c;
                } elseif (str_contains($header, 'lebih') || str_contains($header, 'jarak')) {
                    $colMap['extra_distance'] = $c;
                } elseif (str_contains($header, 'keterangan') || str_contains($header, 'catatan') || str_contains($header, 'notes')) {
                    $colMap['notes'] = $c;
                }
            }

            // Spesifik MCU
            if ($componentCode === 'MCU') {
                if (str_contains($header, 'mcu') || str_contains($header, 'hasil') || str_contains($header, 'status')) {
                    $colMap['result_text'] = $c;
                } elseif (str_contains($header, 'keterangan') || str_contains($header, 'catatan') || str_contains($header, 'notes') || str_contains($header, 'medis')) {
                    $colMap['notes'] = $c;
                }
            }
        }

        // Fallback default jika beberapa header tidak terlabel sempurna (seperti demo sheet Fisik kolom 3)
        if ($colMap['identifier'] === null) {
            $colMap['identifier'] = 2; // fallback kolom B
        }
        if ($colMap['name'] === null) {
            $colMap['name'] = ($colMap['identifier'] === 2) ? 3 : 2;
        }
        if ($componentCode === 'TPA' && $colMap['raw_score'] === null) {
            $colMap['raw_score'] = 5;
        }
        if ($componentCode === 'FISIK' && $colMap['score'] === null) {
            $colMap['score'] = 4;
            $colMap['laps'] = 5;
            $colMap['extra_distance'] = 6;
            $colMap['notes'] = 7;
        }
        if ($componentCode === 'MCU' && $colMap['result_text'] === null) {
            $colMap['result_text'] = 4;
            $colMap['notes'] = 5;
        }

        // Ambil kamus peserta gelombang ini untuk pencocokan cepat
        $applicants = Applicant::testParticipants($waveId)
            ->with(['studyProgram', 'selection.scores'])
            ->get();

        $lookupBySelectionNum = [];
        $lookupByCleanNum = [];
        $lookupByRegNum = [];
        $lookupByName = [];

        foreach ($applicants as $app) {
            if ($app->selection_number) {
                $lookupBySelectionNum[strtoupper(trim($app->selection_number))] = $app;
                $clean = preg_replace('/[^0-9]/', '', (string) $app->selection_number);
                if ($clean !== '') {
                    $lookupByCleanNum[$clean] = $app;
                }
            }
            if ($app->registration_number) {
                $lookupByRegNum[strtoupper(trim($app->registration_number))] = $app;
            }
            $cleanName = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $app->full_name));
            if ($cleanName !== '') {
                $lookupByName[$cleanName] = $app;
            }
        }

        $previewRows = [];
        $validCount = 0;
        $invalidCount = 0;

        for ($r = $headerRow + 1; $r <= $maxRow; $r++) {
            $rawId = $targetSheet->getCell([$colMap['identifier'], $r])->getValue();
            $rawName = $colMap['name'] ? $targetSheet->getCell([$colMap['name'], $r])->getValue() : null;

            // Jika baris kosong sama sekali, lewati
            if ($rawId === null && $rawName === null) {
                continue;
            }

            $idStr = strtoupper(trim((string) $rawId));
            $nameStr = trim((string) $rawName);

            // Pencocokan Peserta
            $matchedApplicant = null;
            if ($idStr !== '') {
                $matchedApplicant = $lookupBySelectionNum[$idStr]
                    ?? $lookupByRegNum[$idStr]
                    ?? null;

                if (! $matchedApplicant) {
                    $cleanId = preg_replace('/[^0-9]/', '', $idStr);
                    if ($cleanId !== '') {
                        $matchedApplicant = $lookupByCleanNum[$cleanId] ?? null;
                    }
                }
            }

            if (! $matchedApplicant && $nameStr !== '') {
                $cleanName = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $nameStr));
                $matchedApplicant = $lookupByName[$cleanName] ?? null;
            }

            // Ekstraksi Data Spesifik Komponen
            $rowPayload = [];
            $isValid = true;
            $statusMessages = [];

            if (! $matchedApplicant) {
                $isValid = false;
                $statusMessages[] = 'Peserta tidak terdaftar di gelombang ini.';
            }

            if ($componentCode === 'TPA') {
                $rawVal = $colMap['raw_score'] ? $targetSheet->getCell([$colMap['raw_score'], $r])->getValue() : null;
                $scoreVal = $colMap['score'] ? $targetSheet->getCell([$colMap['score'], $r])->getValue() : null;

                $rawScore = null;
                $finalScore = null;

                if (is_numeric($rawVal)) {
                    $rawScore = max(0, min(45, (float) $rawVal));
                    $finalScore = round(($rawScore / 45) * 100, 2);
                } elseif (is_numeric($scoreVal)) {
                    $finalScore = max(0, min(100, (float) $scoreVal));
                    $rawScore = round(($finalScore / 100) * 45, 2);
                }

                $resultText = $finalScore !== null ? ($finalScore > 20 ? 'LULUS' : 'TIDAK LULUS') : null;

                if ($finalScore === null) {
                    $isValid = false;
                    $statusMessages[] = 'Skor kosong / tidak valid.';
                }

                $rowPayload = [
                    'raw_score' => $rawScore,
                    'score' => $finalScore,
                    'result_text' => $resultText,
                ];
            } elseif ($componentCode === 'FISIK') {
                $sVal = $colMap['score'] ? $targetSheet->getCell([$colMap['score'], $r])->getValue() : null;
                $lVal = $colMap['laps'] ? $targetSheet->getCell([$colMap['laps'], $r])->getValue() : null;
                $dVal = $colMap['extra_distance'] ? $targetSheet->getCell([$colMap['extra_distance'], $r])->getValue() : null;
                $nVal = $colMap['notes'] ? $targetSheet->getCell([$colMap['notes'], $r])->getValue() : null;

                $score = is_numeric($sVal) ? max(0, min(100, (float) $sVal)) : null;
                $laps = is_numeric($lVal) ? (float) $lVal : null;
                $extraDist = $dVal !== null ? trim((string) $dVal) : null;
                $notes = $nVal !== null ? trim((string) $nVal) : null;

                if ($score === null && $laps === null && empty($extraDist) && empty($notes)) {
                    $isValid = false;
                    $statusMessages[] = 'Data fisik kosong.';
                }

                $rowPayload = [
                    'score' => $score,
                    'laps' => $laps,
                    'extra_distance' => $extraDist,
                    'notes' => $notes,
                ];
            } elseif ($componentCode === 'MCU') {
                $mcuVal = $colMap['result_text'] ? $targetSheet->getCell([$colMap['result_text'], $r])->getValue() : null;
                $notesVal = $colMap['notes'] ? $targetSheet->getCell([$colMap['notes'], $r])->getValue() : null;

                $resText = null;
                if ($mcuVal !== null) {
                    $lower = strtolower(trim((string) $mcuVal));
                    if (str_contains($lower, 'with notes') || str_contains($lower, 'notes')) {
                        $resText = 'Fit with notes';
                    } elseif (str_contains($lower, 'unfit') || str_contains($lower, 'tidak fit')) {
                        $resText = 'Unfit';
                    } elseif (str_contains($lower, 'fit')) {
                        $resText = 'Fit';
                    }
                }

                $notes = $notesVal !== null ? trim((string) $notesVal) : null;

                if ($resText === null && empty($notes)) {
                    $isValid = false;
                    $statusMessages[] = 'Hasil MCU kosong / bukan Fit/Unfit.';
                }

                $rowPayload = [
                    'result_text' => $resText,
                    'notes' => $notes,
                    'score' => null,
                ];
            } else {
                $scoreVal = $colMap['score'] ? $targetSheet->getCell([$colMap['score'], $r])->getValue() : null;
                $score = is_numeric($scoreVal) ? (float) $scoreVal : null;

                if ($score === null) {
                    $isValid = false;
                    $statusMessages[] = 'Nilai kosong.';
                }

                $rowPayload = [
                    'score' => $score,
                ];
            }

            if ($isValid) {
                $validCount++;
            } else {
                $invalidCount++;
            }

            // Ambil data nilai saat ini di database untuk pembanding
            $currentScoreObj = $matchedApplicant?->selection?->scores->firstWhere('selection_component_id', $component->id);

            $previewRows[] = [
                'excel_row' => $r,
                'excel_id' => $idStr ?: '-',
                'excel_name' => $nameStr ?: '-',
                'applicant_id' => $matchedApplicant?->id,
                'applicant_name' => $matchedApplicant?->full_name,
                'selection_number' => $matchedApplicant?->selection_number,
                'study_program' => $matchedApplicant?->studyProgram?->code ?? '-',
                'is_valid' => $isValid,
                'status_message' => empty($statusMessages) ? 'Siap Diimpor' : implode(', ', $statusMessages),
                'payload' => $rowPayload,
                'current_db' => [
                    'score' => $currentScoreObj?->score,
                    'raw_score' => $currentScoreObj?->raw_score,
                    'result_text' => $currentScoreObj?->result_text,
                    'laps' => $currentScoreObj?->laps,
                    'extra_distance' => $currentScoreObj?->extra_distance,
                    'notes' => $currentScoreObj?->notes,
                ],
            ];
        }

        return [
            'sheet_name' => $sheetNameUsed,
            'component' => $component,
            'summary' => [
                'total_rows' => count($previewRows),
                'valid_rows' => $validCount,
                'invalid_rows' => $invalidCount,
            ],
            'rows' => $previewRows,
        ];
    }

    /**
     * Terapkan hasil import dari preview ke database.
     */
    public function importVerifiedRows(array $verifiedRows, SelectionComponent $component): int
    {
        $updatedCount = 0;

        DB::transaction(function () use ($verifiedRows, $component, &$updatedCount) {
            foreach ($verifiedRows as $row) {
                $applicantId = $row['applicant_id'] ?? null;
                if (! $applicantId) {
                    continue;
                }

                $applicant = Applicant::find($applicantId);
                if (! $applicant) {
                    continue;
                }

                $payload = $row['payload'] ?? [];
                $selection = Selection::firstOrCreate(['applicant_id' => $applicant->id]);

                $selection->scores()->updateOrCreate(
                    ['selection_component_id' => $component->id],
                    [
                        'score' => $payload['score'] ?? null,
                        'raw_score' => $payload['raw_score'] ?? null,
                        'laps' => $payload['laps'] ?? null,
                        'extra_distance' => $payload['extra_distance'] ?? null,
                        'result_text' => $payload['result_text'] ?? null,
                        'notes' => $payload['notes'] ?? null,
                    ]
                );

                // Hitung ulang nilai akhir tertimbang
                $scoresWithComponent = $selection->scores()->with('component')->get();
                $selection->update([
                    'final_score' => Selection::weightedScore($scoresWithComponent),
                ]);

                $updatedCount++;
            }
        });

        return $updatedCount;
    }
}
