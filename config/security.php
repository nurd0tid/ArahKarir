<?php

return [
    'content_security_policy' => implode('; ', [
        "default-src 'self'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'self'",
        "object-src 'none'",
        "img-src 'self' data: https://res.cloudinary.com",
        "media-src 'self' blob: https://res.cloudinary.com",
        "font-src 'self' data:",
        "style-src 'self' 'unsafe-inline'",
        "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
        "connect-src 'self' ws: wss:",
        "frame-src 'self' https://www.youtube-nocookie.com",
    ]),
];
