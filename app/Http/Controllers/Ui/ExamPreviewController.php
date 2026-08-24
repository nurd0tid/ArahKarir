<?php

namespace App\Http\Controllers\Ui;

use App\Data\Exam\ExamCatalogCard;
use App\Data\Exam\ExamDetail;
use App\Data\Exam\ExamSubtestCard;
use App\Enums\ExamAttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use Illuminate\Contracts\View\View;

final class ExamPreviewController extends Controller
{
    public function index(string $state = 'success'): View
    {
        $exams = [
            new ExamCatalogCard('01K3M9T7QK0000000000000901', 'Tryout Gratis Tahap 1', 'Kenali alur tryout lewat empat subtest original.', 'Tahap 1', 'tryout', 'available_free', 'Gratis', 'Pilih subtest', url('/ui/member/exams/detail'), 4, 40, 3, 'Peringkat memakai attempt valid pertama', ['Verbal', 'Numerical', 'Digit Symbol', 'Diagrammatical']),
            new ExamCatalogCard('01K3M9T7QK0000000000000902', 'Tryout Premium Tahap 1', 'Simulasi terstruktur untuk pemegang paket Tahap 1.', 'Tahap 1', 'tryout', 'locked_subscription', 'Perlu paket', 'Beli paket', route('member.packages.index'), 4, 40, 3, 'Peringkat memakai attempt valid pertama', ['Verbal', 'Numerical', 'Digit Symbol', 'Diagrammatical']),
            new ExamCatalogCard('01K3M9T7QK0000000000000903', 'Booster Kecepatan Tahap 3', 'Latihan singkat tanpa pengaruh pada ranking.', 'Tahap 3', 'booster', 'available_entitled', 'Termasuk paketmu', 'Pilih subtest', url('/ui/member/exams/detail'), 1, 10, 3, 'Tidak memengaruhi peringkat', ['Speed Test']),
        ];

        return view('member.exams.index', ['title' => 'Tryout & Booster', 'exams' => $state === 'empty' ? [] : $exams, 'loadingPreview' => $state === 'loading', 'errorPreview' => $state === 'error']);
    }

    public function show(): View
    {
        $subtests = collect([
            ['0911', 'S1_VERBAL', 'Verbal', 10, 12, 'sequential_answer_required', 'Berurutan · jawab sebelum lanjut'],
            ['0912', 'S1_NUMERICAL', 'Numerical', 10, 10, 'sequential_no_backtrack', 'Berurutan · tidak dapat kembali'],
            ['0913', 'S1_DIGIT_SYMBOL', 'Digit Symbol', 10, 8, 'free', 'Navigasi bebas'],
            ['0914', 'S1_DIAGRAMMATICAL', 'Diagrammatical', 10, 10, 'free', 'Navigasi bebas'],
        ])->map(fn (array $item, int $index): ExamSubtestCard => new ExamSubtestCard('01K3M9T7QK000000000000'.$item[0], $item[1], $item[2], $index + 1, $item[3], $item[4], $item[5], $item[6], '01K3M9T7QK000000000000'.str_pad((string) ((int) $item[0] + 20), 4, '0', STR_PAD_LEFT), '<h3>Petunjuk '.$item[2].'</h3><p>Baca soal dengan teliti. '.$item[6].'. Jawaban dianggap tersimpan hanya setelah konfirmasi server.</p>'))->all();
        $exam = new ExamDetail('01K3M9T7QK0000000000000901', 'Tryout Gratis Tahap 1', 'Empat subtest untuk mengenal aturan dan ritme tryout.', 'Tahap 1', 40, 3, 'Peringkat memakai attempt valid pertama', 'Hasil tampil setelah semua subtest wajib selesai', '01K3M9T7QK0000000000000931', '<h3>Sebelum memulai</h3><ol><li>Pastikan koneksi stabil dan baca petunjuk subtest.</li><li>Timer mengikuti waktu server.</li><li>Setiap jawaban baru dianggap tersimpan setelah server mengonfirmasi.</li></ol><p>Tryout ini maksimal tiga attempt. Attempt valid pertama dipakai untuk peringkat.</p>', $subtests);

        return view('member.exams.show', ['title' => $exam->title, 'exam' => $exam]);
    }

