<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PicksAdmissionWave;
use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\Selection;
use App\Models\SelectionBatch;
use App\Models\SelectionComponent;
use App\Models\SelectionSchedule;
use App\Services\SelectionProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Dashboard Seleksi: ringkasan satu gelombang, dari penomoran peserta sampai keputusan pleno, beserta hal
 * yang masih perlu diselesaikan. Hanya membaca data; tiap angka menautkan ke halaman pengerjaannya.
 */
class SelectionDashboardController extends Controller
{
    use PicksAdmissionWave;

    public function index(Request $request)
    {
        $data = $this->pickWave($request);
        $wave = $data['selectedWave'];

        if (! $wave) {
            return view('admin.spmb.dashboard', $data);
        }

        $batches = $data['batches']->load([
            'schedules' => fn ($query) => $query->orderBy('test_date')->orderBy('start_time'),
            'schedules.component',
            'schedules.picUsers',
        ]);

        // Peserta = sudah bayar formulir, sama dengan halaman Rapat Pleno.
        $participants = Applicant::testParticipants($wave->id)->with(SelectionProgress::RELATIONS)->get();
        $tracker = new SelectionProgress();
        $progress = $tracker->forMany($participants);
        $tested = $participants->filter(fn (Applicant $applicant) => $progress[$applicant->id]['tested']);
        $plenoStatus = fn (Applicant $applicant) => array_key_exists((string) $applicant->selection?->pleno_status, Selection::PLENO_RESULTS)
            ? $applicant->selection->pleno_status
            : null;

        $total = $participants->count();
        $numbered = $participants->whereNotNull('selection_sequence');
        $decided = $tested->filter($plenoStatus);

        $query = ['gelombang' => $wave->id];
        $batchQuery = fn (SelectionBatch $batch) => $query + ($batches->count() > 1 ? ['batch' => $batch->id] : []);
        $plenoQuery = ['admission_wave_id' => $wave->id];

        $steps = [
            ['label' => 'Peserta', 'value' => $total, 'hint' => 'Sudah bayar formulir', 'url' => route('admin.spmb.numbers.index', $query)],
            ['label' => 'Bernomor', 'value' => $numbered->count(), 'url' => route('admin.spmb.numbers.index', $query)],
            ['label' => 'Berkelompok', 'value' => $participants->whereNotNull('selection_group_id')->count(), 'url' => route('admin.spmb.groups.index', $query)],
            ['label' => 'Selesai tes', 'value' => $tested->count(), 'url' => route('admin.spmb.batches.index', $query)],
            ['label' => 'Diputuskan pleno', 'value' => $decided->count(), 'url' => route('admin.spmb.pleno.index', $plenoQuery)],
        ];

        $pleno = collect(Selection::PLENO_STATUSES)->map(fn ($label, $status) => $decided->filter(fn (Applicant $applicant) => $plenoStatus($applicant) === $status)->count())
            ->put('belum', $tested->count() - $decided->count());

        // Keputusan pleno yang belum disalin ke Penetapan Hasil (sama dengan tombol "Terapkan Hasil Pleno").
        $unapplied = $participants->filter(function (Applicant $applicant) use ($plenoStatus) {
            if (! $status = $plenoStatus($applicant)) {
                return false;
            }

            $result = Selection::PLENO_RESULTS[$status];
            $programId = $result === 'diterima' ? ($applicant->selection->pleno_study_program_id ?: $applicant->study_program_id) : null;

            return ($applicant->selection_status !== $result || (int) $applicant->accepted_study_program_id !== (int) $programId)
                && $applicant->selection->hasPendingPlenoDecision();
        })->count();

        $components = SelectionComponent::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        // Yang ditandai tidak hadir tidak ditunggu nilainya.
        $results = $participants->reject(fn (Applicant $applicant) => $applicant->selection_attendance === 'tidak_hadir')
            ->map(fn (Applicant $applicant) => $tracker->componentResults($applicant));
        $scoring = $components->map(fn (SelectionComponent $component) => [
            'component' => $component,
            'required' => $results->filter(fn (Collection $result) => $result->has($component->id))->count(),
            'done' => $results->filter(fn (Collection $result) => $result->get($component->id) === true)->count(),
            'url' => route('admin.pic.index', $plenoQuery + ['component_id' => $component->id]),
        ]);

        $batchSummaries = $batches->map(function (SelectionBatch $batch) use ($participants, $batchQuery) {
            $members = $participants->where('selection_batch_id', $batch->id);
            $dates = $batch->schedules->pluck('test_date')->filter();

            return [
                'batch' => $batch,
                'participants' => $members->count(),
                'status' => match (true) {
                    $dates->isEmpty() => 'unscheduled',
                    $dates->contains(fn ($date) => $date->isToday()) => 'today',
                    $dates->min()->isFuture() => 'upcoming',
                    $dates->max()->lt(today()) => 'done',
                    default => 'ongoing',
                },
                'attendance' => collect(Applicant::ATTENDANCES)
                    ->map(fn ($label, $value) => $members->where('selection_attendance', $value)->count())
                    ->put('belum', $members->whereNull('selection_attendance')->count()),
                'url' => route('admin.spmb.batches.index', $batchQuery($batch)),
            ];
        });

        return view('admin.spmb.dashboard', $data + [
            'steps' => $steps,
            'total' => $total,
            'attention' => $this->attention($participants, $progress, $tracker, $batches, [
                'tested' => $tested->count(),
                'decided' => $decided->count(),
                'unapplied' => $unapplied,
            ], $query, $batchQuery),
            'pleno' => $pleno,
            'testedCount' => $tested->count(),
            'unapplied' => $unapplied,
            'scoring' => $scoring,
            'batchSummaries' => $batchSummaries,
        ]);
    }

