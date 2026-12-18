<?php
namespace App\Models;
use App\Enums\CommentVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Comment extends Model {
    use HasFactory;
    protected $guarded = ['id'];
    protected function casts(): array { return ['visibility'=>CommentVisibility::class]; }
    public function submission() { return $this->morphTo(); }
    public function user() { return $this->belongsTo(User::class); }
    public function scopeVisibleTo(Builder $query, User $user, ?string $activeRole): Builder {
        if (!$activeRole || !$user->roles()->where('slug', $activeRole)->exists()) return $query->whereRaw('1 = 0');
        return $query->where('submission_type', 'manuscript')->whereHasMorph('submission', [Manuscript::class], function (Builder $q) use ($user, $activeRole) {
            if ($activeRole === 'author') $q->where('user_id', $user->id);
            elseif ($activeRole === 'reviewer') $q->whereHas('assignments', fn (Builder $a) => $a->where('reviewer_id', $user->id));
            elseif ($activeRole !== 'eic') $q->whereRaw('1 = 0');
        })->whereIn('visibility', match ($activeRole) {
            'eic' => ['everyone', 'reviewers', 'confidential', 'staff'],
            'reviewer' => ['everyone', 'reviewers'],
            'author' => ['everyone'],
            default => [],
        });
    }
}
