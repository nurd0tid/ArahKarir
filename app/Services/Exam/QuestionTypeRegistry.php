<?php

namespace App\Services\Exam;

use App\Contracts\Exam\QuestionTypeHandler;
use App\Enums\QuestionType;
use InvalidArgumentException;

final class QuestionTypeRegistry
{
    /** @return list<QuestionTypeHandler> */
    private function handlers(): array
    {
        return [new SingleChoiceHandler(QuestionType::SingleChoice, 'single-choice'), new SingleChoiceHandler(QuestionType::PassageSingleChoice, 'passage-single-choice'), new SingleChoiceHandler(QuestionType::ImageSingleChoice, 'image-single-choice'), new SingleChoiceHandler(QuestionType::SpeedItem, 'speed-item'), new MultipleChoiceHandler, new TriStateHandler, new NumericInputHandler, new ShortTextExactHandler];
    }

    public function for(QuestionType $type): QuestionTypeHandler
    {
        foreach ($this->handlers() as $handler) {
            if ($handler->type() === $type) {
                return $handler;
            }
        } throw new InvalidArgumentException('Unsupported question type.');
    }
}
