<?php

namespace App\Exceptions;

use InvalidArgumentException;

final class ExamPublicationValidationException extends InvalidArgumentException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Exam set belum memenuhi syarat publikasi: '.implode(' ', $errors));
    }
}
