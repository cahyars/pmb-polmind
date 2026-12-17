<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Batch tes seleksi dalam satu gelombang. Tiap gelombang selalu punya batch pertama; batch berikutnya
        // dibuat bila pendaftar terlalu banyak atau untuk tes susulan.
        Schema::create('selection_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_wave_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('name', 100);
            $table->boolean('is_makeup')->default(false);
            // Nomor peserta pertama batch ini, contoh 201 untuk 1.201. Tiap batch memakai range berbeda.
            $table->unsignedSmallInteger('number_start')->default(1);
            // Kosong untuk batch pertama, yang memakai tanggal di admission_waves.
            $table->date('announcement_date')->nullable();
            $table->date('re_registration_start_date')->nullable();
            $table->date('re_registration_end_date')->nullable();
            $table->timestamps();

            $table->unique(['admission_wave_id', 'number']);
        });

        Schema::table('selection_schedules', function (Blueprint $table) {
            $table->foreignId('selection_batch_id')->nullable()->after('admission_wave_id')->constrained()->cascadeOnDelete();
        });

        Schema::table('selection_groups', function (Blueprint $table) {
            $table->foreignId('selection_batch_id')->nullable()->after('admission_wave_id')->constrained()->cascadeOnDelete();
        });

        Schema::table('applicants', function (Blueprint $table) {
            // Batch tempat camaba dijadwalkan tes; null berarti belum dijadwalkan.
            $table->foreignId('selection_batch_id')->nullable()->after('selection_sequence')->constrained()->nullOnDelete();
            // hadir, sebagian, tidak_hadir; null berarti belum ditandai.
            $table->string('selection_attendance', 20)->nullable()->after('selection_batch_id');
        });

        // Batch yang ditinggalkan peserta (dipindah atau susulan), beserta nomor dan kehadirannya saat itu.
        Schema::create('selection_batch_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('selection_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch_name', 100);
            $table->unsignedSmallInteger('selection_sequence')->nullable();
            $table->string('selection_number', 20)->nullable();
            $table->string('attendance', 20)->nullable();
            $table->string('moved_by_name')->nullable();
            $table->timestamps();
        });

        // Data yang sudah ada menjadi Batch 1.
        $now = now();

        foreach (DB::table('admission_waves')->pluck('id') as $waveId) {
            $batchId = DB::table('selection_batches')->insertGetId([
                'admission_wave_id' => $waveId,
                'number' => 1,
                'name' => 'Batch 1',
                'number_start' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('selection_schedules')->where('admission_wave_id', $waveId)->update(['selection_batch_id' => $batchId]);
            DB::table('selection_groups')->where('admission_wave_id', $waveId)->update(['selection_batch_id' => $batchId]);
            DB::table('applicants')->where('admission_wave_id', $waveId)->whereNotNull('selection_sequence')->update(['selection_batch_id' => $batchId]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('selection_batch_histories');

        Schema::table('applicants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('selection_batch_id');
            $table->dropColumn('selection_attendance');
        });

        foreach (['selection_groups', 'selection_schedules'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('selection_batch_id'));
        }

        Schema::dropIfExists('selection_batches');
    }
};
