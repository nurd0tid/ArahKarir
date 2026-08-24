<?php

namespace App\Http\Controllers\Ui;

use App\Data\Learning\FlashcardDeckItem;
use App\Data\Learning\FlashcardItem;
use App\Data\Learning\LearningGroupItem;
use App\Data\Learning\LiveClassCard;
use App\Data\Learning\VideoLessonCard;
use App\Enums\LearningContentStatus;
use App\Http\Controllers\Controller;
use App\Models\FlashcardCategory;
use App\Models\FlashcardDeck;
use App\Models\Stage;
use App\Models\VideoLesson;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

final class LearningPreviewController extends Controller
{
    public function flashcards(string $state = 'success'): View
    {
        $categories = collect(['Hubungan Internasional', 'Kebanksentralan', 'Kebijakan Fiskal', 'Kebijakan Moneter', 'Makroprudensial', 'Mikroprudensial', 'Pengetahuan Umum', 'Sistem Pembayaran & Keuangan'])
            ->map(fn (string $name, int $index): array => ['id' => '01K3M9T7QK000000000000'.str_pad((string) (600 + $index), 4, '0', STR_PAD_LEFT), 'name' => $name])->all();
        $decks = [
            new FlashcardDeckItem('01K3M9T7QK0000000000000611', $categories[0]['id'], $categories[0]['name'], 'Fondasi Hubungan Internasional', 'Ingat konsep inti melalui kartu ringkas original.', 12, 2, 'available_preview', '2 kartu preview', 'info', 'Buka preview', url('/ui/member/flashcards/deck')),
            new FlashcardDeckItem('01K3M9T7QK0000000000000612', $categories[1]['id'], $categories[1]['name'], 'Dasar Kebanksentralan', 'Latih pemahaman mandat dan kebijakan bank sentral.', 18, 18, 'available_full', 'Akses penuh', 'success', 'Mulai belajar', url('/ui/member/flashcards/deck-full')),
            new FlashcardDeckItem('01K3M9T7QK0000000000000613', $categories[2]['id'], $categories[2]['name'], 'Kebijakan Fiskal', 'Ringkasan konsep fiskal untuk latihan cepat.', 10, 0, 'locked_subscription', 'Paket diperlukan', 'neutral', 'Lihat paket', route('member.packages.index')),
        ];

        return view('member.flashcards.index', [
            'title' => 'Flashcard', 'categories' => $categories, 'decks' => $state === 'empty' ? [] : $decks,
            'selectedCategory' => '', 'loadingPreview' => $state === 'loading', 'errorPreview' => $state === 'error',
        ]);
    }

    public function deck(bool $full = false): View
    {
        $category = new FlashcardCategory(['name' => 'Hubungan Internasional']);
        $deck = new FlashcardDeck(['title' => 'Fondasi Hubungan Internasional', 'status' => LearningContentStatus::Published]);
        $deck->setRelation('category', $category);
        $cards = [
            new FlashcardItem('01K3M9T7QK0000000000000621', '<p>Apa fungsi utama diplomasi?</p>', '<p>Diplomasi membantu negara mengelola hubungan dan mencapai kepentingan melalui dialog.</p>'),
            new FlashcardItem('01K3M9T7QK0000000000000622', '<p>Apa arti kerja sama multilateral?</p>', '<p>Kerja sama yang melibatkan beberapa negara atau pihak dalam kerangka bersama.</p>'),
        ];
        if ($full) {
            $cards[] = new FlashcardItem('01K3M9T7QK0000000000000623', '<p>Apa tujuan organisasi regional?</p>', '<p>Mendorong koordinasi dan stabilitas di kawasan.</p>');
        }

        return view('member.flashcards.show', ['title' => $deck->title, 'deck' => $deck, 'cards' => $cards, 'fullAccess' => $full]);
    }

    public function groups(string $state = 'success'): View
    {
        $groups = [
            new LearningGroupItem('01K3M9T7QK0000000000000631', 'telegram', 'Telegram', 'Telegram Gratis', 'Diskusi umum dan pengumuman belajar.', 'available_free', 'Gratis', 'success', 'Gabung', route('ui.preview.member.groups.join')),
            new LearningGroupItem('01K3M9T7QK0000000000000632', 'whatsapp', 'WhatsApp', 'WhatsApp Gratis', 'Tempat bertanya dan menjaga ritme belajar.', 'available_free', 'Gratis', 'success', 'Gabung', route('ui.preview.member.groups.join')),
            new LearningGroupItem('01K3M9T7QK0000000000000633', 'whatsapp', 'WhatsApp', 'WhatsApp Premium', 'Pendampingan komunitas untuk pelanggan Complete.', 'locked_subscription', 'Paket diperlukan', 'neutral', 'Lihat paket', null),
        ];

        return view('member.groups.index', [
            'title' => 'Grup Belajar', 'groups' => $state === 'empty' ? [] : $groups,
            'loadingPreview' => $state === 'loading', 'errorPreview' => $state === 'error',
        ]);
    }

