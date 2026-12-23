<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Selection extends Model
{
    use HasFactory, LogsActivity;

    protected string $activityLabel = 'Seleksi';

    protected $fillable = [
        'applicant_id',
        'final_score',
        'status',
        'note',
        'decided_at',
        'decided_by_name',
        'pleno_status',
        'pleno_study_program_id',
        'pleno_notes',
        'pleno_decided_at',
        'pleno_decided_by',
    ];

    protected $casts = [
        'final_score' => 'decimal:2',
        'decided_at' => 'datetime',
        'pleno_decided_at' => 'datetime',
    ];

    public const PLENO_STATUSES = [
        'lolos' => 'Lolos',
        'cadangan' => 'Cadangan',
        'tidak_lolos' => 'Tidak Lolos',
    ];

    /** Keputusan pleno => status camaba di Penetapan Hasil. */
    public const PLENO_RESULTS = [
        'lolos' => 'diterima',
        'cadangan' => 'cadangan',
        'tidak_lolos' => 'ditolak',
    ];

    public function applicant()
    {
        return $this->belongsTo(Applicant::class);
    }

    /**
     * Keputusan pleno belum diterapkan: camaba belum pernah diputuskan, atau pleno diubah
     * setelah keputusan terakhir disimpan.
     */
    public function hasPendingPlenoDecision(): bool
    {
        return $this->decided_at === null
            || ($this->pleno_decided_at !== null && $this->pleno_decided_at->gt($this->decided_at));
    }

    /**
     * Simpan keputusan pleno. Waktu putusan hanya bergeser jika hasil atau prodinya berubah, sehingga
     * menyimpan ulang seluruh tabel pleno tidak dianggap sebagai keputusan baru.
     */
    public function recordPleno(?string $status, ?int $programId, ?string $notes, ?string $actorName): void
    {
        $changed = $status !== ($this->pleno_status ?: null)
            || $programId !== ($this->pleno_study_program_id ? (int) $this->pleno_study_program_id : null);

        $this->fill([
            'pleno_status' => $status,
            'pleno_study_program_id' => $programId,
            'pleno_notes' => $notes,
        ]);

        if ($changed) {
            $this->fill([
                'pleno_decided_at' => $status ? now() : null,
                'pleno_decided_by' => $status ? $actorName : null,
            ]);
        }

        $this->save();
    }

    public function plenoStudyProgram()
    {
        return $this->belongsTo(StudyProgram::class, 'pleno_study_program_id');
    }

    /**
     * Nilai per komponen tes. Hanya untuk internal kampus, tidak ditampilkan ke camaba.
     */
    public function scores()
    {
        return $this->hasMany(SelectionScore::class);
    }

    /**
     * Rata-rata berbobot dari komponen yang sudah dinilai; null jika belum ada nilai.
     */
    public static function weightedScore(iterable $scores): ?float
    {
        $totalWeight = 0;
        $total = 0;

        foreach ($scores as $score) {
            if ($score->score === null || $score->score === '') {
                continue;
            }
            $weight = max((int) $score->component?->weight, 0);
            $totalWeight += $weight;
            $total += (float) $score->score * $weight;
        }

        return $totalWeight > 0 ? round($total / $totalWeight, 2) : null;
    }

    public function isAccepted(): bool
    {
        return $this->status === 'diterima';
    }

    public function isReserve(): bool
    {
        return $this->status === 'cadangan';
    }

    public function isRejected(): bool
    {
        return $this->status === 'ditolak';
    }
}