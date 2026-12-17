<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AchievementLevel;
use App\Models\Applicant;
use App\Models\FeeComponent;
use App\Models\Selection;
use App\Models\SelectionComponent;
use App\Models\SelectionScore;
use App\Models\StudyProgram;
use App\Services\ReRegistrationInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SelectionController extends Controller
{
    // Keputusan yang dapat dipilih admin => status seleksi camaba.
    private const DECISIONS = [
        'diterima_1' => 'diterima',
        'diterima_2' => 'diterima',
        'cadangan' => 'cadangan',
        'ditolak' => 'ditolak',
    ];

    /** Keputusan rapat pleno => status seleksi camaba. */
    private const PLENO_DECISIONS = [
        'lolos' => 'diterima',
        'cadangan' => 'cadangan',
        'tidak_lolos' => 'ditolak',
    ];

    private const NOT_READY_MESSAGE = 'Camaba belum siap diseleksi. Pastikan pembayaran pendaftaran sudah valid.';

    public function index(Request $request)
    {
        $readySelection = Applicant::where('payment_status', 'valid')->count();

        $acceptedApplicants = Applicant::where('selection_status', 'diterima')->count();
        $reserveApplicants = Applicant::where('selection_status', 'cadangan')->count();
        $rejectedApplicants = Applicant::where('selection_status', 'ditolak')->count();

        $studyPrograms = StudyProgram::where('is_active', true)
            ->orderBy('code')
            ->get();

        $applicants = Applicant::query()
            ->with([
                'admissionWave',
                'studyProgram',
                'secondStudyProgram',
                'acceptedStudyProgram',
                'classType',
                'education',
                'selection.plenoStudyProgram',
                'reRegistrationInvoice',
            ])
            ->when($request->filled('keyword'), function ($query) use ($request) {
                $keyword = $request->keyword;

                $query->where(function ($q) use ($keyword) {
                    $q->where('registration_number', 'like', "%{$keyword}%")
                        ->orWhere('full_name', 'like', "%{$keyword}%")
                        ->orWhere('nik', 'like', "%{$keyword}%")
                        ->orWhere('phone', 'like', "%{$keyword}%")
                        ->orWhereHas('education', function ($educationQuery) use ($keyword) {
                            $educationQuery->where('school_name', 'like', "%{$keyword}%")
                                ->orWhere('school_npsn', 'like', "%{$keyword}%");
                        });
                });
            })
            ->when($request->filled('study_program'), function ($query) use ($request) {
                $query->where('study_program_id', $request->study_program);
            })
            ->when($request->filled('registration_path'), function ($query) use ($request) {
                $query->where('registration_path', $request->registration_path);
            })
            ->when($request->filled('ready_status'), function ($query) use ($request) {
                if ($request->ready_status === 'ready') {
                    $query->where('payment_status', 'valid');
                }

                if ($request->ready_status === 'not_ready') {
                    $query->where('payment_status', '!=', 'valid');
                }
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('selection_status', $request->status);
            })
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $achievementLevels = AchievementLevel::where('is_active', true)->orderBy('sort_order')->get();
        $spiWithoutLevel = FeeComponent::with(['pathAmounts', 'waveAmounts'])
            ->where('code', FeeComponent::SPI_CODE)
            ->where('is_active', true)
            ->first()
            ?->amountFor('prestasi');

        return view('admin.selections.index', compact(
            'readySelection',
            'acceptedApplicants',
            'reserveApplicants',
            'rejectedApplicants',
            'studyPrograms',
            'applicants',
            'achievementLevels',
            'spiWithoutLevel'
        ));
    }

    public function show(string $registrationNumber)
    {
        $applicant = Applicant::where('registration_number', $registrationNumber)
            ->with([
                'studyProgram',
                'secondStudyProgram',
                'acceptedStudyProgram',
                'classType',
                'admissionWave',
                'education',
                'photoDocument',
                'selection.scores',
                'reRegistrationInvoice',
                'achievementLevel',
            ])
            ->firstOrFail();

        $components = $this->componentsFor($applicant);
        $scores = $applicant->selection?->scores->pluck('score', 'selection_component_id') ?? collect();

        // Pilihan kategori prestasi (jalur Prestasi) beserta SPI bila tanpa kategori.
        $achievementLevels = $applicant->registration_path === 'prestasi'
            ? AchievementLevel::ordered()->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $applicant->achievement_level_id))->get()
            : collect();
        $spiWithoutLevel = FeeComponent::with(['pathAmounts', 'waveAmounts'])
            ->where('code', FeeComponent::SPI_CODE)
            ->where('is_active', true)
            ->first()
            ?->amountFor($applicant->registration_path, $applicant->admission_wave_id);

        return view('admin.selections.show', compact('applicant', 'components', 'scores', 'achievementLevels', 'spiWithoutLevel'));
    }

    public function saveScores(Request $request, Applicant $applicant)
    {
        if (! $this->isReady($applicant)) {
            return back()->withErrors(self::NOT_READY_MESSAGE);
        }

        $components = $this->componentsFor($applicant);
        $scores = $this->validateScores($request, $components);

        DB::transaction(fn () => $this->storeScores($applicant, $components, $scores));

        return back()->with('success', 'Nilai seleksi berhasil disimpan.');
    }

    public function decide(Request $request, Applicant $applicant)
    {
        // Camaba jalur Prestasi yang diterima wajib diberi kategori prestasi (atau "tanpa kategori").
        $needsAchievementLevel = $applicant->registration_path === 'prestasi'
            && (self::DECISIONS[$request->input('decision')] ?? null) === 'diterima';

        $validated = $request->validate([
            'decision' => ['required', Rule::in(array_keys(self::DECISIONS))],
            'note' => [Rule::requiredIf($request->input('decision') === 'ditolak'), 'nullable', 'string', 'max:1000'],
            'achievement_level' => [
                Rule::requiredIf($needsAchievementLevel),
                'nullable',
                Rule::in(['none', ...AchievementLevel::where('is_active', true)->pluck('id')->map(fn ($id) => (string) $id), (string) $applicant->achievement_level_id]),
            ],
        ], [
            'decision.required' => 'Pilih keputusan seleksi terlebih dahulu.',
            'note.required' => 'Catatan wajib diisi jika camaba ditolak.',
            'achievement_level.required' => 'Pilih kategori prestasi untuk menentukan nominal SPI camaba jalur Prestasi.',
            'achievement_level.in' => 'Kategori prestasi tidak valid.',
        ]);

        $decision = $validated['decision'];
        $status = self::DECISIONS[$decision];
        $achievementLevelId = $needsAchievementLevel && $validated['achievement_level'] !== 'none'
            ? (int) $validated['achievement_level']
            : null;

        $acceptedProgramId = match ($decision) {
            'diterima_1' => $applicant->study_program_id,
            'diterima_2' => $applicant->second_study_program_id,
            default => null,
        };

        if ($decision === 'diterima_2' && ! $acceptedProgramId) {
            return back()->withErrors('Camaba tidak memiliki pilihan prodi kedua.');
        }

        if ($message = $this->guardSelectionDecision($applicant, $status, $acceptedProgramId)) {
            return back()->withErrors($message);
        }

        if ($achievementLevelId !== $applicant->achievement_level_id && ReRegistrationInvoice::isLocked($applicant->reRegistrationInvoice)) {
            return back()->withErrors('Kategori prestasi tidak dapat diubah karena camaba sudah melakukan pembayaran daftar ulang.');
        }

        $components = $this->componentsFor($applicant);
        $hasScores = $request->has('scores');
        $scores = $hasScores ? $this->validateScores($request, $components) : [];

        DB::transaction(function () use ($applicant, $components, $scores, $hasScores, $status, $acceptedProgramId, $achievementLevelId, $validated) {
            $selection = Selection::firstOrCreate(['applicant_id' => $applicant->id]);

            if ($hasScores) {
                $selection = $this->storeScores($applicant, $components, $scores);
            }

            $selection->update([
                'status' => $status,
                'note' => $validated['note'] ?? null,
                'decided_at' => now(),
                'decided_by_name' => $this->actorName(),
            ]);

            $applicant->update([
                'selection_status' => $status,
                'accepted_study_program_id' => $acceptedProgramId,
                'achievement_level_id' => $achievementLevelId,
                // Daftar ulang yang sudah dibayar tidak dimulai ulang saat keputusan disimpan lagi.
                ...(ReRegistrationInvoice::isLocked($applicant->reRegistrationInvoice) ? [] : [
                    're_registration_status' => 'belum_daftar_ulang',
                    'sync_status' => 'belum_siap',
                ]),
            ]);

            if ($status === 'diterima') {
                ReRegistrationInvoice::create($applicant);
            } else {
                ReRegistrationInvoice::cancel($applicant);
            }
        });

        return back()->with('success', match ($decision) {
            'diterima_1', 'diterima_2' => 'Camaba diterima di pilihan ' . substr($decision, -1) . ' ('
                . StudyProgram::whereKey($acceptedProgramId)->value('code') . ') dan invoice daftar ulang dibuat.',
            'cadangan' => 'Camaba berhasil ditandai sebagai cadangan.',
            default => 'Camaba berhasil ditolak.',
        });
    }

    /**
     * Terapkan keputusan rapat pleno ke status seleksi camaba.
     *
     * Hanya keputusan pleno yang belum pernah diterapkan, atau yang diubah setelah keputusan terakhir
     * disimpan, yang diproses. Keputusan manual di Penetapan Hasil karena itu tidak tertimpa.
     */
    public function syncFromPleno(Request $request)
    {
        $syncedCount = 0;
        $lockedCount = 0;
        $keptCount = 0;
        $needsLevel = [];

        $applicants = Applicant::query()
            ->where('payment_status', 'valid')
            ->whereHas('selection', fn ($q) => $q->whereIn('pleno_status', array_keys(self::PLENO_DECISIONS)))
            ->with(['selection', 'reRegistrationInvoice'])
            ->get();

        DB::transaction(function () use ($applicants, &$syncedCount, &$lockedCount, &$keptCount, &$needsLevel) {
            foreach ($applicants as $applicant) {
                $selection = $applicant->selection;
                $status = self::PLENO_DECISIONS[$selection->pleno_status];
                $accepted = $status === 'diterima';
                $programId = $accepted ? ($selection->pleno_study_program_id ?: $applicant->study_program_id) : null;

                // Sudah sesuai hasil pleno: jangan sentuh invoice dan skema cicilannya.
                if ($applicant->selection_status === $status && (int) $applicant->accepted_study_program_id === (int) $programId) {
                    continue;
                }

                if (! $selection->hasPendingPlenoDecision()) {
                    $keptCount++;

                    continue;
                }

                // Jangan ubah jika camaba sudah bayar daftar ulang atau sudah punya NIM.
                if (ReRegistrationInvoice::isLocked($applicant->reRegistrationInvoice) || filled($applicant->nim)) {
                    $lockedCount++;

                    continue;
                }

                // Nominal SPI jalur Prestasi mengikuti kategori, yang harus dipilih manual.
                if ($accepted && $applicant->registration_path === 'prestasi' && ! $applicant->achievement_level_id) {
                    $needsLevel[] = $applicant->full_name;

                    continue;
                }

                $selection->update([
                    'status' => $status,
                    // Catatan ini tampil ke camaba; catatan pleno bersifat internal dan tidak pernah disalin ke sini.
                    'note' => $selection->note ?: ($status === 'ditolak' ? 'Tidak lolos seleksi.' : null),
                    'decided_at' => now(),
                    'decided_by_name' => $this->actorName(),
                ]);

                $applicant->update([
                    'selection_status' => $status,
                    'accepted_study_program_id' => $programId,
                    're_registration_status' => 'belum_daftar_ulang',
                    'sync_status' => 'belum_siap',
                ]);

                if ($accepted) {
                    ReRegistrationInvoice::create($applicant);
                } else {
                    ReRegistrationInvoice::cancel($applicant);
                }

                $syncedCount++;
            }
        });

        $notes = array_filter([
            $keptCount ? "{$keptCount} peserta tetap memakai keputusan manual." : null,
            $lockedCount ? "{$lockedCount} peserta dilewati karena sudah ada pembayaran daftar ulang atau NIM." : null,
        ]);

        $response = back()->with('success', trim(($syncedCount
            ? "Berhasil menyinkronkan {$syncedCount} keputusan seleksi sesuai hasil rapat pleno."
            : 'Tidak ada keputusan rapat pleno baru yang perlu disinkronkan.') . ' ' . implode(' ', $notes)));

        if ($needsLevel) {
            $names = implode(', ', array_slice($needsLevel, 0, 5)) . (count($needsLevel) > 5 ? ', dan ' . (count($needsLevel) - 5) . ' lainnya' : '');
            $response->withErrors(count($needsLevel) . " peserta jalur Prestasi belum disinkronkan karena kategori prestasinya belum dipilih: {$names}. Tetapkan lewat tombol Proses agar nominal SPI-nya benar.");
        }

        return $response;
    }

    private function isReady(Applicant $applicant): bool
    {
        return $applicant->payment_status === 'valid';
    }

    private function guardSelectionDecision(Applicant $applicant, string $targetStatus, $acceptedProgramId): ?string
    {
        $applicant->loadMissing('reRegistrationInvoice');

        if (! $this->isReady($applicant)) {
            return self::NOT_READY_MESSAGE;
        }

        $reRegistrationInvoice = $applicant->reRegistrationInvoice;

        $hasReRegistrationActivity = filled($applicant->nim) || ReRegistrationInvoice::isLocked($reRegistrationInvoice);

        if ($hasReRegistrationActivity && $targetStatus !== 'diterima') {
            return 'Status seleksi tidak dapat diubah karena camaba sudah memiliki aktivitas pembayaran daftar ulang.';
        }

        if (
            $hasReRegistrationActivity
            && $applicant->selection_status === 'diterima'
            && (int) $applicant->enrolled_study_program?->id !== (int) $acceptedProgramId
        ) {
            return 'Prodi tempat camaba diterima tidak dapat diubah karena camaba sudah melakukan pembayaran daftar ulang atau memiliki NIM.';
        }

        return null;
    }

    /**
     * Komponen tes aktif, ditambah komponen nonaktif yang sudah terlanjur dinilai untuk camaba ini.
     */
    private function componentsFor(Applicant $applicant): Collection
    {
        $scoredIds = SelectionScore::whereHas('selection', fn ($query) => $query->where('applicant_id', $applicant->id))
            ->pluck('selection_component_id');

        return SelectionComponent::where('is_active', true)
            ->orWhereIn('id', $scoredIds)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, string|null> nilai per id komponen
     */
    private function validateScores(Request $request, Collection $components): array
    {
        $rules = ['scores' => ['nullable', 'array']];
        $attributes = [];

        foreach ($components as $component) {
            $rules["scores.{$component->id}"] = ['nullable', 'numeric', 'min:0', 'max:100'];
            $attributes["scores.{$component->id}"] = 'nilai ' . $component->name;
        }

        $validated = $request->validate($rules, [], $attributes);

        return $components->mapWithKeys(fn ($component) => [
            $component->id => $validated['scores'][$component->id] ?? null,
        ])->all();
    }

    private function storeScores(Applicant $applicant, Collection $components, array $scores): Selection
    {
        $selection = Selection::firstOrCreate(['applicant_id' => $applicant->id]);

        $existing = $selection->scores()->get()->keyBy('selection_component_id');

        foreach ($components as $component) {
            // Hasil MCU berupa teks dari PIC, tidak punya kolom angka di form ini.
            if ($component->isTextResult()) {
                continue;
            }

            $score = $scores[$component->id] ?? null;
            $current = $existing->get($component->id);

            if ($score === null || $score === '') {
                // Nilai dihapus, tetapi catatan dan rincian dari PIC (putaran, keterangan) tetap disimpan.
                if ($current?->hasPicDetails()) {
                    $current->update(['score' => null]);
                } else {
                    $current?->delete();
                }

                continue;
            }

            // Nilai tidak berubah: rincian dari PIC (skor aktual, keterangan) dibiarkan.
            if ($current && $current->score !== null && (float) $current->score === (float) $score) {
                continue;
            }

            $selection->scores()->updateOrCreate(
                ['selection_component_id' => $component->id],
                ['score' => $score] + SelectionScore::derivedFrom($component, (float) $score)
            );
        }

        $selection->update([
            'final_score' => Selection::weightedScore($selection->scores()->with('component')->get()),
        ]);

        return $selection;
    }
}
