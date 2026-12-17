<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PmbYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceDashboardController extends Controller
{
    /**
     * Dashboard khusus modul Keuangan PMB.
     */
    public function index(Request $request)
    {
        $selectedYearId = session('admin_pmb_year_id');
        $pmbYear = PmbYear::find($selectedYearId) ?? PmbYear::where('is_active', true)->first();

        // Query dasar pembayaran yang terhubung dengan tahun akademik aktif jika ada
        $basePaymentQuery = Payment::query();
        if ($pmbYear) {
            $basePaymentQuery->whereHas('applicant.admissionWave', function ($q) use ($pmbYear) {
                $q->where('pmb_year_id', $pmbYear->id);
            });
        }

        // Statistik Utama
        $waitingCount = (clone $basePaymentQuery)->where('status', 'waiting_verification')->count();
        $waitingAmount = (clone $basePaymentQuery)->where('status', 'waiting_verification')->sum('amount');

        $validCount = (clone $basePaymentQuery)->where('status', 'valid')->count();
        $validAmount = (clone $basePaymentQuery)->where('status', 'valid')->sum('amount');

        $rejectedCount = (clone $basePaymentQuery)->where('status', 'rejected')->count();

        // Rincian Berdasarkan Tipe Invoice (Formulir vs Daftar Ulang)
        $registrationPaidAmount = (clone $basePaymentQuery)->where('status', 'valid')
            ->whereHas('invoice', fn ($q) => $q->where('type', 'registration'))
            ->sum('amount');

        $reRegistrationPaidAmount = (clone $basePaymentQuery)->where('status', 'valid')
            ->whereHas('invoice', fn ($q) => $q->where('type', 're_registration'))
            ->sum('amount');

        // Status Tagihan Daftar Ulang (Lunas, Sebagian/Cicilan, Belum Bayar)
        $invoiceQuery = Invoice::query()->where('type', 're_registration');
        if ($pmbYear) {
            $invoiceQuery->whereHas('applicant.admissionWave', fn ($q) => $q->where('pmb_year_id', $pmbYear->id));
        }

        $reRegPaidInvoices = (clone $invoiceQuery)->where('status', 'paid')->count();
        $reRegPartialInvoices = (clone $invoiceQuery)->where('status', 'partial')->count();
        $reRegUnpaidInvoices = (clone $invoiceQuery)->whereIn('status', ['unpaid', 'waiting_verification'])->count();

        // Pembayaran Terkini yang Menunggu Verifikasi
        $pendingPayments = (clone $basePaymentQuery)
            ->with(['applicant.studyProgram', 'invoice'])
            ->where('status', 'waiting_verification')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('admin.keuangan.dashboard', compact(
            'pmbYear',
            'waitingCount',
            'waitingAmount',
            'validCount',
            'validAmount',
            'rejectedCount',
            'registrationPaidAmount',
            'reRegistrationPaidAmount',
            'reRegPaidInvoices',
            'reRegPartialInvoices',
            'reRegUnpaidInvoices',
            'pendingPayments'
        ));
    }
}
