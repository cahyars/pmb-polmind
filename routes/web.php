<?php

use App\Http\Controllers\BrochureController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FileController as AdminFileController;
use App\Http\Controllers\Admin\ApplicantController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ApplicantBiodataController;
use App\Http\Controllers\Admin\LoginAsController;
use App\Http\Controllers\Admin\SelectionNumberController;
use App\Http\Controllers\Admin\BrochureController as AdminBrochureController;
use App\Http\Controllers\Admin\DocumentVerificationController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\SelectionController;
use App\Http\Controllers\Admin\SelectionDashboardController;
use App\Http\Controllers\Admin\SelectionGroupController;
use App\Http\Controllers\Admin\SelectionPrintController;
use App\Http\Controllers\Admin\ReRegistrationController;
use App\Http\Controllers\Admin\InformationSourceController;
use App\Http\Controllers\Admin\InstallmentController;
use App\Http\Controllers\Admin\NimController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PrintController as AdminPrintController;
use App\Http\Controllers\Admin\SiakadApiController;
use App\Http\Controllers\Admin\WalkInApplicantController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\FollowUpController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\SelectionScheduleController;
use App\Http\Controllers\Admin\SelectionBatchController;
use App\Http\Controllers\Admin\SelectionPlenoController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\PortalController;
use App\Http\Controllers\Admin\PicScoreController;
use App\Http\Controllers\Admin\PicInterviewController;
use App\Http\Controllers\Admin\FinanceDashboardController;
use App\Http\Controllers\Admin\SystemDashboardController;
use App\Http\Controllers\Auth\CamabaAuthController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\Camaba\DashboardController as CamabaDashboardController;
use App\Http\Controllers\Camaba\AccountController as CamabaAccountController;
use App\Http\Controllers\Camaba\AnnouncementController as CamabaAnnouncementController;
use App\Http\Controllers\Camaba\BiodataController as CamabaBiodataController;
use App\Http\Controllers\Camaba\DocumentController as CamabaDocumentController;
use App\Http\Controllers\Camaba\FileController as CamabaFileController;
use App\Http\Controllers\Camaba\PaymentController as CamabaPaymentController;
use App\Http\Controllers\Camaba\PrintController as CamabaPrintController;
use App\Http\Controllers\Camaba\SelectionStatusController as CamabaSelectionStatusController;
use App\Http\Controllers\Camaba\ReRegistrationController as CamabaReRegistrationController;
use App\Http\Middleware\AdminAccess;
use App\Http\Middleware\EnsureRegistrationPaid;
use App\Http\Middleware\SelectAdminPmbYear;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/brosur/{brochure}', [BrochureController::class, 'show'])->name('brochures.show');
    Route::get('/brosur/{brochure}/file', [BrochureController::class, 'file'])->name('brochures.file');
    Route::get('/brosur/{brochure}/unduh', [BrochureController::class, 'download'])->name('brochures.download');
});

