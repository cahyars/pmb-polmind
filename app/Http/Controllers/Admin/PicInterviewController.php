<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\FiltersSelectionBatch;
use App\Http\Controllers\Controller;
use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\PmbYear;
use App\Models\SelectionGroup;
use App\Models\SelectionInterview;
use App\Models\StudyProgram;
use App\Services\InterviewScoreSpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PicInterviewController extends Controller
{
    use FiltersSelectionBatch;

    /**
     * Dashboard Antrean Bersama & Live Monitoring Tes Wawancara (09.00 - 12.00 WIB).
     */
    public function index(Request $request)
    {
        $user = $request->user('web');
        if (! $user->isPicFor('WAWANCARA')) {
            return redirect()->route('admin.pic.index')
                ->with('error', 'Anda tidak ditugaskan sebagai PIC Tes Wawancara.');
        }

        $selectedYearId = session('admin_pmb_year_id');
        $pmbYear = PmbYear::find($selectedYearId) ?? PmbYear::where('is_active', true)->first();

        $waves = $pmbYear
            ? AdmissionWave::where('pmb_year_id', $pmbYear->id)->orderBy('start_date')->orderBy('id')->get()
            : AdmissionWave::orderBy('start_date')->orderBy('id')->get();

        $selectedWaveId = $request->integer('admission_wave_id') ?: $waves->first()?->id;
        $wave = $waves->firstWhere('id', $selectedWaveId);

        ['batches' => $batches, 'selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, $wave);
        $groups = $this->batchGroups($selectedWaveId, $selectedBatchId);

        // Base query seluruh peserta siap tes seleksi pada gelombang ini
        $baseQuery = Applicant::testParticipants($selectedWaveId, $selectedBatchId)->notAbsent();

        // Hitung Metrik Live Monitoring
        $allWaveApplicantIds = (clone $baseQuery)->pluck('id');
        $interviews = SelectionInterview::whereIn('applicant_id', $allWaveApplicantIds)->get()->keyBy('applicant_id');

        $totalCount = $allWaveApplicantIds->count();
        $inProgressInterviews = $interviews->where('status', 'in_progress');
        $completedCount = $interviews->where('status', 'completed')->count();
        $inProgressCount = $inProgressInterviews->count();
        $waitingCount = max(0, $totalCount - $completedCount - $inProgressCount);

        // Peserta yang sedang aktif di Ruang 1 dan Ruang 2
        $room1ActiveInterview = $inProgressInterviews->firstWhere('room_number', 1);
        $room2ActiveInterview = $inProgressInterviews->firstWhere('room_number', 2);

        $room1Applicant = $room1ActiveInterview ? Applicant::with('studyProgram')->find($room1ActiveInterview->applicant_id) : null;
        $room2Applicant = $room2ActiveInterview ? Applicant::with('studyProgram')->find($room2ActiveInterview->applicant_id) : null;

        // Query daftar peserta sesuai filter halaman
        $query = (clone $baseQuery)->with([
            'studyProgram',
            'secondStudyProgram',
            'selectionGroup',
            'interview.interviewerDosen',
            'interview.recommendedStudyProgram',
        ]);

        if ($request->filled('selection_group_id')) {
            $query->where('selection_group_id', $request->selection_group_id);
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('full_name', 'like', "%{$keyword}%")
                    ->orWhere('selection_sequence', 'like', "%{$keyword}%")
                    ->orWhere('registration_number', 'like', "%{$keyword}%")
                    ->orWhereHas('education', fn ($e) => $e->where('school_name', 'like', "%{$keyword}%"));
            });
        }

        // Filter status wawancara
        $statusFilter = $request->get('status', 'all');
        if ($statusFilter === 'waiting') {
            $query->whereDoesntHave('interview', fn ($i) => $i->whereIn('status', ['in_progress', 'completed']));
        } elseif ($statusFilter === 'in_progress') {
            $query->whereHas('interview', fn ($i) => $i->where('status', 'in_progress'));
        } elseif ($statusFilter === 'completed') {
            $query->whereHas('interview', fn ($i) => $i->where('status', 'completed'));
        }

        if ($request->filled('room_number')) {
            $query->whereHas('interview', fn ($i) => $i->where('room_number', $request->integer('room_number')));
        }

        // Urutan: peserta yang sedang diuji di paling atas, lalu urut nomor seleksi / antrean
        $applicants = $query->orderByRaw('selection_sequence is null, selection_sequence asc')
            ->orderBy('full_name')
            ->paginate($this->perPage($request, 25))
            ->withQueryString();

        // Peserta berikutnya dalam antrean menunggu
        $nextWaitingApplicant = (clone $baseQuery)
            ->whereDoesntHave('interview', fn ($i) => $i->whereIn('status', ['in_progress', 'completed']))
            ->orderByRaw('selection_sequence is null, selection_sequence asc')
            ->orderBy('full_name')
            ->first();

        // Ruangan aktif pengguna saat ini (disimpan di session scoped per akun user)
        $userRoomKey = 'pic_interview_room_' . ($user?->id ?? 'guest');
        if ($request->has('my_room')) {
            $currentRoom = $request->integer('my_room');
            session([
                'pic_interview_room' => $currentRoom,
                $userRoomKey => $currentRoom,
            ]);
        } else {
            $currentRoom = (int) session($userRoomKey, session('pic_interview_room', 1));
        }

        return view('admin.pic.wawancara.index', compact(
            'pmbYear',
            'waves',
            'selectedWaveId',
            'wave',
            'batches',
            'selectedBatchId',
            'groups',
            'applicants',
            'nextWaitingApplicant',
            'totalCount',
            'waitingCount',
            'inProgressCount',
            'completedCount',
            'room1Applicant',
            'room1ActiveInterview',
            'room2Applicant',
            'room2ActiveInterview',
            'currentRoom',
            'statusFilter'
        ));
    }

    /**
     * Panggil peserta dan mulai sesi wawancara di Ruang 1 atau Ruang 2.
     */
    public function start(Request $request, Applicant $applicant)
    {
        if (! $request->user('web')->isPicFor('WAWANCARA')) {
            abort(403, 'Anda tidak ditugaskan sebagai PIC Tes Wawancara.');
        }

        $validated = $request->validate([
            'room_number' => ['required', 'integer', 'in:1,2'],
        ]);

        $room = (int) $validated['room_number'];
        $user = $request->user('web');
        $userRoomKey = 'pic_interview_room_' . ($user?->id ?? 'guest');
        session([
            'pic_interview_room' => $room,
            $userRoomKey => $room,
        ]);

        $interview = SelectionInterview::firstOrNew(['applicant_id' => $applicant->id]);

        // Cek jika peserta sedang diuji di ruangan lain
        if ($interview->exists && $interview->status === 'in_progress' && $interview->room_number !== $room) {
            return back()->with('error', "Peserta {$applicant->full_name} saat ini sedang diwawancarai di Ruang {$interview->room_number} oleh {$interview->interviewer_dosen_name}.");
        }

        $interview->room_number = $room;
        $interview->status = 'in_progress';
        $interview->interviewer_dosen_id = $user->id;
        $interview->interviewer_dosen_name = $user->name;
        $interview->started_at = $interview->started_at ?? now();
        $interview->save();

        return redirect()->route('admin.pic.interview.sheet', [$applicant, 'room' => $room])
            ->with('success', "Memulai sesi wawancara {$applicant->full_name} di Ruang {$room}.");
    }

    /**
     * Lembar Notulensi Live Dosen & Form Input Nilai HR.
     */
    public function sheet(Request $request, Applicant $applicant)
    {
        if (! $request->user('web')->isPicFor('WAWANCARA')) {
            abort(403, 'Anda tidak ditugaskan sebagai PIC Tes Wawancara.');
        }

        $applicant->load([
            'studyProgram',
            'secondStudyProgram',
            'selectionGroup',
            'education',
            'admissionWave',
            'interview.interviewerDosen',
            'interview.recommendedStudyProgram',
        ]);

        $studyPrograms = StudyProgram::where('is_active', true)->orderBy('code')->get();

        $interview = $applicant->interview ?? new SelectionInterview([
            'applicant_id' => $applicant->id,
            'room_number' => $request->integer('room', 1),
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $currentRoom = $interview->room_number ?: $request->integer('room', 1);

        return view('admin.pic.wawancara.sheet', compact(
            'applicant',
            'interview',
            'studyPrograms',
            'currentRoom'
        ));
    }

    /**
     * Simpan notulensi dan/atau nilai fisik HR industri.
     */
    public function update(Request $request, Applicant $applicant)
    {
        if (! $request->user('web')->isPicFor('WAWANCARA')) {
            abort(403, 'Anda tidak ditugaskan sebagai PIC Tes Wawancara.');
        }

        $validated = $request->validate([
            'room_number' => ['required', 'integer', 'in:1,2'],
            'action' => ['required', 'string', 'in:save,complete'],

            // Notulensi
            'career_interest' => ['nullable', 'string', 'in:dalam_negeri,luar_negeri,wirausaha'],
            'recommended_study_program_id' => ['nullable', 'exists:study_programs,id'],
            'introduction_notes' => ['nullable', 'string'],
            'strengths_notes' => ['nullable', 'string'],
            'weaknesses_notes' => ['nullable', 'string'],
            'failure_notes' => ['nullable', 'string'],
            'project_notes' => ['nullable', 'string'],
            'industry_notes' => ['nullable', 'string'],
            'general_notes' => ['nullable', 'string'],

            // Penilaian Lembar Fisik HR
            'interviewer_1_name' => ['nullable', 'string', 'max:100'],
            'interviewer_1_score' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'interviewer_2_name' => ['nullable', 'string', 'max:100'],
            'interviewer_2_score' => ['nullable', 'numeric', 'min:0', 'max:30'],

            // Detail 6 pilar per interviewer (opsional)
            'scores_detail' => ['nullable', 'array'],
        ]);

        $interview = SelectionInterview::firstOrNew(['applicant_id' => $applicant->id]);

        $interview->room_number = (int) $validated['room_number'];
        $interview->career_interest = $validated['career_interest'] ?? null;
        $interview->recommended_study_program_id = $validated['recommended_study_program_id'] ?? null;

        $interview->introduction_notes = $validated['introduction_notes'] ?? null;
        $interview->strengths_notes = $validated['strengths_notes'] ?? null;
        $interview->weaknesses_notes = $validated['weaknesses_notes'] ?? null;
        $interview->failure_notes = $validated['failure_notes'] ?? null;
        $interview->project_notes = $validated['project_notes'] ?? null;
        $interview->industry_notes = $validated['industry_notes'] ?? null;
        $interview->general_notes = $validated['general_notes'] ?? null;

        if ($request->has('interviewer_1_name')) {
            $interview->interviewer_1_name = $validated['interviewer_1_name'] ?? null;
        }
        if ($request->has('interviewer_1_score')) {
            $interview->interviewer_1_score = $validated['interviewer_1_score'] !== null ? (float) $validated['interviewer_1_score'] : null;
        }
        if ($request->has('interviewer_2_name')) {
            $interview->interviewer_2_name = $validated['interviewer_2_name'] ?? null;
        }
        if ($request->has('interviewer_2_score')) {
            $interview->interviewer_2_score = $validated['interviewer_2_score'] !== null ? (float) $validated['interviewer_2_score'] : null;
        }

        if (! empty($validated['scores_detail'])) {
            $interview->interviewer_scores_detail = $validated['scores_detail'];
        }

        // Kalkulasi skor aktual & konversi skala 100
        $interview->calculateScores();

        $user = $request->user('web');
        if (! $interview->interviewer_dosen_id) {
            $interview->interviewer_dosen_id = $user->id;
            $interview->interviewer_dosen_name = $user->name;
        }

        if ($validated['action'] === 'complete') {
            $interview->status = 'completed';
            $interview->finished_at = now();
        } else {
            $interview->status = 'in_progress';
            $interview->started_at = $interview->started_at ?? now();
        }

        $interview->save();

        // Otomatis sinkronisasi ke tabel selection_scores (komponen WAWANCARA)
        $interview->syncToSelectionScore();

        if ($validated['action'] === 'complete') {
            return redirect()->route('admin.pic.interview.index', [
                'admission_wave_id' => $applicant->admission_wave_id,
                'selection_group_id' => $applicant->selection_group_id,
                'my_room' => $interview->room_number,
            ])->with('success', "Sesi wawancara {$applicant->full_name} selesai dan berhasil disimpan.");
        }

        return back()->with('success', 'Draf notulensi wawancara berhasil disimpan.');
    }

    /**
     * Halaman Khusus Input Nilai Lembar Fisik HR Industri (A3) setelah sesi tes wawancara selesai.
     */
    public function hrScores(Request $request)
    {
        $user = $request->user('web');
        if (! $user->isPicFor('WAWANCARA')) {
            return redirect()->route('admin.pic.index')
                ->with('error', 'Anda tidak ditugaskan sebagai PIC Tes Wawancara.');
        }

        $selectedYearId = session('admin_pmb_year_id');
        $pmbYear = PmbYear::find($selectedYearId) ?? PmbYear::where('is_active', true)->first();

        $waves = $pmbYear
            ? AdmissionWave::where('pmb_year_id', $pmbYear->id)->orderBy('start_date')->orderBy('id')->get()
            : AdmissionWave::orderBy('start_date')->orderBy('id')->get();

        $selectedWaveId = $request->integer('admission_wave_id') ?: $waves->first()?->id;
        $wave = $waves->firstWhere('id', $selectedWaveId);

        ['batches' => $batches, 'selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, $wave);
        $groups = $this->batchGroups($selectedWaveId, $selectedBatchId);

        $baseQuery = Applicant::testParticipants($selectedWaveId, $selectedBatchId)->notAbsent();

        // Statistik Nilai HR
        $allWaveApplicantIds = (clone $baseQuery)->pluck('id');
        $interviews = SelectionInterview::whereIn('applicant_id', $allWaveApplicantIds)->get()->keyBy('applicant_id');

        $totalCount = $allWaveApplicantIds->count();
        $scoredCount = $interviews->filter(fn ($i) => $i->interviewer_1_score !== null || $i->interviewer_2_score !== null)->count();
        $unscoredCount = max(0, $totalCount - $scoredCount);
        $completedInterviewCount = $interviews->where('status', 'completed')->count();

        // Rata-rata nilai HR yang sudah masuk
        $avgScore = $scoredCount > 0
            ? round((float) $interviews->whereNotNull('final_percentage')->avg('final_percentage'), 1)
            : 0;

        // Query untuk tabel input nilai HR
        $query = (clone $baseQuery)->with([
            'studyProgram',
            'secondStudyProgram',
            'selectionGroup',
            'education',
            'interview.interviewerDosen',
            'interview.recommendedStudyProgram',
        ]);

        if ($request->filled('selection_group_id')) {
            $query->where('selection_group_id', $request->selection_group_id);
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('full_name', 'like', "%{$keyword}%")
                    ->orWhere('selection_sequence', 'like', "%{$keyword}%")
                    ->orWhere('registration_number', 'like', "%{$keyword}%")
                    ->orWhereHas('education', fn ($e) => $e->where('school_name', 'like', "%{$keyword}%"));
            });
        }

        // Filter status input nilai HR
        $scoreFilter = $request->get('score_status', 'all');
        if ($scoreFilter === 'scored') {
            $query->whereHas('interview', fn ($i) => $i->whereNotNull('interviewer_1_score')->orWhereNotNull('interviewer_2_score'));
        } elseif ($scoreFilter === 'unscored') {
            $query->where(function ($q) {
                $q->whereDoesntHave('interview')
                    ->orWhereHas('interview', fn ($i) => $i->whereNull('interviewer_1_score')->whereNull('interviewer_2_score'));
            });
        }

        $applicants = $query->orderByRaw('selection_sequence is null, selection_sequence asc')
            ->orderBy('full_name')
            ->paginate($this->perPage($request, 50))
            ->withQueryString();

        return view('admin.pic.wawancara.nilai-hr', compact(
            'pmbYear',
            'waves',
            'selectedWaveId',
            'wave',
            'batches',
            'selectedBatchId',
            'groups',
            'applicants',
            'totalCount',
            'scoredCount',
            'unscoredCount',
            'completedInterviewCount',
            'avgScore',
            'scoreFilter'
        ));
    }

    /**
     * Simpan nilai fisik HR industri secara massal dari lembar A3.
     */
    public function updateHrScores(Request $request)
    {
        $user = $request->user('web');
        if (! $user->isPicFor('WAWANCARA')) {
            abort(403, 'Anda tidak ditugaskan sebagai PIC Tes Wawancara.');
        }

        $validated = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*.interviewer_1_score' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'scores.*.interviewer_2_score' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'scores.*.interviewer_1_name' => ['nullable', 'string', 'max:100'],
            'scores.*.interviewer_2_name' => ['nullable', 'string', 'max:100'],
        ]);

        $updatedCount = 0;

        DB::transaction(function () use ($validated, &$updatedCount) {
            foreach ($validated['scores'] as $applicantId => $data) {
                $applicant = Applicant::find($applicantId);
                if (! $applicant) {
                    continue;
                }

                $hr1Score = isset($data['interviewer_1_score']) && $data['interviewer_1_score'] !== '' && $data['interviewer_1_score'] !== null ? (float) $data['interviewer_1_score'] : null;
                $hr2Score = isset($data['interviewer_2_score']) && $data['interviewer_2_score'] !== '' && $data['interviewer_2_score'] !== null ? (float) $data['interviewer_2_score'] : null;

                $interview = SelectionInterview::firstOrNew(['applicant_id' => $applicant->id]);

                // Update data interviewer HR
                if (array_key_exists('interviewer_1_name', $data)) {
                    $interview->interviewer_1_name = trim((string) $data['interviewer_1_name']) !== '' ? trim((string) $data['interviewer_1_name']) : null;
                }
                $interview->interviewer_1_score = $hr1Score;

                if (array_key_exists('interviewer_2_name', $data)) {
                    $interview->interviewer_2_name = trim((string) $data['interviewer_2_name']) !== '' ? trim((string) $data['interviewer_2_name']) : null;
                }
                $interview->interviewer_2_score = $hr2Score;

                // Hitung rata-rata dan konversi 100
                $interview->calculateScores();
                $interview->save();

                // Sinkron otomatis ke selection_scores (komponen WAWANCARA)
                $interview->syncToSelectionScore();

                $updatedCount++;
            }
        });

        return back()->with('success', "Nilai lembar fisik HR Industri ({$updatedCount} peserta) berhasil disimpan dan disinkronkan ke nilai seleksi.");
    }

    /**
     * Template Excel nilai HR, berisi peserta gelombang (dan kelompok) yang dipilih.
     */
    public function hrTemplate(Request $request, InterviewScoreSpreadsheetService $service)
    {
        $this->authorizeInterviewer($request);

        $request->validate([
            'admission_wave_id' => ['required', 'integer'],
            'selection_group_id' => ['nullable', 'integer'],
        ]);

        $wave = AdmissionWave::findOrFail($request->integer('admission_wave_id'));
        $group = $request->filled('selection_group_id')
            ? SelectionGroup::where('admission_wave_id', $wave->id)->findOrFail($request->integer('selection_group_id'))
            : null;

        ['selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, $wave);

        return $service->downloadTemplate($wave, $group, $selectedBatchId);
    }

    /**
     * Baca file Excel nilai HR dan tampilkan pratinjau; belum ada yang disimpan.
     */
    public function previewHrImport(Request $request, InterviewScoreSpreadsheetService $service)
    {
        $this->authorizeInterviewer($request);

        $request->validate([
            'admission_wave_id' => ['required', 'integer'],
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx / .xls) terlebih dahulu.',
            'file.mimes' => 'Format berkas harus berupa Excel (.xlsx atau .xls).',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $wave = AdmissionWave::findOrFail($request->integer('admission_wave_id'));
        $file = $request->file('file');

        try {
            $preview = $service->preview($file->getRealPath(), $wave);
        } catch (\RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors('File Excel tidak dapat dibaca. Simpan ulang sebagai .xlsx lalu coba lagi.');
        }

        return view('admin.pic.wawancara.import-hr', [
            'wave' => $wave,
            'fileName' => $file->getClientOriginalName(),
            'preview' => $preview,
        ]);
    }

    /**
     * Simpan nilai HR dari pratinjau. Isinya divalidasi ulang karena dikirim lewat form.
     */
    public function confirmHrImport(Request $request, InterviewScoreSpreadsheetService $service)
    {
        $this->authorizeInterviewer($request);

        $request->validate([
            'admission_wave_id' => ['required', 'integer'],
            'rows' => ['required', 'json'],
        ]);

        $wave = AdmissionWave::findOrFail($request->integer('admission_wave_id'));
        $backToScores = redirect()->route('admin.pic.interview.hr-scores', ['admission_wave_id' => $wave->id]);

        $validator = validator(['rows' => json_decode($request->input('rows'), true)], [
            'rows' => ['required', 'array', 'max:1000'],
            'rows.*.id' => ['required', 'integer', 'distinct'],
            'rows.*.hr1' => ['present', 'nullable', 'numeric', 'min:0', 'max:' . InterviewScoreSpreadsheetService::MAX_SCORE],
            'rows.*.hr2' => ['present', 'nullable', 'numeric', 'min:0', 'max:' . InterviewScoreSpreadsheetService::MAX_SCORE],
        ]);

        if ($validator->fails()) {
            return $backToScores->withErrors('Data import tidak valid. Unggah ulang file Excel-nya.');
        }

        $saved = $service->import($validator->validated()['rows'], $wave);

        return $backToScores->with('success', "Import berhasil. Nilai HR {$saved} peserta tersimpan dan masuk ke nilai seleksi.");
    }

    private function authorizeInterviewer(Request $request): void
    {
        abort_unless($request->user('web')->isPicFor('WAWANCARA'), 403, 'Anda tidak ditugaskan sebagai PIC Tes Wawancara.');
    }

    /**
     * Kembalikan status peserta ke antrean menunggu (jika salah panggil / dibatalkan).
     */
    public function reset(Request $request, Applicant $applicant)
    {
        $this->authorizeInterviewer($request);

        $interview = $applicant->interview;
        if ($interview) {
            $interview->update([
                'status' => 'waiting',
                'room_number' => null,
            ]);
        }

        return back()->with('success', "Status peserta {$applicant->full_name} telah dikembalikan ke antrean menunggu.");
    }

    /**
     * Endpoint JSON untuk live polling status antrean tanpa perlu full refresh.
     */
    public function poll(Request $request)
    {
        $selectedWaveId = $request->integer('admission_wave_id');
        ['selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, AdmissionWave::find($selectedWaveId));

        $baseQuery = Applicant::testParticipants($selectedWaveId, $selectedBatchId)->notAbsent();

        $applicantIds = (clone $baseQuery)->pluck('id');
        $interviews = SelectionInterview::whereIn('applicant_id', $applicantIds)->get();

        $total = $applicantIds->count();
        $inProgress = $interviews->where('status', 'in_progress');
        $completed = $interviews->where('status', 'completed')->count();
        $inProgressCount = $inProgress->count();
        $waiting = max(0, $total - $completed - $inProgressCount);

        $room1 = $inProgress->firstWhere('room_number', 1);
        $room2 = $inProgress->firstWhere('room_number', 2);

        $room1Data = null;
        if ($room1) {
            $app1 = Applicant::find($room1->applicant_id);
            $room1Data = [
                'name' => $app1?->full_name,
                'number' => $app1?->selection_number,
                'dosen' => $room1->interviewer_dosen_name,
                'duration_minutes' => $room1->started_at ? $room1->started_at->diffInMinutes(now()) : 0,
            ];
        }

        $room2Data = null;
        if ($room2) {
            $app2 = Applicant::find($room2->applicant_id);
            $room2Data = [
                'name' => $app2?->full_name,
                'number' => $app2?->selection_number,
                'dosen' => $room2->interviewer_dosen_name,
                'duration_minutes' => $room2->started_at ? $room2->started_at->diffInMinutes(now()) : 0,
            ];
        }

        return response()->json([
            'total' => $total,
            'waiting' => $waiting,
            'in_progress' => $inProgressCount,
            'completed' => $completed,
            'room_1' => $room1Data,
            'room_2' => $room2Data,
        ]);
    }

    /**
     * Cetak Lembar Penilaian Fisik A3 untuk dipegang 4 HR Industri.
     */
    public function printA3(Request $request)
    {
        $selectedWaveId = $request->integer('admission_wave_id');
        $wave = AdmissionWave::findOrFail($selectedWaveId);

        ['batches' => $batches, 'selectedBatchId' => $selectedBatchId] = $this->pickBatch($request, $wave);

        $query = Applicant::testParticipants($wave->id, $selectedBatchId)
            ->notAbsent()
            ->with(['studyProgram', 'selectionGroup', 'education']);

        if ($request->filled('selection_group_id')) {
            $query->where('selection_group_id', $request->selection_group_id);
        }

        $applicants = $query->orderByRaw('selection_sequence is null, selection_sequence asc')
            ->orderBy('full_name')
            ->get();

        $group = $request->filled('selection_group_id')
            ? SelectionGroup::find($request->selection_group_id)
            : null;

        return view('admin.pic.wawancara.cetak-a3', compact('wave', 'applicants', 'group') + ['batch' => $batches->firstWhere('id', $selectedBatchId)]);
    }
}
