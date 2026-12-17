<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Batch yang pernah ditempati peserta sebelum dipindahkan, contoh "Batch 1, 1.012, tidak hadir".
 */
class SelectionBatchHistory extends Model
{
    protected $fillable = [
        'applicant_id',
        'selection_batch_id',
        'batch_name',
        'selection_sequence',
        'selection_number',
        'attendance',
        'moved_by_name',
    ];

    public function applicant()
    {
        return $this->belongsTo(Applicant::class);
    }

    public function batch()
    {
        return $this->belongsTo(SelectionBatch::class, 'selection_batch_id');
    }
}
