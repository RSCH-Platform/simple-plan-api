<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Redirect user_unit_kerja.unit_kerja_id foreign key from `unit_kerja` to `units`.
     */
    public function up(): void
    {
        if (! Schema::hasTable('user_unit_kerja')) {
            Schema::create('user_unit_kerja', function (Blueprint $table): void {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('unit_kerja_id')->constrained('units')->cascadeOnDelete()->cascadeOnUpdate();
                $table->primary(['user_id', 'unit_kerja_id']);
                $table->timestamps();
            });

            return;
        }

        if (DB::getDriverName() === 'sqlite') {
            Schema::drop('user_unit_kerja');
            Schema::create('user_unit_kerja', function (Blueprint $table): void {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('unit_kerja_id')->constrained('units')->cascadeOnDelete()->cascadeOnUpdate();
                $table->primary(['user_id', 'unit_kerja_id']);
                $table->timestamps();
            });

            return;
        }

        $this->dropForeignIfExists('user_unit_kerja', 'user_unit_kerja_unit_kerja_id_foreign');

        if (Schema::hasTable('units')) {
            DB::statement('
                DELETE uk
                FROM user_unit_kerja uk
                LEFT JOIN units u ON uk.unit_kerja_id = u.id
                WHERE u.id IS NULL
            ');
        }

        Schema::table('user_unit_kerja', function (Blueprint $table): void {
            $table->foreign('unit_kerja_id')
                ->references('id')
                ->on('units')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('user_unit_kerja') || DB::getDriverName() === 'sqlite') {
            return;
        }

        $this->dropForeignIfExists('user_unit_kerja', 'user_unit_kerja_unit_kerja_id_foreign');

        if (Schema::hasTable('unit_kerja')) {
            DB::statement('
                DELETE uk
                FROM user_unit_kerja uk
                LEFT JOIN unit_kerja u ON uk.unit_kerja_id = u.id
                WHERE u.id IS NULL
            ');

            Schema::table('user_unit_kerja', function (Blueprint $table): void {
                $table->foreign('unit_kerja_id')
                    ->references('id')
                    ->on('unit_kerja')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }
    }

    protected function dropForeignIfExists(string $table, string $foreignKeyName): void
    {
        $database = DB::getDatabaseName();
        $exists = DB::selectOne(
            'SELECT CONSTRAINT_NAME
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ?
               AND CONSTRAINT_TYPE = "FOREIGN KEY"',
            [$database, $table, $foreignKeyName]
        );

        if ($exists) {
            Schema::table($table, function (Blueprint $table) use ($foreignKeyName): void {
                $table->dropForeign($foreignKeyName);
            });
        }
    }
};
