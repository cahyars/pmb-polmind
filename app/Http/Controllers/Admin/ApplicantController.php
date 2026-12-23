<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\ClassType;
use App\Models\FollowUp;
use App\Models\InformationSource;
use App\Models\Invoice;
use App\Models\RegistrationPath;
use App\Models\StudyProgram;
use App\Services\LoginInfoMessage;
use App\Services\ReRegistrationInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApplicantController extends Controller
{
    /**
     * Angka di kartu ringkasan yang bisa diklik untuk menyaring daftar camaba.
     */
    public const SUMMARY_FILTERS = [
        'belum_bayar' => 'Belum Bayar',
        'sudah_bayar' => 'Sudah Bayar',
        'belum_lengkap' => 'Biodata Belum Lengkap',
        'lengkap' => 'Biodata Lengkap',
        'lolos' => 'Lolos Seleksi',
        'diterima' => 'Diterima',
        'cadangan' => 'Cadangan',
        'daftar_ulang' => 'Sudah Daftar Ulang',
        'belum_daftar_ulang' => 'Belum Daftar Ulang',
    ];

    public function index(Request $request)
    {
        // Kartu dan daftar memakai aturan saring yang sama, jadi angka kartu = jumlah baris saat diklik.
        $summaryCount = fn (string $key) => tap(Applicant::query(), fn ($query) => self::applySummaryFilter($query, $key))->count();

        $totalApplicants = Applicant::count();
        $biodataComplete = $summaryCount('lengkap');
        $incompleteApplicants = $summaryCount('belum_lengkap');
        $validReRegistrations = $summaryCount('daftar_ulang');
        $paidApplicants = $summaryCount('sudah_bayar');
        $selectionStats = collect(['diterima' => $summaryCount('diterima'), 'cadangan' => $summaryCount('cadangan')]);
        $pendingReRegistrations = $summaryCount('belum_daftar_ulang');
        $summary = array_key_exists((string) $request->query('summary'), self::SUMMARY_FILTERS) ? $request->query('summary') : null;

        $registrationPathStats = Applicant::query()
            ->selectRaw('registration_path, count(*) as total')
            ->groupBy('registration_path')
            ->pluck('total', 'registration_path');

        $waves = AdmissionWave::orderBy('id')->get();

        $studyPrograms = StudyProgram::where('is_active', true)
            ->orderBy('code')
            ->get();

        // Tandai camaba baru sudah dilihat (badge menu Data Camaba).
        $request->user('web')?->forceFill(['applicants_seen_at' => now()])->save();

        $applicants = Applicant::query()
            ->with([
                'pmbYear',
                'admissionWave',
                'studyProgram',
                'secondStudyProgram',
                'classType',
                'education',
                'reRegistration',
                'registrationInvoice',
                'photoDocument',
            ])
            ->when($request->filled('keyword'), function ($query) use ($request) {
                $keyword = $request->keyword;

                $query->where(function ($q) use ($keyword) {
                    $q->where('registration_number', 'like', "%{$keyword}%")
                        ->orWhere('full_name', 'like', "%{$keyword}%")
                        ->orWhere('nik', 'like', "%{$keyword}%")
                        ->orWhere('nisn', 'like', "%{$keyword}%")
                        ->orWhere('phone', 'like', "%{$keyword}%")
                        ->orWhereHas('education', function ($educationQuery) use ($keyword) {
                            $educationQuery->where('school_name', 'like', "%{$keyword}%")
                                ->orWhere('school_npsn', 'like', "%{$keyword}%");
                        });
                });
            })
            ->when($request->filled('wave'), function ($query) use ($request) {
                $query->where('admission_wave_id', $request->wave);
            })
            ->when($request->filled('study_program'), function ($query) use ($request) {
                $query->where('study_program_id', $request->study_program);
            })
            ->when($request->filled('registration_path'), function ($query) use ($request) {
                $query->where('registration_path', $request->registration_path);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('registration_status', $request->status);
            })
            ->when($request->filled('source'), fn ($query) => InformationSource::filterApplicants($query, (string) $request->source))
            ->when($summary, fn ($query) => self::applySummaryFilter($query, $summary))
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $informationSources = InformationSource::ordered()->pluck('name');

        return view('admin.applicants.index', compact(
            'totalApplicants',
            'biodataComplete',
            'incompleteApplicants',
            'validReRegistrations',
            'paidApplicants',
            'selectionStats',
            'pendingReRegistrations',
            'summary',
            'registrationPathStats',
            'waves',
            'studyPrograms',
            'informationSources',
            'applicants'
        ));
    }

    /**
     * Aturan saring kartu ringkasan Data Camaba. Formulir gratis tercatat payment_status valid,
     * jadi ikut terhitung sudah bayar.
     */
    public static function applySummaryFilter($query, string $key): void
    {
        $validReRegistration = fn ($reRegistration) => $reRegistration->where('status', 'valid');

        match ($key) {
            'sudah_bayar' => $query->where('payment_status', 'valid'),
            'belum_bayar' => $query->where(fn ($query) => $query->where('payment_status', '!=', 'valid')->orWhereNull('payment_status')),
            'lengkap' => $query->where('registration_status', 'biodata_lengkap'),
            'belum_lengkap' => $query->where(fn ($query) => $query->where('registration_status', '!=', 'biodata_lengkap')->orWhereNull('registration_status')),
            'lolos' => $query->whereIn('selection_status', ['diterima', 'cadangan']),
            'diterima', 'cadangan' => $query->where('selection_status', $key),
            'daftar_ulang' => $query->whereHas('reRegistration', $validReRegistration),
            'belum_daftar_ulang' => $query->where('selection_status', 'diterima')->whereDoesntHave('reRegistration', $validReRegistration),
        };
    }

    public function show(Request $request, string $registration_number)
    {
        $applicant = Applicant::query()
            ->with([
                'pmbYear',
                'admissionWave',
                'studyProgram',
                'secondStudyProgram',
                'classType',
                'address',
                'education',
                'parentData',
                'documents.documentType',
                'photoDocument',
                'registrationInvoice.items.feeComponent',
                'registrationInvoice.payments',
                'reRegistrationInvoice.items.feeComponent',
                'reRegistrationInvoice.payments',
                'reRegistrationInvoice.installments',
                'selection.scores.component',
                'acceptedStudyProgram',
                'reRegistration.invoice',
                'followUps',
                'latestFollowUp',
                'integrationLogs',
            ])
            ->where('registration_number', $registration_number)
            ->firstOrFail();

        $installmentRows = $applicant->reRegistrationInvoice && $request->user('web')?->isAdmin()
            ? InstallmentController::formRows($applicant->reRegistrationInvoice)
            : collect();

        $loginPin = LoginInfoMessage::activePin($applicant);
        $registrationPaths = RegistrationPath::active();
        $classTypes = ClassType::where('is_active', true)->orderBy('id')->get();

        return view('admin.applicants.show', [
            'applicant' => $applicant,
            'installmentRows' => $installmentRows,
            'loginPin' => $loginPin,
            'loginInfoText' => $loginPin ? LoginInfoMessage::text($applicant, $loginPin) : null,
            'registrationPaths' => $registrationPaths,
            'classTypes' => $classTypes,
            'studyPrograms' => StudyProgram::where('is_active', true)->orderBy('code')->get(),
            // Riwayat (Log Aktivitas camaba ini) hanya untuk Admin PMB.
            'activityLogs' => $request->user('web')?->isAdmin()
                ? ActivityLog::where('applicant_id', $applicant->id)->latest('id')->limit(200)->get()
                : null,
        ]);
    }

    /**
     * Camaba lupa password: kembalikan ke PIN tanggal lahir (ddmmyyyy), lalu admin
     * mengirimkannya lewat tombol Kirim Info Login (hanya ke nomor HP terdaftar).
     */
    public function resetPassword(string $registration_number)
    {
        $applicant = Applicant::where('registration_number', $registration_number)->firstOrFail();

        $pin = LoginInfoMessage::defaultPin($applicant);

        if (! $pin) {
            return back()->withErrors('PIN tidak dapat direset karena tanggal lahir ' . $applicant->full_name . ' belum diisi. Lengkapi biodata camaba terlebih dahulu.');
        }

        DB::transaction(function () use ($applicant, $pin) {
            $applicant->password = $pin;
            $applicant->setRememberToken(null);
            $applicant->save();

            FollowUp::create([
                'applicant_id' => $applicant->id,
                'status' => 'sudah_dihubungi',
                'priority' => 'sedang',
                'contact_method' => 'direct',
                'contacted_at' => now(),
                'note' => 'Password camaba direset ke PIN tanggal lahir.',
                'officer_name' => $this->actorName(),
            ]);
        });

        return back()
            ->with('success', 'PIN ' . $applicant->full_name . ' direset ke tanggal lahir. Kirim info login ke WhatsApp camaba.')
            ->with('login_reset', true);
    }

    /**
     * Buka WhatsApp camaba dengan pesan Informasi Pendaftar (ID Pendaftar + PIN),
     * dan catat sebagai follow up supaya terlihat kapan info login terakhir dikirim.
     */
    public function sendLoginInfo(string $registration_number)
    {
        $applicant = Applicant::where('registration_number', $registration_number)->firstOrFail();

        $pin = LoginInfoMessage::activePin($applicant);

        if (! $pin) {
            return back()->withErrors('Info login tidak dapat dikirim karena ' . $applicant->full_name . ' sudah memakai password sendiri (bukan tanggal lahir) atau tanggal lahir belum diisi.');
        }

        $url = LoginInfoMessage::whatsappUrl($applicant, LoginInfoMessage::text($applicant, $pin));

        if (! $url) {
            return back()->withErrors('Nomor HP/WhatsApp ' . $applicant->full_name . ' belum diisi.');
        }

        FollowUp::create([
            'applicant_id' => $applicant->id,
            'status' => 'sudah_dihubungi',
            'priority' => 'sedang',
            'contact_method' => 'whatsapp',
            'contacted_at' => now(),
            'note' => 'Mengirim informasi login (ID Pendaftar dan PIN) lewat WhatsApp.',
            'officer_name' => $this->actorName(),
        ]);

        return redirect()->away($url);
    }

    /**
     * Gratiskan formulir pendaftaran atas perintah pimpinan, contoh untuk
     * pendaftar dari asal sekolah tertentu.
     */
    public function waiveRegistrationFee(Request $request, string $registration_number)
    {
        $applicant = Applicant::where('registration_number', $registration_number)->firstOrFail();

        $validated = $request->validate([
            'waiver_reason' => ['required', 'string', 'max:1000'],
        ], [], [
            'waiver_reason' => 'dasar pembebasan',
        ]);

        $waived = DB::transaction(function () use ($applicant, $request, $validated) {
            $invoice = Invoice::query()
                ->where('applicant_id', $applicant->id)
                ->where('type', 'registration')
                ->lockForUpdate()
                ->first();

            if (! $invoice || ! $invoice->canBeWaived()) {
                return false;
            }

            $invoice->waive($validated['waiver_reason'], $this->actorName());

            return true;
        });

        if (! $waived) {
            return back()->withErrors('Formulir tidak dapat digratiskan karena sudah dibayar, sedang menunggu verifikasi pembayaran, atau sudah dibebaskan.');
        }

        return back()->with('success', 'Biaya formulir ' . $applicant->full_name . ' berhasil dibebaskan. Camaba dapat langsung mengisi biodata.');
    }

    /**
     * Pindah jalur pendaftaran dan/atau sistem kuliah (kelas).
     * Nomor pendaftar tetap dibiarkan seperti awal agar terlihat riwayat pengajuannya.
     * Tagihan daftar ulang yang belum dibayar ikut disesuaikan dengan jalur barunya.
     */
    public function movePath(Request $request, string $registration_number)
    {
        $applicant = Applicant::where('registration_number', $registration_number)->firstOrFail();

        $validated = $request->validate([
            'registration_path' => ['required', 'string', Rule::in(RegistrationPath::active()->pluck('code')->all())],
            'class_type_id' => ['required', 'integer', Rule::exists('class_types', 'id')->where('is_active', true)],
            'transfer_note' => ['nullable', 'string', 'max:500'],
        ], [
            'registration_path.required' => 'Pilih jalur pendaftaran tujuan.',
            'registration_path.in' => 'Jalur pendaftaran yang dipilih tidak valid atau tidak aktif.',
            'class_type_id.required' => 'Pilih sistem kuliah (kelas) tujuan.',
            'class_type_id.exists' => 'Kelas yang dipilih tidak valid atau tidak aktif.',
        ]);

        $oldPath = $applicant->registration_path;
        $oldClassId = $applicant->class_type_id;
        $newPath = $validated['registration_path'];
        $newClassId = (int) $validated['class_type_id'];

        $pathChanged = ($oldPath !== $newPath);
        $classChanged = ($oldClassId !== $newClassId);

        if (! $pathChanged && ! $classChanged) {
            return back()->with('info', 'Tidak ada perubahan jalur atau kelas yang dipilih.');
        }

        // Nominal daftar ulang tergantung jalur, jadi jalurnya dikunci setelah ada pembayaran.
        if ($pathChanged && ReRegistrationInvoice::isLocked($applicant->reRegistrationInvoice)) {
            return back()->withErrors('Jalur tidak dapat dipindah karena camaba sudah melakukan pembayaran daftar ulang dengan nominal jalur ' . $applicant->registration_path_label . '.');
        }

        $repriced = DB::transaction(function () use ($applicant, $oldPath, $oldClassId, $newPath, $newClassId, $validated) {
            $oldClassName = $applicant->classType?->name ?? '-';
            $oldPathLabel = $applicant->registration_path_label;

            $updateData = [
                'registration_path' => $newPath,
                'class_type_id' => $newClassId,
            ];

            // Jika dipindah keluar dari jalur prestasi, bersihkan achievement_level_id
            if ($newPath !== 'prestasi' && $applicant->achievement_level_id) {
                $updateData['achievement_level_id'] = null;
            }

            // PERHATIKAN: Nomor pendaftar (registration_number) SENGAJA TIDAK DIUBAH
            // agar riwayat pendaftaran awal camaba tetap terlihat jelas.
            $applicant->update($updateData);

            $applicant->refresh();
            $newClassName = $applicant->classType?->name ?? '-';
            $newPathLabel = $applicant->registration_path_label;

            $changes = [];
            if ($oldPath !== $newPath) {
                $changes[] = "Jalur: {$oldPathLabel} -> {$newPathLabel}";
            }
            if ($oldClassId !== $newClassId) {
                $changes[] = "Kelas: {$oldClassName} -> {$newClassName}";
            }

            $repriced = $oldPath !== $newPath ? ReRegistrationInvoice::reprice($applicant) : null;

            if ($repriced) {
                $changes[] = 'Tagihan daftar ulang: ' . $this->rupiah($repriced['old']) . ' -> ' . $this->rupiah($repriced['new']);
            }

            $noteText = 'Pindah jalur/kelas oleh ' . $this->actorName() . ' (' . implode(', ', $changes) . ').';
            if (! empty($validated['transfer_note'])) {
                $noteText .= ' Alasan: ' . $validated['transfer_note'];
            }

            FollowUp::create([
                'applicant_id' => $applicant->id,
                'status' => 'sudah_dihubungi',
                'priority' => 'sedang',
                'contact_method' => 'direct',
                'contacted_at' => now(),
                'note' => $noteText,
                'officer_name' => $this->actorName(),
            ]);

            return $repriced;
        });

        $message = 'Jalur dan sistem kuliah camaba ' . $applicant->full_name . ' berhasil diperbarui.';

        if ($repriced) {
            $message .= ' Tagihan daftar ulang disesuaikan dari ' . $this->rupiah($repriced['old']) . ' menjadi ' . $this->rupiah($repriced['new']) . '.';

            if ($repriced['installments_removed']) {
                $message .= ' Skema cicilan lama dihapus, atur ulang jika masih diperlukan.';
            }
        }

        if ($pathChanged && $newPath === 'prestasi' && $applicant->selection_status === 'diterima') {
            $message .= ' Pilih kategori prestasinya di menu Seleksi agar nominal SPI sesuai.';
        }

        return back()->with('success', $message);
    }

    /**
     * Ubah prodi pilihan 1 dan 2 atas permintaan camaba. Aturan kuncinya sama dengan langkah Prodi
     * di portal camaba; setelah terkunci, prodi tempat diterima diatur lewat Sidang Pleno.
     */
    public function changeProgram(Request $request, string $registration_number)
    {
        $applicant = Applicant::with(['selection', 'studyProgram', 'secondStudyProgram'])
            ->where('registration_number', $registration_number)
            ->firstOrFail();

        if ($applicant->programLocked()) {
            return back()->withErrors('Prodi pilihan tidak dapat diubah karena hasil seleksi atau keputusan Sidang Pleno sudah ada. Atur prodi tempat camaba diterima lewat Sidang Pleno.');
        }

        $activeProgram = Rule::exists('study_programs', 'id')->where('is_active', true);

        $validated = $request->validate([
            'study_program_id' => ['required', 'integer', $activeProgram],
            'second_study_program_id' => ['nullable', 'integer', 'different:study_program_id', $activeProgram],
            'program_note' => ['nullable', 'string', 'max:500'],
        ], [
            'study_program_id.required' => 'Pilih prodi pilihan pertama.',
            'study_program_id.exists' => 'Prodi pilihan pertama tidak valid atau tidak aktif.',
            'second_study_program_id.exists' => 'Prodi pilihan kedua tidak valid atau tidak aktif.',
            'second_study_program_id.different' => 'Pilihan prodi kedua harus berbeda dengan pilihan pertama.',
        ]);

        $firstId = (int) $validated['study_program_id'];
        $secondId = filled($validated['second_study_program_id'] ?? null) ? (int) $validated['second_study_program_id'] : null;

        if ($firstId === (int) $applicant->study_program_id && $secondId === ($applicant->second_study_program_id ? (int) $applicant->second_study_program_id : null)) {
            return back()->with('info', 'Tidak ada perubahan prodi yang dipilih.');
        }

        $label = fn (?StudyProgram $program) => $program?->code ?? '-';
        $oldFirst = $label($applicant->studyProgram);
        $oldSecond = $label($applicant->secondStudyProgram);

        DB::transaction(function () use ($applicant, $firstId, $secondId, $label, $oldFirst, $oldSecond, $validated) {
            $applicant->update([
                'study_program_id' => $firstId,
                'second_study_program_id' => $secondId,
            ]);

            $applicant->load(['studyProgram', 'secondStudyProgram']);

            $noteText = 'Ubah prodi oleh ' . $this->actorName()
                . ' (Pilihan 1: ' . $oldFirst . ' -> ' . $label($applicant->studyProgram)
                . ', Pilihan 2: ' . $oldSecond . ' -> ' . $label($applicant->secondStudyProgram) . ').';

            if (! empty($validated['program_note'])) {
                $noteText .= ' Alasan: ' . $validated['program_note'];
            }

            FollowUp::create([
                'applicant_id' => $applicant->id,
                'status' => 'sudah_dihubungi',
                'priority' => 'sedang',
                'contact_method' => 'direct',
                'contacted_at' => now(),
                'note' => $noteText,
                'officer_name' => $this->actorName(),
            ]);
        });

        return back()->with('success', 'Prodi pilihan ' . $applicant->full_name . ' berhasil diperbarui.');
    }

    private function rupiah(float $amount): string
    {
        return 'Rp' . number_format($amount, 0, ',', '.');
    }

    /**
     * Hapus permanen akun peminat yang belum membayar formulir. Nomor pendaftar
     * dan invoice-nya bisa dipakai lagi oleh pendaftar berikutnya.
     */
    public function destroy(string $registration_number)
    {
        $applicant = Applicant::where('registration_number', $registration_number)->firstOrFail();

        if (! $applicant->isDeletable()) {
            return back()->withErrors('Camaba ' . $applicant->full_name . ' tidak dapat dihapus karena pembayaran formulir sudah diproses.');
        }

        $applicant->purge();

        return back()->with('success', 'Data camaba ' . $applicant->full_name . ' (' . $applicant->registration_number . ') berhasil dihapus.');
    }
}