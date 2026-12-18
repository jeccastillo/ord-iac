<?php
namespace App\Policies;
use App\Models\ReviewAssignment;
use App\Models\User;
class ReviewAssignmentPolicy {
    public function viewAny(User $user): bool { return session('active_role') === 'reviewer' && $user->roles()->where('slug','reviewer')->exists(); }
    public function view(User $user, ReviewAssignment $assignment): bool { return $this->viewAny($user) && $assignment->reviewer_id === $user->id && $assignment->submission_type === 'manuscript'; }
    public function submit(User $user, ReviewAssignment $assignment): bool { return $this->view($user,$assignment) && $assignment->completed_at === null; }
}
