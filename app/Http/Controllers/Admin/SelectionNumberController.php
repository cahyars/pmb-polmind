<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PicksAdmissionWave;
use App\Http\Controllers\Controller;
use App\Models\AdmissionWave;
use App\Models\SelectionBatch;
use App\Services\SelectionNumber;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Seleksi > Nomor Peserta: memberi dan menyusun ulang nomor peserta per batch tes.
 */
class SelectionNumberController extends Controller
{
    use PicksAdmissionWave;

    /**
     * Peserta batch terpilih per jenis: yang sudah bernomor (urut nomor) dan yang sudah bayar tetapi belum dijadwalkan.
     */
    public function index(Request $request)
    {
        $data = $this->pickWave($request);
        $batch = $data['selectedBatch'];
        $relations = ['studyProgram', 'admissionWave', 'education'];

        $lists = collect(['general' => false, 'partner' => true])->map(fn (bool $partner) => $batch ? [
            'numbered' => SelectionNumber::numbered($batch, $partner)->with($relations)->orderBy('selection_sequence')->get(),
            'unnumbered' => SelectionNumber::eligible($batch, $partner)->with($relations)->whereNull('selection_sequence')->get(),
        ] : ['numbered' => collect(), 'unnumbered' => collect()]);

        return view('admin.spmb.nomor-peserta', $data + [
            'lists' => $lists,
            'partnerStart' => $batch ? SelectionNumber::partnerStart($batch) : null,
        ]);
    }

    public function assign(Request $request, AdmissionWave $admissionWave)
    {
        $batch = $this->batchFor($request, $admissionWave);
        $partner = $this->isPartner($request);
        $limit = $request->validate(['jumlah' => ['nullable', 'integer', 'min:1', 'max:9999']])['jumlah'] ?? null;
        $assigned = SelectionNumber::assignMissing($batch, $partner, $limit ? (int) $limit : null);
        $label = $partner ? 'pendaftar mitra' : 'pendaftar umum';

        return $this->back($batch, $assigned
            ? $assigned . ' ' . $label . ' ' . $this->batchLabel($batch) . ' mendapat nomor peserta baru.'
            : 'Semua ' . $label . ' ' . $admissionWave->name . ' yang sudah bayar formulir sudah bernomor.');
    }

    public function renumber(Request $request, AdmissionWave $admissionWave)
    {
        $batch = $this->batchFor($request, $admissionWave);
        $partner = $this->isPartner($request);
        $start = $partner
            ? (int) $request->validate(['mulai' => ['required', 'integer', 'min:1', 'max:9999']], [], ['mulai' => 'nomor mulai'])['mulai']
            : $batch->number_start;

        $total = SelectionNumber::renumber($batch, $partner, $start);

        return $this->back($batch, 'Nomor peserta ' . ($partner ? 'mitra ' : 'umum ') . $this->batchLabel($batch) . ' disusun ulang: '
            . $total . ' peserta, mulai ' . SelectionNumber::format($admissionWave, $start) . '.');
    }

    private function isPartner(Request $request): bool
    {
        return ($request->validate(['jenis' => ['nullable', Rule::in(['umum', 'mitra'])]])['jenis'] ?? null) === 'mitra';
    }

    private function back(SelectionBatch $batch, string $message)
    {
        return redirect()
            ->route('admin.spmb.numbers.index', $this->batchQuery($batch))
            ->with('success', $message);
    }
}
