<?php

namespace App\Enums;

enum QuestionReportStatus: string
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case NeedsContentFix = 'needs_content_fix';
    case Resolved = 'resolved';
    case NoIssue = 'no_issue';
    case Closed = 'closed';

    public function isOpen(): bool
    {
        return in_array($this, [self::Open, self::UnderReview, self::NeedsContentFix], true);
    }
}
