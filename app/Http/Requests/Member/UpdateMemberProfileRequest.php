<?php

namespace App\Http\Requests\Member;

use App\Enums\AvatarKind;
use App\Enums\EducationChoice;
use App\Enums\KnowUsFrom;
use App\Models\City;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class UpdateMemberProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $profile = $this->user()?->memberProfile;
        $profileId = $profile instanceof MemberProfile ? $profile->getKey() : null;

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'username' => [
                'required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('member_profiles', 'username')->ignore($profileId),
            ],
            'phone_whatsapp' => ['required', 'string', 'regex:/^\+[1-9][0-9]{8,14}$/'],
            'province_id' => ['required', 'string', Rule::exists('provinces', 'public_id')->where('is_active', true)],
            'city_id' => ['required', 'string', Rule::exists('cities', 'public_id')->where('is_active', true)],
            'university_choice' => ['required', new Enum(EducationChoice::class)],
            'university_id' => [
                'nullable', 'string', 'required_if:university_choice,catalog',
                'prohibited_unless:university_choice,catalog',
                Rule::exists('universities', 'public_id')->where('is_active', true),
            ],
            'university_other' => [
                'nullable', 'string', 'max:180', 'required_if:university_choice,other',
                'prohibited_unless:university_choice,other',
            ],
            'major_choice' => ['required', new Enum(EducationChoice::class)],
            'major_id' => [
                'nullable', 'string', 'required_if:major_choice,catalog',
                'prohibited_unless:major_choice,catalog',
                Rule::exists('majors', 'public_id')->where('is_active', true),
            ],
            'major_other' => [
                'nullable', 'string', 'max:180', 'required_if:major_choice,other',
                'prohibited_unless:major_choice,other',
            ],
            'graduation_year' => ['required', 'integer', 'between:1950,'.(now()->year + 10)],
            'know_us_from' => ['required', new Enum(KnowUsFrom::class)],
            'active_season_id' => [
                'required', 'string',
                Rule::exists('seasons', 'public_id')->where(fn ($query) => $query
                    ->where('status', 'active')
                    ->where('is_selectable', true)),
            ],
            'avatar_kind' => ['required', new Enum(AvatarKind::class)],
            'profile_photo' => [
                'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048',
                'dimensions:min_width=128,min_height=128,max_width=4096,max_height=4096',
            ],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['province_id', 'city_id'])) {
                return;
            }

            $belongsToProvince = City::query()
                ->where('public_id', $this->string('city_id')->toString())
                ->whereHas('province', fn ($query) => $query->where('public_id', $this->string('province_id')->toString()))
                ->exists();

            if (! $belongsToProvince) {
                $validator->errors()->add('city_id', 'Kota/kabupaten tidak sesuai dengan provinsi yang dipilih.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[\s()-]+/', '', $this->string('phone_whatsapp')->toString()) ?? '';

        if (str_starts_with($phone, '08')) {
            $phone = '+62'.substr($phone, 1);
        } elseif (str_starts_with($phone, '62')) {
            $phone = '+'.$phone;
        }

        $this->merge([
            'username' => mb_strtolower(trim($this->string('username')->toString())),
            'phone_whatsapp' => $phone,
        ]);
    }
}
