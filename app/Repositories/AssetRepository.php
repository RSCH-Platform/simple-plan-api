<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Asset;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AssetRepository
{
    public function findByUidOrFail(string $uid): Asset
    {
        return Asset::query()
            ->with(['assetCode.classification', 'assetCode.item', 'assetCode.location'])
            ->where('asset_uid', $uid)
            ->firstOrFail();
    }

    /** @param array<string, mixed> $filters */
    public function filteredQuery(array $filters): Builder
    {
        $query = Asset::query()
            ->with(['assetCode.classification', 'assetCode.location', 'assetCode.item']);

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $shouldMatchUid = mb_strlen($search) >= 8;

            $query->where(function (Builder $query) use ($search, $shouldMatchUid): void {
                $query->where('serial_number', 'like', "%{$search}%")
                    ->when($shouldMatchUid, fn (Builder $q): Builder => $q->orWhere('assets.asset_uid', 'like', "%{$search}%"))
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model_specification', 'like', "%{$search}%")
                    ->orWhere('detail_item', 'like', "%{$search}%")
                    ->orWhere('location_detail', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('assetCode', function (Builder $code) use ($search): void {
                        $code->where('full_code', 'like', "%{$search}%")
                            ->orWhereHas('item', fn (Builder $item): Builder => $item->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('location', fn (Builder $location): Builder => $location->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('classification', fn (Builder $classification): Builder => $classification->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        $classificationId = $filters['asset_classification_id'] ?? $filters['classification_id'] ?? null;
        if ($classificationId !== null) {
            $query->whereHas('assetCode', fn (Builder $code): Builder => $code->where('asset_classification_id', $classificationId));
        }

        if (($filters['asset_type'] ?? null) === 'TIK') {
            $query->whereHas('assetCode.classification', fn (Builder $classification): Builder => $classification->onlyIt());
        } elseif (($filters['asset_type'] ?? null) === 'Sarpras') {
            $query->whereDoesntHave('assetCode.classification', fn (Builder $classification): Builder => $classification->onlyIt());
        }

        $locationId = $filters['asset_location_id'] ?? $filters['location_id'] ?? null;
        if ($locationId !== null) {
            $query->whereHas('assetCode', fn (Builder $code): Builder => $code->where('asset_location_id', $locationId));
        }

        $itemId = $filters['asset_item_id'] ?? $filters['item_id'] ?? null;
        if ($itemId !== null) {
            $query->whereHas('assetCode', fn (Builder $code): Builder => $code->where('asset_item_id', $itemId));
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['condition'])) {
            $query->where('condition', $filters['condition']);
        }

        $year = $filters['purchase_year'] ?? $filters['year'] ?? null;
        if ($year !== null) {
            $query->where('purchase_year', $year);
        }

        if ($filters['moved_last_3_months'] ?? false) {
            $query->whereHas('histories', fn (Builder $history): Builder => $history
                ->where('is_location_change', true)
                ->where('created_at', '>=', now()->subMonths(3)));
        }

        return $query;
    }

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, Asset>
     */
    public function findForLabels(array $ids): Collection
    {
        return Asset::query()
            ->with(['assetCode.classification', 'assetCode.location', 'assetCode.item'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Asset $asset): int => array_search($asset->id, $ids, true))
            ->values();
    }

    /**
     * @return Collection<int, Asset>
     */
    public function search(int $locationId, ?string $search): Collection
    {
        $keyword = trim((string) ($search ?? ''));
        $shouldMatchUid = mb_strlen($keyword) >= 8;

        return Asset::query()
            ->with(['assetCode.classification', 'assetCode.location', 'assetCode.item'])
            ->whereHas('assetCode', fn (Builder $query): Builder => $query->where('asset_location_id', $locationId))
            ->when(
                $keyword !== '',
                fn (Builder $query): Builder => $query->where(function (Builder $query) use ($keyword, $shouldMatchUid): void {
                    $query
                        ->where('assets.detail_item', 'like', "%{$keyword}%")
                        ->when($shouldMatchUid, fn (Builder $q): Builder => $q->orWhere('assets.asset_uid', 'like', "%{$keyword}%"))
                        ->orWhere('assets.serial_number', 'like', "%{$keyword}%")
                        ->orWhere('assets.brand', 'like', "%{$keyword}%")
                        ->orWhere('assets.model_specification', 'like', "%{$keyword}%")
                        ->orWhereHas('assetCode', function (Builder $code) use ($keyword): void {
                            $code->where('full_code', 'like', "%{$keyword}%")
                                ->orWhereHas('item', fn (Builder $item): Builder => $item->where('name', 'like', "%{$keyword}%"));
                        });
                }),
            )
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->orderByDesc('assets.id')->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Asset>
     */
    public function getAll(array $filters = []): Collection
    {
        return $this->filteredQuery($filters)->orderByDesc('assets.id')->get();
    }
}
