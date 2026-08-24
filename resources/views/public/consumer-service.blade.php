@extends('layouts.public')

@section('title', 'Layanan Konsumen ArahKarier')
@section('meta_description', 'Hubungi layanan konsumen ArahKarier atau buat tiket bantuan untuk kendala akun, akses belajar, ujian, dan transaksi.')
@section('canonical', url('/layanan-konsumen'))
@section('og_title', 'Layanan Konsumen ArahKarier')

@section('content')
    @php($canCreateTicket = auth()->check() && auth()->user()?->hasRole('Member'))
    <x-public-page-hero eyebrow="Layanan Konsumen" title="Bantuan yang jelas ketika kamu membutuhkannya" description="Gunakan kanal resmi atau buat tiket agar kendala akun, akses belajar, ujian, dan transaksi dapat ditelusuri dengan aman." image="images/homepage/cta-student.webp" image-alt="Pendamping layanan konsumen ArahKarier" />

    <section class="py-14 sm:py-20 lg:py-24">
        <x-ui.page-container>
            <div class="mx-auto max-w-3xl text-center"><x-ui.status-badge tone="info">Butuh bantuan teknis?</x-ui.status-badge><h2 class="mt-5 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Pilih jalur bantuan yang paling sesuai</h2><p class="mt-4 text-base leading-7 text-slate-600">Jangan pernah mengirim password, OTP, jawaban ujian, atau kode rahasia kepada siapa pun.</p></div>

            <div class="mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                @foreach ([['circle-user-round', 'Akun & keamanan', 'Login, verifikasi, sesi perangkat, dan profil.'], ['book-open', 'Akses belajar', 'Paket, materi, kelas, dan rekaman.'], ['clipboard-check', 'Tryout', 'Attempt, simpan jawaban, laporan soal, dan hasil.'], ['credit-card', 'Transaksi', 'Status order, pembayaran, dan riwayat.']] as [$icon, $title, $description])
                    <article class="ui-card group h-full p-5"><x-ui.icon-tile :icon="$icon" /><h3 class="mt-5 font-bold text-slate-950">{{ $title }}</h3><p class="mt-2 text-sm leading-6 text-slate-600">{{ $description }}</p></article>
                @endforeach
            </div>

            <div class="mt-12 grid gap-6 lg:grid-cols-[1fr_22rem]">
                <div class="grid gap-5 sm:grid-cols-2">
                    @if (config('site.contact.whatsapp_url'))
                        <a href="{{ config('site.contact.whatsapp_url') }}" target="_blank" rel="noopener noreferrer" class="ui-card group flex min-h-52 flex-col p-6 hover:border-emerald-300"><span class="grid size-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-700"><i data-lucide="message-circle" class="size-7" aria-hidden="true"></i></span><h3 class="mt-5 text-xl font-black text-slate-950">WhatsApp resmi</h3><p class="mt-2 flex-1 text-sm leading-6 text-slate-600">Percakapan langsung melalui nomor yang dikonfigurasi pengelola.</p><span class="mt-4 font-bold text-brand-800">Buka WhatsApp →</span></a>
                    @endif
                    @if (config('site.contact.telegram_url'))
                        <a href="{{ config('site.contact.telegram_url') }}" target="_blank" rel="noopener noreferrer" class="ui-card group flex min-h-52 flex-col p-6 hover:border-sky-300"><span class="grid size-14 place-items-center rounded-2xl bg-sky-50 text-sky-700"><i data-lucide="send" class="size-7" aria-hidden="true"></i></span><h3 class="mt-5 text-xl font-black text-slate-950">Komunitas Telegram</h3><p class="mt-2 flex-1 text-sm leading-6 text-slate-600">Pengumuman dan diskusi komunitas melalui kanal resmi.</p><span class="mt-4 font-bold text-sky-700">Buka Telegram →</span></a>
                    @endif
                    @if (config('site.contact.email'))
                        <a href="mailto:{{ config('site.contact.email') }}" class="ui-card group flex min-h-52 flex-col p-6 hover:border-brand-300"><span class="grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-700"><i data-lucide="mail" class="size-7" aria-hidden="true"></i></span><h3 class="mt-5 text-xl font-black text-slate-950">Email dukungan</h3><p class="mt-2 flex-1 break-words text-sm leading-6 text-slate-600">{{ config('site.contact.email') }}</p><span class="mt-4 font-bold text-brand-800">Tulis email →</span></a>
                    @endif
                    <div class="ui-card flex min-h-52 flex-col border-brand-200 bg-brand-50 p-6"><span class="grid size-14 place-items-center rounded-2xl bg-brand-700 text-white"><i data-lucide="life-buoy" class="size-7" aria-hidden="true"></i></span><h3 class="mt-5 text-xl font-black text-slate-950">Tiket bantuan</h3><p class="mt-2 flex-1 text-sm leading-6 text-slate-600">Tiket tersimpan di akun, memiliki nomor pelacakan, dan dapat dilihat kembali.</p><x-ui.button href="{{ $canCreateTicket ? route('member.support.create') : route('login') }}" class="mt-4">{{ $canCreateTicket ? 'Buat tiket' : 'Login sebagai member' }}</x-ui.button></div>
                </div>

                <aside class="rounded-3xl bg-slate-950 p-6 text-white shadow-xl">
                    <p class="text-sm font-bold uppercase tracking-[0.16em] text-brand-300">Sebelum menghubungi</p>
                    <ul class="mt-5 space-y-4 text-sm leading-6 text-slate-200"><li class="flex gap-3"><i data-lucide="check" class="mt-1 size-4 shrink-0 text-brand-300"></i>Catat halaman dan waktu kendala.</li><li class="flex gap-3"><i data-lucide="check" class="mt-1 size-4 shrink-0 text-brand-300"></i>Sertakan ID permintaan yang tampil aman.</li><li class="flex gap-3"><i data-lucide="check" class="mt-1 size-4 shrink-0 text-brand-300"></i>Sembunyikan data pribadi pada screenshot.</li></ul>
                    @if (config('site.contact.support_hours'))<p class="mt-6 rounded-xl bg-white/10 p-4 text-sm text-slate-200">Jam respons: {{ config('site.contact.support_hours') }}</p>@endif
                </aside>
            </div>

            @if (! config('site.contact.email') && ! config('site.contact.whatsapp_url') && ! config('site.contact.telegram_url'))
                <div class="mt-8"><x-ui.empty-state title="Kanal eksternal belum dipublikasikan" description="Tiket bantuan tetap tersedia setelah login dan menjadi jalur resmi yang dapat dilacak." /></div>
            @endif
        </x-ui.page-container>
    </section>
@endsection
