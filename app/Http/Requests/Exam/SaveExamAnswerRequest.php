<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

final class SaveExamAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['answer' => ['present'], 'client_seq' => ['required', 'integer', 'min:0']];
    }
}
