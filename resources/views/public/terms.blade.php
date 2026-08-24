@extends('layouts.public')

@section('title', 'Syarat & Ketentuan ArahKarier')
@section('meta_description', 'Syarat dan ketentuan penggunaan akun, layanan belajar, transaksi, serta konten ArahKarier.')
@section('canonical', url('/terms'))
@section('og_title', 'Syarat & Ketentuan ArahKarier')

@section('content')
    <x-public-page-hero eyebrow="Dokumen legal" title="Syarat & Ketentuan" description="Dokumen ini menjelaskan aturan penggunaan akun, layanan belajar, transaksi, dan konten ArahKarier." image="images/homepage/cta-professionals.webp" image-alt="Profesional ArahKarier mempelajari syarat layanan" />

    <section class="py-12 sm:py-16 lg:py-20">
        <x-ui.page-container>
            <div class="mb-8 flex flex-wrap gap-3 text-sm"><x-ui.status-badge tone="info">Revisi {{ config('site.legal.terms_revision') }}</x-ui.status-badge><x-ui.status-badge>Berlaku {{ config('site.legal.terms_effective_date') }}</x-ui.status-badge></div>
            <div class="grid items-start gap-10 lg:grid-cols-[16rem_minmax(0,1fr)]">
                <aside class="ui-card p-5 lg:sticky lg:top-24" aria-label="Daftar isi syarat dan ketentuan">
                    <p class="text-sm font-bold text-slate-950">Daftar isi</p>
                    <nav class="mt-4 grid gap-2 text-sm text-slate-600">
                        <a href="#cakupan" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">1. Cakupan layanan</a>
                        <a href="#akun" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">2. Akun dan keamanan</a>
                        <a href="#akses" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">3. Akses dan transaksi</a>
                        <a href="#integritas" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">4. Integritas belajar</a>
                        <a href="#konten" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">5. Konten dan penggunaan</a>
                        <a href="#ketersediaan" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">6. Ketersediaan layanan</a>
                        <a href="#perubahan" class="rounded-lg px-2 py-1.5 hover:bg-brand-50 hover:text-brand-800">7. Perubahan dan kontak</a>
                    </nav>
                </aside>

                <article class="legal-copy ui-card p-6 sm:p-8 lg:p-10">
                    <p>Syarat ini berlaku bagi setiap pengguna ArahKarier. Dengan membuat akun atau menggunakan layanan, pengguna menyatakan telah membaca dokumen ini dan kebijakan privasi yang berlaku pada saat persetujuan diberikan.</p>

                    <section id="cakupan"><h2>1. Cakupan layanan</h2><p>ArahKarier menyediakan katalog pembelajaran, materi, latihan, tryout, kelas, rekaman, analitik, serta fitur pendukung lain yang status ketersediaannya dapat berbeda menurut season, paket, dan entitlement akun.</p><p>Katalog yang terlihat tidak selalu berarti seluruh isi dapat diakses. Server memverifikasi hak akses sebelum konten atau tindakan yang dilindungi diberikan.</p></section>

                    <section id="akun"><h2>2. Akun dan keamanan</h2><ul><li>Pengguna wajib memberikan informasi akun yang akurat dan menjaga informasi tersebut tetap mutakhir.</li><li>Password, OTP, tautan pemulihan, dan sesi perangkat bersifat pribadi dan tidak boleh dibagikan.</li><li>Aktivitas melalui akun dianggap dilakukan pemilik akun sampai terdapat laporan dan verifikasi penyalahgunaan.</li><li>Pengelola dapat membatasi sesi atau meminta verifikasi ulang ketika mendeteksi risiko keamanan.</li></ul></section>

                    <section id="akses"><h2>3. Paket, akses, dan transaksi</h2><p>Harga, durasi, entitlement, pajak atau biaya yang relevan, serta ketentuan pembatalan/pengembalian ditampilkan pada checkout sebelum pengguna mengonfirmasi transaksi. Redirect browser bukan bukti pembayaran; status dibentuk setelah provider pembayaran terverifikasi.</p><p>Akses aktif mengikuti entitlement dan masa berlaku pada server. Perubahan paket, perpanjangan manual, refund, atau koreksi pembayaran hanya dilakukan melalui alur resmi dan dapat diaudit.</p></section>

                    <section id="integritas"><h2>4. Integritas belajar dan ujian</h2><ul><li>Pengguna tidak boleh mengganggu, memanipulasi, mengotomasi secara tidak sah, atau mencoba memperoleh answer key sebelum kebijakan review mengizinkan.</li><li>Timer, progression, penyimpanan jawaban, finalisasi, dan nilai ditentukan server.</li><li>Laporan soal harus digunakan untuk menyampaikan masalah konten secara jujur, bukan untuk memperoleh jawaban.</li><li>Attempt yang melanggar aturan atau terindikasi tidak valid dapat ditinjau, dikecualikan dari ranking, atau dibatalkan berdasarkan bukti yang tersedia.</li></ul></section>

                    <section id="konten"><h2>5. Konten dan penggunaan yang diizinkan</h2><p>Materi, soal, penjelasan, video, desain, dan asset lain hanya dapat digunakan untuk tujuan belajar pribadi sesuai akses akun. Pengguna dilarang menjual ulang, menyebarkan, menyalin massal, atau menghilangkan penanda kepemilikan tanpa izin tertulis dari pemegang hak.</p><p>Pengguna tetap dapat menyampaikan kutipan terbatas atau penggunaan lain yang memang diperbolehkan hukum; ketentuan ini tidak dimaksudkan mengurangi hak yang diberikan peraturan perundang-undangan.</p></section>

                    <section id="ketersediaan"><h2>6. Ketersediaan, perubahan, dan pembatasan layanan</h2><p>Pengelola berupaya menjaga layanan tersedia, tetapi pemeliharaan, gangguan jaringan, provider eksternal, atau kejadian di luar kendali yang wajar dapat menyebabkan penundaan. Tindakan transaksi yang gagal tidak boleh diulang otomatis tanpa memastikan status sebelumnya.</p><p>Akun dapat dibatasi atau dihentikan bila terdapat pelanggaran material, risiko keamanan, kewajiban hukum, atau penyalahgunaan layanan. Bila memungkinkan, pengguna menerima penjelasan aman dan jalur bantuan.</p></section>

                    <section id="perubahan"><h2>7. Perubahan dokumen dan kontak</h2><p>Revisi material akan diterbitkan dengan nomor revisi dan tanggal berlaku baru. Persetujuan ulang dapat diminta untuk aktivitas yang membutuhkannya. Versi yang diterima pengguna disimpan pada proses registrasi atau pembelian yang relevan.</p><p>Pertanyaan mengenai ketentuan ini dapat disampaikan melalui <a href="{{ url('/layanan-konsumen') }}">Layanan Konsumen</a>@if (config('site.legal.entity_name')). Pengelola resmi: <strong>{{ config('site.legal.entity_name') }}</strong>@endif.</p></section>
                </article>
            </div>
        </x-ui.page-container>
    </section>
@endsection
