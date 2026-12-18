<?php

namespace App\Enums;

enum CommentVisibility: string
{
    case Everyone = 'everyone';
    case Reviewers = 'reviewers';
    case Confidential = 'confidential';
    case Staff = 'staff';
}
