<?php

namespace App\Policies;

use App\Models\Advertisement;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AdvertisementPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Anyone can view an active ad. Other ads are only visible to their owner,
     * moderators and admins; everyone else gets a 404.
     */
    public function view(?User $user, Advertisement $advertisement): Response
    {
        $canView = $advertisement->status === 'active'
            || ($user && $user->id === $advertisement->user_id)
            || $user?->isStaff();

        return $canView ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Moderators and admins can review ads, but never their own.
     */
    public function moderate(User $user, Advertisement $advertisement): Response
    {
        return $user->isStaff() && $user->id !== $advertisement->user_id
            ? Response::allow()
            : Response::deny('You cannot review your own ad.');
    }

    /**
     * Any signed-in user can report a live ad that isn't theirs.
     */
    public function report(User $user, Advertisement $advertisement): bool
    {
        return $advertisement->status === 'active' && $user->id !== $advertisement->user_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Advertisement $advertisement): bool
    {
        return $user->id === $advertisement->user_id || $user->role->slug === 'admin';
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Advertisement $advertisement): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Advertisement $advertisement): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Advertisement $advertisement): bool
    {
        return false;
    }
}
