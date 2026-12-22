<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Media $media): bool
    {
        return $user->isAdmin() || $media->user_id === $user->id || $media->disk === 'public';
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->isAdmin() || $media->user_id === $user->id;
    }
}
