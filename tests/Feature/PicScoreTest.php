<?php

namespace Tests\Feature;

use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\RefOption;
use App\Models\Selection;
use App\Models\SelectionComponent;
use App\Models\SelectionGroup;
use App\Models\SelectionSchedule;
use App\Models\SelectionScore;
use App\Models\Setting;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\RegistersApplicants;
use Tests\TestCase;

class PicScoreTest extends TestCase
{
    use RefreshDatabase, RegistersApplicants;

    private AdmissionWave $wave;
    private StudyProgram $prodi;
    private SelectionComponent $tpaComp;
    private SelectionComponent $fisikComp;
    private SelectionComponent $mcuComp;
    private SelectionComponent $wawancaraComp;
    private User $picTpa;
    private User $picFisik;
    private User $picMcu;
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        RefOption::flushCache();
        Setting::flushCache();

        $this->seed([ReferenceSeeder::class, PmbMasterSeeder::class]);

        $this->wave = AdmissionWave::first();
        $this->prodi = StudyProgram::first();

        // Siapkan komponen tes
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

        // Siapkan PIC per komponen
        $this->picTpa = User::factory()->create([
            'name' => 'Syifa',
            'email' => 'syifa@polmind.ac.id',
            'role' => 'pic_spmb',
        ]);
        $schedTpa = SelectionSchedule::firstOrCreate(
            ['admission_wave_id' => $this->wave->id, 'selection_component_id' => $this->tpaComp->id],
            ['test_date' => now()->toDateString()]
        );
        $schedTpa->picUsers()->sync([$this->picTpa->id]);

        $this->picFisik = User::factory()->create([
            'name' => 'Ardiansyah',
            'email' => 'ardiansyah@polmind.ac.id',
            'role' => 'pic_spmb',
        ]);
        $schedFisik = SelectionSchedule::firstOrCreate(
            ['admission_wave_id' => $this->wave->id, 'selection_component_id' => $this->fisikComp->id],
            ['test_date' => now()->toDateString()]
        );
        $schedFisik->picUsers()->sync([$this->picFisik->id]);

