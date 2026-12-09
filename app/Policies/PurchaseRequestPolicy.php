<?php

namespace App\Policies;

use App\Enums\DocStatus;
use App\Enums\Role;
use App\Models\PurchaseRequest;
use App\Models\User;

class PurchaseRequestPolicy
{
    public function view(User $user, PurchaseRequest $pr): bool
    {
        return ! $user->isEndUser() || $pr->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Bac, Role::Admin, Role::EndUser);
    }

    public function update(User $user, PurchaseRequest $pr): bool
    {
        if ($pr->group_id !== null) {
            return false;
        }

        if ($user->hasRole(Role::Bac, Role::Admin)) {
            return true;
        }

        return $user->isEndUser() && $this->ownsEditable($user, $pr);
    }

    public function submit(User $user, PurchaseRequest $pr): bool
    {
        return $user->isEndUser() && $this->ownsEditable($user, $pr);
    }

    /** Accept, allow editing, assign PR No. */
    public function review(User $user, PurchaseRequest $pr): bool
    {
        return $user->hasRole(Role::Bac, Role::Admin);
    }

    public function delete(User $user, PurchaseRequest $pr): bool
    {
        return $pr->status === DocStatus::Draft
            && ($user->hasRole(Role::Bac, Role::Admin) || $pr->created_by === $user->id);
    }

    private function ownsEditable(User $user, PurchaseRequest $pr): bool
    {
        return $pr->created_by === $user->id
            && in_array($pr->status, [DocStatus::Draft, DocStatus::Reopened], true);
    }
}
