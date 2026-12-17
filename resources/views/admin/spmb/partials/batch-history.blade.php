{{-- Riwayat batch yang ditinggalkan peserta, contoh "Susulan dari Batch 1 (1.012, tidak hadir)". --}}
@foreach($histories as $history)
    <span class="block text-[11px] text-slate-500">
        {{ in_array($history->attendance, ['tidak_hadir', 'sebagian'], true) ? 'Susulan dari' : 'Pindahan dari' }}
        {{ $history->batch_name }}{{ ($details = array_filter([$history->selection_number, $history->attendance ? mb_strtolower(\App\Models\Applicant::ATTENDANCES[$history->attendance]) : null])) ? ' (' . implode(', ', $details) . ')' : '' }}
    </span>
@endforeach
