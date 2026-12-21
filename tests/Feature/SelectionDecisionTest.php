<?php

namespace Tests\Feature;

use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\RefOption;
use App\Models\SelectionComponent;
use App\Models\Setting;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\NimGenerator;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\SelectionScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RegistersApplicants;
use Tests\TestCase;

class SelectionDecisionTest extends TestCase
{
    use RefreshDatabase, RegistersApplicants;

    private SelectionComponent $writtenTest;

    private SelectionComponent $interview;

    protected function setUp(): void
    {
        parent::setUp();

        RefOption::flushCache();
        Setting::flushCache();

        $this->seed([ReferenceSeeder::class, PmbMasterSeeder::class, SelectionScheduleSeeder::class]);

        AdmissionWave::where('code', 'GEL1')->update(['is_active' => true, 'status' => 'open']);

        $this->writtenTest = SelectionComponent::where('code', 'TES_TULIS')->firstOrFail();
        $this->interview = SelectionComponent::where('code', 'WAWANCARA')->firstOrFail();
    }

    private function readyApplicant(array $overrides = []): Applicant
    {
        $secondChoice = array_key_exists('second_study_program_id', $overrides)
            ? $overrides['second_study_program_id']
            : StudyProgram::where('code', 'TRM')->value('id');

        $applicant = $this->registerApplicant($overrides);

        $applicant->update([
            'second_study_program_id' => $secondChoice,
            'document_status' => 'valid',
            'payment_status' => 'valid',
        ]);

        return $applicant->refresh();
    }

    public function test_admin_scores_per_component_and_accepts_at_second_choice(): void
    {
        $admin = User::factory()->create();
        $applicant = $this->readyApplicant();

        $this->actingAs($admin, 'web')
            ->get(route('admin.selections.show', $applicant->registration_number))
            ->assertOk()
            ->assertSee('Tes Tertulis')
            ->assertSee('Wawancara')
            ->assertSee('Diterima di Pilihan 2')
            ->assertSee('name="scores[' . $this->writtenTest->id . ']"', false);

        // Bobot seeder 60/40: 80 * 0.6 + 70 * 0.4 = 76.
        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.decide', $applicant), [
                'scores' => [$this->writtenTest->id => 80, $this->interview->id => 70],
                'decision' => 'diterima_2',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Camaba diterima di pilihan 2 (TRM) dan invoice daftar ulang dibuat.');

        $applicant->refresh();
        $this->assertSame('diterima', $applicant->selection_status);
        $this->assertSame(StudyProgram::where('code', 'TRM')->value('id'), $applicant->accepted_study_program_id);
        $this->assertSame(2, $applicant->acceptedChoice());
        $this->assertSame('76.00', $applicant->selection->final_score);
        $this->assertCount(2, $applicant->selection->scores);
        $this->assertTrue(Invoice::where('applicant_id', $applicant->id)->where('type', 're_registration')->exists());

        // Camaba hanya melihat hasil dan prodi tempat diterima, tanpa nilai.
        $this->actingAs($applicant, 'applicant')
            ->get(route('camaba.status-seleksi'))
            ->assertOk()
            ->assertSee('Diterima di Program Studi')
            ->assertSee('Pilihan 2')
            ->assertDontSee('76.00')
            ->assertDontSee('Nilai Akhir');
    }

