<?php

namespace App\Models;

use App\Enums\RestoreRollbackStatus;
use App\Enums\RestoreStatus;
use App\Enums\RestoreStep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestoreHistory extends Model
{
    protected $fillable = [
        'backup_history_id',
        'safety_backup_history_id',
        'performed_by_id',
        'performed_by_name',
        'status',
        'current_step',
        'failure_message',
        'rollback_status',
        'rollback_failure_message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RestoreStatus::class,
            'current_step' => RestoreStep::class,
            'rollback_status' => RestoreRollbackStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function backupHistory(): BelongsTo
    {
        return $this->belongsTo(BackupHistory::class);
    }

    public function safetyBackupHistory(): BelongsTo
    {
        return $this->belongsTo(BackupHistory::class, 'safety_backup_history_id');
    }
}
