<?php

namespace App\Http\Requests\Admin;

use App\Enums\QuestionReportIssueType;
use App\Enums\QuestionReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class TriageQuestionReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('question_reports.review');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['issue_type' => ['required', Rule::enum(QuestionReportIssueType::class)], 'status' => ['required', Rule::enum(QuestionReportStatus::class)], 'assignee_id' => ['nullable', 'string', 'size:26', 'exists:users,public_id'], 'notes' => ['nullable', 'string', 'max:2000']];
    }
}
