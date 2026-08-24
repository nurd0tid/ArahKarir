<?php

namespace App\Http\Requests\Admin;

use App\Enums\SeasonStatus;
use App\Models\Season;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class UpsertSeasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('seasons.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $season = $this->route('season');

        return [
            'code' => ['required', 'string', 'max:60', 'regex:/^[A-Z0-9-]+$/', Rule::unique('seasons', 'code')->ignore($season instanceof Season ? $season->getKey() : null)],
            'name' => ['required', 'string', 'max:160'],
            'year' => ['required', 'integer', 'between:2000,2200'],
            'status' => ['required', new Enum(SeasonStatus::class)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'display_order' => ['required', 'integer', 'between:0,65535'],
            'is_default' => ['required', 'boolean'],
            'is_selectable' => ['required', 'boolean'],
            'requires_entitlement' => ['required', 'boolean'],
            'required_entitlement_code' => ['nullable', 'string', 'max:120', 'required_if:requires_entitlement,1', 'prohibited_if:requires_entitlement,0'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->boolean('is_default') && $this->input('status') !== SeasonStatus::Active->value) {
                $validator->errors()->add('is_default', 'Season default harus berstatus aktif.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim($this->string('code')->toString())),
            'is_default' => $this->boolean('is_default'),
            'is_selectable' => $this->boolean('is_selectable'),
            'requires_entitlement' => $this->boolean('requires_entitlement'),
        ]);
    }
}
