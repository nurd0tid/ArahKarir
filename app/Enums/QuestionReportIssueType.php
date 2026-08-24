<?php

namespace App\Enums;

enum QuestionReportIssueType: string
{
    case TypoOrWording = 'typo_or_wording';
    case AmbiguousQuestion = 'ambiguous_question';
    case OptionProblem = 'option_problem';
    case ImageOrMediaProblem = 'image_or_media_problem';
    case SuspectedAnswerProblem = 'suspected_answer_problem';
    case TechnicalRenderingProblem = 'technical_rendering_problem';
    case Other = 'other';
}
