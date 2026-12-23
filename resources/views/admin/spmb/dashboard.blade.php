@extends('layouts.admin')

@section('title', 'Dashboard Seleksi')
@section('page_title', 'Dashboard Seleksi')
@section('page_subtitle', 'Seleksi · Ringkasan peserta, jadwal tes, penilaian, dan hasil pleno per gelombang.')

@section('content')
@php
    $formatDate = fn ($date, $pattern = 'j M Y') => $date?->translatedFormat($pattern) ?? '-';
    $percent = fn (int $value, int $of) => $of > 0 ? (int) round($value / $of * 100) : 0;

    $batchStatus = [
        'unscheduled' => ['Belum ada jadwal', 'bg-slate-100 text-slate-600'],
        'upcoming' => ['Akan datang', 'bg-yellow-100 text-yellow-800'],
        'today' => ['Tes hari ini', 'bg-blue-100 text-polmind-blue'],
        'ongoing' => ['Sedang berjalan', 'bg-blue-100 text-polmind-blue'],
        'done' => ['Selesai', 'bg-green-100 text-green-700'],
    ];
    $scheduleStatus = fn ($date) => match (true) {
        ! $date => ['Tanggal menyusul', 'text-slate-500'],
        $date->isToday() => ['Hari ini', 'font-semibold text-polmind-blue'],
        $date->isFuture() => ['Akan datang', 'text-yellow-700'],
        default => ['Selesai', 'text-green-700'],
    };
    $attendanceStyle = [
        'hadir' => ['Hadir', 'bg-green-50 text-green-700 border-green-200'],
        'sebagian' => ['Hadir sebagian', 'bg-yellow-50 text-yellow-800 border-yellow-200'],
        'tidak_hadir' => ['Tidak hadir', 'bg-red-50 text-red-700 border-red-200'],
        'belum' => ['Belum diisi', 'bg-slate-50 text-slate-600 border-slate-200'],
    ];
    $plenoStyle = [
        'lolos' => ['Lolos', 'bg-green-600', 'text-green-700'],
        'cadangan' => ['Cadangan', 'bg-amber-500', 'text-amber-700'],
        'tidak_lolos' => ['Tidak Lolos', 'bg-red-600', 'text-red-700'],
        'belum' => ['Belum diputuskan', 'bg-slate-300', 'text-slate-600'],
    ];
@endphp

