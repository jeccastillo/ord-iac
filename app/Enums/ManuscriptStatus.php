<?php

namespace App\Enums;

enum ManuscriptStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderDeskReview = 'under_desk_review';
    case ReturnedForFormatting = 'returned_for_formatting';
    case DeskRejected = 'desk_rejected';
    case AwaitingReviewers = 'awaiting_reviewers';
    case UnderReview = 'under_review';
    case Accepted = 'accepted';
    case MinorRevisions = 'minor_revisions';
    case MajorRevisions = 'major_revisions';
    case Rejected = 'rejected';
    case RevisionSubmitted = 'revision_submitted';
    case Copyediting = 'copyediting';
    case ReadyForPublication = 'ready_for_publication';
    case Published = 'published';
    case Withdrawn = 'withdrawn';
}
