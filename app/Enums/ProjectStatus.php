<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderAdminReview = 'under_admin_review';
    case ReturnedForModification = 'returned_for_modification';
    case Ineligible = 'ineligible';
    case UnderEvaluation = 'under_evaluation';
    case ApprovedForFunding = 'approved_for_funding';
    case ApprovedSubjectToRevisions = 'approved_subject_to_revisions';
    case Disapproved = 'disapproved';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
}
