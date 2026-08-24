<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Member') === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(['account', 'learning', 'exam', 'transaction', 'other'])],
            'subject' => ['required', 'string', 'min:8', 'max:160'],
            'message' => ['required', 'string', 'min:20', 'max:3000'],
        ];
    }
}
