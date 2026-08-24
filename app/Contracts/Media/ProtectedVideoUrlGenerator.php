<?php

namespace App\Contracts\Media;

use App\Models\VideoLesson;

interface ProtectedVideoUrlGenerator
{
    public function temporaryUrl(VideoLesson $video): string;
}
