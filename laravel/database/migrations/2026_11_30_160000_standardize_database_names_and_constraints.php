<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CLASS_FOREIGN_KEYS = [
        ['guru', 'id_rooms', 'kelas', 'id_rooms', 'set null'],
        ['siswa', 'id_rooms', 'kelas', 'id_rooms', 'set null'],
        ['jadwal_mata_pelajaran', 'id_rooms', 'kelas', 'id_rooms', 'set null'],
        ['mata_pelajaran', 'id_rooms', 'kelas', 'id_rooms', 'set null'],
        ['absensi_kunci', 'id_rooms', 'kelas', 'id_rooms', 'cascade'],
    ];

    public function up(): void
    {
        $this->dropForeignKeysForColumn('id_rooms');

        $this->renameColumnIfExists('kelas', 'id_rooms', 'id_kelas');
        $this->renameColumnIfExists('kelas', 'pararel', 'paralel');
        $this->renameColumnIfExists('guru', 'id_rooms', 'id_kelas');
        $this->renameColumnIfExists('guru', 'no_hp', 'nomor_hp');
        $this->renameColumnIfExists('siswa', 'id_rooms', 'id_kelas');
        $this->renameColumnIfExists('siswa', 'nm_siswa', 'nama_siswa');
        $this->renameColumnIfExists('siswa', 'no_hp', 'nomor_hp');
        $this->renameColumnIfExists('jadwal_mata_pelajaran', 'id_rooms', 'id_kelas');
        $this->renameColumnIfExists('jadwal_mata_pelajaran', 'time_slot_id', 'id_slot_waktu');
        $this->renameColumnIfExists('mata_pelajaran', 'id_rooms', 'id_kelas');
        $this->renameColumnIfExists('absensi_kunci', 'id_rooms', 'id_kelas');
        $this->renameColumnIfExists('pr', 'tgl_tenggat', 'tanggal_tenggat');
        $this->renameColumnIfExists('absensi_settings', 'key', 'kunci');
        $this->renameColumnIfExists('absensi_settings', 'value', 'nilai');
        $this->renameTableIfNeeded('absensi_settings', 'pengaturan_absensi');
        $this->renameTableIfNeeded('time_slots', 'slot_waktu');
        $this->renameTableIfNeeded('guru_mapel', 'guru_mata_pelajaran');

        if (Schema::hasTable('siswa') && ! Schema::hasColumn('siswa', 'foto_profil')) {
            Schema::table('siswa', function (Blueprint $table): void {
                $table->string('foto_profil', 255)->nullable();
            });
        }

        foreach (['qr_image_path', 'is_active'] as $column) {
            if (Schema::hasTable('barcode') && Schema::hasColumn('barcode', $column)) {
                Schema::table('barcode', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }

        $this->dropEmptyLegacyTables();
        $this->archiveOrphanedQuizQuestions();
        $this->addMissingClassForeignKeys();
        $this->addMissingAssessmentConstraints();
        $this->addMissingScheduleForeignKey();
        $this->addBarcodeUniqueness();
    }

    public function down(): void
    {
        $this->dropForeignKeyIfExists('jadwal_mata_pelajaran', 'id_slot_waktu', 'slot_waktu');
        $this->dropForeignKeyIfExists('soal_quiz', 'id_quiz', 'quiz');
        $this->dropForeignKeyIfExists('hasil_kuis_siswa', 'id_quiz', 'quiz');
        $this->dropForeignKeyIfExists('hasil_kuis_siswa', 'id_siswa', 'siswa');
        $this->dropForeignKeyIfExists('quiz_target_siswa', 'id_quiz', 'quiz');
        $this->dropForeignKeyIfExists('quiz_target_siswa', 'id_siswa', 'siswa');

        $this->dropUniqueIndex('hasil_kuis_siswa', ['id_quiz', 'id_siswa']);
        $this->dropUniqueIndex('barcode', ['id_siswa']);

        $this->restoreArchivedQuizQuestions();
        $this->createLegacyGradeTables();

        $this->dropForeignKeysForColumn('id_kelas');
        $this->renameColumnIfExists('kelas', 'id_kelas', 'id_rooms');
        $this->renameColumnIfExists('kelas', 'paralel', 'pararel');
        $this->renameColumnIfExists('guru', 'id_kelas', 'id_rooms');
        $this->renameColumnIfExists('guru', 'nomor_hp', 'no_hp');
        $this->renameColumnIfExists('siswa', 'id_kelas', 'id_rooms');
        $this->renameColumnIfExists('siswa', 'nama_siswa', 'nm_siswa');
        $this->renameColumnIfExists('siswa', 'nomor_hp', 'no_hp');
        $this->renameColumnIfExists('jadwal_mata_pelajaran', 'id_kelas', 'id_rooms');
        $this->renameColumnIfExists('jadwal_mata_pelajaran', 'id_slot_waktu', 'time_slot_id');
        $this->renameColumnIfExists('mata_pelajaran', 'id_kelas', 'id_rooms');
        $this->renameColumnIfExists('absensi_kunci', 'id_kelas', 'id_rooms');
        $this->renameColumnIfExists('pr', 'tanggal_tenggat', 'tgl_tenggat');
        $this->renameColumnIfExists('pengaturan_absensi', 'kunci', 'key');
        $this->renameColumnIfExists('pengaturan_absensi', 'nilai', 'value');

        $this->renameTableIfNeeded('pengaturan_absensi', 'absensi_settings');
        $this->renameTableIfNeeded('slot_waktu', 'time_slots');
        $this->renameTableIfNeeded('guru_mata_pelajaran', 'guru_mapel');

        if (Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'foto_profil')) {
            Schema::table('siswa', function (Blueprint $table): void {
                $table->dropColumn('foto_profil');
            });
        }

        if (Schema::hasTable('barcode')) {
            Schema::table('barcode', function (Blueprint $table): void {
                if (! Schema::hasColumn('barcode', 'qr_image_path')) {
                    $table->string('qr_image_path', 255)->nullable();
                }
                if (! Schema::hasColumn('barcode', 'is_active')) {
                    $table->boolean('is_active')->default(true);
                }
            });
        }

        $this->restoreClassForeignKeys();
    }

    private function dropForeignKeysForColumn(string $column): void
    {
        foreach (Schema::getTables() as $tableInfo) {
            $tableName = is_array($tableInfo) ? ($tableInfo['name'] ?? null) : ($tableInfo->name ?? null);
            if (! $tableName) {
                continue;
            }

            foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
                $foreignKey = (array) $foreignKey;
                if (in_array($column, $foreignKey['columns'] ?? [], true)) {
                    $this->dropForeignKey($tableName, $foreignKey);
                }
            }
        }
    }

    private function renameColumnIfExists(string $table, string $from, string $to): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $from) || Schema::hasColumn($table, $to)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($from, $to): void {
            $blueprint->renameColumn($from, $to);
        });
    }

    private function renameTableIfNeeded(string $from, string $to): void
    {
        if (Schema::hasTable($from) && ! Schema::hasTable($to)) {
            Schema::rename($from, $to);
        }
    }

    private function dropEmptyLegacyTables(): void
    {
        foreach (['hasil_nilai', 'nilai'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Migration dihentikan: tabel {$table} masih berisi data.");
            }
        }

        Schema::dropIfExists('hasil_nilai');
        Schema::dropIfExists('nilai');
    }

    private function archiveOrphanedQuizQuestions(): void
    {
        if (! Schema::hasTable('soal_quiz') || ! Schema::hasTable('quiz')) {
            return;
        }

        $orphans = DB::table('soal_quiz')
            ->select('soal_quiz.*')
            ->leftJoin('quiz', 'quiz.id_quiz', '=', 'soal_quiz.id_quiz')
            ->whereNull('quiz.id_quiz')
            ->get();

        if ($orphans->isEmpty()) {
            return;
        }

        if (! Schema::hasTable('soal_quiz_terarsip')) {
            Schema::create('soal_quiz_terarsip', function (Blueprint $table): void {
                $table->unsignedBigInteger('id_soal')->primary();
                $table->unsignedBigInteger('id_quiz');
                $table->text('pertanyaan');
                $table->string('gambar')->nullable();
                $table->string('opsi_a');
                $table->string('opsi_b');
                $table->string('opsi_c');
                $table->string('opsi_d');
                $table->string('kunci_jawaban');
                $table->unsignedInteger('bobot_nilai')->default(10);
                $table->string('tingkat_kesulitan', 20)->default('sedang');
                $table->timestamps();
                $table->timestamp('diarsipkan_pada')->useCurrent();
            });
        }

        foreach ($orphans as $orphan) {
            $row = (array) $orphan;
            $row['diarsipkan_pada'] = now();
            DB::table('soal_quiz_terarsip')->updateOrInsert(
                ['id_soal' => $row['id_soal']],
                $row
            );
        }

        DB::table('soal_quiz')->whereIn('id_soal', $orphans->pluck('id_soal'))->delete();
    }

    private function restoreArchivedQuizQuestions(): void
    {
        if (! Schema::hasTable('soal_quiz_terarsip')) {
            return;
        }

        foreach (DB::table('soal_quiz_terarsip')->get() as $archived) {
            $row = (array) $archived;
            unset($row['diarsipkan_pada']);

            if (DB::table('soal_quiz')->where('id_soal', $row['id_soal'])->exists()) {
                throw new RuntimeException("Tidak dapat mengembalikan soal arsip: ID {$row['id_soal']} sudah digunakan.");
            }

            DB::table('soal_quiz')->insert($row);
        }

        Schema::drop('soal_quiz_terarsip');
    }

    private function addMissingClassForeignKeys(): void
    {
        $foreignKeys = [
            ['guru', 'id_kelas', 'kelas', 'id_kelas', 'set null', 'guru_id_kelas_foreign'],
            ['siswa', 'id_kelas', 'kelas', 'id_kelas', 'set null', 'siswa_id_kelas_foreign'],
            ['jadwal_mata_pelajaran', 'id_kelas', 'kelas', 'id_kelas', 'set null', 'jadwal_mata_pelajaran_id_kelas_foreign'],
            ['mata_pelajaran', 'id_kelas', 'kelas', 'id_kelas', 'set null', 'mata_pelajaran_id_kelas_foreign'],
            ['absensi_kunci', 'id_kelas', 'kelas', 'id_kelas', 'cascade', 'absensi_kunci_id_kelas_foreign'],
        ];

        foreach ($foreignKeys as $foreignKey) {
            $this->addForeignKeyIfMissing(...$foreignKey);
        }
    }

    private function addMissingAssessmentConstraints(): void
    {
        $this->archiveOrphanedQuizQuestions();
        $this->assertNoOrphans('hasil_kuis_siswa', 'id_quiz', 'quiz', 'id_quiz');
        $this->assertNoOrphans('hasil_kuis_siswa', 'id_siswa', 'siswa', 'id_siswa');
        $this->assertNoOrphans('soal_quiz', 'id_quiz', 'quiz', 'id_quiz');
        $this->assertNoOrphans('quiz_target_siswa', 'id_quiz', 'quiz', 'id_quiz');
        $this->assertNoOrphans('quiz_target_siswa', 'id_siswa', 'siswa', 'id_siswa');

        if (! $this->hasUniqueIndex('hasil_kuis_siswa', ['id_quiz', 'id_siswa'])) {
            $this->assertNoDuplicates('hasil_kuis_siswa', ['id_quiz', 'id_siswa']);
            Schema::table('hasil_kuis_siswa', function (Blueprint $table): void {
                $table->unique(['id_quiz', 'id_siswa'], 'uq_hasil_kuis_quiz_siswa');
            });
        }

        $this->addForeignKeyIfMissing('soal_quiz', 'id_quiz', 'quiz', 'id_quiz', 'cascade', 'soal_quiz_id_quiz_fk');
        $this->addForeignKeyIfMissing('hasil_kuis_siswa', 'id_quiz', 'quiz', 'id_quiz', 'cascade', 'hasil_kuis_siswa_id_quiz_fk');
        $this->addForeignKeyIfMissing('hasil_kuis_siswa', 'id_siswa', 'siswa', 'id_siswa', 'cascade', 'hasil_kuis_siswa_id_siswa_fk');
        $this->addForeignKeyIfMissing('quiz_target_siswa', 'id_quiz', 'quiz', 'id_quiz', 'cascade', 'quiz_target_siswa_id_quiz_fk');
        $this->addForeignKeyIfMissing('quiz_target_siswa', 'id_siswa', 'siswa', 'id_siswa', 'cascade', 'quiz_target_siswa_id_siswa_fk');
    }

    private function addMissingScheduleForeignKey(): void
    {
        if (! Schema::hasTable('jadwal_mata_pelajaran') || ! Schema::hasTable('slot_waktu')) {
            return;
        }

        $this->assertNoOrphans('jadwal_mata_pelajaran', 'id_slot_waktu', 'slot_waktu', 'id_slot');
        $this->addForeignKeyIfMissing(
            'jadwal_mata_pelajaran',
            'id_slot_waktu',
            'slot_waktu',
            'id_slot',
            'set null',
            'jadwal_mata_pelajaran_id_slot_waktu_fk'
        );
    }

    private function addBarcodeUniqueness(): void
    {
        if (! Schema::hasTable('barcode') || $this->hasUniqueIndex('barcode', ['id_siswa'])) {
            return;
        }

        $this->assertNoDuplicates('barcode', ['id_siswa']);
        Schema::table('barcode', function (Blueprint $table): void {
            $table->unique('id_siswa', 'uq_barcode_id_siswa');
        });
    }

    private function addForeignKeyIfMissing(
        string $table,
        string $column,
        string $referencedTable,
        string $referencedColumn,
        string $onDelete,
        string $name
    ): void {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            $foreignKey = (array) $foreignKey;
            if (($foreignKey['columns'] ?? []) === [$column]
                && ($foreignKey['foreign_table'] ?? null) === $referencedTable
                && ($foreignKey['foreign_columns'] ?? []) === [$referencedColumn]) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $referencedTable, $referencedColumn, $onDelete, $name): void {
            $blueprint->foreign($column, $name)
                ->references($referencedColumn)
                ->on($referencedTable)
                ->onDelete($onDelete);
        });
    }

    private function dropForeignKeyIfExists(string $table, string $column, string $referencedTable): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            $foreignKey = (array) $foreignKey;
            if (($foreignKey['columns'] ?? []) === [$column]
                && ($foreignKey['foreign_table'] ?? null) === $referencedTable) {
                $this->dropForeignKey($table, $foreignKey);
            }
        }
    }

    private function dropForeignKey(string $table, array $foreignKey): void
    {
        $key = DB::getDriverName() === 'sqlite'
            ? $foreignKey['columns']
            : $foreignKey['name'];

        Schema::table($table, function (Blueprint $blueprint) use ($key): void {
            $blueprint->dropForeign($key);
        });
    }

    private function hasUniqueIndex(string $table, array $columns): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        foreach (Schema::getIndexes($table) as $index) {
            $index = (array) $index;
            if (($index['unique'] ?? false) && ($index['columns'] ?? []) === $columns) {
                return true;
            }
        }

        return false;
    }

    private function dropUniqueIndex(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach (Schema::getIndexes($table) as $index) {
            $index = (array) $index;
            if (($index['unique'] ?? false) && ($index['columns'] ?? []) === $columns) {
                Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                    $blueprint->dropUnique($index['name']);
                });
                return;
            }
        }
    }

    private function assertNoOrphans(string $table, string $column, string $parent, string $parentColumn): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable($parent)) {
            return;
        }

        $orphanExists = DB::table($table)
            ->leftJoin($parent, "{$parent}.{$parentColumn}", '=', "{$table}.{$column}")
            ->whereNotNull("{$table}.{$column}")
            ->whereNull("{$parent}.{$parentColumn}")
            ->exists();

        if ($orphanExists) {
            throw new RuntimeException("Migration dihentikan: {$table}.{$column} masih memiliki relasi yang tidak ditemukan di {$parent}.");
        }
    }

    private function assertNoDuplicates(string $table, array $columns): void
    {
        $duplicateExists = DB::table($table)
            ->select($columns)
            ->groupBy($columns)
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateExists) {
            throw new RuntimeException("Migration dihentikan: tabel {$table} memiliki nilai duplikat pada ".implode(', ', $columns).'.');
        }
    }

    private function restoreClassForeignKeys(): void
    {
        foreach (self::CLASS_FOREIGN_KEYS as [$table, $column, $referencedTable, $referencedColumn, $onDelete]) {
            $name = "{$table}_id_rooms_foreign";
            $this->addForeignKeyIfMissing($table, $column, $referencedTable, $referencedColumn, $onDelete, $name);
        }
    }

    private function createLegacyGradeTables(): void
    {
        if (! Schema::hasTable('nilai')) {
            Schema::create('nilai', function (Blueprint $table): void {
                $table->id('id_nilai');
                $table->foreignId('id_pr')->nullable()->constrained('pr', 'id_pr')->cascadeOnDelete();
                $table->foreignId('id_quiz')->nullable()->constrained('quiz', 'id_quiz')->cascadeOnDelete();
                $table->foreignId('id_mapel')->constrained('mata_pelajaran', 'id_mapel')->cascadeOnDelete();
                $table->decimal('skor', 5, 2)->default(0);
            });
        }

        if (! Schema::hasTable('hasil_nilai')) {
            Schema::create('hasil_nilai', function (Blueprint $table): void {
                $table->id('id_hasil_nilai');
                $table->foreignId('id_nilai')->constrained('nilai', 'id_nilai')->cascadeOnDelete();
                $table->foreignId('id_mapel')->constrained('mata_pelajaran', 'id_mapel')->cascadeOnDelete();
                $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa')->cascadeOnDelete();
                $table->string('data_nilai', 100)->nullable();
                $table->decimal('total_nilai', 5, 2)->default(0);
            });
        }
    }
};
