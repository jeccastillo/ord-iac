<?php
namespace App\Services;
use App\Models\Manuscript;
use App\Notifications\StatusChanged;
class Notifier {
    public function statusChanged(Manuscript $manuscript): void {
        $recipients = $manuscript->assignments()->with('reviewer')->get()->pluck('reviewer')->push($manuscript->user)->filter()->unique('id');
        foreach ($recipients as $recipient) $recipient->notify(new StatusChanged($manuscript->title, $manuscript->status->value, $manuscript->id));
    }
    // Neutral thank-you: no names, titles or comments, only a link to the public article.
    public function published(Manuscript $manuscript): void {
        $authors = \App\Models\User::whereIn('email', $manuscript->authors()->whereNotNull('email')->pluck('email'))->get()->push($manuscript->user);
        $reviewers = $manuscript->assignments()->whereNotNull('completed_at')->with('reviewer')->get()->pluck('reviewer');
        foreach ($authors->merge($reviewers)->filter()->unique('id') as $recipient) {
            // One failed recipient must not drop the notice for the rest.
            try { $recipient->notify(new \App\Notifications\Published($manuscript->id)); } catch (\Throwable $e) { report($e); }
        }
    }
}

