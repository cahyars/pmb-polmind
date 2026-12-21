{{-- Nilai panjang (mis. nominal >= Rp100 juta) turun satu ukuran agar tetap muat di grid 4-5 kolom. --}}
<div class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <p class="text-sm font-semibold text-slate-500">{{ $label }}</p>
    <p class="mt-2 {{ mb_strlen((string) $value) > 12 ? 'text-2xl' : 'text-3xl' }} font-bold tabular-nums text-slate-900">{{ $value }}</p>
    @isset($desc)
        <p class="mt-1 text-xs font-medium text-slate-500">{{ $desc }}</p>
    @endisset
</div>
