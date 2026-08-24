<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IssueMediaUploadSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User && $this->user()->can('materials.manage');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'purpose' => ['required', 'string', Rule::in(array_keys((array) config('media.purposes', [])))],
            'mime_type' => ['required', 'string', 'max:100'],
            'bytes' => ['required', 'integer', 'min:1'],
            'original_filename' => ['required', 'string', 'max:255', 'not_regex:/[\\\\\/]/'],
        ];
    }
}
