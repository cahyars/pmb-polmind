<?php

namespace Tests\Feature;

use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\RefOption;
use App\Models\Selection;
use App\Models\SelectionComponent;
use App\Models\SelectionSchedule;
use App\Models\Setting;
use App\Models\User;
use App\Services\SelectionNumber;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\RegistersApplicants;
use Tests\TestCase;

class SelectionDashboardTest extends TestCase
{
    use RefreshDatabase, RegistersApplicants;

    private AdmissionWave $wave;

    protected function setUp(): void
    {
        parent::setUp();

        RefOption::flushCache();
        Setting::flushCache();

        $this->seed([ReferenceSeeder::class, PmbMasterSeeder::class]);

        $this->wave = AdmissionWave::where('code', 'GEL1')->firstOrFail();
        $this->wave->update(['is_active' => true, 'status' => 'open']);

        SelectionComponent::query()->delete();
        foreach (['TPA' => 'TPA', 'MCU' => 'MCU'] as $code => $name) {
            SelectionComponent::create(['code' => $code, 'name' => $name, 'weight' => 1, 'sort_order' => count(SelectionComponent::all()) + 1, 'is_active' => true]);
        }
    }

    /**
     * Empat peserta bayar formulir (tiga bernomor) dan satu yang belum bayar. Tes batch 1 kemarin:
     * peserta 1 lengkap & lolos pleno, peserta 2 tidak hadir, peserta 3 belum ada nilai.
     *
     * @return list<Applicant>
     */
    private function seedWave(): array
    {
        $applicants = [];
        foreach (range(1, 5) as $index) {
            $this->travelTo(Carbon::parse('2026-11-01 09:00')->addMinutes($index));
            $applicant = $this->registerApplicant(['email' => "d{$index}@example.com", 'full_name' => "Peserta {$index}"]);
            $applicant->update(['payment_status' => $index === 5 ? 'pending' : 'valid']);
            $applicants[] = $applicant;
        }
        $this->travelBack();

        $batch = $this->wave->firstBatch();
        SelectionNumber::assignMissing($batch, limit: 3);

        foreach (SelectionComponent::all() as $component) {
            SelectionSchedule::create([
                'admission_wave_id' => $this->wave->id,
                'selection_batch_id' => $batch->id,
                'selection_component_id' => $component->id,
                'test_date' => today()->subDay(),
                'start_time' => '08:00',
                'location' => 'Aula',
            ]);
        }

        $selection = Selection::create(['applicant_id' => $applicants[0]->id, 'pleno_status' => 'lolos']);
        foreach (SelectionComponent::all() as $component) {
            $selection->scores()->create(['selection_component_id' => $component->id, 'score' => 80]);
        }
        $applicants[1]->update(['selection_attendance' => 'tidak_hadir']);

        return array_map(fn (Applicant $applicant) => $applicant->fresh(), $applicants);
    }

    public function test_dashboard_summarises_the_selection_flow_of_a_wave(): void
    {
        $this->seedWave();
        $admin = User::factory()->create();

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.spmb.dashboard', ['gelombang' => $this->wave->id]))
            ->assertOk()
            ->assertSee('Alur Peserta ' . $this->wave->name);

        // Peserta, bernomor, berkelompok, selesai tes (yang tidak hadir belum dihitung), diputuskan pleno.
        $this->assertSame([4, 3, 0, 1, 1], array_column($response->viewData('steps'), 'value'));

        $this->assertSame(['lolos' => 1, 'cadangan' => 0, 'tidak_lolos' => 0, 'belum' => 0], $response->viewData('pleno')->all());
        $this->assertSame(1, $response->viewData('unapplied'));

        // Peserta tidak hadir tidak ditunggu nilainya: 1 dari 3 sudah dinilai di tiap tes.
        $this->assertSame([[1, 3], [1, 3]], $response->viewData('scoring')->map(fn ($row) => [$row['done'], $row['required']])->all());

        $this->assertSame([
            '1 peserta sudah bayar formulir tetapi belum bernomor peserta',
            '3 peserta bernomor belum masuk kelompok tes',
            '2 jadwal tes belum punya PIC',
            '1 peserta jadwal tesnya sudah lewat tetapi belum ada nilai',
            '1 peserta tidak hadir tes, belum dipindah ke tes susulan atau diputuskan',
            '1 keputusan pleno belum diterapkan di Penetapan Hasil',
        ], $response->viewData('attention')->pluck('text')->all());

        $batch = $response->viewData('batchSummaries')->first();
        $this->assertSame('done', $batch['status']);
        $this->assertSame(['hadir' => 0, 'sebagian' => 0, 'tidak_hadir' => 1, 'belum' => 2], $batch['attendance']->all());
    }

    public function test_dashboard_is_the_selection_module_home_for_admin_and_chair_only(): void
    {
        $chair = User::factory()->selectionChair()->create();

        $this->actingAs($chair, 'web')->get(route('admin.dashboard'))->assertRedirect(route('admin.spmb.dashboard'));
        $this->actingAs($chair, 'web')->get(route('admin.spmb.dashboard'))
            ->assertOk()
            ->assertSee($this->wave->name . ' belum punya jadwal tes');

        $this->actingAs(User::factory()->operator()->create(), 'web')->get(route('admin.spmb.dashboard'))->assertForbidden();
    }
}
