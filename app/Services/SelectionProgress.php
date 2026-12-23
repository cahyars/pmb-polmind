<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\SelectionBatch;
use App\Models\SelectionComponent;
use App\Models\SelectionScore;
use Illuminate\Support\Collection;

/**
 * Menentukan apakah camaba sudah selesai tes seleksi, dan alasannya bila belum. Dipakai sidang pleno dan
 * halaman Batch & Kehadiran agar keduanya selalu memberi jawaban yang sama.
 */
class SelectionProgress
{
    /** Alasan belum tes => label. */
    public const REASONS = [
        'unscheduled' => 'Belum dijadwalkan',
        'waiting' => 'Menunggu tes',
        'absent' => 'Tidak hadir',
        'partial' => 'Tes belum lengkap',
        'overdue' => 'Jadwal lewat, belum ada nilai',
    ];

    /** Relasi yang perlu dimuat sebelum memanggil for(). */
    public const RELATIONS = ['selection.scores', 'interview', 'selectionGroup.components', 'selectionBatch.schedules', 'selectionBatchHistories'];

    private Collection $activeComponents;

    public function __construct()
    {
        $this->activeComponents = SelectionComponent::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    /**
     * @return array{tested: bool, reason: ?string, missing: list<string>}
     */
    public function for(Applicant $applicant): array
    {
        $required = $this->requiredComponents($applicant);
        $missing = $required->reject(fn (SelectionComponent $component) => $this->hasResult($applicant, $component))->values();
        $hasResult = $this->hasAnyResult($applicant);
        // Peserta susulan bisa membawa sebagian nilai dari batch sebelumnya.
        $isCarriedOver = $applicant->selectionBatchHistories->isNotEmpty();

        $reason = match (true) {
            $applicant->selection_attendance === 'tidak_hadir' => 'absent',
            $applicant->selection_attendance === 'hadir' => null,
            $applicant->selection_attendance === 'sebagian' => $missing->isEmpty() ? null : 'partial',
            $required->isNotEmpty() && $missing->isEmpty() => null,
            $hasResult && ! $isCarriedOver => null,
            $this->isDecided($applicant) => null,
            ! $applicant->selection_batch_id => 'unscheduled',
            $this->testIsOver($applicant->selectionBatch) => 'overdue',
            default => 'waiting',
        };

        return [
            'tested' => $reason === null,
            'reason' => $reason,
            // Hanya relevan bila sebagian tes sudah diikuti; selain itu semuanya memang belum.
            'missing' => $reason !== null && $hasResult ? $missing->pluck('name')->all() : [],
        ];
    }

    /**
     * Hasil untuk banyak camaba sekaligus, dikunci dengan id camaba.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return Collection<int, array{tested: bool, reason: ?string, missing: list<string>}>
     */
    public function forMany(Collection $applicants): Collection
    {
        $applicants->loadMissing(self::RELATIONS);

        return $applicants->mapWithKeys(fn (Applicant $applicant) => [$applicant->id => $this->for($applicant)]);
    }

    /**
     * Tes wajib camaba beserta statusnya: id komponen => sudah ada hasil.
     *
     * @return Collection<int, bool>
     */
    public function componentResults(Applicant $applicant): Collection
    {
        return $this->requiredComponents($applicant)
            ->mapWithKeys(fn (SelectionComponent $component) => [$component->id => $this->hasResult($applicant, $component)]);
    }

    public function hasAnyResult(Applicant $applicant): bool
    {
        return ($applicant->selection?->scores ?? collect())->contains(fn (SelectionScore $score) => $score->hasResult())
            || $this->interviewDone($applicant);
    }

    /**
     * Sudah diputuskan di pleno atau Penetapan Hasil.
     */
    public function isDecided(Applicant $applicant): bool
    {
        return filled($applicant->selection?->pleno_status)
            || in_array($applicant->selection_status, ['diterima', 'cadangan', 'ditolak'], true);
    }

    /**
     * Tes yang wajib diikuti: sesuai kelompoknya (kelompok mitra biasanya hanya MCU), atau semua tes aktif.
     */
    private function requiredComponents(Applicant $applicant): Collection
    {
        $group = $applicant->selectionGroup?->components->where('is_active', true);

        return $group?->isNotEmpty() ? $group->values() : $this->activeComponents;
    }

    private function hasResult(Applicant $applicant, SelectionComponent $component): bool
    {
        return (bool) $applicant->selection?->scores->firstWhere('selection_component_id', $component->id)?->hasResult()
            || ($component->code === 'WAWANCARA' && $this->interviewDone($applicant));
    }

    private function interviewDone(Applicant $applicant): bool
    {
        return $applicant->interview?->status === 'completed' || $applicant->interview?->final_percentage !== null;
    }

    private function testIsOver(?SelectionBatch $batch): bool
    {
        return (bool) $batch?->lastTestDate()?->lt(today());
    }
}
