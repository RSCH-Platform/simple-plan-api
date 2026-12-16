<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class AssetMasterPolicy
{
    public function viewAny(User $user): Response
    {
        return $user->can('asset-masters-read')
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk melihat master data inventaris.');
    }

    public function view(User $user): Response
    {
        return $user->can('asset-masters-read')
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk melihat detail master data inventaris.');
    }

    public function create(User $user): Response
    {
        return $user->can('asset-masters-manage')
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk menambahkan master data inventaris.');
    }

    public function update(User $user): Response
    {
        return $user->can('asset-masters-manage')
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk memperbarui master data inventaris.');
    }
}
