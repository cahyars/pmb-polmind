<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda pembayaran valid yang sudah dikembalikan (refund), misalnya formulir siswa SMK Mitra Industri
     * yang seharusnya gratis. Status pembayaran tetap 'valid' agar status invoice tidak berubah.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('refunded_at')->nullable()->after('verified_by_name');
            $table->string('refunded_by_name')->nullable()->after('refunded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['refunded_at', 'refunded_by_name']);
        });
    }
};
