<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;

final class PurchasePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['idempotency_key' => ['required', 'uuid']];
    }
}
