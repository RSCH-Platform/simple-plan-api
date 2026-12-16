<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetSearchResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset_uid' => $this->asset_uid,
            'asset_code' => $this->whenLoaded('assetCode', fn () => $this->assetCode === null ? null : [
                'id' => $this->assetCode->id,
                'full_code' => $this->assetCode->full_code,
                'classification' => $this->assetCode->relationLoaded('classification') && $this->assetCode->classification !== null
                    ? [
                        'id' => $this->assetCode->classification->id,
                        'name' => $this->assetCode->classification->name,
                    ]
                    : null,
                'location' => $this->assetCode->relationLoaded('location') && $this->assetCode->location !== null
                    ? [
                        'id' => $this->assetCode->location->id,
                        'name' => $this->assetCode->location->name,
                    ]
                    : null,
                'item' => $this->assetCode->relationLoaded('item') && $this->assetCode->item !== null
                    ? [
                        'id' => $this->assetCode->item->id,
                        'name' => $this->assetCode->item->name,
                    ]
                    : null,
            ]),
            'detail_item' => $this->detail_item,
            'brand' => $this->brand,
            'serial_number' => $this->serial_number,
            'status' => $this->status?->value,
            'condition' => $this->condition?->value,
        ];
    }
}
