<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetClassification extends Model
{
    use HasFactory;

    /** @var list<string> */
    public const IT_CLASSIFICATION_NAMES = [
        'alat it',
        'tik',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if ($model->code === null || $model->code === '') {
                $maxCode = (int) static::query()->max('code');
                $model->code = $maxCode + 1;
            }
        });
    }

    protected $fillable = [
        'code',
        'name',
    ];

    public static function isItClassificationName(?string $name): bool
    {
        if ($name === null) {
            return false;
        }

        return in_array(mb_strtolower(trim($name)), self::IT_CLASSIFICATION_NAMES, true);
    }

    public function isItClassification(): bool
    {
        return self::isItClassificationName($this->name);
    }

    public static function domainScopeForUser(User $user): ?string
    {
        if ($user->hasAnyRole(['super-admin', 'management', 'user'])) {
            return null;
        }

        $isItOfficer = $user->hasRole('petugas-tik');
        $isSarprasRole = $user->hasAnyRole(['koordinator-sarpras', 'petugas-sarpras']);

        if ($isItOfficer && ! $isSarprasRole) {
            return 'it';
        }

        if ($isSarprasRole && ! $isItOfficer) {
            return 'non_it';
        }

        return null;
    }

    public static function canUserAccessName(User $user, ?string $classificationName): bool
    {
        return match (self::domainScopeForUser($user)) {
            'it' => self::isItClassificationName($classificationName),
            'non_it' => $classificationName !== null && ! self::isItClassificationName($classificationName),
            default => true,
        };
    }

    public function canBeAccessedBy(User $user): bool
    {
        return self::canUserAccessName($user, $this->name);
    }

    public function scopeOnlyIt(Builder $query): Builder
    {
        $placeholders = implode(', ', array_fill(0, count(self::IT_CLASSIFICATION_NAMES), '?'));

        return $query->whereRaw("LOWER(TRIM(name)) IN ({$placeholders})", self::IT_CLASSIFICATION_NAMES);
    }

    public function scopeExcludeIt(Builder $query): Builder
    {
        $placeholders = implode(', ', array_fill(0, count(self::IT_CLASSIFICATION_NAMES), '?'));

        return $query->whereRaw("LOWER(TRIM(name)) NOT IN ({$placeholders})", self::IT_CLASSIFICATION_NAMES);
    }

    public function scopeVisibleTo(Builder $query, ?User $actor = null): Builder
    {
        if (! $actor) {
            return $query;
        }

        return match (self::domainScopeForUser($actor)) {
            'it' => $query->onlyIt(),
            'non_it' => $query->excludeIt(),
            default => $query,
        };
    }
}
