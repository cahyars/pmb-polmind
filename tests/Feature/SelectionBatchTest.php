<?php

namespace Tests\Feature;

use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\DocumentType;
use App\Models\Payment;
use App\Models\RefOption;
use App\Models\Selection;
use App\Models\SelectionBatch;
use App\Models\SelectionComponent;
use App\Models\SelectionSchedule;
use App\Models\Setting;
use App\Models\User;
use App\Services\SelectionGroups;
use App\Services\SelectionNumber;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\RegistersApplicants;
use Tests\TestCase;

class SelectionBatchTest extends TestCase
{
    use RefreshDatabase, RegistersApplicants;

    private AdmissionWave $wave;

    private User $chair;

    private SelectionComponent $tpa;

    private SelectionComponent $interview;

    protected function setUp(): void
    {
        parent::setUp();

        RefOption::flushCache();
        Setting::flushCache();

        $this->seed([ReferenceSeeder::class, PmbMasterSeeder::class]);

        $this->wave = AdmissionWave::where('code', 'GEL1')->firstOrFail();
        $this->wave->update(['is_active' => true, 'status' => 'open']);
        $this->chair = User::factory()->selectionChair()->create();

        SelectionComponent::query()->delete();
        $this->tpa = SelectionComponent::create(['code' => 'TPA', 'name' => 'Tes TPA', 'weight' => 1, 'sort_order' => 1, 'is_active' => true]);
        $this->interview = SelectionComponent::create(['code' => 'WAWANCARA', 'name' => 'Interview', 'weight' => 1, 'sort_order' => 2, 'is_active' => true]);
    }

    /**
     * @return list<Applicant>
     */
    private function paidApplicants(int $count): array
    {
        return array_map(function (int $index) {
            $applicant = $this->registerApplicant(['email' => "peserta{$index}@example.com", 'full_name' => "Peserta Nomor{$index}"]);
            // Berkas sengaja belum diunggah: tidak menghalangi tes maupun pleno.
            $applicant->update(['payment_status' => 'valid']);

            return $applicant->fresh();
        }, range(1, $count));
    }

    private function addBatch(array $data = []): SelectionBatch
    {
        $this->actingAs($this->chair, 'web')
            ->post(route('admin.spmb.batches.store', $this->wave), $data)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        return $this->wave->selectionBatches()->get()->last();
    }

    private function mark(Applicant $applicant, string $attendance)
    {
        return $this->actingAs($this->chair, 'web')->from(route('admin.spmb.batches.index'))
            ->patch(route('admin.spmb.batches.attendance', $applicant->fresh()->selection_batch_id), ['applicants' => [$applicant->id], 'attendance' => $attendance]);
    }

    private function moveTo(SelectionBatch $batch, Applicant ...$applicants)
    {
        return $this->actingAs($this->chair, 'web')->from(route('admin.spmb.batches.index'))
            ->patch(route('admin.spmb.batches.move', $this->wave), ['applicants' => array_map(fn ($applicant) => $applicant->id, $applicants), 'target' => $batch->id]);
    }

    private function score(Applicant $applicant, SelectionComponent $component, float $score = 80): void
    {
        Selection::firstOrCreate(['applicant_id' => $applicant->id])->scores()->create(['selection_component_id' => $component->id, 'score' => $score]);
    }

