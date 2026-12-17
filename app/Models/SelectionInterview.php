<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SelectionInterview extends Model
{
    use HasFactory, LogsActivity;

    protected string $activityLabel = 'Wawancara seleksi';

    protected $fillable = [
        'applicant_id',
        'room_number',
        'status',
        'interviewer_dosen_id',
        'interviewer_dosen_name',
        'interviewer_1_name',
        'interviewer_1_score',
        'interviewer_2_name',
        'interviewer_2_score',
        'interviewer_scores_detail',
        'actual_score',
        'final_percentage',
        'career_interest',
        'recommended_study_program_id',
        'introduction_notes',
        'strengths_notes',
        'weaknesses_notes',
        'failure_notes',
        'project_notes',
        'industry_notes',
        'general_notes',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'room_number' => 'integer',
        'interviewer_1_score' => 'decimal:2',
        'interviewer_2_score' => 'decimal:2',
        'actual_score' => 'decimal:2',
        'final_percentage' => 'decimal:2',
        'interviewer_scores_detail' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public const CAREER_INTERESTS = [
        'dalam_negeri' => 'Bekerja Dalam Negeri',
        'luar_negeri' => 'Bekerja Luar Negeri (Jepang/Global)',
        'wirausaha' => 'Bekerja untuk Diri Sendiri / Wirausaha',
    ];

    public const STATUSES = [
        'waiting' => 'Menunggu',
        'in_progress' => 'Sedang Berlangsung',
        'completed' => 'Selesai',
    ];

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function interviewerDosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'interviewer_dosen_id');
    }

    public function recommendedStudyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'recommended_study_program_id');
    }

    /**
     * Hitung rata-rata aktual (skala 30) dan persentase konversi (skala 100).
     */
    public function calculateScores(): void
    {
        $s1 = $this->interviewer_1_score !== null ? (float) $this->interviewer_1_score : null;
        $s2 = $this->interviewer_2_score !== null ? (float) $this->interviewer_2_score : null;

        if ($s1 !== null && $s2 !== null) {
            $this->actual_score = round(($s1 + $s2) / 2, 2);
        } elseif ($s1 !== null) {
            $this->actual_score = round($s1, 2);
        } elseif ($s2 !== null) {
            $this->actual_score = round($s2, 2);
        } else {
            $this->actual_score = null;
            $this->final_percentage = null;
            return;
        }

        // Skor aktual maksimal 30, konversi ke skala 100
        $this->final_percentage = round(($this->actual_score / 30) * 100, 2);
    }

    /**
     * Sinkronisasi nilai konversi ke tabel selection_scores untuk komponen WAWANCARA.
     */
    public function syncToSelectionScore(): void
    {
        if ($this->final_percentage === null) {
            return;
        }

        $component = SelectionComponent::where('code', 'WAWANCARA')->first();
        if (! $component) {
            return;
        }

        $selection = Selection::firstOrCreate([
            'applicant_id' => $this->applicant_id,
        ]);

        $selection->scores()->updateOrCreate(
            ['selection_component_id' => $component->id],
            ['score' => $this->final_percentage]
        );

        // Update nilai akhir tertimbang
        $scoresWithComponent = $selection->scores()->with('component')->get();
        $selection->update([
            'final_score' => Selection::weightedScore($scoresWithComponent),
        ]);
    }

    public function isWaiting(): bool
    {
        return $this->status === 'waiting' || $this->status === null;
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function getCareerInterestLabelAttribute(): ?string
    {
        return self::CAREER_INTERESTS[$this->career_interest] ?? $this->career_interest;
    }
}