    public function attempt(string $kind = 'verbal', string $state = 'success'): View
    {
        $numeric = $kind === 'numerical';
        $visual = $kind === 'visual';
        $items = collect(range(1, 10))->map(function (int $position) use ($numeric, $visual): array {
            $id = '01K3M9T7QK000000000000'.str_pad((string) (940 + $position), 4, '0', STR_PAD_LEFT);
            $question = $visual
                ? ['id' => $id, 'type' => 'image_single_choice', 'stem_html' => '<p>Perhatikan pola bentuk berikut. Bentuk apa yang paling tepat untuk melanjutkan urutan?</p>', 'renderer_metadata' => ['figure_kind' => 'shape_sequence', 'sequence' => ['circle', 'square', 'circle'], 'alt' => 'Urutan lingkaran, persegi, lingkaran, lalu tanda tanya'], 'options' => [
                    ['id' => $id.'A', 'key' => 'A', 'body_html' => 'Lingkaran'],
                    ['id' => $id.'B', 'key' => 'B', 'body_html' => 'Persegi'],
                    ['id' => $id.'C', 'key' => 'C', 'body_html' => 'Segitiga'],
                    ['id' => $id.'D', 'key' => 'D', 'body_html' => 'Bintang'],
                ]]
                : ($numeric
                ? ['id' => $id, 'type' => 'numeric_input', 'stem_html' => '<p>Jika '.($position + 7).' dikalikan 3 lalu dikurangi 6, berapa hasilnya?</p>', 'renderer_metadata' => [], 'options' => []]
                : ['id' => $id, 'type' => 'single_choice', 'stem_html' => '<p>Pilih kata yang paling dekat maknanya dengan <strong>'.($position === 1 ? 'cermat' : 'tekun').'</strong>.</p>', 'renderer_metadata' => [], 'options' => [
                    ['id' => '01K3M9T7QK0000000000'.str_pad((string) (1100 + $position * 4), 6, '0', STR_PAD_LEFT), 'key' => 'A', 'body_html' => 'Teliti'],
                    ['id' => '01K3M9T7QK0000000000'.str_pad((string) (1101 + $position * 4), 6, '0', STR_PAD_LEFT), 'key' => 'B', 'body_html' => 'Terburu-buru'],
                    ['id' => '01K3M9T7QK0000000000'.str_pad((string) (1102 + $position * 4), 6, '0', STR_PAD_LEFT), 'key' => 'C', 'body_html' => 'Lengah'],
                    ['id' => '01K3M9T7QK0000000000'.str_pad((string) (1103 + $position * 4), 6, '0', STR_PAD_LEFT), 'key' => 'D', 'body_html' => 'Bising'],
                ]]);

            return ['item_id' => $id, 'position' => $position, 'question' => $question, 'answer' => null, 'client_seq' => 0];
        })->all();
        $attemptData = [
            'mode' => 'active', 'attempt_id' => '01K3M9T7QK0000000000000939', 'status' => 'active', 'attempt_no' => 1,
            'exam' => ['id' => '01K3M9T7QK0000000000000901', 'title' => 'Tryout Gratis Tahap 1'],
            'server_time' => now()->utc()->toIso8601String(), 'started_at' => now()->subMinute()->toIso8601String(), 'expires_at' => now()->addMinutes(10)->toIso8601String(), 'remaining_seconds' => 598,
            'subtest' => ['id' => '01K3M9T7QK0000000000000911', 'title' => $visual ? 'Diagrammatical' : ($numeric ? 'Numerical' : 'Verbal'), 'navigation_mode' => $visual ? 'free' : ($numeric ? 'sequential_no_backtrack' : 'sequential_answer_required'), 'started_at' => now()->subMinute()->toIso8601String(), 'expires_at' => now()->addMinutes(10)->toIso8601String(), 'answered_count' => 0, 'question_count' => 10, 'current_position' => 1, 'highest_position' => 1, 'can_previous' => false, 'can_next' => false],
            'navigator' => collect($items)->map(fn (array $item): array => ['item_id' => $item['item_id'], 'position' => $item['position'], 'answered' => false, 'current' => $item['position'] === 1, 'accessible' => $item['position'] === 1])->all(),
            'items' => [$items[0]], '_preview_items' => $items,
        ];
        $attempt = new ExamAttempt;
        $attempt->forceFill(['public_id' => $attemptData['attempt_id'], 'status' => ExamAttemptStatus::Active]);

        return view('member.exams.attempt', [
            'attempt' => $attempt, 'attemptData' => $attemptData, 'previewMode' => true,
            'loadingPreview' => $state === 'loading', 'errorPreview' => $state === 'error',
            'endpoints' => ['preview_next' => route('ui.preview.member.exam-attempts.numerical')],
        ]);
    }
}
