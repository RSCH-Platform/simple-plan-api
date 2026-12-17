<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Juniyasyos\IamClient\Models\UnitKerja;

class IamUnitKerja extends UnitKerja
{
    protected $table = 'units';

    public function users(): BelongsToMany
    {
        $userModel = config('iam.user_model', User::class);

        return $this->belongsToMany($userModel, 'user_unit_kerja', 'unit_kerja_id', 'user_id')
            ->using(IamUserUnitKerja::class)
            ->withTimestamps();
    }

    public function getUniqueValidationRules(?int $ignoreId = null): array
    {
        return [
            'unit_name' => ['required', 'string', 'max:100', 'unique:units,unit_name,'.($ignoreId ?? 'NULL').',id,deleted_at,NULL'],
        ];
    }
}
