<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model dipindah dari App\Features\Models ke App\Models, tetapi baris morph
 * lama (token Sanctum & notifikasi) masih menyimpan namespace lama. Saat baris
 * itu dipakai, Eloquent gagal menemukan class dan request berakhir 500.
 */
return new class extends Migration
{
    private const LEGACY_PREFIX = 'App\\Features\\Models\\';

    private const CURRENT_PREFIX = 'App\\Models\\';

    public function up(): void
    {
        $this->normalizeMorphColumn('personal_access_tokens', 'tokenable_type');
        $this->normalizeMorphColumn('notifications', 'notifiable_type');
    }

    public function down(): void
    {
        // Perbaikan data satu arah: mengembalikan namespace lama akan
        // menghidupkan lagi error "class not found" saat autentikasi.
    }

    private function normalizeMorphColumn(string $table, string $column): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        DB::table($table)
            ->distinct()
            ->pluck($column)
            ->filter(fn ($type) => is_string($type) && str_starts_with($type, self::LEGACY_PREFIX))
            ->each(function (string $legacyType) use ($table, $column): void {
                DB::table($table)
                    ->where($column, $legacyType)
                    ->update([
                        $column => self::CURRENT_PREFIX.substr($legacyType, strlen(self::LEGACY_PREFIX)),
                    ]);
            });
    }
};