    /**
     * Hal yang belum beres, urut mengikuti alur seleksi.
     *
     * @return Collection<int, array{text: string, action: string, url: string}>
     */
    private function attention(Collection $participants, Collection $progress, SelectionProgress $tracker, Collection $batches, array $counts, array $query, \Closure $batchQuery): Collection
    {
        $items = collect();
        $numbered = $participants->whereNotNull('selection_sequence');
        $plenoQuery = ['admission_wave_id' => $query['gelombang']];
        $batchName = fn (SelectionBatch $batch) => $batches->count() > 1 ? ' ' . $batch->name : '';
        $reasonCount = fn (string $reason) => $participants->filter(fn (Applicant $applicant) => $progress[$applicant->id]['reason'] === $reason)->count();

        if ($count = $participants->count() - $numbered->count()) {
            $items->push(['text' => "{$count} peserta sudah bayar formulir tetapi belum bernomor peserta", 'action' => 'Beri nomor', 'url' => route('admin.spmb.numbers.index', $query)]);
        }

        foreach ($batches as $batch) {
            if ($batch->schedules->isEmpty()) {
                $items->push(['text' => ($batches->count() > 1 ? $batch->name : $batch->admissionWave->name) . ' belum punya jadwal tes', 'action' => 'Atur jadwal', 'url' => route('admin.spmb.schedules.index', $batchQuery($batch))]);
            }

            if ($count = $numbered->where('selection_batch_id', $batch->id)->whereNull('selection_group_id')->count()) {
                $items->push(['text' => "{$count} peserta bernomor" . $batchName($batch) . ' belum masuk kelompok tes', 'action' => 'Atur kelompok', 'url' => route('admin.spmb.groups.index', $batchQuery($batch))]);
            }
        }

        $withoutPic = $batches->flatMap->schedules->filter(fn (SelectionSchedule $schedule) => blank($schedule->pic_name) && $schedule->picUsers->isEmpty())->count();

        if ($withoutPic) {
            $items->push(['text' => "{$withoutPic} jadwal tes belum punya PIC", 'action' => 'Atur PIC', 'url' => route('admin.spmb.pics.index', $query)]);
        }

        if ($count = $reasonCount('overdue')) {
            $items->push(['text' => "{$count} peserta jadwal tesnya sudah lewat tetapi belum ada nilai", 'action' => 'Lihat peserta', 'url' => route('admin.spmb.pleno.index', $plenoQuery + ['bagian' => 'belum', 'alasan' => 'overdue'])]);
        }

        // Tidak hadir dan belum dipindah ke tes susulan maupun diputuskan.
        foreach ($batches as $batch) {
            $absent = $participants->where('selection_batch_id', $batch->id)
                ->filter(fn (Applicant $applicant) => $progress[$applicant->id]['reason'] === 'absent' && ! $tracker->isDecided($applicant))
                ->count();

            if ($absent) {
                $items->push(['text' => "{$absent} peserta" . $batchName($batch) . ' tidak hadir tes, belum dipindah ke tes susulan atau diputuskan', 'action' => 'Atur susulan', 'url' => route('admin.spmb.batches.index', $batchQuery($batch) + ['kehadiran' => 'tidak_hadir'])]);
            }
        }

        if ($count = $reasonCount('partial')) {
            $items->push(['text' => "{$count} peserta baru mengikuti sebagian tes", 'action' => 'Lihat peserta', 'url' => route('admin.spmb.pleno.index', $plenoQuery + ['bagian' => 'belum', 'alasan' => 'partial'])]);
        }

        if ($count = $counts['tested'] - $counts['decided']) {
            $items->push(['text' => "{$count} peserta sudah selesai tes tetapi belum diputuskan di rapat pleno", 'action' => 'Buka pleno', 'url' => route('admin.spmb.pleno.index', $plenoQuery)]);
        }

        if ($unapplied = $counts['unapplied']) {
            $items->push(['text' => "{$unapplied} keputusan pleno belum diterapkan di Penetapan Hasil", 'action' => 'Terapkan', 'url' => route('admin.selections.index')]);
        }

        return $items;
    }
}
