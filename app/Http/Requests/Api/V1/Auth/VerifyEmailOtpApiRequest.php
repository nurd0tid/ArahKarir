<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyEmailOtpApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'verification_token' => ['required', 'string', 'max:4096'],
            'challenge_id' => ['required', 'ulid'],
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['otp' => preg_replace('/\D+/', '', $this->string('otp')->toString())]);
    }
}
