<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Models\User;

class RegionsPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('admin.bxregions.view');
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('admin.bxregions.update');
    }

    public function update(User $user): bool
    {
        return $this->create($user);
    }

    public function delete(User $user): bool
    {
        return $this->create($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
