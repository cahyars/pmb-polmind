<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\FeeComponent;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\ReRegistration;
use Illuminate\Support\Collection;

/**
 * Tagihan daftar ulang (UKT, SPI, dst.): dibuat saat camaba diterima, dibatalkan saat keputusan
 * berubah, dan dihitung ulang saat jalur camaba dipindah.
 */
class ReRegistrationInvoice
{
    /**
     * Tagihan daftar ulang sudah ada pembayarannya, sehingga nominalnya tidak boleh berubah lagi.
     */
    public static function isLocked(?Invoice $invoice): bool
    {
        return $invoice && in_array($invoice->status, ['waiting_verification', 'partial', 'paid'], true);
    }

    /**
     * Batas bayar daftar ulang: akhir periode daftar ulang batch tes camaba, atau 14 hari
     * bila periode itu belum diisi atau sudah lewat.
     */
    private static function dueDate(Applicant $applicant): string
    {
        $end = $applicant->testBatch()?->reRegistrationEnd() ?? $applicant->admissionWave?->re_registration_end_date;

        return ($end && $end->gte(today()) ? $end : now()->addDays(14))->toDateString();
    }

    /**
     * Buat atau perbarui tagihan daftar ulang camaba yang dinyatakan diterima.
     */
    public static function create(Applicant $applicant): void
    {
        $applicant->load(['achievementLevel', 'admissionWave']);

        $fees = self::activeFees();

        // Nominal per jalur, per gelombang pendaftaran, atau per kategori prestasi (SPI).
        $prices = $fees->mapWithKeys(fn (FeeComponent $fee) => [$fee->id => $fee->priceFor($applicant)]);
        $totalAmount = $prices->sum(fn ($price) => (float) $price['amount']);
        $dueDate = self::dueDate($applicant);

        $invoice = Invoice::where('applicant_id', $applicant->id)
            ->where('type', 're_registration')
            ->first();

        if (self::isLocked($invoice)) {
            return;
        }

        if (! $invoice) {
            $invoice = Invoice::create([
                'applicant_id' => $applicant->id,
                'invoice_number' => 'INV/DU/' . now()->format('Y') . '/' . $applicant->registration_number,
                'type' => 're_registration',
                'issue_date' => now()->toDateString(),
                'due_date' => $dueDate,
                'total_amount' => $totalAmount,
                'status' => 'unpaid',
                'note' => 'Invoice daftar ulang otomatis setelah camaba dinyatakan diterima.',
            ]);
        } else {
            // Nominal bisa berubah, jadwal cicilan lama tidak lagi cocok.
            $invoice->installments()->delete();

            $invoice->update([
                'installment_enabled_at' => null,
                'installment_enabled_by_name' => null,
                'invoice_number' => $invoice->invoice_number ?: 'INV/DU/' . now()->format('Y') . '/' . $applicant->registration_number,
                'issue_date' => now()->toDateString(),
                'due_date' => $dueDate,
                'total_amount' => $totalAmount,
                'status' => 'unpaid',
                'note' => 'Invoice daftar ulang otomatis setelah camaba dinyatakan diterima.',
            ]);

            // Komponen yang sudah dinonaktifkan di Master Data tidak ditagihkan lagi.
            $invoice->items()->whereNotIn('fee_component_id', $fees->pluck('id'))->get()->each->delete();
        }

        foreach ($fees as $fee) {
            InvoiceItem::updateOrCreate(
                [
                    'invoice_id' => $invoice->id,
                    'fee_component_id' => $fee->id,
                ],
                [
                    'name' => $prices[$fee->id]['name'],
                    'amount' => $prices[$fee->id]['amount'],
                    'quantity' => 1,
                    'subtotal' => $prices[$fee->id]['amount'],
                    'sort_order' => $fee->sort_order,
                ]
            );
        }

        ReRegistration::updateOrCreate(
            ['applicant_id' => $applicant->id],
            [
                'invoice_id' => $invoice->id,
                'status' => 'belum_daftar_ulang',
                'deadline_date' => $dueDate,
                'validated_at' => null,
                'validated_by_name' => null,
                'ready_sync_at' => null,
                'admin_note' => null,
            ]
        );
    }

    /**
     * Batalkan tagihan yang belum dibayar karena camaba tidak lagi berstatus diterima.
     */
    public static function cancel(Applicant $applicant): void
    {
        $invoice = Invoice::where('applicant_id', $applicant->id)
            ->where('type', 're_registration')
            ->first();

        if ($invoice && ! in_array($invoice->status, ['waiting_verification', 'partial', 'paid'])) {
            $invoice->update([
                'status' => 'cancelled',
                'note' => 'Invoice daftar ulang dibatalkan karena status seleksi bukan diterima.',
            ]);
        }

        // Per model (bukan update massal) agar perubahan tercatat di Log Aktivitas.
        ReRegistration::where('applicant_id', $applicant->id)->get()->each->update([
            'status' => 'belum_daftar_ulang',
            'ready_sync_at' => null,
        ]);
    }

    /**
     * Sesuaikan nominal tagihan yang belum dibayar dengan jalur/gelombang/kategori camaba saat ini.
     * Status, nomor, dan jatuh tempo tidak berubah. Skema cicilan dihapus karena jadwalnya
     * mengikuti nominal lama.
     *
     * @return array{old: float, new: float, installments_removed: bool}|null null jika tidak ada yang berubah
     */
    public static function reprice(Applicant $applicant): ?array
    {
        $invoice = Invoice::where('applicant_id', $applicant->id)
            ->where('type', 're_registration')
            ->first();

        if (! $invoice || $invoice->status === 'cancelled' || self::isLocked($invoice)) {
            return null;
        }

        $applicant->load(['achievementLevel', 'admissionWave']);

        // Hanya komponen yang memang sudah ditagihkan di invoice ini.
        $items = $invoice->items()->with(['feeComponent.pathAmounts', 'feeComponent.waveAmounts'])->get()
            ->filter(fn (InvoiceItem $item) => $item->feeComponent !== null);
        $amountChanged = false;

        foreach ($items as $item) {
            $price = $item->feeComponent->priceFor($applicant);
            $amountChanged = $amountChanged || (float) $price['amount'] !== (float) $item->amount;

            $item->update([
                'name' => $price['name'],
                'amount' => $price['amount'],
                'subtotal' => (float) $price['amount'] * $item->quantity,
            ]);
        }

        if (! $amountChanged) {
            return null;
        }

        $old = (float) $invoice->total_amount;
        $new = (float) $invoice->items()->sum('subtotal');
        $hadInstallments = $invoice->hasInstallments();

        if ($hadInstallments) {
            $invoice->installments()->delete();
        }

        $invoice->update([
            'total_amount' => $new,
            'installment_enabled_at' => null,
            'installment_enabled_by_name' => null,
        ]);

        return ['old' => $old, 'new' => $new, 'installments_removed' => $hadInstallments];
    }

    /**
     * @return Collection<int, FeeComponent>
     */
    private static function activeFees(): Collection
    {
        return FeeComponent::with(['pathAmounts', 'waveAmounts'])
            ->where('type', 're_registration')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }
}
