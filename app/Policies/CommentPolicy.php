<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /** O autor apaga o próprio comentário; o dono da avaliação/lista também modera. */
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id || $comment->commentable?->user_id === $user->id;
    }
}
