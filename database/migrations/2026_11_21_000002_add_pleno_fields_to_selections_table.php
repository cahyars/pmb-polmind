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
        Schema::table('selections', function (Blueprint $table) {
            $table->string('pleno_status')->nullable()->after('status')->index();
            // Nilai: 'lolos', 'cadangan', 'tidak_lolos' (null = belum diputuskan)
            $table->foreignId('pleno_study_program_id')->nullable()->after('pleno_status')->constrained('study_programs')->nullOnDelete();
            $table->text('pleno_notes')->nullable()->after('pleno_study_program_id');
            $table->timestamp('pleno_decided_at')->nullable()->after('pleno_notes');
            $table->string('pleno_decided_by')->nullable()->after('pleno_decided_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('selections', function (Blueprint $table) {
            $table->dropForeign(['pleno_study_program_id']);
            $table->dropColumn([
                'pleno_status',
                'pleno_study_program_id',
                'pleno_notes',
                'pleno_decided_at',
                'pleno_decided_by',
            ]);
        });
    }
};
