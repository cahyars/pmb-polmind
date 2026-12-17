<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu kali pelaksanaan tes seleksi dalam gelombang, dengan jadwal, kelompok, range nomor peserta,
 * pengumuman, dan daftar ulangnya sendiri. Tiap peserta hanya berada di satu batch.
 */
class SelectionBatch extends Model
{
    use LogsActivity;

    protected string $activityLabel = 'Batch tes seleksi';

    protected $fillable = [
        'admission_wave_id',
        'number',
        'name',
        'is_makeup',
        'number_start',
        'announcement_date',
        're_registration_start_date',
        're_registration_end_date',
    ];

    protected $casts = [
        'number' => 'integer',
        'is_makeup' => 'boolean',
        'number_start' => 'integer',
        'announcement_date' => 'date',
        're_registration_start_date' => 'date',
        're_registration_end_date' => 'date',
    ];

    public function isFirst(): bool
    {
        return $this->number === 1;
    }

    /**
     * Tanggal pengumuman/daftar ulang batch pertama disimpan di gelombang (dipakai juga oleh landing page),
     * batch berikutnya menyimpan tanggalnya sendiri.
     */
    private function dateSource(): ?Model
    {
        return $this->isFirst() ? $this->admissionWave : $this;
    }

    public function announcementDate(): ?Carbon
    {
        return $this->dateSource()?->announcement_date;
    }

    public function reRegistrationStart(): ?Carbon
    {
        return $this->dateSource()?->re_registration_start_date;
    }

    public function reRegistrationEnd(): ?Carbon
    {
        return $this->dateSource()?->re_registration_end_date;
    }

    /**
     * @param  array{announcement_date?: ?string, re_registration_start_date?: ?string, re_registration_end_date?: ?string}  $dates
     */
    public function updateDates(array $dates): void
    {
        $this->dateSource()?->update($dates);
    }

    public function lastTestDate(): ?Carbon
    {
        return $this->schedules->pluck('test_date')->filter()->max();
    }

    /**
     * Batch yang paling mungkin sedang dikerjakan: yang tesnya belum lewat, atau yang terakhir punya jadwal.
     *
     * @param  Collection<int, self>  $batches
     */
    public static function nearest(Collection $batches): ?self
    {
        $batches->each->loadMissing('schedules');

        return $batches->first(fn (self $batch) => $batch->lastTestDate()?->gte(today()))
            ?? $batches->last(fn (self $batch) => $batch->lastTestDate() !== null)
            ?? $batches->first();
    }

    public function admissionWave()
    {
        return $this->belongsTo(AdmissionWave::class);
    }

    public function schedules()
    {
        return $this->hasMany(SelectionSchedule::class)->orderBy('test_date')->orderBy('start_time');
    }

    public function groups()
    {
        return $this->hasMany(SelectionGroup::class)->orderBy('sort_order')->orderBy('id');
    }

    public function applicants()
    {
        return $this->hasMany(Applicant::class);
    }

    public function histories()
    {
        return $this->hasMany(SelectionBatchHistory::class);
    }
}
