<?php
namespace App\Services;
use App\Enums\ManuscriptStatus as Status;
use App\Models\ActivityLog;
use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use DomainException;
class StatusTransition {
    private const ALLOWED = [
        'draft'=>['submitted','withdrawn'], 'submitted'=>['under_desk_review','withdrawn'],
        'under_desk_review'=>['returned_for_formatting','desk_rejected','awaiting_reviewers','withdrawn'],
        'returned_for_formatting'=>['submitted','withdrawn'], 'awaiting_reviewers'=>['under_review','withdrawn'],
        'under_review'=>['accepted','minor_revisions','major_revisions','rejected','withdrawn'],
        'minor_revisions'=>['revision_submitted','withdrawn'], 'major_revisions'=>['revision_submitted','withdrawn'],
        'revision_submitted'=>['under_review','accepted','minor_revisions','major_revisions','rejected','withdrawn'],
        'accepted'=>['copyediting'], 'copyediting'=>['ready_for_publication'], 'ready_for_publication'=>['published'],
    ];
    public function __construct(private Notifier $notifier) {}
    public function transition(Manuscript $manuscript, Status $target, User $actor): void {
        DB::transaction(function () use ($manuscript, $target, $actor) {
            $locked = Manuscript::query()->lockForUpdate()->findOrFail($manuscript->id);
            $from = $locked->status->value;
            if (!in_array($target->value, self::ALLOWED[$from] ?? [], true)) throw new DomainException('Invalid status transition.');
            $locked->status = $target; $locked->save();
            $locked->statusHistory()->create(['user_id'=>$actor->id,'from_status'=>$from,'to_status'=>$target->value]);
            ActivityLog::create(['submission_type'=>'manuscript','submission_id'=>$locked->id,'user_id'=>$actor->id,'action'=>'status_changed','properties'=>['from'=>$from,'to'=>$target->value]]);
            // Publishing sends its own neutral Published notice; skip the generic one to avoid a duplicate.
            if ($target !== Status::Published) DB::afterCommit(function () use ($locked) {
                try { $this->notifier->statusChanged($locked); } catch (\Throwable $exception) { report($exception); }
            });
            $manuscript->setRawAttributes($locked->getAttributes(), true);
        });
    }
}

