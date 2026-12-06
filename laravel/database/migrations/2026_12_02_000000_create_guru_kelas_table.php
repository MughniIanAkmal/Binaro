<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Guru bisa mengampu lebih dari satu kelas.
     *
     * Sebelumnya guru di-lock ke satu kelas (guru.id_kelas). Kolom itu tetap
     * dipertahankan sebagai kelas utama supaya kode lama tidak rusak, dan
     * daftar lengkapnya sekarang disimpan di pivot guru_kelas.
     */
    public function up(): void
    {
        if (! Schema::hasTable('guru_kelas')) {
            Schema::create('guru_kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_guru');
                $table->unsignedBigInteger('id_kelas');
                $table->timestamps();
                $table->unique(['id_guru', 'id_kelas']);
                $table->foreign('id_guru')->references('id_guru')->on('guru')->cascadeOnDelete();
                $table->foreign('id_kelas')->references('id_kelas')->on('kelas')->cascadeOnDelete();
            });
        }

        // Isi pivot dari kolom lama supaya penugasan yang sudah ada tidak hilang.
        if (Schema::hasTable('guru') && Schema::hasColumn('guru', 'id_kelas')) {
            DB::table('guru')->whereNotNull('id_kelas')->orderBy('id_guru')->each(function ($row) {
                DB::table('guru_kelas')->insertOrIgnore([
                    'id_guru' => $row->id_guru,
                    'id_kelas' => $row->id_kelas,
                ]);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_kelas');
    }
};
