<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateVideoProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['position_seconds' => ['required', 'integer', 'min:0', 'max:86400'], 'watched_seconds' => ['required', 'integer', 'min:0', 'max:86400'], 'event' => ['required', 'in:progress,pause,ended']];
    }
}
