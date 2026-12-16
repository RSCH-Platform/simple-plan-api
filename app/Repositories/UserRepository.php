<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class UserRepository
{
    /**
     * @return Collection<int, User>
     */
    public function search(?string $name, ?string $role): Collection
    {
        return User::query()
            ->select(['id', 'name', 'unit_id'])
            ->with('unit:id,unit_name')
            ->where('status', 'active')
            ->where('status_user', 'Aktif')
            ->when($name !== null, fn (Builder $query): Builder => $query->whereLike('name', "%{$name}%"))
            ->when($role !== null, fn (Builder $query): Builder => $query->whereHas('roles', fn (Builder $roles): Builder => $roles->whereIn('name', array_unique([$role, str_replace('_', '-', $role), str_replace('-', '_', $role)]))))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    public function getAssigneeOptions(array $roleNames, ?string $search = null): Collection
    {
        return User::query()
            ->select(['id', 'name', 'jabatan'])
            ->where('status', 'active')
            ->where('status_user', 'Aktif')
            ->whereHas('roles', fn (Builder $query): Builder => $query
                ->whereIn('name', $roleNames)
                ->where('guard_name', 'web'))
            ->when(
                filled($search),
                fn (Builder $query): Builder => $query->where(function (Builder $query) use ($search): void {
                    $query
                        ->whereLike('name', "%{$search}%")
                        ->orWhereLike('jabatan', "%{$search}%");
                }),
            )
            ->orderBy('name')
            ->limit(20)
            ->get();
    }

    public function getPaginatedUsers(int $perPage = 15): LengthAwarePaginator
    {
        return QueryBuilder::for(User::with(['unit', 'roles']))
            ->allowedFilters(...[
                AllowedFilter::exact('status_user'),
                AllowedFilter::callback('role', function (Builder $query, $value): void {
                    $roles = is_array($value)
                        ? $value
                        : array_filter(array_map('trim', explode(',', (string) $value)));

                    $normalizedRoles = [];
                    foreach ($roles as $role) {
                        $normalizedRoles[] = (string) $role;
                        $normalizedRoles[] = str_replace('_', '-', (string) $role);
                        $normalizedRoles[] = str_replace('-', '_', (string) $role);
                    }

                    $query->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', array_values(array_unique($normalizedRoles))));
                }),
                AllowedFilter::callback('search', function (Builder $query, $value): void {
                    $keyword = trim((string) $value);

                    if ($keyword === '') {
                        return;
                    }

                    $query->where(function (Builder $q) use ($keyword): void {
                        $q->whereLike('name', "%{$keyword}%")
                            ->orWhereLike('nip', "%{$keyword}%")
                            ->orWhereHas('roles', fn (Builder $roles): Builder => $roles->whereLike('name', "%{$keyword}%"));
                    });
                }),
                AllowedFilter::exact('unit_id'),
            ])
            ->defaultSort('-created_at')
            ->paginate($perPage);
    }

    public function findById(int $id): User
    {
        return User::findOrFail($id);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    public function toggleStatus(User $user, array $data): User
    {
        $user->update([
            'status' => $data['status_user'] === 'Aktif' ? 'active' : 'inactive',
            'status_user' => $data['status_user'],
            'alasan_nonaktif' => $data['alasan_nonaktif'] ?? null,
            'riwayat_status_akun' => $data['riwayat_status_akun'] ?? null,
        ]);

        return $user;
    }
}
