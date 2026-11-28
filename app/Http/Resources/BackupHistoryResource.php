<?php

namespace App\Http\Resources;

use App\Enums\BackupType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BackupHistoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'status' => $this->status,
            'performed_by' => $this->type === BackupType::Automatic->value
                ? ['id' => null, 'name' => 'Sistem']
                : ($this->performed_by_name === null ? null : [
                    'id' => $this->performed_by_id,
                    'name' => $this->performed_by_name,
                ]),
            'file_name' => $this->file_name,
            'file_size' => $this->file_size,
            'file_available' => $this->status === 'success' && $this->disk === 'backup' && filled($this->object_key),
            'started_at' => $this->started_at,
            'finished_at' => $this->finished_at,
            'failure_message' => $this->failure_message,
            'created_at' => $this->created_at,
        ];
    }
}