<div class="space-y-6">
    {{-- Ringkasan mencakup seluruh batch dalam gelombang, jadi pilihan batch tidak ditampilkan. --}}
    @include('admin.spmb.partials.header', ['batches' => collect()])

    @if($selectedWave)
        {{-- Alur peserta --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Alur Peserta {{ $selectedWave->name }}</h2>
            <p class="mt-1 text-sm text-slate-600">Dari peserta yang sudah bayar formulir sampai keputusan rapat pleno. Klik kartu untuk membuka halamannya.</p>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach($steps as $index => $step)
                    <a href="{{ $step['url'] }}"
                       class="rounded-lg border border-slate-200 p-4 transition hover:border-polmind-blue hover:bg-blue-50/40">
                        <p class="text-xs font-semibold text-slate-500">{{ $index + 1 }}. {{ $step['label'] }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ $step['value'] }}</p>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-polmind-blue" style="width: {{ $index === 0 ? ($total ? 100 : 0) : $percent($step['value'], $total) }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">{{ $step['hint'] ?? $percent($step['value'], $total) . '% dari peserta' }}</p>
                    </a>
                @endforeach
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Perlu perhatian --}}
            <section class="rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-semibold text-slate-900">Perlu Perhatian</h2>
                    @if($attention->isNotEmpty())
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">{{ $attention->count() }}</span>
                    @endif
                </div>

                @if($attention->isEmpty())
                    <div class="flex items-center gap-3 px-6 py-8 text-sm text-green-700">
                        <x-icon name="check" class="h-6 w-6 shrink-0" stroke-width="2" />
                        <span class="font-semibold">Tidak ada yang tertunda. Semua tahapan {{ $selectedWave->name }} sudah beres.</span>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach($attention as $item)
                            <li class="flex flex-col gap-2 px-6 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <span class="flex items-start gap-2.5 text-sm text-slate-700">
                                    <x-icon name="warning" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" stroke-width="2" />
                                    {{ $item['text'] }}
                                </span>
                                <a href="{{ $item['url'] }}"
                                   class="shrink-0 self-start rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-polmind-blue transition hover:bg-blue-50 sm:self-auto">
                                    {{ $item['action'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Hasil pleno --}}
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Hasil Rapat Pleno</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $testedCount }} peserta sudah selesai tes.</p>

                @if($testedCount)
                    <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                        @foreach($plenoStyle as $status => [$label, $bar])
                            @if($pleno[$status])
                                <div class="{{ $bar }}" style="width: {{ $percent($pleno[$status], $testedCount) }}%" title="{{ $label }}: {{ $pleno[$status] }}"></div>
                            @endif
                        @endforeach
                    </div>
                @endif

                <dl class="mt-4 grid grid-cols-2 gap-3">
                    @foreach($plenoStyle as $status => [$label, $bar, $text])
                        <div class="rounded-lg border border-slate-200 px-3 py-2.5">
                            <dt class="flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                                <span class="h-2 w-2 rounded-full {{ $bar }}"></span>{{ $label }}
                            </dt>
                            <dd class="mt-1 text-xl font-bold tabular-nums {{ $text }}">{{ $pleno[$status] }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if($unapplied)
                    <p class="mt-4 text-xs font-semibold text-amber-700">{{ $unapplied }} keputusan belum diterapkan di Penetapan Hasil.</p>
                @endif

                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('admin.spmb.pleno.index', ['admission_wave_id' => $selectedWave->id]) }}"
                       class="rounded-lg bg-polmind-blue px-4 py-2 text-xs font-semibold text-white transition hover:bg-polmind-blue-dark">Buka Rapat Pleno</a>
                    <a href="{{ route('admin.selections.index') }}"
                       class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">Penetapan Hasil</a>
                </div>
            </section>
        </div>

        {{-- Jadwal & kehadiran per batch --}}
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Jadwal Tes & Kehadiran</h2>
                    <p class="mt-1 text-sm text-slate-600">Per batch tes {{ $selectedWave->name }}.</p>
                </div>
                <a href="{{ route('admin.spmb.schedules.index', ['gelombang' => $selectedWave->id]) }}"
                   class="shrink-0 self-start rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-polmind-blue transition hover:bg-blue-50 sm:self-auto">Atur Jadwal</a>
            </div>

            <div class="space-y-4 p-6">
                @forelse($batchSummaries as $summary)
                    @php
                        $batch = $summary['batch'];
                        [$statusLabel, $statusClass] = $batchStatus[$summary['status']];
                    @endphp
                    <article class="rounded-lg border border-slate-200">
                        <header class="flex flex-col justify-between gap-2 border-b border-slate-100 px-5 py-3.5 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <h3 class="flex flex-wrap items-center gap-2 font-semibold text-slate-900">
                                    {{ $batchSummaries->count() > 1 ? $batch->name : 'Tes ' . $selectedWave->name }}
                                    @if($batch->is_makeup)
                                        <span class="rounded bg-purple-100 px-1.5 py-0.5 text-[10px] font-semibold text-purple-700">Susulan</span>
                                    @endif
                                </h3>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $summary['participants'] }} peserta
                                    · Pengumuman {{ $batch->announcementDate() ? $formatDate($batch->announcementDate()) : 'belum diatur' }}
                                    · Daftar ulang {{ $batch->reRegistrationStart() ? $formatDate($batch->reRegistrationStart()) . ' – ' . $formatDate($batch->reRegistrationEnd()) : 'belum diatur' }}
                                </p>
                            </div>
                            <span class="w-fit shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClass }}">{{ $statusLabel }}</span>
                        </header>

                        @if($batch->schedules->isEmpty())
                            <p class="px-5 py-4 text-sm text-slate-500">Belum ada jadwal tes untuk batch ini.</p>
                        @else
                            <ul class="divide-y divide-slate-100">
                                @foreach($batch->schedules as $schedule)
                                    @php
                                        [$dayLabel, $dayClass] = $scheduleStatus($schedule->test_date);
                                        $pics = $schedule->picUsers->pluck('name')->whenEmpty(fn ($names) => $names->push($schedule->pic_name))->filter();
                                    @endphp
                                    <li class="grid gap-1 px-5 py-3 text-sm md:grid-cols-[minmax(0,1.2fr)_minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1.2fr)_auto] md:items-center md:gap-4">
                                        <span class="font-semibold text-slate-800">{{ $schedule->component?->name ?? 'Tes' }}</span>
                                        <span class="text-slate-700">
                                            {{ $formatDate($schedule->test_date, 'l, d/m/Y') }}
                                            <span class="block text-xs text-slate-500">{{ $schedule->time_range ?? 'Jam menyusul' }}</span>
                                        </span>
                                        <span class="text-slate-600">{{ $schedule->location ?: 'Lokasi menyusul' }}</span>
                                        <span class="{{ $pics->isEmpty() ? 'text-amber-700' : 'text-slate-600' }}">PIC: {{ $pics->implode(', ') ?: 'belum ada' }}</span>
                                        <span class="text-xs {{ $dayClass }}">{{ $dayLabel }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <footer class="flex flex-wrap items-center gap-2 border-t border-slate-100 px-5 py-3">
                            <span class="text-xs font-semibold text-slate-500">Kehadiran:</span>
                            @foreach($attendanceStyle as $value => [$label, $class])
                                <a href="{{ $summary['url'] . (str_contains($summary['url'], '?') ? '&' : '?') . 'kehadiran=' . $value }}"
                                   class="rounded-full border px-2.5 py-0.5 text-xs font-semibold transition hover:brightness-95 {{ $class }}">
                                    {{ $label }} <span class="tabular-nums">{{ $summary['attendance'][$value] }}</span>
                                </a>
                            @endforeach
                        </footer>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Belum ada batch tes pada {{ $selectedWave->name }}.</p>
                @endforelse
            </div>
        </section>

        {{-- Progres penilaian per tes --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Progres Penilaian</h2>
            <p class="mt-1 text-sm text-slate-600">Peserta yang sudah dinilai dari yang wajib mengikuti tiap tes (peserta tidak hadir tidak dihitung).</p>

            <div class="mt-5 grid grid-cols-2 gap-3 xl:grid-cols-4">
                @forelse($scoring as $row)
                    <a href="{{ $row['url'] }}" class="rounded-lg border border-slate-200 p-4 transition hover:border-polmind-blue hover:bg-blue-50/40">
                        <p class="text-sm font-semibold text-slate-800">{{ $row['component']->name }}</p>
                        <p class="mt-1 text-sm text-slate-600">
                            <span class="text-xl font-bold tabular-nums text-slate-900">{{ $row['done'] }}</span> / {{ $row['required'] }} dinilai
                        </p>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $row['required'] && $row['done'] >= $row['required'] ? 'bg-green-600' : 'bg-polmind-blue' }}" style="width: {{ $percent($row['done'], $row['required']) }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">{{ $row['required'] ? $percent($row['done'], $row['required']) . '% selesai' : 'Belum ada peserta wajib' }}</p>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Belum ada komponen tes aktif.</p>
                @endforelse
            </div>
        </section>
    @endif
</div>
@endsection
