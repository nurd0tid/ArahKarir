@extends('layouts.public')

@section('title', 'Kebijakan Privasi ArahKarier')
@section('meta_description', 'Penjelasan kategori data, tujuan pemrosesan, penyimpanan, keamanan, mitra pemroses, dan hak pengguna ArahKarier.')
@section('canonical', url('/privacy'))
@section('og_title', 'Kebijakan Privasi ArahKarier')

@section('content')
    <x-public-page-hero eyebrow="Privasi" title="Kebijakan Privasi" description="Kami menjelaskan data apa yang diproses, untuk tujuan apa, bagaimana data dijaga, dan bagaimana pengguna dapat mengajukan permintaan." image="images/homepage/cta-professionals.webp" image-alt="Profesional ArahKarier membaca kebijakan privasi" />

    <section class="py-12 sm:py-16 lg:py-20">
        <x-ui.page-container>
            <div class="mb-8 flex flex-wrap gap-3 text-sm"><x-ui.status-badge tone="info">Revisi {{ config('site.legal.privacy_revision') }}</x-ui.status-badge><x-ui.status-badge>Berlaku {{ config('site.legal.privacy_effective_date') }}</x-ui.status-badge></div>
            <div class="grid items-start gap-10 lg:grid-cols-[16rem_minmax(0,1fr)]">
                <aside class="ui-card p-5 lg:sticky lg:top-24" aria-label="Daftar isi kebijakan privasi">
                    <p class="text-sm font-bold text-slate-950">Daftar isi</p>
                    <nav class="mt-4 grid gap-2 text-sm text-slate-600">
                        <a href="#data" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">1. Data yang diproses</a>
                        <a href="#tujuan" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">2. Tujuan pemrosesan</a>
                        <a href="#cookie" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">3. Cookie dan sesi</a>
                        <a href="#mitra" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">4. Penyedia layanan</a>
                        <a href="#retensi" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">5. Retensi dan keamanan</a>
                        <a href="#hak" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">6. Hak dan permintaan</a>
                        <a href="#perubahan-privasi" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">7. Perubahan dan kontak</a>
                    </nav>
                </aside>

                <article class="legal-copy ui-card p-6 sm:p-8 lg:p-10">
                    <p>Kebijakan ini adalah baseline operasional ArahKarier dan diterapkan bersama kontrol akses, audit, serta kebijakan keamanan platform. Pemrosesan data mengikuti tujuan yang terbatas, transparan, dan relevan dengan layanan.</p>

                    <section id="data"><h2>1. Kategori data yang diproses</h2><ul><li><strong>Identitas dan kontak:</strong> nama, email, nomor telepon bila diperlukan, serta identifier publik akun.</li><li><strong>Profil pembelajaran:</strong> informasi pendidikan, season, preferensi belajar, avatar, dan kelengkapan profil.</li><li><strong>Aktivitas layanan:</strong> materi, attempt, jawaban, waktu simpan, hasil, laporan soal, kelas, recording, dan progres.</li><li><strong>Transaksi:</strong> order, price snapshot, status pembayaran, entitlement, dan referensi provider; data kartu sensitif tidak disimpan oleh aplikasi kecuali secara eksplisit dinyatakan melalui provider yang sesuai.</li><li><strong>Keamanan dan teknis:</strong> request ID, waktu, route, status, public user ID, metadata sesi/perangkat yang diperlukan, serta log keamanan yang telah diminimalkan.</li></ul></section>

                    <section id="tujuan"><h2>2. Tujuan dan dasar pemrosesan</h2><p>Data digunakan untuk membuat dan mengamankan akun, memberikan layanan yang diminta, menyimpan progres, memproses pembayaran dan entitlement, menjalankan dukungan, mencegah penyalahgunaan, memenuhi kewajiban hukum, serta memperbaiki kualitas layanan.</p><p>Dasar pemrosesan disesuaikan dengan konteks, seperti persetujuan, pelaksanaan perjanjian layanan, kewajiban hukum, atau kepentingan sah yang tetap mempertimbangkan hak pengguna.</p></section>

                    <section id="cookie"><h2>3. Cookie, sesi, dan penyimpanan browser</h2><p>Cookie atau mekanisme sejenis digunakan untuk autentikasi, keamanan sesi, preferensi penting, dan perlindungan request. Cookie sesi bukan tempat penyimpanan durable untuk jawaban ujian atau status pembayaran.</p><p>Pengguna dapat mengatur browsernya, tetapi menolak cookie esensial dapat membuat login atau fitur terlindungi tidak berfungsi.</p></section>

                    <section id="mitra"><h2>4. Penyedia layanan dan transfer data</h2><p>ArahKarier dapat melibatkan penyedia infrastruktur dan pemroses yang dikonfigurasi, termasuk hosting, PostgreSQL/Redis, Cloudinary untuk media, Mailtrap untuk email, provider pembayaran, serta provider realtime atau kelas. Data yang diberikan dibatasi sesuai fungsi dan perjanjian yang relevan.</p><p>Data tidak dijual sebagai produk. Pengungkapan dapat dilakukan bila diminta hukum, untuk melindungi keamanan, atau dalam perubahan pengelola yang tetap tunduk pada kewajiban pelindungan data.</p></section>

                    <section id="retensi"><h2>5. Retensi dan keamanan</h2><p>Data disimpan selama akun atau layanan masih aktif, selama diperlukan untuk tujuan yang dijelaskan, untuk penyelesaian sengketa, audit, pencegahan fraud, atau selama diwajibkan hukum. Jadwal retensi dapat berbeda per kategori data.</p><p>Kontrol yang digunakan mencakup authorization server-side, hashing kredensial/OTP, enkripsi transport, pembatasan akses, audit tindakan sensitif, backup, serta logging yang tidak merekam password, OTP plaintext, secret, atau answer key mentah.</p></section>

                    <section id="hak"><h2>6. Hak pengguna dan permintaan</h2><p>Sesuai hukum yang berlaku dan pengecualiannya, pengguna dapat meminta informasi, akses, koreksi, pembaruan, pembatasan, penghapusan, penarikan persetujuan, atau tindakan lain atas data pribadinya. Identitas pemohon perlu diverifikasi untuk mencegah pengungkapan kepada pihak yang salah.</p><p>Permintaan dapat diajukan melalui <a href="{{ url('/layanan-konsumen') }}">Layanan Konsumen</a>. Sebagian data mungkin perlu dipertahankan bila ada kewajiban hukum, keamanan, sengketa, atau kebutuhan audit yang sah.</p></section>

                    <section id="perubahan-privasi"><h2>7. Perubahan, rujukan, dan kontak</h2><p>Perubahan material diterbitkan bersama revision identifier dan tanggal berlaku. Bila diperlukan, persetujuan baru akan diminta sebelum pemrosesan yang berubah dimulai.</p><p>Baseline ini merujuk prinsip pelindungan data Indonesia, termasuk <a href="https://jdih.komdigi.go.id/produk_hukum/view/id/832/t/undangundang%2Bnomor%2B27%2Btahun%2B2022" target="_blank" rel="noopener noreferrer">Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi</a>. Pertanyaan privasi dapat disampaikan melalui kanal resmi Layanan Konsumen.</p></section>
                </article>
            </div>
        </x-ui.page-container>
    </section>
@endsection
