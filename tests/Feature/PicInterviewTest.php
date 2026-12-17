<?php

namespace Tests\Feature;

use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Http\UploadedFile;
use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\RefOption;
use App\Models\Selection;
use App\Models\SelectionComponent;
use App\Models\SelectionGroup;
use App\Models\SelectionInterview;
use App\Models\Setting;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RegistersApplicants;
use Tests\TestCase;

class PicInterviewTest extends TestCase
{
    use RefreshDatabase, RegistersApplicants;

    private User $picUser;
    private AdmissionWave $wave;
    private StudyProgram $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        RefOption::flushCache();
        Setting::flushCache();

        $this->seed([ReferenceSeeder::class, PmbMasterSeeder::class]);

        $this->wave = AdmissionWave::first();
        $this->prodi = StudyProgram::first();

        // Pastikan komponen seleksi WAWANCARA ada
        $wawancaraComp = SelectionComponent::firstOrCreate(
            ['code' => 'WAWANCARA'],
            ['name' => 'Wawancara', 'weight' => 40, 'sort_order' => 2, 'is_active' => true]
        );

        $this->picUser = User::factory()->create([
            'role' => 'pic_spmb',
        ]);

        // Tugaskan picUser ke jadwal Wawancara gelombang ini
        $schedule = \App\Models\SelectionSchedule::firstOrCreate(
            ['admission_wave_id' => $this->wave->id, 'selection_component_id' => $wawancaraComp->id],
            ['test_date' => now()->toDateString()]
        );
        $schedule->picUsers()->sync([$this->picUser->id]);
    }

    public function test_can_view_interview_queue_and_monitoring_dashboard(): void
    {
        $applicant = $this->createEligibleApplicant();

        $response = $this->actingAs($this->picUser)
            ->get(route('admin.pic.interview.index', [
                'admission_wave_id' => $this->wave->id,
            ]));

        $response->assertOk();
        $response->assertSee('Pos Wawancara (Live Monitoring)');
        $response->assertSee($applicant->full_name);
        $response->assertSee('Menunggu Antrean');
    }

    public function test_can_start_interview_in_room_1_and_room_2(): void
    {
        $applicant = $this->createEligibleApplicant();

        // Panggil ke Ruang 1
        $response = $this->actingAs($this->picUser)
            ->post(route('admin.pic.interview.start', $applicant), [
                'room_number' => 1,
            ]);

        $response->assertRedirect(route('admin.pic.interview.sheet', [$applicant, 'room' => 1]));

        $this->assertDatabaseHas('selection_interviews', [
            'applicant_id' => $applicant->id,
            'room_number' => 1,
            'status' => 'in_progress',
            'interviewer_dosen_id' => $this->picUser->id,
        ]);
    }

    public function test_can_save_notulensi_and_hr_scores_and_auto_sync(): void
    {
        $applicant = $this->createEligibleApplicant();

        // 1. Dosen wawancara menyelesaikan notulensi di Ruang 2 TANPA input nilai HR
        $response = $this->actingAs($this->picUser)
            ->put(route('admin.pic.interview.update', $applicant), [
                'room_number' => 2,
                'action' => 'complete',
                'career_interest' => 'dalam_negeri',
                'introduction_notes' => 'Minat manufaktur tinggi, SMK Otomotif.',
                'strengths_notes' => 'Paham PLC dan cepat beradaptasi.',
                'weaknesses_notes' => 'Gugup saat bicara di depan umum.',
                'failure_notes' => 'Pernah gagal SNBT.',
                'project_notes' => 'PKL 6 bulan di PT Astra.',
                'industry_notes' => 'HR tanya kesiapan shift malam, peserta siap.',
                'general_notes' => 'Attitude sopan dan komitmen kuat.',
            ]);

        $response->assertRedirect(route('admin.pic.interview.index', [
            'admission_wave_id' => $applicant->admission_wave_id,
            'selection_group_id' => $applicant->selection_group_id,
            'my_room' => 2,
        ]));

        $this->assertDatabaseHas('selection_interviews', [
            'applicant_id' => $applicant->id,
            'room_number' => 2,
            'status' => 'completed',
            'career_interest' => 'dalam_negeri',
            'interviewer_1_score' => null,
            'interviewer_2_score' => null,
        ]);

        // 2. Akses halaman menu baru: Input Nilai HR Industri
        $response = $this->actingAs($this->picUser)
            ->get(route('admin.pic.interview.hr-scores', [
                'admission_wave_id' => $this->wave->id,
            ]));

        $response->assertOk();
        $response->assertSee('Nilai HR Industri (Wawancara)');
        $response->assertSee($applicant->full_name);

        // 3. Tim PIC menginput nilai HR dari lembar fisik A3 setelah seluruh tes selesai (langsung skor tanpa nama)
        $response = $this->actingAs($this->picUser)
            ->post(route('admin.pic.interview.hr-scores.update'), [
                'scores' => [
                    $applicant->id => [
                        'interviewer_1_score' => 24, // 24 / 30
                        'interviewer_2_score' => 26, // 26 / 30
                    ],
                ],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Rata-rata aktual = (24 + 26) / 2 = 25.00
        // Konversi = (25 / 30) * 100 = 83.33
        $this->assertDatabaseHas('selection_interviews', [
            'applicant_id' => $applicant->id,
            'actual_score' => 25.00,
            'final_percentage' => 83.33,
            'interviewer_1_score' => 24.00,
            'interviewer_2_score' => 26.00,
        ]);

        // Cek sinkronisasi otomatis ke selection_scores
        $component = SelectionComponent::where('code', 'WAWANCARA')->first();
        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $component->id,
            'score' => 83.33,
        ]);
    }

    public function test_can_poll_queue_status(): void
    {
        $applicant = $this->createEligibleApplicant();

        $response = $this->actingAs($this->picUser)
            ->getJson(route('admin.pic.interview.poll', ['admission_wave_id' => $this->wave->id]));

        $response->assertOk();
        $response->assertJsonStructure([
            'total',
            'waiting',
            'in_progress',
            'completed',
            'room_1',
            'room_2',
        ]);
    }

    public function test_can_view_print_a3_sheet(): void
    {
        $applicant = $this->createEligibleApplicant();

        $response = $this->actingAs($this->picUser)
            ->get(route('admin.pic.interview.print-a3', ['admission_wave_id' => $this->wave->id]));

        $response->assertOk();
        $response->assertSee('FORM PENILAIAN WAWANCARA');
        $response->assertSee($applicant->full_name);
    }

    public function test_pic_without_wawancara_assignment_is_redirected_away_from_wawancara(): void
    {
        // User PIC yang tidak ditugaskan ke wawancara
        $otherPic = User::factory()->create(['role' => 'pic_spmb']);

        $response = $this->actingAs($otherPic)
            ->get(route('admin.pic.interview.index', [
                'admission_wave_id' => $this->wave->id,
            ]));

        $response->assertRedirect(route('admin.pic.index'));
        $response->assertSessionHas('error');
    }

    public function test_room_switching_and_calling_next_participant(): void
    {
        $applicant1 = $this->createEligibleApplicant();
        $applicant2 = $this->registerApplicant(['email' => 'peserta2@example.com', 'full_name' => 'Peserta Dua']);
        $applicant2->update([
            'admission_wave_id' => $this->wave->id,
            'study_program_id' => $this->prodi->id,
            'document_status' => 'valid',
            'payment_status' => 'valid',
            'selection_sequence' => 2,
        ]);

        // 1. Visit index with my_room = 2
        $response = $this->actingAs($this->picUser)
            ->get(route('admin.pic.interview.index', [
                'admission_wave_id' => $this->wave->id,
                'my_room' => 2,
            ]));

        $response->assertOk();
        $this->assertEquals(2, session('pic_interview_room'));
        $response->assertSee('Ruangan 2');
        $response->assertSee('Panggil ke R2');

        // 2. Visit index with my_room = 0 (Hanya Monitor)
        $response = $this->actingAs($this->picUser)
            ->get(route('admin.pic.interview.index', [
                'admission_wave_id' => $this->wave->id,
                'my_room' => 0,
            ]));

        $response->assertOk();
        $this->assertEquals(0, session('pic_interview_room'));
        $response->assertSee('+ Ruang 1');
        $response->assertSee('+ Ruang 2');

        // 3. Panggil peserta pertama ke Ruang 2
        $response = $this->actingAs($this->picUser)
            ->post(route('admin.pic.interview.start', $applicant1), [
                'room_number' => 2,
            ]);

        $response->assertRedirect(route('admin.pic.interview.sheet', [$applicant1, 'room' => 2]));

        $this->assertDatabaseHas('selection_interviews', [
            'applicant_id' => $applicant1->id,
            'room_number' => 2,
            'status' => 'in_progress',
            'interviewer_dosen_id' => $this->picUser->id,
        ]);

        // 4. Buka kembali dashboard monitoring dan cek banner Ruang 2 aktif
        $response = $this->actingAs($this->picUser)
            ->get(route('admin.pic.interview.index', [
                'admission_wave_id' => $this->wave->id,
                'my_room' => 2,
            ]));

        $response->assertOk();
        $response->assertSee($applicant1->full_name);
        $response->assertSee('Sedang Berlangsung');
        // Ruang 1 masih kosong dan menampilkan tombol panggil cepat untuk peserta berikutnya (applicant2)
        $response->assertSee('Ruang 1 sedang kosong');
        $response->assertSee($applicant2->full_name);
    }

    private function createEligibleApplicant(): Applicant
    {
        $applicant = $this->registerApplicant();
        $applicant->update([
            'admission_wave_id' => $this->wave->id,
            'study_program_id' => $this->prodi->id,
            'document_status' => 'valid',
            'payment_status' => 'valid',
            'selection_sequence' => 1,
        ]);

        return $applicant->fresh();
    }

    public function test_hr_scores_can_be_imported_from_the_template(): void
    {
        $first = $this->createEligibleApplicant();
        $first->update(['full_name' => 'Ayu Lestari']);
        SelectionInterview::create(['applicant_id' => $first->id, 'status' => 'completed', 'general_notes' => 'Ringkasan notulen', 'interviewer_2_score' => 20]);
        $second = $this->eligibleNumbered(10, 'Bima Saputra');
        $third = $this->eligibleNumbered(11, 'Citra Dewi');
        $fourth = $this->eligibleNumbered(12, 'Dodi Pratama');

        // Template berisi peserta, lalu diisi seperti oleh petugas.
        $template = $this->actingAs($this->picUser)
            ->get(route('admin.pic.interview.hr-scores.template', ['admission_wave_id' => $this->wave->id]))
            ->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'hr') . '.xlsx';
        file_put_contents($path, $template->streamedContent());
        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();
        $this->assertSame('Ayu Lestari', $sheet->getCell('C6')->getValue());
        $this->assertEquals(20, $sheet->getCell('F6')->getValue());

        $sheet->setCellValue('E6', 24);
        $sheet->setCellValue('F6', null);       // kosong: nilai HR 2 lama dipertahankan
        $sheet->setCellValue('B7', 1.01);       // Excel mengubah 1.010 menjadi angka
        $sheet->setCellValue('E7', '25,5');
        $sheet->setCellValue('F7', '=10+14.5');
        $sheet->setCellValue('E8', 45);         // melebihi 30
        // Baris 9 dibiarkan kosong.
        (new Xlsx($book))->save($path);

        $preview = $this->actingAs($this->picUser)->post(route('admin.pic.interview.hr-scores.import.preview'), [
            'admission_wave_id' => $this->wave->id,
            'file' => new UploadedFile($path, 'nilai-hr.xlsx', null, null, true),
        ]);
        $preview->assertOk()->assertSee('di luar 0-30')->assertSee('Nilai belum diisi')->assertSee('Simpan 2 Nilai');
        $this->assertNull($first->interview()->value('interviewer_1_score'));

        $rows = collect($preview->viewData('preview')['rows'])->where('status', 'valid')
            ->map(fn ($row) => ['id' => $row['applicant']->id, 'hr1' => $row['hr1'], 'hr2' => $row['hr2']])->values();

        $this->actingAs($this->picUser)->post(route('admin.pic.interview.hr-scores.import.confirm'), [
            'admission_wave_id' => $this->wave->id,
            'rows' => $rows->toJson(),
        ])->assertRedirect()->assertSessionHas('success');

        $interview = $first->interview()->first();
        $this->assertSame('24.00', $interview->interviewer_1_score);
        $this->assertSame('20.00', $interview->interviewer_2_score);
        $this->assertSame('73.33', $interview->final_percentage);
        $this->assertSame('completed', $interview->status);
        $this->assertSame('Ringkasan notulen', $interview->general_notes);

        $this->assertSame('25.00', $second->interview()->value('actual_score'));
        $component = SelectionComponent::where('code', 'WAWANCARA')->first();
        $this->assertSame('83.33', $second->selection->scores()->where('selection_component_id', $component->id)->value('score'));
        $this->assertFalse($third->interview()->exists());
        $this->assertFalse($fourth->interview()->exists());
    }

    public function test_hr_import_rejects_shifted_names_bad_files_and_tampered_rows(): void
    {
        $applicant = $this->createEligibleApplicant();
        $applicant->update(['full_name' => 'Ayu Lestari']);

        $upload = function (array $rows) {
            $book = new Spreadsheet();
            $book->getActiveSheet()->fromArray($rows);
            $path = tempnam(sys_get_temp_dir(), 'hr') . '.xlsx';
            (new Xlsx($book))->save($path);

            return $this->actingAs($this->picUser)->post(route('admin.pic.interview.hr-scores.import.preview'), [
                'admission_wave_id' => $this->wave->id,
                'file' => new UploadedFile($path, 'nilai.xlsx', null, null, true),
            ]);
        };

        $number = $applicant->refresh()->selection_number;
        $upload([['No Peserta', 'Nama', 'HR 1', 'HR 2'], [$number, 'Bima Saputra', 20, 20]])
            ->assertOk()->assertSee('tidak cocok dengan nomor peserta');
        $upload([['Nama', 'Nilai'], ['Ayu Lestari', 20]])->assertRedirect()->assertSessionHasErrors();

        $confirm = fn (User $user, array $rows) => $this->actingAs($user)->post(route('admin.pic.interview.hr-scores.import.confirm'), [
            'admission_wave_id' => $this->wave->id,
            'rows' => json_encode($rows),
        ]);
        $confirm($this->picUser, [['id' => $applicant->id, 'hr1' => 99, 'hr2' => null]])->assertSessionHasErrors();
        $confirm(User::factory()->create(['role' => 'pic_spmb']), [['id' => $applicant->id, 'hr1' => 20, 'hr2' => 20]])->assertForbidden();
        $this->assertFalse($applicant->interview()->exists());
    }

    private function eligibleNumbered(int $sequence, string $name): Applicant
    {
        $applicant = $this->registerApplicant(['email' => "peserta{$sequence}@example.com", 'full_name' => $name]);
        $applicant->update([
            'full_name' => $name,
            'admission_wave_id' => $this->wave->id,
            'document_status' => 'valid',
            'payment_status' => 'valid',
            'selection_sequence' => $sequence,
        ]);

        return $applicant->fresh();
    }
}
