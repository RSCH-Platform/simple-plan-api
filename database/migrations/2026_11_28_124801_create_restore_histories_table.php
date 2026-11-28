<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restore_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('backup_history_id')->constrained('backup_histories')->restrictOnDelete();
            $table->foreignId('safety_backup_history_id')->nullable()->constrained('backup_histories')->restrictOnDelete();
            $table->unsignedBigInteger('performed_by_id')->nullable()->index();
            $table->string('performed_by_name')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('current_step', 50)->nullable();
            $table->text('failure_message')->nullable();
            $table->string('rollback_status', 20)->nullable();
            $table->text('rollback_failure_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restore_histories');
    }
};
