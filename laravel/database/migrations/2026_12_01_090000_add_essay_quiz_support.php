<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz', function (Blueprint $table): void {
            if (! Schema::hasColumn('quiz', 'jumlah_soal')) {
                $table->unsignedSmallInteger('jumlah_soal')->nullable();
            }
            if (! Schema::hasColumn('quiz', 'total_poin')) {
                $table->unsignedSmallInteger('total_poin')->nullable();
            }
        });

        Schema::table('soal_quiz', function (Blueprint $table): void {
            if (! Schema::hasColumn('soal_quiz', 'tipe_soal')) {
                $table->string('tipe_soal', 20)->default('pilihan_ganda');
            }
            if (! Schema::hasColumn('soal_quiz', 'urutan')) {
                $table->unsignedSmallInteger('urutan')->default(0);
            }
            if (! Schema::hasColumn('soal_quiz', 'gambar')) {
                $table->string('gambar')->nullable();
            }
            if (! Schema::hasColumn('soal_quiz', 'bobot_nilai')) {
                $table->unsignedSmallInteger('bobot_nilai')->default(10);
            }
        });

        Schema::table('soal_quiz', function (Blueprint $table): void {
            foreach (['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'kunci_jawaban'] as $column) {
                if (Schema::hasColumn('soal_quiz', $column)) {
                    $table->string($column)->nullable()->change();
                }
            }
        });

        if (! Schema::hasTable('jawaban_quiz')) {
            Schema::create('jawaban_quiz', function (Blueprint $table): void {
                $table->id('id_jawaban');
                $table->unsignedBigInteger('id_hasil');
                $table->unsignedBigInteger('id_soal');
                $table->text('jawaban')->nullable();
                $table->decimal('nilai_diperoleh', 7, 2)->nullable();
                $table->unsignedBigInteger('dinilai_oleh')->nullable();
                $table->timestamp('dinilai_pada')->nullable();
                $table->timestamps();

                $table->unique(['id_hasil', 'id_soal']);
                $table->foreign('id_hasil')->references('id_hasil')->on('hasil_kuis_siswa')->cascadeOnDelete();
                $table->foreign('id_soal')->references('id_soal')->on('soal_quiz')->cascadeOnDelete();
                $table->foreign('dinilai_oleh')->references('id_guru')->on('guru')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban_quiz');

        Schema::table('soal_quiz', function (Blueprint $table): void {
            foreach (['tipe_soal', 'urutan'] as $column) {
                if (Schema::hasColumn('soal_quiz', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('quiz', function (Blueprint $table): void {
            foreach (['jumlah_soal', 'total_poin'] as $column) {
                if (Schema::hasColumn('quiz', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