    public function liveClasses(string $state = 'success'): View
    {
        $definitions = [
            ['0701', 'Kelas Terjadwal', 'scheduled', 'Terjadwal', 'warning', 'not_open', 'Belum dimulai', url('/ui/member/live-classes/detail')],
            ['0702', 'Bedah Kebijakan Upcoming', 'upcoming', 'Upcoming', 'info', 'not_open', 'Belum dimulai', url('/ui/member/live-classes/detail')],
            ['0703', 'Kelas Analisis Live', 'live', 'Live', 'success', 'join_open', 'Lihat detail', url('/ui/member/live-classes/detail')],
            ['0704', 'Kelas Premium Terkunci', 'upcoming', 'Upcoming', 'info', 'locked_subscription', 'Beli paket', route('member.packages.index')],
            ['0705', 'Kelas yang Telah Berakhir', 'ended', 'Berakhir', 'neutral', 'ended', 'Kelas berakhir', null],
            ['0706', 'Kelas Dibatalkan', 'cancelled', 'Dibatalkan', 'danger', 'cancelled', 'Dibatalkan', null],
        ];
        $classes = collect($definitions)->map(fn (array $item, int $index): LiveClassCard => new LiveClassCard(
            '01K3M9T7QK000000000000'.$item[0], $item[1], 'Kelas original untuk latihan konsep dan diskusi terarah.', 'Tahap 2', 'Mentor Demo', 'ZOOM',
            '28 Agu 2026 · 19.00 WIB', '21.00 WIB', $item[2], $item[3], $item[4], $item[5], $item[6], $item[7],
            '2026-08-'.str_pad((string) (23 + $index), 2, '0', STR_PAD_LEFT).'T19:00:00+07:00',
            '2026-08-'.str_pad((string) (23 + $index), 2, '0', STR_PAD_LEFT).'T21:00:00+07:00',
            '2026-08-'.str_pad((string) (23 + $index), 2, '0', STR_PAD_LEFT),
        ))->all();

        return view('member.live-classes.index', ['title' => 'Live Class', 'classes' => $state === 'empty' ? [] : $classes, 'calendarMonth' => CarbonImmutable::create(2026, 8, 1), 'selectedDate' => '2026-08-23', 'selectedStage' => '', 'loadingPreview' => $state === 'loading', 'errorPreview' => $state === 'error']);
    }

    public function liveClassDetail(): View
    {
        $class = new LiveClassCard('01K3M9T7QK0000000000000702', 'Bedah Kebijakan Upcoming', 'Kelas original untuk latihan konsep dan diskusi terarah.', 'Tahap 2', 'Mentor Demo', 'ZOOM', '28 Agu 2026 · 19.00 WIB', '21.00 WIB', 'upcoming', 'Upcoming', 'info', 'not_open', 'Belum dimulai', url('/ui/member/live-classes/detail'));

        return view('member.live-classes.show', ['title' => $class->title, 'class' => $class]);
    }

    public function recordings(string $state = 'success'): View
    {
        $videos = [
            new VideoLessonCard('01K3M9T7QK0000000000000801', 'Rekaman Kelas Kebanksentralan', 'Demo non-sensitive melalui YouTube privacy-enhanced.', 'Tahap 2', 'youtube', 'published', 'available_free', 'Tonton rekaman', url('/ui/member/recordings/detail'), 3600, 35),
            new VideoLessonCard('01K3M9T7QK0000000000000802', 'Pendalaman Premium', 'Video premium memakai protected provider boundary.', 'Tahap 2', 'cloudinary', 'published', 'locked_subscription', 'Beli paket', route('member.packages.index'), 4200, 0),
            new VideoLessonCard('01K3M9T7QK0000000000000803', 'Rekaman Sedang Diproses', 'Rekaman belum diterbitkan dan tidak memiliki player palsu.', 'Tahap 2', 'cloudinary', 'processing', 'processing', 'Sedang diproses', null, null, 0),
        ];

        return view('member.recordings.index', ['title' => 'Rekaman Live Class', 'videos' => $state === 'empty' ? [] : $videos, 'loadingPreview' => $state === 'loading', 'errorPreview' => $state === 'error']);
    }

    public function recordingDetail(): View
    {
        $stage = new Stage(['name' => 'Tahap 2']);
        $video = new VideoLesson(['title' => 'Rekaman Kelas Kebanksentralan', 'description' => 'Demo non-sensitive melalui YouTube privacy-enhanced.', 'provider' => 'youtube', 'provider_asset_id' => 'M7lc1UVf-VE', 'progress_enabled' => true]);
        $video->forceFill(['public_id' => '01K3M9T7QK0000000000000801']);
        $video->setRelation('stage', $stage);

        return view('member.recordings.show', ['title' => $video->title, 'recording' => $video, 'embedUrl' => 'https://www.youtube-nocookie.com/embed/M7lc1UVf-VE?rel=0', 'progress' => (object) ['last_position_seconds' => 315]]);
    }
}
