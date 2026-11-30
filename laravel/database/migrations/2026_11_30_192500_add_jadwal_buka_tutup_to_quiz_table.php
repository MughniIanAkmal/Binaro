<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz', function (Blueprint $table) {
            if (! Schema::hasColumn('quiz', 'waktu_mulai')) {
                $table->dateTime('waktu_mulai')->nullable()->after('durasi_menit');
            }
            if (! Schema::hasColumn('quiz', 'waktu_selesai')) {
                $table->dateTime('waktu_selesai')->nullable()->after('waktu_mulai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quiz', function (Blueprint $table) {
            $drop = [];
            if (Schema::hasColumn('quiz', 'waktu_mulai')) {
                $drop[] = 'waktu_mulai';
            }
            if (Schema::hasColumn('quiz', 'waktu_selesai')) {
                $drop[] = 'waktu_selesai';
            }
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
