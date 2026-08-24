<?php

return [
    'brand' => 'ArahKarier',
    'description' => 'Platform belajar terarah untuk latihan, tryout, kelas, dan evaluasi perkembangan karier.',

    'contact' => [
        'email' => env('SITE_CONTACT_EMAIL'),
        'whatsapp_url' => env('SITE_WHATSAPP_URL'),
        'telegram_url' => env('SITE_TELEGRAM_URL'),
        'support_hours' => env('SITE_SUPPORT_HOURS'),
    ],

    'social' => [
        'instagram_url' => env('SITE_INSTAGRAM_URL', 'https://www.instagram.com/'),
        'tiktok_url' => env('SITE_TIKTOK_URL', 'https://www.tiktok.com/'),
        'youtube_url' => env('SITE_YOUTUBE_URL'),
    ],

    'legal' => [
        'entity_name' => env('SITE_LEGAL_ENTITY'),
        'terms_document_id' => '01K3M9T7QK0000000000000001',
        'terms_revision' => env('SITE_TERMS_REVISION', 'terms-v1.0'),
        'terms_effective_date' => env('SITE_TERMS_EFFECTIVE_DATE', '2026-08-23'),
        'privacy_document_id' => '01K3M9T7QK0000000000000002',
        'privacy_revision' => env('SITE_PRIVACY_REVISION', 'privacy-v1.0'),
        'privacy_effective_date' => env('SITE_PRIVACY_EFFECTIVE_DATE', '2026-08-23'),
    ],

    'homepage' => [
        'features' => [
            ['icon' => 'file-text', 'image' => 'images/homepage/feature-tryout.webp', 'title' => 'Tryout terstruktur', 'description' => 'Latihan berbatas waktu dengan progres simpan yang jelas dan hasil sesuai kebijakan review.'],
            ['icon' => 'book-open', 'image' => 'images/homepage/feature-material.webp', 'title' => 'Materi bertahap', 'description' => 'Katalog Tahap 1, 2, dan 3 tetap mudah ditemukan dengan akses isi yang mengikuti paketmu.'],
            ['icon' => 'bar-chart-3', 'image' => 'images/homepage/feature-gamification.webp', 'title' => 'Evaluasi performa', 'description' => 'Ringkasan nilai, durasi, dan perkembangan membantu menentukan fokus belajar berikutnya.'],
            ['icon' => 'sparkles', 'image' => 'images/homepage/feature-flashcard.webp', 'title' => 'Booster & flashcard', 'description' => 'Penguatan konsep dalam sesi ringkas untuk menjaga ritme belajar di sela aktivitas.'],
            ['icon' => 'users', 'image' => 'images/homepage/feature-mentor.webp', 'title' => 'Kelas bersama mentor', 'description' => 'Jadwal kelas dan rekaman tersedia dari satu portal sesuai entitlement yang aktif.'],
            ['icon' => 'shield-check', 'image' => 'images/homepage/feature-booster.webp', 'title' => 'Progres yang dapat dipulihkan', 'description' => 'State belajar dirancang tetap jelas ketika perangkat terputus atau halaman dimuat ulang.'],
        ],
        'mentors' => [
            [
                'image' => 'images/homepage/mentor-primary.webp',
                'image_flip' => 'images/homepage/mentor-primary-wave.webp',
                'name' => 'Reynhard Wijaya',
                'role' => 'Mentor utama',
                'quote' => 'Strategi belajar dibahas dari pengalaman, data latihan, dan kebutuhan peserta.',
            ],
            [
                'image' => 'images/homepage/mentor-guest.webp',
                'image_flip' => 'images/homepage/mentor-guest-point.webp',
                'name' => 'Guest Mentor',
                'role' => 'Praktisi sesuai bidang',
                'quote' => 'Sesi tamu memperkaya sudut pandang untuk setiap fokus pembelajaran.',
            ],
        ],
        'founders' => [
            ['image' => 'images/about/founder-ruli.webp', 'name' => 'Ruli Aji Priambudi', 'role' => 'Co-Founder · Strategi Bisnis'],
            ['image' => 'images/about/founder-reynhard.webp', 'name' => 'Reynhard Wijaya', 'role' => 'Co-Founder · Strategi Pembelajaran'],
            ['image' => 'images/about/founder-hestu.webp', 'name' => 'Hestu Baswara', 'role' => 'Co-Founder · Operasional'],
            ['image' => 'images/about/founder-teguh.webp', 'name' => 'Teguh Nur Arifin', 'role' => 'Co-Founder · Produk'],
            ['image' => 'images/about/founder-zefta.webp', 'name' => 'Zefta Marcell Wijanarto', 'role' => 'Co-Founder · Teknologi'],
        ],
        'faqs' => [
            ['question' => 'Apakah saya bisa mulai tanpa paket berbayar?', 'answer' => 'Bisa. Akun Free tetap dapat menemukan katalog semua tahap dan membuka konten yang memang ditandai gratis.'],
            ['question' => 'Apa bedanya Tryout dan Booster?', 'answer' => 'Tryout mengukur kemampuan dalam simulasi terstruktur, sedangkan Booster berfokus pada latihan penguatan untuk topik tertentu.'],
            ['question' => 'Apakah progres ujian tetap ada setelah refresh?', 'answer' => 'Jawaban yang sudah dinyatakan tersimpan dibuat durable di server. Saat kembali, halaman memulihkan state yang memang sudah berhasil disimpan.'],
            ['question' => 'Bagaimana akses Live Class diberikan?', 'answer' => 'Tombol bergabung hanya tersedia dalam jendela waktu kelas dan setelah server memverifikasi entitlement akun.'],
            ['question' => 'Apakah saya bisa belajar lewat ponsel?', 'answer' => 'Ya. Public site, portal member, dan pengalaman belajar dirancang responsif untuk ponsel, tablet, dan desktop.'],
        ],
    ],
];
