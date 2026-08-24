<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyEmailOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'challenge_id' => ['required', 'ulid'],
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['otp.regex' => 'Masukkan tepat 6 digit kode verifikasi.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['otp' => preg_replace('/\D+/', '', $this->string('otp')->toString())]);
    }
}