    public function test_scores_only_keep_status_and_empty_score_is_removed(): void
    {
        $admin = User::factory()->create();
        $applicant = $this->readyApplicant();

        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.scores', $applicant), [
                'scores' => [$this->writtenTest->id => 90, $this->interview->id => 60],
            ])
            ->assertSessionHas('success');

        $this->assertSame('78.00', $applicant->selection()->value('final_score'));
        $this->assertSame('belum_diseleksi', $applicant->refresh()->selection_status);

        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.scores', $applicant), [
                'scores' => [$this->writtenTest->id => 90, $this->interview->id => ''],
            ]);

        $this->assertSame('90.00', $applicant->selection()->value('final_score'));
        $this->assertSame(1, $applicant->selection->scores()->count());

        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.scores', $applicant), ['scores' => [$this->writtenTest->id => 120]])
            ->assertSessionHasErrors('scores.' . $this->writtenTest->id);
    }

    public function test_decision_guards(): void
    {
        $admin = User::factory()->create();
        $noSecondChoice = $this->readyApplicant(['email' => 'satu@example.com', 'second_study_program_id' => null]);

        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.decide', $noSecondChoice), ['decision' => 'diterima_2'])
            ->assertSessionHasErrors();

        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.decide', $noSecondChoice), ['decision' => 'ditolak'])
            ->assertSessionHasErrors('note');

        $this->assertSame('belum_diseleksi', $noSecondChoice->refresh()->selection_status);

        // Setelah ada pembayaran daftar ulang, prodi diterima tidak dapat dipindah.
        $applicant = $this->readyApplicant(['email' => 'dua@example.com']);

        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.decide', $applicant), ['decision' => 'diterima_1'])
            ->assertSessionHasNoErrors();

        $applicant->reRegistrationInvoice()->update(['status' => 'paid']);

        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.decide', $applicant), ['decision' => 'diterima_2'])
            ->assertSessionHasErrors();

        $this->assertSame($applicant->study_program_id, $applicant->refresh()->accepted_study_program_id);
    }

    public function test_nim_uses_accepted_study_program(): void
    {
        $applicant = $this->readyApplicant();

        $this->actingAs(User::factory()->create(), 'web')
            ->patch(route('admin.selections.decide', $applicant), ['decision' => 'diterima_2']);

        $invoice = $applicant->reRegistrationInvoice()->firstOrFail();

        Payment::create([
            'applicant_id' => $applicant->id,
            'invoice_id' => $invoice->id,
            'payment_number' => 'PAY/DU/1',
            'transfer_date' => '2027-04-05',
            'amount' => $invoice->total_amount,
            'status' => 'valid',
            'verified_at' => now(),
        ]);
        $applicant->update(['re_registration_status' => 'daftar_ulang_valid']);

        NimGenerator::generate($applicant->pmbYear);

        $this->assertStringStartsWith(StudyProgram::where('code', 'TRM')->value('nim_code'), $applicant->refresh()->nim);
    }

    public function test_unuploaded_documents_applicant_can_be_processed_if_paid(): void
    {
        $admin = User::factory()->create();
        $applicant = $this->registerApplicant([
            'email' => 'unuploaded@example.com',
            'full_name' => 'Fajar Ramadhan',
        ]);

        // Berkas belum diupload, tapi formulir sudah bayar valid
        $applicant->update([
            'document_status' => 'belum_upload',
            'payment_status' => 'valid',
            'selection_status' => 'belum_diseleksi',
        ]);

        // Halaman indeks memperbolehkan proses via modal
        $this->actingAs($admin, 'web')
            ->get(route('admin.selections.index'))
            ->assertOk()
            ->assertSee('FAJAR RAMADHAN')
            ->assertSee('Proses')
            ->assertSee($applicant->registration_number)
            ->assertDontSee('Belum Siap');

        // Admin dapat memutuskan seleksi meskipun berkas belum diupload
        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.decide', $applicant), [
                'decision' => 'diterima_1',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame('diterima', $applicant->refresh()->selection_status);
        $this->assertTrue(Invoice::where('applicant_id', $applicant->id)->where('type', 're_registration')->exists());
    }

    public function test_selections_table_hides_nilai_akhir_and_shows_pleno_recommendation(): void
    {
        $admin = User::factory()->create();
        $prodiTrpl = StudyProgram::where('code', 'TRPL')->first();

        $app1 = $this->registerApplicant(['email' => 'pleno1@example.com', 'full_name' => 'Ayu Lestari']);
        $app1->update([
            'payment_status' => 'valid',
            'selection_status' => 'belum_diseleksi',
        ]);
        $sel1 = \App\Models\Selection::create([
            'applicant_id' => $app1->id,
            'pleno_status' => 'lolos',
            'pleno_study_program_id' => $prodiTrpl->id,
            'final_score' => 88.50,
        ]);

        $app2 = $this->registerApplicant(['email' => 'pleno2@example.com', 'full_name' => 'Dimas Aditya']);
        $app2->update([
            'payment_status' => 'valid',
            'selection_status' => 'belum_diseleksi',
        ]);
        $sel2 = \App\Models\Selection::create([
            'applicant_id' => $app2->id,
            'pleno_status' => 'cadangan',
        ]);

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.selections.index'));

        $response->assertOk();
        // Kolom Nilai Akhir tidak ada
        $response->assertDontSee('Nilai Akhir');
        // Urutan header kolom sesuai permintaan
        $response->assertSeeInOrder(['No', 'Peserta', 'Asal Sekolah', 'Pilihan Prodi', 'Kelas', 'Administrasi', 'Jalur Daftar', 'Status Seleksi', 'Aksi']);
        // Desktop: tabel seleksi tanpa scroll horizontal; scroll hanya di layar < xl agar halaman HP tidak ikut melebar
        $this->assertDoesNotMatchRegularExpression('/(?<![:\w-])overflow-x-auto/', $response->getContent());
        $response->assertSee('max-xl:overflow-x-auto', false);
        // Rekomendasi pleno tampil
        $response->assertSee('Rekomendasi diterima (TRPL)');
        $response->assertSee('Rekomendasi cadangan');
        // Tombol sinkron tampil
        $response->assertSee('Sinkron dari Hasil Pleno');
    }

    public function test_sync_from_pleno_automatically_updates_selection_and_creates_invoice(): void
    {
        $admin = User::factory()->create();
        $prodiTrpl = StudyProgram::where('code', 'TRPL')->first();

        // 1. Peserta Rekomendasi Lolos
        $appLolos = $this->registerApplicant(['email' => 'sync1@example.com', 'full_name' => 'Peserta Lolos Pleno']);
        $appLolos->update(['payment_status' => 'valid', 'selection_status' => 'belum_diseleksi']);
        \App\Models\Selection::create([
            'applicant_id' => $appLolos->id,
            'pleno_status' => 'lolos',
            'pleno_study_program_id' => $prodiTrpl->id,
            'pleno_notes' => 'Lolos TRPL rekomendasi pleno',
        ]);

        // 2. Peserta Rekomendasi Cadangan
        $appCadangan = $this->registerApplicant(['email' => 'sync2@example.com', 'full_name' => 'Peserta Cadangan Pleno']);
        $appCadangan->update(['payment_status' => 'valid', 'selection_status' => 'belum_diseleksi']);
        \App\Models\Selection::create([
            'applicant_id' => $appCadangan->id,
            'pleno_status' => 'cadangan',
        ]);

        // 3. Peserta Rekomendasi Tidak Lolos
        $appTolak = $this->registerApplicant(['email' => 'sync3@example.com', 'full_name' => 'Peserta Tolak Pleno']);
        $appTolak->update(['payment_status' => 'valid', 'selection_status' => 'belum_diseleksi']);
        \App\Models\Selection::create([
            'applicant_id' => $appTolak->id,
            'pleno_status' => 'tidak_lolos',
        ]);

        // Jalankan Sinkronisasi dari Pleno
        $response = $this->actingAs($admin, 'web')
            ->post(route('admin.selections.sync-pleno'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verifikasi hasil sinkron
        $appLolos->refresh();
        $this->assertSame('diterima', $appLolos->selection_status);
        $this->assertSame($prodiTrpl->id, $appLolos->accepted_study_program_id);
        $this->assertTrue(Invoice::where('applicant_id', $appLolos->id)->where('type', 're_registration')->exists());

        // Catatan pleno bersifat internal: tidak disalin ke catatan yang dibaca camaba.
        $this->assertNull($appLolos->selection->note);
        foreach (['camaba.status-seleksi', 'camaba.hasil-seleksi'] as $page) {
            $this->actingAs($appLolos, 'applicant')->get(route($page))->assertOk()->assertDontSee('rekomendasi pleno');
        }
        $this->actingAs($admin, 'web')->get(route('admin.selections.index'))->assertDontSee('Salin dari catatan pleno');

        $appCadangan->refresh();
        $this->assertSame('cadangan', $appCadangan->selection_status);

        $appTolak->refresh();
        $this->assertSame('ditolak', $appTolak->selection_status);
    }

    public function test_modal_decision_preserves_existing_scores_and_sets_status(): void
    {
        $admin = User::factory()->create();
        $applicant = $this->readyApplicant(['full_name' => 'Budi Santoso']);
        $prodiTrpl = StudyProgram::where('code', 'TRPL')->first();

        // Camaba sudah memiliki nilai dari pleno / PIC
        $selection = \App\Models\Selection::create([
            'applicant_id' => $applicant->id,
            'final_score' => 85.00,
            'pleno_status' => 'lolos',
            'pleno_study_program_id' => $prodiTrpl->id,
        ]);
        $selection->scores()->create([
            'selection_component_id' => $this->writtenTest->id,
            'score' => 90.00,
        ]);

        // Submit form keputusan dari modal (TANPA mengirim field scores)
        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.decide', $applicant), [
                'decision' => 'diterima_1',
                'note' => 'Keputusan melalui modal',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $applicant->refresh();
        $this->assertSame('diterima', $applicant->selection_status);
        $this->assertSame($applicant->study_program_id, $applicant->accepted_study_program_id);

        // Pastikan nilai tes yang sudah ada TIDAK terhapus
        $selection->refresh();
        $this->assertSame('85.00', $selection->final_score);
        $this->assertCount(1, $selection->scores);
        $this->assertSame('90.00', (string) $selection->scores->first()->score);
    }

    public function test_saving_decision_from_detail_page_keeps_pic_results(): void
    {
        $admin = User::factory()->create();
        $applicant = $this->readyApplicant();
        $component = fn (string $code) => SelectionComponent::firstOrCreate(['code' => $code], ['name' => $code, 'weight' => 10, 'sort_order' => 9, 'is_active' => true]);
        [$mcu, $tpa, $fisik] = [$component('MCU'), $component('TPA'), $component('FISIK')];

        $selection = \App\Models\Selection::create(['applicant_id' => $applicant->id]);
        $selection->scores()->create(['selection_component_id' => $mcu->id, 'score' => null, 'result_text' => 'Fit with notes', 'notes' => 'Buta warna parsial']);
        $selection->scores()->create(['selection_component_id' => $tpa->id, 'score' => 80, 'raw_score' => 36, 'result_text' => 'LULUS']);
        $selection->scores()->create(['selection_component_id' => $fisik->id, 'score' => 70, 'laps' => 6, 'notes' => 'Sempat berhenti']);

        $this->actingAs($admin, 'web')
            ->get(route('admin.selections.show', $applicant->registration_number))
            ->assertOk()
            ->assertSee('Fit with notes')
            ->assertDontSee('name="scores[' . $mcu->id . ']"', false);

        $this->actingAs($admin, 'web')
            ->patch(route('admin.selections.decide', $applicant), [
                'decision' => 'diterima_1',
                'scores' => [$mcu->id => '', $tpa->id => '60', $fisik->id => ''],
            ])
            ->assertSessionHasNoErrors();

        $scores = $selection->scores()->get()->keyBy('selection_component_id');
        $this->assertSame('Fit with notes', $scores[$mcu->id]->result_text);
        $this->assertSame('Buta warna parsial', $scores[$mcu->id]->notes);
        $this->assertSame('27.00', $scores[$tpa->id]->raw_score);
        $this->assertNull($scores[$fisik->id]->score);
        $this->assertSame('Sempat berhenti', $scores[$fisik->id]->notes);
    }

    public function test_sync_from_pleno_keeps_manual_decision_until_pleno_changes(): void
    {
        $admin = User::factory()->create();
        $applicant = $this->readyApplicant();
        $applicant->update(['selection_attendance' => 'hadir']);
        $savePleno = fn (string $status) => $this->actingAs($admin, 'web')->post(route('admin.spmb.pleno.update-batch'), [
            'decisions' => [['applicant_id' => $applicant->id, 'pleno_status' => $status]],
        ]);
        $sync = fn () => $this->actingAs($admin, 'web')->post(route('admin.selections.sync-pleno'));

        $savePleno('cadangan');
        $sync();
        $this->assertSame('cadangan', $applicant->refresh()->selection_status);

        // Keputusan manual bertahan walau tombol sinkron ditekan lagi dan tabel pleno disimpan ulang tanpa perubahan.
        $this->travel(5)->minutes();
        $this->actingAs($admin, 'web')->patch(route('admin.selections.decide', $applicant), ['decision' => 'diterima_1']);
        $this->travel(5)->minutes();
        $savePleno('cadangan');
        $sync()->assertSessionHas('success', fn ($message) => str_contains($message, '1 peserta tetap memakai keputusan manual'));
        $this->assertSame('diterima', $applicant->refresh()->selection_status);
        $this->assertSame('unpaid', $applicant->reRegistrationInvoice()->value('status'));

        // Hasil pleno yang benar-benar diubah setelahnya diterapkan.
        $this->travel(5)->minutes();
        $savePleno('tidak_lolos');
        $sync();
        $this->assertSame('ditolak', $applicant->refresh()->selection_status);
        $this->assertSame('cancelled', $applicant->reRegistrationInvoice()->value('status'));
    }

    public function test_sync_from_pleno_requires_achievement_level_for_prestasi(): void
    {
        $admin = User::factory()->create();
        $applicant = $this->readyApplicant();
        $applicant->update(['registration_path' => 'prestasi']);
        \App\Models\Selection::create(['applicant_id' => $applicant->id, 'pleno_status' => 'lolos']);

        $this->actingAs($admin, 'web')->post(route('admin.selections.sync-pleno'))
            ->assertSessionHasErrors();
        $this->assertSame('belum_diseleksi', $applicant->refresh()->selection_status);
        $this->assertFalse($applicant->reRegistrationInvoice()->exists());

        $level = \App\Models\AchievementLevel::create(['name' => 'Juara Nasional', 'spi_amount' => 1000000, 'sort_order' => 1, 'is_active' => true]);
        $applicant->update(['achievement_level_id' => $level->id]);

        $this->actingAs($admin, 'web')->post(route('admin.selections.sync-pleno'))->assertSessionHasNoErrors();
        $this->assertSame('diterima', $applicant->refresh()->selection_status);
    }

    public function test_moving_path_reprices_unpaid_re_registration_invoice(): void
    {
        $admin = User::factory()->create();
        $applicant = $this->readyApplicant();
        $fee = \App\Models\FeeComponent::where('type', 're_registration')->where('is_active', true)->firstOrFail();
        \App\Models\FeeComponentPathAmount::updateOrCreate(
            ['fee_component_id' => $fee->id, 'registration_path_id' => \App\Models\RegistrationPath::forCode('undangan')->id],
            ['amount' => 1234000]
        );
        $move = fn (string $path) => $this->actingAs($admin, 'web')->patch(route('admin.applicants.move-path', $applicant->registration_number), [
            'registration_path' => $path,
            'class_type_id' => $applicant->class_type_id,
        ]);

        $this->actingAs($admin, 'web')->patch(route('admin.selections.decide', $applicant), ['decision' => 'diterima_1']);
        $move('undangan')->assertSessionHas('success', fn ($message) => str_contains($message, 'Tagihan daftar ulang disesuaikan'));

        $invoice = $applicant->reRegistrationInvoice()->with('items')->firstOrFail();
        $this->assertSame(1234000.0, (float) $invoice->items->firstWhere('fee_component_id', $fee->id)->amount);
        $this->assertSame((float) $invoice->items->sum('subtotal'), (float) $invoice->total_amount);
        $this->assertSame('unpaid', $invoice->status);

        // Setelah ada pembayaran, jalur dan nominalnya terkunci.
        $invoice->update(['status' => 'partial']);
        $move('umum')->assertSessionHasErrors();
        $this->assertSame('undangan', $applicant->refresh()->registration_path);
    }

    public function test_re_registration_table_is_compact(): void
    {
        $admin = User::factory()->create();
        $applicant = $this->readyApplicant();
        $this->actingAs($admin, 'web')->patch(route('admin.selections.decide', $applicant), ['decision' => 'diterima_1']);
        $invoice = $applicant->reRegistrationInvoice()->firstOrFail();

        $this->actingAs($admin, 'web')->get(route('admin.re-registrations.index'))
            ->assertOk()
            ->assertSee($applicant->registration_number)
            ->assertDontSee($invoice->invoice_number)
            ->assertSee('Belum DU')
            ->assertSee('Rincian pembayaran')
            ->assertSee(route('admin.applicants.show', $applicant->registration_number), false);

        // Ketua SPMB tidak bisa membuka data camaba, jadi tautannya tidak ditampilkan.
        $this->actingAs(User::factory()->selectionChair()->create(), 'web')->get(route('admin.re-registrations.index'))
            ->assertOk()
            ->assertDontSee(route('admin.applicants.show', $applicant->registration_number), false);
    }
}
