<?php

namespace Tests\Feature;

use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\DocumentType;
use App\Models\RefOption;
use App\Models\Selection;
use App\Models\SelectionComponent;
use App\Models\SelectionInterview;
use App\Models\SelectionScore;
use App\Models\Setting;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\RegistersApplicants;
use Tests\TestCase;

class SelectionPlenoTest extends TestCase
{
    use RefreshDatabase, RegistersApplicants;

    private AdmissionWave $wave;
    private StudyProgram $prodiTrpl;
    private StudyProgram $prodiBd;
    private SelectionComponent $tpaComp;
    private SelectionComponent $fisikComp;
    private SelectionComponent $mcuComp;
    private SelectionComponent $wawancaraComp;
    private User $adminUser;
    private User $ketuaSpmbUser;
    private User $operatorUser;
    private User $picUser;

    protected function setUp(): void
    {
        parent::setUp();

        RefOption::flushCache();
        Setting::flushCache();

        $this->seed([ReferenceSeeder::class, PmbMasterSeeder::class]);

        $this->wave = AdmissionWave::first();
        $this->prodiTrpl = StudyProgram::where('code', 'TRPL')->first() ?? StudyProgram::first();
        $this->prodiBd = StudyProgram::where('code', 'BD')->first() ?? StudyProgram::skip(1)->first();

        $this->tpaComp = SelectionComponent::firstOrCreate(
            ['code' => 'TPA'],
            ['name' => 'Tes Potensi Akademik', 'weight' => 25, 'sort_order' => 1, 'is_active' => true]
        );
        $this->wawancaraComp = SelectionComponent::firstOrCreate(
            ['code' => 'WAWANCARA'],
            ['name' => 'Tes Wawancara', 'weight' => 25, 'sort_order' => 2, 'is_active' => true]
        );
        $this->fisikComp = SelectionComponent::firstOrCreate(
            ['code' => 'FISIK'],
            ['name' => 'Tes Fisik', 'weight' => 25, 'sort_order' => 3, 'is_active' => true]
        );
        $this->mcuComp = SelectionComponent::firstOrCreate(
            ['code' => 'MCU'],
            ['name' => 'Tes Kesehatan', 'weight' => 25, 'sort_order' => 4, 'is_active' => true]
        );

        $this->adminUser = User::factory()->create([
            'name' => 'Admin PMB',
            'email' => 'admin.pleno@polmind.ac.id',
            'role' => 'admin',
        ]);

        $this->ketuaSpmbUser = User::factory()->selectionChair()->create([
            'name' => 'Ketua SPMB',
            'email' => 'ketua.spmb@polmind.ac.id',
        ]);

        $this->operatorUser = User::factory()->operator()->create([
            'name' => 'Operator PMB',
            'email' => 'operator.pleno@polmind.ac.id',
        ]);

        $this->picUser = User::factory()->create([
            'name' => 'PIC SPMB',
            'email' => 'pic.pleno@polmind.ac.id',
            'role' => 'pic_spmb',
        ]);
    }

    private function createReadyApplicant(string $name, string $selectionNumber): Applicant
    {
        $applicant = $this->registerApplicant([
            'full_name' => $name,
            'email' => strtolower(str_replace([' ', '.'], '', $name)) . uniqid() . '@example.com',
            'study_program_id' => $this->prodiTrpl->id,
            'second_study_program_id' => $this->prodiBd->id,
            'admission_wave_id' => $this->wave->id,
        ]);

        $applicant->update([
            'selection_number' => $selectionNumber,
            'selection_sequence' => (int) str_replace('.', '', $selectionNumber),
            'document_status' => 'valid',
            'payment_status' => 'valid',
            'selection_status' => 'belum_diseleksi',
            // Hanya peserta yang sudah tes yang dibahas dan diputuskan di pleno.
            'selection_attendance' => 'hadir',
        ]);

        return $applicant->refresh();
    }

