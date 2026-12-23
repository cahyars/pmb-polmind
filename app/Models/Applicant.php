<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Services\AutoAnnouncements;
use App\Services\SequenceRewinder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class Applicant extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, LogsActivity;

    protected string $activityLabel = 'Data camaba';

    protected $fillable = [
        'pmb_year_id',
        'admission_wave_id',
        'study_program_id',
        'second_study_program_id',
        'accepted_study_program_id',
        'class_type_id',

        'registration_number',
        'full_name',
        'email',
        'password',
        'phone',

        'nik',
        'nisn',
        'npwp',
        'gender',
        'birth_place',
        'birth_date',
        'religion_id',
        'citizenship',
        'home_phone',
        'transportation_id',
        'kps_recipient',
        'kps_number',
        'special_need_id',
        'almamater_size',

        'source_information',
        'registration_path',
        'achievement_level_id',
        'registered_via',
        'registered_by_name',

        'registration_status',
        'document_status',
        'payment_status',
        'selection_status',
        'selection_sequence',
        'selection_batch_id',
        'selection_attendance',
        'selection_group_id',
        're_registration_status',
        'sync_status',

        'nim',
        'nim_generated_at',
        'synced_at',
    ];

    /** Kehadiran di batch tes saat ini; null berarti belum ditandai. */
    public const ATTENDANCES = [
        'hadir' => 'Hadir',
        'sebagian' => 'Hadir sebagian',
        'tidak_hadir' => 'Tidak hadir',
    ];

    public const ALMAMATER_SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'religion_id' => 'integer',
        'transportation_id' => 'integer',
        'kps_recipient' => 'boolean',
        'special_need_id' => 'integer',
        'selection_sequence' => 'integer',
        'selection_batch_id' => 'integer',
        'selection_group_id' => 'integer',
        'nim_generated_at' => 'datetime',
        'synced_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected static function booted(): void
    {
        // Peserta bernomor selalu punya batch; nomor tanpa batch berarti batch pertama gelombangnya.
        static::saving(function (Applicant $applicant) {
            if ($applicant->selection_sequence && ! $applicant->selection_batch_id) {
                $applicant->selection_batch_id = AdmissionWave::withoutGlobalScopes()->find($applicant->admission_wave_id)?->firstBatch()->id;
            }
        });

        // Pembayaran formulir baru valid (dibayar atau dibebaskan): kirim pengumuman pengambilan kaos.
        static::saved(function (Applicant $applicant) {
            if ($applicant->payment_status === 'valid' && ($applicant->wasRecentlyCreated || $applicant->wasChanged('payment_status'))) {
                AutoAnnouncements::shirtPickup($applicant);
            }
        });
    }

    /**
     * 1 NIK hanya boleh mendaftar sekali dalam satu gelombang,
     * tetapi boleh mendaftar lagi di gelombang berbeda.
     */
    public static function nikRules(?int $admissionWaveId, ?int $ignoreId = null): array
    {
        return [
            'required',
            'digits:16',
            Rule::unique('applicants', 'nik')
                ->where('admission_wave_id', $admissionWaveId)
                ->ignore($ignoreId),
        ];
    }

    public static function nikMessages(?AdmissionWave $wave): array
    {
        return [
            'nik.digits' => 'NIK harus 16 digit angka sesuai KTP/KK.',
            'nik.unique' => 'NIK ini sudah terdaftar di ' . ($wave?->name ?? 'gelombang ini')
                . '. Satu NIK hanya bisa mendaftar satu kali per gelombang. Silakan login dengan akun yang sudah dibuat.',
        ];
    }

    /**
     * Hanya peminat (belum bayar atau bukti bayar ditolak) yang boleh dihapus admin,
     * agar data yang sudah punya pembayaran atau proses lanjutan tidak hilang.
     */
    public function isDeletable(): bool
    {
        return in_array($this->payment_status, ['belum_bayar', 'ditolak', null], true)
            && blank($this->nim);
    }

    /**
     * Hapus permanen beserta tagihan, pembayaran, dan file upload, lalu mundurkan
     * nomor urut agar nomor pendaftar, invoice, dan pembayaran bisa dipakai lagi.
     */
    public function purge(): void
    {
        $files = $this->payments()->pluck('proof_file_path')
            ->merge($this->documents()->pluck('file_path'))
            ->filter()
            ->all();

        $pmbYear = $this->pmbYear;

        $this->forceDelete();

        Storage::disk('local')->delete($files);

        if ($pmbYear) {
            SequenceRewinder::rewind($pmbYear);
        }
    }

    /**
     * Kartu ujian terbuka setelah formulir lunas (atau digratiskan) dan biodata lengkap.
     */
    public function canPrintExamCard(): bool
    {
        return $this->payment_status === 'valid'
            && $this->registration_status === 'biodata_lengkap';
    }

    public function getGenderLabelAttribute(): string
    {
        return match ($this->gender) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }

    public function getReligionNameAttribute(): ?string
    {
        return RefOption::nameOf(RefOption::AGAMA, $this->religion_id);
    }

    public function achievementLevel()
    {
        return $this->belongsTo(AchievementLevel::class);
    }

    public function getRegistrationPathLabelAttribute(): string
    {
        return RegistrationPath::labelFor($this->registration_path);
    }

    /**
     * Pilihan prodi (1 atau 2) tempat camaba diterima, null jika belum diterima.
     */
    public function acceptedChoice(): ?int
    {
        if ($this->selection_status !== 'diterima') {
            return null;
        }

        return $this->accepted_study_program_id
            && $this->accepted_study_program_id === $this->second_study_program_id ? 2 : 1;
    }

    /**
     * Prodi pilihan 1 dan 2 dikunci setelah hasil seleksi diputuskan, juga setelah Sidang Pleno
     * mencatat keputusan: sinkron pleno memakai prodi yang dipilih pleno, bukan pilihan terbaru.
     */
    public function programLocked(): bool
    {
        return ! in_array($this->selection_status, [null, '', 'belum_diseleksi'], true)
            || filled($this->selection?->pleno_status);
    }

    /**
     * Prodi yang dijalani camaba: prodi tempat diterima, atau pilihan pertama selama belum diterima.
     * Dipakai untuk NIM, daftar ulang, dan sinkron SIAKAD.
     */
    /**
     * Nomor peserta seleksi, contoh 3.001 (null bila belum diberi nomor).
     */
    public function getSelectionNumberAttribute(): ?string
    {
        return $this->admissionWave ? \App\Services\SelectionNumber::format($this->admissionWave, $this->selection_sequence) : null;
    }

    public function getEnrolledStudyProgramAttribute(): ?StudyProgram
    {
        return ($this->accepted_study_program_id ? $this->acceptedStudyProgram : null) ?? $this->studyProgram;
    }

    public function scopeWhereEnrolledProgram($query, $studyProgramId)
    {
        return $query->where(function ($q) use ($studyProgramId) {
            $q->where('accepted_study_program_id', $studyProgramId)
                ->orWhere(fn ($legacy) => $legacy->whereNull('accepted_study_program_id')->where('study_program_id', $studyProgramId));
        });
    }

    public function pmbYear()
    {
        return $this->belongsTo(PmbYear::class);
    }

    public function admissionWave()
    {
        return $this->belongsTo(AdmissionWave::class);
    }

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function secondStudyProgram()
    {
        return $this->belongsTo(StudyProgram::class, 'second_study_program_id');
    }

    public function acceptedStudyProgram()
    {
        return $this->belongsTo(StudyProgram::class, 'accepted_study_program_id');
    }

    public function classType()
    {
        return $this->belongsTo(ClassType::class);
    }

    public function address()
    {
        return $this->hasOne(ApplicantAddress::class);
    }

    public function education()
    {
        return $this->hasOne(ApplicantEducation::class);
    }

    public function parentData()
    {
        return $this->hasOne(ApplicantParent::class);
    }

    /**
     * Pas foto camaba, dipakai sebagai foto profil.
     */
    public function photoDocument()
    {
        return $this->hasOne(ApplicantDocument::class)
            ->whereNotNull('file_path')
            ->whereHas('documentType', fn ($query) => $query->where('code', 'PAS_FOTO'));
    }

    public function documents()
    {
        return $this->hasMany(ApplicantDocument::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function registrationInvoice()
    {
        return $this->hasOne(Invoice::class)->where('type', 'registration');
    }

    public function reRegistrationInvoice()
    {
        return $this->hasOne(Invoice::class)->where('type', 're_registration');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function selection()
    {
        return $this->hasOne(Selection::class);
    }

    public function interview()
    {
        return $this->hasOne(SelectionInterview::class);
    }

    /**
     * Kelompok peserta tes seleksi, diatur Ketua SPMB.
     */
    public function selectionGroup()
    {
        return $this->belongsTo(SelectionGroup::class);
    }

    /**
     * Batch tes tempat camaba dijadwalkan.
     */
    public function selectionBatch()
    {
        return $this->belongsTo(SelectionBatch::class);
    }

    public function selectionBatchHistories()
    {
        return $this->hasMany(SelectionBatchHistory::class)->orderBy('id');
    }

    /**
     * Batch yang jadwalnya ditunjukkan kepada camaba. Selama gelombang hanya punya satu batch, jadwalnya
     * sudah pasti meski camaba belum diberi nomor; null berarti masih menunggu dijadwalkan.
     */
    public function testBatch(): ?SelectionBatch
    {
        if ($this->selectionBatch) {
            return $this->selectionBatch;
        }

        $batches = $this->admissionWave?->selectionBatches ?? collect();

        return $batches->count() === 1 ? $batches->first() : null;
    }

    /**
     * Peserta tes seleksi: sudah bayar formulir. Berkas tidak menjadi syarat ikut tes.
     */
    public function scopeTestParticipants($query, ?int $waveId = null, ?int $batchId = null)
    {
        return $query->where('payment_status', 'valid')
            ->when($waveId, fn ($q) => $q->where('admission_wave_id', $waveId))
            ->when($batchId, fn ($q) => $q->where('selection_batch_id', $batchId));
    }

    /**
     * Tanpa peserta yang ditandai tidak hadir di batch-nya.
     */
    public function scopeNotAbsent($query)
    {
        return $query->where(fn ($q) => $q->whereNull('selection_attendance')->orWhere('selection_attendance', '!=', 'tidak_hadir'));
    }

    public function reRegistration()
    {
        return $this->hasOne(ReRegistration::class);
    }

    public function followUps()
    {
        return $this->hasMany(FollowUp::class);
    }

    public function latestFollowUp()
    {
        return $this->hasOne(FollowUp::class)->latestOfMany();
    }

    public function integrationLogs()
    {
        return $this->hasMany(IntegrationLog::class);
    }

    public function announcements()
    {
        return $this->belongsToMany(Announcement::class, 'announcement_recipients')
            ->withPivot('read_at')
            ->withTimestamps();
    }
}