    public function test_wave_is_split_into_batches_with_their_own_number_ranges(): void
    {
        $applicants = $this->paidApplicants(5);
        $applicants[4]->education->update(['school_name' => 'SMKS MITRA INDUSTRI MM2100']);
        $numbers = fn () => array_map(fn (Applicant $applicant) => $applicant->fresh()->selection_number, $applicants);

        $second = $this->addBatch();
        $this->assertSame(['Batch 2', 201], [$second->name, $second->number_start]);

        // Batch 1 dibatasi 2 peserta, sisanya masuk Batch 2 dengan range sendiri.
        $this->actingAs($this->chair, 'web')->post(route('admin.spmb.numbers.assign', $this->wave), ['batch' => $this->wave->firstBatch()->id, 'jumlah' => 2])
            ->assertSessionHas('success', '2 pendaftar umum Gelombang 1 Batch 1 mendapat nomor peserta baru.');
        $this->actingAs($this->chair, 'web')->post(route('admin.spmb.numbers.assign', $this->wave), ['batch' => $second->id]);
        $this->actingAs($this->chair, 'web')->post(route('admin.spmb.numbers.assign', $this->wave), ['batch' => $second->id, 'jenis' => 'mitra']);
        $this->assertSame(['1.001', '1.002', '1.201', '1.202', '1.301'], $numbers());

        // Susun ulang satu batch tidak menyentuh batch lain.
        $this->assertSame(2, SelectionNumber::renumber($second));
        $this->assertSame(['1.001', '1.002', '1.201', '1.202', '1.301'], $numbers());

        // Kelompok dan daftar hadir per batch.
        SelectionGroups::createDefaults($second);
        SelectionGroups::distribute($second, true);
        $this->assertNull($applicants[0]->fresh()->selection_group_id);
        $this->assertSame($second->id, $applicants[2]->fresh()->selectionGroup->selection_batch_id);
        $this->actingAs($this->chair, 'web')->get(route('admin.spmb.prints.attendance', ['gelombang' => $this->wave->id, 'batch' => $second->id]))
            ->assertOk()->assertSee('Batch 2')->assertSee('1.201')->assertDontSee('1.001');

        // Batch ketiga dan batas penghapusan.
        $this->assertSame(401, SelectionNumber::nextRangeStart($this->wave));
        $makeup = $this->addBatch(['is_makeup' => 1]);
        $this->assertSame('Tes Susulan', $makeup->name);
        $this->actingAs($this->chair, 'web')->delete(route('admin.spmb.batches.destroy', $second))->assertSessionHasErrors();
        $this->actingAs($this->chair, 'web')->delete(route('admin.spmb.batches.destroy', $makeup))->assertSessionHas('success');
        $this->assertSame(2, $this->wave->selectionBatches()->count());

        $this->actingAs(User::factory()->operator()->create(), 'web')->get(route('admin.spmb.batches.index'))->assertForbidden();
    }

    public function test_absent_participant_moves_to_the_next_batch_with_a_new_number(): void
    {
        [$present, $absent, $unscheduled] = $this->paidApplicants(3);
        $first = $this->wave->firstBatch();
        SelectionNumber::assignMissing($first, limit: 2);
        $this->score($present, $this->tpa);
        $this->score($present, $this->interview);

        $this->mark($absent, 'tidak_hadir')->assertSessionHasNoErrors();
        // Yang sudah punya nilai tidak bisa ditandai tidak hadir.
        $this->mark($present, 'tidak_hadir')->assertSessionHasErrors();
        $this->assertNull($present->fresh()->selection_attendance);

        $second = $this->addBatch();
        $this->moveTo($second, $absent, $present)->assertSessionHas('success')->assertSessionHasErrors();

        $absent->refresh();
        $this->assertSame([$second->id, '1.201', null], [$absent->selection_batch_id, $absent->selection_number, $absent->selection_attendance]);
        $this->assertSame($first->id, $present->fresh()->selection_batch_id);
        $history = $absent->selectionBatchHistories()->sole();
        $this->assertSame(['Batch 1', '1.002', 'tidak_hadir'], [$history->batch_name, $history->selection_number, $history->attendance]);

        // Nomor lama peserta susulan tidak diberikan ke orang lain.
        SelectionNumber::assignMissing($first);
        $this->assertSame('1.003', $unscheduled->fresh()->selection_number);

        $this->actingAs($this->chair, 'web')->get(route('admin.spmb.batches.index', ['gelombang' => $this->wave->id, 'batch' => $second->id]))
            ->assertOk()->assertSee('Susulan dari')->assertSee('1.002, tidak hadir');
    }

