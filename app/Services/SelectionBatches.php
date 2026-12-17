<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\SelectionBatch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kehadiran peserta dan perpindahan antar batch tes (termasuk susulan). Peserta yang sudah selesai tes
 * atau sudah diputuskan tidak bisa dipindahkan, karena tiap peserta hanya ikut tes sekali.
 */
class SelectionBatches
{
    /**
     * Pindahkan ke batch tujuan dengan nomor peserta baru dari range batch itu. Nomor, kehadiran, dan batch
     * lamanya dicatat sebagai riwayat; nilai tes yang sudah ada tetap tersimpan.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{moved: int, skipped: list<string>}
     */
    public static function move(Collection $applicants, SelectionBatch $target, string $actorName): array
    {
        $progress = new SelectionProgress();
        $statuses = $progress->forMany($applicants);
        $applicants->loadMissing(['education', 'admissionWave', 'selectionBatch']);

        $movable = $applicants
            ->where('payment_status', 'valid')
            ->where('admission_wave_id', $target->admission_wave_id)
            ->filter(fn (Applicant $applicant) => $applicant->selection_batch_id !== $target->id || ! $applicant->selection_sequence)
            ->reject(fn (Applicant $applicant) => $statuses[$applicant->id]['tested'] || $progress->isDecided($applicant))
            ->sortBy([['created_at', 'asc'], ['id', 'asc']]);

        DB::transaction(function () use ($movable, $target, $actorName) {
            foreach ($movable as $applicant) {
                if ($applicant->selection_batch_id && $applicant->selection_batch_id !== $target->id) {
                    $applicant->selectionBatchHistories()->create([
                        'selection_batch_id' => $applicant->selection_batch_id,
                        'batch_name' => $applicant->selectionBatch->name,
                        'selection_sequence' => $applicant->selection_sequence,
                        'selection_number' => $applicant->selection_number,
                        'attendance' => $applicant->selection_attendance,
                        'moved_by_name' => $actorName,
                    ]);
                }

                // Kelompok milik batch lama; kehadiran dihitung baru di batch tujuan.
                $applicant->update(['selection_group_id' => null, 'selection_attendance' => null]);

                // Sesi wawancara yang belum selesai kembali ke antrean batch tujuan.
                if ($applicant->interview && $applicant->interview->status !== 'completed') {
                    $applicant->interview->update(['status' => 'waiting', 'room_number' => null]);
                }
            }

            [$partners, $general] = $movable->partition(fn (Applicant $applicant) => SelectionGroups::isPartner($applicant));
            SelectionNumber::place($general, $target, false);
            SelectionNumber::place($partners, $target, true);
        });

        return ['moved' => $movable->count(), 'skipped' => $applicants->diff($movable)->pluck('full_name')->values()->all()];
    }

    /**
     * Tandai kehadiran peserta di batch-nya sekarang; null menghapus tanda.
     * Yang sudah punya nilai di batch ini tidak bisa ditandai tidak hadir.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{marked: int, skipped: list<string>}
     */
    public static function markAttendance(Collection $applicants, ?string $attendance): array
    {
        $progress = new SelectionProgress();
        $applicants->loadMissing(SelectionProgress::RELATIONS);

        $allowed = $applicants
            ->whereNotNull('selection_batch_id')
            ->reject(fn (Applicant $applicant) => in_array($attendance, ['tidak_hadir', 'sebagian'], true) && $progress->isDecided($applicant))
            ->reject(fn (Applicant $applicant) => $attendance === 'tidak_hadir'
                && $progress->hasAnyResult($applicant)
                && $applicant->selectionBatchHistories->isEmpty());

        // Per model agar tercatat di Log Aktivitas.
        DB::transaction(fn () => $allowed->each->update(['selection_attendance' => $attendance]));

        return ['marked' => $allowed->count(), 'skipped' => $applicants->diff($allowed)->pluck('full_name')->values()->all()];
    }
}
