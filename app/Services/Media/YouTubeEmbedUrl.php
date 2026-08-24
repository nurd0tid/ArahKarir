<?php

namespace App\Services\Media;

use InvalidArgumentException;

final class YouTubeEmbedUrl
{
    public function forVideoId(string $videoId): string
    {
        if (preg_match('/\A[A-Za-z0-9_-]{11}\z/', $videoId) !== 1) {
            throw new InvalidArgumentException('Invalid allowlisted YouTube video ID.');
        }

        return 'https://www.youtube-nocookie.com/embed/'.$videoId.'?rel=0';
    }
}
