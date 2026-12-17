<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

/**
 * Nilai camaba untuk satu komponen tes seleksi. Hanya untuk internal kampus.
 */
class SelectionScore extends Model
{
    use LogsActivity;

    protected string $activityLabel = 'Nilai seleksi';

    protected $fillable = [
        'selection_id',
        'selection_component_id',
        'score',
        'raw_score',
        'laps',
        'extra_distance',
        'result_text',
        'notes',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'raw_score' => 'decimal:2',
        'laps' => 'decimal:2',
    ];

    public function selection()
    {
        return $this->belongsTo(Selection::class);
    }

    public function component()
    {
        return $this->belongsTo(SelectionComponent::class, 'selection_component_id');
    }

    protected function activityParentApplicantId(): ?int
    {
        return $this->selection?->applicant_id;
    }

    protected function activitySubjectLabel(): ?string
    {
        return $this->component?->name;
    }

    /**
     * Tes ini sudah dikerjakan: ada nilai angka atau hasil teks (catatan saja belum dihitung).
     */
    public function hasResult(): bool
    {
        return $this->score !== null || $this->raw_score !== null || $this->laps !== null || filled($this->result_text);
    }

    /**
     * Ada rincian tes fisik/catatan dari PIC yang tidak boleh ikut hilang saat nilainya dikosongkan.
     */
    public function hasPicDetails(): bool
    {
        return filled($this->laps) || filled($this->extra_distance) || filled($this->notes);
    }

    /**
     * Kolom turunan yang harus ikut berubah saat nilai akhir diisi langsung: TPA menyimpan
     * skor aktual (0-45) dan keterangan lulus.
     *
     * @return array<string, mixed>
     */
    public static function derivedFrom(SelectionComponent $component, float $score): array
    {
        return $component->code === 'TPA'
            ? ['raw_score' => round($score / 100 * 45, 2), 'result_text' => $score > 20 ? 'LULUS' : 'TIDAK LULUS']
            : [];
    }

    public function isFit(): bool
    {
        return strcasecmp($this->result_text ?? '', 'Fit') === 0;
    }

    public function isFitWithNotes(): bool
    {
        return strcasecmp($this->result_text ?? '', 'Fit with notes') === 0;
    }

    public function isUnfit(): bool
    {
        return strcasecmp($this->result_text ?? '', 'Unfit') === 0;
    }
}