        $this->picMcu = User::factory()->create([
            'name' => 'Adnandhika',
            'email' => 'adnandhika@polmind.ac.id',
            'role' => 'pic_spmb',
        ]);
        $schedMcu = SelectionSchedule::firstOrCreate(
            ['admission_wave_id' => $this->wave->id, 'selection_component_id' => $this->mcuComp->id],
            ['test_date' => now()->toDateString()]
        );
        $schedMcu->picUsers()->sync([$this->picMcu->id]);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin PMB',
            'role' => 'admin',
        ]);
    }

    private function createApplicant(string $name, string $selectionNumber): Applicant
    {
        $applicant = $this->registerApplicant([
            'full_name' => $name,
            'email' => strtolower(str_replace([' ', '.'], '', $name)) . uniqid() . '@example.com',
            'study_program_id' => $this->prodi->id,
            'admission_wave_id' => $this->wave->id,
        ]);

        $applicant->update([
            'selection_number' => $selectionNumber,
            'selection_sequence' => (int) str_replace('.', '', $selectionNumber),
            'document_status' => 'valid',
            'payment_status' => 'valid',
        ]);

        return $applicant->refresh();
    }

    public function test_pic_tpa_can_view_tpa_score_page_with_sheet_columns(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');
        $app2 = $this->createApplicant('Siti Nurhaliza', '1.003');

        $response = $this->actingAs($this->picTpa)
            ->get(route('admin.pic.index', [
                'admission_wave_id' => $this->wave->id,
            ]));

        $response->assertOk();
        $response->assertSee('Pos Tes Potensi Akademik (TPA)');
        $response->assertSee($app1->full_name);
        $response->assertSee($app2->full_name);
        $response->assertSee('Skor Aktual (Max 45)');
        $response->assertSee('Skor Akhir');
        $response->assertSee('Keterangan');
        // PIC TPA hanya punya 1 komponen, jadi tidak perlu tab pos lain
        $response->assertDontSee('Pilih Pos Penilaian:');
    }

    public function test_pic_tpa_can_save_tpa_scores_and_auto_calculates_final_score_and_status(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');
        $app2 = $this->createApplicant('Siti Nurhaliza', '1.003');

        // Rizky dapat skor aktual 37/45 -> skor akhir (37/45)*100 = 82.22 (LULUS)
        // Siti dapat skor aktual 8/45 -> skor akhir (8/45)*100 = 17.78 (TIDAK LULUS)
        $response = $this->actingAs($this->picTpa)
            ->post(route('admin.pic.scores.update'), [
                'active_component_id' => $this->tpaComp->id,
                'scores' => [
                    $app1->id => ['raw_score' => 37],
                    $app2->id => ['raw_score' => 8],
                ],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->tpaComp->id,
            'raw_score' => 37.00,
            'score' => 82.22,
            'result_text' => 'LULUS',
        ]);

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->tpaComp->id,
            'raw_score' => 8.00,
            'score' => 17.78,
            'result_text' => 'TIDAK LULUS',
        ]);

        $sel1 = Selection::where('applicant_id', $app1->id)->first();
        $this->assertEquals(82.22, (float) $sel1->final_score);
    }

    public function test_pic_fisik_can_save_fisik_sheet_columns(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');

        // Input persis sheet Fisik: Score 90, Putaran 8.6, Lebih Jarak 80m, Keterangan MAGANG TRPL
        $response = $this->actingAs($this->picFisik)
            ->post(route('admin.pic.scores.update'), [
                'active_component_id' => $this->fisikComp->id,
                'scores' => [
                    $app1->id => [
                        'score' => 90,
                        'laps' => 8.6,
                        'extra_distance' => '80m',
                        'notes' => 'MAGANG TRPL',
                    ],
                ],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->fisikComp->id,
            'score' => 90.00,
            'laps' => 8.60,
            'extra_distance' => '80m',
            'notes' => 'MAGANG TRPL',
        ]);
    }

    public function test_pic_mcu_can_save_fit_and_fit_with_notes(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');
        $app2 = $this->createApplicant('Siti Nurhaliza', '1.003');

        // Input persis sheet MCU: Hasil 'Fit' atau 'Fit with notes' dan catatan medis
        $response = $this->actingAs($this->picMcu)
            ->post(route('admin.pic.scores.update'), [
                'active_component_id' => $this->mcuComp->id,
                'scores' => [
                    $app1->id => [
                        'result_text' => 'Fit',
                        'notes' => null,
                    ],
                    $app2->id => [
                        'result_text' => 'Fit with notes',
                        'notes' => "Merokok Ya.\nOverweight (BMI: 25.85), Hipertensi derajat-1.",
                    ],
                ],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->mcuComp->id,
            'result_text' => 'Fit',
            'score' => null,
        ]);

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->mcuComp->id,
            'result_text' => 'Fit with notes',
            'score' => null,
        ]);
    }

    public function test_pic_cannot_submit_score_for_unassigned_component(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');

        // Syifa (PIC TPA) mencoba submit nilai untuk komponen FISIK
        $response = $this->actingAs($this->picTpa)
            ->post(route('admin.pic.scores.update'), [
                'active_component_id' => $this->fisikComp->id,
                'scores' => [
                    $app1->id => [
                        'score' => 90,
                    ],
                ],
            ]);

        $response->assertForbidden();
    }

    public function test_admin_can_view_all_components_and_switch_tabs(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pic.index', [
                'admission_wave_id' => $this->wave->id,
            ]));

        $response->assertOk();
        // Admin melihat tabs pemilih pos penilaian
        $response->assertSee('Pilih Pos Penilaian:');
        $response->assertSee('Tes Potensi Akademik');
        $response->assertSee('Tes Fisik');
        $response->assertSee('Tes Kesehatan');

        // Admin beralih ke Tes MCU
        $switchResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.pic.index', [
                'admission_wave_id' => $this->wave->id,
                'component_id' => $this->mcuComp->id,
            ]));

        $switchResponse->assertOk();
        $switchResponse->assertSee('Pos Tes Kesehatan (MCU)');
        $switchResponse->assertSee('Hasil MCU');
        $switchResponse->assertSee('Keterangan (Catatan Medis)');
    }

    public function test_mcu_filters_work(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');
        $app2 = $this->createApplicant('Siti Nurhaliza', '1.003');

        // Rizky: Fit, Siti: Fit with notes
        $sel1 = Selection::create(['applicant_id' => $app1->id]);
        SelectionScore::create([
            'selection_id' => $sel1->id,
            'selection_component_id' => $this->mcuComp->id,
            'result_text' => 'Fit',
        ]);

        $sel2 = Selection::create(['applicant_id' => $app2->id]);
        SelectionScore::create([
            'selection_id' => $sel2->id,
            'selection_component_id' => $this->mcuComp->id,
            'result_text' => 'Fit with notes',
            'notes' => 'Catatan tekanan darah',
        ]);

        // Filter: fit
        $resFit = $this->actingAs($this->picMcu)
            ->get(route('admin.pic.index', [
                'admission_wave_id' => $this->wave->id,
                'score_status' => 'fit',
            ]));

        $resFit->assertOk();
        $resFit->assertSee($app1->full_name);
        $resFit->assertDontSee($app2->full_name);

        // Filter: fit_with_notes
        $resNotes = $this->actingAs($this->picMcu)
            ->get(route('admin.pic.index', [
                'admission_wave_id' => $this->wave->id,
                'score_status' => 'fit_with_notes',
            ]));

        $resNotes->assertOk();
        $resNotes->assertDontSee($app1->full_name);
        $resNotes->assertSee($app2->full_name);
    }

    public function test_clearing_a_score_removes_selection_score_and_recalculates(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');

        // Awalnya punya nilai TPA 85
        $sel = Selection::create(['applicant_id' => $app1->id, 'final_score' => 85.0]);
        SelectionScore::create([
            'selection_id' => $sel->id,
            'selection_component_id' => $this->tpaComp->id,
            'score' => 85.0,
            'raw_score' => 38.25,
            'result_text' => 'LULUS',
        ]);

        // Kosongkan nilai TPA
        $response = $this->actingAs($this->picTpa)
            ->post(route('admin.pic.scores.update'), [
                'active_component_id' => $this->tpaComp->id,
                'scores' => [
                    $app1->id => ['raw_score' => ''],
                ],
            ]);

        $response->assertRedirect();

        $this->assertDatabaseMissing('selection_scores', [
            'selection_component_id' => $this->tpaComp->id,
        ]);

        $sel->refresh();
        $this->assertNull($sel->final_score);
    }

    public function test_pic_tpa_can_download_template_excel(): void
    {
        $this->createApplicant('Rizky Pratama', '1.002');

        $response = $this->actingAs($this->picTpa)
            ->get(route('admin.pic.template', [
                'component_id' => $this->tpaComp->id,
                'admission_wave_id' => $this->wave->id,
            ]));

        $response->assertOk();
        $this->assertTrue(str_contains((string) $response->headers->get('content-disposition'), 'Template_Nilai_TPA'));
    }

    public function test_pic_cannot_download_template_for_unauthorized_component(): void
    {
        // PIC TPA mencoba unduh template FISIK
        $response = $this->actingAs($this->picTpa)
            ->get(route('admin.pic.template', [
                'component_id' => $this->fisikComp->id,
                'admission_wave_id' => $this->wave->id,
            ]));

        $response->assertForbidden();
    }

    public function test_pic_tpa_can_preview_and_confirm_import_tpa_excel(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');
        $app2 = $this->createApplicant('Siti Nurhaliza', '1.003');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('TPA');
        $sheet->setCellValue('A5', 'No');
        $sheet->setCellValue('B5', 'Nomor Peserta');
        $sheet->setCellValue('C5', 'Nama Peserta');
        $sheet->setCellValue('D5', 'Prodi');
        $sheet->setCellValue('E5', 'Skor Aktual');

        $sheet->setCellValue('A6', 1);
        $sheet->setCellValue('B6', '1.002');
        $sheet->setCellValue('C6', 'Rizky Pratama');
        $sheet->setCellValue('E6', 36); // raw 36 -> (36/45)*100 = 80.00 -> LULUS

        $sheet->setCellValue('A7', 2);
        $sheet->setCellValue('B7', '1.003');
        $sheet->setCellValue('C7', 'Siti Nurhaliza');
        $sheet->setCellValue('E7', 9); // raw 9 -> (9/45)*100 = 20.00 -> TIDAK LULUS

        $tempPath = tempnam(sys_get_temp_dir(), 'tpa_test') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);

        $uploadedFile = new UploadedFile($tempPath, 'nilai_tpa.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        // 1. Preview
        $previewRes = $this->actingAs($this->picTpa)
            ->post(route('admin.pic.import.preview'), [
                'component_id' => $this->tpaComp->id,
                'admission_wave_id' => $this->wave->id,
                'file' => $uploadedFile,
            ]);

        $previewRes->assertOk();
        $previewRes->assertSee('Pratinjau Data Nilai Tes Potensi Akademik (TPA)');
        $previewRes->assertSee('Rizky Pratama');
        $previewRes->assertSee('80.00');
        $previewRes->assertSee('LULUS');
        $previewRes->assertSee('Siti Nurhaliza');
        $previewRes->assertSee('20.00');
        $previewRes->assertSee('TIDAK LULUS');

        // 2. Confirm Import
        $rowsPayload = [
            [
                'applicant_id' => $app1->id,
                'is_valid' => true,
                'payload' => [
                    'raw_score' => 36,
                    'score' => 80.0,
                    'result_text' => 'LULUS',
                ],
            ],
            [
                'applicant_id' => $app2->id,
                'is_valid' => true,
                'payload' => [
                    'raw_score' => 9,
                    'score' => 20.0,
                    'result_text' => 'TIDAK LULUS',
                ],
            ],
        ];

        $confirmRes = $this->actingAs($this->picTpa)
            ->post(route('admin.pic.import.confirm'), [
                'component_id' => $this->tpaComp->id,
                'admission_wave_id' => $this->wave->id,
                'verified_rows' => json_encode($rowsPayload),
            ]);

        $confirmRes->assertRedirect(route('admin.pic.index', [
            'component_id' => $this->tpaComp->id,
            'admission_wave_id' => $this->wave->id,
        ]));

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->tpaComp->id,
            'raw_score' => 36,
            'score' => 80.0,
            'result_text' => 'LULUS',
        ]);

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->tpaComp->id,
            'raw_score' => 9,
            'score' => 20.0,
            'result_text' => 'TIDAK LULUS',
        ]);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    public function test_pic_mcu_can_preview_and_confirm_import_mcu_excel(): void
    {
        $app1 = $this->createApplicant('Nabila Putri', '1.004');
        $app2 = $this->createApplicant('Fajar Ramadhan', '1.005');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('MCU');
        $sheet->setCellValue('A1', 'NO');
        $sheet->setCellValue('B1', 'NAMA');
        $sheet->setCellValue('C1', 'NOMOR');
        $sheet->setCellValue('D1', 'MCU');
        $sheet->setCellValue('E1', 'KETERANGAN');

        $sheet->setCellValue('A2', 1);
        $sheet->setCellValue('B2', 'Nabila Putri');
        $sheet->setCellValue('C2', '1.004');
        $sheet->setCellValue('D2', 'Fit');
        $sheet->setCellValue('E2', 'Normal sehat');

        $sheet->setCellValue('A3', 2);
        $sheet->setCellValue('B3', 'Fajar Ramadhan');
        $sheet->setCellValue('C3', '1.005');
        $sheet->setCellValue('D3', 'Fit with notes');
        $sheet->setCellValue('E3', 'Miopi ODS, tensi normal');

        $tempPath = tempnam(sys_get_temp_dir(), 'mcu_test') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);

        $uploadedFile = new UploadedFile($tempPath, 'nilai_mcu.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewRes = $this->actingAs($this->picMcu)
            ->post(route('admin.pic.import.preview'), [
                'component_id' => $this->mcuComp->id,
                'admission_wave_id' => $this->wave->id,
                'file' => $uploadedFile,
            ]);

        $previewRes->assertOk();
        $previewRes->assertSee('Fit');
        $previewRes->assertSee('Fit with notes');
        $previewRes->assertSee('Miopi ODS, tensi normal');

        $rowsPayload = [
            [
                'applicant_id' => $app1->id,
                'is_valid' => true,
                'payload' => [
                    'result_text' => 'Fit',
                    'notes' => 'Normal sehat',
                    'score' => null,
                ],
            ],
            [
                'applicant_id' => $app2->id,
                'is_valid' => true,
                'payload' => [
                    'result_text' => 'Fit with notes',
                    'notes' => 'Miopi ODS, tensi normal',
                    'score' => null,
                ],
            ],
        ];

        $confirmRes = $this->actingAs($this->picMcu)
            ->post(route('admin.pic.import.confirm'), [
                'component_id' => $this->mcuComp->id,
                'admission_wave_id' => $this->wave->id,
                'verified_rows' => json_encode($rowsPayload),
            ]);

        $confirmRes->assertRedirect();

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->mcuComp->id,
            'result_text' => 'Fit',
            'notes' => 'Normal sehat',
        ]);

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->mcuComp->id,
            'result_text' => 'Fit with notes',
            'notes' => 'Miopi ODS, tensi normal',
        ]);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    public function test_pic_fisik_can_preview_and_confirm_import_fisik_excel(): void
    {
        $app1 = $this->createApplicant('Ayu Lestari', '1.006');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('FISIK');
        $sheet->setCellValue('A1', 'NO');
        $sheet->setCellValue('B1', 'NAMA');
        $sheet->setCellValue('C1', 'NO PESERTA');
        $sheet->setCellValue('D1', 'SCORE');
        $sheet->setCellValue('E1', 'Putaran');
        $sheet->setCellValue('F1', 'Lebih Jarak');
        $sheet->setCellValue('G1', 'Keterangan');

        $sheet->setCellValue('A2', 1);
        $sheet->setCellValue('B2', 'Ayu Lestari');
        $sheet->setCellValue('C2', '1.006');
        $sheet->setCellValue('D2', 85);
        $sheet->setCellValue('E2', 8.6);
        $sheet->setCellValue('F2', '80m');
        $sheet->setCellValue('G2', 'MAGANG TRPL');

        $tempPath = tempnam(sys_get_temp_dir(), 'fisik_test') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);

        $uploadedFile = new UploadedFile($tempPath, 'nilai_fisik.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewRes = $this->actingAs($this->picFisik)
            ->post(route('admin.pic.import.preview'), [
                'component_id' => $this->fisikComp->id,
                'admission_wave_id' => $this->wave->id,
                'file' => $uploadedFile,
            ]);

        $previewRes->assertOk();
        $previewRes->assertSee('85');
        $previewRes->assertSee('8.6');
        $previewRes->assertSee('80m');
        $previewRes->assertSee('MAGANG TRPL');

        $rowsPayload = [
            [
                'applicant_id' => $app1->id,
                'is_valid' => true,
                'payload' => [
                    'score' => 85.0,
                    'laps' => 8.6,
                    'extra_distance' => '80m',
                    'notes' => 'MAGANG TRPL',
                ],
            ],
        ];

        $confirmRes = $this->actingAs($this->picFisik)
            ->post(route('admin.pic.import.confirm'), [
                'component_id' => $this->fisikComp->id,
                'admission_wave_id' => $this->wave->id,
                'verified_rows' => json_encode($rowsPayload),
            ]);

        $confirmRes->assertRedirect();

        $this->assertDatabaseHas('selection_scores', [
            'selection_component_id' => $this->fisikComp->id,
            'score' => 85.0,
            'laps' => 8.6,
            'extra_distance' => '80m',
            'notes' => 'MAGANG TRPL',
        ]);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    public function test_admin_and_ketua_spmb_can_view_pic_hub_with_4_test_choices(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');

        // 1. Admin PMB membuka Hub Pos Tes PMB
        $adminRes = $this->actingAs($this->adminUser)
            ->get(route('admin.pic.hub', ['admission_wave_id' => $this->wave->id]));

        $adminRes->assertOk();
        $adminRes->assertSee('Pusat Pos Tes Seleksi PMB');
        $adminRes->assertSee('Tes Potensi Akademik');
        $adminRes->assertSee('Pemeriksaan Kesehatan');
        $adminRes->assertSee('Tes Fisik');
        $adminRes->assertSee('Tes Wawancara');
        $adminRes->assertSee(route('admin.pic.index', ['component' => 'TPA', 'admission_wave_id' => $this->wave->id]));
        $adminRes->assertSee(route('admin.pic.index', ['component' => 'MCU', 'admission_wave_id' => $this->wave->id]));
        $adminRes->assertSee(route('admin.pic.index', ['component' => 'FISIK', 'admission_wave_id' => $this->wave->id]));
        $adminRes->assertSee(route('admin.pic.interview.index', ['admission_wave_id' => $this->wave->id]));

        // 2. Ketua SPMB juga dapat membuka Hub Pos Tes PMB
        $ketuaSpmb = User::factory()->create([
            'name' => 'Ketua SPMB',
            'role' => 'ketua_spmb',
        ]);

        $ketuaRes = $this->actingAs($ketuaSpmb)
            ->get(route('admin.pic.hub', ['admission_wave_id' => $this->wave->id]));

        $ketuaRes->assertOk();
        $ketuaRes->assertSee('Pusat Pos Tes Seleksi PMB');
        $ketuaRes->assertSee('Tes Potensi Akademik');
        $ketuaRes->assertSee('Pemeriksaan Kesehatan');
        $ketuaRes->assertSee('Tes Fisik');
        $ketuaRes->assertSee('Tes Wawancara');
    }

    public function test_pic_module_target_url_in_accessible_modules_points_to_hub_for_admin_and_chair(): void
    {
        $ketuaSpmb = User::factory()->create([
            'name' => 'Ketua SPMB',
            'role' => 'ketua_spmb',
        ]);

        // Cek URL modul PIC untuk Admin
        $adminModules = collect($this->adminUser->accessibleModules())->keyBy('key');
        $this->assertTrue($adminModules->has('pic'));
        $this->assertEquals(route('admin.pic.hub', ['module' => 'pic']), $adminModules['pic']['url']);

        // Cek URL modul PIC untuk Ketua SPMB
        $ketuaModules = collect($ketuaSpmb->accessibleModules())->keyBy('key');
        $this->assertTrue($ketuaModules->has('pic'));
        $this->assertEquals(route('admin.pic.hub', ['module' => 'pic']), $ketuaModules['pic']['url']);

        // Cek URL modul PIC untuk PIC TPA saja (langsung ke input TPA)
        $tpaModules = collect($this->picTpa->accessibleModules())->keyBy('key');
        $this->assertTrue($tpaModules->has('pic'));
        $this->assertEquals(route('admin.pic.index', ['module' => 'pic']), $tpaModules['pic']['url']);
    }

    public function test_selecting_each_test_from_hub_opens_matching_pic_scoring_view(): void
    {
        $app1 = $this->createApplicant('Rizky Pratama', '1.002');

        // Buka Pos TPA
        $tpaRes = $this->actingAs($this->adminUser)
            ->get(route('admin.pic.index', ['component' => 'TPA', 'admission_wave_id' => $this->wave->id]));
        $tpaRes->assertOk();
        $tpaRes->assertSee('Pos Tes Potensi Akademik (TPA)');
        $tpaRes->assertSee($app1->full_name);
        $tpaRes->assertSee('scores[' . $app1->id . '][raw_score]', false);

        // Buka Pos MCU
        $mcuRes = $this->actingAs($this->adminUser)
            ->get(route('admin.pic.index', ['component' => 'MCU', 'admission_wave_id' => $this->wave->id]));
        $mcuRes->assertOk();
        $mcuRes->assertSee('Pos Tes Kesehatan (MCU)');
        $mcuRes->assertSee('scores[' . $app1->id . '][result_text]', false);

        // Buka Pos FISIK
        $fisikRes = $this->actingAs($this->adminUser)
            ->get(route('admin.pic.index', ['component' => 'FISIK', 'admission_wave_id' => $this->wave->id]));
        $fisikRes->assertOk();
        $fisikRes->assertSee('Pos Tes Fisik (FISIK)');
        $fisikRes->assertSee('scores[' . $app1->id . '][laps]', false);

        // Buka Pos WAWANCARA
        $wawancaraRes = $this->actingAs($this->adminUser)
            ->get(route('admin.pic.interview.index', ['admission_wave_id' => $this->wave->id]));
        $wawancaraRes->assertOk();
        $wawancaraRes->assertSee('Pos Wawancara (Live Monitoring)');
        $wawancaraRes->assertSee('Ruangan 1');
        $wawancaraRes->assertSee('Ruangan 2');
    }

    public function test_pic_index_with_component_wawancara_redirects_to_interview_index(): void
    {
        $res = $this->actingAs($this->adminUser)
            ->get(route('admin.pic.index', ['component' => 'WAWANCARA', 'admission_wave_id' => $this->wave->id]));

        $res->assertRedirect(route('admin.pic.interview.index', ['admission_wave_id' => $this->wave->id]));
    }
}
