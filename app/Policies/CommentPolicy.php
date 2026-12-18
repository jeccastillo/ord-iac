<?php
namespace App\Policies;
use App\Models\Comment;
use App\Models\User;
class CommentPolicy {
    public function view(User $user, Comment $comment): bool {
        return Comment::query()->whereKey($comment->id)->visibleTo($user, session('active_role'))->exists();
    }
}
