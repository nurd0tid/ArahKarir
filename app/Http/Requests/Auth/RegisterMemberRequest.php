<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->mixedCase()->numbers()->symbols()],
            'terms_document_id' => [
                'required', 'ulid',
                Rule::exists('legal_documents', 'public_id')->where(fn ($query) => $query->where('type', 'terms')->where('is_active', true)),
            ],
            'privacy_document_id' => [
                'required', 'ulid',
                Rule::exists('legal_documents', 'public_id')->where(fn ($query) => $query->where('type', 'privacy')->where('is_active', true)),
            ],
            'terms_accepted' => ['accepted'],
            'privacy_accepted' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'terms_accepted.accepted' => 'Kamu perlu menyetujui Syarat & Ketentuan untuk membuat akun.',
            'privacy_accepted.accepted' => 'Kamu perlu menyetujui Kebijakan Privasi untuk membuat akun.',
            'terms_document_id.exists' => 'Versi Syarat & Ketentuan sudah berubah. Muat ulang halaman lalu coba lagi.',
            'privacy_document_id.exists' => 'Versi Kebijakan Privasi sudah berubah. Muat ulang halaman lalu coba lagi.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => preg_replace('/\s+/', ' ', trim($this->string('name')->toString())),
            'email' => mb_strtolower(trim($this->string('email')->toString())),
        ]);
    }
}
