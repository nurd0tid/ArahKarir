<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class RegradeExamAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('exam_results.regrade');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:10', 'max:1000']];
    }
}
