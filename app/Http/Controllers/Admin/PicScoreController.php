<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\FiltersSelectionBatch;
use App\Http\Controllers\Controller;
use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\PmbYear;
use App\Models\Selection;
use App\Models\SelectionComponent;
use App\Models\SelectionGroup;
use App\Models\SelectionInterview;
use App\Models\SelectionSchedule;
use App\Models\SelectionScore;
use App\Services\PicScoreSpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PicScoreController extends Controller
{
    use FiltersSelectionBatch;

    /**
     * Halaman Hub / Pusat Pemilihan 4 Pos Tes PMB (TPA, MCU, FISIK, WAWANCARA).
     * Terbuka untuk Admin PMB dan Ketua SPMB (serta PIC dengan banyak penugasan).
     */
    public function hub(Request $request)
    {
        $selectedYearId = session('admin_pmb_year_id');
        $pmbYear = PmbYear::find($selectedYearId) ?? PmbYear::where('is_active', true)->first();

        $waves = $pmbYear
            ? AdmissionWave::where('pmb_year_id', $pmbYear->id)->orderBy('start_date')->orderBy('id')->get()
            : AdmissionWave::orderBy('start_date')->orderBy('id')->get();

        $selectedWaveId = $request->integer('admission_wave_id') ?: $waves->first()?->id;
        $wave = $waves->firstWhere('id', $selectedWaveId);

        ['batches' => $batches, 'selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, $wave);

        $user = $request->user('web');

        // Untuk PIC biasa (bukan Admin dan bukan Ketua SPMB)
        if (! $user->isAdmin() && ! $user->isSelectionChair()) {
            $assigned = $user->assignedComponentCodes($wave);
            if (count($assigned) === 1) {
                if ($assigned[0] === 'WAWANCARA') {
                    return redirect()->route('admin.pic.interview.index', array_filter(['admission_wave_id' => $selectedWaveId]));
                }

                return redirect()->route('admin.pic.index', array_filter([
                    'component' => $assigned[0],
                    'admission_wave_id' => $selectedWaveId,
                ]));
            }

            if (empty($assigned)) {
                return redirect()->route('admin.portal')->withErrors(['Anda belum memiliki penugasan PIC pada gelombang ini.']);
            }
        }

        // Base query pendaftar siap seleksi pada gelombang terpilih
        $baseQuery = Applicant::testParticipants($selectedWaveId, $selectedBatchId)->notAbsent();

        $totalApplicants = (clone $baseQuery)->count();
        $applicantIds = (clone $baseQuery)->pluck('id');

        // Komponen tes
        $allComponents = SelectionComponent::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $tpaComp = $allComponents->firstWhere('code', 'TPA');
        $mcuComp = $allComponents->firstWhere('code', 'MCU');
        $fisikComp = $allComponents->firstWhere('code', 'FISIK');
        $wawancaraComp = $allComponents->firstWhere('code', 'WAWANCARA');

        // Jadwal & PIC yang ditugaskan per komponen
        $schedules = $selectedWaveId
            ? SelectionSchedule::where('admission_wave_id', $selectedWaveId)
                ->when($selectedBatchId, fn ($query) => $query->where('selection_batch_id', $selectedBatchId))
                ->with('picUsers')->get()
            : collect();

        // 1. STATS TPA
        $tpaStats = [
            'total' => $totalApplicants,
            'scored' => 0,
            'unscored' => $totalApplicants,
            'avg' => 0,
            'lulus' => 0,
            'tidak_lulus' => 0,
            'pics' => [],
        ];
        if ($tpaComp && $totalApplicants > 0) {
            $tpaScores = SelectionScore::where('selection_component_id', $tpaComp->id)
                ->whereHas('selection', fn ($s) => $s->whereIn('applicant_id', $applicantIds))
                ->get();
            $scoredTpa = $tpaScores->filter(fn ($s) => $s->score !== null || $s->raw_score !== null);
            $tpaStats['scored'] = $scoredTpa->count();
            $tpaStats['unscored'] = max(0, $totalApplicants - $tpaStats['scored']);
            $tpaStats['avg'] = $tpaStats['scored'] > 0 ? round($scoredTpa->avg(fn ($s) => $s->score ?? $s->raw_score), 1) : 0;
            $tpaStats['lulus'] = $tpaScores->filter(fn ($s) => ($s->status ?? '') === 'lulus' || (strcasecmp($s->result_text ?? '', 'LULUS') === 0))->count();
            $tpaStats['tidak_lulus'] = $tpaScores->filter(fn ($s) => ($s->status ?? '') === 'tidak_lulus' || (strcasecmp($s->result_text ?? '', 'TIDAK LULUS') === 0))->count();
        }
        $tpaSched = $schedules->firstWhere('selection_component_id', $tpaComp?->id);
        $tpaStats['pics'] = $tpaSched?->picUsers->pluck('name')->all() ?? [];

        // 2. STATS MCU
        $mcuStats = [
            'total' => $totalApplicants,
            'scored' => 0,
            'unscored' => $totalApplicants,
            'fit' => 0,
            'fit_with_notes' => 0,
            'unfit' => 0,
            'pics' => [],
        ];
        if ($mcuComp && $totalApplicants > 0) {
            $mcuScores = SelectionScore::where('selection_component_id', $mcuComp->id)
                ->whereHas('selection', fn ($s) => $s->whereIn('applicant_id', $applicantIds))
                ->get();
            $mcuStats['fit'] = $mcuScores->filter(fn ($s) => strcasecmp($s->result_text ?? '', 'Fit') === 0)->count();
            $mcuStats['fit_with_notes'] = $mcuScores->filter(fn ($s) => strcasecmp($s->result_text ?? '', 'Fit with notes') === 0)->count();
            $mcuStats['unfit'] = $mcuScores->filter(fn ($s) => strcasecmp($s->result_text ?? '', 'Unfit') === 0)->count();
            $mcuStats['scored'] = $mcuStats['fit'] + $mcuStats['fit_with_notes'] + $mcuStats['unfit'];
            $mcuStats['unscored'] = max(0, $totalApplicants - $mcuStats['scored']);
        }
        $mcuSched = $schedules->firstWhere('selection_component_id', $mcuComp?->id);
        $mcuStats['pics'] = $mcuSched?->picUsers->pluck('name')->all() ?? [];

        // 3. STATS FISIK
        $fisikStats = [
            'total' => $totalApplicants,
            'scored' => 0,
            'unscored' => $totalApplicants,
            'avg_score' => 0,
            'avg_laps' => 0,
            'pics' => [],
        ];
        if ($fisikComp && $totalApplicants > 0) {
            $fisikScores = SelectionScore::where('selection_component_id', $fisikComp->id)
                ->whereHas('selection', fn ($s) => $s->whereIn('applicant_id', $applicantIds))
                ->get();
            $scoredFisik = $fisikScores->filter(fn ($s) => $s->score !== null || $s->laps !== null);
            $fisikStats['scored'] = $scoredFisik->count();
            $fisikStats['unscored'] = max(0, $totalApplicants - $fisikStats['scored']);
            $fisikStats['avg_score'] = $fisikStats['scored'] > 0 ? round($scoredFisik->whereNotNull('score')->avg('score'), 1) : 0;
            $fisikStats['avg_laps'] = $scoredFisik->whereNotNull('laps')->count() > 0 ? round($scoredFisik->whereNotNull('laps')->avg('laps'), 1) : 0;
        }
        $fisikSched = $schedules->firstWhere('selection_component_id', $fisikComp?->id);
        $fisikStats['pics'] = $fisikSched?->picUsers->pluck('name')->all() ?? [];

        // 4. STATS WAWANCARA
        $wawancaraStats = [
            'total' => $totalApplicants,
            'completed' => 0,
            'in_progress' => 0,
            'waiting' => $totalApplicants,
            'pics' => [],
        ];
        if ($totalApplicants > 0) {
            $interviews = SelectionInterview::whereIn('applicant_id', $applicantIds)->get();
            $wawancaraStats['completed'] = $interviews->where('status', 'completed')->count();
            $wawancaraStats['in_progress'] = $interviews->where('status', 'in_progress')->count();
            $wawancaraStats['waiting'] = max(0, $totalApplicants - $wawancaraStats['completed'] - $wawancaraStats['in_progress']);
        }
        $wawancaraSched = $schedules->firstWhere('selection_component_id', $wawancaraComp?->id);
        $wawancaraStats['pics'] = $wawancaraSched?->picUsers->pluck('name')->all() ?? [];

        return view('admin.pic.hub', [
            'pmbYear' => $pmbYear,
            'waves' => $waves,
            'selectedWaveId' => $selectedWaveId,
            'wave' => $wave,
            'batches' => $batches,
            'selectedBatchId' => $selectedBatchId,
            'totalApplicants' => $totalApplicants,
            'tpaComp' => $tpaComp,
            'mcuComp' => $mcuComp,
            'fisikComp' => $fisikComp,
            'wawancaraComp' => $wawancaraComp,
            'tpaStats' => $tpaStats,
            'mcuStats' => $mcuStats,
            'fisikStats' => $fisikStats,
            'wawancaraStats' => $wawancaraStats,
        ]);
    }

    /**
     * Halaman input nilai tes seleksi untuk PIC SPMB.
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

        ['batches' => $batches, 'selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, $wave);
        $groups = $this->batchGroups($selectedWaveId, $selectedBatchId);

        $user = $request->user('web');
        $assigned = $user->assignedComponentCodes();

        // Jika PIC khusus ditugaskan di Wawancara saja, langsung arahkan ke pos Wawancara
        if (! $user->isAdmin() && ! $user->isSelectionChair() && in_array('WAWANCARA', $assigned, true) && empty(array_diff($assigned, ['WAWANCARA']))) {
            return redirect()->route('admin.pic.interview.index', array_filter(['admission_wave_id' => $selectedWaveId]));
        }

        // Ambil komponen tes yang diizinkan untuk user ini
        $components = SelectionComponent::where('is_active', true)
            ->when(! $user->isAdmin() && ! $user->isSelectionChair(), function ($q) use ($assigned) {
                $q->whereIn('code', $assigned);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Tentukan komponen tes aktif yang sedang dinilai
        $activeComponent = null;
        if ($request->filled('component_id')) {
            $activeComponent = $components->firstWhere('id', $request->integer('component_id'));
        } elseif ($request->filled('component')) {
            $activeComponent = $components->firstWhere('code', strtoupper($request->component));
        }

        if (! $activeComponent && $components->isNotEmpty()) {
            $activeComponent = $components->firstWhere('code', '!=', 'WAWANCARA') ?? $components->first();
        }

        // Jika komponen yang dipilih adalah WAWANCARA, arahkan ke modul Wawancara khusus
        if ($activeComponent && $activeComponent->code === 'WAWANCARA') {
            return redirect()->route('admin.pic.interview.index', array_filter([
                'admission_wave_id' => $selectedWaveId,
            ]));
        }

        // Base query pendaftar yang siap seleksi pada gelombang terpilih
        $baseQuery = Applicant::testParticipants($selectedWaveId, $selectedBatchId)->notAbsent();

        // Hitung statistik untuk gelombang dan komponen aktif
        $allWaveApplicantIds = (clone $baseQuery)->pluck('id');
        $totalCount = $allWaveApplicantIds->count();

        $stats = [
            'total' => $totalCount,
            'scored' => 0,
            'unscored' => $totalCount,
            'avg_score' => 0,
            // Spesifik TPA
            'lulus' => 0,
            'tidak_lulus' => 0,
            // Spesifik Fisik
            'avg_laps' => 0,
            // Spesifik MCU
            'fit' => 0,
            'fit_with_notes' => 0,
            'unfit' => 0,
        ];

        if ($activeComponent && $totalCount > 0) {
            $scores = SelectionScore::query()
                ->where('selection_component_id', $activeComponent->id)
                ->whereHas('selection', fn ($s) => $s->whereIn('applicant_id', $allWaveApplicantIds))
                ->get();

            if ($activeComponent->code === 'MCU') {
                $stats['fit'] = $scores->filter(fn ($s) => strcasecmp($s->result_text ?? '', 'Fit') === 0)->count();
                $stats['fit_with_notes'] = $scores->filter(fn ($s) => strcasecmp($s->result_text ?? '', 'Fit with notes') === 0)->count();
                $stats['unfit'] = $scores->filter(fn ($s) => strcasecmp($s->result_text ?? '', 'Unfit') === 0)->count();
                $stats['scored'] = $stats['fit'] + $stats['fit_with_notes'] + $stats['unfit'];
                $stats['unscored'] = max(0, $totalCount - $stats['scored']);
            } elseif ($activeComponent->code === 'TPA') {
                $scoredCollection = $scores->filter(fn ($s) => $s->score !== null || $s->raw_score !== null);
                $stats['scored'] = $scoredCollection->count();
                $stats['unscored'] = max(0, $totalCount - $stats['scored']);
                $stats['avg_score'] = $stats['scored'] > 0 ? round((float) $scoredCollection->whereNotNull('score')->avg('score'), 1) : 0;
                $stats['lulus'] = $scores->filter(fn ($s) => (float) $s->score > 20 || strcasecmp($s->result_text ?? '', 'LULUS') === 0)->count();
                $stats['tidak_lulus'] = $scores->filter(fn ($s) => $s->score !== null && (float) $s->score <= 20)->count();
            } elseif ($activeComponent->code === 'FISIK') {
                $scoredCollection = $scores->filter(fn ($s) => $s->score !== null || $s->laps !== null);
                $stats['scored'] = $scoredCollection->count();
                $stats['unscored'] = max(0, $totalCount - $stats['scored']);
                $stats['avg_score'] = $scoredCollection->whereNotNull('score')->count() > 0 ? round((float) $scoredCollection->whereNotNull('score')->avg('score'), 1) : 0;
                $stats['avg_laps'] = $scoredCollection->whereNotNull('laps')->count() > 0 ? round((float) $scoredCollection->whereNotNull('laps')->avg('laps'), 1) : 0;
            } else {
                $scoredCollection = $scores->filter(fn ($s) => $s->score !== null);
                $stats['scored'] = $scoredCollection->count();
                $stats['unscored'] = max(0, $totalCount - $stats['scored']);
                $stats['avg_score'] = $stats['scored'] > 0 ? round((float) $scoredCollection->avg('score'), 1) : 0;
            }
        }

        // Query daftar peserta
        $query = (clone $baseQuery)->with([
            'studyProgram',
            'secondStudyProgram',
            'selectionGroup',
            'education',
            'selection.scores',
        ]);

        if ($request->filled('selection_group_id')) {
            $query->where('selection_group_id', $request->selection_group_id);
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

        // Filter status penilaian
        $scoreFilter = $request->get('score_status', 'all');
        if ($activeComponent) {
            if ($activeComponent->code === 'MCU') {
                if ($scoreFilter === 'fit') {
                    $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->whereRaw('LOWER(result_text) = ?', ['fit']));
                } elseif ($scoreFilter === 'fit_with_notes') {
                    $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->whereRaw('LOWER(result_text) = ?', ['fit with notes']));
                } elseif ($scoreFilter === 'unfit') {
                    $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->whereRaw('LOWER(result_text) = ?', ['unfit']));
                } elseif ($scoreFilter === 'scored') {
                    $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->whereNotNull('result_text'));
                } elseif ($scoreFilter === 'unscored') {
                    $query->where(function ($sub) use ($activeComponent) {
                        $sub->whereDoesntHave('selection')
                            ->orWhereDoesntHave('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->whereNotNull('result_text'));
                    });
                }
            } elseif ($activeComponent->code === 'TPA') {
                if ($scoreFilter === 'lulus') {
                    $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->where('score', '>', 20));
                } elseif ($scoreFilter === 'tidak_lulus') {
                    $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->where('score', '<=', 20));
                } elseif ($scoreFilter === 'scored') {
                    $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->where(fn ($q2) => $q2->whereNotNull('score')->orWhereNotNull('raw_score')));
                } elseif ($scoreFilter === 'unscored') {
                    $query->where(function ($sub) use ($activeComponent) {
                        $sub->whereDoesntHave('selection')
                            ->orWhereDoesntHave('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->where(fn ($q2) => $q2->whereNotNull('score')->orWhereNotNull('raw_score')));
                    });
                }
            } else {
                if ($scoreFilter === 'scored') {
                    $query->whereHas('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->where(fn ($q2) => $q2->whereNotNull('score')->orWhereNotNull('laps')));
                } elseif ($scoreFilter === 'unscored') {
                    $query->where(function ($sub) use ($activeComponent) {
                        $sub->whereDoesntHave('selection')
                            ->orWhereDoesntHave('selection.scores', fn ($sq) => $sq->where('selection_component_id', $activeComponent->id)->where(fn ($q2) => $q2->whereNotNull('score')->orWhereNotNull('laps')));
                    });
                }
            }
        }

        $applicants = $query->orderByRaw('selection_sequence is null, selection_sequence asc')
            ->orderBy('full_name')
            ->paginate($this->perPage($request, 50))
            ->withQueryString();

        return view('admin.pic.index', compact(
            'pmbYear',
            'waves',
            'selectedWaveId',
            'wave',
            'batches',
            'selectedBatchId',
            'groups',
            'components',
            'activeComponent',
            'applicants',
            'stats',
            'scoreFilter'
        ));
    }

    /**
     * Menyimpan nilai seleksi secara massal atau per baris.
     */
    public function updateScores(Request $request)
    {
        $validated = $request->validate([
            'active_component_id' => ['nullable', 'integer'],
            'scores' => ['required', 'array'],
        ]);

        $user = $request->user('web');
        $assigned = $user->assignedComponentCodes();

        $allowedComponents = SelectionComponent::where('is_active', true)
            ->when(! $user->isAdmin() && ! $user->isSelectionChair(), function ($q) use ($assigned) {
                $q->whereIn('code', $assigned);
            })
            ->get()
            ->keyBy('id');

        $activeComponentId = $request->integer('active_component_id');
        if ($activeComponentId && ! isset($allowedComponents[$activeComponentId])) {
            abort(403, 'Anda tidak memiliki hak akses untuk menilai komponen tes ini.');
        }

        $activeComponent = $activeComponentId ? $allowedComponents[$activeComponentId] : null;
        $updatedCount = 0;

        DB::transaction(function () use ($validated, $allowedComponents, $activeComponent, &$updatedCount) {
            foreach ($validated['scores'] as $applicantId => $scoreInput) {
                $applicant = Applicant::find($applicantId);
                if (! $applicant) {
                    continue;
                }

                $selection = Selection::firstOrCreate(['applicant_id' => $applicant->id]);
                $hasChanged = false;

                // Mode 1: Komponen aktif spesifik (TPA, FISIK, MCU)
                if ($activeComponent) {
                    $cmpId = $activeComponent->id;

                    if ($activeComponent->code === 'MCU') {
                        // MCU: result_text (Fit / Fit with notes / Unfit), notes
                        $resultText = null;
                        $notes = null;

                        if (is_array($scoreInput)) {
                            $resultText = isset($scoreInput['result_text']) && trim((string) $scoreInput['result_text']) !== '' ? trim((string) $scoreInput['result_text']) : null;
                            $notes = isset($scoreInput['notes']) && trim((string) $scoreInput['notes']) !== '' ? trim((string) $scoreInput['notes']) : null;
                        } elseif (is_string($scoreInput) && in_array(strtolower(trim($scoreInput)), ['fit', 'fit with notes', 'unfit'])) {
                            $resultText = trim($scoreInput);
                        }

                        if ($resultText !== null || $notes !== null) {
                            $selection->scores()->updateOrCreate(
                                ['selection_component_id' => $cmpId],
                                [
                                    'result_text' => $resultText,
                                    'notes' => $notes,
                                    'score' => null, // MCU tidak memakai nilai angka
                                ]
                            );
                            $hasChanged = true;
                        } else {
                            if ($selection->scores()->where('selection_component_id', $cmpId)->delete()) {
                                $hasChanged = true;
                            }
                        }
                    } elseif ($activeComponent->code === 'TPA') {
                        // TPA: Skor Aktual (0-45), Skor Akhir (0-100), Keterangan (LULUS / TIDAK LULUS)
                        $rawScore = null;
                        $finalScore = null;

                        if (is_array($scoreInput)) {
                            if (isset($scoreInput['raw_score']) && trim((string) $scoreInput['raw_score']) !== '') {
                                $rawScore = max(0, min(45, (float) $scoreInput['raw_score']));
                                $finalScore = round(($rawScore / 45) * 100, 2);
                            } elseif (isset($scoreInput['score']) && trim((string) $scoreInput['score']) !== '') {
                                $finalScore = max(0, min(100, (float) $scoreInput['score']));
                                $rawScore = round(($finalScore / 100) * 45, 2);
                            }
                        } elseif ($scoreInput !== null && trim((string) $scoreInput) !== '') {
                            // Support scalar
                            $val = (float) $scoreInput;
                            if ($val <= 45 && ! is_array($scoreInput)) {
                                $rawScore = $val;
                                $finalScore = round(($val / 45) * 100, 2);
                            } else {
                                $finalScore = $val;
                                $rawScore = round(($val / 100) * 45, 2);
                            }
                        }

                        if ($finalScore !== null) {
                            $resultText = $finalScore > 20 ? 'LULUS' : 'TIDAK LULUS';
                            $selection->scores()->updateOrCreate(
                                ['selection_component_id' => $cmpId],
                                [
                                    'raw_score' => $rawScore,
                                    'score' => $finalScore,
                                    'result_text' => $resultText,
                                ]
                            );
                            $hasChanged = true;
                        } else {
                            if ($selection->scores()->where('selection_component_id', $cmpId)->delete()) {
                                $hasChanged = true;
                            }
                        }
                    } elseif ($activeComponent->code === 'FISIK') {
                        // FISIK: Score (0-100), Putaran (laps), Lebih Jarak (extra_distance), Keterangan (notes)
                        $scoreVal = null;
                        $lapsVal = null;
                        $extraDistance = null;
                        $notes = null;

                        if (is_array($scoreInput)) {
                            $scoreVal = isset($scoreInput['score']) && trim((string) $scoreInput['score']) !== '' ? (float) $scoreInput['score'] : null;
                            $lapsVal = isset($scoreInput['laps']) && trim((string) $scoreInput['laps']) !== '' ? (float) $scoreInput['laps'] : null;
                            $extraDistance = isset($scoreInput['extra_distance']) && trim((string) $scoreInput['extra_distance']) !== '' ? trim((string) $scoreInput['extra_distance']) : null;
                            $notes = isset($scoreInput['notes']) && trim((string) $scoreInput['notes']) !== '' ? trim((string) $scoreInput['notes']) : null;
                        } elseif ($scoreInput !== null && trim((string) $scoreInput) !== '') {
                            $scoreVal = (float) $scoreInput;
                        }

                        if ($scoreVal !== null || $lapsVal !== null || $extraDistance !== null || $notes !== null) {
                            $selection->scores()->updateOrCreate(
                                ['selection_component_id' => $cmpId],
                                [
                                    'score' => $scoreVal,
                                    'laps' => $lapsVal,
                                    'extra_distance' => $extraDistance,
                                    'notes' => $notes,
                                ]
                            );
                            $hasChanged = true;
                        } else {
                            if ($selection->scores()->where('selection_component_id', $cmpId)->delete()) {
                                $hasChanged = true;
                            }
                        }
                    } else {
                        // Komponen lain: score numerik biasa
                        $scoreVal = is_array($scoreInput) ? ($scoreInput['score'] ?? null) : $scoreInput;
                        if ($scoreVal !== null && trim((string) $scoreVal) !== '') {
                            $numeric = (float) $scoreVal;
                            $selection->scores()->updateOrCreate(
                                ['selection_component_id' => $cmpId],
                                ['score' => $numeric]
                            );
                            $hasChanged = true;
                        } else {
                            if ($selection->scores()->where('selection_component_id', $cmpId)->delete()) {
                                $hasChanged = true;
                            }
                        }
                    }
                } else {
                    // Fallback multi-komponen: scores[$appId][$cmpId]
                    if (is_array($scoreInput)) {
                        foreach ($scoreInput as $cId => $val) {
                            $cId = (int) $cId;
                            if (! isset($allowedComponents[$cId])) {
                                continue;
                            }
                            if ($val === null || trim((string) $val) === '') {
                                $selection->scores()->where('selection_component_id', $cId)->delete();
                                $hasChanged = true;
                            } else {
                                $selection->scores()->updateOrCreate(
                                    ['selection_component_id' => $cId],
                                    ['score' => (float) $val]
                                );
                                $hasChanged = true;
                            }
                        }
                    }
                }

                // Hitung ulang nilai akhir tertimbang
                $scoresWithComponent = $selection->scores()->with('component')->get();
                $selection->update([
                    'final_score' => Selection::weightedScore($scoresWithComponent),
                ]);

                if ($hasChanged) {
                    $updatedCount++;
                }
            }
        });

        $componentName = $activeComponent ? $activeComponent->name : 'seleksi';

        return back()->with('success', "Nilai {$componentName} berhasil disimpan ({$updatedCount} data diperbarui).");
    }

    /**
     * Download template Excel untuk komponen tes aktif.
     */
    public function downloadTemplate(Request $request, PicScoreSpreadsheetService $service)
    {
        $request->validate([
            'component_id' => ['required', 'integer', 'exists:selection_components,id'],
            'admission_wave_id' => ['nullable', 'integer', 'exists:admission_waves,id'],
            'selection_group_id' => ['nullable', 'integer', 'exists:selection_groups,id'],
        ]);

        $user = $request->user('web');
        $component = SelectionComponent::findOrFail($request->integer('component_id'));

        if (! $user->isAdmin() && ! $user->isSelectionChair() && ! $user->isPicFor($component->code)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh template komponen ini.');
        }

        $wave = $request->filled('admission_wave_id') ? AdmissionWave::find($request->integer('admission_wave_id')) : null;
        $group = $request->filled('selection_group_id') ? SelectionGroup::find($request->integer('selection_group_id')) : null;

        ['selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, $wave);

        return $service->downloadTemplate($component, $wave, $group, $selectedBatchId);
    }

    /**
     * Upload berkas Excel dan tampilkan halaman pratinjau (preview) data nilai.
     */
    public function previewImport(Request $request, PicScoreSpreadsheetService $service)
    {
        $request->validate([
            'component_id' => ['required', 'integer', 'exists:selection_components,id'],
            'admission_wave_id' => ['required', 'integer', 'exists:admission_waves,id'],
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx / .xls) terlebih dahulu.',
            'file.mimes' => 'Format berkas harus berupa Excel (.xlsx atau .xls).',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $user = $request->user('web');
        $component = SelectionComponent::findOrFail($request->integer('component_id'));

        if (! $user->isAdmin() && ! $user->isSelectionChair() && ! $user->isPicFor($component->code)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengimpor nilai komponen ini.');
        }

        $wave = AdmissionWave::with('pmbYear')->findOrFail($request->integer('admission_wave_id'));
        $file = $request->file('file');

        try {
            $preview = $service->previewUpload($file, $component, $wave->id);
        } catch (\Throwable $e) {
            return back()->withErrors(['Gagal membaca file Excel: ' . $e->getMessage()]);
        }

        return view('admin.pic.import-preview', [
            'component' => $component,
            'wave' => $wave,
            'fileName' => $file->getClientOriginalName(),
            'preview' => $preview,
        ]);
    }

    /**
     * Konfirmasi dan simpan data nilai yang telah dipratinjau ke database.
     */
    public function confirmImport(Request $request, PicScoreSpreadsheetService $service)
    {
        $request->validate([
            'component_id' => ['required', 'integer', 'exists:selection_components,id'],
            'admission_wave_id' => ['required', 'integer', 'exists:admission_waves,id'],
            'verified_rows' => ['required', 'string'],
        ]);

        $user = $request->user('web');
        $component = SelectionComponent::findOrFail($request->integer('component_id'));

        if (! $user->isAdmin() && ! $user->isSelectionChair() && ! $user->isPicFor($component->code)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengimpor nilai komponen ini.');
        }

        $rawRows = json_decode($request->input('verified_rows'), true);
        if (! is_array($rawRows) || empty($rawRows)) {
            return redirect()->route('admin.pic.index', [
                'component_id' => $component->id,
                'admission_wave_id' => $request->admission_wave_id,
            ])->withErrors(['Tidak ada data yang valid untuk diimpor.']);
        }

        // Filter hanya baris yang valid
        $validRows = array_filter($rawRows, fn ($r) => ! empty($r['is_valid']) && ! empty($r['applicant_id']));

        if (empty($validRows)) {
            return redirect()->route('admin.pic.index', [
                'component_id' => $component->id,
                'admission_wave_id' => $request->admission_wave_id,
            ])->withErrors(['Tidak ada baris yang valid untuk disimpan ke database.']);
        }

        $importedCount = $service->importVerifiedRows($validRows, $component);

        return redirect()->route('admin.pic.index', [
            'component_id' => $component->id,
            'admission_wave_id' => $request->admission_wave_id,
        ])->with('success', "Import berhasil! {$importedCount} data nilai {$component->name} telah tersimpan ke sistem.");
    }
}
