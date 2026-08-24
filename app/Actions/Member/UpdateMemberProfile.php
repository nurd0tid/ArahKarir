<?php

namespace App\Actions\Member;

use App\Contracts\Media\ProfilePhotoStorage;
use App\Data\Media\UploadedProfilePhoto;
use App\Data\Member\ProfileUpdateResult;
use App\Enums\AvatarKind;
use App\Enums\EducationChoice;
use App\Exceptions\ProfilePhotoUploadException;
use App\Models\City;
use App\Models\Major;
use App\Models\MediaAsset;
use App\Models\MemberProfile;
use App\Models\Province;
use App\Models\Season;
use App\Models\University;
use App\Models\User;
use App\Models\UserSeasonPreference;
use App\Services\Member\ProfileCompletionResolver;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class UpdateMemberProfile
{
    public function __construct(
        private ProfilePhotoStorage $photos,
        private ProfileCompletionResolver $completion,
    ) {}

    /** @param array<string, mixed> $data */
    public function execute(User $user, array $data): ProfileUpdateResult
    {
        $profile = MemberProfile::query()->whereBelongsTo($user)->first();
        $photo = $data['profile_photo'] ?? null;
        $uploaded = null;

        if ($photo instanceof UploadedFile) {
            try {
                $uploaded = $this->photos->upload($photo, $user);
            } catch (ProfilePhotoUploadException $exception) {
                throw ValidationException::withMessages(['profile_photo' => $exception->getMessage()]);
            }
        }

        if (($data['avatar_kind'] ?? null) === AvatarKind::Photo->value
            && ! $uploaded instanceof UploadedProfilePhoto
            && (! $profile instanceof MemberProfile
                || $profile->avatar_kind !== AvatarKind::Photo
                || $profile->avatarMediaAsset?->status !== 'ready')) {
            throw ValidationException::withMessages(['profile_photo' => 'Pilih foto profil atau gunakan avatar preset.']);
        }

        try {
            return DB::transaction(function () use ($user, $data, $uploaded): ProfileUpdateResult {
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
                $profile = MemberProfile::query()->firstOrNew(['user_id' => $lockedUser->getKey()]);
                $profile->user()->associate($lockedUser);
                $lockedUser->forceFill(['name' => trim((string) $data['name'])])->save();

                $profile->forceFill([
                    'username' => $data['username'],
                    'phone_whatsapp' => $data['phone_whatsapp'],
                    'province_id' => Province::query()->where('public_id', $data['province_id'])->valueOrFail('id'),
                    'city_id' => City::query()->where('public_id', $data['city_id'])->valueOrFail('id'),
                    'university_choice' => $data['university_choice'],
                    'university_id' => $this->catalogId(University::class, $data, 'university'),
                    'university_other' => $data['university_choice'] === EducationChoice::Other->value ? $data['university_other'] : null,
                    'major_choice' => $data['major_choice'],
                    'major_id' => $this->catalogId(Major::class, $data, 'major'),
                    'major_other' => $data['major_choice'] === EducationChoice::Other->value ? $data['major_other'] : null,
                    'graduation_year' => $data['graduation_year'],
                    'know_us_from' => $data['know_us_from'],
                    'avatar_kind' => $data['avatar_kind'],
                ]);

                if ($uploaded instanceof UploadedProfilePhoto) {
                    $asset = new MediaAsset([
                        'cloudinary_public_id' => $uploaded->cloudinaryPublicId,
                        'resource_type' => 'image',
                        'delivery_type' => 'upload',
                        'format' => $uploaded->format,
                        'mime_type' => $uploaded->mimeType,
                        'bytes' => $uploaded->bytes,
                        'width' => $uploaded->width,
                        'height' => $uploaded->height,
                        'provider_version' => $uploaded->providerVersion,
                        'original_filename' => $uploaded->originalFilename,
                        'folder' => $uploaded->folder,
                        'visibility' => 'public',
                        'status' => 'ready',
                    ]);
                    $asset->createdBy()->associate($lockedUser);
                    $asset->save();
                    $profile->avatarMediaAsset()->associate($asset);
                } elseif ($data['avatar_kind'] !== AvatarKind::Photo->value) {
                    $profile->avatarMediaAsset()->dissociate();
                }

                $profile->save();
                $profile->load('avatarMediaAsset');
                $season = Season::query()->where('public_id', $data['active_season_id'])->firstOrFail();
                $seasonPreference = UserSeasonPreference::query()->firstOrNew(['user_id' => $lockedUser->getKey()]);
                $seasonPreference->user()->associate($lockedUser);
                $seasonPreference->season()->associate($season);
                $seasonPreference->selected_at = now();
                $seasonPreference->save();

                $result = $this->completion->resolve($lockedUser, $profile, $seasonPreference);
                $profile->forceFill([
                    'completion_percent' => $result->percent,
                    'profile_completed_at' => $result->complete ? ($profile->profile_completed_at ?? now()) : null,
                ])->save();

                return new ProfileUpdateResult($profile, $result);
            }, 3);
        } catch (QueryException $exception) {
            if ($uploaded instanceof UploadedProfilePhoto) {
                $this->cleanupFailedUpload($uploaded);
            }

            if ($exception->getCode() === '23505') {
                throw ValidationException::withMessages(['username' => 'Username sudah digunakan oleh member lain.']);
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($uploaded instanceof UploadedProfilePhoto) {
                $this->cleanupFailedUpload($uploaded);
            }

            throw $exception;
        }
    }

    /**
     * @param  class-string<University|Major>  $model
     * @param  array<string, mixed>  $data
     */
    private function catalogId(string $model, array $data, string $prefix): mixed
    {
        if (($data[$prefix.'_choice'] ?? null) !== EducationChoice::Catalog->value) {
            return null;
        }

        return $model::query()->where('public_id', $data[$prefix.'_id'])->valueOrFail('id');
    }

    private function cleanupFailedUpload(UploadedProfilePhoto $uploaded): void
    {
        try {
            $this->photos->delete($uploaded->cloudinaryPublicId);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