    public function test_admin_and_ketua_spmb_can_view_pleno_page(): void
    {
        $app = $this->createReadyApplicant('Justizia Ayu', '2029');

        // Beri nilai TPA, MCU, Fisik, Wawancara
        $sel = Selection::create(['applicant_id' => $app->id]);
        SelectionScore::create([
            'selection_id' => $sel->id,
            'selection_component_id' => $this->tpaComp->id,
            'score' => 80.0,
            'raw_score' => 36,
            'result_text' => 'LULUS',
        ]);
        SelectionScore::create([
            'selection_id' => $sel->id,
            'selection_component_id' => $this->mcuComp->id,
            'result_text' => 'Fit with notes',
            'notes' => 'Overweight, Hipertensi derajat-1',
        ]);
        SelectionScore::create([
            'selection_id' => $sel->id,
            'selection_component_id' => $this->fisikComp->id,
            'score' => 86.0,
            'laps' => 8.6,
            'extra_distance' => '80m',
        ]);
        SelectionInterview::create([
            'applicant_id' => $app->id,
            'actual_score' => 24.0,
            'final_percentage' => 80.0,
        ]);

        // Ketua SPMB mengakses
        $response = $this->actingAs($this->ketuaSpmbUser)
            ->get(route('admin.spmb.pleno.index', ['admission_wave_id' => $this->wave->id]));

        $response->assertOk();
        $response->assertSee('Rapat Pleno Kelulusan SPMB');
        $response->assertSee('Arsip Internal Sidang Pleno Kelulusan SPMB');
        $response->assertSee('JUSTIZIA AYU');
        $response->assertSee('2029');
        $response->assertSee('80.00'); // TPA
        $response->assertSee('Fit with notes'); // MCU
        $response->assertSee('Overweight, Hipertensi derajat-1');
        $response->assertSee('86'); // Fisik
        $response->assertSee('24'); // Wawancara

        $response->assertSee('Hasil Tes');
        $response->assertSee('TPA');
        $response->assertSee('MCU');
        $response->assertSee('FISIK');
        $response->assertSee('WAWANCARA');
        $response->assertSee('HASIL');
        $response->assertSee('Kelulusan');
        $response->assertSee('Prodi');
        $response->assertSee('Catatan');
        $response->assertSee('Kelas');
        $response->assertSee('Asal Sekolah');
        $response->assertSee('Fullscreen');
        $response->assertSee('toggleFullscreen');
        $response->assertSee('border-slate-200');
        $response->assertSee('openMcuModal');
        $response->assertSee('openInterviewModal');
        $response->assertSee('Catatan Notulensi Wawancara');
        $response->assertSee('loadSortAjax');
        $response->assertSee('changeSortPreset');
        $response->assertSee('pleno-main-table');
        $response->assertSee('pleno-table-scroll');
        $response->assertDontSee('/30');
        $response->assertDontSee('putaran');
        $response->assertDontSee('(Pil 1)');
        $response->assertDontSee('(Pil 2)');
        $response->assertDontSee('Salin MCU:');
        $response->assertDontSee('Salin Fisik:');

        // Admin PMB juga dapat mengakses
        $this->actingAs($this->adminUser)
            ->get(route('admin.spmb.pleno.index', ['admission_wave_id' => $this->wave->id]))
            ->assertOk();
    }

