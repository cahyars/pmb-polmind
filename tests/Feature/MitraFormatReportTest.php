<?php

namespace Tests\Feature;

use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\Payment;
use App\Models\RefOption;
use App\Models\Setting;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\Reports\DailyRecap;
use Database\Seeders\PmbMasterSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\RegistersApplicants;
use Tests\TestCase;

class MitraFormatReportTest extends TestCase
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
        // Gelombang dibuka Minggu 18 Oktober; hari H = Kamis 29 Oktober 2026.
        $this->wave->update(['is_active' => true, 'status' => 'open', 'start_date' => '2026-10-18', 'end_date' => '2026-12-31']);
    }

    private function registerAt(string $time, array $overrides = []): Applicant
    {
        $this->travelTo(Carbon::parse($time));

        return $this->registerApplicant($overrides);
    }

    public function test_report_rows_follow_afternoon_cutoff_week_and_partner_school(): void
    {
        // Mendaftar sebelum gelombang dibuka: masuk baris hari pertama.
        $early = $this->registerAt('2026-10-10 09:00', ['email' => 'early@example.com']);

        $general = $this->registerAt('2026-10-25 10:00', ['email' => 'umum@example.com']);
        $general->update(['payment_status' => 'valid']);
        Payment::create([
            'applicant_id' => $general->id,
            'invoice_id' => $general->registrationInvoice->id,
            'payment_number' => 'PAY/TEST/1',
            'amount' => 300000,
            'status' => 'valid',
        ]);

        // Lulusan SMK Mitra Industri, daftar di kampus pukul 19.00: masuk rekap 27 Oktober, formulir gratis.
        $partner = $this->registerAt('2026-10-26 19:00', [
            'email' => 'mitra@example.com',
            'school_name' => 'SMKS MITRA INDUSTRI MM2100',
            'study_program_id' => StudyProgram::where('code', 'BD')->value('id'),
        ]);
        $partner->update(['registered_via' => 'kampus', 'payment_status' => 'valid']);
        // Pendaftar mitra gratis: pembayaran yang terlanjur masuk pun tidak dikalkulasi ke Total Uang.
        Payment::create([
            'applicant_id' => $partner->id,
            'invoice_id' => $partner->registrationInvoice->id,
            'payment_number' => 'PAY/TEST/2',
            'amount' => 300000,
            'status' => 'valid',
        ]);

        $offline = $this->registerAt('2026-10-29 16:00', [
            'email' => 'offline@example.com',
            'study_program_id' => StudyProgram::where('code', 'TRM')->value('id'),
        ]);
        $offline->update(['registered_via' => 'kampus']);

        // Setelah 16.30 hari H: masuk rekap besok, tidak dihitung.
        $this->registerAt('2026-10-29 16:31', ['email' => 'besok@example.com']);

        $this->travelTo(Carbon::parse('2026-10-29 18:45'));
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('admin.reports.show', ['section' => 'format-mitra', 'wave' => $this->wave->id, 'date' => '2026-10-29']))
            ->assertOk()
            ->assertSee('Report Format Mitra')
            ->assertSee('REKAP AKUMULASI PEMBAYARAN REGISTRASI PMB')
            ->assertSee('DATA PENGISIAN FORMULIR PMB')
            ->assertSee('PERTANGGAL 29 OKTOBER 2026')
            ->assertSee('Download PNG')
            ->assertSee('SISWA SMK MITRA INDUSTRI DAN AFILIASI YANG BAYAR')
            ->assertSee(route('admin.reports.export-mitra-paid', ['wave' => $this->wave->id, 'date' => '2026-10-29']))
            ->assertViewHas('report', function (array $report) use ($early, $partner) {
                // Minggu berjalan 25-29 Oktober, nomor baris lanjut dari awal gelombang.
                $this->assertSame(['2026-10-25', '2026-10-26', '2026-10-27', '2026-10-28', '2026-10-29'], $report['rows']->map(fn ($row) => $row['date']->toDateString())->all());
                $this->assertSame(8, $report['rows']->first()['no']);

                $byDate = $report['rows']->keyBy(fn ($row) => $row['date']->toDateString());
                $this->assertSame(1, $byDate['2026-10-25']['general_online']);
                $this->assertEquals(300000, $byDate['2026-10-25']['money']);
                $this->assertSame(0, $byDate['2026-10-26']['total']);
                $this->assertSame(1, $byDate['2026-10-27']['partner_offline']);
                $this->assertEquals(0, $byDate['2026-10-27']['money']);
                $this->assertSame(1, $byDate['2026-10-29']['general_offline']);

                // Jumlah tetap akumulasi sejak awal gelombang, termasuk pendaftar sebelum gelombang dibuka.
                $totals = $report['totals'];
                $this->assertSame([1, 0, 1, 2, 4], [$totals['partner_offline'], $totals['partner_online'], $totals['general_offline'], $totals['general_online'], $totals['total']]);
                $this->assertEquals(300000, $totals['money']);
                $this->assertSame(2, $report['verified']);
                $this->assertSame(2, $report['unverified']);

                $programs = collect($report['programs'])->flip()->map(fn ($id) => $totals['programs'][$id]);
                $this->assertSame(['BD' => 1, 'TRM' => 1, 'TRPL' => 2], $programs->only(['BD', 'TRM', 'TRPL'])->sortKeys()->all());

                // Siswa mitra yang terlanjur bayar formulir: masuk daftar refund, pendaftar umum tidak.
                $this->assertSame([$partner->id], $report['partnerPaid']->map(fn ($item) => $item['applicant']->id)->all());
                $this->assertSame('PAY/TEST/2', $report['partnerPaid']->first()['payment']->payment_number);

                return $early->exists;
            });

        $this->actingAs($admin, 'web')
            ->get(route('admin.reports.show', ['section' => 'format-mitra', 'wave' => $this->wave->id, 'date' => '2026-10-29', 'range' => 'all']))
            ->assertViewHas('report', fn (array $report) => $report['rows']->count() === 12
                && $report['rows']->first()['date']->toDateString() === '2026-10-18'
                && $report['rows']->first()['general_online'] === 1);
    }

    public function test_partner_paid_list_exports_to_excel_with_proof_image(): void
    {
        Storage::fake('local');

        $general = $this->registerAt('2026-10-20 10:00', ['email' => 'umum@example.com']);
        Payment::create([
            'applicant_id' => $general->id,
            'invoice_id' => $general->registrationInvoice->id,
            'payment_number' => 'PAY/TEST/1',
            'amount' => 300000,
            'status' => 'valid',
        ]);

        $later = $this->registerAt('2026-10-22 09:00', ['email' => 'mitra2@example.com', 'full_name' => 'SITI MITRA', 'school_name' => 'SMK MITRA INDUSTRI MM2100']);
        Payment::create([
            'applicant_id' => $later->id,
            'invoice_id' => $later->registrationInvoice->id,
            'payment_number' => 'PAY/TEST/3',
            'transfer_date' => '2026-10-23',
            'amount' => 300000,
            'status' => 'valid',
        ]);

        $partner = $this->registerAt('2026-10-21 09:00', ['email' => 'mitra@example.com', 'full_name' => 'BUDI MITRA', 'school_name' => 'SMKS MITRA INDUSTRI MM2100']);
        $proof = UploadedFile::fake()->image('bukti.jpg', 300, 600)->store('payment-proofs/' . $partner->registration_number, 'local');
        Payment::create([
            'applicant_id' => $partner->id,
            'invoice_id' => $partner->registrationInvoice->id,
            'payment_number' => 'PAY/TEST/2',
            'transfer_date' => '2026-10-21',
            'amount' => 300000,
            'proof_file_path' => $proof,
            'status' => 'valid',
        ]);
        // Bukti yang ditolak bukan uang masuk, tidak perlu direfund.
        Payment::create([
            'applicant_id' => $partner->id,
            'invoice_id' => $partner->registrationInvoice->id,
            'payment_number' => 'PAY/TEST/4',
            'amount' => 300000,
            'status' => 'rejected',
        ]);

        $this->travelTo(Carbon::parse('2026-10-29 18:45'));
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('admin.reports.show', ['section' => 'format-mitra', 'wave' => $this->wave->id, 'date' => '2026-10-29']))
            ->assertOk()
            ->assertSeeInOrder(['SISWA SMK MITRA INDUSTRI DAN AFILIASI YANG BAYAR', 'BUDI MITRA', '21 Oktober 2026', 'SITI MITRA', '23 Oktober 2026', '600,000'])
            ->assertSee(route('admin.payments.proof', Payment::where('payment_number', 'PAY/TEST/2')->first()), false);

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.reports.export-mitra-paid', ['wave' => $this->wave->id, 'date' => '2026-10-29']))
            ->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('siswa-mitra-bayar-formulir-gelombang-1-2026-10-29.xlsx', $response->headers->get('Content-Disposition'));

        $path = tempnam(sys_get_temp_dir(), 'mitra') . '.xlsx';
        file_put_contents($path, $response->streamedContent());
        $sheet = IOFactory::load($path)->getActiveSheet();
        @unlink($path);

        $this->assertSame('SISWA SMK MITRA INDUSTRI DAN AFILIASI YANG BAYAR', $sheet->getCell('A1')->getValue());
        $this->assertSame(['NO', 'NOMOR PENDAFTAR', 'NAMA', 'ASAL SEKOLAH', 'TANGGAL BAYAR', 'NOMINAL (Rp)', 'BUKTI', 'STATUS REFUND'], $sheet->rangeToArray('A5:H5')[0]);
        $this->assertSame([1, $partner->registration_number, 'BUDI MITRA', 'SMKS MITRA INDUSTRI MM2100', '21 Oktober 2026'], array_slice($sheet->rangeToArray('A6:F6', null, false, false)[0], 0, 5));
        $this->assertEquals(300000, $sheet->getCell('F6')->getValue());
        $this->assertSame('SITI MITRA', $sheet->getCell('C7')->getValue());
        $this->assertSame('Tanpa berkas', $sheet->getCell('G7')->getValue());
        $this->assertSame('JUMLAH', $sheet->getCell('A8')->getValue());
        $this->assertEquals(600000, $sheet->getCell('F8')->getCalculatedValue());
        $this->assertSame('Belum direfund', $sheet->getCell('H6')->getValue());
        $this->assertSame('2 belum direfund', $sheet->getCell('H8')->getValue());

        // Gambar bukti tertanam di kolom Bukti baris pertama.
        $drawings = $sheet->getDrawingCollection();
        $this->assertCount(1, $drawings);
        $this->assertSame('G6', $drawings[0]->getCoordinates());

        $this->assertDatabaseHas('activity_logs', ['action' => 'report.export']);
    }

    public function test_admin_marks_partner_payment_as_refunded_from_report(): void
    {
        $partner = $this->registerAt('2026-10-21 09:00', ['email' => 'mitra@example.com', 'full_name' => 'BUDI MITRA', 'school_name' => 'SMKS MITRA INDUSTRI MM2100']);
        $payment = Payment::create([
            'applicant_id' => $partner->id,
            'invoice_id' => $partner->registrationInvoice->id,
            'payment_number' => 'PAY/TEST/2',
            'transfer_date' => '2026-10-21',
            'amount' => 300000,
            'status' => 'valid',
        ]);
        $rejected = Payment::create([
            'applicant_id' => $partner->id,
            'invoice_id' => $partner->registrationInvoice->id,
            'payment_number' => 'PAY/TEST/3',
            'amount' => 300000,
            'status' => 'rejected',
        ]);

        $this->travelTo(Carbon::parse('2026-10-29 18:45'));
        // Bendahara (Keuangan PMB) boleh menandai refund sendiri.
        $finance = User::factory()->create(['role' => 'keuangan', 'name' => 'Bendahara']);
        $reportUrl = route('admin.reports.show', ['section' => 'format-mitra', 'wave' => $this->wave->id, 'date' => '2026-10-29']);

        $this->actingAs($finance, 'web')->get($reportUrl)
            ->assertOk()
            ->assertSee('STATUS REFUND')
            ->assertSee('Belum direfund')
            ->assertSee(route('admin.payments.refund', $payment))
            ->assertSee('1 belum direfund');

        $invoiceStatus = $partner->registrationInvoice->fresh()->status;

        $this->actingAs($finance, 'web')->from($reportUrl)
            ->patch(route('admin.payments.refund', $payment), ['refunded' => 1])
            ->assertRedirect($reportUrl . '#refund-mitra')
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertTrue($payment->refunded_at->eq(now()));
        $this->assertSame('Bendahara', $payment->refunded_by_name);
        // Status pembayaran tetap valid dan status invoice tidak ikut berubah.
        $this->assertSame('valid', $payment->status);
        $this->assertSame($invoiceStatus, $partner->registrationInvoice->fresh()->status);

        $this->actingAs($finance, 'web')->get($reportUrl)
            ->assertSee('Sudah direfund')
            ->assertSee('29 Oktober 2026')
            ->assertSee('Semua sudah direfund');

        // Klik ganda tidak menggeser waktu refund.
        $this->travel(5)->minutes();
        $this->actingAs($finance, 'web')->from($reportUrl)->patch(route('admin.payments.refund', $payment), ['refunded' => 1]);
        $this->assertTrue($payment->fresh()->refunded_at->eq(Carbon::parse('2026-10-29 18:45')));

        // Membatalkan tanda refund.
        $this->actingAs($finance, 'web')->from($reportUrl)
            ->patch(route('admin.payments.refund', $payment), ['refunded' => 0])
            ->assertRedirect($reportUrl . '#refund-mitra');
        $this->assertNull($payment->fresh()->refunded_at);
        $this->assertNull($payment->fresh()->refunded_by_name);

        // Pembayaran yang tidak valid tidak bisa ditandai refund.
        $this->actingAs($finance, 'web')->from($reportUrl)
            ->patch(route('admin.payments.refund', $rejected), ['refunded' => 1])
            ->assertSessionHasErrors();
        $this->assertNull($rejected->fresh()->refunded_at);

        // PIC SPMB tidak punya akses pembayaran.
        $pic = User::factory()->create(['role' => 'pic_spmb']);
        $this->actingAs($pic, 'web')->patch(route('admin.payments.refund', $payment), ['refunded' => 1])->assertForbidden();
        $this->assertNull($payment->fresh()->refunded_at);
    }

    public function test_sidebar_menu_opens_format_mitra_report(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Menu "Format Laporan Mitra" di sidebar HP dulu menuju /admin/reports/mitra (404).
        $this->actingAs($admin, 'web')->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.reports.show', 'format-mitra'))
            ->assertDontSee(url('/admin/reports/mitra') . '"', false);

        $this->actingAs($admin, 'web')->get(route('admin.reports.show', 'format-mitra'))->assertOk();
    }

    public function test_partner_school_matches_private_smks_naming(): void
    {
        $this->assertTrue(DailyRecap::isPartnerSchool('SMKS MITRA INDUSTRI MM2100'));
        $this->assertTrue(DailyRecap::isPartnerSchool('SMK Mitra Industri'));
        $this->assertFalse(DailyRecap::isPartnerSchool('SMK NEGERI 1 BATAM'));
        $this->assertFalse(DailyRecap::isPartnerSchool(null));
    }
}
