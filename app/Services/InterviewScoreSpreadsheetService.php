<?php

namespace App\Services;

use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\SelectionGroup;
use App\Models\SelectionInterview;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Template dan import Excel nilai wawancara HR industri, disalin dari total skor (maks. 30) di
 * lembar A3. Sel nilai yang kosong berarti "belum ada", jadi tidak menghapus nilai yang tersimpan.
 */
class InterviewScoreSpreadsheetService
{
    public const MAX_SCORE = 30;

    private const HEADERS = ['No', 'Nomor Peserta', 'Nama Lengkap', 'Program Studi', 'Skor HR 1 (0-30)', 'Skor HR 2 (0-30)', 'Rata-rata', 'Nilai Akhir (0-100)'];

    private const HEADER_ROW = 5;

    /** Kemiripan nama minimal (persen) agar baris dianggap milik nomor peserta tersebut. */
    private const NAME_SIMILARITY = 70;

    public function downloadTemplate(AdmissionWave $wave, ?SelectionGroup $group = null, ?int $batchId = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('WAWANCARA HR');

        $sheet->setCellValue('A1', 'NILAI WAWANCARA HR INDUSTRI - POLITEKNIK MITRA INDUSTRI');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('003B82');
        $sheet->setCellValue('A2', "Gelombang {$wave->wave_number} ({$wave->name})" . ($group ? " | Kelompok: {$group->name}" : ''));
        $sheet->setCellValue('A3', 'Isi kolom kuning dengan TOTAL SKOR dari lembar A3 (maksimal 30). Kosongkan jika belum ada nilainya.');
        $sheet->getStyle('A3')->getFont()->setSize(10)->getColor()->setRGB('64748B');

        foreach (self::HEADERS as $index => $header) {
            $cell = Coordinate::stringFromColumnIndex($index + 1) . self::HEADER_ROW;
            $isInput = in_array($index, [4, 5], true);

            $sheet->setCellValue($cell, $header);
            $style = $sheet->getStyle($cell);
            $style->getFont()->setBold(true)->setSize(10)->getColor()->setRGB($isInput ? '713F12' : 'FFFFFF');
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($isInput ? 'FDE047' : '003B82');
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        }

        $applicants = Applicant::testParticipants($wave->id, $batchId)
            ->notAbsent()
            ->with(['studyProgram', 'interview'])
            ->when($group, fn ($query) => $query->where('selection_group_id', $group->id))
            ->orderByRaw('selection_sequence is null, selection_sequence asc')
            ->orderBy('full_name')
            ->get();

        $row = self::HEADER_ROW;

        foreach ($applicants as $index => $applicant) {
            $row++;
            $sheet->setCellValue("A{$row}", $index + 1);
            // Teks, agar nomor seperti 1.010 tidak diubah Excel menjadi 1.01.
            $sheet->setCellValueExplicit("B{$row}", (string) ($applicant->selection_number ?: $applicant->registration_number), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", (string) $applicant->full_name, DataType::TYPE_STRING);
            $sheet->setCellValue("D{$row}", $applicant->studyProgram?->code ?? '-');

            foreach (['E' => $applicant->interview?->interviewer_1_score, 'F' => $applicant->interview?->interviewer_2_score] as $column => $score) {
                if ($score !== null) {
                    $sheet->setCellValue($column . $row, (float) $score);
                }
            }

            $sheet->setCellValue("G{$row}", "=IF(COUNT(E{$row}:F{$row})=0,\"\",AVERAGE(E{$row}:F{$row}))");
            $sheet->setCellValue("H{$row}", "=IF(COUNT(E{$row}:F{$row})=0,\"\",G{$row}/" . self::MAX_SCORE . '*100)');
        }

        if ($row > self::HEADER_ROW) {
            $first = self::HEADER_ROW + 1;
            $sheet->getStyle("E{$first}:F{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEFCE8');
            $sheet->getStyle("G{$first}:H{$row}")->getNumberFormat()->setFormatCode('0.00');
            $sheet->getStyle("A{$first}:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$first}:H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle('A' . self::HEADER_ROW . ":H{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
        foreach (range('B', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->freezePane('D' . (self::HEADER_ROW + 1));

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            "Template_Nilai_Wawancara_HR_Gel_{$wave->wave_number}.xlsx",
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * Baca file dan cocokkan tiap baris dengan peserta gelombang, tanpa menyimpan apa pun.
     * Status baris: valid, empty (nilai belum diisi), atau invalid.
     *
     * @return array{sheet: string, rows: list<array<string, mixed>>, counts: array{valid: int, empty: int, invalid: int}}
     */
    public function preview(string $path, AdmissionWave $wave): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        [$sheet, $headerRow, $columns] = $this->locateTable($reader->load($path));

        $applicants = Applicant::testParticipants($wave->id)->with(['studyProgram', 'interview'])->get();
        $byNumber = $applicants->filter(fn ($applicant) => filled($applicant->selection_number))->keyBy(fn ($applicant) => $applicant->selection_number);
        $byRegistration = $applicants->keyBy(fn ($applicant) => strtoupper((string) $applicant->registration_number));
        $byName = $applicants->groupBy(fn ($applicant) => $this->normalizeName($applicant->full_name));

        $rows = [];
        $seen = [];
        $maxRow = min($sheet->getHighestDataRow(), $headerRow + 1000);

        for ($r = $headerRow + 1; $r <= $maxRow; $r++) {
            $number = $columns['number'] ? $this->numberText($sheet->getCell([$columns['number'], $r])->getValue()) : '';
            $name = $columns['name'] ? trim((string) $sheet->getCell([$columns['name'], $r])->getValue()) : '';

            if ($number === '' && $name === '') {
                continue;
            }

            [$hr1, $error1] = $this->readScore($sheet->getCell([$columns['hr1'], $r]), 'HR 1');
            [$hr2, $error2] = $this->readScore($sheet->getCell([$columns['hr2'], $r]), 'HR 2');
            [$applicant, $matchError] = $this->match($number, $name, $byNumber, $byRegistration, $byName);

            $errors = array_filter([$matchError, $error1, $error2]);

            if ($applicant && isset($seen[$applicant->id]) && ! $errors) {
                $errors[] = "Peserta ini sudah ada di baris {$seen[$applicant->id]}.";
            }

            $interview = $applicant?->interview;
            $status = match (true) {
                $errors !== [] => 'invalid',
                $hr1 === null && $hr2 === null => 'empty',
                default => 'valid',
            };

            if ($status === 'valid') {
                $seen[$applicant->id] = $r;
            }

            $result = new SelectionInterview([
                'interviewer_1_score' => $hr1 ?? $interview?->interviewer_1_score,
                'interviewer_2_score' => $hr2 ?? $interview?->interviewer_2_score,
            ]);
            $result->calculateScores();

            $rows[] = [
                'row' => $r,
                'number' => $number,
                'name' => $name,
                'applicant' => $applicant,
                'hr1' => $hr1,
                'hr2' => $hr2,
                'old_hr1' => $interview?->interviewer_1_score,
                'old_hr2' => $interview?->interviewer_2_score,
                'final' => $status === 'valid' ? $result->final_percentage : null,
                'overwrites' => $status === 'valid' && ($this->replaces($hr1, $interview?->interviewer_1_score) || $this->replaces($hr2, $interview?->interviewer_2_score)),
                'status' => $status,
                'message' => match ($status) {
                    'valid' => 'Siap diimpor',
                    'empty' => 'Nilai belum diisi',
                    default => implode(' ', $errors),
                },
            ];
        }

        $counts = array_count_values(array_column($rows, 'status'));

        return [
            'sheet' => $sheet->getTitle(),
            'rows' => $rows,
            'counts' => [
                'valid' => $counts['valid'] ?? 0,
                'empty' => $counts['empty'] ?? 0,
                'invalid' => $counts['invalid'] ?? 0,
            ],
        ];
    }

    /**
     * Simpan nilai hasil pratinjau. Status antrean dan notulensi wawancara tidak diubah.
     *
     * @param  list<array{id: int, hr1: ?float, hr2: ?float}>  $rows
     */
    public function import(array $rows, AdmissionWave $wave): int
    {
        $applicants = Applicant::testParticipants($wave->id)->whereIn('id', array_column($rows, 'id'))->with('interview')->get()->keyBy('id');
        $saved = 0;

        DB::transaction(function () use ($rows, $applicants, &$saved) {
            foreach ($rows as $row) {
                $applicant = $applicants->get($row['id']);

                if (! $applicant || ($row['hr1'] === null && $row['hr2'] === null)) {
                    continue;
                }

                $interview = $applicant->interview ?? new SelectionInterview(['applicant_id' => $applicant->id]);
                $interview->interviewer_1_score = $row['hr1'] ?? $interview->interviewer_1_score;
                $interview->interviewer_2_score = $row['hr2'] ?? $interview->interviewer_2_score;
                $interview->calculateScores();
                $interview->save();
                $interview->syncToSelectionScore();

                $saved++;
            }
        });

        return $saved;
    }

    /**
     * Cari sheet dan baris judul yang memuat kolom skor HR 1 dan HR 2.
     *
     * @return array{0: Worksheet, 1: int, 2: array{number: ?int, name: ?int, hr1: int, hr2: int}}
     */
    private function locateTable(Spreadsheet $spreadsheet): array
    {
        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            $maxColumn = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), 40);

            for ($r = 1; $r <= min(15, $sheet->getHighestDataRow()); $r++) {
                $columns = ['number' => null, 'name' => null, 'hr1' => null, 'hr2' => null];

                for ($c = 1; $c <= $maxColumn; $c++) {
                    $header = strtolower(trim((string) $sheet->getCell([$c, $r])->getValue()));
                    $key = match (true) {
                        (bool) preg_match('/\b(hr|pewawancara|interviewer)\D{0,12}1\b/', $header) => 'hr1',
                        (bool) preg_match('/\b(hr|pewawancara|interviewer)\D{0,12}2\b/', $header) => 'hr2',
                        (bool) preg_match('/\b(nomor|no\.?)\s*(peserta|pendaftar|registrasi)/', $header) => 'number',
                        str_contains($header, 'nama') => 'name',
                        default => null,
                    };

                    if ($key && $columns[$key] === null) {
                        $columns[$key] = $c;
                    }
                }

                if ($columns['hr1'] && $columns['hr2'] && ($columns['number'] || $columns['name'])) {
                    return [$sheet, $r, $columns];
                }
            }
        }

        throw new RuntimeException('Kolom "Nomor Peserta", "Skor HR 1", dan "Skor HR 2" tidak ditemukan. Gunakan template dari halaman ini.');
    }

    /**
     * @return array{0: ?float, 1: ?string} nilai dan pesan kesalahan
     */
    private function readScore(Cell $cell, string $label): array
    {
        try {
            $value = $cell->getCalculatedValue();
        } catch (\Throwable) {
            return [null, "Rumus skor {$label} tidak dapat dibaca."];
        }

        $text = str_replace(',', '.', trim((string) $value));

        if ($text === '' || $text === '-') {
            return [null, null];
        }

        if (! is_numeric($text)) {
            return [null, "Skor {$label} bukan angka."];
        }

        $score = round((float) $text, 2);

        return $score < 0 || $score > self::MAX_SCORE
            ? [null, "Skor {$label} ({$text}) di luar 0-" . self::MAX_SCORE . '.']
            : [$score, null];
    }

    /**
     * @return array{0: ?Applicant, 1: ?string} peserta dan pesan kesalahan
     */
    private function match(string $number, string $name, Collection $byNumber, Collection $byRegistration, Collection $byName): array
    {
        if ($applicant = $byNumber->get($number) ?? $byRegistration->get(strtoupper($number))) {
            // Nomor benar tetapi namanya orang lain biasanya berarti baris bergeser saat diurutkan.
            return $name !== '' && ! $this->sameName($name, (string) $applicant->full_name)
                ? [$applicant, 'Nama di Excel tidak cocok dengan nomor peserta ini.']
                : [$applicant, null];
        }

        $sameName = $name !== '' ? $byName->get($this->normalizeName($name), collect()) : collect();

        return match (true) {
            $number !== '' => [null, 'Nomor peserta tidak ditemukan di gelombang ini.'],
            $sameName->count() === 1 => [$sameName->first(), null],
            $sameName->count() > 1 => [null, 'Ada beberapa peserta bernama sama, isi nomor pesertanya.'],
            default => [null, 'Peserta tidak ditemukan di gelombang ini.'],
        };
    }

    private function sameName(string $a, string $b): bool
    {
        $a = $this->normalizeName($a);
        $b = $this->normalizeName($b);

        if ($a === '' || $b === '' || str_contains($a, $b) || str_contains($b, $a)) {
            return true;
        }

        similar_text($a, $b, $percent);

        return $percent >= self::NAME_SIMILARITY;
    }

    private function normalizeName(?string $name): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $name));
    }

    /**
     * Nomor peserta yang terlanjur dibaca Excel sebagai angka (1.010 menjadi 1.01) dikembalikan ke tiga digit.
     */
    private function numberText(mixed $value): string
    {
        return is_float($value) ? number_format($value, 3, '.', '') : trim((string) $value);
    }

    private function replaces(?float $new, mixed $old): bool
    {
        return $new !== null && $old !== null && $new !== (float) $old;
    }
}
