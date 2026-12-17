<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\FiltersSelectionBatch;
use App\Http\Controllers\Controller;
use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\PmbYear;
use App\Models\Selection;
use App\Models\SelectionComponent;
use App\Models\StudyProgram;
use App\Services\SelectionProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SelectionPlenoController extends Controller
{
    use FiltersSelectionBatch;

    /**
     * Halaman Rekap Nilai Keseluruhan untuk Rapat Pleno Seleksi Masuk (SPMB).
     * Khusus dapat diakses oleh Admin PMB dan Ketua SPMB.
     */
    public function index(Request $request)
    {
        $selectedYearId = session('admin_pmb_year_id');
        $pmbYear = PmbYear::find($selectedYearId) ?? PmbYear::where('is_active', true)->first();

        $waves = $pmbYear
            ? AdmissionWave::where('pmb_year_id', $pmbYear->id)->orderBy('start_date')->orderBy('id')->get()
            : AdmissionWave::orderBy('start_date')->orderBy('id')->get();

        $selectedWaveId = $request->integer('admission_wave_id') ?: $waves->first()?->id;
        $wave = $waves->firstWhere('id', $selectedWaveId);

        ['batches' => $batches, 'selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, $wave, preferNearest: false);
        $groups = $this->batchGroups($selectedWaveId, $selectedBatchId);

        $studyPrograms = StudyProgram::where('is_active', true)->orderBy('code')->get();

        // Ambil komponen tes seleksi aktif
        $components = SelectionComponent::where('is_active', true)->orderBy('sort_order')->get()->keyBy('code');

        // Semua yang sudah bayar formulir, dibagi: sudah tes (dibahas di pleno) dan belum tes.
        $everyone = Applicant::testParticipants($selectedWaveId)
            ->when($selectedBatchId, fn ($query) => $query->where(fn ($q) => $q->where('selection_batch_id', $selectedBatchId)->orWhereNull('selection_batch_id')))
            ->with(['studyProgram', 'admissionWave', 'education', ...SelectionProgress::RELATIONS])
            ->orderByRaw('selection_sequence is null, selection_sequence asc')
            ->orderBy('full_name')
            ->get();
        $progress = (new SelectionProgress())->forMany($everyone);
        $untested = $everyone->reject(fn (Applicant $applicant) => $progress[$applicant->id]['tested'])->values();
        $untestedCounts = collect(SelectionProgress::REASONS)
            ->map(fn ($label, $reason) => $untested->filter(fn (Applicant $applicant) => $progress[$applicant->id]['reason'] === $reason)->count());

        $section = $request->query('bagian') === 'belum' ? 'belum' : 'sudah';
        $reasonFilter = $request->query('alasan');

        if (array_key_exists((string) $reasonFilter, SelectionProgress::REASONS)) {
            $untested = $untested->filter(fn (Applicant $applicant) => $progress[$applicant->id]['reason'] === $reasonFilter)->values();
        }

        $baseQuery = Applicant::query()->whereKey($everyone->filter(fn (Applicant $applicant) => $progress[$applicant->id]['tested'])->modelKeys());

        // Hitung statistik pleno untuk peserta yang sudah tes
        $allWaveApplicantIds = (clone $baseQuery)->pluck('id');
        $totalCount = $allWaveApplicantIds->count();

        $selections = Selection::whereIn('applicant_id', $allWaveApplicantIds)->get();

        $stats = [
            'total' => $totalCount,
            'lolos' => $selections->where('pleno_status', 'lolos')->count(),
            'cadangan' => $selections->where('pleno_status', 'cadangan')->count(),
            'tidak_lolos' => $selections->where('pleno_status', 'tidak_lolos')->count(),
            'belum_diputuskan' => $totalCount - ($selections->whereIn('pleno_status', ['lolos', 'cadangan', 'tidak_lolos'])->count()),
        ];

        // Query daftar peserta
        $query = (clone $baseQuery)->with([
            'studyProgram',
            'secondStudyProgram',
            'classType',
            'selectionGroup',
            'education',
            'achievementLevel',
            'documents.documentType',
            'interview.recommendedStudyProgram',
            'selection.plenoStudyProgram',
            'selection.scores.component',
        ]);

        if ($request->filled('selection_group_id')) {
            $query->where('selection_group_id', $request->selection_group_id);
        }

        if ($request->filled('study_program_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('study_program_id', $request->study_program_id)
                    ->orWhere('second_study_program_id', $request->study_program_id);
            });
        }

        if ($request->filled('pleno_status')) {
            $status = $request->pleno_status;
            if ($status === 'belum_diputuskan') {
                $query->where(function ($q) {
                    $q->whereDoesntHave('selection')
                        ->orWhereHas('selection', fn ($sq) => $sq->whereNull('pleno_status')->orWhere('pleno_status', ''));
                });
            } else {
                $query->whereHas('selection', fn ($sq) => $sq->where('pleno_status', $status));
            }
        }

        if ($request->filled('mcu_status')) {
            $mcuStatus = strtolower($request->mcu_status);
            $mcuComp = $components->get('MCU');
            if ($mcuComp) {
                $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $mcuComp->id)->whereRaw('LOWER(result_text) = ?', [$mcuStatus]));
            }
        }

        if ($request->filled('tpa_filter')) {
            $tpaComp = $components->get('TPA');
            if ($tpaComp) {
                if ($request->tpa_filter === 'below_20') {
                    $query->whereHas('selection.scores', function ($sq) use ($tpaComp) {
                        $sq->where('selection_component_id', $tpaComp->id)
                            ->where(function ($w) {
                                $w->where('score', '<', 20)
                                    ->orWhere(function ($rw) {
                                        $rw->whereNull('score')->whereNotNull('raw_score')->whereRaw('(raw_score / 45.0) * 100 < 20');
                                    });
                            });
                    });
                } elseif ($request->tpa_filter === 'above_20') {
                    $query->whereHas('selection.scores', function ($sq) use ($tpaComp) {
                        $sq->where('selection_component_id', $tpaComp->id)
                            ->where(function ($w) {
                                $w->where('score', '>=', 20)
                                    ->orWhere(function ($rw) {
                                        $rw->whereNull('score')->whereNotNull('raw_score')->whereRaw('(raw_score / 45.0) * 100 >= 20');
                                    });
                            });
                    });
                }
            }
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('full_name', 'like', "%{$keyword}%")
                    ->orWhere('selection_sequence', 'like', "%{$keyword}%")
                    ->orWhere('selection_number', 'like', "%{$keyword}%")
                    ->orWhere('registration_number', 'like', "%{$keyword}%")
                    ->orWhereHas('education', fn ($e) => $e->where('school_name', 'like', "%{$keyword}%"));
            });
        }

        $sortBy = $request->query('sort_by');
        $sortDirection = strtolower($request->query('sort_direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($request->filled('sort_preset') && ! $request->has('sort_by')) {
            $preset = $request->query('sort_preset');
            if ($preset === 'tpa_asc') { $sortBy = 'tpa'; $sortDirection = 'asc'; }
            elseif ($preset === 'tpa_desc') { $sortBy = 'tpa'; $sortDirection = 'desc'; }
            elseif ($preset === 'fisik_asc') { $sortBy = 'fisik'; $sortDirection = 'asc'; }
            elseif ($preset === 'fisik_desc') { $sortBy = 'fisik'; $sortDirection = 'desc'; }
            elseif ($preset === 'wawancara_asc') { $sortBy = 'wawancara'; $sortDirection = 'asc'; }
            elseif ($preset === 'wawancara_desc') { $sortBy = 'wawancara'; $sortDirection = 'desc'; }
            elseif ($preset === 'mcu_asc') { $sortBy = 'mcu'; $sortDirection = 'asc'; }
            elseif ($preset === 'mcu_desc') { $sortBy = 'mcu'; $sortDirection = 'desc'; }
            elseif ($preset === 'name_asc') { $sortBy = 'name'; $sortDirection = 'asc'; }
            elseif ($preset === 'name_desc') { $sortBy = 'name'; $sortDirection = 'desc'; }
            elseif ($preset === 'number_asc') { $sortBy = 'number'; $sortDirection = 'asc'; }
            elseif ($preset === 'number_desc') { $sortBy = 'number'; $sortDirection = 'desc'; }
        }

        $currentSortPreset = match (true) {
            $sortBy === 'tpa' && $sortDirection === 'asc' => 'tpa_asc',
            $sortBy === 'tpa' && $sortDirection === 'desc' => 'tpa_desc',
            $sortBy === 'fisik' && $sortDirection === 'asc' => 'fisik_asc',
            $sortBy === 'fisik' && $sortDirection === 'desc' => 'fisik_desc',
            $sortBy === 'wawancara' && $sortDirection === 'asc' => 'wawancara_asc',
            $sortBy === 'wawancara' && $sortDirection === 'desc' => 'wawancara_desc',
            $sortBy === 'mcu' && $sortDirection === 'asc' => 'mcu_asc',
            $sortBy === 'mcu' && $sortDirection === 'desc' => 'mcu_desc',
            $sortBy === 'name' && $sortDirection === 'asc' => 'name_asc',
            $sortBy === 'name' && $sortDirection === 'desc' => 'name_desc',
            $sortBy === 'number' && $sortDirection === 'asc' => 'number_asc',
            $sortBy === 'number' && $sortDirection === 'desc' => 'number_desc',
            default => 'default',
        };

        if ($sortBy === 'tpa') {
            $tpaComp = $components->get('TPA');
            if ($tpaComp) {
                $hasScoreSub = "(SELECT CASE WHEN score IS NOT NULL OR raw_score IS NOT NULL THEN 0 ELSE 1 END FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$tpaComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $valSub = "(SELECT COALESCE(score, (raw_score / 45.0) * 100) FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$tpaComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $query->orderByRaw("COALESCE({$hasScoreSub}, 1) ASC")
                    ->orderByRaw("{$valSub} {$sortDirection}")
                    ->orderBy('full_name');
            }
        } elseif ($sortBy === 'fisik') {
            $fisikComp = $components->get('FISIK');
            if ($fisikComp) {
                $hasScoreSub = "(SELECT CASE WHEN score IS NOT NULL THEN 0 ELSE 1 END FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$fisikComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $valSub = "(SELECT score FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$fisikComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $query->orderByRaw("COALESCE({$hasScoreSub}, 1) ASC")
                    ->orderByRaw("{$valSub} {$sortDirection}")
                    ->orderBy('full_name');
            }
        } elseif ($sortBy === 'wawancara') {
            $hasScoreSub = "(SELECT CASE WHEN final_percentage IS NOT NULL OR actual_score IS NOT NULL THEN 0 ELSE 1 END FROM selection_interviews WHERE selection_interviews.applicant_id = applicants.id LIMIT 1)";
            $valSub = "(SELECT COALESCE(final_percentage, (actual_score / 30.0) * 100) FROM selection_interviews WHERE selection_interviews.applicant_id = applicants.id LIMIT 1)";
            $query->orderByRaw("COALESCE({$hasScoreSub}, 1) ASC")
                ->orderByRaw("{$valSub} {$sortDirection}")
                ->orderBy('full_name');
        } elseif ($sortBy === 'mcu') {
            $mcuComp = $components->get('MCU');
            if ($mcuComp) {
                $valSub = "(SELECT result_text FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$mcuComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $query->orderByRaw("COALESCE({$valSub}, 'ZZZ') {$sortDirection}")
                    ->orderBy('full_name');
            }
        } elseif ($sortBy === 'name') {
            $query->orderBy('full_name', $sortDirection);
        } elseif ($sortBy === 'number') {
            $query->orderByRaw("selection_sequence IS NULL, selection_sequence {$sortDirection}")
                ->orderBy('full_name');
        } else {
            $query->orderByRaw('selection_sequence is null, selection_sequence asc')
                ->orderBy('full_name');
        }

        $applicants = $query->paginate($this->perPage($request, 50))
            ->withQueryString();

        return view('admin.spmb.pleno.index', compact(
            'pmbYear',
            'waves',
            'selectedWaveId',
            'wave',
            'batches',
            'selectedBatchId',
            'section',
            'untested',
            'untestedCounts',
            'reasonFilter',
            'progress',
            'groups',
            'studyPrograms',
            'components',
            'applicants',
            'stats',
            'sortBy',
            'sortDirection',
            'currentSortPreset'
        ));
    }

    /**
     * Simpan pembaruan keputusan sidang pleno per baris peserta.
     * Tidak mengubah status publik camaba (hanya arsip internal SPMB).
     */
    public function update(Request $request, Selection $selection)
    {
        $validated = $request->validate([
            'pleno_status' => ['nullable', 'in:lolos,cadangan,tidak_lolos,reset'],
            'pleno_study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
            'pleno_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $status = ($validated['pleno_status'] ?? '') === 'reset' ? null : ($validated['pleno_status'] ?? null);

        if ($status && ! $this->hasTested($selection->applicant)) {
            $message = $selection->applicant->full_name . ' belum selesai tes seleksi, sehingga belum dapat diputuskan.';

            return $request->expectsJson() || $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : back()->withErrors($message);
        }

        $selection->recordPleno(
            $status,
            isset($validated['pleno_study_program_id']) ? (int) $validated['pleno_study_program_id'] : null,
            $validated['pleno_notes'] ?? null,
            $request->user('web')->name,
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Keputusan pleno peserta berhasil diperbarui.',
                'selection' => $selection->fresh()->load('plenoStudyProgram'),
            ]);
        }

        return back()->with('success', 'Keputusan pleno peserta berhasil diperbarui.');
    }

    /**
     * Simpan pembaruan keputusan sidang pleno secara massal (batch).
     */
    public function updateBatch(Request $request)
    {
        $validated = $request->validate([
            'decisions' => ['required', 'array'],
            'decisions.*.applicant_id' => ['required', 'integer', 'exists:applicants,id'],
            'decisions.*.pleno_status' => ['nullable', 'in:lolos,cadangan,tidak_lolos,reset,'],
            'decisions.*.pleno_study_program_id' => ['nullable'],
            'decisions.*.pleno_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user('web');
        $updatedCount = 0;

        // Peserta yang belum selesai tes tidak dapat diputuskan, termasuk bila ditandai tidak hadir
        // sementara halaman pleno ini masih terbuka.
        $progress = (new SelectionProgress())->forMany(Applicant::whereKey(array_column($validated['decisions'], 'applicant_id'))->get());
        $untested = 0;

        DB::transaction(function () use ($validated, $user, $progress, &$updatedCount, &$untested) {
            foreach ($validated['decisions'] as $item) {
                if (! ($progress[$item['applicant_id']]['tested'] ?? false)) {
                    $untested++;

                    continue;
                }

                $selection = Selection::firstOrCreate(['applicant_id' => $item['applicant_id']]);

                $rawStatus = $item['pleno_status'] ?? '';
                $status = ($rawStatus === 'reset' || empty($rawStatus)) ? null : (in_array($rawStatus, ['lolos', 'cadangan', 'tidak_lolos'], true) ? $rawStatus : null);
                $prodiId = ! empty($item['pleno_study_program_id']) ? (int) $item['pleno_study_program_id'] : null;
                $notes = isset($item['pleno_notes']) && trim($item['pleno_notes']) !== '' ? trim($item['pleno_notes']) : null;

                $selection->recordPleno($status, $prodiId, $notes, $user->name);

                $updatedCount++;
            }
        });

        // Simpan per baris (AJAX) perlu tahu bila keputusannya ditolak.
        if ($untested && ! $updatedCount && $request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'Peserta belum selesai tes seleksi.'], 422);
        }

        $response = back()->with('success', "Keputusan sidang pleno berhasil disimpan ({$updatedCount} peserta diperbarui).");

        return $untested
            ? $response->withErrors("{$untested} peserta tidak disimpan karena belum selesai tes seleksi.")
            : $response;
    }

    private function hasTested(Applicant $applicant): bool
    {
        return (new SelectionProgress())->forMany($applicant->newCollection([$applicant]))[$applicant->id]['tested'];
    }

    /**
     * Ekspor Rekap Nilai Keseluruhan ke berkas Excel (.xlsx) dengan struktur sheet Rekap Total.
     */
    public function export(Request $request): StreamedResponse
    {
        $selectedWaveId = $request->integer('admission_wave_id');
        $wave = AdmissionWave::with('pmbYear')->find($selectedWaveId) ?? AdmissionWave::first();

        $components = SelectionComponent::where('is_active', true)->orderBy('sort_order')->get()->keyBy('code');

        ['batches' => $batches, 'selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, $wave, preferNearest: false);
        $everyone = Applicant::testParticipants($wave?->id)
            ->when($selectedBatchId, fn ($q) => $q->where(fn ($w) => $w->where('selection_batch_id', $selectedBatchId)->orWhereNull('selection_batch_id')))
            ->with(['studyProgram', 'admissionWave', 'education', ...SelectionProgress::RELATIONS])
            ->orderByRaw('selection_sequence is null, selection_sequence asc')
            ->orderBy('full_name')
            ->get();
        $progress = (new SelectionProgress())->forMany($everyone);
        [$tested, $untested] = $everyone->partition(fn (Applicant $applicant) => $progress[$applicant->id]['tested']);

        $query = Applicant::query()
            ->whereKey($tested->modelKeys())
            ->with([
                'studyProgram',
                'secondStudyProgram',
                'classType',
                'selectionGroup',
                'education',
                'interview',
                'selection.plenoStudyProgram',
                'selection.scores.component',
            ]);

        if ($request->filled('selection_group_id')) {
            $query->where('selection_group_id', $request->selection_group_id);
        }

        if ($request->filled('study_program_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('study_program_id', $request->study_program_id)
                    ->orWhere('second_study_program_id', $request->study_program_id);
            });
        }

        if ($request->filled('pleno_status')) {
            $status = $request->pleno_status;
            if ($status === 'belum_diputuskan') {
                $query->where(function ($q) {
                    $q->whereDoesntHave('selection')
                        ->orWhereHas('selection', fn ($sq) => $sq->whereNull('pleno_status')->orWhere('pleno_status', ''));
                });
            } else {
                $query->whereHas('selection', fn ($sq) => $sq->where('pleno_status', $status));
            }
        }

        if ($request->filled('mcu_status')) {
            $mcuStatus = strtolower($request->mcu_status);
            $mcuComp = $components->get('MCU');
            if ($mcuComp) {
                $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $mcuComp->id)->whereRaw('LOWER(result_text) = ?', [$mcuStatus]));
            }
        }

        if ($request->filled('tpa_filter')) {
            $tpaComp = $components->get('TPA');
            if ($tpaComp) {
                if ($request->tpa_filter === 'below_20') {
                    $query->whereHas('selection.scores', function ($sq) use ($tpaComp) {
                        $sq->where('selection_component_id', $tpaComp->id)
                            ->where(function ($w) {
                                $w->where('score', '<', 20)
                                    ->orWhere(function ($rw) {
                                        $rw->whereNull('score')->whereNotNull('raw_score')->whereRaw('(raw_score / 45.0) * 100 < 20');
                                    });
                            });
                    });
                } elseif ($request->tpa_filter === 'above_20') {
                    $query->whereHas('selection.scores', function ($sq) use ($tpaComp) {
                        $sq->where('selection_component_id', $tpaComp->id)
                            ->where(function ($w) {
                                $w->where('score', '>=', 20)
                                    ->orWhere(function ($rw) {
                                        $rw->whereNull('score')->whereNotNull('raw_score')->whereRaw('(raw_score / 45.0) * 100 >= 20');
                                    });
                            });
                    });
                }
            }
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('full_name', 'like', "%{$keyword}%")
                    ->orWhere('selection_sequence', 'like', "%{$keyword}%")
                    ->orWhere('selection_number', 'like', "%{$keyword}%")
                    ->orWhere('registration_number', 'like', "%{$keyword}%")
                    ->orWhereHas('education', fn ($e) => $e->where('school_name', 'like', "%{$keyword}%"));
            });
        }

        $sortBy = $request->query('sort_by');
        $sortDirection = strtolower($request->query('sort_direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($request->filled('sort_preset') && ! $request->has('sort_by')) {
            $preset = $request->query('sort_preset');
            if ($preset === 'tpa_asc') { $sortBy = 'tpa'; $sortDirection = 'asc'; }
            elseif ($preset === 'tpa_desc') { $sortBy = 'tpa'; $sortDirection = 'desc'; }
            elseif ($preset === 'fisik_asc') { $sortBy = 'fisik'; $sortDirection = 'asc'; }
            elseif ($preset === 'fisik_desc') { $sortBy = 'fisik'; $sortDirection = 'desc'; }
            elseif ($preset === 'wawancara_asc') { $sortBy = 'wawancara'; $sortDirection = 'asc'; }
            elseif ($preset === 'wawancara_desc') { $sortBy = 'wawancara'; $sortDirection = 'desc'; }
            elseif ($preset === 'mcu_asc') { $sortBy = 'mcu'; $sortDirection = 'asc'; }
            elseif ($preset === 'mcu_desc') { $sortBy = 'mcu'; $sortDirection = 'desc'; }
            elseif ($preset === 'name_asc') { $sortBy = 'name'; $sortDirection = 'asc'; }
            elseif ($preset === 'name_desc') { $sortBy = 'name'; $sortDirection = 'desc'; }
            elseif ($preset === 'number_asc') { $sortBy = 'number'; $sortDirection = 'asc'; }
            elseif ($preset === 'number_desc') { $sortBy = 'number'; $sortDirection = 'desc'; }
        }

        if ($sortBy === 'tpa') {
            $tpaComp = $components->get('TPA');
            if ($tpaComp) {
                $hasScoreSub = "(SELECT CASE WHEN score IS NOT NULL OR raw_score IS NOT NULL THEN 0 ELSE 1 END FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$tpaComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $valSub = "(SELECT COALESCE(score, (raw_score / 45.0) * 100) FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$tpaComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $query->orderByRaw("COALESCE({$hasScoreSub}, 1) ASC")
                    ->orderByRaw("{$valSub} {$sortDirection}")
                    ->orderBy('full_name');
            }
        } elseif ($sortBy === 'fisik') {
            $fisikComp = $components->get('FISIK');
            if ($fisikComp) {
                $hasScoreSub = "(SELECT CASE WHEN score IS NOT NULL THEN 0 ELSE 1 END FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$fisikComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $valSub = "(SELECT score FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$fisikComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $query->orderByRaw("COALESCE({$hasScoreSub}, 1) ASC")
                    ->orderByRaw("{$valSub} {$sortDirection}")
                    ->orderBy('full_name');
            }
        } elseif ($sortBy === 'wawancara') {
            $hasScoreSub = "(SELECT CASE WHEN final_percentage IS NOT NULL OR actual_score IS NOT NULL THEN 0 ELSE 1 END FROM selection_interviews WHERE selection_interviews.applicant_id = applicants.id LIMIT 1)";
            $valSub = "(SELECT COALESCE(final_percentage, (actual_score / 30.0) * 100) FROM selection_interviews WHERE selection_interviews.applicant_id = applicants.id LIMIT 1)";
            $query->orderByRaw("COALESCE({$hasScoreSub}, 1) ASC")
                ->orderByRaw("{$valSub} {$sortDirection}")
                ->orderBy('full_name');
        } elseif ($sortBy === 'mcu') {
            $mcuComp = $components->get('MCU');
            if ($mcuComp) {
                $valSub = "(SELECT result_text FROM selection_scores JOIN selections ON selections.id = selection_scores.selection_id WHERE selection_scores.selection_component_id = {$mcuComp->id} AND selections.applicant_id = applicants.id LIMIT 1)";
                $query->orderByRaw("COALESCE({$valSub}, 'ZZZ') {$sortDirection}")
                    ->orderBy('full_name');
            }
        } elseif ($sortBy === 'name') {
            $query->orderBy('full_name', $sortDirection);
        } elseif ($sortBy === 'number') {
            $query->orderByRaw("selection_sequence IS NULL, selection_sequence {$sortDirection}")
                ->orderBy('full_name');
        } else {
            $query->orderByRaw('selection_sequence is null, selection_sequence asc')
                ->orderBy('full_name');
        }

        $applicants = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Total');

        // Judul Dokumen
        $sheet->setCellValue('A1', 'REKAPITULASI HASIL SELEKSI PMB - RAPAT PLENO KELULUSAN');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('003B82');

        $waveText = $wave ? "Gelombang {$wave->wave_number} ({$wave->name}) · Tahun PMB: " . ($wave->pmbYear?->name ?? 'PMB') : 'Semua Gelombang';
        $sheet->setCellValue('A2', "Politeknik Mitra Industri · {$waveText} · Status: Internal Sidang Pleno");
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('64748B');

        // Header Kolom Persis Susunan Baru:
        // [A] No | [B] No. Peserta | [C] Nama Lengkap | [D] Asal Sekolah | [E] Prodi | [F] Kelas | [G] TPA | [H] MCU | [I] FISIK | [J] WAWANCARA | [K] HASIL | [L] Catatan
        $headers = [
            'No',
            'No. Peserta',
            'Nama Lengkap',
            'Asal Sekolah',
            'Prodi',
            'Kelas',
            'TPA',
            'MCU',
            'FISIK',
            'WAWANCARA',
            'HASIL',
            'Catatan',
        ];

        $headerRow = 4;
        foreach ($headers as $idx => $headerText) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $cellCoord = $colLetter . $headerRow;
            $sheet->setCellValue($cellCoord, $headerText);

            $style = $sheet->getStyle($cellCoord);
            $style->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('FFFFFF');
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('003B82');
            $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $style->getAlignment()->setHorizontal(($idx === 0 || $idx === 1 || $idx === 4 || $idx === 5 || $idx >= 6 && $idx <= 10) ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_LEFT);
        }
        $sheet->getRowDimension($headerRow)->setRowHeight(28);

        $row = 5;
        foreach ($applicants as $idx => $app) {
            $selection = $app->selection;
            $scores = $selection?->scores ?? collect();

            $tpaScore = $scores->firstWhere('component.code', 'TPA');
            $mcuScore = $scores->firstWhere('component.code', 'MCU');
            $fisikScore = $scores->firstWhere('component.code', 'FISIK');
            $wawancaraScore = $scores->firstWhere('component.code', 'WAWANCARA');

            // Format Nilai TPA (angka saja)
            $tpaText = '-';
            $tpaNum = null;
            if ($tpaScore) {
                if ($tpaScore->score !== null) {
                    $tpaNum = round((float) $tpaScore->score, 2);
                    $tpaText = $tpaNum;
                } elseif ($tpaScore->raw_score !== null) {
                    $tpaNum = round(((float) $tpaScore->raw_score / 45) * 100, 2);
                    $tpaText = $tpaNum;
                }
            }

            // Format Hasil MCU
            $mcuText = $mcuScore?->result_text ?: '-';

            // Format Nilai Fisik (score saja)
            $fisikText = $fisikScore?->score !== null ? $fisikScore->score : ($fisikScore?->notes ?: '-');

            // Format Nilai Wawancara (skala 1-100)
            $wawancaraText = '-';
            if ($app->interview?->final_percentage !== null) {
                $wawancaraText = round((float) $app->interview->final_percentage, 2);
            } elseif ($wawancaraScore?->score !== null) {
                $wawancaraText = round((float) $wawancaraScore->score, 2);
            } elseif ($app->interview?->actual_score !== null) {
                $wawancaraText = round(((float) $app->interview->actual_score / 30) * 100, 2);
            }

            // Format Keputusan Hasil Pleno
            $hasilText = match ($selection?->pleno_status) {
                'lolos' => 'Lolos' . ($selection->plenoStudyProgram ? " ({$selection->plenoStudyProgram->code})" : ''),
                'cadangan' => 'Cadangan',
                'tidak_lolos' => 'Tidak Lolos',
                default => 'Belum Diputuskan',
            };

            // Format Catatan Gabungan
            $notesList = [];
            if ($selection?->pleno_notes) {
                $notesList[] = $selection->pleno_notes;
            }
            if ($mcuScore?->notes) {
                $notesList[] = "MCU: {$mcuScore->notes}";
            }
            if ($fisikScore?->notes && ! in_array($fisikScore->notes, $notesList, true)) {
                $notesList[] = "Fisik: {$fisikScore->notes}";
            }
            $catatanText = implode("\n", $notesList);

            // Prodi Pilihan
            $prodiText = $app->studyProgram?->code ?? '-';
            if ($app->secondStudyProgram) {
                $prodiText .= ' / ' . $app->secondStudyProgram->code;
            }

            $sheet->setCellValue('A' . $row, $idx + 1);
            $sheet->setCellValueExplicit('B' . $row, (string) ($app->selection_number ?: ($app->registration_number ?? '-')), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $row, strtoupper($app->full_name));
            $sheet->setCellValue('D' . $row, $app->education?->school_name ?: '-');
            $sheet->setCellValue('E' . $row, $prodiText);
            $sheet->setCellValue('F' . $row, $app->classType ? trim(str_ireplace('reguler', 'Reg', $app->classType->name)) : '-');
            $sheet->setCellValue('G' . $row, $tpaText);
            $sheet->setCellValue('H' . $row, $mcuText);
            $sheet->setCellValue('I' . $row, $fisikText);
            $sheet->setCellValue('J' . $row, $wawancaraText);
            $sheet->setCellValue('K' . $row, $hasilText);
            $sheet->setCellValue('L' . $row, $catatanText);

            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('E' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('I' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('J' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('K' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('L' . $row)->getAlignment()->setWrapText(true);

            // Jika TPA < 20, beri warna kuning mengotak di Excel
            if ($tpaNum !== null && $tpaNum < 20) {
                $sheet->getStyle('G' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF9C3');
                $sheet->getStyle('G' . $row)->getFont()->setBold(true)->getColor()->setRGB('854D0E');
            }

            // Styling Hasil Kolom K
            if ($selection?->pleno_status === 'lolos') {
                $sheet->getStyle('K' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCFCE7');
                $sheet->getStyle('K' . $row)->getFont()->setBold(true)->getColor()->setRGB('166534');
            } elseif ($selection?->pleno_status === 'cadangan') {
                $sheet->getStyle('K' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');
                $sheet->getStyle('K' . $row)->getFont()->setBold(true)->getColor()->setRGB('92400E');
            } elseif ($selection?->pleno_status === 'tidak_lolos') {
                $sheet->getStyle('K' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEE2E2');
                $sheet->getStyle('K' . $row)->getFont()->setBold(true)->getColor()->setRGB('991B1B');
            }

            $row++;
        }

        $lastRow = max(5, $row - 1);
        $totalCols = count($headers);
        $tableRange = 'A4:' . Coordinate::stringFromColumnIndex($totalCols) . $lastRow;
        $sheet->getStyle($tableRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        for ($c = 1; $c <= $totalCols; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        $this->writeUntestedSheet($spreadsheet, $untested, $progress);
        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'Rekap_Pleno_PMB_' . ($wave ? "Gel_{$wave->wave_number}" : 'Semua') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Sheet kedua: peserta yang belum tes beserta alasannya, untuk bahan jadwal susulan.
     */
    private function writeUntestedSheet(Spreadsheet $spreadsheet, iterable $untested, \Illuminate\Support\Collection $progress): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Belum Tes Seleksi');
        $sheet->fromArray(['No', 'No. Peserta', 'Nama Lengkap', 'Asal Sekolah', 'Prodi', 'No. HP', 'Batch', 'Keterangan', 'Tes yang Belum']);

        $row = 2;
        foreach ($untested as $applicant) {
            $status = $progress[$applicant->id];
            $values = [$row - 1, $applicant->selection_number ?? '-', $applicant->full_name, $applicant->education?->school_name ?? '-', $applicant->studyProgram?->code ?? '-',
                $applicant->phone ?? '-', $applicant->selectionBatch?->name ?? '-', SelectionProgress::REASONS[$status['reason']], implode(', ', $status['missing']) ?: 'Semua tes'];

            foreach ($values as $index => $value) {
                // Teks eksplisit: nomor peserta dan No. HP tidak boleh diubah menjadi angka atau rumus.
                $sheet->setCellValueExplicit(
                    Coordinate::stringFromColumnIndex($index + 1) . $row,
                    (string) $value,
                    $index === 0 ? \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC : \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                );
            }
            $row++;
        }

        $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('003B82');
        $sheet->getStyle('A1:I' . max(1, $row - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }
}
