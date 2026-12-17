<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\AdmissionWave;
use App\Models\SelectionBatch;
use Illuminate\Http\Request;

/**
 * Gelombang (Tahun PMB terpilih) dan batch tes untuk halaman Seleksi, dipilih lewat ?gelombang= dan ?batch=.
 * Default gelombang yang sedang dibuka, lalu gelombang terdekat yang belum berakhir; default batch yang
 * tesnya paling dekat.
 */
trait PicksAdmissionWave
{
    /**
     * @return array{waves: \Illuminate\Support\Collection, selectedWave: ?AdmissionWave, currentWave: ?AdmissionWave, batches: \Illuminate\Support\Collection, selectedBatch: ?SelectionBatch}
     */
    protected function pickWave(Request $request, string $parameter = 'gelombang'): array
    {
        $waves = AdmissionWave::orderBy('start_date')->orderBy('id')->get();
        $current = AdmissionWave::current();

        $selectedWave = $waves->firstWhere('id', (int) $request->query($parameter))
            ?? $waves->firstWhere('id', $current?->id)
            ?? $waves->first(fn (AdmissionWave $wave) => $wave->end_date?->gte(now()->startOfDay()))
            ?? $waves->last();

        $batches = $selectedWave
            ? $selectedWave->selectionBatches()->with('schedules')->get()->each->setRelation('admissionWave', $selectedWave)
            : collect();

        return [
            'waves' => $waves,
            'selectedWave' => $selectedWave,
            'currentWave' => $current,
            'batches' => $batches,
            'selectedBatch' => $batches->firstWhere('id', (int) $request->query('batch')) ?? SelectionBatch::nearest($batches),
        ];
    }

    /**
     * Batch tujuan sebuah aksi pada gelombang: isian "batch" dari form, atau batch pertama.
     */
    protected function batchFor(Request $request, AdmissionWave $wave): SelectionBatch
    {
        return $request->filled('batch')
            ? $wave->selectionBatches()->findOrFail($request->integer('batch'))
            : $wave->firstBatch();
    }

    /**
     * Parameter URL untuk kembali ke batch ini; batch hanya disebut bila gelombangnya punya lebih dari satu.
     *
     * @return array{gelombang: int, batch?: int}
     */
    protected function batchQuery(SelectionBatch $batch): array
    {
        return ['gelombang' => $batch->admission_wave_id]
            + ($batch->admissionWave->selectionBatches()->count() > 1 ? ['batch' => $batch->id] : []);
    }

    /**
     * Sebutan untuk pesan: "Gelombang 1", atau "Gelombang 1 Batch 2" bila batch-nya lebih dari satu.
     */
    protected function batchLabel(SelectionBatch $batch): string
    {
        return $batch->admissionWave->name . ($batch->admissionWave->selectionBatches()->count() > 1 ? ' ' . $batch->name : '');
    }
}