// Terbuka untuk tamu karena sekolah asal dipilih saat registrasi.
Route::get('/referensi/sekolah', [SchoolController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('schools.index');

Route::get('/referensi/wilayah', [RegionController::class, 'index'])
    ->middleware('throttle:120,1')
    ->name('regions.index');

Route::get('/login', [CamabaAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [CamabaAuthController::class, 'login'])
    ->middleware('throttle:15,1')
    ->name('login.store');

Route::get('/register', [CamabaAuthController::class, 'showRegister'])->name('register');
Route::post('/register', [CamabaAuthController::class, 'register'])
    ->middleware('throttle:20,1')
    ->name('register.store');

Route::post('/logout', [CamabaAuthController::class, 'logout'])->name('logout');

Route::middleware('auth:applicant')
        ->prefix('camaba')
        ->name('camaba.')
        ->group(function () {
        Route::get('/dashboard', [CamabaDashboardController::class, 'index'])->name('dashboard');

        Route::get('/pembayaran', [CamabaPaymentController::class, 'index'])->name('payments.index');
        Route::post('/pembayaran/{invoice}/upload-proof', [CamabaPaymentController::class, 'uploadProof'])
            ->middleware('throttle:15,1')
            ->name('payments.upload-proof');
        Route::get('/pembayaran/bukti/{payment}', [CamabaFileController::class, 'paymentProof'])->name('payments.proof');

        Route::get('/cetak/invoice/{invoice}', [CamabaPrintController::class, 'invoice'])->name('print.invoice');
        Route::get('/cetak/kwitansi/{payment}', [CamabaPrintController::class, 'receipt'])->name('print.receipt');

        Route::get('/upload-berkas/{document}/file', [CamabaFileController::class, 'document'])->name('documents.file');

        Route::get('/akun', [CamabaAccountController::class, 'edit'])->name('account.edit');
        Route::put('/akun/password', [CamabaAccountController::class, 'updatePassword'])
            ->middleware('throttle:10,1')
            ->name('account.password');

        // Pengumuman admin (lonceng), terbuka juga untuk peminat yang belum bayar.
        Route::get('/pengumuman', [CamabaAnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/pengumuman/tandai-dibaca', [CamabaAnnouncementController::class, 'markAllRead'])->name('announcements.read-all');
        Route::get('/pengumuman/{announcement}', [CamabaAnnouncementController::class, 'show'])->whereNumber('announcement')->name('announcements.show');

        // Terbuka setelah pembayaran formulir diverifikasi admin.
        Route::middleware(EnsureRegistrationPaid::class)->group(function () {
            Route::get('/biodata', [CamabaBiodataController::class, 'edit'])->name('biodata.edit');
            Route::put('/biodata', [CamabaBiodataController::class, 'update'])->name('biodata.update');

            Route::get('/upload-berkas', [CamabaDocumentController::class, 'index'])->name('documents.index');
            Route::post('/upload-berkas', [CamabaDocumentController::class, 'store'])
                ->middleware('throttle:30,1')
                ->name('documents.store');
            Route::delete('/upload-berkas/{document}', [CamabaDocumentController::class, 'destroy'])->name('documents.destroy');

            Route::get('/status-seleksi', [CamabaSelectionStatusController::class, 'index'])->name('status-seleksi');
            Route::get('/hasil-seleksi', [CamabaSelectionStatusController::class, 'announcement'])->name('hasil-seleksi');

            Route::get('/daftar-ulang', [CamabaReRegistrationController::class, 'index'])->name('re-registration.index');

            Route::get('/cetak/kartu-ujian', [CamabaPrintController::class, 'examCard'])->name('print.exam-card');
        });
    });

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('login.store');
    });
});

Route::prefix('admin')->name('admin.')->middleware(['auth:web', AdminAccess::class, SelectAdminPmbYear::class])->group(function () {
    Route::get('/portal', [PortalController::class, 'index'])->name('portal');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::post('/pmb-year', [AdminAuthController::class, 'selectPmbYear'])->name('pmb-year.select');

    // Modul Penilaian PIC SPMB
    Route::prefix('pic')->name('pic.')->middleware(AdminAccess::class . ':pic')->group(function () {
        Route::get('/', [PicScoreController::class, 'hub'])->name('hub');
        Route::get('/pilih-tes', [PicScoreController::class, 'hub'])->name('hub.choice');
        Route::get('/penilaian', [PicScoreController::class, 'index'])->name('index');
        Route::post('/penilaian', [PicScoreController::class, 'updateScores'])->name('scores.update');
        Route::get('/template', [PicScoreController::class, 'downloadTemplate'])->name('template');
        Route::post('/import-preview', [PicScoreController::class, 'previewImport'])->name('import.preview');
        Route::post('/import-confirm', [PicScoreController::class, 'confirmImport'])->name('import.confirm');

        // Sub-modul Khusus Wawancara (Live Shared Queue & Monitoring Ruang 1 & 2)
        Route::prefix('wawancara')->name('interview.')->group(function () {
            Route::get('/', [PicInterviewController::class, 'index'])->name('index');
            Route::get('/cetak-a3', [PicInterviewController::class, 'printA3'])->name('print-a3');
            Route::get('/poll', [PicInterviewController::class, 'poll'])->name('poll');
            Route::get('/nilai-hr', [PicInterviewController::class, 'hrScores'])->name('hr-scores');
            Route::post('/nilai-hr', [PicInterviewController::class, 'updateHrScores'])->name('hr-scores.update');
            Route::get('/nilai-hr/template', [PicInterviewController::class, 'hrTemplate'])->name('hr-scores.template');
            Route::post('/nilai-hr/import-preview', [PicInterviewController::class, 'previewHrImport'])->name('hr-scores.import.preview');
            Route::post('/nilai-hr/import', [PicInterviewController::class, 'confirmHrImport'])->name('hr-scores.import.confirm');
            Route::post('/{applicant}/start', [PicInterviewController::class, 'start'])->name('start');
            Route::get('/{applicant}/sheet', [PicInterviewController::class, 'sheet'])->name('sheet');
            Route::put('/{applicant}', [PicInterviewController::class, 'update'])->name('update');
            Route::post('/{applicant}/reset', [PicInterviewController::class, 'reset'])->name('reset');
        });
    });

    // Modul Keuangan PMB
    Route::prefix('keuangan')->name('keuangan.')->middleware(AdminAccess::class . ':keuangan')->group(function () {
        Route::get('/dashboard', [FinanceDashboardController::class, 'index'])->name('dashboard');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])->middleware('throttle:60,1')->name('notifications.index');

    Route::get('/applicants', [ApplicantController::class, 'index'])->name('applicants.index');
    // Pendaftar yang datang langsung ke kampus (sebelum route {registration_number}).
    Route::get('/applicants/create', [WalkInApplicantController::class, 'create'])->name('applicants.create');
    Route::post('/applicants', [WalkInApplicantController::class, 'store'])->middleware('throttle:30,1')->name('applicants.store');

    Route::get('/applicants/{registration_number}', [ApplicantController::class, 'show'])->name('applicants.show');
    Route::delete('/applicants/{registration_number}', [ApplicantController::class, 'destroy'])->name('applicants.destroy');
    Route::get('/applicants/{registration_number}/edit', [ApplicantBiodataController::class, 'edit'])->name('applicants.edit');
    Route::put('/applicants/{registration_number}', [ApplicantBiodataController::class, 'update'])->middleware('throttle:30,1')->name('applicants.update');
    Route::patch('/applicants/{registration_number}/reset-password', [ApplicantController::class, 'resetPassword'])->middleware('throttle:20,1')->name('applicants.reset-password');
    Route::post('/applicants/{registration_number}/login-info', [ApplicantController::class, 'sendLoginInfo'])->name('applicants.login-info');
    Route::patch('/applicants/{registration_number}/waive-registration-fee', [ApplicantController::class, 'waiveRegistrationFee'])->name('applicants.waive-registration-fee');
    Route::patch('/applicants/{registration_number}/move-path', [ApplicantController::class, 'movePath'])->name('applicants.move-path');
    Route::patch('/applicants/{registration_number}/change-program', [ApplicantController::class, 'changeProgram'])->name('applicants.change-program');

    Route::get('/documents', [DocumentVerificationController::class, 'index'])->name('documents.index');
    Route::get('/documents/{document}/file', [AdminFileController::class, 'document'])->name('documents.file');
    Route::get('/payments/{payment}/proof', [AdminFileController::class, 'paymentProof'])->name('payments.proof');
    Route::patch('/documents/{document}/accept', [DocumentVerificationController::class, 'accept'])->name('documents.accept');
    Route::patch('/documents/{document}/reject', [DocumentVerificationController::class, 'reject'])->name('documents.reject');
    Route::get('/documents/{registration_number}', [DocumentVerificationController::class, 'show'])->name('documents.show');
    Route::patch('/documents/{registration_number}/accept-all', [DocumentVerificationController::class, 'acceptAll'])->name('documents.accept-all');

    // Hanya Admin PMB: tujuan pembayaran.
    Route::middleware(AdminAccess::class . ':admin')->group(function () {
        // Skema cicilan daftar ulang bersifat rahasia, khusus Admin PMB.
        Route::put('/applicants/{registration_number}/installments', [InstallmentController::class, 'update'])->name('applicants.installments.update');
        Route::delete('/applicants/{registration_number}/installments', [InstallmentController::class, 'destroy'])->name('applicants.installments.destroy');

        // Login As: membuka portal camaba seperti yang dilihat camaba.
        Route::get('/login-as', [LoginAsController::class, 'index'])->name('login-as.index');
        Route::get('/login-as/suggestions', [LoginAsController::class, 'suggestions'])->middleware('throttle:120,1')->name('login-as.suggestions');
        Route::post('/login-as/{registration_number}', [LoginAsController::class, 'store'])->middleware('throttle:30,1')->name('login-as.store');

        Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
        Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
        Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
        Route::patch('/payment-methods/{paymentMethod}/toggle', [PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');
        Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');
    });

    Route::get('/payments', [PaymentVerificationController::class, 'index'])->name('payments.index');
    Route::patch('/payments/{payment}/accept', [PaymentVerificationController::class, 'accept'])->name('payments.accept');
    Route::patch('/payments/{payment}/reject', [PaymentVerificationController::class, 'reject'])->name('payments.reject');
    Route::patch('/payments/{payment}/refund', [PaymentVerificationController::class, 'refund'])->name('payments.refund');
    Route::delete('/payments/{payment}', [PaymentVerificationController::class, 'destroy'])->name('payments.destroy');
    Route::get('/payments/{payment}/kwitansi', [AdminPrintController::class, 'receipt'])->name('payments.receipt');
    Route::get('/invoices/{invoice}/cetak', [AdminPrintController::class, 'invoice'])->name('invoices.print');

    // Seleksi (SPMB): jadwal & PIC tes, nomor peserta, kelompok tes, dan cetak dokumen hari H. Juga terbuka untuk Ketua SPMB.
    Route::prefix('seleksi')->name('spmb.')->group(function () {
        // Jadwal, PIC, dan tanggal pengumuman/daftar ulang: Admin PMB dan Ketua SPMB (bukan operator).
        Route::middleware(AdminAccess::class . ':spmb')->group(function () {
            // Dashboard Seleksi: ringkasan alur peserta, jadwal, penilaian, dan hasil pleno per gelombang.
            Route::get('/', [SelectionDashboardController::class, 'index'])->name('dashboard');

            Route::get('/jadwal', [SelectionScheduleController::class, 'index'])->name('schedules.index');
            Route::post('/jadwal', [SelectionScheduleController::class, 'storeSchedule'])->name('schedules.store');
            Route::put('/jadwal/{selectionSchedule}', [SelectionScheduleController::class, 'updateSchedule'])->name('schedules.update');
            Route::delete('/jadwal/{selectionSchedule}', [SelectionScheduleController::class, 'destroySchedule'])->name('schedules.destroy');
            Route::put('/gelombang/{admissionWave}/pengumuman', [SelectionScheduleController::class, 'updateTimeline'])->name('schedules.timeline');
            Route::get('/pic-tes', [SelectionScheduleController::class, 'pics'])->name('pics.index');
            Route::put('/gelombang/{admissionWave}/pic-tes', [SelectionScheduleController::class, 'updatePics'])->name('pics.update');

            // Batch tes dalam satu gelombang, kehadiran peserta, dan tes susulan.
            Route::get('/batch', [SelectionBatchController::class, 'index'])->name('batches.index');
            Route::post('/gelombang/{admissionWave}/batch', [SelectionBatchController::class, 'store'])->name('batches.store');
            Route::patch('/gelombang/{admissionWave}/batch/pindah', [SelectionBatchController::class, 'move'])->name('batches.move');
            Route::put('/batch/{selectionBatch}', [SelectionBatchController::class, 'update'])->name('batches.update');
            Route::delete('/batch/{selectionBatch}', [SelectionBatchController::class, 'destroy'])->name('batches.destroy');
            Route::patch('/batch/{selectionBatch}/kehadiran', [SelectionBatchController::class, 'attendance'])->name('batches.attendance');

            // Sidang Pleno Seleksi Masuk (SPMB)
            Route::get('/pleno', [SelectionPlenoController::class, 'index'])->name('pleno.index');
            Route::post('/pleno/update-batch', [SelectionPlenoController::class, 'updateBatch'])->name('pleno.update-batch');
            Route::patch('/pleno/{selection}', [SelectionPlenoController::class, 'update'])->name('pleno.update');
            Route::get('/pleno/export', [SelectionPlenoController::class, 'export'])->name('pleno.export');
        });

        Route::get('/nomor-peserta', [SelectionNumberController::class, 'index'])->name('numbers.index');
        Route::post('/gelombang/{admissionWave}/nomor-peserta', [SelectionNumberController::class, 'assign'])->name('numbers.assign');
        Route::post('/gelombang/{admissionWave}/nomor-peserta/susun-ulang', [SelectionNumberController::class, 'renumber'])->name('numbers.renumber');

        Route::get('/kelompok', [SelectionGroupController::class, 'index'])->name('groups.index');
        Route::post('/gelombang/{admissionWave}/kelompok', [SelectionGroupController::class, 'store'])->name('groups.store');
        Route::post('/gelombang/{admissionWave}/kelompok/standar', [SelectionGroupController::class, 'createDefaults'])->name('groups.defaults');
        Route::post('/gelombang/{admissionWave}/kelompok/bagi', [SelectionGroupController::class, 'distribute'])->name('groups.distribute');
        Route::patch('/gelombang/{admissionWave}/kelompok/pindah', [SelectionGroupController::class, 'move'])->name('groups.move');
        Route::put('/kelompok/{selectionGroup}', [SelectionGroupController::class, 'update'])->name('groups.update');
        Route::delete('/kelompok/{selectionGroup}', [SelectionGroupController::class, 'destroy'])->name('groups.destroy');

        Route::get('/cetak', [SelectionPrintController::class, 'index'])->name('prints.index');
        Route::get('/cetak/daftar-hadir', [SelectionPrintController::class, 'attendance'])->name('prints.attendance');
        Route::get('/cetak/daftar-kelompok', [SelectionPrintController::class, 'groupSheet'])->name('prints.groups');
        Route::get('/cetak/kartu-peserta', [SelectionPrintController::class, 'cards'])->name('prints.cards');
    });

    Route::get('/selections', [SelectionController::class, 'index'])->name('selections.index');
    Route::post('/selections/sync-pleno', [SelectionController::class, 'syncFromPleno'])->name('selections.sync-pleno');
    Route::get('/selections/{registration_number}', [SelectionController::class, 'show'])->name('selections.show');
    Route::patch('/selections/{applicant}/scores', [SelectionController::class, 'saveScores'])->name('selections.scores');
    Route::patch('/selections/{applicant}/decision', [SelectionController::class, 'decide'])->name('selections.decide');

    Route::get('/re-registrations', [ReRegistrationController::class, 'index'])->name('re-registrations.index');
    Route::patch('/re-registrations/{reRegistration}/validate', [ReRegistrationController::class, 'validateReRegistration'])->name('re-registrations.validate');
    Route::patch('/re-registrations/{reRegistration}/reject', [ReRegistrationController::class, 'reject'])->name('re-registrations.reject');
    Route::patch('/re-registrations/{reRegistration}/ready-sync', [ReRegistrationController::class, 'markReadySync'])->name('re-registrations.ready-sync');

    // Kelulusan: pembubuhan NIM otomatis atau manual setelah daftar ulang valid.
    Route::get('/nim', [NimController::class, 'index'])->name('nim.index');
    Route::post('/nim/generate', [NimController::class, 'generate'])->name('nim.generate');
    Route::post('/nim/{applicant}/generate', [NimController::class, 'generateOne'])->name('nim.generate-one');
    Route::put('/nim/{applicant}', [NimController::class, 'update'])->name('nim.update');
    Route::delete('/nim/{applicant}', [NimController::class, 'destroy'])->name('nim.destroy');

    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/recipient-count', [AnnouncementController::class, 'recipientCount'])->name('announcements.recipient-count');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->middleware('throttle:20,1')->name('announcements.store');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    Route::get('/follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
    Route::post('/follow-ups/{applicant}', [FollowUpController::class, 'store'])->name('follow-ups.store');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/applicants', [ReportController::class, 'exportApplicants'])
        ->name('reports.export-applicants');
    Route::get('/reports/export/pembayaran', [ReportController::class, 'exportPayments'])
        ->name('reports.export-payments');
    Route::get('/reports/export/mitra-bayar', [ReportController::class, 'exportMitraPaid'])
        ->name('reports.export-mitra-paid');
    Route::get('/reports/{section}', [ReportController::class, 'show'])
        ->whereIn('section', array_keys(ReportController::SECTIONS))
        ->name('reports.show');

    // Hanya Admin PMB: Master Data, token API SIAKAD, dan kelola akun.
    Route::middleware(AdminAccess::class . ':admin')->group(function () {
        Route::get('/system/dashboard', [SystemDashboardController::class, 'index'])->name('system.dashboard');
        Route::get('/master-data', [MasterDataController::class, 'index'])->name('master-data.index');
        Route::get('/master-data/{section}', [MasterDataController::class, 'show'])
            ->whereIn('section', array_keys(MasterDataController::SECTIONS))
            ->name('master-data.show');

        Route::post('/master-data/selection-components', [SelectionScheduleController::class, 'storeComponent'])->name('master-data.selection-components.store');
        Route::put('/master-data/selection-components/{selectionComponent}', [SelectionScheduleController::class, 'updateComponent'])->name('master-data.selection-components.update');
        Route::patch('/master-data/selection-components/{selectionComponent}/toggle', [SelectionScheduleController::class, 'toggleComponent'])->name('master-data.selection-components.toggle');


        Route::put('/master-data/numbering', [MasterDataController::class, 'updateNumbering'])->name('master-data.numbering.update');
        Route::put('/master-data/numbering/receipt', [MasterDataController::class, 'updateReceiptNumbering'])->name('master-data.numbering.receipt');
        Route::put('/master-data/whatsapp-group', [MasterDataController::class, 'updateWhatsAppGroup'])->name('master-data.whatsapp-group.update');

        Route::post('/master-data/study-programs', [MasterDataController::class, 'storeStudyProgram'])->name('master-data.study-programs.store');
        Route::put('/master-data/study-programs/{studyProgram}', [MasterDataController::class, 'updateStudyProgram'])->name('master-data.study-programs.update');
        Route::patch('/master-data/study-programs/{studyProgram}/toggle', [MasterDataController::class, 'toggleStudyProgram'])->name('master-data.study-programs.toggle');

        Route::post('/master-data/fee-components', [MasterDataController::class, 'storeFeeComponent'])->name('master-data.fee-components.store');
        Route::put('/master-data/fee-components/{feeComponent}', [MasterDataController::class, 'updateFeeComponent'])->name('master-data.fee-components.update');
        Route::patch('/master-data/fee-components/{feeComponent}/toggle', [MasterDataController::class, 'toggleFeeComponent'])->name('master-data.fee-components.toggle');
        Route::put('/master-data/wave-fees', [MasterDataController::class, 'updateWaveFees'])->name('master-data.wave-fees.update');
        Route::put('/master-data/path-fees', [MasterDataController::class, 'updatePathFees'])->name('master-data.path-fees.update');
        Route::post('/master-data/achievement-levels', [MasterDataController::class, 'storeAchievementLevel'])->name('master-data.achievement-levels.store');
        Route::put('/master-data/achievement-levels/{achievementLevel}', [MasterDataController::class, 'updateAchievementLevel'])->name('master-data.achievement-levels.update');
        Route::patch('/master-data/achievement-levels/{achievementLevel}/toggle', [MasterDataController::class, 'toggleAchievementLevel'])->name('master-data.achievement-levels.toggle');

        Route::post('/master-data/pmb-years', [MasterDataController::class, 'storePmbYear'])->name('master-data.pmb-years.store');
        Route::put('/master-data/pmb-years/{pmbYear}', [MasterDataController::class, 'updatePmbYear'])->name('master-data.pmb-years.update');
        Route::patch('/master-data/pmb-years/{pmbYear}/toggle', [MasterDataController::class, 'togglePmbYear'])->name('master-data.pmb-years.toggle');

        Route::post('/master-data/admission-waves', [MasterDataController::class, 'storeAdmissionWave'])->name('master-data.admission-waves.store');
        Route::put('/master-data/admission-waves/{admissionWave}', [MasterDataController::class, 'updateAdmissionWave'])->name('master-data.admission-waves.update');
        Route::patch('/master-data/admission-waves/{admissionWave}/toggle', [MasterDataController::class, 'toggleAdmissionWave'])->name('master-data.admission-waves.toggle');

        Route::post('/master-data/registration-paths', [MasterDataController::class, 'storeRegistrationPath'])->name('master-data.registration-paths.store');
        Route::put('/master-data/registration-paths/{registrationPath}', [MasterDataController::class, 'updateRegistrationPath'])->name('master-data.registration-paths.update');
        Route::patch('/master-data/registration-paths/{registrationPath}/toggle', [MasterDataController::class, 'toggleRegistrationPath'])->name('master-data.registration-paths.toggle');
        Route::delete('/master-data/registration-paths/{registrationPath}', [MasterDataController::class, 'destroyRegistrationPath'])->name('master-data.registration-paths.destroy');

        Route::post('/master-data/class-types', [MasterDataController::class, 'storeClassType'])->name('master-data.class-types.store');
        Route::put('/master-data/class-types/{classType}', [MasterDataController::class, 'updateClassType'])->name('master-data.class-types.update');
        Route::patch('/master-data/class-types/{classType}/toggle', [MasterDataController::class, 'toggleClassType'])->name('master-data.class-types.toggle');

        Route::post('/master-data/document-types', [MasterDataController::class, 'storeDocumentType'])->name('master-data.document-types.store');
        Route::put('/master-data/document-types/{documentType}', [MasterDataController::class, 'updateDocumentType'])->name('master-data.document-types.update');
        Route::patch('/master-data/document-types/{documentType}/toggle', [MasterDataController::class, 'toggleDocumentType'])->name('master-data.document-types.toggle');

        Route::get('/integrations/api', [SiakadApiController::class, 'index'])->name('integrations.api');
        Route::post('/integrations/api/token', [SiakadApiController::class, 'generate'])->middleware('throttle:10,1')->name('integrations.api.generate');
        Route::delete('/integrations/api/token', [SiakadApiController::class, 'revoke'])->name('integrations.api.revoke');
        Route::put('/integrations/api/ips', [SiakadApiController::class, 'updateIps'])->name('integrations.api.ips');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/log-aktivitas', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    });

    Route::get('/information-sources', [InformationSourceController::class, 'index'])->name('information-sources.index');
    Route::post('/information-sources', [InformationSourceController::class, 'store'])->name('information-sources.store');
    Route::put('/information-sources/{informationSource}', [InformationSourceController::class, 'update'])->name('information-sources.update');
    Route::patch('/information-sources/{informationSource}/toggle', [InformationSourceController::class, 'toggle'])->name('information-sources.toggle');
    Route::delete('/information-sources/{informationSource}', [InformationSourceController::class, 'destroy'])->name('information-sources.destroy');

    Route::get('/brochures', [AdminBrochureController::class, 'index'])->name('brochures.index');
    Route::post('/brochures', [AdminBrochureController::class, 'store'])->middleware('throttle:20,1')->name('brochures.store');
    Route::put('/brochures/{brochure}', [AdminBrochureController::class, 'update'])->middleware('throttle:20,1')->name('brochures.update');
    Route::patch('/brochures/{brochure}/toggle', [AdminBrochureController::class, 'toggle'])->name('brochures.toggle');
    Route::delete('/brochures/{brochure}', [AdminBrochureController::class, 'destroy'])->name('brochures.destroy');
    Route::get('/brochures/{brochure}/file', [AdminBrochureController::class, 'file'])->name('brochures.file');

    Route::get('/integrations', [IntegrationController::class, 'index'])->name('integrations.index');
    Route::patch('/integrations/{applicant}/processing', [IntegrationController::class, 'markProcessing'])->name('integrations.processing');
    Route::patch('/integrations/{applicant}/synced', [IntegrationController::class, 'markSynced'])->name('integrations.synced');
    Route::patch('/integrations/{applicant}/failed', [IntegrationController::class, 'markFailed'])->name('integrations.failed');
});