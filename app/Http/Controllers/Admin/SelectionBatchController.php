<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PicksAdmissionWave;
use App\Http\Controllers\Controller;
use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\SelectionBatch;
use App\Services\SelectionBatches;
use App\Services\SelectionNumber;
use App\Services\SelectionProgress;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Seleksi > Batch & Kehadiran: membagi gelombang menjadi beberapa batch tes, menandai kehadiran, dan
 * memindahkan peserta yang belum tes ke batch berikutnya atau tes susulan.
 */
class SelectionBatchController extends Controller
{
    use PicksAdmissionWave;

    public function index(Request $request)
    {
        $data = $this->pickWave($request);
        $wave = $data['selectedWave'];
        $batch = $data['selectedBatch'];

        $filters = $request->validate([
            'kehadiran' => ['nullable', Rule::in(['belum', ...array_keys(Applicant::ATTENDANCES)])],
            'keyword' => ['nullable', 'string', 'max:100'],
        ]);

        $participants = $batch
            ? Applicant::where('selection_batch_id', $batch->id)
                ->with(['studyProgram', 'admissionWave', ...SelectionProgress::RELATIONS])
                ->when($filters['kehadiran'] ?? null, fn ($query, $attendance) => $attendance === 'belum'
                    ? $query->whereNull('selection_attendance')
                    : $query->where('selection_attendance', $attendance))
                ->when($filters['keyword'] ?? null, fn ($query, $keyword) => $query->where('full_name', 'like', "%{$keyword}%"))
                ->orderBy('selection_sequence')
                ->get()
            : collect();

        return view('admin.spmb.batch', $data + [
            'participants' => $participants,
            'progress' => (new SelectionProgress())->forMany($participants),
            'filters' => $filters,
            'counts' => $wave ? $this->countsPerBatch($wave) : collect(),
            'unscheduled' => $wave ? Applicant::testParticipants($wave->id)->whereNull('selection_batch_id')->count() : 0,
            'nextRangeStart' => $wave ? SelectionNumber::nextRangeStart($wave) : null,
        ]);
    }

    public function store(Request $request, AdmissionWave $admissionWave)
    {
        $validated = $this->validateBatch($request, $admissionWave);
        $number = (int) $admissionWave->selectionBatches()->max('number') + 1;

        $batch = $admissionWave->selectionBatches()->create([
            'number' => $number,
            'name' => $validated['name'] ?: ($validated['is_makeup'] ? 'Tes Susulan' : 'Batch ' . $number),
            'is_makeup' => $validated['is_makeup'],
            'number_start' => $validated['number_start'] ?? SelectionNumber::nextRangeStart($admissionWave),
        ]);

        return $this->back($batch)->with('success', $batch->name . ' ' . $admissionWave->name . ' dibuat, nomor peserta mulai '
            . SelectionNumber::format($admissionWave, $batch->number_start) . '. Lanjutkan dengan mengisi jadwal tesnya.');
    }

    public function update(Request $request, SelectionBatch $selectionBatch)
    {
        $this->ensureVisible($selectionBatch);
        $validated = $this->validateBatch($request, $selectionBatch->admissionWave, $selectionBatch);

        $selectionBatch->update([
            'name' => $validated['name'] ?: $selectionBatch->name,
            'is_makeup' => $validated['is_makeup'],
            'number_start' => $validated['number_start'] ?? $selectionBatch->number_start,
        ]);

        return $this->back($selectionBatch)->with('success', $selectionBatch->name . ' berhasil diperbarui.');
    }

    public function destroy(SelectionBatch $selectionBatch)
    {
        $this->ensureVisible($selectionBatch);
        $first = $selectionBatch->admissionWave->firstBatch();

        if ($selectionBatch->isFirst()) {
            return $this->back($selectionBatch)->withErrors('Batch pertama tidak dapat dihapus.');
        }

        if ($selectionBatch->applicants()->exists() || $selectionBatch->histories()->exists()) {
            return $this->back($selectionBatch)->withErrors($selectionBatch->name . ' tidak dapat dihapus karena sudah pernah berisi peserta.');
        }

        $selectionBatch->delete();

        return $this->back($first)->with('success', $selectionBatch->name . ' beserta jadwal dan kelompoknya dihapus.');
    }

