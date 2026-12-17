<?php

namespace App\Models\Concerns;

use App\Models\AdmissionWave;
use App\Models\SelectionBatch;

/**
 * Data per batch tes (jadwal, kelompok). Tanpa batch, data masuk ke batch pertama gelombangnya.
 */
trait BelongsToSelectionBatch
{
    public static function bootBelongsToSelectionBatch(): void
    {
        static::creating(function (self $model) {
            $model->selection_batch_id ??= AdmissionWave::withoutGlobalScopes()->find($model->admission_wave_id)?->firstBatch()->id;
        });
    }

    public function batch()
    {
        return $this->belongsTo(SelectionBatch::class, 'selection_batch_id');
    }
}
