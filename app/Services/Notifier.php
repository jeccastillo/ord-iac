<?php
namespace App\Services;
use App\Models\Manuscript;
use App\Notifications\StatusChanged;
class Notifier {
    public function statusChanged(Manuscript $manuscript): void {
        $recipients = $manuscript->assignments()->with('reviewer')->get()->pluck('reviewer')->push($manuscript->user)->filter()->unique('id');
        foreach ($recipients as $recipient) $recipient->notify(new StatusChanged($manuscript->title, $manuscript->status->value, $manuscript->id));
    }
}

