<?php

namespace Database\Seeders;

use App\Enums\BlogPostStatus;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Database\Seeder;
use LogicException;

final class BlogDemoSeeder extends Seeder
{
    public function run(DemoEnvironmentGuard $guard): void
    {
        $guard->assertCanSeed();
        $author = User::query()->where('email', 'staff@career.test')->firstOrFail();
        $categories = collect([
            'strategi-belajar' => ['Strategi Belajar', 'Panduan praktis membangun ritme latihan dan evaluasi.'],
            'persiapan-karier' => ['Persiapan Karier', 'Wawasan untuk menyusun target, portofolio, dan kesiapan seleksi.'],
            'evaluasi-performa' => ['Evaluasi Performa', 'Cara membaca hasil latihan dan menentukan fokus berikutnya.'],
        ])->mapWithKeys(function (array $definition, string $slug): array {
            [$name, $description] = $definition;
            $category = BlogCategory::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description, 'meta_title' => $name.' | ArahKarier', 'meta_description' => $description, 'is_active' => true],
            );

            return [$slug => $category];
        });

        foreach ($this->articles() as $index => $article) {
            $category = $categories->get($article['category']);
            if (! $category instanceof BlogCategory) {
                throw new LogicException('Kategori artikel demo tidak ditemukan: '.$article['category']);
            }
            $coverSize = in_array($article['image'], ['images/homepage/cta-professionals.webp', 'images/homepage/hero-team.webp'], true) ? 1024 : 500;
            BlogPost::query()->updateOrCreate(
                ['slug' => $article['slug']],
                [
                    'category_id' => $category->getKey(),
                    'author_id' => $author->getKey(),
                    'title' => $article['title'],
                    'excerpt' => $article['excerpt'],
                    'body' => $this->body($article['title'], $article['focus']),
                    'status' => BlogPostStatus::Published,
                    'published_at' => now()->subDays($index + 1),
                    'is_featured' => $index === 0,
                    'read_time_minutes' => 4 + ($index % 3),
                    'meta_title' => $article['title'],
                    'meta_description' => $article['excerpt'],
                    'canonical_url' => route('blog.show', $article['slug']),
                    'og_title' => $article['title'],
                    'og_description' => $article['excerpt'],
                    'og_image_url' => asset($article['image']),
                    'robots' => 'index,follow',
                    'cover_provider' => 'local',
                    'cover_public_id' => $article['image'],
                    'cover_width' => $coverSize,
                    'cover_height' => $coverSize,
                ],
            );
        }
    }

    /** @return list<array{slug:string,title:string,excerpt:string,category:string,image:string,focus:string}> */
    private function articles(): array
    {
        return [
            ['slug' => 'menyusun-ritme-belajar-yang-konsisten', 'title' => 'Menyusun Ritme Belajar yang Konsisten', 'excerpt' => 'Bangun jadwal latihan realistis yang mudah dipertahankan dan dievaluasi dari minggu ke minggu.', 'category' => 'strategi-belajar', 'image' => 'images/homepage/feature-material.webp', 'focus' => 'jadwal belajar'],
            ['slug' => 'cara-membaca-hasil-tryout', 'title' => 'Cara Membaca Hasil Tryout dengan Lebih Jernih', 'excerpt' => 'Gunakan skor, durasi, dan pola kesalahan untuk menentukan latihan berikutnya tanpa terpaku pada satu angka.', 'category' => 'evaluasi-performa', 'image' => 'images/homepage/feature-tryout.webp', 'focus' => 'hasil tryout'],
            ['slug' => 'membagi-target-belajar-menjadi-tahap-kecil', 'title' => 'Membagi Target Belajar Menjadi Tahap Kecil', 'excerpt' => 'Target besar menjadi lebih masuk akal ketika dipecah menjadi capaian yang dapat diamati.', 'category' => 'strategi-belajar', 'image' => 'images/homepage/feature-notes.webp', 'focus' => 'target bertahap'],
            ['slug' => 'persiapan-wawancara-yang-terstruktur', 'title' => 'Persiapan Wawancara yang Terstruktur', 'excerpt' => 'Susun contoh pengalaman, latihan penyampaian, dan evaluasi jawaban secara berkala.', 'category' => 'persiapan-karier', 'image' => 'images/homepage/feature-interview.webp', 'focus' => 'wawancara'],
            ['slug' => 'menggunakan-flashcard-secara-efektif', 'title' => 'Menggunakan Flashcard secara Efektif', 'excerpt' => 'Flashcard bekerja lebih baik ketika dipakai untuk mengingat konsep inti dalam sesi singkat.', 'category' => 'strategi-belajar', 'image' => 'images/homepage/feature-flashcard.webp', 'focus' => 'flashcard'],
            ['slug' => 'menentukan-prioritas-dari-data-performa', 'title' => 'Menentukan Prioritas dari Data Performa', 'excerpt' => 'Bandingkan skor dan durasi untuk mengenali area yang perlu dipahami atau dilatih ulang.', 'category' => 'evaluasi-performa', 'image' => 'images/homepage/feature-gamification.webp', 'focus' => 'data performa'],
            ['slug' => 'membangun-kebiasaan-refleksi-setelah-latihan', 'title' => 'Membangun Kebiasaan Refleksi Setelah Latihan', 'excerpt' => 'Refleksi singkat membantu membedakan kesalahan konsep, ketelitian, dan pengelolaan waktu.', 'category' => 'evaluasi-performa', 'image' => 'images/homepage/feature-booster.webp', 'focus' => 'refleksi latihan'],
            ['slug' => 'menyiapkan-pertanyaan-untuk-mentor', 'title' => 'Menyiapkan Pertanyaan untuk Mentor', 'excerpt' => 'Pertanyaan yang spesifik membuat sesi pendampingan lebih fokus dan mudah ditindaklanjuti.', 'category' => 'persiapan-karier', 'image' => 'images/homepage/feature-mentor.webp', 'focus' => 'kelas mentor'],
            ['slug' => 'strategi-menjaga-fokus-saat-simulasi', 'title' => 'Strategi Menjaga Fokus Saat Simulasi', 'excerpt' => 'Kenali ritme pengerjaan dan gunakan timer sebagai alat ukur, bukan sumber kepanikan.', 'category' => 'strategi-belajar', 'image' => 'images/homepage/feature-tryout.webp', 'focus' => 'simulasi ujian'],
            ['slug' => 'meninjau-portofolio-sebelum-melamar', 'title' => 'Meninjau Portofolio Sebelum Melamar', 'excerpt' => 'Pastikan setiap pengalaman menunjukkan konteks, kontribusi, dan hasil yang dapat dijelaskan.', 'category' => 'persiapan-karier', 'image' => 'images/homepage/cta-professionals.webp', 'focus' => 'portofolio'],
            ['slug' => 'mengatur-ulang-rencana-setelah-hasil-turun', 'title' => 'Mengatur Ulang Rencana Setelah Hasil Turun', 'excerpt' => 'Satu hasil rendah adalah sinyal untuk memeriksa proses, bukan alasan untuk menghentikan progres.', 'category' => 'evaluasi-performa', 'image' => 'images/homepage/hero-student.webp', 'focus' => 'evaluasi rencana'],
            ['slug' => 'memulai-persiapan-karier-dari-akun-free', 'title' => 'Memulai Persiapan Karier dari Akun Free', 'excerpt' => 'Kenali katalog, gunakan soal contoh, dan tentukan kebutuhan sebelum memilih paket belajar.', 'category' => 'persiapan-karier', 'image' => 'images/homepage/hero-team.webp', 'focus' => 'akun Free'],
        ];
    }

    private function body(string $title, string $focus): string
    {
        return '<h2>Mulai dari kondisi hari ini</h2><p>'.$title.' tidak harus dimulai dengan perubahan besar. Catat apa yang sudah dikuasai dan bagian '.$focus.' yang masih memerlukan perhatian.</p><h2>Buat langkah yang dapat diamati</h2><p>Pilih satu kegiatan, tentukan waktu yang realistis, lalu simpan hasilnya sebagai bahan evaluasi.</p><ul><li>Tetapkan tujuan sesi yang spesifik.</li><li>Catat durasi dan kendala utama.</li><li>Tinjau ulang sebelum mengubah seluruh rencana.</li></ul><h2>Gunakan data sebagai umpan balik</h2><p>Perubahan kecil yang terukur membantu menjaga konsistensi dan membuat keputusan belajar berikutnya lebih jelas.</p>';
    }
}
