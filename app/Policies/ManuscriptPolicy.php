<?php
namespace App\Policies;
use App\Models\Manuscript;
use App\Models\User;
class ManuscriptPolicy {
    public function manage(User $user): bool { return session('active_role') === 'eic' && $user->roles()->where('slug','eic')->exists(); }
    public function create(User $user): bool { return session('active_role') === 'author' && $user->roles()->where('slug','author')->exists(); }
    public function updateDraft(User $user, Manuscript $manuscript): bool { return $this->create($user) && $manuscript->user_id === $user->id && $manuscript->status === \App\Enums\ManuscriptStatus::Draft; }
    public function revise(User $user, Manuscript $manuscript): bool { return $this->create($user) && $manuscript->user_id === $user->id && in_array($manuscript->status, [\App\Enums\ManuscriptStatus::MinorRevisions, \App\Enums\ManuscriptStatus::MajorRevisions], true); }
    public function assignCopyeditor(User $user, Manuscript $manuscript): bool { return $this->manage($user); }
    public function validate(User $user, Manuscript $manuscript): bool { return $this->manage($user); }
    public function publish(User $user, Manuscript $manuscript): bool { return $this->manage($user); }
    public function copyedit(User $user, Manuscript $manuscript): bool { return session('active_role') === 'language_editor' && $manuscript->language_editor_id === $user->id && $user->roles()->where('slug','language_editor')->exists(); }
    public function view(User $user, Manuscript $manuscript): bool {
        $role = session('active_role');
        if (!$user->roles()->where('slug', $role)->exists()) return false;
        return ($role === 'author' && $manuscript->user_id === $user->id)
            || $role === 'eic'
            || ($role === 'language_editor' && $this->copyedit($user, $manuscript))
            || ($role === 'reviewer' && $manuscript->assignments()->where('reviewer_id', $user->id)->exists());
    }
}



