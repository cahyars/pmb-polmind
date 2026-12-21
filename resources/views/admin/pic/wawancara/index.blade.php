@extends('layouts.admin')

@section('title', 'Antrean & Monitoring Wawancara SPMB')
@section('page_title', 'Pos Wawancara (Live Monitoring)')
@section('page_subtitle', 'Antrean dinamis dan monitoring wawancara paralel (Ruang 1 & Ruang 2).')

@section('actions')
    <div class="flex items-center gap-2">
        @if(auth()->user()?->isAdmin() || auth()->user()?->isSelectionChair())
            <a href="{{ route('admin.pic.hub', array_filter(['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id') ?? null])) }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 shadow-xs transition">
                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span class="hidden sm:inline">Pilih Pos (Hub)</span>
            </a>
        @endif

        <div class="flex items-center gap-2 rounded-xl bg-slate-100 p-1 border border-slate-200 shadow-xs">
        {{-- Tombol R1 --}}
        <a href="{{ request()->fullUrlWithQuery(['my_room' => (int)$currentRoom === 1 ? 0 : 1]) }}"
           title="{{ (int)$currentRoom === 1 ? 'Peran Anda: Ruang 1 (Klik untuk lepas)' : 'Pilih Peran Ruang 1' }}"
           class="flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-black transition shadow-xs {{ (int)$currentRoom === 1 ? 'bg-blue-600 text-white ring-2 ring-blue-300' : 'bg-white text-blue-700 hover:bg-blue-50 border border-blue-200' }}"
           style="{{ (int)$currentRoom === 1 ? 'background-color: #2563eb !important; color: #ffffff !important;' : '' }}">
            <span class="h-2 w-2 rounded-full {{ (int)$currentRoom === 1 ? 'bg-white' : 'bg-blue-600' }}"></span>
            <span>R1</span>
            @if((int)$currentRoom === 1)
                <span class="text-[10px] font-normal opacity-90 hidden sm:inline">&bull; PIC</span>
            @endif
        </a>

        {{-- Tombol R2 --}}
        <a href="{{ request()->fullUrlWithQuery(['my_room' => (int)$currentRoom === 2 ? 0 : 2]) }}"
           title="{{ (int)$currentRoom === 2 ? 'Peran Anda: Ruang 2 (Klik untuk lepas)' : 'Pilih Peran Ruang 2' }}"
           class="flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-black transition shadow-xs {{ (int)$currentRoom === 2 ? 'bg-purple-600 text-white ring-2 ring-purple-300' : 'bg-white text-purple-700 hover:bg-purple-50 border border-purple-200' }}"
           style="{{ (int)$currentRoom === 2 ? 'background-color: #7c3aed !important; color: #ffffff !important;' : '' }}">
            <span class="h-2 w-2 rounded-full {{ (int)$currentRoom === 2 ? 'bg-white' : 'bg-purple-600' }}"></span>
            <span>R2</span>
            @if((int)$currentRoom === 2)
                <span class="text-[10px] font-normal opacity-90 hidden sm:inline">&bull; PIC</span>
            @endif
        </a>

        {{-- Mode Monitor (Semua) --}}
        <a href="{{ request()->fullUrlWithQuery(['my_room' => 0]) }}"
           title="Mode Hanya Monitor (Semua Ruangan)"
           class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-bold transition {{ (int)$currentRoom === 0 ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-200/60' }}"
           style="{{ (int)$currentRoom === 0 ? 'background-color: #1e293b !important; color: #ffffff !important;' : '' }}">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <span class="hidden sm:inline">Monitor</span>
        </a>
    </div>
@endsection

@section('content')
<div class="space-y-6">

    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-5 py-4 text-sm font-semibold text-green-700 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-green-600 hover:text-green-800">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-800">&times;</button>
        </div>
    @endif

    {{-- Live Room Status Banners (Ruang 1 & Ruang 2) --}}
    <div class="grid gap-4 md:grid-cols-2">
        {{-- Ruang 1 Card --}}
        <div class="rounded-2xl border {{ $room1ActiveInterview ? 'border-blue-300 bg-blue-50/70' : 'border-slate-200 bg-white' }} p-4 shadow-xs transition">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200/80">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-polmind-blue text-white text-xs font-black">1</span>
                    <h3 class="text-sm font-bold text-slate-800">Ruangan 1</h3>
                    @if($room1ActiveInterview)
                        <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-blue-800 animate-pulse">
                            <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                            Sedang Berlangsung
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-500">
                            Kosong / Siap Panggil
                        </span>
                    @endif
                </div>
                <div class="text-xs text-slate-500">
                    Dosen: <strong class="text-slate-700">{{ $room1ActiveInterview?->interviewer_dosen_name ?: 'Belum Ada' }}</strong>
                </div>
            </div>

            <div class="pt-3">
                @if($room1ActiveInterview && $room1Applicant)
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xs font-black text-polmind-blue tracking-wider">{{ $room1Applicant->selection_number ?: 'Peserta' }}</div>
                            <div class="text-base font-bold text-slate-900 leading-tight mt-0.5">{{ $room1Applicant->full_name }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $room1Applicant->studyProgram?->code ?? '-' }} | Kelompok: {{ $room1Applicant->selectionGroup?->name ?? 'Reguler' }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.pic.interview.sheet', [$room1Applicant, 'room' => 1]) }}"
                               class="rounded-xl bg-polmind-blue px-3.5 py-2 text-xs font-bold text-white shadow-xs hover:bg-polmind-blue/90 transition flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                                Buka Notulensi
                            </a>
                        </div>
                    </div>
                @else
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 py-1">
                        <div class="text-xs text-slate-500">
                            <span class="inline-block h-2 w-2 rounded-full bg-emerald-500 mr-1.5"></span>
                            Ruang 1 sedang kosong & siap digunakan.
                        </div>
                        @if($nextWaitingApplicant)
                            <form action="{{ route('admin.pic.interview.start', $nextWaitingApplicant) }}" method="POST">
                                @csrf
                                <input type="hidden" name="room_number" value="1">
                                <button type="submit"
                                        class="inline-flex items-center gap-2 rounded-xl bg-polmind-blue px-3.5 py-2 text-xs font-bold text-white shadow-xs hover:bg-polmind-blue/90 transition">
                                    <span>Panggil Berikutnya: <strong>{{ Str::limit($nextWaitingApplicant->full_name, 16) }}</strong> ({{ $nextWaitingApplicant->selection_number ?: '#Antrean' }})</span>
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400 italic">Semua antrean peserta sudah selesai.</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Ruang 2 Card --}}
        <div class="rounded-2xl border {{ $room2ActiveInterview ? 'border-purple-300 bg-purple-50/70' : 'border-slate-200 bg-white' }} p-4 shadow-xs transition">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200/80">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-600 text-white text-xs font-black" style="background-color: #7c3aed !important; color: #ffffff !important;">2</span>
                    <h3 class="text-sm font-bold text-slate-800">Ruangan 2</h3>
                    @if($room2ActiveInterview)
                        <span class="inline-flex items-center gap-1 rounded-full bg-purple-100 px-2.5 py-0.5 text-[11px] font-bold text-purple-800 animate-pulse border border-purple-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-purple-600" style="background-color: #7c3aed !important;"></span>
                            Sedang Berlangsung
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-500">
                            Kosong / Siap Panggil
                        </span>
                    @endif
                </div>
                <div class="text-xs text-slate-500">
                    Dosen: <strong class="text-slate-700">{{ $room2ActiveInterview?->interviewer_dosen_name ?: 'Belum Ada' }}</strong>
                </div>
            </div>

            <div class="pt-3">
                @if($room2ActiveInterview && $room2Applicant)
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xs font-black text-purple-700 tracking-wider" style="color: #7c3aed !important;">{{ $room2Applicant->selection_number ?: 'Peserta' }}</div>
                            <div class="text-base font-bold text-slate-900 leading-tight mt-0.5">{{ $room2Applicant->full_name }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $room2Applicant->studyProgram?->code ?? '-' }} | Kelompok: {{ $room2Applicant->selectionGroup?->name ?? 'Reguler' }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.pic.interview.sheet', [$room2Applicant, 'room' => 2]) }}"
                               class="rounded-xl bg-purple-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs hover:bg-purple-700 transition flex items-center gap-1.5"
                               style="background-color: #7c3aed !important; color: #ffffff !important;">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                                Buka Notulensi
                            </a>
                        </div>
                    </div>
                @else
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 py-1">
                        <div class="text-xs text-slate-500">
                            <span class="inline-block h-2 w-2 rounded-full bg-emerald-500 mr-1.5"></span>
                            Ruang 2 sedang kosong & siap digunakan.
                        </div>
                        @if($nextWaitingApplicant)
                            <form action="{{ route('admin.pic.interview.start', $nextWaitingApplicant) }}" method="POST">
                                @csrf
                                <input type="hidden" name="room_number" value="2">
                                <button type="submit"
                                        class="inline-flex items-center gap-2 rounded-xl bg-purple-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs hover:bg-purple-700 transition"
                                        style="background-color: #7c3aed !important; color: #ffffff !important;">
                                    <span>Panggil Berikutnya: <strong>{{ Str::limit($nextWaitingApplicant->full_name, 16) }}</strong> ({{ $nextWaitingApplicant->selection_number ?: '#Antrean' }})</span>
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400 italic">Semua antrean peserta sudah selesai.</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Filter & Action Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <form action="{{ route('admin.pic.interview.index') }}" method="GET" class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <input type="hidden" name="my_room" value="{{ $currentRoom }}">
            <input type="hidden" name="status" value="{{ $statusFilter }}">

            <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:items-center">
                {{-- Gelombang --}}
                <div class="min-w-[180px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Gelombang</label>
                    <select name="admission_wave_id" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                        @foreach($waves as $w)
                            <option value="{{ $w->id }}" @selected($selectedWaveId == $w->id)>
                                Gelombang {{ $w->wave_number }} ({{ $w->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @include('admin.pic.partials.batch-filter')

                {{-- Kelompok Tes --}}
                <div class="min-w-[180px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Kelompok Tes</label>
                    <select name="selection_group_id" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
                        <option value="">-- Semua Kelompok --</option>
                        @foreach($groups as $grp)
                            <option value="{{ $grp->id }}" @selected(request('selection_group_id') == $grp->id)>
                                {{ $grp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Cari Nama / No --}}
                <div class="min-w-[200px]">
                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pencarian</label>
                    <div class="relative mt-1">
                        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari nomor/nama peserta..."
                               class="w-full rounded-xl border border-slate-300 bg-white pl-8 pr-3 py-2 text-xs font-medium text-slate-800 outline-none focus:border-polmind-blue">
                        <svg class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>

                <div class="pt-5 flex items-center gap-2">
                    <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-slate-700 transition">
                        Filter
                    </button>
                    @if(request()->anyFilled(['selection_group_id', 'keyword', 'status']))
                        <a href="{{ route('admin.pic.interview.index', ['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id'), 'my_room' => $currentRoom]) }}"
                           class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            {{-- Tombol Aksi Cepat --}}
            <div class="pt-2 lg:pt-0 flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.pic.interview.hr-scores', ['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id'), 'selection_group_id' => request('selection_group_id')]) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-slate-900 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Input Nilai HR (Lembar A3)
                </a>

                <a href="{{ route('admin.pic.interview.print-a3', ['admission_wave_id' => $selectedWaveId, 'selection_batch_id' => request('selection_batch_id'), 'selection_group_id' => request('selection_group_id')]) }}"
                   target="_blank"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-xs hover:bg-slate-50 transition">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak Lembar A3 HR Industri
                </a>
            </div>
        </form>

        {{-- Filter Tabs Status --}}
        <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
            <a href="{{ request()->fullUrlWithQuery(['status' => 'all']) }}"
               class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $statusFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua Status ({{ $totalCount }})
            </a>
            <a href="{{ request()->fullUrlWithQuery(['status' => 'waiting']) }}"
               class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $statusFilter === 'waiting' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                Menunggu Antrean ({{ $waitingCount }})
            </a>
            <a href="{{ request()->fullUrlWithQuery(['status' => 'in_progress']) }}"
               class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $statusFilter === 'in_progress' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
                Sedang Diuji ({{ $inProgressCount }})
            </a>
            <a href="{{ request()->fullUrlWithQuery(['status' => 'completed']) }}"
               class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $statusFilter === 'completed' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                Selesai ({{ $completedCount }})
            </a>
        </div>
    </div>

    {{-- Shared Pool Queue Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="relative overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 font-bold text-slate-700">
                        <th class="px-4 py-3.5 w-14 text-center">No</th>
                        <th class="px-4 py-3.5 w-28">No. Peserta</th>
                        <th class="px-4 py-3.5">Calon Mahasiswa</th>
                        <th class="px-4 py-3.5">Pilihan Prodi</th>
                        <th class="px-4 py-3.5">Kelompok</th>
                        <th class="px-4 py-3.5">Status Wawancara</th>
                        <th class="px-4 py-3.5 text-center">Nilai HR (Max 30)</th>
                        <th class="px-4 py-3.5 text-right">Aksi Panggilan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($applicants as $index => $app)
                        @php
                            $itw = $app->interview;
                            $status = $itw?->status ?? 'waiting';
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition {{ $status === 'in_progress' ? 'bg-blue-50/40' : '' }}">
                            <td class="px-4 py-3 text-center text-slate-400 font-medium">
                                {{ $applicants->firstItem() + $index }}
                            </td>

                            {{-- No Peserta --}}
                            <td class="px-4 py-3">
                                <span class="inline-block rounded-lg bg-slate-100 px-2 py-1 font-mono font-bold text-slate-800 text-[11px] border border-slate-200">
                                    {{ $app->selection_number ?: ($app->registration_number ?? '-') }}
                                </span>
                            </td>

                            {{-- Calon Mahasiswa --}}
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 text-sm leading-tight">{{ $app->full_name }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $app->education?->school_name ?: 'Asal sekolah belum diisi' }}
                                </div>
                            </td>

                            {{-- Prodi Pilihan --}}
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">
                                    1. {{ $app->studyProgram?->code ?? '-' }}
                                </div>
                                @if($app->secondStudyProgram)
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        2. {{ $app->secondStudyProgram->code }}
                                    </div>
                                @endif
                            </td>

                            {{-- Kelompok Tes --}}
                            <td class="px-4 py-3">
                                @if($app->selectionGroup)
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 border border-slate-200">
                                        {{ $app->selectionGroup->name }}
                                    </span>
                                @else
                                    <span class="text-slate-400 italic text-[11px]">-</span>
                                @endif
                            </td>

                            {{-- Status Wawancara --}}
                            <td class="px-4 py-3">
                                @if($status === 'waiting')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700 border border-amber-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Menunggu Antrean
                                    </span>
                                @elseif($status === 'in_progress')
                                    <div class="inline-flex flex-col">
                                        @if((int)$itw->room_number === 2)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-100 px-2.5 py-1 text-[11px] font-bold text-purple-800 border border-purple-300 animate-pulse">
                                                <span class="h-1.5 w-1.5 rounded-full bg-purple-600" style="background-color: #7c3aed !important;"></span>
                                                Sedang di Ruang 2
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-2.5 py-1 text-[11px] font-bold text-blue-800 border border-blue-300 animate-pulse">
                                                <span class="h-1.5 w-1.5 rounded-full bg-blue-600" style="background-color: #2563eb !important;"></span>
                                                Sedang di Ruang 1
                                            </span>
                                        @endif
                                        <span class="text-[10px] text-slate-400 mt-0.5">
                                            Oleh: {{ $itw->interviewer_dosen_name ?: 'Dosen' }}
                                        </span>
                                    </div>
                                @elseif($status === 'completed')
                                    <div class="inline-flex flex-col">
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 border border-emerald-200">
                                                <svg class="h-3 w-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                Selesai
                                            </span>
                                            @if((int)$itw->room_number === 2)
                                                <span class="rounded-md bg-purple-100 text-purple-800 border border-purple-300 px-1.5 py-0.5 text-[10px] font-black" style="background-color: #f3e8ff; color: #6b21a8; border-color: #d8b4fe;">R2</span>
                                            @else
                                                <span class="rounded-md bg-blue-100 text-blue-800 border border-blue-300 px-1.5 py-0.5 text-[10px] font-black" style="background-color: #dbeafe; color: #1e40af; border-color: #93c5fd;">R1</span>
                                            @endif
                                        </div>
                                        @if($itw->final_percentage !== null)
                                            <span class="text-[10px] font-semibold text-slate-500 mt-0.5">
                                                Nilai: <strong class="text-slate-800">{{ $itw->final_percentage }}</strong> / 100
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            {{-- Nilai HR --}}
                            <td class="px-4 py-3 text-center">
                                @if($itw && $itw->actual_score !== null)
                                    <div class="font-mono font-bold text-slate-800 text-xs">
                                        {{ $itw->actual_score }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        HR1: {{ $itw->interviewer_1_score ?? '-' }} | HR2: {{ $itw->interviewer_2_score ?? '-' }}
                                    </div>
                                @else
                                    <span class="text-slate-300 text-xs">-</span>
                                @endif
                            </td>

                            {{-- Aksi Panggilan --}}
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($status === 'waiting')
                                        {{-- Tombol Panggil Masuk sesuai My Room --}}
                                        @if((int)$currentRoom === 1)
                                            <div class="flex items-center justify-end gap-1.5">
                                                <form action="{{ route('admin.pic.interview.start', $app) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="room_number" value="1">
                                                    <button type="submit"
                                                            class="rounded-xl bg-blue-600 hover:bg-blue-700 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition flex items-center gap-1"
                                                            style="background-color: #2563eb !important; color: #ffffff !important;">
                                                        <span>Panggil ke R1</span>
                                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                                        </svg>
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.pic.interview.start', $app) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="room_number" value="2">
                                                    <button type="submit" title="Panggil langsung ke Ruang 2"
                                                            class="rounded-xl bg-purple-50 border border-purple-200 hover:bg-purple-100 px-2.5 py-1.5 text-xs font-bold text-purple-700 transition"
                                                            style="background-color: #faf5ff; border-color: #e9d5ff; color: #7c3aed;">
                                                        + R2
                                                    </button>
                                                </form>
                                            </div>
                                        @elseif((int)$currentRoom === 2)
                                            <div class="flex items-center justify-end gap-1.5">
                                                <form action="{{ route('admin.pic.interview.start', $app) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="room_number" value="2">
                                                    <button type="submit"
                                                            class="rounded-xl bg-purple-600 hover:bg-purple-700 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition flex items-center gap-1"
                                                            style="background-color: #7c3aed !important; color: #ffffff !important;">
                                                        <span>Panggil ke R2</span>
                                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                                        </svg>
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.pic.interview.start', $app) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="room_number" value="1">
                                                    <button type="submit" title="Panggil langsung ke Ruang 1"
                                                            class="rounded-xl bg-blue-50 border border-blue-200 hover:bg-blue-100 px-2.5 py-1.5 text-xs font-bold text-blue-700 transition"
                                                            style="background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8;">
                                                        + R1
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            {{-- Dropdown pilihan ruangan jika user hanya monitor --}}
                                            <div class="flex items-center justify-end gap-1.5">
                                                <form action="{{ route('admin.pic.interview.start', $app) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="room_number" value="1">
                                                    <button type="submit" class="rounded-xl bg-blue-50 border border-blue-200 px-2.5 py-1.5 text-xs font-bold text-blue-700 hover:bg-blue-100 transition"
                                                            style="background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8;">
                                                        + Ruang 1
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.pic.interview.start', $app) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="room_number" value="2">
                                                    <button type="submit" class="rounded-xl bg-purple-50 border border-purple-200 px-2.5 py-1.5 text-xs font-bold text-purple-700 hover:bg-purple-100 transition"
                                                            style="background-color: #faf5ff; border-color: #e9d5ff; color: #7c3aed;">
                                                        + Ruang 2
                                                    </button>
                                                </form>
                                            </div>
                                        @endif

                                    @elseif($status === 'in_progress')
                                        {{-- Lanjut Notulensi --}}
                                        @if((int)$itw->room_number === 2)
                                            <a href="{{ route('admin.pic.interview.sheet', [$app, 'room' => 2]) }}"
                                               class="rounded-xl bg-purple-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-purple-700 transition"
                                               style="background-color: #7c3aed !important; color: #ffffff !important;">
                                                Notulensi (R2)
                                            </a>
                                        @else
                                            <a href="{{ route('admin.pic.interview.sheet', [$app, 'room' => 1]) }}"
                                               class="rounded-xl bg-blue-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-blue-700 transition"
                                               style="background-color: #2563eb !important; color: #ffffff !important;">
                                                Notulensi (R1)
                                            </a>
                                        @endif

                                        {{-- Tombol Batal/Reset Antrean jika salah panggil --}}
                                        <form action="{{ route('admin.pic.interview.reset', $app) }}" method="POST" onsubmit="return confirm('Kembalikan {{ $app->full_name }} ke antrean menunggu?')">
                                            @csrf
                                            <button type="submit" title="Batalkan dan kembalikan ke antrean" class="rounded-lg p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 transition">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </form>

                                    @elseif($status === 'completed')
                                        {{-- Buka Review / Edit Nilai --}}
                                        <a href="{{ route('admin.pic.interview.sheet', [$app, 'room' => $itw->room_number]) }}"
                                           class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition flex items-center gap-1">
                                            <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Lihat / Edit
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">
                                Tidak ada data calon mahasiswa yang memenuhi filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applicants->hasPages())
            <div class="border-t border-slate-200 bg-white px-4 py-3">
                {{ $applicants->links() }}
            </div>
        @endif
    </div>

</div>

{{-- Polling Script ringan tiap 15 detik --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const waveId = {{ $selectedWaveId ?? 'null' }};
        if (!waveId) return;

        function refreshQueueStatus() {
            fetch(`{{ route('admin.pic.interview.poll') }}?admission_wave_id=${waveId}&selection_batch_id={{ $selectedBatchId ?? 'all' }}`)
                .then(res => res.json())
                .then(data => {
                    const elTotal = document.getElementById('stat-total');
                    const elWaiting = document.getElementById('stat-waiting');
                    const elProgress = document.getElementById('stat-progress');
                    const elCompleted = document.getElementById('stat-completed');

                    if (elTotal) elTotal.textContent = data.total;
                    if (elWaiting) elWaiting.textContent = data.waiting;
                    if (elProgress) elProgress.textContent = data.in_progress;
                    if (elCompleted) elCompleted.textContent = data.completed;
                })
                .catch(() => {});
        }

        // Jalankan tiap 15 detik
        setInterval(refreshQueueStatus, 15000);
    });
</script>
@endsection
