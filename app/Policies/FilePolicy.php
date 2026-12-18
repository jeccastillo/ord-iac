<?php
namespace App\Policies;
use App\Models\File;
use App\Models\Manuscript;
use App\Models\User;
class FilePolicy {
    public function view(User $user, File $file): bool {
        $role = session('active_role');
        if (!$user->roles()->where('slug', $role)->exists()) return false;
        if ($file->submission_type !== 'manuscript' || !($file->submission instanceof Manuscript)) return false;
        if ($role === 'eic') return true;
        if ($role === 'language_editor') return in_array($file->kind, ['identified','response_matrix','revision','copyedited'], true) && (new ManuscriptPolicy)->copyedit($user, $file->submission);
        if ($role === 'reviewer') return $file->kind === 'anonymized' && $file->submission->assignments()->where('reviewer_id', $user->id)->exists();
        return $role === 'author' && $file->submission->user_id === $user->id && $file->kind !== 'identified';
    }
}
