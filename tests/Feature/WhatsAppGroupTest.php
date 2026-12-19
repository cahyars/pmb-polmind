<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\RefOption;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RegistersApplicants;
use Tests\TestCase;

class WhatsAppGroupTest extends TestCase
{
    use RefreshDatabase, RegistersApplicants;

    private const NEW_URL = 'https://chat.whatsapp.com/GrupBaruCamaba2027?mode=ac_t';

    protected function setUp(): void
    {
        parent::setUp();

        RefOption::flushCache();
        Setting::flushCache();

        $this->seed([ReferenceSeeder::class, PmbMasterSeeder::class]);

        AdmissionWave::where('code', 'GEL1')->update(['is_active' => true, 'status' => 'open']);
    }

    protected function tearDown(): void
    {
        // Cache pengaturan statis tidak ikut di-rollback antar test.
        Setting::flushCache();

        parent::tearDown();
    }

    private function paidApplicant(): Applicant
    {
        $applicant = $this->registerApplicant();
        $applicant->update(['payment_status' => 'valid']);

        return $applicant;
    }

    public function test_default_link_is_used_until_admin_sets_one(): void
    {
        $applicant = $this->paidApplicant();

        $this->actingAs($applicant, 'applicant')
            ->get('/camaba/dashboard')
            ->assertOk()
            ->assertSee('Gabung Grup WhatsApp')
            ->assertSee('href="' . config('pmb.camaba_whatsapp_group') . '"', false);
    }

    public function test_admin_changes_and_hides_the_group_link(): void
    {
        $applicant = $this->paidApplicant();
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get('/admin/master-data/grup-wa')
            ->assertOk()
            ->assertSee('Link Grup WhatsApp Camaba')
            ->assertSee('Tampil di portal camaba')
            ->assertSee(config('pmb.camaba_whatsapp_group'), false);

        $this->actingAs($admin, 'web')
            ->put('/admin/master-data/whatsapp-group', ['whatsapp_group_url' => self::NEW_URL, 'is_active' => 1])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->actingAs($applicant, 'applicant')
            ->get('/camaba/dashboard')
            ->assertSee('href="' . self::NEW_URL . '"', false)
            ->assertDontSee(config('pmb.camaba_whatsapp_group'), false);

        $this->assertTrue(ActivityLog::where('actor_id', $admin->id)->where('changes', 'like', '%GrupBaruCamaba2027%')->exists());

        // Disembunyikan: tombol hilang, tetapi tautannya tetap tersimpan untuk ditampilkan lagi.
        $this->actingAs($admin, 'web')
            ->put('/admin/master-data/whatsapp-group', ['whatsapp_group_url' => self::NEW_URL, 'is_active' => 0])
            ->assertSessionHasNoErrors();

        $this->actingAs($applicant, 'applicant')->get('/camaba/dashboard')->assertOk()->assertDontSee('Gabung Grup WhatsApp');
        $this->actingAs($admin, 'web')->get('/admin/master-data/grup-wa')->assertSee('Disembunyikan')->assertSee(self::NEW_URL, false);
        $this->actingAs($admin, 'web')->get('/admin/system/dashboard')->assertOk()->assertSee('Link Gabung Camaba');
    }

    public function test_unpaid_applicant_does_not_see_the_link(): void
    {
        $applicant = $this->registerApplicant();

        $this->actingAs($applicant, 'applicant')
            ->get('/camaba/dashboard')
            ->assertOk()
            ->assertDontSee('Gabung Grup WhatsApp')
            ->assertDontSee(config('pmb.camaba_whatsapp_group'), false);
    }

    public function test_only_whatsapp_group_invites_are_accepted(): void
    {
        $admin = User::factory()->create();

        foreach ([
            '',
            'javascript:alert(1)',
            'http://chat.whatsapp.com/GrupBaruCamaba2027',
            'https://chat.whatsapp.com/',
            'https://chat.whatsapp.com.contoh.com/GrupBaruCamaba2027',
            'https://contoh.com/?u=https://chat.whatsapp.com/GrupBaruCamaba2027',
        ] as $url) {
            $this->actingAs($admin, 'web')
                ->put('/admin/master-data/whatsapp-group', ['whatsapp_group_url' => $url, 'is_active' => 1])
                ->assertSessionHasErrors('whatsapp_group_url');
        }

        $this->assertSame(0, Setting::where('key', 'like', 'camaba.%')->count());
    }

    public function test_only_admin_manages_the_group_link(): void
    {
        foreach (['operator', 'ketua_spmb', 'pic_spmb', 'keuangan'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user, 'web')->get('/admin/master-data/grup-wa')->assertForbidden();
            $this->actingAs($user, 'web')
                ->put('/admin/master-data/whatsapp-group', ['whatsapp_group_url' => self::NEW_URL, 'is_active' => 1])
                ->assertForbidden();
        }

        $this->assertSame(0, Setting::where('key', 'like', 'camaba.%')->count());
    }
}
