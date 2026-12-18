<?php
namespace App\Services;
use Illuminate\Support\Collection;
class ReviewerMetrics {
    public function averageTurnaroundDays(Collection $assignments): ?float {
        $days=$assignments->filter(fn ($assignment)=>$assignment->completed_at && ($assignment->accepted_at ?? $assignment->created_at) && $assignment->completed_at->greaterThanOrEqualTo($assignment->accepted_at ?? $assignment->created_at))->map(fn ($assignment)=>($assignment->accepted_at ?? $assignment->created_at)->diffInSeconds($assignment->completed_at)/86400);
        return $days->isEmpty() ? null : round($days->avg(),1);
    }
}