    /**
     * Tandai kehadiran peserta terpilih; "hapus" mengosongkan tanda.
     */
    public function attendance(Request $request, SelectionBatch $selectionBatch)
    {
        $this->ensureVisible($selectionBatch);

        $validated = $request->validate([
            'applicants' => ['required', 'array'],
            'applicants.*' => ['integer'],
            'attendance' => ['required', Rule::in([...array_keys(Applicant::ATTENDANCES), 'hapus'])],
        ], ['applicants.required' => 'Centang peserta yang akan ditandai.']);

        $attendance = $validated['attendance'] === 'hapus' ? null : $validated['attendance'];
        $result = SelectionBatches::markAttendance(
            Applicant::where('selection_batch_id', $selectionBatch->id)->whereKey($validated['applicants'])->get(),
            $attendance
        );

        $response = back()->with('success', $result['marked'] . ' peserta ' . ($attendance
            ? 'ditandai ' . mb_strtolower(Applicant::ATTENDANCES[$attendance]) . '.'
            : 'dihapus tanda kehadirannya.'));

        return $result['skipped']
            ? $response->withErrors($this->names($result['skipped']) . ' tidak diubah karena sudah punya nilai tes atau sudah diputuskan di pleno.'
                . ($attendance === 'tidak_hadir' ? ' Untuk yang hanya ikut sebagian tes, pilih Hadir sebagian.' : ''))
            : $response;
    }

    /**
     * Pindahkan peserta terpilih (dari batch lain atau yang belum dijadwalkan) ke batch ini.
     */
    public function move(Request $request, AdmissionWave $admissionWave)
    {
        $validated = $request->validate([
            'applicants' => ['required', 'array'],
            'applicants.*' => ['integer'],
            'target' => ['required', Rule::in($admissionWave->selectionBatches()->pluck('id')->all())],
        ], [
            'applicants.required' => 'Centang peserta yang akan dipindahkan.',
            'target.required' => 'Pilih batch tujuan.',
        ]);

        $target = $admissionWave->selectionBatches()->findOrFail($validated['target']);
        $result = SelectionBatches::move(
            Applicant::where('admission_wave_id', $admissionWave->id)->whereKey($validated['applicants'])->get(),
            $target,
            $this->actorName()
        );

        $response = back();

        if ($result['moved']) {
            $response->with('success', $result['moved'] . ' peserta masuk ' . $target->name . ' dengan nomor peserta baru. Bagi kelompoknya di menu Kelompok Tes.');
        }

        return $result['skipped']
            ? $response->withErrors($this->names($result['skipped']) . ' tidak dipindahkan karena sudah selesai tes, sudah diputuskan, atau sudah berada di ' . $target->name . '.')
            : $response;
    }

    /**
     * Jumlah peserta per batch menurut kehadirannya.
     *
     * @return \Illuminate\Support\Collection<int, array<string, int>>
     */
    private function countsPerBatch(AdmissionWave $wave)
    {
        return Applicant::where('admission_wave_id', $wave->id)
            ->whereNotNull('selection_batch_id')
            ->get(['id', 'selection_batch_id', 'selection_attendance'])
            ->groupBy('selection_batch_id')
            ->map(fn ($members) => ['total' => $members->count()] + $members->countBy(fn ($member) => $member->selection_attendance ?? 'belum')->all());
    }

    private function validateBatch(Request $request, AdmissionWave $wave, ?SelectionBatch $batch = null): array
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:100', Rule::unique('selection_batches', 'name')->where('admission_wave_id', $wave->id)->ignore($batch?->id)],
            'is_makeup' => ['nullable', 'boolean'],
            'number_start' => ['nullable', 'integer', 'min:1', 'max:9900',
                Rule::unique('selection_batches', 'number_start')->where('admission_wave_id', $wave->id)->ignore($batch?->id)],
        ], [
            'name.unique' => 'Nama batch ini sudah dipakai di ' . $wave->name . '.',
            'number_start.unique' => 'Range nomor ini sudah dipakai batch lain.',
        ], ['name' => 'nama batch', 'number_start' => 'nomor mulai']);

        return [
            'name' => trim((string) ($validated['name'] ?? '')),
            'is_makeup' => $request->boolean('is_makeup'),
            'number_start' => isset($validated['number_start']) ? (int) $validated['number_start'] : null,
        ];
    }

    /**
     * Batch harus milik gelombang pada Tahun PMB yang sedang dipilih admin (scope global AdmissionWave).
     */
    private function ensureVisible(SelectionBatch $batch): void
    {
        abort_unless($batch->admissionWave, 404);
    }

    /**
     * @param  list<string>  $names
     */
    private function names(array $names): string
    {
        $shown = implode(', ', array_slice($names, 0, 5));

        return count($names) > 5 ? $shown . ', dan ' . (count($names) - 5) . ' peserta lain' : $shown;
    }

    private function back(SelectionBatch $batch)
    {
        return redirect()->route('admin.spmb.batches.index', ['gelombang' => $batch->admission_wave_id, 'batch' => $batch->id]);
    }
}