    public function test_tpa_below_20_displays_yellow_warning_box(): void
    {
        $app = $this->createReadyApplicant('Budi Rendah', '2030');
        $sel = Selection::create(['applicant_id' => $app->id]);
        SelectionScore::create([
            'selection_id' => $sel->id,
            'selection_component_id' => $this->tpaComp->id,
            'score' => 15.50,
            'raw_score' => 7,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.spmb.pleno.index', ['admission_wave_id' => $this->wave->id]));

        $response->assertOk();
        $response->assertSee('15.50');
        $response->assertSee('bg-yellow-100');
        $response->assertSee('text-yellow-900');
    }

    public function test_can_sort_and_filter_by_tpa_scores(): void
    {
        $appLow = $this->createReadyApplicant('Agus Rendah', '2010');
        $selLow = Selection::create(['applicant_id' => $appLow->id]);
        SelectionScore::create([
            'selection_id' => $selLow->id,
            'selection_component_id' => $this->tpaComp->id,
            'score' => 12.00,
            'raw_score' => 5,
        ]);

        $appHigh = $this->createReadyApplicant('Zacky Tinggi', '2011');
        $selHigh = Selection::create(['applicant_id' => $appHigh->id]);
        SelectionScore::create([
            'selection_id' => $selHigh->id,
            'selection_component_id' => $this->tpaComp->id,
            'score' => 95.00,
            'raw_score' => 43,
        ]);

        // 1. Sort TPA ASC (Terendah dulu)
        $responseAsc = $this->actingAs($this->adminUser)
            ->get(route('admin.spmb.pleno.index', [
                'admission_wave_id' => $this->wave->id,
                'sort_by' => 'tpa',
                'sort_direction' => 'asc',
            ]));

        $responseAsc->assertOk();
        $contentAsc = $responseAsc->getContent();
        $posLow = strpos($contentAsc, 'AGUS RENDAH');
        $posHigh = strpos($contentAsc, 'ZACKY TINGGI');
        $this->assertTrue($posLow !== false && $posHigh !== false && $posLow < $posHigh, 'Agus Rendah harus muncul sebelum Zacky Tinggi saat urut TPA ASC');

        // 2. Sort TPA DESC (Tertinggi dulu)
        $responseDesc = $this->actingAs($this->adminUser)
            ->get(route('admin.spmb.pleno.index', [
                'admission_wave_id' => $this->wave->id,
                'sort_by' => 'tpa',
                'sort_direction' => 'desc',
            ]));

        $responseDesc->assertOk();
        $contentDesc = $responseDesc->getContent();
        $posLowDesc = strpos($contentDesc, 'AGUS RENDAH');
        $posHighDesc = strpos($contentDesc, 'ZACKY TINGGI');
        $this->assertTrue($posLowDesc !== false && $posHighDesc !== false && $posHighDesc < $posLowDesc, 'Zacky Tinggi harus muncul sebelum Agus Rendah saat urut TPA DESC');

        // 3. Filter TPA < 20
        $responseFilter = $this->actingAs($this->adminUser)
            ->get(route('admin.spmb.pleno.index', [
                'admission_wave_id' => $this->wave->id,
                'tpa_filter' => 'below_20',
            ]));

        $responseFilter->assertOk();
        $responseFilter->assertSee('AGUS RENDAH');
        $responseFilter->assertDontSee('ZACKY TINGGI');
    }

    public function test_operator_and_pic_cannot_access_pleno_page(): void
    {
        $this->actingAs($this->operatorUser)
            ->get(route('admin.spmb.pleno.index'))
            ->assertForbidden();

        $this->actingAs($this->picUser)
            ->get(route('admin.spmb.pleno.index'))
            ->assertForbidden();
    }

    public function test_ketua_spmb_can_save_pleno_decision_without_affecting_public_applicant_status(): void
    {
        $app = $this->createReadyApplicant('Keisya Bilqisya', '2044');
        $sel = Selection::create(['applicant_id' => $app->id]);

        $response = $this->actingAs($this->ketuaSpmbUser)
            ->patch(route('admin.spmb.pleno.update', $sel), [
                'pleno_status' => 'lolos',
                'pleno_study_program_id' => $this->prodiTrpl->id,
                'pleno_notes' => 'Catatan pleno: Lolos TRPL dengan rekomendasi monitoring kesehatan.',
            ]);

        $response->assertRedirect();

        // 1. Database internal selection tersimpan
        $sel->refresh();
        $this->assertSame('lolos', $sel->pleno_status);
        $this->assertSame($this->prodiTrpl->id, $sel->pleno_study_program_id);
        $this->assertSame('Catatan pleno: Lolos TRPL dengan rekomendasi monitoring kesehatan.', $sel->pleno_notes);
        $this->assertNotNull($sel->pleno_decided_at);
        $this->assertSame('Ketua SPMB', $sel->pleno_decided_by);

        // 2. CRITICAL: Status publik camaba TETAP belum_diseleksi (belum dipublikasikan keluar)
        $app->refresh();
        $this->assertSame('belum_diseleksi', $app->selection_status);
        $this->assertNull($app->accepted_study_program_id);
    }

    public function test_admin_can_save_batch_pleno_decisions_and_change_freely(): void
    {
        $app1 = $this->createReadyApplicant('Zhara Putri', '2001');
        $app2 = $this->createReadyApplicant('Faizal Ibnu', '2002');

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.spmb.pleno.update-batch'), [
                'decisions' => [
                    [
                        'applicant_id' => $app1->id,
                        'pleno_status' => 'lolos',
                        'pleno_study_program_id' => $this->prodiTrpl->id,
                        'pleno_notes' => 'Lolos TRPL',
                    ],
                    [
                        'applicant_id' => $app2->id,
                        'pleno_status' => 'cadangan',
                        'pleno_study_program_id' => $this->prodiBd->id,
                        'pleno_notes' => 'Cadangan BD nomor 1',
                    ],
                ],
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('selections', [
            'applicant_id' => $app1->id,
            'pleno_status' => 'lolos',
            'pleno_study_program_id' => $this->prodiTrpl->id,
        ]);

        $this->assertDatabaseHas('selections', [
            'applicant_id' => $app2->id,
            'pleno_status' => 'cadangan',
            'pleno_study_program_id' => $this->prodiBd->id,
        ]);

        // Status camaba publik tetap aman
        $this->assertSame('belum_diseleksi', $app1->fresh()->selection_status);
        $this->assertSame('belum_diseleksi', $app2->fresh()->selection_status);

        // Putusan dapat diubah kembali secara dinamis selama rapat pleno
        $sel2 = Selection::where('applicant_id', $app2->id)->first();
        $this->actingAs($this->adminUser)
            ->patch(route('admin.spmb.pleno.update', $sel2), [
                'pleno_status' => 'lolos',
                'pleno_study_program_id' => $this->prodiBd->id,
                'pleno_notes' => 'Diubah menjadi Lolos setelah kuota bertambah.',
            ])
            ->assertRedirect();

        $this->assertSame('lolos', $sel2->fresh()->pleno_status);
    }

    public function test_export_pleno_excel_matches_structure(): void
    {
        $app = $this->createReadyApplicant('Dimas Erlansyah', '2005');
        $sel = Selection::create([
            'applicant_id' => $app->id,
            'pleno_status' => 'lolos',
            'pleno_study_program_id' => $this->prodiTrpl->id,
            'pleno_notes' => 'MAGANG TRPL',
        ]);

        SelectionScore::create([
            'selection_id' => $sel->id,
            'selection_component_id' => $this->tpaComp->id,
            'score' => 77.78,
            'raw_score' => 35,
            'result_text' => 'LULUS',
        ]);
        SelectionScore::create([
            'selection_id' => $sel->id,
            'selection_component_id' => $this->mcuComp->id,
            'result_text' => 'Fit',
        ]);
        SelectionScore::create([
            'selection_id' => $sel->id,
            'selection_component_id' => $this->fisikComp->id,
            'score' => 78.0,
            'notes' => 'MAGANG TRPL',
        ]);

        $response = $this->actingAs($this->ketuaSpmbUser)
            ->get(route('admin.spmb.pleno.export', ['admission_wave_id' => $this->wave->id]));

        $response->assertOk();
        $this->assertTrue(str_contains((string) $response->headers->get('content-disposition'), 'Rekap_Pleno_PMB'));
    }

    public function test_registration_path_and_certificate_modal_rendered_for_prestasi(): void
    {
        Storage::fake('local');

        $docType = DocumentType::where('code', 'SERTIFIKAT')->first();
        $app = $this->createReadyApplicant('Aditya Prestasi', '2010');
        $app->update(['registration_path' => 'prestasi']);

        $filePath = 'applicant-documents/' . $app->registration_number . '/sertifikat.pdf';
        Storage::disk('local')->put($filePath, 'dummy pdf content');

        $doc = ApplicantDocument::create([
            'applicant_id' => $app->id,
            'document_type_id' => $docType->id,
            'file_name' => 'sertifikat_lomba.pdf',
            'file_path' => $filePath,
            'file_extension' => 'pdf',
            'file_size_kb' => 120,
            'status' => 'diterima',
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($this->ketuaSpmbUser)
            ->get(route('admin.spmb.pleno.index', ['admission_wave_id' => $this->wave->id]));

        $response->assertOk();
        $response->assertSee('openCertificateModal');
        $response->assertSee('sertifikat_lomba.pdf');
        $response->assertSee('Prestasi');
        $response->assertSee('bg-emerald-100 text-emerald-900 border-emerald-400 font-bold');
        $response->assertSee('bg-amber-100 text-amber-900 border-amber-400 font-bold');
        $response->assertSee('bg-red-100 text-red-900 border-red-400 font-bold');
    }

    public function test_ketua_spmb_can_view_certificate_document(): void
    {
        Storage::fake('local');

        $docType = DocumentType::where('code', 'SERTIFIKAT')->first();
        $app = $this->createReadyApplicant('Bunga Juara', '2011');
        $filePath = 'applicant-documents/' . $app->registration_number . '/sertifikat_nasional.pdf';
        Storage::disk('local')->put($filePath, 'pdf certificate stream');

        $doc = ApplicantDocument::create([
            'applicant_id' => $app->id,
            'document_type_id' => $docType->id,
            'file_name' => 'sertifikat_nasional.pdf',
            'file_path' => $filePath,
            'file_extension' => 'pdf',
            'file_size_kb' => 85,
            'status' => 'diterima',
            'uploaded_at' => now(),
        ]);

        // Ketua SPMB mengakses file sertifikat
        $response = $this->actingAs($this->ketuaSpmbUser)
            ->get(route('admin.documents.file', $doc));

        $response->assertOk();
    }
}
