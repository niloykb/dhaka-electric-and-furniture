<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\EmiPlan;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmiPlanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EmiPlan');
    }

    public function view(AuthUser $authUser, EmiPlan $emiPlan): bool
    {
        return $authUser->can('View:EmiPlan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EmiPlan');
    }

    public function update(AuthUser $authUser, EmiPlan $emiPlan): bool
    {
        return $authUser->can('Update:EmiPlan');
    }

    public function delete(AuthUser $authUser, EmiPlan $emiPlan): bool
    {
        return $authUser->can('Delete:EmiPlan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EmiPlan');
    }

    public function restore(AuthUser $authUser, EmiPlan $emiPlan): bool
    {
        return $authUser->can('Restore:EmiPlan');
    }

    public function forceDelete(AuthUser $authUser, EmiPlan $emiPlan): bool
    {
        return $authUser->can('ForceDelete:EmiPlan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EmiPlan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EmiPlan');
    }

    public function replicate(AuthUser $authUser, EmiPlan $emiPlan): bool
    {
        return $authUser->can('Replicate:EmiPlan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EmiPlan');
    }

}