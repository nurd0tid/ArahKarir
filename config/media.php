<?php

return [
    'cloudinary' => [
        // Cloudinary accepts upload signatures for one hour from their timestamp.
        'upload_signature_ttl_seconds' => 3600,
        'delivery_ttl_seconds' => (int) env('CLOUDINARY_DELIVERY_TTL_SECONDS', 300),
    ],

    'purposes' => [
        'public_image' => [
            'resource_type' => 'image',
            'delivery_type' => 'upload',
            'visibility' => 'public',
            'folder' => 'career-learning/public/images',
            'max_bytes' => 10 * 1024 * 1024,
            'formats' => ['jpg', 'jpeg', 'png', 'webp', 'avif'],
            'mime_types' => ['image/jpeg', 'image/png', 'image/webp', 'image/avif'],
        ],
        'premium_video' => [
            'resource_type' => 'video',
            'delivery_type' => 'authenticated',
            'visibility' => 'protected',
            'folder' => 'career-learning/protected/videos',
            'max_bytes' => 500 * 1024 * 1024,
            'formats' => ['mp4', 'webm', 'mov'],
            'mime_types' => ['video/mp4', 'video/webm', 'video/quicktime'],
        ],
        'premium_document' => [
            'resource_type' => 'raw',
            'delivery_type' => 'authenticated',
            'visibility' => 'protected',
            'folder' => 'career-learning/protected/documents',
            'max_bytes' => 25 * 1024 * 1024,
            'formats' => ['pdf'],
            'mime_types' => ['application/pdf'],
        ],
    ],
];
