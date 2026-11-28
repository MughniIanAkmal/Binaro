<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finalisasi presensi harian per kelas: guru mengunci absensi hari itu,
     * lalu scan / ubah status untuk tanggal+kelas tersebut diblokir.
     */
    public function up(): void
    {
        Schema::create('absensi_kunci', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->unsignedBigInteger('id_rooms');
            $table->unsignedBigInteger('id_guru')->nullable();
            $table->timestamp('kunci_pada')->useCurrent();
            $table->timestamps();

            $table->unique(['tanggal', 'id_rooms']);
            $table->foreign('id_rooms')->references('id_rooms')->on('kelas')->cascadeOnDelete();
            $table->foreign('id_guru')->references('id_guru')->on('guru')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_kunci');
    }
};
