<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;

final class LiveClassCalendarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'stage' => ['nullable', 'string', 'max:80'],
        ];
    }
}