    public function test_pleno_lists_untested_participants_separately_without_document_status(): void
    {
        [$tested, $absent, $partial, $unscheduled] = $this->paidApplicants(4);
        SelectionNumber::assignMissing($this->wave->firstBatch(), limit: 3);
        $this->score($tested, $this->tpa);
        $this->score($partial, $this->tpa);
        $this->mark($absent, 'tidak_hadir');
        $this->mark($partial, 'sebagian');

        $this->actingAs($this->chair, 'web')->get(route('admin.spmb.pleno.index'))
            ->assertOk()
            ->assertSee('PESERTA NOMOR1')
            ->assertDontSee('PESERTA NOMOR2')
            ->assertDontSee('PESERTA NOMOR3')
            ->assertDontSee('PESERTA NOMOR4')
            ->assertDontSeeText('belum valid');

        $this->actingAs($this->chair, 'web')->get(route('admin.spmb.pleno.index', ['bagian' => 'belum']))
            ->assertOk()
            ->assertSee('Tidak hadir (1)')
            ->assertSee('Tes belum lengkap (1)')
            ->assertSee('Belum: Interview')
            ->assertSee('Belum dijadwalkan (1)')
            ->assertDontSee('PESERTA NOMOR1');

        $this->actingAs($this->chair, 'web')->get(route('admin.spmb.pleno.index', ['bagian' => 'belum', 'alasan' => 'absent']))
            ->assertSee('PESERTA NOMOR2')->assertDontSee('PESERTA NOMOR3');

        // Yang belum tes tidak bisa diputuskan, yang sudah tes bisa walau berkasnya belum ada.
        $this->actingAs($this->chair, 'web')->from(route('admin.spmb.pleno.index'))->post(route('admin.spmb.pleno.update-batch'), ['decisions' => [
            ['applicant_id' => $tested->id, 'pleno_status' => 'lolos'],
            ['applicant_id' => $absent->id, 'pleno_status' => 'lolos'],
        ]])->assertSessionHas('success')->assertSessionHasErrors();
        $this->assertSame('lolos', $tested->selection()->value('pleno_status'));
        $this->assertNull($absent->selection()->value('pleno_status'));

        // Peserta parsial melengkapi tes di batch berikutnya; nilai lamanya tetap dipakai.
        $second = $this->addBatch();
        $this->moveTo($second, $partial)->assertSessionHas('success');
        $this->actingAs($this->chair, 'web')->get(route('admin.spmb.pleno.index', ['bagian' => 'belum', 'alasan' => 'waiting']))->assertSee('PESERTA NOMOR3')->assertSee('Belum: Interview');
        $this->score($partial, $this->interview);
        $this->actingAs($this->chair, 'web')->get(route('admin.spmb.pleno.index', ['selection_batch_id' => $second->id]))->assertSee('PESERTA NOMOR3');

        $export = $this->actingAs($this->chair, 'web')->get(route('admin.spmb.pleno.export', ['admission_wave_id' => $this->wave->id]));
        $path = tempnam(sys_get_temp_dir(), 'pleno') . '.xlsx';
        file_put_contents($path, $export->streamedContent());
        $sheet = IOFactory::load($path)->getSheetByName('Belum Tes Seleksi');
        $this->assertSame(['1.002', 'PESERTA NOMOR2'], [$sheet->getCell('B2')->getValue(), mb_strtoupper($sheet->getCell('C2')->getValue())]);
        $this->assertSame('Tidak hadir', $sheet->getCell('H2')->getValue());
    }

