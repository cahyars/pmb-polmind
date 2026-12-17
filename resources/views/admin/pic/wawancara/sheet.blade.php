@extends('layouts.admin')

@section('title', 'Lembar Wawancara — ' . $applicant->full_name)
@section('page_title', 'Lembar Wawancara')
@section('page_subtitle', 'Notulensi live wawancara oleh Dosen / PIC.')

@section('content')
<div class="space-y-6 max-w-6xl mx-auto">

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

    {{-- Sticky Header Bar --}}
    <div class="sticky top-4 z-20 rounded-2xl border border-slate-200 bg-white/95 backdrop-blur-md p-4 shadow-sm">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.pic.interview.index', ['admission_wave_id' => $applicant->admission_wave_id, 'selection_group_id' => $applicant->selection_group_id, 'my_room' => $currentRoom]) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition shadow-xs">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-md {{ (int)$currentRoom === 1 ? 'bg-blue-600 text-white' : 'bg-purple-600 text-white' }} px-2.5 py-1 text-xs font-black uppercase tracking-wider shadow-xs"
                              {!! (int)$currentRoom === 1 ? 'style="background-color: #2563eb !important; color: #ffffff !important;"' : 'style="background-color: #7c3aed !important; color: #ffffff !important;"' !!}>
                            Ruang {{ $currentRoom }}
                        </span>
                        <h2 class="text-base font-bold text-slate-900 leading-none">{{ $applicant->full_name }}</h2>
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                        No. Peserta: <strong class="text-slate-800 font-mono">{{ $applicant->selection_number ?: ($applicant->registration_number ?? '-') }}</strong>
                        &bull; {{ $applicant->education?->school_name ?: 'Asal sekolah belum ada' }}
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex items-center gap-2">
                <button type="button" onclick="submitInterviewForm('save')"
                        class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-xs hover:bg-slate-50 transition">
                    Simpan Draf
                </button>
                <button type="button" onclick="submitInterviewForm('complete')"
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 transition flex items-center gap-1.5">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Selesai Wawancara
                </button>
            </div>
        </div>
    </div>

    {{-- Main Form Container --}}
    <form id="interview-form" action="{{ route('admin.pic.interview.update', $applicant) }}" method="POST">
        @csrf
        @method('PUT')
        <input type="hidden" name="room_number" value="{{ $currentRoom }}">
        <input type="hidden" name="action" id="form-action" value="save">

        <div class="grid gap-6 lg:grid-cols-3">

            {{-- Kolom Kiri: Profil Singkat & Nilai HR Fisik --}}
            <div class="space-y-6 lg:col-span-1">

                {{-- Card Profil Calon Mahasiswa --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Informasi Peserta</h3>
                    
                    <div class="space-y-3 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Program Studi Pilihan 1:</span>
                            <span class="font-bold text-slate-800 text-sm">
                                {{ $applicant->studyProgram?->name ?? '-' }} ({{ $applicant->studyProgram?->code }})
                            </span>
                        </div>

                        <div>
                            <span class="text-slate-400 block text-[11px]">Program Studi Pilihan 2:</span>
                            <span class="font-semibold text-slate-700">
                                {{ $applicant->secondStudyProgram ? $applicant->secondStudyProgram->name . ' (' . $applicant->secondStudyProgram->code . ')' : 'Tidak memilih prodi kedua' }}
                            </span>
                        </div>

                        <div class="pt-2 border-t border-slate-100 grid grid-cols-2 gap-2">
                            <div>
                                <span class="text-slate-400 block text-[11px]">Gelombang:</span>
                                <span class="font-semibold text-slate-800">{{ $applicant->admissionWave?->name ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Kelompok:</span>
                                <span class="font-semibold text-slate-800">{{ $applicant->selectionGroup?->name ?? 'Reguler' }}</span>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-100">
                            <span class="text-slate-400 block text-[11px]">Dosen Pencatat (Ruang {{ $currentRoom }}):</span>
                            <span class="font-bold text-polmind-blue">{{ auth()->user()->name }}</span>
                        </div>
                    </div>
                </div>

                {{-- Info Penilaian Lembar Fisik HR Industri (A3) --}}
                @if($interview->actual_score !== null)
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5 shadow-xs">
                        <div class="flex items-center justify-between text-xs font-bold text-emerald-900 mb-2">
                            <span class="flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Nilai HR Industri Sudah Ada
                            </span>
                            <span class="font-mono text-emerald-700 font-black text-sm">{{ $interview->final_percentage }} / 100</span>
                        </div>
                        <div class="text-xs text-slate-700 space-y-1 bg-white p-3 rounded-xl border border-emerald-100">
                            <div>HR 1: <strong class="text-slate-900">{{ $interview->interviewer_1_name ?: 'HR 1' }}</strong> ({{ $interview->interviewer_1_score ?? '-' }}/30)</div>
                            <div>HR 2: <strong class="text-slate-900">{{ $interview->interviewer_2_name ?: 'HR 2' }}</strong> ({{ $interview->interviewer_2_score ?? '-' }}/30)</div>
                            <div class="pt-1 border-t border-slate-100 text-[11px] text-slate-500 font-semibold">
                                Rata-rata Skor: <strong>{{ $interview->actual_score }}</strong> / 30
                            </div>
                        </div>
                    </div>
                @else
                    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/50 p-4 shadow-xs">
                        <div class="flex items-start gap-2.5">
                            <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white text-xs font-black">
                                i
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-indigo-900">Penilaian Fisik HR Industri (A3)</h4>
                                <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">
                                    Pewawancara industri menilai langsung di lembar fisik A3. Nilai HR akan diinput oleh tim PIC setelah seluruh sesi wawancara selesai di menu <strong>Nilai HR Industri</strong>.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Rekomendasi Alih Prodi --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <label class="block text-xs font-bold text-slate-800 mb-1">
                        Rekomendasi Switch / Alih Prodi
                    </label>
                    <p class="text-[11px] text-slate-400 mb-2">
                        Pilih jika saat wawancara peserta dinilai lebih cocok untuk diarahkan ke prodi lain (misal pilihan 2).
                    </p>
                    <select name="recommended_study_program_id"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 outline-none focus:border-polmind-blue">
                        <option value="">-- Tetap Sesuai Pilihan 1 --</option>
                        @foreach($studyPrograms as $sp)
                            <option value="{{ $sp->id }}" @selected(old('recommended_study_program_id', $interview->recommended_study_program_id) == $sp->id)>
                                {{ $sp->name }} ({{ $sp->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

            {{-- Kolom Kanan: Lembar Notulensi Live Dosen (Ergonomis & Cepat) --}}
            <div class="space-y-5 lg:col-span-2">

                {{-- Peminatan Karir --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <label class="block text-xs font-bold text-slate-800 mb-1">
                        Peminatan Karir Calon Mahasiswa (Wajib Ditanyakan)
                    </label>
                    <p class="text-[11px] text-slate-400 mb-3">Rencana dan harapan setelah lulus kuliah:</p>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <label class="relative flex cursor-pointer rounded-xl border border-slate-200 p-3 hover:bg-slate-50 transition has-[:checked]:border-polmind-blue has-[:checked]:bg-blue-50/50">
                            <input type="radio" name="career_interest" value="dalam_negeri"
                                   @checked(old('career_interest', $interview->career_interest) === 'dalam_negeri')
                                   class="sr-only">
                            <div class="text-xs">
                                <span class="font-bold text-slate-900 block">1. Bekerja Dalam Negeri</span>
                                <span class="text-[11px] text-slate-500">Industri kawasan MM2100 / Nasional</span>
                            </div>
                        </label>

                        <label class="relative flex cursor-pointer rounded-xl border border-slate-200 p-3 hover:bg-slate-50 transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/50">
                            <input type="radio" name="career_interest" value="luar_negeri"
                                   @checked(old('career_interest', $interview->career_interest) === 'luar_negeri')
                                   class="sr-only">
                            <div class="text-xs">
                                <span class="font-bold text-slate-900 block">2. Bekerja Luar Negeri</span>
                                <span class="text-[11px] text-slate-500">Jepang, Jerman, Global</span>
                            </div>
                        </label>

                        <label class="relative flex cursor-pointer rounded-xl border border-slate-200 p-3 hover:bg-slate-50 transition has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/50">
                            <input type="radio" name="career_interest" value="wirausaha"
                                   @checked(old('career_interest', $interview->career_interest) === 'wirausaha')
                                   class="sr-only">
                            <div class="text-xs">
                                <span class="font-bold text-slate-900 block">3. Wirausaha / Sendiri</span>
                                <span class="text-[11px] text-slate-500">Membangun bisnis mandiri</span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Notulensi: Latar Belakang & Intro --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <label class="block text-xs font-bold text-slate-800 mb-1">
                        1. Latar Belakang & Alasan Memilih Polmind / Prodi
                    </label>
                    <textarea name="introduction_notes" rows="2"
                              placeholder="Cth: Lulusan SMK MI jurusan Otomotif, alasan pilih TRM karena ingin mendalami CNC dan linier dengan pekerjaan orang tua..."
                              class="w-full rounded-xl border border-slate-300 p-3 text-xs font-medium text-slate-800 outline-none focus:border-polmind-blue transition">{{ old('introduction_notes', $interview->introduction_notes) }}</textarea>
                </div>

                {{-- Notulensi: Kekuatan & Kelemahan --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <label class="block text-xs font-bold text-slate-800 mb-1">
                            2. Kekuatan (Softskill + Hardskill)
                        </label>
                        <textarea name="strengths_notes" rows="3"
                                  placeholder="Cth: Cepat beradaptasi, bisa PLC dan AutoCAD dasar, sertifikat N4 Jepang, tekun..."
                                  class="w-full rounded-xl border border-slate-300 p-3 text-xs font-medium text-slate-800 outline-none focus:border-polmind-blue transition">{{ old('strengths_notes', $interview->strengths_notes) }}</textarea>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <label class="block text-xs font-bold text-slate-800 mb-1">
                            3. Kelemahan & Cara Menghadapinya
                        </label>
                        <textarea name="weaknesses_notes" rows="3"
                                  placeholder="Cth: Gugup di depan umum, pelupa (solusi selalu bawa buku catatan kecil), matematika kurang..."
                                  class="w-full rounded-xl border border-slate-300 p-3 text-xs font-medium text-slate-800 outline-none focus:border-polmind-blue transition">{{ old('weaknesses_notes', $interview->weaknesses_notes) }}</textarea>
                    </div>
                </div>

                {{-- Notulensi: Pengalaman Gagal & Pengalaman Magang/Projek --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <label class="block text-xs font-bold text-slate-800 mb-1">
                            4. Pengalaman Gagal & Evaluasi Diri
                        </label>
                        <textarea name="failure_notes" rows="3"
                                  placeholder="Cth: Gagal tes kerja di PT Denso karena kurang persiapan, gagal SNBT, remedial ujian..."
                                  class="w-full rounded-xl border border-slate-300 p-3 text-xs font-medium text-slate-800 outline-none focus:border-polmind-blue transition">{{ old('failure_notes', $interview->failure_notes) }}</textarea>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <label class="block text-xs font-bold text-slate-800 mb-1">
                            5. Pengalaman Proyek, Magang (PKL), / Organisasi
                        </label>
                        <textarea name="project_notes" rows="3"
                                  placeholder="Cth: PKL di PT Astra Otoparts bagian QC 6 bulan, ketua divisi osis, project bikin alat sensor..."
                                  class="w-full rounded-xl border border-slate-300 p-3 text-xs font-medium text-slate-800 outline-none focus:border-polmind-blue transition">{{ old('project_notes', $interview->project_notes) }}</textarea>
                    </div>
                </div>

                {{-- Notulensi: Tanya Jawab HR Industri --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <label class="block text-xs font-bold text-slate-800 mb-1">
                        6. Tanya Jawab Pewawancara Industri (HR)
                    </label>
                    <p class="text-[11px] text-slate-400 mb-2">Pertanyaan khusus dari HR dan respons/jawaban calon mahasiswa:</p>
                    <textarea name="industry_notes" rows="3"
                              placeholder="Cth: HR tanya: 'Jika ditempatkan shift malam bagaimana?' Jawaban: 'Siap dan sudah terbiasa karena pernah magang shift'..."
                              class="w-full rounded-xl border border-slate-300 p-3 text-xs font-medium text-slate-800 outline-none focus:border-polmind-blue transition">{{ old('industry_notes', $interview->industry_notes) }}</textarea>
                </div>

                {{-- Notulensi: Catatan Khusus & Sikap (Attitude) --}}
                <div class="rounded-2xl border border-amber-200 bg-amber-50/30 p-5 shadow-xs">
                    <label class="block text-xs font-bold text-amber-900 mb-1">
                        7. Catatan Sikap (Attitude), Impresi, & Catatan Rapat Pleno Dosen
                    </label>
                    <p class="text-[11px] text-amber-700/80 mb-2">
                        Catatan ini sangat penting untuk dibahas pada rapat tertutup dengan pimpinan:
                    </p>
                    <textarea name="general_notes" rows="3"
                              placeholder="Cth: Suara terlalu pelan tapi pemahaman logika bagus; Body language sopan; Ada riwayat kerja sambil kuliah; Rekomendasi dipertimbangkan..."
                              class="w-full rounded-xl border border-amber-300 bg-white p-3 text-xs font-medium text-slate-800 outline-none focus:border-amber-500 transition">{{ old('general_notes', $interview->general_notes) }}</textarea>
                </div>

                {{-- Bottom Action Bar --}}
                <div class="flex items-center justify-between pt-4">
                    <a href="{{ route('admin.pic.interview.index', ['admission_wave_id' => $applicant->admission_wave_id, 'selection_group_id' => $applicant->selection_group_id, 'my_room' => $currentRoom]) }}"
                       class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                        &larr; Kembali ke Antrean
                    </a>

                    <div class="flex items-center gap-2.5">
                        <button type="button" onclick="submitInterviewForm('save')"
                                class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-xs font-bold text-slate-700 shadow-xs hover:bg-slate-50 transition">
                            Simpan Draf (Ctrl+S)
                        </button>
                        <button type="button" onclick="submitInterviewForm('complete')"
                                class="rounded-xl bg-emerald-600 px-6 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 transition flex items-center gap-1.5">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Selesaikan Wawancara &rarr;
                        </button>
                    </div>
                </div>

            </div>

        </div>
    </form>

</div>

<script>
    // Submit form helper
    function submitInterviewForm(action) {
        document.getElementById('form-action').value = action;
        if (action === 'complete') {
            if (!confirm('Selesaikan sesi wawancara ini dan kembalikan ruangan ke status siap panggil?')) {
                return;
            }
        }
        document.getElementById('interview-form').submit();
    }

    // Shortcut Ctrl+S
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            submitInterviewForm('save');
        }
    });
</script>
@endsection
