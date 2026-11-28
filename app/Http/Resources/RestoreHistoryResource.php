<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RestoreHistoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'backup_history_id' => $this->backup_history_id,
            'safety_backup_history_id' => $this->safety_backup_history_id,
            'backup_source' => $this->whenLoaded('backupHistory', fn () => new BackupHistoryResource($this->backupHistory)),
            'safety_backup' => $this->whenLoaded('safetyBackupHistory', fn () => $this->safetyBackupHistory
                ? new BackupHistoryResource($this->safetyBackupHistory) : null),
            'status' => $this->status,
            'current_step' => $this->current_step,
            'performed_by' => $this->performed_by_name === null ? null : [
                'id' => $this->performed_by_id,
                'name' => $this->performed_by_name,
            ],
            'started_at' => $this->started_at,
            'finished_at' => $this->finished_at,
            'failure_message' => $this->failure_message,
            'rollback_status' => $this->rollback_status,
            'rollback_failure_message' => $this->rollback_failure_message,
            'created_at' => $this->created_at,
        ];
    }
}
