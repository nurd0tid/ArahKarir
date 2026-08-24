<?php

namespace App\Contracts\Media;

use App\Data\Media\UploadedProfilePhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;

interface ProfilePhotoStorage
{
    public function upload(UploadedFile $file, User $user): UploadedProfilePhoto;

    public function delete(string $cloudinaryPublicId): void;
}
