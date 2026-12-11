<?php

namespace App\Policies;

use App\Models\DesignRequest;
use App\Models\User;

class DesignRequestPolicy
{
    public function viewAny(User $user, string $scope = 'mine'): bool
    {
        return $user->can('design-requests-read')
            && ($scope !== 'all' || $user->hasAnyRole(['super-admin', 'super_admin']));
    }

    public function create(User $user): bool
    {
        return $user->can('design-requests-create');
    }

    public function view(User $user, DesignRequest $designRequest): bool
    {
        return $user->can('design-requests-read')
            && ($user->hasAnyRole(['super-admin', 'super_admin', 'management', 'manajemen'])
                || (int) $designRequest->requester_id === (int) $user->getKey()
                || (int) $designRequest->assigned_officer_id === (int) $user->getKey());
    }

    public function assign(User $user, DesignRequest $designRequest): bool
    {
        return $user->hasAnyRole(['super-admin', 'super_admin'])
            && $user->can('design-requests-assign');
    }

    public function reject(User $user, DesignRequest $designRequest): bool
    {
        return $user->hasAnyRole(['super-admin', 'super_admin'])
            && $user->can('design-requests-reject');
    }

    public function viewReport(User $user): bool
    {
        return $user->can('design-reports-read');
    }

    public function uploadDraft(User $user, DesignRequest $request): bool
    {
        return $user->hasAnyRole(['petugas-tik', 'petugas_tik'])
            && $this->isAssignedOfficer($user, $request);
    }

    public function revise(User $user, DesignRequest $request): bool
    {
        return $this->isRequester($user, $request);
    }

    public function approve(User $user, DesignRequest $request): bool
    {
        return $this->isRequester($user, $request);
    }

    public function downloadFinal(User $user, DesignRequest $request): bool
    {
        return $user->hasAnyRole(['super-admin', 'super_admin'])
            || $this->isRequester($user, $request)
            || $this->isAssignedOfficer($user, $request);
    }

    private function isRequester(User $user, DesignRequest $request): bool
    {
        return (int) $user->getKey() === (int) $request->requester_id;
    }

    private function isAssignedOfficer(User $user, DesignRequest $request): bool
    {
        return $request->assigned_officer_id !== null
            && (int) $user->getKey() === (int) $request->assigned_officer_id;
    }
}
