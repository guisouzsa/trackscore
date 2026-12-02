<?php

namespace App\Policies;

use App\Models\MusicList;
use App\Models\User;

class MusicListPolicy
{
    public function view(?User $user, MusicList $list): bool
    {
        return $list->is_public || ($user && $list->user_id === $user->id);
    }

    public function manage(User $user, MusicList $list): bool
    {
        return $list->user_id === $user->id;
    }
}
