@extends('layouts.admin')

@section('title', 'PIC Tes Seleksi')
@section('page_title', 'PIC Tes Seleksi')
@section('page_subtitle', 'Seleksi · Dosen penanggung jawab setiap jadwal tes seleksi.')

{{-- Penugasan PIC (akun dosen & nama penanggung jawab) untuk setiap jadwal tes --}}
@section('content')
<div class="space-y-6">
@include('admin.spmb.partials.header')

@if($selectedWave)
    @php
        $schedules = $selectedBatch->schedules;
        $assigned = $schedules->filter(fn ($schedule) => filled($schedule->pic_name) || $schedule->picUsers->isNotEmpty())->count();
    @endphp

    <form action="{{ route('admin.spmb.pics.update', $selectedWave) }}" method="POST"
          class="rounded-xl border border-slate-200 bg-white shadow-sm">
        @csrf
        @method('PUT')
        <input type="hidden" name="batch" value="{{ $selectedBatch->id }}">

        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 p-6 md:flex-row md:items-center">
            <div>
                <h2 class="text-base font-semibold text-slate-900">PIC Tes {{ $selectedWave->name }}{{ $batches->count() > 1 ? ' · ' . $selectedBatch->name : '' }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Pilih akun dosen penanggung jawab tiap pos tes. Akun yang dipilih otomatis diberikan hak akses ke modul tes tersebut saat login.
                </p>
            </div>

            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $schedules->isNotEmpty() && $assigned === $schedules->count() ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-800' }}">
                {{ $assigned }} dari {{ $schedules->count() }} tes sudah ada PIC
            </span>
        </div>

        @if($schedules->isEmpty())
            <div class="px-6 py-10 text-center text-sm text-slate-500">
                Belum ada jadwal tes untuk {{ $selectedWave->name }}.
                <a href="{{ route('admin.spmb.schedules.index', ['gelombang' => $selectedWave->id, 'batch' => $selectedBatch->id]) }}" class="font-semibold text-polmind-blue underline">Atur jadwal seleksi</a>
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach($schedules as $schedule)
                    @php
                        $assignedUserIds = $schedule->picUsers->pluck('id')->all();
                    @endphp
                    <li class="grid gap-4 p-5 sm:px-6 md:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] md:items-start">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900 text-base">{{ $schedule->component?->name ?? '-' }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $schedule->test_date->translatedFormat('l, d/m/Y') }} · {{ $schedule->time_range ?? 'Jam menyusul' }}
                                @if($schedule->location) · {{ $schedule->location }} @endif
                            </p>
                            <div class="mt-2 text-[11px] text-slate-400">
                                Kode Komponen: <code class="font-bold text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded">{{ $schedule->component?->code }}</code>
                            </div>
                        </div>

                        <div class="min-w-0 space-y-3">
                            {{-- Pilihan Akun Dosen Ber-role PIC SPMB --}}
                            @if(isset($picUsers) && $picUsers->isNotEmpty())
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Pilih Dosen PIC (Akun Sistem):
                                    </label>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($picUsers as $user)
                                            @php
                                                $isChecked = in_array($user->id, old('pic_user_ids.' . $schedule->id, $assignedUserIds), true);
                                            @endphp
                                            <label class="relative flex cursor-pointer select-none items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 has-[:checked]:border-polmind-blue has-[:checked]:bg-blue-50 has-[:checked]:text-polmind-blue has-[:checked]:shadow-xs">
                                                <input type="checkbox"
                                                       name="pic_user_ids[{{ $schedule->id }}][]"
                                                       value="{{ $user->id }}"
                                                       @checked($isChecked)
                                                       class="h-4 w-4 rounded border-slate-300 text-polmind-blue focus:ring-polmind-blue">
                                                <span>{{ $user->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <p class="mt-1.5 text-[11px] text-slate-400">
                                        *Centang akun dosen yang bertugas di pos tes ini. Dosen yang dipilih otomatis memiliki akses ke menu tes tersebut saat login.
                                    </p>
                                </div>
                            @else
                                <div class="rounded-xl bg-amber-50 p-4 text-xs text-amber-800 border border-amber-200 flex items-start gap-3">
                                    <svg class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <div>
                                        <p class="font-bold text-amber-900">Belum ada akun dosen dengan role PIC SPMB</p>
                                        <p class="mt-0.5 text-amber-700 leading-relaxed">
                                            Seluruh penugasan PIC tes mewajibkan dosen memiliki akun di sistem.
                                        </p>
                                        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1 mt-2 font-bold text-polmind-blue hover:underline">
                                            <span>Buat akun PIC di Kelola Pengguna</span>
                                            <span>&rarr;</span>
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="flex justify-end border-t border-slate-200 p-5 sm:px-6">
                <button type="submit" class="rounded-lg bg-polmind-blue px-6 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-polmind-blue-dark transition">
                    Simpan Penugasan PIC
                </button>
            </div>
        @endif
    </form>
@endif
</div>
@endsection
