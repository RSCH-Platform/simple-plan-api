<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;

class IamUserUnitKerja extends Pivot
{
    protected $table = 'user_unit_kerja';

    public $incrementing = true;

    protected static function booted(): void
    {
        $syncPrimaryUnit = static function (self $pivot): void {
            if (! $pivot->user_id || ! $pivot->unit_kerja_id) {
                return;
            }

            User::whereKey($pivot->user_id)->update([
                'unit_id' => $pivot->unit_kerja_id,
            ]);
        };

        static::created($syncPrimaryUnit);
        static::saved($syncPrimaryUnit);

        static::deleted(function (self $pivot): void {
            if (! $pivot->user_id) {
                return;
            }

            $remainingUnitId = DB::table('user_unit_kerja')
                ->where('user_id', $pivot->user_id)
                ->value('unit_kerja_id');

            User::whereKey($pivot->user_id)->update([
                'unit_id' => $remainingUnitId ?: null,
            ]);
        });
    }
}
