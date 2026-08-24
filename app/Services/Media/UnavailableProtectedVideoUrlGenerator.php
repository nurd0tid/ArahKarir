<?php

namespace App\Services\Media;

use App\Contracts\Media\ProtectedVideoUrlGenerator;
use App\Exceptions\ProtectedVideoUnavailable;
use App\Models\VideoLesson;

final class UnavailableProtectedVideoUrlGenerator implements ProtectedVideoUrlGenerator
{
    public function temporaryUrl(VideoLesson $video): string
    {
        throw new ProtectedVideoUnavailable('Protected video delivery requires TASK-081 Cloudinary configuration.');
    }
}
