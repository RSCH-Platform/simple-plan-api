<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\AssetClassification;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AssetPolicy
{
    public function viewAny(User $user): Response
    {
        return $user->can('assets-read')
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk melihat daftar inventaris.');
    }

    public function view(User $user, Asset $asset): Response
    {
        if (! $user->can('assets-read') || ! $this->canAccessAsset($user, $asset)) {
            return Response::deny('Anda tidak memiliki izin untuk melihat detail aset ini.');
        }

        return Response::allow();
    }

    public function create(User $user): Response
    {
        return $user->can('assets-create')
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk menambahkan data inventaris.');
    }

    public function update(User $user, Asset $asset): Response
    {
        if (! $user->can('assets-update') || ! $this->canAccessAsset($user, $asset)) {
            return Response::deny('Anda tidak memiliki izin untuk memperbarui data inventaris.');
        }

        return Response::allow();
    }

    public function delete(User $user, Asset $asset): Response
    {
        if (! $user->can('assets-delete') || ! $this->canAccessAsset($user, $asset)) {
            return Response::deny('Anda tidak memiliki izin untuk menghapus data inventaris.');
        }

        return Response::allow();
    }

    public function printLabel(User $user, Asset $asset): Response
    {
        if (! $user->can('assets-print-label') || ! $this->canAccessAsset($user, $asset)) {
            return Response::deny('Anda tidak memiliki izin untuk mencetak label aset.');
        }

        return Response::allow();
    }

    public function canAccessClassification(User $user, ?AssetClassification $classification): bool
    {
        return AssetClassification::canUserAccessName($user, $classification?->name);
    }

    private function canAccessAsset(User $user, Asset $asset): bool
    {
        $asset->loadMissing('assetCode.classification');

        return $this->canAccessClassification($user, $asset->assetCode?->classification);
    }
}
