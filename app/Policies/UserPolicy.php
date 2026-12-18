<?php
namespace App\Policies;
use App\Models\User;
class UserPolicy {
    public function viewAny(User $user): bool { return session('active_role') === 'research_admin' && $user->roles()->where('slug','research_admin')->exists(); }
}
