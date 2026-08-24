<?php

namespace App\Enums;

enum QuestionImportBatchStatus: string
{
    case Staged = 'staged';
    case Validated = 'validated';
    case Committed = 'committed';
    case Failed = 'failed';
}
