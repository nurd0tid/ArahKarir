<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class FinalizeMediaUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User && $this->user()->can('materials.manage');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'string', 'size:26'],
            'public_id' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9_\/-]+$/'],
            'version' => ['required', 'integer', 'min:1'],
            'signature' => ['required', 'string', 'size:40', 'regex:/^[a-f0-9]{40}$/i'],
        ];
    }
}
