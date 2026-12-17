<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\AdmissionWave;
use App\Models\SelectionBatch;
use App\Models\SelectionGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Filter batch tes lewat ?selection_batch_id= untuk halaman penilaian dan sidang pleno.
 */
trait FiltersSelectionBatch
{
    /**
     * Null berarti semua peserta gelombang. Bila gelombang punya beberapa batch dan $preferNearest, default-nya
     * batch yang tesnya paling dekat agar PIC langsung melihat peserta hari itu; "all" menampilkan semuanya.
     *
     * @return array{batches: Collection, selectedBatchId: ?int}
     */
    protected function pickBatch(Request $request, ?AdmissionWave $wave, bool $preferNearest = true): array
    {
        $batches = $wave?->selectionBatches()->with('schedules')->get() ?? collect();
        $requested = $request->input('selection_batch_id');

        $selected = match (true) {
            $batches->count() < 2, $requested === 'all' => null,
            $batches->contains('id', (int) $requested) => $batches->firstWhere('id', (int) $requested),
            $preferNearest => SelectionBatch::nearest($batches),
            default => null,
        };

        return ['batches' => $batches, 'selectedBatchId' => $selected?->id];
    }

    protected function batchGroups(?int $waveId, ?int $batchId): Collection
    {
        return $waveId
            ? SelectionGroup::where('admission_wave_id', $waveId)
                ->when($batchId, fn ($query) => $query->where('selection_batch_id', $batchId))
                ->orderBy('selection_batch_id')->orderBy('sort_order')->orderBy('id')->get()
            : collect();
    }
}
