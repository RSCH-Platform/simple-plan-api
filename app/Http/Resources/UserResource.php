<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->name,
            'avatar' => $this->avatar,
            'unit_user' => $this->unit?->unit_name,
            'jabatan' => $this->jabatan,
            'role' => $this->roles->first()?->name ?? null,
            'status_user' => $this->status_user,
        ];
    }
}
