<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

final class StartExamAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['subtest_id' => ['required', 'string', 'size:26']];
    }
}
