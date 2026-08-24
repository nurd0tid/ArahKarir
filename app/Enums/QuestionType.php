<?php

namespace App\Enums;

enum QuestionType: string
{
    case SingleChoice = 'single_choice';
    case MultipleChoice = 'multiple_choice';
    case TriStateStatement = 'tri_state_statement';
    case NumericInput = 'numeric_input';
    case ShortTextExact = 'short_text_exact';
    case PassageSingleChoice = 'passage_single_choice';
    case ImageSingleChoice = 'image_single_choice';
    case SpeedItem = 'speed_item';
}
