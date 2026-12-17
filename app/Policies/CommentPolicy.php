<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

/**
 * Users manage only their own comments. Administrators are not users (separate "admins" table):
 * they moderate comments through the admin area, which is protected by the "admin" middleware.
 */
class CommentPolicy
{
    public function update(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id;
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id;
    }
}
