<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class ResolveQuestionReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('question_reports.resolve') && $this->user()->can('questions.version.create');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['definition_json' => ['required', 'json', 'max:30000'], 'resolution_note' => ['required', 'string', 'min:10', 'max:2000']];
    }
}
