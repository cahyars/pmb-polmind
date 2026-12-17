<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('selection_interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->unsignedTinyInteger('room_number')->nullable()->comment('Ruang 1 atau 2');
            $table->string('status', 20)->default('waiting')->comment('waiting, in_progress, completed');

            // PIC Dosen Notulis
            $table->foreignId('interviewer_dosen_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('interviewer_dosen_name')->nullable();

            // Pewawancara HR Industri 1 & 2
            $table->string('interviewer_1_name')->nullable();
            $table->decimal('interviewer_1_score', 5, 2)->nullable()->comment('Skor HR 1 (max 30)');
            $table->string('interviewer_2_name')->nullable();
            $table->decimal('interviewer_2_score', 5, 2)->nullable()->comment('Skor HR 2 (max 30)');

            // Rincian 6 Aspek Karakter (Opsional jika ingin arsip detail)
            $table->json('interviewer_scores_detail')->nullable()->comment('Breakdown 6 pilar HR 1 & 2');

            // Nilai Akhir Wawancara
            $table->decimal('actual_score', 5, 2)->nullable()->comment('Rata-rata HR 1 & 2 (max 30)');
            $table->decimal('final_percentage', 5, 2)->nullable()->comment('Konversi skala 100');

            // Peminatan & Rekomendasi
            $table->string('career_interest', 50)->nullable()->comment('dalam_negeri, luar_negeri, wirausaha');
            $table->foreignId('recommended_study_program_id')->nullable()->constrained('study_programs')->nullOnDelete();

            // Notulensi Kualitatif oleh Dosen
            $table->text('introduction_notes')->nullable()->comment('Intro, alasan pilih Polmind & prodi');
            $table->text('strengths_notes')->nullable()->comment('Kekuatan softskill & hardskill');
            $table->text('weaknesses_notes')->nullable()->comment('Kelemahan softskill & hardskill');
            $table->text('failure_notes')->nullable()->comment('Pengalaman gagal & solusi');
            $table->text('project_notes')->nullable()->comment('Pengalaman magang/proyek/organisasi');
            $table->text('industry_notes')->nullable()->comment('Tanya jawab pewawancara industri');
            $table->text('general_notes')->nullable()->comment('Catatan impresi, attitude, dll');

            // Waktu pelaksanaan
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['room_number', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('selection_interviews');
    }
};
