<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'role_id']);
        });

        // Seed roles standar
        $now = now();
        $roles = [
            ['code' => 'admin', 'name' => 'Admin PMB', 'description' => 'Akses penuh ke seluruh sistem tanpa terkecuali.', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'operator', 'name' => 'Operator PMB', 'description' => 'Operasional pendaftaran, data camaba, dan verifikasi berkas.', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'ketua_spmb', 'name' => 'Ketua SPMB', 'description' => 'Kelola persiapan seleksi, jadwal, nomor peserta, dan kelompok tes.', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'pic_spmb', 'name' => 'PIC SPMB', 'description' => 'Pengawas/penguji seleksi untuk input nilai tes peserta.', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'keuangan', 'name' => 'Keuangan PMB', 'description' => 'Approval dan verifikasi pembayaran, rekap formulir dan daftar ulang.', 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('roles')->insert($roles);

        // Migrasikan user yang sudah ada berdasarkan kolom role lama
        $roleMap = DB::table('roles')->pluck('id', 'code');

        $users = DB::table('users')->select('id', 'role')->get();
        $pivots = [];

        foreach ($users as $user) {
            $code = $user->role ?? 'operator';
            if (isset($roleMap[$code])) {
                $pivots[] = [
                    'user_id' => $user->id,
                    'role_id' => $roleMap[$code],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (! empty($pivots)) {
            DB::table('role_user')->insertOrIgnore($pivots);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');
    }
};
