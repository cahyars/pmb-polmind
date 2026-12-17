<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferenceSeeder::class, PmbMasterSeeder::class]);
    }

    public function test_admin_opens_system_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin, 'web')->get(route('admin.system.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Master & Sistem');
        $response->assertSee('Katalog Konfigurasi Master Data');
    }

    public function test_admin_opens_pic_scoring_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin, 'web')->get(route('admin.pic.index'));

        $response->assertOk();
        $response->assertSee('Penilaian Tes SPMB');
    }
}