    public function test_applicant_and_pic_only_see_their_own_batch(): void
    {
        [$a, $b, $c] = $this->paidApplicants(3);
        $first = $this->wave->firstBatch();
        $second = $this->addBatch();
        $schedule = fn (SelectionBatch $batch, string $date, string $room) => SelectionSchedule::create([
            'admission_wave_id' => $this->wave->id, 'selection_batch_id' => $batch->id, 'selection_component_id' => $this->tpa->id, 'test_date' => $date, 'location' => $room,
        ]);
        $schedule($first, now()->subDays(3)->toDateString(), 'Ruang Satu');
        $schedule($second, now()->addDays(4)->toDateString(), 'Ruang Dua');

        $this->actingAs($this->chair, 'web')->put(route('admin.spmb.schedules.timeline', $this->wave), [
            'batch' => $second->id, 'announcement_date' => '2027-03-01', 're_registration_start_date' => '2027-03-02', 're_registration_end_date' => '2027-03-12',
        ])->assertSessionHasNoErrors();
        $this->assertNotSame('2027-03-01', $this->wave->fresh()->announcement_date?->toDateString());

        SelectionNumber::assignMissing($first, limit: 1);
        SelectionNumber::assignMissing($second, limit: 1);

        $page = fn (Applicant $applicant) => $this->actingAs($applicant->fresh(), 'applicant')->get(route('camaba.status-seleksi'))->assertOk();
        $page($a)->assertSee('Ruang Satu')->assertDontSee('Ruang Dua');
        $page($b)->assertSee('Ruang Dua')->assertSee('01/03/2027')->assertDontSee('Ruang Satu');
        $page($c)->assertSee('Anda belum dijadwalkan tes')->assertDontSee('Ruang Satu')->assertDontSee('Ruang Dua');

        // Default halaman PIC: batch yang tesnya belum lewat. Berkas yang belum ada tidak menyembunyikan peserta.
        $admin = User::factory()->create();
        $this->actingAs($admin, 'web')->get(route('admin.pic.index', ['component' => 'TPA']))->assertSee('1.201')->assertDontSee('1.001');
        $this->actingAs($admin, 'web')->get(route('admin.pic.index', ['component' => 'TPA', 'selection_batch_id' => 'all']))->assertSee('1.201')->assertSee('1.001');

        // Batas daftar ulang mengikuti batch.
        $this->travelTo('2027-03-03');
        $this->actingAs($admin, 'web')->patch(route('admin.selections.decide', $b), ['decision' => 'diterima_1']);
        $this->assertSame('2027-03-12', $b->reRegistrationInvoice()->first()->due_date->toDateString());
    }

    public function test_re_registration_is_completed_only_after_documents_are_accepted(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        [$applicant] = $this->paidApplicants(1);
        $this->actingAs($admin, 'web')->patch(route('admin.selections.decide', $applicant), ['decision' => 'diterima_1']);

        $invoice = $applicant->reRegistrationInvoice()->firstOrFail();
        $payment = Payment::create([
            'applicant_id' => $applicant->id, 'invoice_id' => $invoice->id, 'payment_number' => 'PAY/DU/1',
            'amount' => $invoice->total_amount, 'transfer_date' => now(), 'status' => 'waiting_verification',
        ]);
        $this->actingAs($admin, 'web')->patch(route('admin.payments.accept', $payment));

        $this->assertSame('paid', $invoice->refresh()->status);
        $this->assertSame('menunggu_verifikasi', $applicant->refresh()->re_registration_status);
        $this->actingAs($admin, 'web')->patch(route('admin.re-registrations.validate', $applicant->reRegistration))->assertSessionHasErrors();
        $this->actingAs($applicant, 'applicant')->get(route('camaba.re-registration.index'))->assertOk()->assertSee('Lengkapi berkas untuk menyelesaikan daftar ulang');

        // Berkas terakhir diterima: daftar ulang selesai otomatis.
        foreach (DocumentType::where('is_active', true)->where('is_required', true)->get() as $type) {
            $path = "applicant-documents/{$type->code}.pdf";
            Storage::disk('local')->put($path, 'isi');
            ApplicantDocument::updateOrCreate(
                ['applicant_id' => $applicant->id, 'document_type_id' => $type->id],
                ['file_name' => 'a.pdf', 'file_path' => $path, 'status' => 'menunggu_verifikasi']
            );
        }
        $this->actingAs($admin, 'web')->patch(route('admin.documents.accept-all', $applicant->registration_number))->assertSessionHas('success');

        $this->assertSame('daftar_ulang_valid', $applicant->refresh()->re_registration_status);
        $this->assertSame('valid', $applicant->reRegistration()->value('status'));
    }
}
