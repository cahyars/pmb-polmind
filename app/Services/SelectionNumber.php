<?php

namespace App\Services;

use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\SelectionBatch;
use App\Models\SelectionBatchHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Nomor peserta seleksi "{gelombang}.{urutan}", contoh 3.001. Urutan diberikan kepada camaba yang sudah
 * bayar formulir (termasuk formulir gratis), berurutan dari yang paling awal mendaftar, dan sekaligus
 * menempatkan camaba di batch tes tersebut. Tiap batch punya range sendiri (contoh Batch 2 mulai 3.201).
 * Pendaftar SMK Mitra Industri memakai range terpisah mulai ratusan berikutnya (contoh 3.101) dan
 * biasanya diberi nomor paling akhir. Nomor disimpan agar tetap sama setelah kartu peserta dicetak.
 */
class SelectionNumber
{
    /** Jarak range mitra dari nomor pertama batch, contoh Batch 1 mulai 001, mitra mulai 101. */
    private const PARTNER_OFFSET = 100;

    public static function format(AdmissionWave $wave, ?int $sequence): ?string
    {
        return $sequence ? RegistrationNumber::waveDigit($wave) . '.' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT) : null;
    }

    /**
     * Nomor pertama untuk batch baru: ratusan berikutnya setelah nomor terbesar yang pernah dipakai di
     * gelombang ini (mitra Batch 1 sampai 112 -> Batch 2 mulai 201).
     */
    public static function nextRangeStart(AdmissionWave $wave): int
    {
        $last = max(
            (int) Applicant::where('admission_wave_id', $wave->id)->max('selection_sequence'),
            (int) $wave->selectionBatches()->max('number_start') + self::PARTNER_OFFSET,
        );

        return intdiv($last, 100) * 100 + 101;
    }

    /**
     * Camaba yang berhak bernomor di batch ini: anggotanya, ditambah yang belum dijadwalkan di batch mana pun.
     * Urut dari yang paling awal mendaftar. $partner true/false membatasi ke pendaftar mitra/umum; null semuanya.
     */
    public static function eligible(SelectionBatch $batch, ?bool $partner = null): Builder
    {
        $query = Applicant::query()
            ->where('admission_wave_id', $batch->admission_wave_id)
            ->where(fn ($q) => $q->whereNull('selection_batch_id')->orWhere('selection_batch_id', $batch->id))
            ->where('payment_status', 'valid')
            ->orderBy('created_at')
            ->orderBy('id');

        return $partner === null ? $query : SelectionGroups::wherePartner($query, $partner);
    }

    /**
     * Camaba bernomor di batch ini dari satu jenis pendaftar (termasuk yang pembayarannya tidak lagi valid).
     */
    public static function numbered(SelectionBatch $batch, bool $partner): Builder
    {
        return SelectionGroups::wherePartner(
            Applicant::query()->where('selection_batch_id', $batch->id)->whereNotNull('selection_sequence'),
            $partner
        );
    }

    /**
     * Nomor mitra pertama: nomor mitra yang sudah ada bila letaknya di atas nomor umum, atau
     * ratusan berikutnya setelah nomor umum terakhir (45 peserta umum -> 101, 120 -> 201).
     */
    public static function partnerStart(SelectionBatch $batch): int
    {
        $lastGeneral = (int) self::numbered($batch, false)->max('selection_sequence');
        $firstPartner = (int) self::numbered($batch, true)->min('selection_sequence');

        return $firstPartner > $lastGeneral
            ? $firstPartner
            : max($batch->number_start + self::PARTNER_OFFSET, intdiv($lastGeneral, 100) * 100 + 101);
    }

    /**
     * Urutan berikutnya untuk satu jenis pendaftar, dipakai baris cadangan di daftar hadir.
     */
    public static function nextSequence(SelectionBatch $batch, bool $partner): int
    {
        $last = (int) self::numbered($batch, $partner)->max('selection_sequence');

        return max($last + 1, $partner ? self::partnerStart($batch) : $batch->number_start);
    }

    /**
     * Beri nomor lanjutan kepada yang sudah bayar tetapi belum bernomor; nomor yang sudah ada tidak berubah.
     * Nomor yang sudah dipakai jenis pendaftar atau batch lain dilewati. $limit membatasi jumlahnya bila
     * sisanya akan dites di batch berikutnya.
     */
    public static function assignMissing(SelectionBatch $batch, bool $partner = false, ?int $limit = null): int
    {
        return DB::transaction(function () use ($batch, $partner, $limit) {
            self::releaseDeleted($batch);
            $applicants = self::eligible($batch, $partner)->whereNull('selection_sequence')
                ->when($limit, fn ($query) => $query->limit($limit))
                ->get();

            return self::place($applicants, $batch, $partner);
        });
    }

    /**
     * Beri nomor baru di batch ini kepada camaba yang diberikan, berurutan.
     *
     * @param  iterable<Applicant>  $applicants
     */
    public static function place(iterable $applicants, SelectionBatch $batch, bool $partner): int
    {
        // Nomor lama peserta yang dipindahkan tidak dipakai ulang agar dokumen yang sudah dicetak tidak tertukar.
        $taken = Applicant::where('admission_wave_id', $batch->admission_wave_id)->whereNotNull('selection_sequence')
            ->lockForUpdate()->pluck('selection_sequence')
            ->concat(SelectionBatchHistory::whereIn('selection_batch_id', SelectionBatch::where('admission_wave_id', $batch->admission_wave_id)->select('id'))
                ->whereNotNull('selection_sequence')->pluck('selection_sequence'))
            ->flip()->all();
        $next = self::nextSequence($batch, $partner) - 1;
        $placed = 0;

        foreach ($applicants as $applicant) {
            do {
                $next++;
            } while (isset($taken[$next]));

            $applicant->update(['selection_sequence' => $next, 'selection_batch_id' => $batch->id]);
            $taken[$next] = true;
            $placed++;
        }

        return $placed;
    }

    /**
     * Susun ulang nomor satu jenis pendaftar di batch ini sesuai urutan mendaftar, mulai dari $start
     * (default awal range batch, atau partnerStart untuk mitra). Camaba yang tidak lagi memenuhi syarat
     * (contoh pembayarannya dibatalkan) kehilangan nomor dan batch-nya.
     */
    public static function renumber(SelectionBatch $batch, bool $partner = false, ?int $start = null): int
    {
        return DB::transaction(function () use ($batch, $partner, $start) {
            self::releaseDeleted($batch);
            $start ??= $partner ? self::partnerStart($batch) : $batch->number_start;
            $numbered = self::numbered($batch, $partner)->lockForUpdate()->get();
            $eligible = self::eligible($batch, $partner)->where('selection_batch_id', $batch->id)->get();
            $target = $eligible->values()->mapWithKeys(fn (Applicant $applicant, int $index) => [$applicant->id => $start + $index]);

            // Nomor jenis pendaftar atau batch lain tidak boleh tertimpa.
            $clash = Applicant::with('selectionBatch')
                ->where('admission_wave_id', $batch->admission_wave_id)
                ->whereNotNull('selection_sequence')
                ->whereKeyNot([...$numbered->modelKeys(), ...$eligible->modelKeys()])
                ->whereIn('selection_sequence', $target->values())
                ->orderBy('selection_sequence')
                ->first();

            if ($clash) {
                $number = self::format($batch->admissionWave, $clash->selection_sequence);

                throw ValidationException::withMessages(['mulai' => 'Nomor ' . $number . ' sudah dipakai ' . match (true) {
                    $clash->selection_batch_id !== $batch->id => 'peserta ' . ($clash->selectionBatch?->name ?? 'batch lain') . '. Pilih nomor mulai yang lain.',
                    $partner => 'pendaftar umum. Pilih nomor mulai yang lebih besar.',
                    default => 'pendaftar mitra. Susun ulang nomor mitra ke ratusan berikutnya terlebih dahulu.',
                }]);
            }

            // Hanya nomor yang berubah yang disentuh. Dikosongkan dulu tanpa event agar tidak bentrok dengan
            // indeks unik, lalu diisi per model sehingga Log Aktivitas mencatat nomor lama -> nomor baru.
            $changing = $numbered->filter(fn (Applicant $applicant) => ($target[$applicant->id] ?? null) !== $applicant->selection_sequence);
            Applicant::whereKey($changing->modelKeys())->update(['selection_sequence' => null]);

            foreach ($changing->filter(fn (Applicant $applicant) => ! isset($target[$applicant->id])) as $applicant) {
                $applicant->update(['selection_sequence' => null, 'selection_batch_id' => null, 'selection_group_id' => null, 'selection_attendance' => null]);
            }

            $current = $numbered->keyBy('id');
            foreach ($eligible as $applicant) {
                $model = $current[$applicant->id] ?? $applicant;

                if ($model->selection_sequence !== $target[$applicant->id]) {
                    $model->update(['selection_sequence' => $target[$applicant->id]]);
                }
            }

            return $eligible->count();
        });
    }

    /**
     * Camaba yang sudah dihapus tidak memerlukan nomor; nomornya dilepas agar tidak bentrok dengan indeks unik.
     */
    private static function releaseDeleted(SelectionBatch $batch): void
    {
        Applicant::onlyTrashed()->where('admission_wave_id', $batch->admission_wave_id)->whereNotNull('selection_sequence')->update(['selection_sequence' => null]);
    }
}
