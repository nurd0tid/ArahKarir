<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

final class CreateQuestionReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['question_token' => ['required', 'string', 'size:26'], 'reason' => ['required', 'string', 'min:10', 'max:1000']];
    }
}
