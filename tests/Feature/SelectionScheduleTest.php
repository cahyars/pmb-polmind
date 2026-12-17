<?php

namespace Tests\Feature;

use App\Models\AdmissionWave;
use App\Models\RefOption;
use App\Models\SelectionComponent;
use App\Models\SelectionSchedule;
use App\Models\User;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\SelectionScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RegistersApplicants;
use Tests\TestCase;

class SelectionScheduleTest extends TestCase
{
    use RefreshDatabase, RegistersApplicants;

    protected function setUp(): void
    {
        parent::setUp();

        RefOption::flushCache();

        $this->seed([ReferenceSeeder::class, PmbMasterSeeder::class, SelectionScheduleSeeder::class]);

        AdmissionWave::where('code', 'GEL1')->update(['is_active' => true, 'status' => 'open']);
    }

    public function test_admin_manages_components_schedules_timeline_and_pics(): void
    {
        $admin = User::factory()->create();
        $wave = AdmissionWave::where('code', 'GEL2')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->post(route('admin.master-data.selection-components.store'), ['code' => 'tes_kesehatan', 'name' => 'Tes Kesehatan', 'is_active' => 1])
            ->assertSessionHasNoErrors();

        $component = SelectionComponent::where('code', 'TES_KESEHATAN')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->post(route('admin.spmb.schedules.store'), [
                'admission_wave_id' => $wave->id,
                'selection_component_id' => $component->id,
                'test_date' => '2027-04-04',
                'start_time' => '10:00',
                'end_time' => '09:00',
            ])
            ->assertSessionHasErrors('end_time');

        $this->actingAs($admin, 'web')
            ->post(route('admin.spmb.schedules.store'), [
                'admission_wave_id' => $wave->id,
                'selection_component_id' => $component->id,
                'test_date' => '2027-04-04',
                'start_time' => '08:00',
                'end_time' => '10:00',
                'location' => 'Klinik Kampus',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin, 'web')
            ->put(route('admin.spmb.schedules.timeline', $wave), [
                'announcement_date' => '2027-04-08',
                're_registration_start_date' => '2027-04-08',
                're_registration_end_date' => '2027-04-18',
            ])
            ->assertSessionHasNoErrors();

        $schedules = $wave->selectionSchedules()->get();

        $this->actingAs($admin, 'web')
            ->put(route('admin.spmb.pics.update', $wave), [
                'pic_name' => $schedules->mapWithKeys(fn ($schedule) => [$schedule->id => ' Budi Santoso, M.T. '])->all(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(['Budi Santoso, M.T.'], $wave->selectionSchedules()->pluck('pic_name')->unique()->values()->all());
        $this->assertSame('2027-04-18', $wave->refresh()->re_registration_end_date->toDateString());

        $this->actingAs($admin, 'web')
            ->get(route('admin.spmb.pics.index', ['gelombang' => $wave->id]))
            ->assertOk()
            ->assertSee('Tes Kesehatan')
            ->assertSee('2 dari 2 tes sudah ada PIC');

        // Jadwal dan PIC tes juga dikelola Ketua SPMB, tetapi tidak oleh operator.
        $chair = User::factory()->selectionChair()->create();
        $this->actingAs($chair, 'web')->get(route('admin.spmb.schedules.index', ['gelombang' => $wave->id]))->assertOk()->assertSee('Klinik Kampus');
        $this->actingAs($chair, 'web')
            ->put(route('admin.spmb.pics.update', $wave), ['pic_name' => $schedules->mapWithKeys(fn ($schedule) => [$schedule->id => 'Siti, M.Kes.'])->all()])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Siti, M.Kes.'], $wave->selectionSchedules()->pluck('pic_name')->unique()->values()->all());

        $operator = User::factory()->operator()->create();
        $this->actingAs($operator, 'web')->get(route('admin.spmb.schedules.index'))->assertForbidden();
    }

    public function test_landing_and_forms_follow_master_data(): void
    {
        // Jadwal ringkas: Pendaftaran, Seleksi, Pengumuman Seleksi, Daftar Ulang (tanpa nama tes).
        $this->get('/')
            ->assertOk()
            ->assertSee('Gelombang 5')
            ->assertSeeInOrder(['Gelombang 1', 'Pendaftaran', '02/11/2026 – 29/01/2027', 'Seleksi', '30/01/2027', 'Pengumuman Seleksi', '02/02/2027', 'Daftar Ulang', '02/02/2027 – 12/02/2027'])
            ->assertSeeInOrder(['Gelombang 5', 'Pendaftaran', '02/08/2027 – 03/09/2027', 'Seleksi', 'Menyusul'])
            ->assertDontSee('Tes Tertulis 30 Jan')
            ->assertSee('Rp15.000.000')
            ->assertSee('Wajib: Pas Foto')
            ->assertSee('D4 Teknologi Rekayasa Perangkat Lunak')
            ->assertSee('id="prodi-trpl"', false)
            ->assertSee(asset('images/prodi/trpl.webp'), false)
            ->assertSee(asset('images/prodi/bd.webp'), false)
            ->assertSee(asset('images/prodi/trm.webp'), false);

        $this->get('/register')
            ->assertOk()
            ->assertSeeInOrder(['Pendaftaran', '02/11/2026 – 29/01/2027', 'Seleksi', '30/01/2027', 'Pengumuman Seleksi', '02/02/2027', 'Daftar Ulang', '02/02/2027 – 12/02/2027']);

        $applicant = $this->registerApplicant();
        $applicant->update(['payment_status' => 'valid']);

        SelectionSchedule::where('admission_wave_id', $applicant->admission_wave_id)->update(['pic_name' => 'Dosen Rahasia', 'location' => 'Lab Komputer']);

        $this->actingAs($applicant, 'applicant')
            ->get('/camaba/status-seleksi')
            ->assertOk()
            ->assertSee('Jadwal Seleksi Gelombang 1')
            ->assertSee('Lab Komputer')
            ->assertDontSee('Dosen Rahasia');
    }

    public function test_admin_assigns_pic_by_user_account_and_syncs_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $wave = AdmissionWave::first();
        $schedule = $wave->selectionSchedules()->first();

        $picRicky = User::factory()->create([
            'name' => 'Ricky Ramdani, M.Kom.',
            'role' => 'pic_spmb',
        ]);

        $this->actingAs($admin, 'web')
            ->put(route('admin.spmb.pics.update', $wave), [
                'pic_user_ids' => [
                    $schedule->id => [$picRicky->id],
                ],
            ])
            ->assertSessionHasNoErrors();

        $schedule->refresh();
        $this->assertTrue($schedule->picUsers->contains($picRicky));
        $this->assertSame('Ricky Ramdani, M.Kom.', $schedule->pic_name);
    }
}
